<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catechesis_years', function (Blueprint $table) {
            $table->string('excused_absence_rule')->default('excluded');
            $table->string('evaluation_absence_rule')->default('excluded');
            $table->timestamp('deliberation_opened_at')->nullable();
            $table->timestamp('parish_validated_at')->nullable();
            $table->foreignId('parish_validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->string('frozen_excused_absence_rule')->default('excluded');
            $table->string('frozen_evaluation_absence_rule')->default('excluded');
            $table->string('snapshot_class_name')->nullable();
            $table->string('snapshot_site_name')->nullable();
            $table->string('snapshot_level_name')->nullable();
            $table->unsignedTinyInteger('snapshot_level_number')->nullable();
            $table->string('snapshot_catechist_name')->nullable();
            $table->string('snapshot_year_name')->nullable();
        });

        Schema::table('catechumens', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_from_enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('catechumens', function (Blueprint $table) {
            $table->dropConstrainedForeignId('archived_from_enrollment_id');
            $table->dropColumn('archived_at');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn([
                'frozen_excused_absence_rule',
                'frozen_evaluation_absence_rule',
                'snapshot_class_name',
                'snapshot_site_name',
                'snapshot_level_name',
                'snapshot_level_number',
                'snapshot_catechist_name',
                'snapshot_year_name',
            ]);
        });

        Schema::table('catechesis_years', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parish_validated_by');
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn([
                'excused_absence_rule',
                'evaluation_absence_rule',
                'deliberation_opened_at',
                'parish_validated_at',
                'closed_at',
            ]);
        });
    }
};
