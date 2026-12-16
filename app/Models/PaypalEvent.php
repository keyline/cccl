<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A webhook message from PayPal. "event_id" is unique, so repeats are ignored. */
class PaypalEvent extends Model
{
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
