<?php

namespace App\Services;

use App\Enums\CatechesisYearStatus;
use App\Models\CatechesisYear;
use Illuminate\Validation\ValidationException;

class YearWriteGuard
{
    public function assertNotClosed(CatechesisYear $year, string $field = 'catechesis_year_id'): void
    {
        if ($year->status === CatechesisYearStatus::Cloturee) {
            throw ValidationException::withMessages([
                $field => ['Aucune saisie n\'est possible sur une année clôturée (RG-03).'],
            ]);
        }
    }

    public function assertWritable(CatechesisYear $year, string $field = 'catechesis_year_id'): void
    {
        $this->assertNotClosed($year, $field);

        if (! in_array($year->status, [CatechesisYearStatus::Ouverte, CatechesisYearStatus::EnDeliberation], true)) {
            throw ValidationException::withMessages([
                $field => ['Les saisies pédagogiques ne sont possibles que lorsque l\'année est ouverte.'],
            ]);
        }
    }
}
