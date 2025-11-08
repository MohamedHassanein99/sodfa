<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'           => 'required|string|max:255',
            'phone'          => ['required', 'string', 'regex:/^(010|011|012|015)[0-9]{8}$/'],
            'city'           => 'required|string|max:255',
            'email'          => 'required|email|max:255',
            'address'        => 'required|string|max:255',
            'payment_method' => 'required|string|in:vodafone_cash,instapay',

            // ✅ Accept either File (jpeg/png) or Base64 string
            'receipt_image'      => 'required',
            'receipt_image_type' => 'nullable|string|in:jpeg,png,jpg,webp',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'            => 'Full name is required.',
            'phone.required'           => 'Phone number is required.',
            'phone.regex'              => 'Phone number format is invalid.',
            'city.required'            => 'City is required.',
            'email.required'           => 'Email is required.',
            'email.email'              => 'Email must be a valid email address.',
            'address.required'         => 'Address is required.',
            'payment_method.required'  => 'Payment method is required.',
            'payment_method.in'        => 'Payment method must be either vodafone_cash or instapay.',
            'receipt_image.required'   => 'Payment receipt image is required.',
            'receipt_image_type.in'    => 'Receipt image type must be jpeg, png, jpg, or webp.',
        ];
    }
}
