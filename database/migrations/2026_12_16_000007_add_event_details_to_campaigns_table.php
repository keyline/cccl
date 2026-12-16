<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('event_time')->nullable()->after('event_date');
            $table->string('venue_name')->nullable()->after('event_time');
            $table->string('venue_address')->nullable()->after('venue_name');
            $table->string('ticket_text')->nullable()->after('venue_address');
            $table->text('schedule')->nullable()->after('ticket_text');
            $table->string('contact_phone', 30)->nullable()->after('schedule');
            $table->string('contact_email')->nullable()->after('contact_phone');
            // While false, the site says "These details are not final yet."
            $table->boolean('details_final')->default(false)->after('contact_email');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn([
                'event_time', 'venue_name', 'venue_address', 'ticket_text',
                'schedule', 'contact_phone', 'contact_email', 'details_final',
            ]);
        });
    }
};
