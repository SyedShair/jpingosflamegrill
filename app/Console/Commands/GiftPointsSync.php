<?php

namespace App\Console\Commands;

use App\Services\GiftPoints\PointsService;
use Illuminate\Console\Command;

class GiftPointsSync extends Command
{
    protected $signature = 'giftpoints:sync';
    protected $description = 'Give gift-voucher points for completed orders that have not been counted yet';

    public function handle(PointsService $points): int
    {
        $n = $points->sync();
        $this->info("Recorded points for {$n} order(s).");

        return self::SUCCESS;
    }
}
