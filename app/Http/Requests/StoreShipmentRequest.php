<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sender_name' => ['required', 'string', 'max:255'],
            'sender_phone' => ['required', 'string', 'max:50'],
            'sender_address' => ['required', 'string'],
            'sender_email' => ['nullable', 'email', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:50'],
            'recipient_address' => ['required', 'string'],
            'recipient_city' => ['required', 'string', 'max:255'],
            'recipient_postal_code' => ['nullable', 'string', 'max:20'],
            'weight' => ['required', 'numeric', 'min:0.1'],
            'type' => ['required', 'string', 'in:document,parcel,box'],
            'delivery_mode' => ['required', 'string', 'in:standard,express,overnight'],
            'payment_method' => ['required', 'string', 'in:prepaid,cod'],
            'cod_amount' => ['required_if:payment_method,cod', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
