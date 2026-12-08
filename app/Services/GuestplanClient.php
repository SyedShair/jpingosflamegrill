<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends a website reservation to GuestPlan (Booking API).
 *
 * Auth: "Authorization: Bearer <AccessKey>" (from the GuestPlan docs).
 * IMPORTANT: the request BODY below (payload()) is the one part not confirmed against the GuestPlan
 * "create reservation" reference. If GuestPlan answers 400/422, the error is stored on the reservation
 * (visible in the reservation popup) and logged; adjust payload() to the field names in their docs.
 */
class GuestplanClient
{
    public function configured(): bool
    {
        $c = config('reservations.guestplan');

        return filled($c['base_url'] ?? null) && filled($c['access_key'] ?? null) && filled($c['restaurant_id'] ?? null);
    }

    /** Send one reservation. Never throws: the result is stored on the reservation. */
    public function sync(Reservation $r): bool
    {
        if (! $this->configured()) {
            $r->update(['guestplan_status' => 'failed', 'guestplan_error' => 'GuestPlan keys are missing in .env']);

            return false;
        }

        $c   = config('reservations.guestplan');
        $url = rtrim($c['base_url'], '/') . str_replace('{restaurant}', $c['restaurant_id'], $c['reservations_path']);

        try {
            $response = Http::withToken($c['access_key'])
                ->acceptJson()
                ->asJson()
                ->timeout((int) $c['timeout'])
                ->post($url, $this->payload($r));

            if ($response->successful()) {
                $data = (array) $response->json();
                $id   = $data['id'] ?? $data['reservationId'] ?? ($data['data']['id'] ?? null);

                $r->update([
                    'guestplan_status' => 'synced',
                    'guestplan_id'     => $id !== null ? (string) $id : null,
                    'guestplan_error'  => null,
                ]);

                return true;
            }

            $message = 'HTTP ' . $response->status() . ': ' . mb_substr($response->body(), 0, 300);
            Log::warning('GuestPlan sync failed', ['reservation' => $r->reference, 'url' => $url, 'sent' => $this->payload($r), 'status' => $response->status(), 'body' => $response->body()]);
            $r->update(['guestplan_status' => 'failed', 'guestplan_error' => $message]);
        } catch (\Throwable $e) {
            report($e);
            $r->update(['guestplan_status' => 'failed', 'guestplan_error' => mb_substr($e->getMessage(), 0, 300)]);
        }

        return false;
    }

    /** >>> Adjust these field names to the GuestPlan "create reservation" reference. <<< */
    protected function payload(Reservation $r): array
    {
        return [
            'date'      => $r->reservation_date->format('Y-m-d'),
            'time'      => substr($r->start_time, 0, 5),
            'persons'   => (int) $r->party_size,
            'name'      => $r->name,
            'email'     => $r->email,
            'phone'     => $r->phone,
            'notes'     => $r->notes,
            'source'    => 'website',
            'reference' => $r->reference,
        ];
    }
}
