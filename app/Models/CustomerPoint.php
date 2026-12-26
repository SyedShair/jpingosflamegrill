<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPoint extends Model
{
    protected $fillable = ['customer_id', 'order_id', 'type', 'points', 'coupon_id', 'note'];

    protected $casts = ['points' => 'integer'];
}
