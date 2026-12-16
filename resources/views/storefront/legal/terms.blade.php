<h2>1. About these terms</h2>
<p>
    These terms apply to every order you place on this website. The website and the food are provided by
    <strong>{!! $h($legalName) !!}</strong>@if (strcasecmp($tradingName, $legalName) !== 0), trading as {!! $h($tradingName) !!}@endif,
    @if ($coNumber) a company registered in {{ $regIn }} (company no. {{ $coNumber }}) @endif
    @if ($regOffice) whose registered office is {{ $regOffice }} @endif.
    By placing an order you agree to these terms. If you do not agree, please do not order.
</p>

<h2>2. Placing an order</h2>
<ul>
    <li>All prices are shown in pounds sterling (£). The total, including any delivery fee and discount, is shown before you pay.</li>
    <li>Your order is accepted when we confirm it on screen or by email. We may refuse or cancel an order, for example if an item is unavailable, a price is clearly wrong, or we cannot deliver to your address. If we cancel an order you have already paid for by card, we will refund you in full.</li>
    <li>Please check your details before you confirm. You are responsible for giving us a correct email address, phone number and address.</li>
    <li>Pre-orders and table bookings are for the date and time you choose, subject to our confirmation.</li>
</ul>

<h2>3. Delivery and collection</h2>
<ul>
    <li>We currently deliver within Nottingham only. Enter your postcode at checkout to see whether we deliver to you and what the delivery fee is.</li>
    <li>Delivery and collection times are estimates, not guarantees. Busy periods, weather and traffic can affect them.</li>
    <li>Someone must be available to receive the order at the address and phone number you give us. If we cannot reach you, we may not be able to complete the delivery.</li>
    <li>Collection orders are ready to collect from our premises when we tell you they are ready.</li>
</ul>

<h2>4. Payment</h2>
<ul>
    <li><strong>Pay by card:</strong> card payments are taken securely online through our payment provider, Dojo. Your card details are entered into Dojo's secure payment form and are never seen or stored by us. Your card is charged when you confirm payment.</li>
    <li><strong>Cash on delivery:</strong> where this option is offered, you pay the driver in cash when the order arrives or when you collect it.</li>
</ul>

<h2>5. Allergies and dietary needs</h2>
<p>
    If you have a food allergy or intolerance, please tell us before you order, by phone or email, and do not rely on the website alone.
    Our food is prepared in a kitchen that handles many ingredients, so we cannot guarantee that any dish is completely free from a particular allergen.
</p>

<h2>6. Refund policy</h2>
<p>
    Our <a href="{{ url('/refund-policy') }}">Refund policy</a> is part of these terms. In short, you are entitled to a refund when:
</p>
<ul>
    <li>we cancel your order, or we cannot deliver it;</li>
    <li>you cancel before we have started preparing your food;</li>
    <li>an item is missing or wrong, the food is not of satisfactory quality, or your order does not arrive (we will offer a replacement, a partial refund or a full refund);</li>
    <li>you have been charged more than once, or the wrong amount.</li>
</ul>
<p>
    Card refunds go back to the card you paid with. The full details, including how to cancel and how long a refund takes, are in the
    <a href="{{ url('/refund-policy') }}">Refund policy</a>.
</p>

<h2>7. Privacy policy</h2>
<p>
    Our <a href="{{ url('/privacy-policy') }}">Privacy policy</a> explains what personal information we collect when you order, how we use it, who we share it with
    (including our card payment provider, Dojo) and your rights. It is part of these terms.
</p>

<h2>8. Discount codes and deals</h2>
<p>
    Discount codes and deals are valid only as described when they are offered, and may have a start date, an end date or a minimum spend.
    We may withdraw an offer at any time, but this will not affect an order you have already confirmed.
</p>

<h2>9. Our responsibility to you</h2>
<p>
    We will prepare your order with reasonable care and skill. Nothing in these terms limits any right you have under consumer law,
    or our responsibility for death or personal injury caused by our negligence, or for fraud.
    Subject to that, we are not responsible for losses that were not a foreseeable result of us breaking these terms.
</p>

<h2>10. Changes to these terms and to the website</h2>
<p>
    We may update these terms from time to time. The terms in force when you place an order are the ones that apply to that order.
    The date at the top of this page shows when they were last changed.
</p>

<h2>11. Law and complaints</h2>
<p>
    These terms are governed by the law of England and Wales, and the courts of England and Wales will have jurisdiction, unless the law of another part of the UK gives you the right to bring a claim where you live.
    If you have a complaint, please contact us first
    @if ($email) at <a href="mailto:{{ $email }}">{{ $email }}</a> @endif
    @if ($phone) or on {{ $phone }} @endif
    and we will do our best to put things right.
</p>
