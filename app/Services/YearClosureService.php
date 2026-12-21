<?php

namespace App\Services;

use App\Enums\AssignmentType;
use App\Enums\CatechesisYearStatus;
use App\Enums\Decision;
use App\Enums\EnrollmentStatus;
use App\Models\Assignment;
use App\Models\CatechesisYear;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YearClosureService
{
    public function __construct(
        private ClosureCompletenessService $completenessService,
        private ResultService $resultService,
        private PromotionService $promotionService,
        private AttestationService $attestationService,
        private ReportCardService $reportCardService,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{complete: bool, anomalies: list<array<string, mixed>>}
     */
    public function check(CatechesisYear $year): array
    {
        return $this->completenessService->check($year);
    }

    public function close(User $actor, CatechesisYear $year, ?string $reason = null): CatechesisYear
    {
        if ($year->isClosed()) {
            throw ValidationException::withMessages([
                'catechesis_year_id' => ['Cette année est déjà clôturée.'],
            ]);
        }

        if ($year->status !== CatechesisYearStatus::EnDeliberation) {
            throw ValidationException::withMessages([
                'catechesis_year_id' => ['La clôture n\'est possible qu\'après l\'ouverture de la délibération.'],
            ]);
        }

        $check = $this->completenessService->check($year);

        if (! $check['complete']) {
            throw ValidationException::withMessages([
                'closure' => ['La clôture est bloquée tant que des anomalies subsistent.'],
            ])->status(422);
        }

        return DB::transaction(function () use ($actor, $year, $reason, $check) {
            $locked = CatechesisYear::query()->whereKey($year->id)->lockForUpdate()->firstOrFail();

            $recheck = $this->completenessService->check($locked);

            if (! $recheck['complete']) {
                throw ValidationException::withMessages([
                    'closure' => ['La clôture est bloquée tant que des anomalies subsistent.'],
                ]);
            }

            $this->resultService->persistOfficialForYear($locked);
            $this->snapshotEnrollments($locked);
            $this->archiveAndAttest($locked);
            $this->reportCardService->persistSnapshotsForYear($locked->id);
            $this->completeEnrollments($locked);

            $locked->forceFill([
                'status' => CatechesisYearStatus::Cloturee,
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ])->save();

            $this->promotionService->promoteFromClosedYear($actor, $locked);

            $this->auditLogger->log('year.closed', $actor, $locked, $reason, [
                'anomalies' => $check['anomalies'],
            ]);

            return $locked->fresh(['levelSettings.level']);
        });
    }

    private function snapshotEnrollments(CatechesisYear $year): void
    {
        Enrollment::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->with(['catechesisClass.site', 'catechesisClass.level', 'year'])
            ->orderBy('id')
            ->each(function (Enrollment $enrollment) use ($year): void {
                $catechist = Assignment::query()
                    ->where('catechesis_class_id', $enrollment->catechesis_class_id)
                    ->where('catechesis_year_id', $year->id)
                    ->where('type', AssignmentType::Catechiste)
                    ->where('is_active', true)
                    ->with('user')
                    ->first();

                $enrollment->forceFill([
                    'snapshot_class_name' => $enrollment->catechesisClass?->name,
                    'snapshot_site_name' => $enrollment->catechesisClass?->site?->name,
                    'snapshot_level_name' => $enrollment->catechesisClass?->level?->name,
                    'snapshot_level_number' => $enrollment->catechesisClass?->level?->number,
                    'snapshot_catechist_name' => $catechist?->user?->name,
                    'snapshot_year_name' => $year->name,
                ])->save();
            });
    }

    private function archiveAndAttest(CatechesisYear $year): void
    {
        Enrollment::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->with(['catechumen', 'catechesisClass.level', 'deliberation'])
            ->orderBy('id')
            ->each(function (Enrollment $enrollment): void {
                $levelNumber = (int) ($enrollment->snapshot_level_number ?: $enrollment->catechesisClass?->level?->number);
                $decision = $enrollment->deliberation?->decision_finale;

                if ($levelNumber !== 5 || $decision !== Decision::Admis) {
                    return;
                }

                $enrollment->catechumen?->forceFill([
                    'archived_at' => now(),
                    'archived_from_enrollment_id' => $enrollment->id,
                ])->save();

                $this->attestationService->generateForEnrollment($enrollment->fresh([
                    'catechumen',
                    'catechesisClass.site',
                    'catechesisClass.level',
                    'year',
                ]));
            });
    }

    private function completeEnrollments(CatechesisYear $year): void
    {
        Enrollment::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->update([
                'status' => EnrollmentStatus::Completed->value,
                'ended_at' => now(),
            ]);
    }
}
