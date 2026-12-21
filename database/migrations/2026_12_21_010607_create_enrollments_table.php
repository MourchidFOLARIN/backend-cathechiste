<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catechumen_id')->constrained()->restrictOnDelete();
            $table->foreignId('catechesis_class_id')->constrained('catechesis_classes')->restrictOnDelete();
            $table->foreignId('catechesis_year_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('active');
            $table->decimal('frozen_min_average', 5, 2);
            $table->decimal('frozen_min_attendance_rate', 5, 2);
            $table->decimal('frozen_session_weight', 5, 2);
            $table->decimal('frozen_mass_weight', 5, 2);
            $table->decimal('frozen_default_coefficient', 5, 2);
            $table->timestamp('enrolled_at');
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('transferred_from_enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $table->string('transfer_reason')->nullable();
            $table->timestamps();

            $table->index(['catechumen_id', 'catechesis_year_id', 'status']);
            $table->index(['catechesis_class_id', 'status']);
        });

        DB::statement("CREATE UNIQUE INDEX enrollments_one_active_per_year ON enrollments (catechumen_id, catechesis_year_id) WHERE status = 'active'");
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
