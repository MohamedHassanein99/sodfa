<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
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

            'colors'            => 'required|array|min:1',
            'colors.*.color_id' => 'required|exists:colors,id',
            'colors.*.existing_images' => 'nullable|array', // URLs للصور القديمة
            'colors.*.existing_images.*' => 'url', // كل صورة قديمة لازم URL
            'colors.*.new_images' => 'nullable|array', // Files للصور الجديدة
            'colors.*.new_images.*' => 'file|image|mimes:jpeg,png,jpg,webp|max:2048',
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
            'colors.*.new_images.*.image' => 'Each new image must be a valid image file.',
        ];
    }
}
