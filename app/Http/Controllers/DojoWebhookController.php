<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Dojo\DojoClient;
use App\Services\Dojo\DojoPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** POST /webhooks/dojo - event: payment_intent.status_updated */
class DojoWebhookController extends Controller
{
    public function __construct(private DojoClient $dojo, private DojoPaymentService $payments) {}

    public function __invoke(Request $request)
    {
        // Verify against the RAW body before parsing anything.
        if (! $this->dojo->verifySignature($request->getContent(), $request->header('dojo-signature'))) {
            Log::warning('Dojo webhook: bad signature', ['ip' => $request->ip()]);

            return response()->json(['success' => false], 400);
        }

        $event = $request->json()->all();

        if (($event['event'] ?? null) !== 'payment_intent.status_updated') {
            return response()->json(['success' => true]);
        }

        $intentId = $event['data']['paymentIntentId'] ?? null;
        $payment  = $intentId ? Payment::where('provider_reference', $intentId)->first() : null;

        if (! $payment) {
            return response()->json(['success' => true]);   // not ours / not saved yet: 200 so Dojo stops retrying
        }

        // Replay of an event we already finished handling?
        if (! empty($event['id']) && DB::table('payment_events')->where('event_id', $event['id'])->exists()) {
            return response()->json(['success' => true]);
        }

        try {
            // Re-read the intent from Dojo so a stale or replayed event can never move an order backwards.
            $this->payments->applyIntent($payment, $this->dojo->getPaymentIntent($intentId), 'webhook_sync');
        } catch (\Throwable $e) {
            Log::error('Dojo webhook: sync failed', ['intent' => $intentId, 'error' => $e->getMessage()]);

            return response()->json(['success' => false], 500);   // Dojo retries on 5xx
        }

        // Recorded only AFTER it succeeded, so a failed attempt is retried, not skipped.
        $this->payments->event($payment->id, 'webhook', $event['data']['paymentStatus'] ?? null, $event, $event['id'] ?? null);

        return response()->json(['success' => true]);
    }
}
