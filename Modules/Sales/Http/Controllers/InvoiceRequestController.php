<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Sales\Http\Controllers\Concerns\HandlesSales;
use Modules\Sales\Http\Requests\StoreInvoiceRequest;
use Modules\Sales\Jobs\SendInvoiceRequestJob;
use Modules\Sales\Models\InvoiceRequest;
use Modules\Sales\Services\InvoiceService;

/** SAL-MF-04 */
class InvoiceRequestController
{
    use HandlesSales;

    public function index(Request $request)
    {
        return view('sales::invoice-requests', ['items' => $this->scoped($request, InvoiceRequest::query())]);
    }

    public function store(StoreInvoiceRequest $request, InvoiceService $service)
    {
        $data = $request->validated();
        $order = $this->visible($request, $data['order_id']);
        $this->simulate($request);

        return $this->run(fn () => $service->create($request->user(), $order, $data['version'], $data['qty'], $data['request_key']), 'Đã gửi yêu cầu lập hóa đơn. Xem trạng thái bên dưới.');
    }

    public function action(Request $request, int $invoice, string $action, InvoiceService $service)
    {
        $invoice = InvoiceRequest::findOrFail($invoice);
        $this->visible($request, $invoice->order_id);
        abort_if($action === 'paid' && ! app()->environment('local', 'testing'), 404); // nút giả lập
        $this->simulate($request);

        return $this->run(fn () => match ($action) {
            'retry' => SendInvoiceRequestJob::dispatchSync($request->user(), $invoice),
            'void' => $service->void($request->user(), $invoice),
            'paid' => $service->markPaid($request->user(), $invoice),
        }, 'Đã cập nhật yêu cầu hóa đơn.');
    }
}
