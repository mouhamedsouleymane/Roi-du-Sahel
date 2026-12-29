<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('evaluation_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('label', 120);
            $table->string('short_label', 30);
            $table->enum('bucket', ['MC', 'NC'])->default('MC');
            $table->decimal('default_coefficient', 4, 2)->default(1.00);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('order_index')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('evaluation_types')->insert([
            [
                'code' => 'DEVOIR',
                'label' => 'Devoir surveillé',
                'short_label' => 'DS',
                'bucket' => 'MC',
                'default_coefficient' => 1.00,
                'is_active' => true,
                'order_index' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'CONTROLE',
                'label' => 'Contrôle continu',
                'short_label' => 'CC',
                'bucket' => 'MC',
                'default_coefficient' => 1.00,
                'is_active' => true,
                'order_index' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'COMPOSITION',
                'label' => 'Composition',
                'short_label' => 'Composition',
                'bucket' => 'NC',
                'default_coefficient' => 2.00,
                'is_active' => true,
                'order_index' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'EXAMEN',
                'label' => 'Examen blanc',
                'short_label' => 'Examen',
                'bucket' => 'NC',
                'default_coefficient' => 2.00,
                'is_active' => true,
                'order_index' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation_types');
    }
};
