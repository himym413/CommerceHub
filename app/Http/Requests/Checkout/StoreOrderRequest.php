<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'delivery_instructions' => ['nullable', 'string', 'max:1000'],
            'expected_total_cents' => ['required', 'integer', 'min:0'],

            'items' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'items.*' => ['array:product_id,quantity,expected_unit_price_cents'],
            'items.*.product_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'between:1,999'],
            'items.*.expected_unit_price_cents' => ['required', 'integer', 'min:0'],

            'idempotency_key' => ['required', 'string', 'uuid'],
        ];
    }
}
