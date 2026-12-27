<?php

namespace Modules\Sales\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Services\{FakeInventory, FakeInvoicing, InventoryGateway, InvoicingGateway};
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Phần dùng chung của các controller Sales. */
trait HandlesSales
{
    /** Chỉ người phụ trách hoặc quản lý thấy đơn; người khác nhận 404. */
    private function visible(Request $request, int $id): SalesOrder
    {
        $order = SalesOrder::findOrFail($id);
        abort_unless($order->salesperson_id === $request->user()->id || $request->user()->can('approve sales changes'), 404);

        return $order;
    }

    /** Lọc danh sách theo quyền. */
    private function scoped(Request $request, $query)
    {
        if (! $request->user()->can('approve sales changes')) {
            $query->whereHas('order', fn ($q) => $q->where('salesperson_id', $request->user()->id));
        }

        return $query->with('order')->latest('id')->paginate(20);
    }

    /** Ô "giả lập lỗi" trên giao diện, chỉ có tác dụng với bản Fake (local/testing). */
    private function simulate(Request $request): void
    {
        $invoicing = app(InvoicingGateway::class);
        if ($invoicing instanceof FakeInvoicing) $invoicing->fail = $request->boolean('fail');
        $inventory = app(InventoryGateway::class);
        if ($inventory instanceof FakeInventory) $inventory->fail = $request->boolean('fail');
    }

    /** Đưa lỗi nghiệp vụ (409/422) về lại trang để người dùng đọc được. */
    private function run(callable $action, string $message)
    {
        try {
            $action();
        } catch (HttpException $e) {
            if (! in_array($e->getStatusCode(), [409, 422], true)) throw $e;

            return back()->withErrors($e->getMessage());
        }

        return back()->with('status', $message);
    }
}
