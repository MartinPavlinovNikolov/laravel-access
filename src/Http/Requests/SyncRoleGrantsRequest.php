<?php

namespace LaravelAccess\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncRoleGrantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'grants' => ['required', 'array'],
            'grants.*.permission' => ['required', 'string'],
            'grants.*.action' => ['required', 'string'],
        ];
    }
}
