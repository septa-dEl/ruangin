<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Ringkasan 2 kalimat dari LLM untuk admin; null bila LLM tidak tersedia (tampilan memakai ringkasan aturan).
            $table->string('ai_summary', 400)->nullable()->after('decision_note');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('ai_summary');
        });
    }
};
