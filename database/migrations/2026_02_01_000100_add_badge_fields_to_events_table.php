<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // The badge design prints the event name over two weights. Leave both
            // blank and the badge simply wraps the event name in bold.
            $table->string('badge_title')->nullable()->after('agenda_pdf');
            $table->string('badge_subtitle')->nullable()->after('badge_title');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['badge_title', 'badge_subtitle']);
        });
    }
};
