<?php

namespace App\Http\Requests;

use App\Rules\ValidStratumUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdatePoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        $miner = $this->user()->miners()->findOrFail($this->route('minerId'));

        return Gate::allows('updatePool', $miner);
    }

    public function rules(): array
    {
        return ['pool_url' => ['bail', 'required', 'string', 'max:512', new ValidStratumUrl]];
    }
}
