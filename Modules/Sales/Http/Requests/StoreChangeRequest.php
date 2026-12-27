<?php

namespace Modules\Sales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChangeRequest extends FormRequest
{
    /** Quyền trên từng đơn được kiểm tra thêm ở Controller và Service. */
    public function authorize(): bool
    {
        return $this->user()->can('access Sales');
    }

    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer'],
            'version' => ['required', 'integer'],          // phát hiện trang đã cũ
            'request_key' => ['required', 'uuid'],         // chống gửi trùng
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
