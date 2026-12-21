<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliberations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('catechesis_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('catechesis_class_id')->constrained('catechesis_classes')->restrictOnDelete();
            $table->string('decision_automatique');
            $table->string('decision_comite')->nullable();
            $table->string('committee_reason')->nullable();
            $table->date('committee_meeting_on')->nullable();
            $table->foreignId('committee_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('committee_recorded_at')->nullable();
            $table->string('decision_cure')->nullable();
            $table->string('cure_reason')->nullable();
            $table->foreignId('cure_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cure_recorded_at')->nullable();
            $table->string('decision_finale')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['catechesis_year_id', 'catechesis_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliberations');
    }
};
