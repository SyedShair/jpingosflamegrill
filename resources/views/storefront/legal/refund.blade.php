<p>
    This is the refund policy of <strong>{!! $h($legalName) !!}</strong>@if (strcasecmp($tradingName, $legalName) !== 0), trading as {!! $h($tradingName) !!}@endif.
    It explains when you are entitled to a refund, how to cancel an order and how refunds are paid.
    It forms part of our <a href="{{ url('/terms-and-conditions') }}">Terms and conditions</a>.
</p>

<h2>1. When you are entitled to a refund</h2>
<ul>
    <li><strong>We cancel your order</strong> (for example an item is unavailable, or we cannot deliver to you): you get a full refund of anything you have paid.</li>
    <li><strong>You cancel before we start preparing your food:</strong> you get a full refund of anything you have paid.</li>
    <li><strong>Something is wrong with your order:</strong> an item is missing or is not what you ordered, the food is not of satisfactory quality (for example cold, spoiled or not safe to eat), or the order did not arrive. We will offer a replacement, a refund for the affected items, or a full refund, depending on the problem.</li>
    <li><strong>You were charged incorrectly:</strong> if you were charged more than once, or the wrong amount, we will refund the difference.</li>
</ul>
<p>
    We cannot usually refund an order if you change your mind after we have started preparing it, because the food is made fresh for you, or if nobody is available to receive the delivery or collect the order, unless the problem was caused by us.
</p>

<h2>2. How to cancel an order or ask for a refund</h2>
<p>
    Contact us as soon as you can, ideally on the day of your order, and give your order number:
</p>
<ul>
    @if ($phone) <li>Phone: <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">{{ $phone }}</a></li> @endif
    @if ($email) <li>Email: <a href="mailto:{{ $email }}">{{ $email }}</a></li> @endif
    <li>For a problem with your food, tell us what went wrong. A photo helps where relevant.</li>
</ul>
<p>We will reply as quickly as we can.</p>

<h2>3. Your legal rights</h2>
<p>
    The usual 14-day right to cancel online purchases does not apply to food that is made to order or that can spoil quickly.
    This refund policy does not affect your other rights under UK consumer law, including your right to a refund, repair or replacement when goods are faulty or not as described.
</p>

<h2>4. How refunds are paid</h2>
<ul>
    <li><strong>Card payments:</strong> refunds go back to the same card you paid with, through our payment provider, Dojo. We will confirm when the refund has been sent. Most banks show it within 3 to 10 working days, but the time is set by your bank or card issuer.</li>
    <li><strong>Cash on delivery:</strong> if you have not paid yet, there is nothing to refund. If you paid cash and a refund is due, we will agree with you how to return the money.</li>
    <li>Any discount code used stays with that order.</li>
</ul>

<h2>5. Company details</h2>
<p>
    <strong>{!! $h($legalName) !!}</strong>@if ($coNumber), registered in {{ $regIn }}, company no. {{ $coNumber }}@endif.
    @if ($regOffice) Registered office: {{ $regOffice }}. @endif
    @if ($address) Trading address: {{ $address }}. @endif
</p>
