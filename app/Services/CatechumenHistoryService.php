<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\User;

class CatechumenHistoryService
{
    public function __construct(
        private AccessScope $accessScope,
        private ReportCardService $reportCardService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forCatechumen(User $user, Catechumen $catechumen): array
    {
        if (! $this->accessScope->canViewCatechumen($user, $catechumen)) {
            abort(403);
        }

        $enrollments = Enrollment::query()
            ->where('catechumen_id', $catechumen->id)
            ->whereIn('status', [
                EnrollmentStatus::Active,
                EnrollmentStatus::Completed,
                EnrollmentStatus::Transferred,
            ])
            ->with([
                'year',
                'catechesisClass.site',
                'catechesisClass.level',
                'result',
                'deliberation',
                'attestation',
            ])
            ->orderBy('catechesis_year_id')
            ->orderBy('id')
            ->get();

        $visible = $this->reportCardService->visibleHistoryEnrollments($user, $enrollments);

        $years = $visible->map(function (Enrollment $enrollment) {
            $bulletin = $this->reportCardService->build($enrollment);
            $attestation = $enrollment->attestation;

            return [
                'enrollment_id' => $enrollment->id,
                'catechesis_year_id' => $enrollment->catechesis_year_id,
                'year_name' => $bulletin['year']['name'] ?? null,
                'year_status' => $enrollment->year?->status?->value,
                'level_name' => $bulletin['class']['level_name'] ?? null,
                'level_number' => $bulletin['class']['level_number'] ?? null,
                'class_name' => $bulletin['class']['name'] ?? null,
                'site_name' => $bulletin['class']['site_name'] ?? null,
                'catechist_name' => $bulletin['class']['catechist_name'] ?? null,
                'weighted_average' => $bulletin['weighted_average'] ?? null,
                'attendance_rate' => $bulletin['attendance_rate'] ?? null,
                'decision' => $bulletin['decision_finale'] ?? $bulletin['decision_automatique'] ?? null,
                'from_snapshot' => (bool) ($bulletin['from_snapshot'] ?? false),
                'bulletin_path' => '/api/reports/enrollments/'.$enrollment->id.'/bulletin',
                'bulletin_pdf_path' => '/api/reports/enrollments/'.$enrollment->id.'/bulletin.pdf',
                'attestation' => $attestation === null ? null : [
                    'id' => $attestation->id,
                    'number' => $attestation->number,
                    'download_path' => '/api/attestations/'.$attestation->id.'/download',
                    'catechumen_path' => '/api/catechumens/'.$enrollment->catechumen_id.'/attestation',
                ],
            ];
        })->values()->all();

        $latestAttestation = $catechumen->attestations()->latest('id')->first();

        return [
            'catechumen' => [
                'id' => $catechumen->id,
                'last_name' => $catechumen->last_name,
                'first_names' => $catechumen->first_names,
                'archived_at' => $catechumen->archived_at,
            ],
            'years' => $years,
            'attestation' => $latestAttestation === null ? null : [
                'id' => $latestAttestation->id,
                'number' => $latestAttestation->number,
                'download_path' => '/api/attestations/'.$latestAttestation->id.'/download',
                'catechumen_path' => '/api/catechumens/'.$catechumen->id.'/attestation',
            ],
        ];
    }
}
