<?php

namespace App\Http\Requests;

use App\Support\AuthorizedPickupFields;
use Illuminate\Foundation\Http\FormRequest;

class StorePickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage children');
    }

    public function rules(): array
    {
        return AuthorizedPickupFields::rules();
    }

    public function messages(): array
    {
        return AuthorizedPickupFields::messages();
    }
}
