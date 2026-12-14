<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('timezone', 64)->default('Europe/Amsterdam')->after('locale');
            $table->boolean('notify_email')->default(true)->after('timezone');
            $table->boolean('notify_ntfy')->default(false)->after('notify_email');
            $table->string('ntfy_topic')->nullable()->after('notify_ntfy');
            $table->string('notification_webhook_url')->nullable()->after('ntfy_topic');
            $table->text('app_authentication_secret')->nullable()->after('notification_webhook_url');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'timezone', 'notify_email', 'notify_ntfy', 'ntfy_topic', 'notification_webhook_url',
                'app_authentication_secret', 'app_authentication_recovery_codes',
            ]);
        });
    }
};
