<?php

namespace Modules\Sales\Services;

use Modules\Sales\Models\InvoiceRequest;

class PendingInvoicing implements InvoicingGateway
{
    public function send(InvoiceRequest $request): array { return ['status' => 'pending']; }
}
