<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_day_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('checked_in_at');
            $table->string('method')->default('qr');           // qr | manual
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One attendance per attendee per day — a second scan is a no-op,
            // not a duplicate row.
            $table->unique(['attendee_id', 'event_day_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
