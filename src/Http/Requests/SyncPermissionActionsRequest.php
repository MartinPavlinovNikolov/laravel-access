<?php

namespace LaravelAccess\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncPermissionActionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'actions' => ['required', 'array'],
            'actions.*' => ['required', 'string'],
        ];
    }
}
