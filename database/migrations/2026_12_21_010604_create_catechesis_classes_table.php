<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catechesis_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catechesis_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('level_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['catechesis_year_id', 'site_id', 'level_id', 'name']);
            $table->index(['catechesis_year_id', 'site_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catechesis_classes');
    }
};
