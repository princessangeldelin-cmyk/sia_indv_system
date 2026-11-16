<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $fullWrite = $this->isMethod('POST') || $this->isMethod('PUT');
        $required = $fullWrite ? 'required' : 'sometimes|required';
        $presence = $this->isMethod('PUT') ? 'present' : 'sometimes';

        return [
            'name' => [$required, 'string', 'min:3', 'max:255'],
            'category_id' => [
                $required,
                'integer',
                Rule::exists('categories', 'id')->where('tenant_id', $this->user()->tenant_id),
            ],
            'price' => [$required, 'numeric', 'min:0'],
            'description' => [$presence, 'nullable', 'string', 'max:1000'],
            'image' => ['sometimes', 'nullable', 'image', 'max:2048'],
            'stock' => [$required, 'integer', 'min:0'],
            'min_stock' => [$required, 'integer', 'min:0'],
            'track_stock' => [$required, 'boolean'],
            'is_available' => [$required, 'boolean'],
        ];
    }
}
