<?php

namespace App\Services;

use App\Models\Attestation;
use App\Models\Enrollment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class AttestationService
{
    public function generateForEnrollment(Enrollment $enrollment): Attestation
    {
        $enrollment->loadMissing([
            'catechumen',
            'catechesisClass.site',
            'catechesisClass.level',
            'year',
        ]);

        $existing = Attestation::query()->where('enrollment_id', $enrollment->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        $snapshot = $this->snapshot($enrollment);
        $pdf = $this->renderPdf($snapshot);

        return Attestation::query()->create([
            'catechumen_id' => $enrollment->catechumen_id,
            'enrollment_id' => $enrollment->id,
            'catechesis_year_id' => $enrollment->catechesis_year_id,
            'number' => $snapshot['number'],
            'snapshot' => $snapshot,
            'pdf_base64' => base64_encode($pdf),
            'generated_at' => now(),
        ]);
    }

    public function pdfContents(Attestation $attestation): string
    {
        $binary = $attestation->pdfBinary();

        if ($binary !== '' && str_starts_with($binary, '%PDF')) {
            return $binary;
        }

        $pdf = $this->renderPdf($attestation->snapshot ?? []);
        $attestation->forceFill([
            'pdf_base64' => base64_encode($pdf),
            'generated_at' => now(),
        ])->save();

        return $pdf;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Enrollment $enrollment): array
    {
        $yearName = $enrollment->snapshot_year_name ?: $enrollment->year?->name;
        $sequence = Attestation::query()->where('catechesis_year_id', $enrollment->catechesis_year_id)->count() + 1;

        return [
            'number' => sprintf('ATT-%s-%04d', Str::slug((string) $yearName, ''), $sequence),
            'parish_name' => config('catechesis.parish_name'),
            'catechumen_name' => trim(($enrollment->catechumen?->last_name ?? '').' '.($enrollment->catechumen?->first_names ?? '')),
            'birth_date' => $enrollment->catechumen?->birth_date?->format('d/m/Y'),
            'birth_place' => $enrollment->catechumen?->birth_place,
            'year_name' => $yearName,
            'class_name' => $enrollment->snapshot_class_name ?: $enrollment->catechesisClass?->name,
            'site_name' => $enrollment->snapshot_site_name ?: $enrollment->catechesisClass?->site?->name,
            'level_name' => $enrollment->snapshot_level_name ?: $enrollment->catechesisClass?->level?->name,
            'catechist_name' => $enrollment->snapshot_catechist_name ?: 'Non renseigné',
            'issued_on' => now()->format('d/m/Y'),
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function renderPdf(array $snapshot): string
    {
        return Pdf::loadView('pdf.attestation', [
            'parishName' => $snapshot['parish_name'] ?? config('catechesis.parish_name'),
            'catechumenName' => $snapshot['catechumen_name'] ?? '',
            'birthDate' => $snapshot['birth_date'] ?? '',
            'birthPlace' => $snapshot['birth_place'] ?? '',
            'yearName' => $snapshot['year_name'] ?? '',
            'className' => $snapshot['class_name'] ?? '',
            'siteName' => $snapshot['site_name'] ?? '',
            'catechistName' => $snapshot['catechist_name'] ?? '',
            'number' => $snapshot['number'] ?? '',
            'issuedOn' => $snapshot['issued_on'] ?? now()->format('d/m/Y'),
        ])->setPaper('a4')->output();
    }
}
