<?php

namespace Tests\Concerns;

use App\Enums\CatechesisYearStatus;
use App\Models\Attendance;
use App\Models\CatechesisClass;
use App\Models\CatechesisSession;
use App\Models\CatechesisYear;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\Mass;
use App\Models\Site;
use App\Models\User;

trait InteractsWithLot3
{
    /**
     * @return array{year: CatechesisYear, site: Site, class: CatechesisClass, enrollment: Enrollment, catechist: User, session: CatechesisSession, evaluation: Evaluation}
     */
    protected function lot3Context(int $levelNumber = 1, float $score = 14, string $attendance = 'present'): array
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $class = $this->makeClass($year, $site, $levelNumber, 'Niveau '.$levelNumber.' A');
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        $enrollment = $this->enroll($class);
        $session = CatechesisSession::factory()->create([
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $year->id,
        ]);
        Attendance::factory()->create([
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $session->id,
            'status' => $attendance,
        ]);
        $mass = Mass::factory()->create([
            'site_id' => $site->id,
            'catechesis_year_id' => $year->id,
        ]);
        Attendance::factory()->create([
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => null,
            'mass_id' => $mass->id,
            'status' => $attendance,
        ]);
        $evaluation = Evaluation::factory()->create([
            'catechesis_year_id' => $year->id,
            'coefficient' => 1,
        ]);
        $evaluation->classes()->sync([$class->id]);
        Grade::factory()->create([
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'score' => $score,
        ]);

        return compact('year', 'site', 'class', 'enrollment', 'catechist', 'session', 'evaluation');
    }

    protected function openDeliberation(CatechesisYear $year): void
    {
        $year->forceFill([
            'status' => CatechesisYearStatus::EnDeliberation,
            'deliberation_opened_at' => now(),
        ])->save();
    }
}
