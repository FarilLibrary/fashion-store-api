<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
{
    return true;
}

public function rules(): array
{
    $req = $this->isMethod('post') ? 'required' : 'sometimes';

    return [
        'label'          => "$req|string|max:50",
        'recipient_name' => "$req|string|max:100",
        'phone'          => "$req|string|max:20",
        'province'       => "$req|string|max:100",
        'city'           => "$req|string|max:100",
        'district'       => "$req|string|max:100",
        'postal_code'    => "$req|string|max:10",
        'full_address'   => "$req|string|max:500",
        'is_default'     => 'sometimes|boolean',
    ];
}
}
