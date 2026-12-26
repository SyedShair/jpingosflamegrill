<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Adds ONE table that holds the points rules you edit in Admin > Points Rules. Nothing existing is changed. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gift_point_rules')) {
            return;
        }

        Schema::create('gift_point_rules', function (Blueprint $table) {
            $table->id();
            $table->decimal('points_per_pound', 8, 2)->default(1);
            $table->unsignedSmallInteger('expires_in_days')->default(90);
            $table->date('counting_starts_at')->nullable();
            $table->json('tiers');                       // [{"points":100,"value":5}, ...]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_point_rules');
    }
};
