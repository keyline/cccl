<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_otp_code', 6)->nullable();
            $table->string('admin_otp_hash', 64)->nullable();
            $table->timestamp('admin_otp_expires_at')->nullable();
            $table->timestamp('admin_otp_sent_at')->nullable();
            $table->unsignedTinyInteger('admin_otp_attempts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'admin_otp_code', 'admin_otp_hash', 'admin_otp_expires_at', 'admin_otp_sent_at', 'admin_otp_attempts',
        ]));
    }
};
