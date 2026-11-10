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
        Schema::create('school_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('category', 40)->default('MESSAGE'); // MESSAGE, ABSENCE, RETARD, SCOLARITE, BULLETIN, CONVOCATION, REUNION, EXAMEN, ANNONCE
            $table->string('subject', 191);
            $table->text('body');
            $table->boolean('is_from_school')->default(true);
            $table->boolean('is_automated')->default(false);
            $table->boolean('is_broadcast')->default(false);
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['guardian_id', 'created_at']);
            $table->index(['student_id', 'category']);
            $table->index(['is_broadcast', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_messages');
    }
};
