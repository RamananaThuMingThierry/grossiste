<?php

namespace App\Http\Requests\CategoryManagement;

use Illuminate\Foundation\Http\FormRequest;

class SaveProductStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('categories.view') && $this->user()->can('categories.update');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $editing = $this->isMethod('PUT');
        $quantity = ['numeric', 'decimal:0,6', 'min:0', 'max:999999999999.999999'];

        return [
            'product_encrypted_id' => ['required', 'string', 'max:500'],
            'warehouse_encrypted_id' => [$editing ? 'prohibited' : 'required', 'string', 'max:500'],
            'stock_encrypted_id' => [$editing ? 'required' : 'prohibited', 'string', 'max:500'],
            'stock_version' => [$editing ? 'required' : 'prohibited', 'string', 'size:64'],
            'quantity' => ['bail', 'required', ...$quantity],
            'damaged_quantity' => ['bail', 'required', ...$quantity],
            'minimum_quantity' => ['bail', 'required', ...$quantity],
            'maximum_quantity' => ['bail', 'nullable', ...$quantity, 'gte:minimum_quantity'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'quantity' => 'quantité disponible',
            'damaged_quantity' => 'quantité endommagée',
            'minimum_quantity' => 'seuil minimum',
            'maximum_quantity' => 'seuil maximum',
            'reason' => 'motif',
        ];
    }
}
