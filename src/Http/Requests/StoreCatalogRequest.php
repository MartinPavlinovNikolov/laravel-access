<?php

namespace LaravelAccess\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $table = $this->routeIs('access.actions.*')
            ? config('access.tables.actions')
            : config('access.tables.permissions');

        return [
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', Rule::unique($table, 'slug')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }
}
