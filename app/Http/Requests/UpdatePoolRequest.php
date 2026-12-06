<?php

namespace App\Http\Requests;

use App\Rules\StratumPoolUrl;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership is enforced by the route's "can:update,miner" middleware; this is a second line of defence.
        return $this->user()->can('update', $this->route('miner'));
    }

    public function rules(): array
    {
        return [
            'pool_url' => ['required', 'string', new StratumPoolUrl],
        ];
    }
}
