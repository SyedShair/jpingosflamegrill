<div class="section section-margin rb">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 col-12 col-custom">

        <div class="rb-intro">
          <h2>Track your reservation</h2>
          <p>{{ config('reservations.restaurant_name') }} · See, change or cancel your table booking</p>
        </div>

        <div class="rb-card">
          @if (! $reservation)
            {{-- ============ LOOKUP FORM ============ --}}
            <section class="rb-panel">
              <h3>Find your booking</h3>
              <p class="rb-muted">Enter the reference from your confirmation (it looks like JF-AB12CD) and the email address you booked with.</p>

              <form wire:submit="lookup" class="rb-form" novalidate>
                <label>Booking reference
                  <input type="text" wire:model="reference" placeholder="JF-AB12CD" autocomplete="off" style="text-transform:uppercase;letter-spacing:1px;">
                  @error('reference') <span class="rb-err">{{ $message }}</span> @enderror
                </label>

                <label>Email
                  <input type="email" wire:model="email" autocomplete="email" placeholder="you@example.com">
                  @error('email') <span class="rb-err">{{ $message }}</span> @enderror
                </label>

                <button type="submit" class="rb-btn" wire:loading.attr="disabled" wire:target="lookup">
                  <span wire:loading.remove wire:target="lookup">Track booking</span>
                  <span wire:loading wire:target="lookup">Searching…</span>
                </button>
              </form>

              <a class="rb-linkbtn" href="{{ route('storefront.booking') }}">Make a new booking</a>
            </section>

          @elseif ($mode === 'edit')
            {{-- ============ CHANGE BOOKING ============ --}}
            <section class="rb-panel">
              <h3>Change your booking</h3>
              <p class="rb-muted">Booking {{ $reservation->reference }}. Pick a new party size, date or time, and update your details if needed.</p>

              @error('action') <p class="rb-alert">{{ $message }}</p> @enderror

              <div class="rb-form">
                <label>Party size
                  <select wire:model.live="editPartySize">
                    @foreach (range(1, max($maxSeats, (int) $editPartySize)) as $n)
                      <option value="{{ $n }}">{{ $n }} {{ $n === 1 ? 'guest' : 'guests' }}</option>
                    @endforeach
                  </select>
                </label>
              </div>

              <h3>Date</h3>
              @if (empty($dateChips))
                <p class="rb-alert">No dates are available right now. Please call us on {{ config('reservations.phone') }}.</p>
              @else
                <div class="rb-dates">
                  @foreach ($dateChips as $d)
                    <button type="button"
                            wire:key="edate-{{ $d['value'] }}"
                            wire:click="selectEditDate('{{ $d['value'] }}')"
                            class="rb-date {{ $editDate === $d['value'] ? 'is-selected' : '' }}"
                            @disabled(! $d['available'])>
                      <small>{{ $d['label'] }}</small>
                      <strong>{{ $d['num'] }}</strong>
                      <small>{{ $d['month'] }}</small>
                    </button>
                  @endforeach
                </div>

                <h3>Time</h3>
                @error('editTime') <p class="rb-alert">{{ $message }}</p> @enderror
                @error('editDate') <p class="rb-alert">{{ $message }}</p> @enderror

                <div class="rb-times">
                  @forelse ($timeSlots as $slot)
                    <button type="button"
                            wire:key="etime-{{ $slot['time'] }}"
                            wire:click="selectEditTime('{{ $slot['time'] }}')"
                            class="rb-time {{ $editTime === $slot['time'] ? 'is-selected' : '' }}"
                            @disabled(! $slot['available'])>
                      {{ $slot['label'] }}
                      @unless ($slot['available']) <em>Booked</em> @endunless
                    </button>
                  @empty
                    <p class="rb-muted">{{ $editDate ? 'No times left on this date. Please pick another date above.' : 'Pick a date above to see the available times.' }}</p>
                  @endforelse
                </div>
              @endif

              <h3>Your details</h3>
              <form wire:submit="saveEdit" class="rb-form" novalidate>
                <label>Full name
                  <input type="text" wire:model="editName" autocomplete="name">
                  @error('editName') <span class="rb-err">{{ $message }}</span> @enderror
                </label>

                <label>Phone number
                  <input type="tel" wire:model="editPhone" autocomplete="tel">
                  @error('editPhone') <span class="rb-err">{{ $message }}</span> @enderror
                </label>

                <label>Notes <span class="rb-muted">(allergies, celebrations, high chair…)</span>
                  <textarea wire:model="editNotes" rows="3" maxlength="500"></textarea>
                  @error('editNotes') <span class="rb-err">{{ $message }}</span> @enderror
                </label>

                <p class="rb-muted">Your confirmation email stays the same ({{ $reservation->email }}).</p>

                <button type="submit" class="rb-btn" wire:loading.attr="disabled" wire:target="saveEdit">
                  <span wire:loading.remove wire:target="saveEdit">Save changes</span>
                  <span wire:loading wire:target="saveEdit">Saving…</span>
                </button>
                <button type="button" class="rb-btn rb-btn-ghost" wire:click="cancelEdit">Keep my booking as it is</button>
              </form>
            </section>

          @else
            {{-- ============ BOOKING STATUS ============ --}}
            @php
              $meta = [
                'pending'   => ['Awaiting confirmation', "We've received your booking and will confirm it shortly.", 'is-warn'],
                'confirmed' => ['Confirmed', 'Your table is reserved. We look forward to seeing you!', 'is-ok'],
                'seated'    => ['Seated', 'Your table is ready and you have been seated. Enjoy your meal!', 'is-ok'],
                'completed' => ['Completed', 'Thank you for dining with us. We hope to see you again soon!', 'is-muted'],
                'cancelled' => ['Cancelled', 'This booking has been cancelled. You are welcome to book again any time.', 'is-bad'],
                'no_show'   => ['Missed', 'We did not see you for this booking. Please call us if this is a mistake.', 'is-bad'],
              ];
              [$title, $message, $tone] = $meta[$reservation->status] ?? [ucfirst($reservation->status), '', 'is-muted'];

              $steps = ['Booked', 'Confirmed', 'Seated', 'Completed'];
              $idx   = ['pending' => 0, 'confirmed' => 1, 'seated' => 2, 'completed' => 3][$reservation->status] ?? null;

              $d = $reservation->reservation_date;
              $when = $d->isToday() ? 'Today' : ($d->isTomorrow() ? 'Tomorrow' : $d->format('l'));
              $open = in_array($reservation->status, ['pending', 'confirmed'], true);
            @endphp

            <section class="rb-panel">
              @if ($notice)
                <div class="rb-notice">{{ $notice }}</div>
              @endif
              @error('action') <p class="rb-alert">{{ $message }}</p> @enderror

              <div class="rb-status {{ $tone }}">
                <strong>{{ $title }}</strong>
                {{ $message }}
              </div>

              @if ($idx !== null)
                <ol class="rb-timeline">
                  @foreach ($steps as $i => $label)
                    <li class="{{ $i < $idx ? 'is-done' : ($i === $idx ? ($idx === 3 ? 'is-done' : 'is-current') : '') }}">
                      <span>{{ $i < $idx || $idx === 3 ? '✓' : $i + 1 }}</span>
                      {{ $label }}
                    </li>
                  @endforeach
                </ol>
              @endif

              <dl class="rb-summary">
                <div><dt>Reference</dt><dd style="letter-spacing:1px;">{{ $reservation->reference }}</dd></div>
                <div><dt>When</dt><dd>{{ $when }}, {{ $d->format('j F Y') }} at {{ $reservation->start_label }}</dd></div>
                <div><dt>Party size</dt><dd>{{ $reservation->party_size }} {{ $reservation->party_size === 1 ? 'guest' : 'guests' }}</dd></div>
                <div><dt>Name</dt><dd>{{ $reservation->name }}</dd></div>
                <div><dt>Phone</dt><dd>{{ $reservation->phone }}</dd></div>
                @if ($reservation->notes)
                  <div><dt>Your notes</dt><dd style="text-align:right;max-width:60%;">{{ $reservation->notes }}</dd></div>
                @endif
              </dl>

              @if ($open)
                @if ($canModify)
                  <button type="button" class="rb-btn" wire:click="startEdit">Change booking</button>
                  <button type="button" class="rb-btn rb-btn-danger"
                          wire:click="cancelBooking"
                          wire:confirm="Cancel this booking? This can't be undone."
                          wire:loading.attr="disabled" wire:target="cancelBooking">
                    <span wire:loading.remove wire:target="cancelBooking">Cancel booking</span>
                    <span wire:loading wire:target="cancelBooking">Cancelling…</span>
                  </button>
                @else
                  <p class="rb-muted">It's too close to your booking time to change it online. Please call us on {{ config('reservations.phone') }}.</p>
                @endif
              @endif

              <a class="rb-linkbtn" href="{{ route('storefront.booking') }}">Make a new booking</a>
              <button type="button" class="rb-btn rb-btn-ghost" wire:click="searchAgain">Look up another booking</button>
            </section>
          @endif
        </div>

      </div>
    </div>
  </div>
</div>
