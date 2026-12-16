<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * deals.discount_type is a MySQL ENUM that does not contain every value the
 * Deals manager saves:
 *   free_gift        -> free_item
 *   combo / bundle   -> fixed_price
 *   tiered_spend     -> free_delivery
 * Saving those deal types failed with "Data truncated for column discount_type".
 *
 * This ADDS the missing values and keeps every value (and the NULL/default
 * setting) that is already there. It does nothing if the column is not an
 * ENUM or already allows everything, so it is safe to run more than once.
 */
return new class extends Migration
{
    private array $needed = ['percentage', 'fixed_amount', 'fixed_price', 'free_item', 'free_delivery'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        if (! Schema::hasTable('deals') || ! Schema::hasColumn('deals', 'discount_type')) {
            return;
        }

        $col = DB::selectOne("SHOW COLUMNS FROM `deals` LIKE 'discount_type'");
        if (! $col || ! preg_match('/^enum\((.*)\)$/i', (string) $col->Type, $m)) {
            return; // varchar etc. - nothing to change
        }

        preg_match_all("/'((?:[^']|'')*)'/", $m[1], $vals);
        $existing = array_map(fn ($v) => str_replace("''", "'", $v), $vals[1]);
        $all = array_values(array_unique(array_merge($existing, $this->needed)));

        if (count($all) === count($existing)) {
            return; // already allows everything
        }

        $pdo  = DB::getPdo();
        $list = implode(',', array_map(fn ($v) => $pdo->quote($v), $all));
        $null = strtoupper((string) $col->Null) === 'YES' ? 'NULL' : 'NOT NULL';

        if ($col->Default !== null) {
            $default = 'DEFAULT '.$pdo->quote($col->Default);
        } else {
            $default = $null === 'NULL' ? 'DEFAULT NULL' : '';
        }

        DB::statement("ALTER TABLE `deals` MODIFY `discount_type` ENUM({$list}) {$null} {$default}");
    }

    public function down(): void
    {
        // Intentionally empty: removing values could break existing deals.
    }
};