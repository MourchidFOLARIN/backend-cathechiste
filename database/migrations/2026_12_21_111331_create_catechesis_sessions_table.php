<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catechesis_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catechesis_class_id')->constrained('catechesis_classes')->restrictOnDelete();
            $table->foreignId('catechesis_year_id')->constrained()->restrictOnDelete();
            $table->date('held_on');
            $table->string('theme')->nullable();
            $table->string('status')->default('planned');
            $table->uuid('client_uuid')->nullable()->unique();
            $table->timestamp('client_updated_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['catechesis_class_id', 'held_on']);
            $table->index(['catechesis_year_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catechesis_sessions');
    }
};
