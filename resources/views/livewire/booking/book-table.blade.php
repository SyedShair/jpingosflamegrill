<div class="section section-margin rb">
  <style>
    /* "Show more" for the party-size tiles (10 at a time) */
    .rb-more-wrap { grid-column: 1 / -1; display: flex; justify-content: center; padding-top: 4px; }
    .rb-more {
      display: inline-flex; align-items: center; gap: 8px;
      background: transparent; color: var(--rb-accent, #A9825F);
      border: 1.5px dashed var(--rb-accent, #A9825F); border-radius: 999px;
      padding: 10px 24px; font-size: 14px; font-weight: 700; cursor: pointer;
      transition: background .15s ease, color .15s ease;
    }
    .rb-more i { font-style: normal; transition: transform .2s ease; }
    .rb-more:hover { background: var(--rb-accent, #A9825F); color: #fff; }
    .rb-more:hover i { transform: translateY(2px); }
    .rb-sizes .rb-size { animation: rb-size-in .3s ease both; }
    @keyframes rb-size-in { from { opacity: 0; transform: translateY(8px) scale(.95); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .rb-sizes .rb-size { animation: none; } }
  </style>
  <div class="container">
    <div class="row">

      {{-- ================= MAIN COLUMN ================= --}}
      <div class="col-lg-8 col-12 col-custom">

        <div class="rb-intro">
          <h2>Book a table</h2>
          <p>{{ config('reservations.restaurant_name') }} · Reserve in three quick steps</p>
        </div>

        <div class="rb-card">
          @if ($step === 4)
            {{-- ============ CONFIRMATION ============ --}}
            <div class="rb-done">
              <div class="rb-tick">&#10003;</div>
              <h3>You're booked in, {{ $name }}!</h3>
              <p class="rb-muted mb-0">Your reference</p>
              <div class="rb-ref">{{ $reference }}</div>

              <dl class="rb-summary">
                <div><dt>Date</dt><dd>{{ \Carbon\Carbon::parse($date)->format('l j F Y') }}</dd></div>
                <div><dt>Time</dt><dd>{{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i a') }}</dd></div>
                <div><dt>Party size</dt><dd>{{ $partySize }} {{ $partySize === 1 ? 'guest' : 'guests' }}</dd></div>
                <div><dt>Phone</dt><dd>{{ $phone }}</dd></div>
              </dl>

              <p class="rb-muted">Need to change or cancel? Use the button below, or call us on {{ config('reservations.phone') }}.</p>
              <a class="rb-linkbtn" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('storefront.reservation.track', now()->addDays(60), ['ref' => $reference]) }}">Track this booking</a>
              <button type="button" class="rb-btn rb-btn-ghost" wire:click="startOver">Make another booking</button>
            </div>
          @else
            {{-- ============ STEP TABS ============ --}}
            <ol class="rb-steps">
              @foreach ([1 => 'Party size', 2 => 'Date & time', 3 => 'Your details'] as $n => $label)
                <li class="{{ $step === $n ? 'is-active' : '' }} {{ $n <= $this->maxStep && $n !== $step ? 'is-done' : '' }}" wire:key="tab-{{ $n }}">
                  <button type="button" wire:click="goToStep({{ $n }})" @disabled($n > $this->maxStep)>
                    <span class="rb-num">{{ $n }}</span>
                    <span class="rb-lbl">{{ $label }}</span>
                    @if ($n === 1 && $partySize)
                      <small>{{ $partySize }} {{ $partySize === 1 ? 'guest' : 'guests' }}</small>
                    @elseif ($n === 2 && $time)
                      <small>{{ \Carbon\Carbon::parse($date)->format('D j M') }} · {{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i a') }}</small>
                    @endif
                  </button>
                </li>
              @endforeach
            </ol>

            {{-- ============ STEP 1: PARTY SIZE ============ --}}
            @if ($step === 1)
              <section class="rb-panel">
                <h3>How many guests?</h3>

                @if (empty($this->partySizes))
                  <p class="rb-alert">Online booking isn't available right now. Please call us on {{ config('reservations.phone') }}.</p>
                @else
                  @php
                    // Show 10 sizes at a time. If a size further along is already
                    // chosen (coming back to this step), open enough pages to show it.
                    $sizeKeys    = array_keys($this->partySizes);
                    $sizeTotal   = count($sizeKeys);
                    $selectedPos = $partySize ? (array_search($partySize, $sizeKeys) ?: 0) + 1 : 1;
                    $sizeStart   = max(10, (int) ceil($selectedPos / 10) * 10);
                  @endphp

                  <div class="rb-sizes" x-data="{ shown: {{ $sizeStart }}, total: {{ $sizeTotal }}, page: 10 }">
                    @foreach ($this->partySizes as $size => $available)
                      <button type="button"
                              wire:key="size-{{ $size }}"
                              wire:click="selectPartySize({{ $size }})"
                              x-show="{{ $loop->iteration }} <= shown"
                              class="rb-size {{ $partySize === $size ? 'is-selected' : '' }}"
                              @disabled(! $available)>
                        <strong>{{ $size }}</strong>
                        <small>{{ $size === 1 ? 'guest' : 'guests' }}</small>
                        @unless ($available)
                          <em>Fully booked</em>
                        @endunless
                      </button>
                    @endforeach

                    @if ($sizeTotal > 10)
                      <div class="rb-more-wrap" x-show="shown < total">
                        <button type="button" class="rb-more" x-on:click="shown = Math.min(shown + page, total)">
                          <span x-text="'Show ' + Math.min(page, total - shown) + ' more'">Show 10 more</span>
                          <i aria-hidden="true">&#8595;</i>
                        </button>
                      </div>
                    @endif
                  </div>
                  <p class="rb-muted mb-0">Parties of more than {{ $this->maxSeats }}? Please call us on {{ config('reservations.phone') }}.</p>
                @endif
              </section>
            @endif

            {{-- ============ STEP 2: DATE & TIME ============ --}}
            @if ($step === 2)
              <section class="rb-panel">
                <h3>Choose a date</h3>

                @if (empty($dateChips))
                  <p class="rb-alert">No dates are available right now. Please call us on {{ config('reservations.phone') }}.</p>
                @else
                  <div class="rb-dates" x-data x-init="$nextTick(() => { const s = $el.querySelector('.is-selected'); if (s) { $el.scrollLeft += s.getBoundingClientRect().left - $el.getBoundingClientRect().left - 16; } })">
                    @foreach ($dateChips as $d)
                      <button type="button"
                              wire:key="date-{{ $d['value'] }}"
                              wire:click="selectDate('{{ $d['value'] }}')"
                              class="rb-date {{ $date === $d['value'] ? 'is-selected' : '' }}"
                              @disabled(! $d['available'])>
                        <small>{{ $d['label'] }}</small>
                        <strong>{{ $d['num'] }}</strong>
                        <small>{{ $d['month'] }}</small>
                      </button>
                    @endforeach
                  </div>

                  <h3>Choose a time</h3>
                  @error('time') <p class="rb-alert">{{ $message }}</p> @enderror

                  <div class="rb-times">
                    @forelse ($timeSlots as $slot)
                      <button type="button"
                              wire:key="slot-{{ $slot['time'] }}"
                              wire:click="selectTime('{{ $slot['time'] }}')"
                              class="rb-time {{ $time === $slot['time'] ? 'is-selected' : '' }}"
                              @disabled(! $slot['available'])>
                        {{ $slot['label'] }}
                        @unless ($slot['available']) <em>Booked</em> @endunless
                      </button>
                    @empty
                      <p class="rb-muted">{{ $date ? 'No times left on this date. Please pick another date above.' : 'Pick a date above to see the available times.' }}</p>
                    @endforelse
                  </div>
                  <p class="rb-muted mb-0">Greyed-out times are fully booked for a party of {{ $partySize }}.</p>
                @endif
              </section>
            @endif

            {{-- ============ STEP 3: DETAILS ============ --}}
            @if ($step === 3)
              <section class="rb-panel">
                <h3>Your details</h3>

                <div class="rb-chip">
                  {{ $partySize }} {{ $partySize === 1 ? 'guest' : 'guests' }} ·
                  {{ \Carbon\Carbon::parse($date)->format('l j F') }} ·
                  {{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i a') }}
                </div>

                @error('form') <p class="rb-alert">{{ $message }}</p> @enderror
                @if ($errors->any() && ! $errors->has('form'))
                  <p class="rb-alert">Please check the highlighted details below and try again.</p>
                @endif

                <form wire:submit="submit" class="rb-form" novalidate>
                  <label>Full name
                    <input type="text" wire:model.blur="name" autocomplete="name" placeholder="Your name">
                    @error('name') <span class="rb-err">{{ $message }}</span> @enderror
                  </label>

                  <label>Email
                    <input type="email" wire:model.blur="email" autocomplete="email" placeholder="you@example.com">
                    @error('email') <span class="rb-err">{{ $message }}</span> @enderror
                  </label>

                  <label>Phone number
                    <input type="tel" wire:model.blur="phone" autocomplete="tel" placeholder="07123 456789">
                    @error('phone') <span class="rb-err">{{ $message }}</span> @enderror
                  </label>

                  <label>Notes <span class="rb-muted">(allergies, celebrations, high chair…)</span>
                    <textarea wire:model.blur="notes" rows="3" maxlength="500"></textarea>
                    @error('notes') <span class="rb-err">{{ $message }}</span> @enderror
                  </label>

                  <button type="submit" class="rb-btn" wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Confirm booking</span>
                    <span wire:loading wire:target="submit">Booking…</span>
                  </button>
                </form>
              </section>
            @endif
          @endif
        </div>
      </div>

      {{-- ================= SIDEBAR ================= --}}
      <div class="col-lg-4 col-12 col-custom">
        <aside class="rb-aside mt-10 mt-lg-0">
          <div class="widget_inner">

            @if ($step < 4 && $partySize)
              <div class="widget-list">
                <h3 class="widget-title">Your booking</h3>
                <ul class="rb-mine">
                  <li><span>Party size</span><strong>{{ $partySize }} {{ $partySize === 1 ? 'guest' : 'guests' }}</strong></li>
                  @if ($date)
                    <li><span>Date</span><strong>{{ \Carbon\Carbon::parse($date)->format('D j M') }}</strong></li>
                  @endif
                  @if ($time)
                    <li><span>Time</span><strong>{{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i a') }}</strong></li>
                  @endif
                </ul>
              </div>
            @endif

            <div class="widget-list">
              <h3 class="widget-title">Opening hours</h3>
              <ul class="rb-hours">
                @foreach ($this->openingHours as $row)
                  <li class="{{ $row['today'] ? 'is-today' : '' }} {{ $row['closed'] ? 'is-closed' : '' }}" wire:key="oh-{{ $row['label'] }}">
                    <span>{{ $row['label'] }}</span><span>{{ $row['text'] }}</span>
                  </li>
                @endforeach
              </ul>
            </div>

            <div class="widget-list">
              <h3 class="widget-title">Large group or special request?</h3>
              <p class="rb-muted">We're happy to help. Call us and we'll arrange it.</p>
              <a class="rb-call" href="tel:{{ preg_replace('/\s+/', '', config('reservations.phone')) }}">{{ config('reservations.phone') }}</a>
            </div>

          </div>
        </aside>
      </div>

    </div>
  </div>
</div>