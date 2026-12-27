<?php

namespace LaravelAccess\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isAction = $this->routeIs('access.actions.*');
        $table = $isAction ? config('access.tables.actions') : config('access.tables.permissions');
        $id = $isAction ? $this->route('action') : $this->route('permission');
        $id = is_object($id) ? $id->getKey() : $id;

        return [
            'slug' => ['sometimes', 'required', 'string', 'max:255', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', Rule::unique($table, 'slug')->ignore($id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }
}
