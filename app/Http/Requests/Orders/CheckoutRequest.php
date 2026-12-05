<?php

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'address_id' => ['required', 'integer', 'exists:addresses,address_id'],
            'recipient_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'recipient_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'shipping_address_line' => ['sometimes', 'nullable', 'string', 'max:500'],
            'shipping_district' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_province' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shipping_postal_code' => ['sometimes', 'nullable', 'string', 'max:15'],
            'customer_note' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
