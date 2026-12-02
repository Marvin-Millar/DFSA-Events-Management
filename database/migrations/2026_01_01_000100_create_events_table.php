<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->string('banner')->nullable();
            $table->string('partner_logo')->nullable();
            $table->string('format')->default('in_person');
            $table->string('venue')->nullable();
            $table->string('address')->nullable();
            $table->string('map_url')->nullable();
            $table->string('online_url')->nullable();
            $table->string('agenda_pdf')->nullable();
            $table->date('rsvp_closing_date')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status')->default('draft');
            $table->string('contact_email')->nullable();
            $table->timestamps();

            $table->index(['status', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
