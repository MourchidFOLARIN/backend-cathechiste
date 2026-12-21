<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catechesis_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('validated_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('validated_at');
            $table->timestamps();

            $table->unique(['catechesis_year_id', 'site_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_validations');
    }
};
