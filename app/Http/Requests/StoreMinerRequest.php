<?php

namespace App\Http\Requests;

use App\Rules\ValidStratumUrl;
use Illuminate\Foundation\Http\FormRequest;

class StoreMinerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'ip_address' => ['required', 'ip'],
            'pool_url' => ['bail', 'required', 'string', 'max:512', new ValidStratumUrl],
            'worker_name' => ['required', 'string', 'max:128', 'not_regex:/\p{Cc}/u'],
        ];
    }
}
