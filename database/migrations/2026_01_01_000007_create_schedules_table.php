<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('start_slot_id')->constrained('time_slots')->restrictOnDelete();
            $table->foreignId('end_slot_id')->constrained('time_slots')->restrictOnDelete();
            $table->string('course_name');
            $table->string('class_name');
            $table->string('lecturer');
            $table->unsignedTinyInteger('day_of_week'); // ISO 1 (Senin) - 7 (Minggu)
            $table->string('semester');
            $table->timestamps();

            $table->index(['room_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
