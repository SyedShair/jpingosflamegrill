{{--
  Dish picker used by the deal form (Flash Deal, Happy Hour, Lunch Special,
  BOGO, Free Gift). Shows EVERY dish in a scrollable checkbox list instead of
  a cramped 5-row multi-select, so no Ctrl-click and nothing is cut off.

  Expects: $field (Livewire property name), $selected (its current ids),
           $label, $items (dishes), $hint (optional), $error (bool, optional)
  Single root element on purpose (Livewire requirement for included views).
--}}
@php
  $selectedIds   = array_map('strval', $selected ?? []);
  $selectedCount = count($selectedIds);
@endphp
<div class="dish-picker border rounded-3 p-2 {{ ! empty($error) ? 'border-danger' : '' }}">
  <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
    <span class="fw-semibold">{{ $label }}</span>
    <span class="badge bg-primary">{{ $selectedCount }} selected</span>
    <div class="ms-auto d-flex gap-1">
      <button type="button" class="btn btn-sm btn-outline-primary py-0"
        wire:click="selectAllShown('{{ $field }}')">Select all shown</button>
      <button type="button" class="btn btn-sm btn-outline-secondary py-0"
        wire:click="clearSelection('{{ $field }}')" @disabled($selectedCount === 0)>Clear</button>
    </div>
  </div>

  <input type="text" wire:model.live.debounce.250ms="itemSearch"
    class="form-control form-control-sm mb-2" placeholder="Search dishes...">

  <div class="list-group" style="max-height:280px;overflow-y:auto;">
    @forelse ($items as $mi)
      <label class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-2"
        style="cursor:pointer;" wire:key="{{ $field }}-{{ $mi->id }}">
        <input class="form-check-input mt-0 flex-shrink-0" type="checkbox"
          value="{{ $mi->id }}" wire:model.live="{{ $field }}">
        <span class="flex-grow-1">
          {{ $mi->name }}
          @if ($mi->category?->name)
            <span class="text-muted small">· {{ $mi->category->name }}</span>
          @endif
        </span>
        <span class="small text-muted flex-shrink-0">£{{ number_format((float) $mi->price, 2) }}</span>
      </label>
    @empty
      <div class="list-group-item text-muted small">No dishes match your search.</div>
    @endforelse
  </div>

  <div class="form-text mb-0">
    {{ count($items) }} {{ \Illuminate\Support\Str::plural('dish', count($items)) }} shown{{ ! empty($hint) ? ' · '.$hint : '' }}
  </div>
</div>