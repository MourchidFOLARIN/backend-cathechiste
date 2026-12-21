<?php

namespace Tests\Concerns;

use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Models\Enrollment;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

trait ClosesCatechesisYear
{
    /**
     * @param  list<Enrollment>  $enrollments
     * @param  list<CatechesisClass>  $classes
     */
    protected function deliberateAndClose(CatechesisYear $year, array $enrollments, array $classes, string $decision = 'admis'): void
    {
        $this->openDeliberation($year);

        Sanctum::actingAs(User::factory()->directeur()->create());

        foreach ($enrollments as $enrollment) {
            $this->putJson('/api/deliberations/'.$enrollment->id, [
                'decision' => $decision,
                'committee_meeting_on' => '2027-06-15',
                'reason' => 'Décision du comité',
            ])->assertOk();
        }

        Sanctum::actingAs(User::factory()->cure()->create());

        foreach ($classes as $class) {
            $this->postJson('/api/deliberations/validate-class', [
                'catechesis_class_id' => $class->id,
            ])->assertOk();
        }

        $this->postJson('/api/closure/'.$year->id, [
            'reason' => 'Clôture annuelle',
        ])->assertOk();
    }
}
