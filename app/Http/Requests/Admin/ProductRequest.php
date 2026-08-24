<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($productId)],
            // Kategori opsional; kosong = produk tampil di "Semua" tanpa tab kategori.
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'original_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight_grams' => ['required', 'integer', 'min:1'],
            // Origin supplier produk (ID destinasi Komerce). Kosong = pakai origin default toko.
            'origin_destination_id' => ['nullable', 'string', 'max:20'],
            'origin_label' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            // Galeri multi-gambar: total (tersimpan + baru) maks. 4 termasuk gambar utama.
            'images' => [
                'nullable',
                'array',
                'max:4',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $product = $this->route('product');
                    $existing = $product ? $product->gallery()->count() : 0;

                    if ($existing + count($value) > 4) {
                        $fail('Total gambar produk maksimal 4 (termasuk gambar utama).');
                    }
                },
            ],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }
}
