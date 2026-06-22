<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SearchInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Laravel's "boolean" validation rule only accepts true/false/0/1/"0"/"1" —
     * not the literal string "true" a query string like ?availableOnly=true sends.
     * Normalize via Request::boolean() (which does handle that) before validating.
     */
    protected function prepareForValidation(): void
    {
        foreach (['parking', 'availableOnly'] as $key) {
            if ($this->has($key)) {
                $this->merge([$key => $this->boolean($key)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'floor' => ['sometimes', 'integer', 'min:0'],
            'minArea' => ['sometimes', 'numeric', 'min:0'],
            'maxArea' => ['sometimes', 'numeric', 'min:0'],
            'minPrice' => ['sometimes', 'numeric', 'min:0'],
            'maxPrice' => ['sometimes', 'numeric', 'min:0'],
            'parking' => ['sometimes', 'boolean'],
            'availableOnly' => ['sometimes', 'boolean'],
            'features' => ['sometimes', 'array'],
            'features.*' => ['string', Rule::in(['ascensor', 'terraza', 'balcon'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $data = $validator->getData();

            if (isset($data['minArea'], $data['maxArea']) && $data['minArea'] > $data['maxArea']) {
                $validator->errors()->add('maxArea', 'El área máxima debe ser mayor o igual que el área mínima.');
            }

            if (isset($data['minPrice'], $data['maxPrice']) && $data['minPrice'] > $data['maxPrice']) {
                $validator->errors()->add('maxPrice', 'El precio máximo debe ser mayor o igual que el precio mínimo.');
            }
        });
    }

    /**
     * Maps validated camelCase request input to the snake_case filter keys
     * SearchInventoryService (and the copilot's SearchInventory tool) expect.
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'floor' => $validated['floor'] ?? null,
            'min_area' => $validated['minArea'] ?? null,
            'max_area' => $validated['maxArea'] ?? null,
            'min_price' => $validated['minPrice'] ?? null,
            'max_price' => $validated['maxPrice'] ?? null,
            'parking' => $validated['parking'] ?? null,
            'available_only' => $validated['availableOnly'] ?? false,
            'features' => $validated['features'] ?? [],
        ];
    }
}
