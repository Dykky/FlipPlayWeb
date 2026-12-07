<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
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
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        $mediaParam = $this->route('media') ?? $this->route('id');
        $mediaId = is_object($mediaParam) ? $mediaParam->getKey() : $mediaParam;

        return [
            'title' => [
                $isUpdate ? 'sometimes' : 'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($mediaId),
            ],
            'type' => [
                $isUpdate ? 'sometimes' : 'required',
                'string',
                'max:50',
            ],
            'genre' => [
                $isUpdate ? 'sometimes' : 'required',
                'string',
                'max:100',
            ],
            'rating' => [
                'sometimes',
                'numeric',
                'min:0',
                'max:10',
            ],
            'release_year' => [
                $isUpdate ? 'sometimes' : 'required',
                'integer',
                'min:1900',
                'max:2100',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'file_path' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
            'is_available' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah terdaftar di sistem.',
            'type.required' => 'Tipe media (Anime, Manga, Movie, dll.) wajib diisi.',
            'genre.required' => 'Genre media wajib diisi.',
            'rating.numeric' => 'Rating harus berupa angka.',
            'rating.min' => 'Rating minimal adalah 0.',
            'rating.max' => 'Rating maksimal adalah 10.',
            'release_year.required' => 'Tahun rilis wajib diisi.',
            'release_year.integer' => 'Tahun rilis harus berupa angka tahun yang valid.',
            'file_path.image' => 'File thumbnail harus berupa gambar.',
            'file_path.mimes' => 'Format gambar harus jpg, jpeg, png, atau webp.',
            'file_path.max' => 'Ukuran gambar maksimal 10 MB.',
            'is_available.boolean' => 'Status ketersediaan harus bernilai true atau false.',
        ];
    }
}
