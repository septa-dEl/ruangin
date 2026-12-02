<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Keputusan validator AI: asal (rules|llm), catatan singkat, dan tanda "perlu perhatian" untuk pemantauan admin.
            $table->string('decision_source', 10)->nullable()->after('reject_reason');
            $table->string('decision_note', 255)->nullable()->after('decision_source');
            $table->boolean('needs_attention')->default(false)->after('decision_note');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['decision_source', 'decision_note', 'needs_attention']);
        });
    }
};
