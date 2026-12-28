<?php

namespace Modules\Sales\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Sales\Contracts\InventoryGateway;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Models\SalesQuote;

class SalesOrderService
{
    public function __construct(private readonly InventoryGateway $inventory) {}

    public function convertAcceptedQuote(int $quoteId, int $expectedVersion, string $idempotencyKey, ?int $actorId): SalesOrder
    {
        $order = DB::transaction(function () use ($quoteId, $expectedVersion, $idempotencyKey, $actorId) {
            $quote = SalesQuote::query()->with('lines')->lockForUpdate()->findOrFail($quoteId);

            $sameKey = SalesOrder::query()->with('lines')->where('idempotency_key', $idempotencyKey)->first();
            if ($sameKey) {
                if ((int) $sameKey->quote_id !== (int) $quote->id || (int) $sameKey->quote_version !== $expectedVersion) {
                    throw ValidationException::withMessages(['idempotency_key' => 'Mã yêu cầu này đã được dùng cho một báo giá khác.']);
                }
                return $sameKey;
            }
            $existing = SalesOrder::query()->with('lines')->where('quote_id', $quote->id)
                ->where('quote_version', $expectedVersion)->first();
            if ($existing) {
                return $existing;
            }

            if ($quote->version !== $expectedVersion) {
                throw ValidationException::withMessages(['quote' => 'Phiên bản báo giá đã thay đổi. Hãy tải lại báo giá mới nhất.']);
            }
            if ($quote->status !== 'accepted' || !$quote->accepted_at) {
                throw ValidationException::withMessages(['quote' => 'Chỉ báo giá đã được khách hàng chấp nhận mới chuyển thành đơn bán.']);
            }
            if (!$quote->valid_until || $quote->valid_until->lt(today())) {
                throw ValidationException::withMessages(['quote' => 'Báo giá đã hết hiệu lực.']);
            }
            if (blank($quote->delivery_terms) || blank($quote->payment_terms)) {
                throw ValidationException::withMessages(['quote' => 'Báo giá thiếu điều kiện giao nhận hoặc thanh toán.']);
            }
            if (!in_array($quote->credit_check_status, ['not_required', 'approved'], true)) {
                throw ValidationException::withMessages(['quote' => 'Kiểm tra hạn mức tín dụng chưa được chấp thuận.']);
            }
            if ($quote->lines->isEmpty()) {
                throw ValidationException::withMessages(['quote' => 'Báo giá chưa có dòng hàng.']);
            }
            if ($quote->lines->pluck('sku')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['quote' => 'Báo giá có SKU bị lặp; hãy gộp các dòng SKU trùng trước khi chuyển đơn.']);
            }

            $totalMinor = 0;
            foreach ($quote->lines as $line) {
                $grossMinor = (int) round(((float) $line->unit_price) * 100) * (int) $line->quantity;
                $discountMinor = (int) round($grossMinor * ((int) $line->discount_bps) / 10000);
                $totalMinor += $grossMinor - $discountMinor;
            }
            $order = SalesOrder::create([
                'order_number' => 'SO-'.now()->format('YmdHis').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
                'quote_id' => $quote->id, 'quote_version' => $quote->version,
                'idempotency_key' => $idempotencyKey, 'customer_ref' => $quote->customer_ref,
                'customer_name' => $quote->customer_name, 'status' => 'pending_inventory',
                'total_amount' => number_format($totalMinor / 100, 2, '.', ''),
            ]);
            foreach ($quote->lines as $line) {
                $order->lines()->create([
                    'quote_line_id' => $line->id, 'sku' => $line->sku, 'product_name' => $line->product_name,
                    'ordered_quantity' => $line->quantity, 'reserved_quantity' => 0,
                    'shortage_quantity' => $line->quantity, 'delivered_quantity' => 0,
                    'unit_price' => $line->unit_price, 'discount_bps' => $line->discount_bps,
                ]);
            }
            DB::table('sales_order_audits')->insert([
                'order_id' => $order->id, 'actor_id' => $actorId, 'action' => 'created_from_accepted_quote',
                'from_status' => null, 'to_status' => 'pending_inventory',
                'details' => json_encode(['quote_id' => $quote->id, 'quote_version' => $quote->version]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return $order->load('lines');
        }, 3);

        return $this->syncInventoryReservation($order, $actorId);
    }

    public function retryReservation(int $orderId, ?int $actorId): SalesOrder
    {
        $order = SalesOrder::query()->with('lines')->findOrFail($orderId);
        if (!in_array($order->status, ['pending_inventory', 'waiting_inventory'], true)) {
            throw ValidationException::withMessages(['order' => 'Chỉ có thể gửi lại yêu cầu đặt giữ cho đơn đang chờ xử lý kho.']);
        }

        return $this->syncInventoryReservation($order, $actorId);
    }

    private function syncInventoryReservation(SalesOrder $order, ?int $actorId): SalesOrder
    {
        // Inventory call is deliberately outside the Sales DB transaction. Its reference must be idempotent.
        if (in_array($order->status, ['pending_inventory', 'waiting_inventory'], true)) {
            $requestLines = $order->lines->map(fn ($line) => ['sku' => $line->sku, 'quantity' => $line->ordered_quantity])->all();
            $result = $this->inventory->reserve($order->order_number, $requestLines);
            $order = DB::transaction(function () use ($order, $result, $actorId) {
                $locked = SalesOrder::query()->with('lines')->lockForUpdate()->findOrFail($order->id);
                if (!in_array($locked->status, ['pending_inventory', 'waiting_inventory'], true)) {
                    return $locked;
                }
                $previousStatus = $locked->status;
                if (!($result['available'] ?? false)) {
                    $message = $result['message'] ?? 'Inventory chưa phản hồi.';
                    $locked->update(['inventory_message' => $message]);
                    DB::table('sales_order_audits')->insert([
                        'order_id' => $locked->id, 'actor_id' => $actorId, 'action' => 'inventory_reservation_pending',
                        'from_status' => $previousStatus, 'to_status' => $previousStatus,
                        'details' => json_encode(['message' => $message]), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    return $locked->load('lines');
                }
                if (!($result['accepted'] ?? false)) {
                    $message = $result['message'] ?? 'Kho chưa thể đặt giữ.';
                    $locked->update(['status' => 'waiting_inventory', 'inventory_message' => $message]);
                    DB::table('sales_order_audits')->insert([
                        'order_id' => $locked->id, 'actor_id' => $actorId, 'action' => 'inventory_reservation_rejected',
                        'from_status' => $previousStatus, 'to_status' => 'waiting_inventory',
                        'details' => json_encode(['message' => $message]), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    return $locked->load('lines');
                }
                $reservedMap = [];
                foreach (($result['lines'] ?? []) as $entry) {
                    $reservedMap[(string) ($entry['sku'] ?? '')] = max(0, (int) ($entry['reserved_quantity'] ?? 0));
                }
                $totalReserved = 0; $totalOrdered = 0;
                foreach ($locked->lines as $line) {
                    $reserved = min($line->ordered_quantity, $reservedMap[$line->sku] ?? 0);
                    $line->update(['reserved_quantity' => $reserved, 'shortage_quantity' => $line->ordered_quantity - $reserved]);
                    $totalReserved += $reserved; $totalOrdered += $line->ordered_quantity;
                }
                if ($totalReserved === 0) {
                    $status = 'waiting_inventory';
                } else {
                    $status = $totalReserved === $totalOrdered ? 'confirmed' : 'confirmed_partial';
                }
                $locked->update(['status' => $status, 'confirmed_at' => now(), 'inventory_message' => $result['message'] ?? null]);
                DB::table('sales_order_audits')->insert([
                    'order_id' => $locked->id, 'actor_id' => $actorId, 'action' => 'inventory_reservation_result',
                    'from_status' => $previousStatus, 'to_status' => $status,
                    'details' => json_encode(['reserved' => $totalReserved, 'ordered' => $totalOrdered]),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                return $locked->load('lines');
            }, 3);
        }

        return $order->fresh(['lines', 'deliveries.lines']);
    }
}
