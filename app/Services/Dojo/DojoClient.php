<?php

namespace App\Services\Dojo;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin wrapper around the Dojo REST API (https://docs.dojo.tech).
 * Money is always in MINOR units (pence): 1000 = GBP 10.00.
 */
class DojoClient
{
    private function http(): PendingRequest
    {
        $key = config('dojo.secret_key');

        if (! $key) {
            throw new RuntimeException('DOJO_SECRET_KEY is not set in .env');
        }

        return Http::baseUrl(config('dojo.base_url'))
            ->withHeaders([
                // Dojo wants the literal "Basic <secret key>" - NOT base64.
                'Authorization' => 'Basic ' . $key,
                'version'       => config('dojo.version'),
            ])
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    /** @return array<string,mixed> */
    public function createPaymentIntent(array $payload): array
    {
        try {
            return $this->http()->post('/payment-intents', $payload)->throw()->json();
        } catch (RequestException $e) {
            // Full Dojo reply plus which key / API version this web request actually used,
            // so a 401/403 can be traced without guessing. Only the last 4 characters of the key are logged.
            Log::error('Dojo: payment intent request rejected', [
                'status'   => $e->response?->status(),
                'body'     => $e->response?->body(),
                'key_tail' => substr((string) config('dojo.secret_key'), -4),
                'key_type' => str_starts_with((string) config('dojo.secret_key'), 'sk_prod_') ? 'live' : 'sandbox/other',
                'version'  => config('dojo.version'),
                'base_url' => config('dojo.base_url'),
            ]);

            throw $e;
        }
    }

    /** @return array<string,mixed> */
    public function getPaymentIntent(string $id): array
    {
        return $this->http()->get('/payment-intents/' . urlencode($id))->throw()->json();
    }

    /** Created -> Canceled. Only valid while nothing has been paid. */
    public function cancelPaymentIntent(string $id): void
    {
        $this->http()->delete('/payment-intents/' . urlencode($id))->throw();
    }

    /** @return array<string,mixed> */
    public function registerWebhook(string $url, array $events = ['payment_intent.status_updated']): array
    {
        return $this->http()->post('/webhooks', ['events' => $events, 'url' => $url])->throw()->json();
    }

    /**
     * Dojo signs the RAW body with HMAC-SHA256 and sends it in the
     * "dojo-signature" header as:  sha256=AB-CD-EF-...  (upper-case hex pairs
     * joined by hyphens).
     */
    public function expectedSignature(string $rawBody, string $secret): string
    {
        return 'sha256=' . implode('-', str_split(strtoupper(hash_hmac('sha256', $rawBody, $secret)), 2));
    }

    public function verifySignature(string $rawBody, ?string $header): bool
    {
        if (! $header) {
            return false;
        }

        foreach (config('dojo.webhook_secrets', []) as $secret) {
            if (hash_equals($this->expectedSignature($rawBody, $secret), trim($header))) {
                return true;
            }
        }

        return false;
    }
}
