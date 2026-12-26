<?php

namespace App\Livewire\Admin;

use App\Services\GiftPoints\GiftRules;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Admin > Points Rules: edit how customers earn points and what they can swap them for. */
#[Layout('layouts.app')]
class GiftPointRules extends Component
{
    public string $perPound = '1';
    public string $expiresDays = '90';
    public ?string $startsAt = null;

    /** @var array<int,array{points:string,value:string}> */
    public array $tiers = [];

    public bool $saved = false;

    public function mount(): void
    {
        $r = GiftRules::all();

        $this->perPound    = rtrim(rtrim(number_format($r['per_pound'], 2, '.', ''), '0'), '.');
        $this->expiresDays = (string) $r['expires_in_days'];
        $this->startsAt    = $r['counting_starts_at'] ? substr((string) $r['counting_starts_at'], 0, 10) : null;

        foreach ($r['tiers'] as $points => $value) {
            $this->tiers[] = ['points' => (string) $points, 'value' => rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.')];
        }

        if (! $this->tiers) {
            $this->tiers[] = ['points' => '', 'value' => ''];
        }
    }

    public function addTier(): void
    {
        if (count($this->tiers) < 12) {
            $this->tiers[] = ['points' => '', 'value' => ''];
        }
    }

    public function removeTier(int $index): void
    {
        unset($this->tiers[$index]);
        $this->tiers = array_values($this->tiers);
        $this->saved = false;
    }

    public function updated(): void
    {
        $this->saved = false;
    }

    public function save(): void
    {
        $this->validate([
            'perPound'         => ['required', 'numeric', 'min:0.01', 'max:100'],
            'expiresDays'      => ['required', 'integer', 'min:1', 'max:3650'],
            'startsAt'         => ['nullable', 'date'],
            'tiers'            => ['required', 'array', 'min:1', 'max:12'],
            'tiers.*.points'   => ['required', 'integer', 'min:1', 'max:1000000'],
            'tiers.*.value'    => ['required', 'numeric', 'min:0.01', 'max:1000'],
        ], [
            'tiers.*.points.required' => 'Enter the points needed.',
            'tiers.*.points.integer'  => 'Points must be a whole number.',
            'tiers.*.value.required'  => 'Enter the voucher value in £.',
            'tiers.*.value.numeric'   => 'Voucher value must be a number.',
        ]);

        // the same points amount twice would make one of the two vouchers unreachable
        $points = array_map(fn ($t) => (int) $t['points'], $this->tiers);
        if (count($points) !== count(array_unique($points))) {
            $this->addError('tiers', 'Each voucher needs a different points amount.');
            return;
        }

        GiftRules::save((float) $this->perPound, (int) $this->expiresDays, $this->startsAt ?: null, $this->tiers);

        // reload so the list shows exactly what was saved (cleaned and sorted)
        $this->tiers = [];
        $this->mount();
        $this->saved = true;
    }

    public function render()
    {
        return view('livewire.admin.gift-point-rules');
    }
}
