<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->string('type', 20);
            $table->string('display_name');
            $table->string('captain_name')->nullable();
            $table->string('email');
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_minor')->default(false);
            $table->string('guardian_name')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->string('status', 20)->default('waiting');
            $table->string('source', 20);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('decline_reason')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'number']);
            $table->index(['campaign_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
