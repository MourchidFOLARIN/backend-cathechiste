<?php

namespace Database\Factories;

use App\Models\SyncConflict;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SyncConflict>
 */
class SyncConflictFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'resource_type' => 'attendance',
            'resource_id' => 1,
            'client_uuid' => fake()->uuid(),
            'winning_payload' => ['status' => 'present'],
            'losing_payload' => ['status' => 'absent'],
            'winning_client_updated_at' => now(),
            'losing_client_updated_at' => now()->subHour(),
            'resolution' => 'latest_client_updated_at',
        ];
    }
}
