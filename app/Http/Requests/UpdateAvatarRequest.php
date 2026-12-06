<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // First gate only. Client name and MIME type are never trusted;
            // AvatarProcessor decodes and re-encodes the pixels regardless.
            'avatar' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048', // KB
                'dimensions:max_width=3000,max_height=3000', // blocks decompression bombs
            ],
        ];
    }
}
