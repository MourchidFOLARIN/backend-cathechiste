<?php

namespace Tests\Unit\Services;

use App\Services\ReportCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ClosesCatechesisYear;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class ReportCardServiceTest extends TestCase
{
    use ClosesCatechesisYear;
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_closed_year_bulletin_is_read_from_persisted_snapshot(): void
    {
        $context = $this->lot3Context(score: 13);
        $this->deliberateAndClose($context['year'], [$context['enrollment']], [$context['class']]);

        $enrollment = $context['enrollment']->fresh();
        $this->assertIsArray($enrollment->bulletin_snapshot);
        $this->assertSame('Niveau 1 A', $enrollment->bulletin_snapshot['class']['name']);

        $context['class']->forceFill(['name' => 'Nom vivant modifié'])->save();

        $bulletin = app(ReportCardService::class)->build($enrollment->fresh([
            'year',
            'catechumen',
            'catechesisClass.site',
            'catechesisClass.level',
            'result',
            'deliberation',
            'attestation',
        ]));

        $this->assertTrue($bulletin['from_snapshot']);
        $this->assertSame('Niveau 1 A', $bulletin['class']['name']);
        $this->assertSame($enrollment->bulletin_snapshot, $bulletin);
    }
}
