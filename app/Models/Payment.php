<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'user_id', 'recipient_id', 'service', 'amount_eur', 'fee_eur', 'total_eur',
        'amount_fcfa', 'total_fcfa', 'status', 'reference', 'events',
        'reference_number', 'details',
    ];

    protected function casts(): array
    {
        return ['events' => 'array'];
    }

    public function recipient()
    {
        return $this->belongsTo(Recipient::class);
    }
}
