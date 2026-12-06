<?php

namespace App\Http\Requests;

use App\Models\Miner;
use App\Rules\StratumPoolUrl;
use Illuminate\Foundation\Http\FormRequest;

class StoreMinerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Miner::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // Private/LAN addresses are valid: hosted miners live on private networks.
            'ip_address' => ['required', 'ip'],
            'pool_url' => ['required', 'string', new StratumPoolUrl],
            'worker' => ['required', 'string', 'regex:/\A[A-Za-z0-9._-]{1,64}\z/'],
        ];
    }
}
