<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Desarrollo de mina: avance diario por obra con voladura, barrenación y explosivos (antes bd_desarrollo de SISAD). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mine_advances', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->date('advanced_on');
            $table->string('shift', 20)->nullable();
            $table->string('client', 60)->nullable();
            $table->string('area', 60)->nullable();
            $table->string('block', 60)->nullable();
            $table->string('work', 120);
            $table->decimal('section', 5, 2)->nullable();
            $table->decimal('advance', 6, 2);
            $table->unsignedSmallInteger('shots')->nullable();
            $table->decimal('hole_length', 5, 2)->nullable();
            $table->unsignedSmallInteger('holes_drilled')->nullable();
            $table->unsignedSmallInteger('anchors')->nullable();
            $table->string('notes', 300)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['advanced_on', 'work']);
        });

        Schema::create('mine_advance_explosives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mine_advance_id')->constrained('mine_advances')->cascadeOnDelete();
            $table->string('product', 60);
            $table->string('unit', 10)->nullable();
            $table->decimal('quantity', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mine_advance_explosives');
        Schema::dropIfExists('mine_advances');
    }
};
