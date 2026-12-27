<?php

namespace Modules\Sales\Services;

use Modules\Sales\Models\InvoiceRequest;

/** GIẢ LẬP Invoicing cho máy dev/test. Số hóa đơn DEMO- không phải chứng từ thật. */
class FakeInvoicing implements InvoicingGateway
{
    public bool $fail = false; // bật để thử nhánh "hóa đơn lỗi"

    public function send(InvoiceRequest $request): array
    {
        return $this->fail
            ? ['status' => 'failed', 'error' => 'Giả lập: Invoicing từ chối yêu cầu.']
            : ['status' => 'issued', 'invoice_number' => 'DEMO-INV-'.$request->id];
    }
}
