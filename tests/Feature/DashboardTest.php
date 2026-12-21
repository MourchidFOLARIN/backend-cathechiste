<?php

namespace Tests\Feature;

use App\Models\CatechesisSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_cure_dashboard_returns_attendance_results_missing_entries_and_closure(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->getJson('/api/dashboards/cure?catechesis_year_id='.$context['year']->id)
            ->assertOk()
            ->assertJsonPath('data.role', 'cure')
            ->assertJsonPath('data.attendance.by_site.0.site_name', 'Paroisse')
            ->assertJsonPath('data.attendance.by_class.0.class_name', 'Niveau 1 A')
            ->assertJsonPath('data.results.total', 1)
            ->assertJsonStructure([
                'data' => [
                    'attendance' => ['overall_rate', 'by_site', 'by_class'],
                    'results' => ['admis', 'refuse', 'en_attente', 'total'],
                    'missing_entries' => ['sessions_without_attendance', 'incomplete_evaluations', 'anomalies'],
                    'closure' => ['status', 'complete', 'classes_validated', 'classes_total'],
                ],
            ]);
    }

    public function test_responsable_local_dashboard_is_limited_to_assigned_site(): void
    {
        $year = $this->openYear();
        $parish = $this->parishSite();
        $station = $this->stationSite();
        $parishClass = $this->makeClass($year, $parish, 1, 'Paroisse A');
        $stationClass = $this->makeClass($year, $station, 1, 'Station A');
        $this->enroll($parishClass);
        $this->enroll($stationClass);

        $responsable = User::factory()->responsableLocal()->create();
        $this->assignResponsable($responsable, $station, $year);
        Sanctum::actingAs($responsable);

        $response = $this->getJson('/api/dashboards/responsable-local?catechesis_year_id='.$year->id)
            ->assertOk()
            ->assertJsonPath('data.role', 'responsable_local');

        $siteNames = collect($response->json('data.attendance.by_site'))->pluck('site_name');
        $this->assertTrue($siteNames->contains('Station Saint-Joseph'));
        $this->assertFalse($siteNames->contains('Paroisse'));

        $this->getJson('/api/dashboards/responsable-local?catechesis_year_id='.$year->id.'&site_id='.$parish->id)
            ->assertForbidden();
    }

    public function test_catechist_dashboard_lists_classes_pending_sessions_and_alerts(): void
    {
        $context = $this->lot3Context(attendance: 'absent');
        CatechesisSession::factory()->create([
            'catechesis_class_id' => $context['class']->id,
            'catechesis_year_id' => $context['year']->id,
            'theme' => 'Séance à saisir',
        ]);
        Sanctum::actingAs($context['catechist']);

        $this->getJson('/api/dashboards/catechiste?catechesis_year_id='.$context['year']->id)
            ->assertOk()
            ->assertJsonPath('data.role', 'catechiste')
            ->assertJsonPath('data.classes.0.name', 'Niveau 1 A')
            ->assertJsonFragment(['theme' => 'Séance à saisir']);
    }

    public function test_directeur_dashboard_returns_calendar_grade_progress_and_deliberations(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->getJson('/api/dashboards/directeur?catechesis_year_id='.$context['year']->id)
            ->assertOk()
            ->assertJsonPath('data.role', 'directeur')
            ->assertJsonPath('data.evaluation_calendar.0.recorded_grades', 1)
            ->assertJsonPath('data.grade_progress.complete', 1)
            ->assertJsonPath('data.deliberations.0.catechesis_class_id', $context['class']->id);
    }

    public function test_dashboards_me_dispatches_according_to_authenticated_role(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->getJson('/api/dashboards/me?catechesis_year_id='.$context['year']->id)
            ->assertOk()
            ->assertJsonPath('data.role', 'cure');
    }

    public function test_catechist_cannot_open_cure_dashboard(): void
    {
        $this->lot3Context();
        Sanctum::actingAs(User::factory()->catechiste()->create());

        $this->getJson('/api/dashboards/cure')->assertForbidden();
    }

    public function test_catechumen_cannot_open_dashboards(): void
    {
        $context = $this->lot3Context();
        $context['enrollment']->load('catechumen.user');
        Sanctum::actingAs($context['enrollment']->catechumen->user);

        $this->getJson('/api/dashboards/me')->assertForbidden();
    }

    public function test_admin_cannot_open_dashboards(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/dashboards/me')->assertForbidden();
    }
}
