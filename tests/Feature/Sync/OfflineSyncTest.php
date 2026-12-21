<?php

namespace Tests\Feature\Sync;

use App\Models\Attendance;
use App\Models\CatechesisSession;
use App\Models\SyncConflict;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class OfflineSyncTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_offline_session_sync_is_idempotent(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        Sanctum::actingAs($catechist);

        $operation = [
            'resource' => 'session',
            'client_uuid' => '550e8400-e29b-41d4-a716-446655440001',
            'client_updated_at' => '2026-10-04T08:00:00Z',
            'payload' => [
                'catechesis_class_id' => $class->id,
                'held_on' => '2026-10-04',
                'theme' => 'Hors ligne',
                'status' => 'held',
            ],
        ];

        $this->postJson('/api/sync', ['operations' => [$operation]])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'applied');

        $this->postJson('/api/sync', ['operations' => [$operation]])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, CatechesisSession::query()->count());
    }

    public function test_newer_offline_attendance_wins_and_keeps_both_versions(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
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
            'status' => 'absent',
            'client_uuid' => '550e8400-e29b-41d4-a716-446655440002',
            'client_updated_at' => '2026-10-04T08:00:00Z',
        ]);
        Sanctum::actingAs($catechist);

        $this->postJson('/api/sync', [
            'operations' => [[
                'resource' => 'attendance',
                'client_uuid' => '550e8400-e29b-41d4-a716-446655440002',
                'client_updated_at' => '2026-10-04T09:00:00Z',
                'reason' => 'Correction hors-ligne',
                'payload' => [
                    'enrollment_id' => $enrollment->id,
                    'catechesis_session_id' => $session->id,
                    'status' => 'present',
                ],
            ]],
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'conflict')
            ->assertJsonPath('results.0.record.status', 'present');

        $this->assertSame('present', Attendance::query()->first()->status->value);
        $this->assertSame(1, SyncConflict::query()->count());
        $conflict = SyncConflict::query()->first();
        $this->assertSame('present', $conflict->winning_payload['status']);
        $this->assertSame('absent', $conflict->losing_payload['status']);
    }

    public function test_older_offline_attendance_loses_but_is_traced(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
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
            'status' => 'present',
            'client_uuid' => '550e8400-e29b-41d4-a716-446655440003',
            'client_updated_at' => '2026-10-04T10:00:00Z',
        ]);
        Sanctum::actingAs($catechist);

        $this->postJson('/api/sync', [
            'operations' => [[
                'resource' => 'attendance',
                'client_uuid' => '550e8400-e29b-41d4-a716-446655440003',
                'client_updated_at' => '2026-10-04T09:00:00Z',
                'reason' => 'Saisie plus ancienne',
                'payload' => [
                    'enrollment_id' => $enrollment->id,
                    'catechesis_session_id' => $session->id,
                    'status' => 'absent',
                ],
            ]],
        ])->assertOk()
            ->assertJsonPath('results.0.status', 'conflict');

        $this->assertSame('present', Attendance::query()->first()->status->value);
        $this->assertSame('present', SyncConflict::query()->first()->winning_payload['status']);
        $this->assertSame('absent', SyncConflict::query()->first()->losing_payload['status']);
    }

    public function test_sync_requires_client_uuid(): void
    {
        Sanctum::actingAs(User::factory()->catechiste()->create());

        $this->postJson('/api/sync', [
            'operations' => [[
                'resource' => 'session',
                'client_updated_at' => '2026-10-04T08:00:00Z',
                'payload' => ['held_on' => '2026-10-04'],
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['operations.0.client_uuid']);
    }
}
