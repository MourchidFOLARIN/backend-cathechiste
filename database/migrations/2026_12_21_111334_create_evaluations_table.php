<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catechesis_year_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->date('held_on');
            $table->decimal('max_score', 5, 2)->default(20);
            $table->decimal('coefficient', 5, 2)->default(1);
            $table->string('status')->default('planned');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['catechesis_year_id', 'held_on']);
            $table->index(['catechesis_year_id', 'status']);
        });

        Schema::create('evaluation_level', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_id')->constrained()->restrictOnDelete();
            $table->unique(['evaluation_id', 'level_id']);
        });

        Schema::create('evaluation_catechesis_class', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('catechesis_class_id')->constrained('catechesis_classes')->restrictOnDelete();
            $table->unique(['evaluation_id', 'catechesis_class_id'], 'evaluation_class_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_catechesis_class');
        Schema::dropIfExists('evaluation_level');
        Schema::dropIfExists('evaluations');
    }
};
