<?php

namespace LaravelAccess\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use LaravelAccess\Support\TeamKey;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $teamKey = TeamKey::from($this->input('team_id'));

        return [
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/',
                Rule::unique(config('access.tables.roles'), 'slug')->where('team_key', $teamKey),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'team_id' => ['nullable', 'integer'],
            'is_super_admin' => ['sometimes', 'boolean'],
        ];
    }
}
