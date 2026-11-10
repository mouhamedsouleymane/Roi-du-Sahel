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
        Schema::table('students', function (Blueprint $table) {
            $table->string('birth_place', 125)->nullable()->change();
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->string('first_name', 125)->nullable()->change();
            $table->string('relationship', 50)->nullable()->default('TUTEUR_LEGAL')->change();
            $table->string('city', 125)->nullable()->default('Niamey')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guardians', function (Blueprint $table) {
            $table->string('city', 125)->default('Niamey')->change();
            $table->string('relationship', 50)->default('PERE')->change();
            $table->string('first_name', 125)->change();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('birth_place', 125)->change();
        });
    }
};
