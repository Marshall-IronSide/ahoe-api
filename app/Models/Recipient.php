<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipient extends Model
{
    protected $fillable = ['user_id', 'name', 'phone', 'city', 'relationship', 'meter_number', 'language'];
}
