<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\DB;
use Modules\Sales\Models\{SalesOrder, SalesOrderLine};

/** Công thức dùng chung cho MF-04 và MF-05. Mọi phép tính theo TỪNG DÒNG. */
class OrderRules
{
    /** Số đã yêu cầu hoặc đã lập hóa đơn. 'failed' vẫn giữ chỗ vì còn được thử lại; chỉ 'voided' mới trả lại. */
    public function billed(SalesOrderLine $line, ?array $statuses = null): int
    {
        return (int) DB::table('sales_invoice_request_lines as l')
            ->join('sales_invoice_requests as r', 'r.id', '=', 'l.invoice_request_id')
            ->where('l.order_line_id', $line->id)
            ->whereIn('r.status', $statuses ?? ['pending', 'issued', 'failed'])
            ->sum('l.qty');
    }

    /** MF-04: còn được lập hóa đơn bao nhiêu (SAL-AC-04). */
    public function invoiceable(SalesOrderLine $line): int
    {
        $active = $line->ordered_qty - $line->cancelled_qty;
        $eligible = config('sales_options.invoice_policy') === 'ordered' ? $active : min($line->delivered_qty, $active);

        return max(0, $eligible - $this->billed($line));
    }

    /** MF-05: chỉ hủy được phần chưa giao VÀ chưa lập hóa đơn. */
    public function cancellable(SalesOrderLine $line): int
    {
        return max(0, $line->ordered_qty - $line->cancelled_qty - max($line->delivered_qty, $this->billed($line)));
    }

    /** MF-04 bước 5: chỉ đóng đơn khi không còn nghĩa vụ nào. Gọi bên trong transaction đã khóa đơn. */
    public function refreshStatus(SalesOrder $order): void
    {
        $lines = $order->lines()->get();
        $open = $order->invoiceRequests()->whereIn('status', ['pending', 'failed'])->exists()
            || $order->invoiceRequests()->where('status', 'issued')->where('payment_status', '!=', 'paid')->exists()
            || $order->changeRequests()->whereIn('status', ['pending_approval', 'releasing', 'needs_reconciliation'])->exists();

        foreach ($lines as $line) {
            $active = $line->ordered_qty - $line->cancelled_qty;
            $open = $open || $line->delivered_qty < $active || $this->billed($line, ['issued']) < $active;
        }

        $allCancelled = $lines->every(fn ($l) => $l->cancelled_qty === $l->ordered_qty);
        $order->status = $open ? 'confirmed' : ($allCancelled ? 'cancelled' : 'completed');
        $order->save();
    }

    public function audit(SalesOrder $order, int $userId, string $action, array $detail = []): void
    {
        DB::table('sales_audits')->insert(['order_id' => $order->id, 'user_id' => $userId,
            'action' => $action, 'detail' => json_encode($detail), 'created_at' => now()]);
    }

    /** Khóa đơn để hai thao tác trên cùng đơn phải chạy lần lượt. */
    public function lock(int $orderId): SalesOrder
    {
        return SalesOrder::whereKey($orderId)->lockForUpdate()->firstOrFail();
    }

    /** Lọc dòng số lượng 0, sắp xếp để cùng nội dung luôn cho cùng hash. */
    public function normalize(array $qtyByLine): array
    {
        $clean = [];
        foreach ($qtyByLine as $lineId => $qty) {
            abort_if((int) $qty < 0, 422, 'Số lượng không được âm.');
            if ((int) $qty > 0) $clean[(int) $lineId] = (int) $qty;
        }
        abort_if(! $clean, 422, 'Hãy nhập số lượng cho ít nhất một dòng.');
        ksort($clean);

        return $clean;
    }
}
