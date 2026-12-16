<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('tagline')->nullable();
            $table->text('story')->nullable();
            $table->date('event_date');
            $table->json('preset_amounts_cents');
            $table->unsignedInteger('min_amount_cents')->default(100);
            $table->unsignedInteger('max_amount_cents')->default(1_000_000);
            $table->unsignedInteger('votes_per_dollar')->default(1);
            $table->boolean('voting_enabled')->default(true);
            $table->boolean('registration_open')->default(false);
            $table->boolean('donations_open')->default(false);
            $table->unsignedInteger('next_number')->default(1);
            $table->text('legal_text')->nullable();
            $table->text('tax_text')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
