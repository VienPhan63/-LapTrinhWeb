<?php

namespace Modules\Sales\Services;

use Modules\Sales\Models\InvoiceRequest;

/** Hợp đồng với phân hệ Invoicing. Khi Invoicing làm xong, chỉ cần viết một class thật. */
interface InvoicingGateway
{
    /** @return array{status:string, invoice_number?:string, error?:string} status: pending|issued|failed */
    public function send(InvoiceRequest $request): array;
}
