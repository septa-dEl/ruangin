<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('start_slot_id')->constrained('time_slots')->restrictOnDelete();
            $table->foreignId('end_slot_id')->constrained('time_slots')->restrictOnDelete();
            $table->string('title');
            $table->text('purpose');
            $table->string('purpose_type');
            $table->string('permit_document')->nullable();
            $table->date('date');
            $table->unsignedSmallInteger('participants');
            $table->string('status')->default('pending'); // pending|approved|rejected|cancelled
            $table->text('reject_reason')->nullable();
            $table->json('ai_suggestion')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
