<?php

namespace Tests\Feature;

use App\Enums\CatechesisYearStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\Attestation;
use App\Models\CatechesisSession;
use App\Models\CatechesisYear;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\Site;
use App\Models\User;
use App\Notifications\EvaluationScheduled;
use App\Services\WebPushSender;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Mockery\MockInterface;
use Tests\TestCase;

class EndToEndAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_annual_cycle_satisfies_the_six_acceptance_criteria(): void
    {
        $this->freezeTime();
        $this->seed(DatabaseSeeder::class);

        $this->mock(WebPushSender::class, function (MockInterface $mock): void {
            $mock->shouldReceive('isConfigured')->andReturn(true);
            $mock->shouldReceive('sendToUser')->atLeast()->once();
        });

        $adminToken = $this->login('admin', 'password');
        $cureToken = $this->login('cure', 'password');
        $directeurToken = $this->login('directeur', 'password');
        $this->flushAuthenticatedState();

        $year = CatechesisYear::query()->where('name', '2026-2027')->firstOrFail();
        $parish = Site::query()->where('name', 'Paroisse')->firstOrFail();
        $levels = Level::query()->orderBy('number')->get()->keyBy('number');

        $catechistLevel1 = $this->createCatechist($adminToken, 'catechiste.n1', 'Catéchiste Niveau 1', 'n1@paroisse.test');
        $catechistLevel4 = $this->createCatechist($adminToken, 'catechiste.n4', 'Catéchiste Niveau 4', 'n4@paroisse.test');
        $catechistLevel5 = $this->createCatechist($adminToken, 'catechiste.n5', 'Catéchiste Niveau 5', 'n5@paroisse.test');

        $classLevel1 = $this->createClass($cureToken, $year->id, $parish->id, $levels[1]->id, 'Niveau 1 A');
        $classLevel4 = $this->createClass($cureToken, $year->id, $parish->id, $levels[4]->id, 'Niveau 4 A');
        $classLevel5 = $this->createClass($cureToken, $year->id, $parish->id, $levels[5]->id, 'Niveau 5 A');

        $this->assignCatechist($cureToken, $catechistLevel1['id'], $year->id, $classLevel1);
        $this->assignCatechist($cureToken, $catechistLevel4['id'], $year->id, $classLevel4);
        $this->assignCatechist($cureToken, $catechistLevel5['id'], $year->id, $classLevel5);

        $this->asToken($cureToken)
            ->postJson('/api/years/'.$year->id.'/launch', ['reason' => 'Lancement de l\'année pilote'])
            ->assertOk()
            ->assertJsonPath('data.status', 'ouverte');

        $level1Admitted = $this->registerCatechumen($catechistLevel1['token'], $classLevel1, 'Koffi', 'Awa', '2014-03-12');
        $level1Refused = $this->registerCatechumen($catechistLevel1['token'], $classLevel1, 'Mensah', 'Joel', '2014-05-20');
        $level4Admitted = $this->registerCatechumen($catechistLevel4['token'], $classLevel4, 'Agbo', 'Marie', '2011-01-08');
        $level5Admitted = $this->registerCatechumen($catechistLevel5['token'], $classLevel5, 'Dossou', 'Paul', '2010-07-02');
        $level5Refused = $this->registerCatechumen($catechistLevel5['token'], $classLevel5, 'Hounkpe', 'Rita', '2010-09-18');

        $sessionUuid = '550e8400-e29b-41d4-a716-446655440101';
        $attendanceUuid = '550e8400-e29b-41d4-a716-446655440102';
        $sessionOperation = [
            'resource' => 'session',
            'client_uuid' => $sessionUuid,
            'client_updated_at' => '2026-10-04T08:00:00Z',
            'payload' => [
                'catechesis_class_id' => $classLevel1,
                'held_on' => '2026-10-04',
                'theme' => 'Séance hors-ligne',
                'status' => 'held',
            ],
        ];

        $firstSync = $this->asToken($catechistLevel1['token'])
            ->postJson('/api/sync', ['operations' => [$sessionOperation]])
            ->assertOk();

        $this->assertSame('applied', $firstSync->json('results.0.status'));
        $sessionId = (int) $firstSync->json('results.0.record.id');

        $syncPayload = [
            'operations' => [
                $sessionOperation,
                [
                    'resource' => 'attendance',
                    'client_uuid' => $attendanceUuid,
                    'client_updated_at' => '2026-10-04T08:05:00Z',
                    'payload' => [
                        'enrollment_id' => $level1Admitted['enrollment_id'],
                        'catechesis_session_id' => $sessionId,
                        'status' => 'present',
                    ],
                ],
            ],
        ];

        $this->asToken($catechistLevel1['token'])
            ->postJson('/api/sync', $syncPayload)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate')
            ->assertJsonPath('results.1.status', 'applied');

        $this->asToken($catechistLevel1['token'])
            ->postJson('/api/sync', $syncPayload)
            ->assertOk()
            ->assertJsonPath('results.0.status', 'duplicate')
            ->assertJsonPath('results.1.status', 'duplicate');

        $this->assertSame(1, CatechesisSession::query()->where('client_uuid', $sessionUuid)->count());
        $this->assertSame(1, Attendance::query()->where('client_uuid', $attendanceUuid)->count());

        $this->recordSessionAndAttendance($catechistLevel1['token'], $classLevel1, $level1Refused['enrollment_id'], '2026-10-04', 'present', '550e8400-e29b-41d4-a716-446655440103', $sessionId);
        $sessionLevel4 = $this->recordSessionAndAttendance($catechistLevel4['token'], $classLevel4, $level4Admitted['enrollment_id'], '2026-10-05', 'present', '550e8400-e29b-41d4-a716-446655440104');
        $sessionLevel5Admitted = $this->recordSessionAndAttendance($catechistLevel5['token'], $classLevel5, $level5Admitted['enrollment_id'], '2026-10-06', 'present', '550e8400-e29b-41d4-a716-446655440105');
        $this->recordSessionAndAttendance($catechistLevel5['token'], $classLevel5, $level5Refused['enrollment_id'], '2026-10-06', 'present', '550e8400-e29b-41d4-a716-446655440106', $sessionLevel5Admitted);

        $this->asToken($catechistLevel1['token'])
            ->postJson('/api/notifications/push-subscriptions', [
                'endpoint' => 'https://push.example.test/catechiste-n1',
                'public_key' => 'public-key',
                'auth_token' => 'auth-token',
            ])
            ->assertCreated();

        $evaluationId = (int) $this->asToken($directeurToken)
            ->postJson('/api/evaluations', [
                'catechesis_year_id' => $year->id,
                'title' => 'Devoir annuel',
                'held_on' => '2026-11-15',
                'coefficient' => 1,
                'level_ids' => [$levels[1]->id, $levels[4]->id, $levels[5]->id],
                'reason' => 'Calendrier du premier trimestre',
            ])
            ->assertCreated()
            ->json('data.id');

        $catechistUser = User::query()->findOrFail($catechistLevel1['id']);
        $this->assertSame(1, $catechistUser->fresh()->notifications()->count());
        $this->assertSame(EvaluationScheduled::class, $catechistUser->fresh()->notifications()->first()->type);
        $this->assertSame('Devoir annuel', $catechistUser->fresh()->notifications()->first()->data['title']);

        $this->asToken($catechistLevel1['token'])
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $this->assertCount(3, $transport->messages());
        $this->assertTrue(
            $transport->messages()->contains(
                fn ($sent): bool => str_contains((string) $sent->getOriginalMessage()->getSubject(), 'Devoir annuel')
            )
        );

        $this->recordGrade($catechistLevel1['token'], $evaluationId, $level1Admitted['enrollment_id'], 14);
        $this->recordGrade($catechistLevel1['token'], $evaluationId, $level1Refused['enrollment_id'], 6);
        $this->recordGrade($catechistLevel4['token'], $evaluationId, $level4Admitted['enrollment_id'], 15);
        $this->recordGrade($catechistLevel5['token'], $evaluationId, $level5Admitted['enrollment_id'], 16);
        $this->recordGrade($catechistLevel5['token'], $evaluationId, $level5Refused['enrollment_id'], 5);

        $this->asToken($cureToken)
            ->getJson('/api/results/'.$level1Admitted['enrollment_id'])
            ->assertOk()
            ->assertJsonPath('data.weighted_average', '14.00')
            ->assertJsonPath('data.attendance_rate', '100.00')
            ->assertJsonPath('data.decision_automatique', 'admis');

        $this->asToken($cureToken)
            ->getJson('/api/results/'.$level1Refused['enrollment_id'])
            ->assertOk()
            ->assertJsonPath('data.weighted_average', '6.00')
            ->assertJsonPath('data.decision_automatique', 'refuse');

        $this->asToken($directeurToken)
            ->postJson('/api/deliberations/open', [
                'catechesis_year_id' => $year->id,
                'reason' => 'Ouverture de la délibération annuelle',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'en_deliberation');

        $this->recordCommitteeDecision($directeurToken, $level1Admitted['enrollment_id'], 'admis');
        $this->recordCommitteeDecision($directeurToken, $level1Refused['enrollment_id'], 'refuse');
        $this->recordCommitteeDecision($directeurToken, $level4Admitted['enrollment_id'], 'admis');
        $this->recordCommitteeDecision($directeurToken, $level5Admitted['enrollment_id'], 'admis');
        $this->recordCommitteeDecision($directeurToken, $level5Refused['enrollment_id'], 'refuse');

        $this->asToken($cureToken)
            ->postJson('/api/deliberations/'.$level4Admitted['enrollment_id'].'/cure', [
                'decision' => 'refuse',
                'reason' => 'Absences répétées à vérifier',
            ])
            ->assertOk()
            ->assertJsonPath('data.decision_cure', 'refuse')
            ->assertJsonPath('data.decision_automatique', 'admis');

        $this->asToken($cureToken)
            ->postJson('/api/deliberations/'.$level4Admitted['enrollment_id'].'/cure', [
                'decision' => 'admis',
                'reason' => 'Progression confirmée après entretien',
            ])
            ->assertOk()
            ->assertJsonPath('data.decision_cure', 'admis');

        $this->asToken($cureToken)
            ->postJson('/api/deliberations/validate-class', ['catechesis_class_id' => $classLevel1])
            ->assertOk();

        $incomplete = $this->asToken($cureToken)
            ->postJson('/api/closure/'.$year->id, ['reason' => 'Tentative avant validation complète'])
            ->assertUnprocessable()
            ->assertJsonPath('complete', false);

        $this->assertNotEmpty($incomplete->json('anomalies'));
        $this->assertTrue(collect($incomplete->json('anomalies'))->contains(fn (array $anomaly): bool => $anomaly['type'] === 'class_not_validated'));
        $this->assertSame(CatechesisYearStatus::EnDeliberation, $year->fresh()->status);

        $this->asToken($cureToken)
            ->postJson('/api/deliberations/validate-class', ['catechesis_class_id' => $classLevel4])
            ->assertOk();
        $this->asToken($cureToken)
            ->postJson('/api/deliberations/validate-class', ['catechesis_class_id' => $classLevel5])
            ->assertOk();
        $this->asToken($cureToken)
            ->postJson('/api/deliberations/validate-site', [
                'catechesis_year_id' => $year->id,
                'site_id' => $parish->id,
            ])
            ->assertOk();
        $this->asToken($cureToken)
            ->postJson('/api/deliberations/validate-parish', [
                'catechesis_year_id' => $year->id,
            ])
            ->assertOk();

        $nextYearId = (int) $this->asToken($directeurToken)
            ->postJson('/api/years', [
                'name' => '2027-2028',
                'starts_on' => '2027-09-01',
                'ends_on' => '2028-06-30',
                'reason' => 'Préparation de l\'année suivante',
            ])
            ->assertCreated()
            ->json('data.id');

        $nextClassLevel1 = $this->createClass($cureToken, $nextYearId, $parish->id, $levels[1]->id, 'Niveau 1 B');
        $nextClassLevel2 = $this->createClass($cureToken, $nextYearId, $parish->id, $levels[2]->id, 'Niveau 2 A');
        $nextClassLevel5 = $this->createClass($cureToken, $nextYearId, $parish->id, $levels[5]->id, 'Niveau 5 B');

        $this->asToken($cureToken)
            ->postJson('/api/years/'.$year->id.'/closure', ['reason' => 'Clôture annuelle après validation paroissiale'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cloturee');

        $this->assertDatabaseHas('enrollments', [
            'catechumen_id' => $level1Admitted['catechumen_id'],
            'catechesis_class_id' => $nextClassLevel2,
            'catechesis_year_id' => $nextYearId,
            'status' => EnrollmentStatus::Provisional->value,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'catechumen_id' => $level1Refused['catechumen_id'],
            'catechesis_class_id' => $nextClassLevel1,
            'catechesis_year_id' => $nextYearId,
            'status' => EnrollmentStatus::Provisional->value,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'catechumen_id' => $level4Admitted['catechumen_id'],
            'catechesis_class_id' => $nextClassLevel5,
            'catechesis_year_id' => $nextYearId,
            'status' => EnrollmentStatus::Provisional->value,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'catechumen_id' => $level5Refused['catechumen_id'],
            'catechesis_class_id' => $nextClassLevel5,
            'catechesis_year_id' => $nextYearId,
            'status' => EnrollmentStatus::Provisional->value,
        ]);
        $this->assertSame(0, Enrollment::query()->where('catechumen_id', $level5Admitted['catechumen_id'])->where('catechesis_year_id', $nextYearId)->count());
        $this->assertNotNull(Catechumen::query()->find($level5Admitted['catechumen_id'])?->archived_at);
        $this->assertFalse(Level::query()->where('number', 6)->exists());

        $attestation = Attestation::query()->where('enrollment_id', $level5Admitted['enrollment_id'])->firstOrFail();
        $pdf = $this->asToken($cureToken)->get('/api/attestations/'.$attestation->id.'/download');
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $bulletinJson = $this->asToken($cureToken)
            ->getJson('/api/reports/enrollments/'.$level1Admitted['enrollment_id'].'/bulletin')
            ->assertOk()
            ->assertJsonPath('data.from_snapshot', true)
            ->assertJsonPath('data.class.name', 'Niveau 1 A')
            ->json('data');
        $bulletinPdf = $this->asToken($cureToken)
            ->get('/api/reports/enrollments/'.$level1Admitted['enrollment_id'].'/bulletin.pdf')
            ->assertOk()
            ->getContent();

        $this->asToken($cureToken)
            ->patchJson('/api/sites/'.$parish->id, ['name' => 'Paroisse renommée'])
            ->assertOk();
        $this->asToken($adminToken)
            ->patchJson('/api/users/'.$catechistLevel1['id'], ['name' => 'Catéchiste renommé'])
            ->assertOk();
        $this->asToken($cureToken)
            ->patchJson('/api/classes/'.$classLevel1, ['name' => 'Classe renommée'])
            ->assertForbidden();

        $this->assignCatechist($cureToken, $catechistLevel1['id'], $nextYearId, $nextClassLevel1);
        $this->assignCatechist($cureToken, $catechistLevel1['id'], $nextYearId, $nextClassLevel2);
        $this->assignCatechist($cureToken, $catechistLevel5['id'], $nextYearId, $nextClassLevel5);

        $this->asToken($cureToken)
            ->postJson('/api/years/'.$nextYearId.'/launch', ['reason' => 'Lancement de la deuxième année'])
            ->assertOk();

        $year2Enrollments = Enrollment::query()
            ->where('catechesis_year_id', $nextYearId)
            ->where('status', EnrollmentStatus::Active)
            ->orderBy('id')
            ->get();

        $this->assertCount(4, $year2Enrollments);

        $year2EvaluationId = (int) $this->asToken($directeurToken)
            ->postJson('/api/evaluations', [
                'catechesis_year_id' => $nextYearId,
                'title' => 'Devoir année 2',
                'held_on' => '2027-11-15',
                'catechesis_class_ids' => [$nextClassLevel1, $nextClassLevel2, $nextClassLevel5],
                'reason' => 'Calendrier de la deuxième année',
            ])
            ->assertCreated()
            ->json('data.id');

        $year2Sessions = [];
        foreach ([$nextClassLevel1, $nextClassLevel2, $nextClassLevel5] as $index => $classId) {
            $token = $classId === $nextClassLevel5 ? $catechistLevel5['token'] : $catechistLevel1['token'];
            $year2Sessions[$classId] = (int) $this->asToken($token)
                ->postJson('/api/sessions', [
                    'catechesis_class_id' => $classId,
                    'held_on' => '2027-10-10',
                    'theme' => 'Séance année 2',
                    'status' => 'held',
                ])
                ->assertCreated()
                ->json('data.id');
            $this->assertGreaterThan(0, $year2Sessions[$classId]);
        }

        foreach ($year2Enrollments as $index => $enrollment) {
            $classId = $enrollment->catechesis_class_id;
            $token = $classId === $nextClassLevel5 ? $catechistLevel5['token'] : $catechistLevel1['token'];
            $this->asToken($token)
                ->postJson('/api/attendances', [
                    'enrollment_id' => $enrollment->id,
                    'catechesis_session_id' => $year2Sessions[$classId],
                    'status' => 'present',
                    'client_uuid' => sprintf('550e8400-e29b-41d4-a716-44665544%04d', 200 + $index),
                ])
                ->assertCreated();
            $this->recordGrade($token, $year2EvaluationId, $enrollment->id, 13);
        }

        $this->asToken($directeurToken)
            ->postJson('/api/deliberations/open', [
                'catechesis_year_id' => $nextYearId,
                'reason' => 'Délibération de la deuxième année',
            ])
            ->assertOk();

        foreach ($year2Enrollments as $enrollment) {
            $this->recordCommitteeDecision($directeurToken, $enrollment->id, 'admis');
        }

        foreach ([$nextClassLevel1, $nextClassLevel2, $nextClassLevel5] as $classId) {
            $this->asToken($cureToken)
                ->postJson('/api/deliberations/validate-class', ['catechesis_class_id' => $classId])
                ->assertOk();
        }

        $this->asToken($cureToken)
            ->postJson('/api/years/'.$nextYearId.'/closure', ['reason' => 'Clôture de la deuxième année'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cloturee');

        $bulletinJsonAfter = $this->asToken($cureToken)
            ->getJson('/api/reports/enrollments/'.$level1Admitted['enrollment_id'].'/bulletin')
            ->assertOk()
            ->json('data');
        $bulletinPdfAfter = $this->asToken($cureToken)
            ->get('/api/reports/enrollments/'.$level1Admitted['enrollment_id'].'/bulletin.pdf')
            ->assertOk()
            ->getContent();

        $this->assertSame($bulletinJson, $bulletinJsonAfter);
        $this->assertSame('Niveau 1 A', $bulletinJsonAfter['class']['name']);
        $this->assertSame('Catéchiste Niveau 1', $bulletinJsonAfter['class']['catechist_name']);
        $this->assertSame('Paroisse', $bulletinJsonAfter['class']['site_name']);
        $this->assertSame($this->pdfContentFingerprint($bulletinPdf), $this->pdfContentFingerprint($bulletinPdfAfter));
        $this->assertGreaterThan(0, $sessionLevel4);
    }

    private function login(string $identifier, string $password): string
    {
        $this->flushAuthenticatedState();

        return (string) $this->postJson('/api/auth/login', [
            'identifier' => $identifier,
            'password' => $password,
        ])->assertOk()->json('token');
    }

    private function asToken(string $token): static
    {
        $this->flushAuthenticatedState();

        return $this->withToken($token);
    }

    private function flushAuthenticatedState(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
    }

    private function pdfContentFingerprint(string $pdf): string
    {
        $normalized = preg_replace('/\/CreationDate \(D:[^)]+\)/', '/CreationDate ()', $pdf) ?? $pdf;
        $normalized = preg_replace('/\/ModDate \(D:[^)]+\)/', '/ModDate ()', $normalized) ?? $normalized;

        return preg_replace('/\/ID\s*\[<[0-9a-fA-F]+><[0-9a-fA-F]+>\]/', '/ID []', $normalized) ?? $normalized;
    }

    /**
     * @return array{id: int, token: string}
     */
    private function createCatechist(string $adminToken, string $username, string $name, string $email): array
    {
        $created = $this->asToken($adminToken)
            ->postJson('/api/users', [
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'role' => 'catechiste',
            ])
            ->assertCreated();

        $temporaryPassword = (string) $created->json('temporary_password');
        $token = $this->login($username, $temporaryPassword);

        $this->asToken($token)
            ->postJson('/api/auth/change-password', [
                'current_password' => $temporaryPassword,
                'password' => 'NouveauPass1',
                'password_confirmation' => 'NouveauPass1',
            ])
            ->assertOk();

        return [
            'id' => (int) $created->json('user.id'),
            'token' => $this->login($username, 'NouveauPass1'),
        ];
    }

    private function createClass(string $cureToken, int $yearId, int $siteId, int $levelId, string $name): int
    {
        return (int) $this->asToken($cureToken)
            ->postJson('/api/classes', [
                'catechesis_year_id' => $yearId,
                'site_id' => $siteId,
                'level_id' => $levelId,
                'name' => $name,
            ])
            ->assertCreated()
            ->json('data.id');
    }

    private function assignCatechist(string $cureToken, int $userId, int $yearId, int $classId): void
    {
        $this->asToken($cureToken)
            ->postJson('/api/assignments', [
                'type' => 'catechiste',
                'user_id' => $userId,
                'catechesis_year_id' => $yearId,
                'catechesis_class_id' => $classId,
            ])
            ->assertCreated();
    }

    /**
     * @return array{catechumen_id: int, enrollment_id: int}
     */
    private function registerCatechumen(string $catechistToken, int $classId, string $lastName, string $firstNames, string $birthDate): array
    {
        $created = $this->asToken($catechistToken)
            ->postJson('/api/catechumens', [
                'last_name' => $lastName,
                'first_names' => $firstNames,
                'birth_date' => $birthDate,
                'birth_place' => 'Cotonou',
                'sex' => 'F',
                'guardian_contact' => '90000000',
                'email' => strtolower($firstNames).'.'.strtolower($lastName).'@example.test',
                'is_baptized' => false,
                'catechesis_class_id' => $classId,
            ])
            ->assertCreated();

        $catechumenId = (int) $created->json('catechumen.id');
        $enrollmentId = (int) $this->asToken($catechistToken)
            ->getJson('/api/catechumens/'.$catechumenId)
            ->assertOk()
            ->json('data.enrollments.0.id');

        return [
            'catechumen_id' => $catechumenId,
            'enrollment_id' => $enrollmentId,
        ];
    }

    private function recordSessionAndAttendance(
        string $token,
        int $classId,
        int $enrollmentId,
        string $heldOn,
        string $status,
        string $uuidSuffix,
        ?int $existingSessionId = null,
    ): int {
        $sessionId = $existingSessionId ?? (int) $this->asToken($token)
            ->postJson('/api/sessions', [
                'catechesis_class_id' => $classId,
                'held_on' => $heldOn,
                'theme' => 'Séance',
                'status' => 'held',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->asToken($token)
            ->postJson('/api/attendances', [
                'enrollment_id' => $enrollmentId,
                'catechesis_session_id' => $sessionId,
                'status' => $status,
                'client_uuid' => $uuidSuffix,
            ])
            ->assertCreated();

        return $sessionId;
    }

    private function recordGrade(string $token, int $evaluationId, int $enrollmentId, float $score): void
    {
        $this->asToken($token)
            ->postJson('/api/grades', [
                'evaluation_id' => $evaluationId,
                'enrollment_id' => $enrollmentId,
                'score' => $score,
            ])
            ->assertCreated();
    }

    private function recordCommitteeDecision(string $directeurToken, int $enrollmentId, string $decision): void
    {
        $this->asToken($directeurToken)
            ->putJson('/api/deliberations/'.$enrollmentId, [
                'decision' => $decision,
                'committee_meeting_on' => '2027-06-15',
                'reason' => 'Décision du comité',
            ])
            ->assertOk();
    }
}
