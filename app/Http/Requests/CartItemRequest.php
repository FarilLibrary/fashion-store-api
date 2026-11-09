<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    
    public function rules(): array
    {
        $rules = ['quantity' => 'required|integer|min:1|max:99'];
    
        if ($this->isMethod('post')) {
            $rules['variant_id'] = 'required|integer|exists:product_variants,id';
        }
    
        return $rules;
    }

}
