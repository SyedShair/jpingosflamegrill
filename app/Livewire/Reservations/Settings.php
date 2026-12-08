<?php

namespace App\Livewire\Reservations;

use App\Models\Reservation;
use App\Models\ReservationSetting;
use App\Models\RestaurantTable;
use App\Services\GuestplanClient;
use App\Services\RestaurantOpeningHours;
use Livewire\Component;

class Settings extends Component
{
    public string $tab = 'tables';      // tables | rules | hours

    // booking rules
    public int $slot_interval = 30;
    public int $dining_duration = 90;
    public int $advance_days = 30;
    public int $min_notice_minutes = 60;
    public int $min_minutes_to_modify = 60;
    public int $last_seating_before_close = 60;
    public bool $is_accepting = true;
    public bool $send_confirmation_email = true;
    public bool $guestplan_enabled = false;

    // tables
    public string $tableName = '';
    public int $tableSeats = 2;
    public ?int $editingTableId = null;
    public int $bulkCount = 1;
    public int $bulkSeats = 2;

    public function mount(): void
    {

        $this->fill(ReservationSetting::current()->only([
            'slot_interval', 'dining_duration', 'advance_days',
            'min_notice_minutes', 'min_minutes_to_modify', 'last_seating_before_close', 'is_accepting',
            'send_confirmation_email', 'guestplan_enabled',
        ]));

    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['tables', 'rules', 'hours'], true)) {
            $this->tab = $tab;
            $this->resetErrorBag();
        }
    }

    // ================= Tables =================
    public function saveTable(): void
    {

        $data = $this->validate([
            'tableName'  => 'required|string|max:50',
            'tableSeats' => 'required|integer|min:1|max:50',
        ]);

        $payload = ['name' => $data['tableName'], 'seats' => $data['tableSeats']];

        if ($this->editingTableId) {
            RestaurantTable::whereKey($this->editingTableId)->update($payload);
            session()->flash('status-message', 'Table updated.');
        } else {
            RestaurantTable::create($payload + ['is_active' => true]);
            session()->flash('status-message', 'Table added.');
        }

        $this->cancelEdit();
    }

    public function editTable(int $id): void
    {
        $t = RestaurantTable::findOrFail($id);
        $this->editingTableId = $t->id;
        $this->tableName      = $t->name;
        $this->tableSeats     = (int) $t->seats;
    }

    public function cancelEdit(): void
    {
        $this->reset('editingTableId', 'tableName');
        $this->tableSeats = 2;
        $this->resetErrorBag();
    }

    public function toggleTable(int $id): void
    {

        $t = RestaurantTable::findOrFail($id);
        $t->update(['is_active' => ! $t->is_active]);

        session()->flash('status-message', $t->name . ($t->is_active ? ' activated.' : ' deactivated.'));
    }

    public function deleteTable(int $id): void
    {

        $hasUpcoming = Reservation::active()
            ->where('restaurant_table_id', $id)
            ->whereDate('reservation_date', '>=', today())
            ->exists();

        if ($hasUpcoming) {
            session()->flash('status-error', 'This table has upcoming reservations. Deactivate it instead, or move/cancel those bookings first.');

            return;
        }

        RestaurantTable::whereKey($id)->delete();
        session()->flash('status-message', 'Table deleted.');
    }

    /** Quickly add several identical tables, e.g. 5 tables of 4 seats. */
    public function bulkAdd(): void
    {

        $data = $this->validate([
            'bulkCount' => 'required|integer|min:1|max:50',
            'bulkSeats' => 'required|integer|min:1|max:50',
        ]);

        $next = RestaurantTable::count();
        for ($i = 1; $i <= $data['bulkCount']; $i++) {
            RestaurantTable::create([
                'name'      => 'Table ' . ($next + $i),
                'seats'     => $data['bulkSeats'],
                'is_active' => true,
            ]);
        }

        session()->flash('status-message', "{$data['bulkCount']} table(s) added.");
    }

    // ================= Booking rules =================
    public function saveRules(): void
    {

        $data = $this->validate([
            'slot_interval'             => 'required|integer|in:10,15,20,30,45,60',
            'dining_duration'           => 'required|integer|min:30|max:300',
            'advance_days'              => 'required|integer|min:1|max:365',
            'min_notice_minutes'        => 'required|integer|min:0|max:1440',
            'min_minutes_to_modify'     => 'required|integer|min:0|max:10080',
            'last_seating_before_close' => 'required|integer|min:0|max:240',
            'is_accepting'              => 'boolean',
            'send_confirmation_email'   => 'boolean',
            'guestplan_enabled'         => 'boolean',
        ]);

        // Never switch GuestPlan on without its keys: it would fail on every booking.
        if ($data['guestplan_enabled'] && ! app(GuestplanClient::class)->configured()) {
            $this->guestplan_enabled = false;
            $this->addError('guestplan_enabled', 'GuestPlan keys are missing. Add GUESTPLAN_BASE_URL, GUESTPLAN_ACCESS_KEY and GUESTPLAN_RESTAURANT_ID to .env, then run php artisan config:clear.');

            return;
        }

        ReservationSetting::current()->update($data);

        session()->flash('status-message', 'Booking rules saved.');
    }

    public function render()
    {
        $tables = RestaurantTable::withCount([
            'reservations as upcoming_count' => fn ($q) => $q->active()->whereDate('reservation_date', '>=', today()),
        ])->orderBy('seats')->orderBy('id')->get();

        return view('livewire.reservations.settings', [
            'tables' => $tables,
            'active' => $tables->where('is_active', true),
            'guestplanConfigured' => app(GuestplanClient::class)->configured(),
            'hours'  => app(RestaurantOpeningHours::class)->all(),
            'days'   => [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'],
        ]);
    }
}
