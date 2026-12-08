<?php

// Save as: app/Models/PrintJob.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintJob extends Model
{
    protected $fillable = [
        'order_id',
        'width',
        'status',
        'attempts',
        'claimed_at',
        'printed_at',
        'error',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
        'printed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
