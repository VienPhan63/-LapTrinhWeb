<?php

namespace Modules\Sales\Services;

use Modules\Sales\Models\ChangeRequest;

/** Hợp đồng với Inventory. Sales KHÔNG tự sửa tồn kho. Inventory phải bỏ qua request_key đã xử lý. */
interface InventoryGateway
{
    public function release(ChangeRequest $change): bool;
}
