<?php

namespace App\Http\Requests\Pharmacies;

use App\Http\Requests\Identity\AccountEmailRequest;
use App\Models\Pharmacy;
use Illuminate\Validation\Rule;

class InvitePharmacyMemberRequest extends AccountEmailRequest
{
    public function rules(): array
    {
        return parent::rules() + ['role' => ['sometimes', 'required', Rule::in(Pharmacy::OPERATOR_ROLES)]];
    }
}
