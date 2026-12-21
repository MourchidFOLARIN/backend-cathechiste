<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('masses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('catechesis_year_id')->constrained()->restrictOnDelete();
            $table->date('held_on');
            $table->string('label');
            $table->uuid('client_uuid')->nullable()->unique();
            $table->timestamp('client_updated_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['site_id', 'held_on']);
            $table->index(['catechesis_year_id', 'held_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('masses');
    }
};
