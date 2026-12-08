<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    public const STATUSES = [
        'pending'   => 'Pending',
        'confirmed' => 'Confirmed',
        'seated'    => 'Seated',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'no_show'   => 'No show',
    ];

    /** Statuses that hold a table. Completed / cancelled / no-show free it. */
    public const ACTIVE = ['pending', 'confirmed', 'seated'];

    protected $guarded = [];

    protected $casts = [
        'reservation_date'     => 'date',
        'confirmation_sent_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $r) {
            $r->reference ??= static::makeReference();
        });
    }

    public static function makeReference(): string
    {
        $alphabet = str_split('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'); // no 0/O/1/I
        do {
            $ref = config('reservations.reference_prefix', 'JF') . '-'
                . implode('', array_map(fn () => $alphabet[array_rand($alphabet)], range(1, 6)));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereIn('status', self::ACTIVE);
    }

    public function getStartLabelAttribute(): string
    {
        return Carbon::parse($this->start_time)->format('g:i a');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
