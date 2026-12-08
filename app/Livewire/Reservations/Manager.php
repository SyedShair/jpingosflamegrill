<?php

namespace App\Livewire\Reservations;

use App\Models\Reservation;
use App\Services\GuestplanClient;
use App\Services\ReservationNotifier;
use Livewire\Component;
use Livewire\WithPagination;

class Manager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    /** today | upcoming | past | all | date (date = the picker in $dateFilter) */
    public string $scope = 'today';

    /** Y-m-d, only used when scope = date. */
    public string $dateFilter = '';

    public ?int $selectedId = null;

    protected $queryString = ['search', 'statusFilter', 'scope', 'dateFilter'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingScope(): void
    {
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        $this->scope = $this->dateFilter !== '' ? 'date' : 'today';
        $this->resetPage();
    }

    public function setScope(string $scope): void
    {
        if (in_array($scope, ['today', 'upcoming', 'past', 'all'], true)) {
            $this->scope      = $scope;
            $this->dateFilter = '';
            $this->resetPage();
        }
    }

    public function updateStatus(int $id, string $status): void
    {

        if (! array_key_exists($status, Reservation::STATUSES)) {
            return;
        }

        $r = Reservation::findOrFail($id);

        // Re-opening a cancelled booking must not double-book its table.
        if (in_array($status, Reservation::ACTIVE, true)
            && ! in_array($r->status, Reservation::ACTIVE, true)
            && $r->restaurant_table_id) {
            $clash = Reservation::active()
                ->where('restaurant_table_id', $r->restaurant_table_id)
                ->whereDate('reservation_date', $r->reservation_date)
                ->where('id', '!=', $r->id)
                ->where('start_time', '<', $r->end_time)
                ->where('end_time', '>', $r->start_time)
                ->exists();

            if ($clash) {
                session()->flash('status-error', 'Cannot re-open: that table has since been booked for the same time.');

                return;
            }
        }

        $r->update(['status' => $status] + match (true) {
            $status === 'cancelled'                      => ['cancelled_at' => now(), 'cancelled_by' => 'staff'],
            $r->status === 'cancelled'                   => ['cancelled_at' => null, 'cancelled_by' => null],
            default                                      => [],
        });

        session()->flash('status-message', 'Reservation updated.');
    }

    public function viewReservation(int $id): void
    {
        $this->selectedId = $id;
    }

    public function closeDetail(): void
    {
        $this->selectedId = null;
    }

    /** Manually (re)send a reservation to GuestPlan, e.g. after a failure. */
    public function retryGuestplan(int $id): void
    {
        $r  = Reservation::findOrFail($id);
        $ok = app(GuestplanClient::class)->sync($r);

        $ok
            ? session()->flash('status-message', 'Sent to GuestPlan.')
            : session()->flash('status-error', 'GuestPlan did not accept it: ' . ($r->fresh()->guestplan_error ?? 'unknown error'));
    }

    public function resendEmail(int $id): void
    {
        $ok = app(ReservationNotifier::class)->sendEmail(Reservation::findOrFail($id));

        $ok
            ? session()->flash('status-message', 'Confirmation email sent.')
            : session()->flash('status-error', 'The email could not be sent. Check your mail settings and storage/logs/laravel.log.');
    }

    public function delete(int $id): void
    {

        Reservation::whereKey($id)->delete();

        if ($this->selectedId === $id) {
            $this->selectedId = null;
        }

        session()->flash('status-message', 'Reservation deleted.');
    }

    public function render()
    {
        $today = today()->toDateString();

        // A hand-edited URL like ?dateFilter=banana must not crash the page.
        if ($this->dateFilter !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->dateFilter)) {
            $this->dateFilter = '';
            $this->scope      = 'today';
        }
        if (! in_array($this->scope, ['today', 'upcoming', 'past', 'all', 'date'], true)) {
            $this->scope = 'today';
        }

        $q = Reservation::query()->with('table');

        match ($this->scope) {
            'today'    => $q->whereDate('reservation_date', $today),
            'upcoming' => $q->whereDate('reservation_date', '>=', $today),
            'past'     => $q->whereDate('reservation_date', '<', $today),
            'date'     => $q->whereDate('reservation_date', $this->dateFilter ?: $today),
            default    => null,
        };

        $q->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
          ->when($this->search !== '', function ($q) {
              $term = '%' . $this->search . '%';
              $q->where(fn ($q) => $q->where('reference', 'like', $term)
                  ->orWhere('name', 'like', $term)
                  ->orWhere('email', 'like', $term)
                  ->orWhere('phone', 'like', $term));
          });

        $this->scope === 'past'
            ? $q->orderByDesc('reservation_date')->orderByDesc('start_time')
            : $q->orderBy('reservation_date')->orderBy('start_time');

        $reservations = $q->paginate(15);

        $live = fn () => Reservation::whereNotIn('status', ['cancelled', 'no_show']);

        return view('livewire.reservations.manager', [
            'reservations'  => $reservations,
            'grouped'       => $reservations->getCollection()->groupBy(fn ($r) => $r->reservation_date->toDateString()),
            'selected'      => $this->selectedId ? Reservation::with('table')->find($this->selectedId) : null,
            'statuses'      => Reservation::STATUSES,
            'todayCount'    => $live()->whereDate('reservation_date', $today)->count(),
            'todayGuests'   => (int) $live()->whereDate('reservation_date', $today)->sum('party_size'),
            'waitingCount'  => Reservation::whereIn('status', ['pending', 'confirmed'])->whereDate('reservation_date', $today)->count(),
            'weekCount'     => $live()->whereBetween('reservation_date', [$today, today()->addDays(6)->toDateString()])->count(),
        ]);
    }
}
