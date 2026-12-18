<?php

namespace App\Http\Requests\GoodsReceiptManagement;

use Illuminate\Foundation\Http\FormRequest;

class GoodsReceiptActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = str_ends_with($this->path(), '/verify') ? 'goods_receipts.verify' : 'goods_receipts.cancel';

        return $this->user()?->can($permission) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'encrypted_id' => ['required', 'string', 'max:500'],
        ];
    }
}
