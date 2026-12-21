<?php

namespace App\Services;

use App\Enums\CatechesisYearStatus;
use App\Enums\Decision;
use App\Enums\EnrollmentStatus;
use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Models\ClassValidation;
use App\Models\Deliberation;
use App\Models\Enrollment;
use App\Models\Site;
use App\Models\SiteValidation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliberationService
{
    public function __construct(
        private ResultService $resultService,
        private YearWriteGuard $yearWriteGuard,
        private AuditLogger $auditLogger,
        private AccessScope $accessScope,
    ) {}

    /**
     * @return Collection<int, Deliberation>
     */
    public function list(
        User $user,
        ?int $yearId = null,
        ?int $classId = null,
        ?int $siteId = null,
        ?int $levelId = null,
    ): Collection {
        $enrollments = $this->accessScope->constrainEnrollments(Enrollment::query(), $user)
            ->with(['catechumen', 'catechesisClass.site', 'catechesisClass.level', 'year', 'result', 'deliberation'])
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->when($yearId, fn ($query) => $query->where('catechesis_year_id', $yearId))
            ->when($classId, fn ($query) => $query->where('catechesis_class_id', $classId))
            ->when($siteId, fn ($query) => $query->whereHas('catechesisClass', fn ($class) => $class->where('site_id', $siteId)))
            ->when($levelId, fn ($query) => $query->whereHas('catechesisClass', fn ($class) => $class->where('level_id', $levelId)))
            ->orderBy('id')
            ->get();

        return $enrollments->map(function (Enrollment $enrollment) {
            $deliberation = $enrollment->deliberation ?? $this->ensureDeliberation($enrollment);
            $deliberation->setRelation('enrollment', $enrollment);

            return $deliberation;
        })->values();
    }

    public function open(
        User $actor,
        CatechesisYear $year,
        ?int $classId = null,
        ?int $levelId = null,
        ?string $reason = null,
    ): CatechesisYear {
        if ($year->isClosed()) {
            throw ValidationException::withMessages([
                'catechesis_year_id' => ['Aucune délibération n\'est possible sur une année clôturée (RG-03).'],
            ]);
        }

        if (! in_array($year->status, [CatechesisYearStatus::Ouverte, CatechesisYearStatus::EnDeliberation], true)) {
            throw ValidationException::withMessages([
                'catechesis_year_id' => ['La délibération ne peut être ouverte que pour une année ouverte.'],
            ]);
        }

        return DB::transaction(function () use ($actor, $year, $classId, $levelId, $reason) {
            $year->forceFill([
                'status' => CatechesisYearStatus::EnDeliberation,
                'deliberation_opened_at' => $year->deliberation_opened_at ?? now(),
            ])->save();

            $enrollments = Enrollment::query()
                ->where('catechesis_year_id', $year->id)
                ->where('status', EnrollmentStatus::Active)
                ->when($classId, fn ($query) => $query->where('catechesis_class_id', $classId))
                ->when($levelId, fn ($query) => $query->whereHas('catechesisClass', fn ($class) => $class->where('level_id', $levelId)))
                ->with(['catechesisClass.level', 'catechesisClass.site', 'year', 'catechumen'])
                ->orderBy('id')
                ->get();

            foreach ($enrollments as $enrollment) {
                $result = $this->resultService->persist($enrollment, true);
                $this->ensureDeliberation($enrollment, $result->decision_automatique);
            }

            $this->auditLogger->log('deliberation.opened', $actor, $year, $reason, [
                'class_id' => $classId,
                'level_id' => $levelId,
                'count' => $enrollments->count(),
            ]);

            return $year->fresh();
        });
    }

    public function recordCommitteeDecision(
        User $actor,
        Enrollment $enrollment,
        Decision $decision,
        string $meetingOn,
        ?string $reason = null,
    ): Deliberation {
        $this->assertDeliberationWritable($enrollment);

        $deliberation = $this->ensureDeliberation($enrollment);
        $automatic = $deliberation->decision_automatique;

        if ($decision !== $automatic && ($reason === null || trim($reason) === '')) {
            throw ValidationException::withMessages([
                'reason' => ['Le motif est obligatoire lorsque le comité modifie la décision automatique.'],
            ]);
        }

        $before = $this->trace($deliberation);

        $deliberation->forceFill([
            'decision_comite' => $decision,
            'committee_reason' => $reason,
            'committee_meeting_on' => $meetingOn,
            'committee_recorded_by' => $actor->id,
            'committee_recorded_at' => now(),
        ])->save();

        $this->auditLogger->log('deliberation.committee_recorded', $actor, $deliberation, $reason, [
            'before' => $before,
            'after' => $this->trace($deliberation->fresh()),
        ]);

        return $deliberation->fresh(['enrollment.catechumen', 'enrollment.catechesisClass.site', 'enrollment.result']);
    }

    public function recordCureDecision(
        User $actor,
        Enrollment $enrollment,
        Decision $decision,
        string $reason,
    ): Deliberation {
        $this->assertDeliberationWritable($enrollment);

        $deliberation = $this->ensureDeliberation($enrollment);

        if ($deliberation->decision_comite === null) {
            throw ValidationException::withMessages([
                'decision' => ['Le comité doit d\'abord saisir une décision de délibération.'],
            ]);
        }

        $before = $this->trace($deliberation);

        $deliberation->forceFill([
            'decision_cure' => $decision,
            'cure_reason' => $reason,
            'cure_recorded_by' => $actor->id,
            'cure_recorded_at' => now(),
        ])->save();

        if ($deliberation->decision_finale !== null) {
            $deliberation->forceFill([
                'decision_finale' => $decision,
                'finalized_at' => now(),
            ])->save();
        }

        $this->auditLogger->log('deliberation.cure_adjusted', $actor, $deliberation, $reason, [
            'before' => $before,
            'after' => $this->trace($deliberation->fresh()),
        ]);

        return $deliberation->fresh(['enrollment.catechumen', 'enrollment.catechesisClass.site', 'enrollment.result']);
    }

    public function validateClass(User $actor, CatechesisClass $class, ?string $reason = null): ClassValidation
    {
        $class->loadMissing('year');
        $this->assertYearInDeliberation($class->year);

        $enrollments = Enrollment::query()
            ->where('catechesis_class_id', $class->id)
            ->where('status', EnrollmentStatus::Active)
            ->with('deliberation')
            ->get();

        foreach ($enrollments as $enrollment) {
            if ($enrollment->deliberation?->decision_comite === null) {
                throw ValidationException::withMessages([
                    'catechesis_class_id' => ['Tous les catéchumènes de la classe doivent avoir une décision de délibération.'],
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $class, $enrollments, $reason) {
            foreach ($enrollments as $enrollment) {
                $deliberation = $enrollment->deliberation;
                $final = $deliberation->decision_cure ?? $deliberation->decision_comite;

                $deliberation->forceFill([
                    'decision_finale' => $final,
                    'finalized_at' => now(),
                ])->save();
            }

            $validation = ClassValidation::query()->updateOrCreate(
                ['catechesis_class_id' => $class->id],
                [
                    'catechesis_year_id' => $class->catechesis_year_id,
                    'validated_by' => $actor->id,
                    'validated_at' => now(),
                ],
            );

            $this->auditLogger->log('deliberation.class_validated', $actor, $class, $reason, [
                'count' => $enrollments->count(),
            ]);

            return $validation;
        });
    }

    public function validateSite(User $actor, CatechesisYear $year, Site $site, ?string $reason = null): SiteValidation
    {
        $this->assertYearInDeliberation($year);

        $classes = CatechesisClass::query()
            ->where('catechesis_year_id', $year->id)
            ->where('site_id', $site->id)
            ->with('validation')
            ->get();

        foreach ($classes as $class) {
            if ($class->validation === null) {
                throw ValidationException::withMessages([
                    'site_id' => ['Toutes les classes du site doivent d\'abord être validées par le curé.'],
                ]);
            }
        }

        $validation = SiteValidation::query()->updateOrCreate(
            [
                'catechesis_year_id' => $year->id,
                'site_id' => $site->id,
            ],
            [
                'validated_by' => $actor->id,
                'validated_at' => now(),
            ],
        );

        $this->auditLogger->log('deliberation.site_validated', $actor, $site, $reason, [
            'year_id' => $year->id,
        ]);

        return $validation;
    }

    public function validateParish(User $actor, CatechesisYear $year, ?string $reason = null): CatechesisYear
    {
        $this->assertYearInDeliberation($year);

        $siteIds = CatechesisClass::query()
            ->where('catechesis_year_id', $year->id)
            ->pluck('site_id')
            ->unique()
            ->all();

        $validated = SiteValidation::query()
            ->where('catechesis_year_id', $year->id)
            ->whereIn('site_id', $siteIds)
            ->count();

        if ($validated !== count($siteIds)) {
            throw ValidationException::withMessages([
                'catechesis_year_id' => ['Tous les sites doivent d\'abord être validés par le curé.'],
            ]);
        }

        $year->forceFill([
            'parish_validated_at' => now(),
            'parish_validated_by' => $actor->id,
        ])->save();

        $this->auditLogger->log('deliberation.parish_validated', $actor, $year, $reason);

        return $year->fresh();
    }

    public function ensureDeliberation(Enrollment $enrollment, ?Decision $automatic = null): Deliberation
    {
        $enrollment->loadMissing(['result', 'year', 'catechesisClass']);

        $decision = $automatic
            ?? $enrollment->result?->decision_automatique
            ?? Decision::from($this->resultService->compute($enrollment)['decision_automatique']);

        $deliberation = Deliberation::query()->firstOrCreate(
            ['enrollment_id' => $enrollment->id],
            [
                'catechesis_year_id' => $enrollment->catechesis_year_id,
                'catechesis_class_id' => $enrollment->catechesis_class_id,
                'decision_automatique' => $decision,
            ],
        );

        if ($automatic !== null && $deliberation->decision_automatique !== $automatic && $deliberation->decision_comite === null) {
            $deliberation->forceFill(['decision_automatique' => $automatic])->save();
        }

        return $deliberation;
    }

    private function assertDeliberationWritable(Enrollment $enrollment): void
    {
        $enrollment->loadMissing('year');
        $this->yearWriteGuard->assertWritable($enrollment->year, 'enrollment_id');
        $this->assertYearInDeliberation($enrollment->year);

        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw ValidationException::withMessages([
                'enrollment_id' => ['Seule une inscription active peut être délibérée.'],
            ]);
        }
    }

    private function assertYearInDeliberation(CatechesisYear $year): void
    {
        if ($year->isClosed()) {
            throw ValidationException::withMessages([
                'catechesis_year_id' => ['Aucune saisie n\'est possible sur une année clôturée (RG-03).'],
            ]);
        }

        if ($year->status !== CatechesisYearStatus::EnDeliberation) {
            throw ValidationException::withMessages([
                'catechesis_year_id' => ['La délibération doit d\'abord être ouverte.'],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function trace(Deliberation $deliberation): array
    {
        return [
            'decision_automatique' => $deliberation->decision_automatique?->value,
            'decision_comite' => $deliberation->decision_comite?->value,
            'decision_cure' => $deliberation->decision_cure?->value,
            'decision_finale' => $deliberation->decision_finale?->value,
        ];
    }
}
