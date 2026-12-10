<?php

namespace App\Console\Commands;

use App\Services\Dojo\DojoClient;
use Illuminate\Console\Command;

class DojoRegisterWebhook extends Command
{
    protected $signature = 'dojo:register-webhook {--url= : Public HTTPS URL (default: the dojo.webhook route)}';

    protected $description = 'Register the payment_intent.status_updated webhook with Dojo and print its signing secret(s)';

    public function handle(DojoClient $dojo): int
    {
        $url = $this->option('url') ?: route('dojo.webhook');

        if (! str_starts_with($url, 'https://')) {
            $this->error("Dojo only accepts public HTTPS URLs. Got: {$url}  (check APP_URL)");

            return self::FAILURE;
        }

        $response = $dojo->registerWebhook($url);

        $this->info("Registered {$url}");
        $this->line(json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->newLine();
        $this->warn('Copy the secret "value" into .env as DOJO_WEBHOOK_SECRETS=... then run: php artisan config:clear');

        return self::SUCCESS;
    }
}
