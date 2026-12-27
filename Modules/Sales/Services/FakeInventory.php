<?php

namespace Modules\Sales\Services;

use Modules\Sales\Models\ChangeRequest;

/** GIẢ LẬP Inventory cho máy test. */
class FakeInventory implements InventoryGateway
{
    public bool $fail = false;

    public function release(ChangeRequest $change): bool { return ! $this->fail; }
}
