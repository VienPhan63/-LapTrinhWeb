<?php

namespace Modules\Sales\Jobs;

use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Modules\Sales\Models\InvoiceRequest;
use Modules\Sales\Services\InvoiceService;

/** SAL-MF-04: gửi lại yêu cầu sang Invoicing. Hiện chạy ngay (dispatchSync); chưa đưa vào hàng đợi nền. */
class SendInvoiceRequestJob
{
    use Dispatchable;

    public function __construct(private User $user, private InvoiceRequest $record) {}

    public function handle(InvoiceService $service): void
    {
        $service->send($this->user, $this->record);
    }
}
