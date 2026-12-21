<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catechesis_class_id')->unique()->constrained('catechesis_classes')->restrictOnDelete();
            $table->foreignId('catechesis_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('validated_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('validated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_validations');
    }
};
