<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('resource_type');
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->uuid('client_uuid')->nullable();
            $table->json('winning_payload');
            $table->json('losing_payload');
            $table->timestamp('winning_client_updated_at')->nullable();
            $table->timestamp('losing_client_updated_at')->nullable();
            $table->string('resolution')->default('latest_client_updated_at');
            $table->timestamps();

            $table->index(['resource_type', 'resource_id']);
            $table->index('client_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_conflicts');
    }
};
