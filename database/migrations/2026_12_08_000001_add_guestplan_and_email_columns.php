<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_settings', function (Blueprint $t) {
            $t->boolean('send_confirmation_email')->default(true)->after('is_accepting');
            $t->boolean('guestplan_enabled')->default(false)->after('send_confirmation_email');
        });

        Schema::table('reservations', function (Blueprint $t) {
            $t->string('guestplan_status', 20)->nullable()->after('status');   // synced | failed | null = not sent
            $t->string('guestplan_id', 100)->nullable()->after('guestplan_status');
            $t->text('guestplan_error')->nullable()->after('guestplan_id');
            $t->timestamp('confirmation_sent_at')->nullable()->after('guestplan_error');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $t) {
            $t->dropColumn(['guestplan_status', 'guestplan_id', 'guestplan_error', 'confirmation_sent_at']);
        });
        Schema::table('reservation_settings', function (Blueprint $t) {
            $t->dropColumn(['send_confirmation_email', 'guestplan_enabled']);
        });
    }
};
