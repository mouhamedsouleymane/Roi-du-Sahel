<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->addIndexIfMissing('enrollments', ['academic_year_id', 'status', 'class_id'], 'idx_enrollments_year_status_class');
        $this->addIndexIfMissing('teacher_assignments', ['academic_year_id', 'teacher_id', 'class_id'], 'idx_ta_year_teacher_class');
        $this->addIndexIfMissing('attendances', ['academic_year_id', 'class_id', 'attendance_date'], 'idx_attendances_year_class_date');
        $this->addIndexIfMissing('grades', ['evaluation_id', 'student_id'], 'idx_grades_eval_student');
        $this->addIndexIfMissing('periods', ['academic_year_id', 'order'], 'idx_periods_year_order');
        $this->addIndexIfMissing('evaluations', ['period_id', 'class_id', 'subject_id'], 'idx_evaluations_period_class_subject');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropIndexIfExists('enrollments', 'idx_enrollments_year_status_class');
        $this->dropIndexIfExists('teacher_assignments', 'idx_ta_year_teacher_class');
        $this->dropIndexIfExists('attendances', 'idx_attendances_year_class_date');
        $this->dropIndexIfExists('grades', 'idx_grades_eval_student');
        $this->dropIndexIfExists('periods', 'idx_periods_year_order');
        $this->dropIndexIfExists('evaluations', 'idx_evaluations_period_class_subject');
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table) || Schema::hasIndex($table, $indexName)) {
            return;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName): void {
            $blueprint->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasIndex($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropIndex($indexName);
        });
    }
};
