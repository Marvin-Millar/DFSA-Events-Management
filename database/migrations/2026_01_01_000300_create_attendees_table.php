<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('position')->nullable();
            $table->string('company')->nullable();
            $table->string('attendee_type')->default('delegate');
            $table->string('province')->nullable();
            $table->string('email');
            $table->string('mobile');
            $table->string('dietary_requirements')->nullable();
            $table->string('registration_status')->default('registered');
            $table->string('qr_token', 64)->unique()->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('popia_accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'email']);
            $table->index('registration_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendees');
    }
};
