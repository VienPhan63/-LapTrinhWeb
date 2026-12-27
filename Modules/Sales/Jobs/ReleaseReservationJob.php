<?php

namespace Modules\Sales\Jobs;

use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Modules\Sales\Models\ChangeRequest;
use Modules\Sales\Services\OrderChangeService;

/** SAL-MF-05: nhả giữ hàng lại. Hiện chạy ngay (dispatchSync); chưa đưa vào hàng đợi nền. */
class ReleaseReservationJob
{
    use Dispatchable;

    public function __construct(private User $user, private ChangeRequest $record) {}

    public function handle(OrderChangeService $service): void
    {
        $service->release($this->user, $this->record);
    }
}
