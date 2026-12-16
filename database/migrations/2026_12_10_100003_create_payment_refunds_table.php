<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every refund an admin issues: who, how much, why, and Dojo's refund id. */
    public function up(): void
    {
        if (Schema::hasTable('payment_refunds')) {
            return;
        }

        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id')->index();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('GBP');
            $table->string('reason', 120);
            $table->text('notes')->nullable();
            $table->string('status', 16)->default('pending')->index();   // pending | succeeded | failed
            $table->string('provider_refund_id')->nullable();            // Dojo rfnd_...
            $table->string('idempotency_key')->unique();
            $table->string('error', 500)->nullable();
            $table->unsignedBigInteger('refunded_by')->nullable();       // admin user id
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Deliberately empty: refund records are financial history.
    }
};
