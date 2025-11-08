<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'              => 'required|string|max:255',
            'category_id'       => 'required|exists:categories,id',
            'description'       => 'required|string',
            'product_advantage' => 'nullable|string',
            'price'             => 'required|numeric',
            'is_featured'       => 'boolean',

            'colors'                 => 'required|array|min:1',
            'colors.*.color_id'      => 'required|exists:colors,id',
            'colors.*.images'        => 'required|array|min:1',

            // ✅ كل صورة لازم يبقى عندها base64 + نوع الصورة
            'colors.*.images.*.image'       => 'required|string',
            'colors.*.images.*.image_type'  => 'required|string|in:jpeg,png,jpg,webp',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'              => 'Product name is required.',
            'category_id.required'       => 'Category is required.',
            'category_id.exists'         => 'Selected category does not exist.',
            'description.required'       => 'Description is required.',
            'price.required'             => 'Price is required.',
            'price.numeric'              => 'Price must be a number.',
            'colors.required'            => 'At least one color is required.',
            'colors.*.color_id.required' => 'Color ID is required.',
            'colors.*.color_id.exists'   => 'Selected color does not exist.',
            'colors.*.images.required'   => 'At least one image is required for each color.',
            'colors.*.images.*.image.required'      => 'Each image must be provided in base64 format.',
            'colors.*.images.*.image_type.required' => 'Each image must have a type.',
            'colors.*.images.*.image_type.in'       => 'Image type must be jpeg, png, jpg, or webp.',
        ];
    }
}
