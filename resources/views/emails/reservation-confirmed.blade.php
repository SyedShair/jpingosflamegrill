<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4efe8;font-family:Arial,Helvetica,sans-serif;color:#1a1a1a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4efe8;padding:24px 12px;">
    <tr><td align="center">
      <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
        <tr><td style="background:#A78360;padding:22px 28px;color:#ffffff;">
          <div style="font-size:22px;font-weight:bold;">{{ config('reservations.restaurant_name') }}</div>
          <div style="font-size:14px;opacity:.95;margin-top:4px;">Your table is booked</div>
        </td></tr>

        <tr><td style="padding:26px 28px;">
          <p style="margin:0 0 14px;font-size:16px;">Hi {{ $reservation->name }},</p>
          <p style="margin:0 0 20px;font-size:15px;line-height:1.5;">Thank you for booking with us. We look forward to seeing you!</p>

          <div style="background:#F8F3EC;border:1px solid #A78360;border-radius:10px;padding:16px 18px;text-align:center;margin-bottom:20px;">
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:1px;color:#8a7a68;">Booking reference</div>
            <div style="font-size:26px;font-weight:bold;letter-spacing:3px;color:#A78360;">{{ $reservation->reference }}</div>
          </div>

          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;">
            <tr><td style="padding:9px 0;border-bottom:1px solid #eee;color:#8a7a68;">Date</td><td style="padding:9px 0;border-bottom:1px solid #eee;text-align:right;font-weight:bold;">{{ $reservation->reservation_date->format('l j F Y') }}</td></tr>
            <tr><td style="padding:9px 0;border-bottom:1px solid #eee;color:#8a7a68;">Time</td><td style="padding:9px 0;border-bottom:1px solid #eee;text-align:right;font-weight:bold;">{{ $reservation->start_label }}</td></tr>
            <tr><td style="padding:9px 0;border-bottom:1px solid #eee;color:#8a7a68;">Party size</td><td style="padding:9px 0;border-bottom:1px solid #eee;text-align:right;font-weight:bold;">{{ $reservation->party_size }} {{ $reservation->party_size === 1 ? 'guest' : 'guests' }}</td></tr>
            @if ($reservation->notes)
              <tr><td style="padding:9px 0;color:#8a7a68;">Your notes</td><td style="padding:9px 0;text-align:right;">{{ $reservation->notes }}</td></tr>
            @endif
          </table>

          <p style="margin:24px 0 0;text-align:center;">
            <a href="{{ $trackUrl }}" style="display:inline-block;background:#A78360;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 26px;border-radius:8px;">Track your booking</a>
          </p>

          <p style="margin:22px 0 0;font-size:14px;line-height:1.5;color:#555;">
            Need to change or cancel? Use the button above, or call us on <strong>{{ config('reservations.phone') }}</strong>.
            Please arrive on time, as we can only hold your table for a short while.
          </p>
        </td></tr>

        <tr><td style="background:#F8F3EC;padding:16px 28px;font-size:12px;color:#8a7a68;text-align:center;">
          {{ config('reservations.restaurant_name') }} · {{ config('reservations.phone') }}
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
