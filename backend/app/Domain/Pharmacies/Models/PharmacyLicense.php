<?php

namespace App\Domain\Pharmacies\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyLicense extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const EXTENSIONS = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    public const SUMMARY_COLUMNS = ['id', 'pharmacy_id', 'reference', 'status', 'review_note', 'created_at', 'reviewed_at'];

    protected $fillable = ['submitted_by', 'reviewed_by', 'reference', 'document', 'mime', 'checksum', 'status', 'review_note', 'reviewed_at'];

    protected $hidden = ['document', 'checksum'];

    protected function casts(): array
    {
        return ['reference' => 'encrypted', 'document' => 'encrypted', 'review_note' => 'encrypted', 'reviewed_at' => 'datetime'];
    }
}
