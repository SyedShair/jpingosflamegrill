<?php

// Save as: app/Http/Controllers/PrintAgentController.php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PrintJob;
use App\Services\OrderReceiptPrinter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Endpoints used ONLY by the print agent running on the restaurant PC.
 *
 *   GET  /print-agent/next        -> next waiting receipt (base64 ESC/POS bytes) or 204
 *   POST /print-agent/{job}/done  -> agent reports printed / failed
 *
 * Protected by the secret in PRINT_AGENT_TOKEN (sent as the X-Print-Token header).
 */
class PrintAgentController extends Controller
{
    private const MAX_ATTEMPTS = 3;

    public function next(Request $request, OrderReceiptPrinter $printer): JsonResponse|Response
    {
        $this->authorizeAgent($request);

        // Claim one job atomically, so two agents (or two polls) never print the same receipt.
        $job = DB::transaction(function () {
            $job = PrintJob::query()
                ->where('attempts', '<', self::MAX_ATTEMPTS)
                ->where(function ($q) {
                    $q->where('status', 'pending')
                      // a job claimed but never confirmed (PC lost power/internet) is retried after 2 minutes
                      ->orWhere(fn ($q) => $q->where('status', 'printing')
                                             ->where('claimed_at', '<', now()->subMinutes(2)));
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($job) {
                $job->update([
                    'status'     => 'printing',
                    'attempts'   => $job->attempts + 1,
                    'claimed_at' => now(),
                ]);
            }

            return $job;
        });

        if (! $job) {
            return response()->noContent();
        }

        $order = Order::with(['items', 'latestPayment'])->find($job->order_id);

        if (! $order) {
            $job->update(['status' => 'failed', 'error' => 'Order no longer exists.']);

            return response()->noContent();
        }

        try {
            $bytes = $printer->bytes($order, (int) $job->width);
        } catch (\Throwable $e) {
            report($e);
            $job->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);

            return response()->noContent();
        }

        return response()->json([
            'id'           => $job->id,
            'order_number' => $order->order_number,
            'data'         => base64_encode($bytes),
        ]);
    }

    public function done(Request $request, PrintJob $job): JsonResponse
    {
        $this->authorizeAgent($request);

        if ($request->boolean('ok')) {
            $job->update(['status' => 'done', 'printed_at' => now(), 'error' => null]);
        } else {
            $job->update([
                // back to the queue for another try, until MAX_ATTEMPTS is reached
                'status' => $job->attempts < self::MAX_ATTEMPTS ? 'pending' : 'failed',
                'error'  => mb_substr((string) $request->input('error', 'Agent could not print.'), 0, 500),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    private function authorizeAgent(Request $request): void
    {
        $token = (string) config('restaurant.print_agent_token');

        abort_unless(
            $token !== '' && hash_equals($token, (string) $request->header('X-Print-Token')),
            401
        );
    }
}
