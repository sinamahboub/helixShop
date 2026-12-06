<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', 'unique:coupons,code'],
            'type' => ['required', 'string', 'in:percent,fixed'],
            'value' => [
                'required',
                'integer',
                'min:1',
                Rule::when($this->input('type') === 'percent', ['max:100']),
            ],
            'min_order_amount' => ['sometimes', 'integer', 'min:0'],
            'max_discount_amount' => ['nullable', 'integer', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit_mode' => ['sometimes', 'string', 'in:none,once,limit'],
            'per_user_limit_value' => ['nullable', 'integer', 'min:1', 'required_if:per_user_limit_mode,limit'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after:valid_from'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
