<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadAvatarRequest extends FormRequest
{
    public function rules(): array
    {
        return ['avatar' => ['bail', 'required', 'file', 'max:2048', 'mimetypes:image/jpeg,image/png', 'dimensions:max_width=2048,max_height=2048']];
    }
}
