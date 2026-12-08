<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Physical tables in the restaurant (total tables = number of active rows here)
        Schema::create('restaurant_tables', function (Blueprint $t) {
            $t->id();
            $t->string('name', 50);
            $t->unsignedTinyInteger('seats');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // One-row booking rules
        Schema::create('reservation_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('slot_interval')->default(30);              // minutes between time slots
            $t->unsignedSmallInteger('dining_duration')->default(90);            // minutes a table is held
            $t->unsignedSmallInteger('advance_days')->default(30);               // how far ahead guests can book
            $t->unsignedSmallInteger('min_notice_minutes')->default(60);         // no bookings closer than this
            $t->unsignedSmallInteger('last_seating_before_close')->default(60);  // last slot = closing - this
            $t->boolean('is_accepting')->default(true);                          // master on/off switch
            $t->timestamps();
        });

        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 12)->unique();
            $t->foreignId('restaurant_table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
            $t->date('reservation_date');
            $t->time('start_time');
            $t->time('end_time');
            $t->unsignedTinyInteger('party_size');
            $t->string('name', 100);
            $t->string('email', 150);
            $t->string('phone', 25);
            $t->text('notes')->nullable();
            $t->string('status', 20)->default('confirmed'); // pending, confirmed, seated, completed, cancelled, no_show
            $t->timestamps();

            $t->index(['reservation_date', 'start_time']);
            $t->index('status');
        });

        DB::table('reservation_settings')->insert(['created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('reservation_settings');
        Schema::dropIfExists('restaurant_tables');
    }
};
