<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyDecision extends Model
{
    protected $fillable = ['actor_id', 'event', 'reason'];
}
