<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetParentPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage children');
    }
}
