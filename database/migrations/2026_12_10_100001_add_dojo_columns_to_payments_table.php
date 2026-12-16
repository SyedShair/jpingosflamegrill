<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Safe to run on a payments table that already has some of these columns
     * (e.g. a "provider" column you added earlier): each column is only added
     * if it is missing, and nothing existing is changed or dropped.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'provider')) {
                $table->string('provider', 20)->nullable();              // 'dojo' for card, null for COD
            }
            if (! Schema::hasColumn('payments', 'provider_reference')) {
                $table->string('provider_reference')->nullable();        // Dojo payment intent id (pi_...)
            }
            if (! Schema::hasColumn('payments', 'provider_status')) {
                $table->string('provider_status', 32)->nullable();       // raw Dojo status: Created, Captured...
            }
            if (! Schema::hasColumn('payments', 'card_brand')) {
                $table->string('card_brand', 32)->nullable();
            }
            if (! Schema::hasColumn('payments', 'card_last4')) {
                $table->string('card_last4', 4)->nullable();
            }
            if (! Schema::hasColumn('payments', 'auth_code')) {
                $table->string('auth_code', 32)->nullable();
            }
            if (! Schema::hasColumn('payments', 'refunded_amount')) {
                $table->decimal('refunded_amount', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('payments', 'paid_at')) {
                $table->timestamp('paid_at')->nullable();
            }
            if (! Schema::hasColumn('payments', 'failure_reason')) {
                $table->string('failure_reason')->nullable();
            }
        });

        // One payment row per Dojo payment intent. Skipped quietly if an index already exists.
        try {
            Schema::table('payments', function (Blueprint $table) {
                $table->unique('provider_reference', 'payments_provider_reference_unique');
            });
        } catch (\Throwable $e) {
            // already indexed - fine
        }
    }

    /** Deliberately empty: we cannot tell which columns were yours before this migration. */
    public function down(): void
    {
    }
};