<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('catechesis_session_id')->nullable()->constrained('catechesis_sessions')->cascadeOnDelete();
            $table->foreignId('mass_id')->nullable()->constrained('masses')->cascadeOnDelete();
            $table->string('status');
            $table->string('justification_reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->timestamp('client_updated_at')->nullable();
            $table->timestamps();

            $table->index(['enrollment_id', 'status']);
        });

        DB::statement('CREATE UNIQUE INDEX attendances_enrollment_session_unique ON attendances (enrollment_id, catechesis_session_id) WHERE catechesis_session_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX attendances_enrollment_mass_unique ON attendances (enrollment_id, mass_id) WHERE mass_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
