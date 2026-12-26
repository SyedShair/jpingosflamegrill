<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Adds ONE new table. Nothing existing is changed or dropped. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_points')) {
            return;
        }

        Schema::create('customer_points', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            // one "earned" row per order: the unique key is what stops an order paying points twice
            $table->unsignedBigInteger('order_id')->nullable()->unique();
            $table->string('type', 12);                 // earned | redeemed
            $table->integer('points');                  // + earned, - redeemed
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->string('note', 190)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_points');
    }
};
