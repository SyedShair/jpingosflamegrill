<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('search_logs')) {
            return;
        }

        Schema::create('search_logs', function (Blueprint $t) {
            $t->id();
            $t->string('term', 80)->index();        // lower-case, trimmed
            $t->string('visitor_key', 40)->index(); // hash of session/IP/browser - no personal data stored
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_logs');
    }
};
