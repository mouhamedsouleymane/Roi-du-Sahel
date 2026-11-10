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
        Schema::table('pre_enrollments', function (Blueprint $table) {
            $table->string('guardian_first_name', 125)->nullable()->change();
            $table->string('relationship', 50)->nullable()->default('TUTEUR_LEGAL')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pre_enrollments', function (Blueprint $table) {
            $table->string('relationship', 50)->default('PERE')->change();
            $table->string('guardian_first_name', 125)->change();
        });
    }
};
