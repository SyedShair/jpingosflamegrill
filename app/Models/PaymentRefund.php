<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One refund issued against a Dojo card payment (full or partial). */
class PaymentRefund extends Model
{
    protected $table = 'payment_refunds';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** The admin who pressed Refund (null if the user was deleted). */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }
}
