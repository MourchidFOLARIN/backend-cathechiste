<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;
use ZipArchive;

class ReportExportTest extends TestCase
{
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_enrollments_excel_export_is_a_valid_xlsx_file(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs(User::factory()->cure()->create());

        $response = $this->get('/api/reports/enrollments.xlsx?catechesis_year_id='.$context['year']->id);

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertValidXlsx($response->getContent());
    }

    public function test_results_pdf_export_returns_application_pdf(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs(User::factory()->cure()->create());

        $response = $this->get('/api/reports/results.pdf?catechesis_year_id='.$context['year']->id);

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_attendance_and_dashboard_exports_are_available_as_excel_and_pdf(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs(User::factory()->cure()->create());

        $xlsx = $this->get('/api/reports/attendances.xlsx?catechesis_year_id='.$context['year']->id);
        $xlsx->assertOk();
        $this->assertValidXlsx($xlsx->getContent());

        $this->get('/api/reports/attendances.pdf?catechesis_year_id='.$context['year']->id)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $dashboardXlsx = $this->get('/api/reports/dashboards.xlsx?catechesis_year_id='.$context['year']->id);
        $dashboardXlsx->assertOk();
        $this->assertValidXlsx($dashboardXlsx->getContent());

        $this->get('/api/reports/dashboards.pdf?catechesis_year_id='.$context['year']->id)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get('/api/reports/enrollments.pdf?catechesis_year_id='.$context['year']->id)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $resultsXlsx = $this->get('/api/reports/results.xlsx?catechesis_year_id='.$context['year']->id);
        $resultsXlsx->assertOk();
        $this->assertValidXlsx($resultsXlsx->getContent());
    }

    public function test_responsable_local_cannot_export_another_site(): void
    {
        $context = $this->lot3Context();
        $station = $this->stationSite();
        $responsable = User::factory()->responsableLocal()->create();
        $this->assignResponsable($responsable, $station, $context['year']);
        Sanctum::actingAs($responsable);

        $this->get('/api/reports/enrollments.xlsx?site_id='.$context['site']->id)
            ->assertForbidden();
    }

    public function test_catechumen_cannot_export_lists(): void
    {
        $context = $this->lot3Context();
        $context['enrollment']->load('catechumen.user');
        Sanctum::actingAs($context['enrollment']->catechumen->user);

        $this->get('/api/reports/enrollments.xlsx')->assertForbidden();
    }

    public function test_admin_cannot_export_pedagogical_lists(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->get('/api/reports/results.pdf')->assertForbidden();
    }

    private function assertValidXlsx(string $contents): void
    {
        $this->assertNotSame('', $contents);

        $path = tempnam(sys_get_temp_dir(), 'xlsx-test-');
        $this->assertNotFalse($path);
        file_put_contents($path, $contents);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $this->assertNotFalse($zip->locateName('[Content_Types].xml'));
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $zip->close();
        unlink($path);
    }
}
