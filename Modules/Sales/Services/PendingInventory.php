<?php

namespace Modules\Sales\Services;

use Modules\Sales\Models\ChangeRequest;

class PendingInventory implements InventoryGateway
{
    public function release(ChangeRequest $change): bool { return false; } // chưa tích hợp => cần đối soát
}
