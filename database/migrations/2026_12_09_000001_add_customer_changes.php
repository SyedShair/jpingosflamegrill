<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_settings', function (Blueprint $t) {
            // Customers can change / cancel online until this many minutes before the booking starts.
            $t->unsignedSmallInteger('min_minutes_to_modify')->default(60)->after('min_notice_minutes');
        });

        Schema::table('reservations', function (Blueprint $t) {
            $t->timestamp('customer_updated_at')->nullable()->after('confirmation_sent_at');
            $t->timestamp('cancelled_at')->nullable()->after('customer_updated_at');
            $t->string('cancelled_by', 20)->nullable()->after('cancelled_at');   // customer | staff
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $t) {
            $t->dropColumn(['customer_updated_at', 'cancelled_at', 'cancelled_by']);
        });
        Schema::table('reservation_settings', function (Blueprint $t) {
            $t->dropColumn('min_minutes_to_modify');
        });
    }
};
