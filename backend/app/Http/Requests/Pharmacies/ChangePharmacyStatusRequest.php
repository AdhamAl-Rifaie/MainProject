<?php

namespace App\Http\Requests\Pharmacies;

use App\Domain\Pharmacies\Actions\PharmacyLifecycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangePharmacyStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(PharmacyLifecycle::REVIEW_STATUSES)],
        ];
    }
}
