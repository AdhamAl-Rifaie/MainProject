<?php

namespace App\Domain\Orders\Models;

use Illuminate\Database\Eloquent\Model;

class PrescriptionRequest extends Model
{
    public const SUMMARY_COLUMNS = ['id', 'pharmacy_name', 'review', 'reviewed_at', 'created_at'];

    protected $fillable = [
        'customer_id', 'pharmacy_id', 'pharmacy_name', 'submission_key',
        'image_mime', 'image_hash', 'image',
    ];

    protected $hidden = ['image', 'image_hash', 'submission_key'];

    protected function casts(): array
    {
        return ['image' => 'encrypted', 'review' => 'encrypted', 'reviewed_at' => 'datetime'];
    }
}
