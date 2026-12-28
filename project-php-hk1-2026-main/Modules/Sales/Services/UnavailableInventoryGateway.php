<?php

namespace Modules\Sales\Services;

use Modules\Sales\Contracts\InventoryGateway;

/** Fails closed until the Inventory team supplies a real adapter. Never fabricates stock success. */
final class UnavailableInventoryGateway implements InventoryGateway
{
    public function reserve(string $reference, array $lines): array
    {
        return ['accepted' => false, 'available' => false, 'message' => 'Inventory chưa cung cấp dịch vụ đặt giữ hàng.'];
    }

    public function dispatch(string $reference, array $lines): array
    {
        return ['accepted' => false, 'available' => false, 'message' => 'Inventory chưa cung cấp dịch vụ xuất/giao hàng.'];
    }
}
