<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_accepting'            => 'boolean',
        'send_confirmation_email' => 'boolean',
        'guestplan_enabled'       => 'boolean',
    ];

    /** The single settings row (created with defaults if missing). */
    public static function current(): self
    {
        return static::query()->first() ?? static::create([])->refresh();
    }
}
