<?php

namespace App\Console\Commands;

use App\Services\Dojo\DojoClient;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class DojoRegisterWebhook extends Command
{
    protected $signature = 'dojo:register-webhook {--url= : Public HTTPS URL (default: the dojo.webhook route)} {--list : Only list the webhooks already registered at Dojo}';

    protected $description = 'Register the payment_intent.status_updated webhook with Dojo and print its signing secret(s)';

    public function handle(DojoClient $dojo): int
    {
        // Show what is already registered (Dojo allows ONE webhook per event).
        $this->line('Webhooks already registered at Dojo:');
        try {
            $existing = Http::baseUrl(config('dojo.base_url'))
                ->withHeaders(['Authorization' => 'Basic ' . config('dojo.secret_key'), 'version' => config('dojo.version')])
                ->acceptJson()->timeout(20)->get('/webhooks');

            $this->line($existing->successful()
                ? $this->masked($existing->json())
                : 'Could not list them (HTTP ' . $existing->status() . '): ' . $existing->body());
        } catch (\Throwable $e) {
            $this->warn('Could not list them: ' . $e->getMessage());
        }

        if ($this->option('list')) {
            return self::SUCCESS;
        }

        $url = $this->option('url') ?: route('dojo.webhook');
        $this->newLine();
        $this->line("Registering: {$url}");

        if (! str_starts_with($url, 'https://')) {
            $this->error("Dojo only accepts public HTTPS URLs. Got: {$url}  (check APP_URL)");

            return self::FAILURE;
        }

        try {
            $response = $dojo->registerWebhook($url);
        } catch (RequestException $e) {
            // Print Dojo's WHOLE answer - the default exception message cuts it off.
            $this->error('Dojo rejected the webhook (HTTP ' . $e->response->status() . '):');
            $this->line($e->response->body());

            return self::FAILURE;
        }

        $this->info("Registered {$url}");
        $this->line(json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->newLine();
        $this->warn('Copy the signing secret into .env as DOJO_WEBHOOK_SECRETS=... then run: php artisan config:clear');
        $this->warn('Do not paste the secret anywhere public.');

        return self::SUCCESS;
    }

    /** Hide secret-looking values when listing, so output is safe to paste for support. */
    private function masked(mixed $data): string
    {
        $walk = function ($v) use (&$walk) {
            if (is_array($v)) {
                foreach ($v as $k => $x) {
                    $v[$k] = (is_string($k) && preg_match('/secret|value|key/i', $k)) ? '***hidden***' : $walk($x);
                }
            }

            return $v;
        };

        return json_encode($walk($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}