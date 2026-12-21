<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catechumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('last_name');
            $table->string('first_names');
            $table->string('normalized_last_name');
            $table->date('birth_date');
            $table->string('birth_place');
            $table->string('sex', 1);
            $table->string('guardian_contact');
            $table->string('email')->nullable();
            $table->boolean('is_baptized')->default(false);
            $table->date('baptism_date')->nullable();
            $table->string('baptism_parish')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();

            $table->index(['normalized_last_name', 'birth_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catechumens');
    }
};
