<?php

namespace App\Http\Requests\Publisher;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Catalogue metadata for a new publisher book.
 *
 * `category_ids` and the uploads are optional: the portal form only renders the core metadata,
 * while the API accepts a cover image and the e-book PDF when a client sends them.
 */
class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author_name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'discount_percent' => ['nullable', 'integer', 'between:0,100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'page_count' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'cover' => ['nullable', 'image', 'max:4096'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul buku wajib diisi.',
            'title.max' => 'Judul buku maksimal 255 karakter.',
            'author_name.required' => 'Nama penulis wajib diisi.',
            'author_name.max' => 'Nama penulis maksimal 255 karakter.',
            'price.required' => 'Harga buku wajib diisi.',
            'price.integer' => 'Harga buku harus berupa angka.',
            'price.min' => 'Harga buku tidak boleh negatif.',
            'discount_percent.between' => 'Diskon harus antara 0 sampai 100 persen.',
            'isbn.max' => 'ISBN maksimal 20 karakter.',
            'page_count.integer' => 'Jumlah halaman harus berupa angka.',
            'page_count.min' => 'Jumlah halaman minimal 1.',
            'category_ids.array' => 'Pilihan kategori tidak valid.',
            'category_ids.*.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'cover.image' => 'Sampul harus berupa berkas gambar.',
            'cover.max' => 'Ukuran sampul maksimal 4 MB.',
            'file.mimes' => 'Berkas e-book harus berformat PDF.',
            'file.max' => 'Ukuran berkas e-book maksimal 20 MB.',
        ];
    }
}
