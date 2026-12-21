<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->string('status')->default('graded');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('client_uuid')->nullable()->unique();
            $table->timestamp('client_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['evaluation_id', 'enrollment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
