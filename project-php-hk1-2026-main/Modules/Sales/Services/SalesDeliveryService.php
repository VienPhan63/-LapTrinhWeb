<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Sales\Contracts\InventoryGateway;
use Modules\Sales\Models\SalesDelivery;
use Modules\Sales\Models\SalesOrder;

class SalesDeliveryService
{
    public function __construct(private readonly InventoryGateway $inventory) {}

    public function createAndDispatch(int $orderId, array $quantities, string $idempotencyKey, ?int $actorId): SalesDelivery
    {
        $delivery = DB::transaction(function () use ($orderId, $quantities, $idempotencyKey, $actorId) {
            $order = SalesOrder::query()->with('lines')->lockForUpdate()->findOrFail($orderId);
            $existing = SalesDelivery::query()->with('lines')->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                if ((int) $existing->order_id !== (int) $order->id) {
                    throw ValidationException::withMessages(['idempotency_key' => 'Mã yêu cầu này đã được dùng cho một đơn bán khác.']);
                }
                return $existing;
            }
            if (!in_array($order->status, ['confirmed', 'confirmed_partial', 'in_progress'], true)) {
                throw ValidationException::withMessages(['order' => 'Đơn chưa được xác nhận hoặc không còn ở trạng thái có thể giao.']);
            }

            // Preload pending quantities once across all open batches to avoid N+1 queries per order line.
            $pendingByLine = DB::table('sales_delivery_lines as dl')
                ->join('sales_deliveries as d', 'd.id', '=', 'dl.delivery_id')
                ->where('d.order_id', $order->id)
                ->whereIn('d.status', ['pending_inventory', 'waiting_inventory'])
                ->groupBy('dl.order_line_id')
                ->selectRaw('dl.order_line_id, COALESCE(SUM(dl.requested_quantity), 0) as pending_qty')
                ->pluck('pending_qty', 'dl.order_line_id');

            $delivery = SalesDelivery::create([
                'delivery_number' => 'DN-'.now()->format('YmdHis').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
                'order_id' => $order->id, 'idempotency_key' => $idempotencyKey, 'status' => 'pending_inventory',
            ]);
            foreach ($order->lines as $line) {
                $qty = (int) ($quantities[$line->id] ?? 0);
                if ($qty < 0) {
                    throw ValidationException::withMessages(['quantities' => 'Số lượng giao không hợp lệ.']);
                }
                if ($qty === 0) {
                    continue;
                }
                $pending = (int) ($pendingByLine[$line->id] ?? 0);
                $remainingReserved = $line->reserved_quantity - $line->delivered_quantity - $pending;
                if ($qty > $remainingReserved) {
                    throw ValidationException::withMessages(['quantities' => "SKU {$line->sku}: số lượng vượt phần đã giữ còn có thể giao ({$remainingReserved})."]);
                }
                $delivery->lines()->create(['order_line_id' => $line->id, 'sku' => $line->sku, 'requested_quantity' => $qty, 'dispatched_quantity' => 0]);
            }
            if ($delivery->lines()->count() === 0) {
                throw ValidationException::withMessages(['quantities' => 'Chọn ít nhất một dòng có số lượng giao lớn hơn 0.']);
            }
            DB::table('sales_order_audits')->insert([
                'order_id' => $order->id, 'actor_id' => $actorId, 'action' => 'delivery_batch_created',
                'from_status' => $order->status, 'to_status' => $order->status,
                'details' => json_encode(['delivery_id' => $delivery->id, 'delivery_number' => $delivery->delivery_number]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $delivery->load('lines');
        }, 3);

        return $this->syncInventoryDispatch($delivery, $actorId);
    }

    public function retryDispatch(int $orderId, int $deliveryId, ?int $actorId): SalesDelivery
    {
        $delivery = SalesDelivery::query()->with('lines')
            ->where('order_id', $orderId)
            ->findOrFail($deliveryId);

        if (!in_array($delivery->status, ['pending_inventory', 'waiting_inventory'], true)) {
            throw ValidationException::withMessages(['delivery' => 'Đợt giao này đã được xử lý, không thể gửi lại yêu cầu xuất kho.']);
        }

        return $this->syncInventoryDispatch($delivery, $actorId);
    }

    private function syncInventoryDispatch(SalesDelivery $delivery, ?int $actorId): SalesDelivery
    {
        // Same delivery number is the Inventory idempotency reference. Inventory must deduplicate retries.
        if (in_array($delivery->status, ['pending_inventory', 'waiting_inventory'], true)) {
            $lines = $delivery->lines->map(fn ($line) => ['sku' => $line->sku, 'quantity' => $line->requested_quantity])->all();
            $result = $this->inventory->dispatch($delivery->delivery_number, $lines);
            $delivery = DB::transaction(function () use ($delivery, $result, $actorId) {
                $lockedDelivery = SalesDelivery::query()->with('lines')->lockForUpdate()->findOrFail($delivery->id);
                if (!in_array($lockedDelivery->status, ['pending_inventory', 'waiting_inventory'], true)) {
                    return $lockedDelivery;
                }
                $previousDeliveryStatus = $lockedDelivery->status;
                if (!($result['available'] ?? false)) {
                    $message = $result['message'] ?? 'Inventory chưa phản hồi.';
                    $lockedDelivery->update(['inventory_message' => $message]);
                    DB::table('sales_order_audits')->insert([
                        'order_id' => $lockedDelivery->order_id, 'actor_id' => $actorId, 'action' => 'delivery_inventory_pending',
                        'from_status' => $previousDeliveryStatus, 'to_status' => $previousDeliveryStatus,
                        'details' => json_encode(['delivery_id' => $lockedDelivery->id, 'message' => $message]),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    return $lockedDelivery->load('lines');
                }
                if (!($result['accepted'] ?? false)) {
                    $message = $result['message'] ?? 'Kho từ chối xuất hàng.';
                    $lockedDelivery->update(['status' => 'waiting_inventory', 'inventory_message' => $message]);
                    DB::table('sales_order_audits')->insert([
                        'order_id' => $lockedDelivery->order_id, 'actor_id' => $actorId, 'action' => 'delivery_inventory_rejected',
                        'from_status' => $previousDeliveryStatus, 'to_status' => 'waiting_inventory',
                        'details' => json_encode(['delivery_id' => $lockedDelivery->id, 'message' => $message]),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    return $lockedDelivery->load('lines');
                }
                $actualMap = [];
                foreach (($result['lines'] ?? []) as $entry) {
                    $actualMap[(string) ($entry['sku'] ?? '')] = max(0, (int) ($entry['dispatched_quantity'] ?? 0));
                }
                $order = SalesOrder::query()->with('lines')->lockForUpdate()->findOrFail($lockedDelivery->order_id);
                $totalActual = 0;
                foreach ($lockedDelivery->lines as $deliveryLine) {
                    $actual = min($deliveryLine->requested_quantity, $actualMap[$deliveryLine->sku] ?? 0);
                    $orderLine = $order->lines->firstWhere('id', $deliveryLine->order_line_id);
                    $actual = min($actual, max(0, $orderLine->reserved_quantity - $orderLine->delivered_quantity));
                    $deliveryLine->update(['dispatched_quantity' => $actual]);
                    $orderLine->increment('delivered_quantity', $actual);
                    $totalActual += $actual;
                }
                if ($totalActual === 0) {
                    $message = $result['message'] ?? 'Kho chưa xác nhận số lượng xuất thực tế.';
                    $lockedDelivery->update(['status' => 'waiting_inventory', 'inventory_message' => $message]);
                    DB::table('sales_order_audits')->insert([
                        'order_id' => $lockedDelivery->order_id, 'actor_id' => $actorId, 'action' => 'delivery_zero_quantity_confirmed',
                        'from_status' => $previousDeliveryStatus, 'to_status' => 'waiting_inventory',
                        'details' => json_encode(['delivery_id' => $lockedDelivery->id, 'message' => $message]),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    return $lockedDelivery->load('lines');
                }
                $lockedDelivery->update(['status' => 'dispatched', 'dispatched_at' => now(), 'inventory_message' => $result['message'] ?? null]);
                $allDelivered = $order->lines()->whereColumn('delivered_quantity', '<', 'ordered_quantity')->doesntExist();
                $anyDelivered = $order->lines()->where('delivered_quantity', '>', 0)->exists();
                $oldStatus = $order->status;
                $newStatus = $allDelivered ? 'completed' : ($anyDelivered ? 'in_progress' : $oldStatus);
                $order->update(['status' => $newStatus]);
                DB::table('sales_order_audits')->insert([
                    'order_id' => $order->id, 'actor_id' => $actorId, 'action' => 'delivery_dispatched',
                    'from_status' => $oldStatus, 'to_status' => $newStatus,
                    'details' => json_encode(['delivery_id' => $lockedDelivery->id]), 'created_at' => now(), 'updated_at' => now(),
                ]);
                return $lockedDelivery->load('lines');
            }, 3);
        }

        return $delivery->fresh('lines');
    }
}
