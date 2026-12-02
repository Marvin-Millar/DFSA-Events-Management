<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendees', function (Blueprint $table) {
            // Two separate tokens on purpose:
            //   qr_token      — printed in the confirmation email, used for check-in
            //   contact_token — printed on the badge, opens the public contact card
            // The badge is shown to strangers, so it must not carry the check-in token.
            $table->string('contact_token', 64)->nullable()->unique()->after('qr_token');
        });

        DB::table('attendees')->whereNull('contact_token')->orderBy('id')
            ->each(function ($attendee) {
                DB::table('attendees')
                    ->where('id', $attendee->id)
                    ->update(['contact_token' => (string) Str::uuid()]);
            });
    }

    public function down(): void
    {
        Schema::table('attendees', function (Blueprint $table) {
            $table->dropColumn('contact_token');
        });
    }
};
