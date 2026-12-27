<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Sales\Http\Controllers\Concerns\HandlesSales;
use Modules\Sales\Http\Requests\StoreChangeRequest;
use Modules\Sales\Jobs\ReleaseReservationJob;
use Modules\Sales\Models\ChangeRequest;
use Modules\Sales\Services\OrderChangeService;

/** SAL-MF-05 */
class ChangeRequestController
{
    use HandlesSales;

    public function index(Request $request)
    {
        return view('sales::change-requests', ['items' => $this->scoped($request, ChangeRequest::query())]);
    }

    public function store(StoreChangeRequest $request, OrderChangeService $service)
    {
        $data = $request->validated();
        $order = $this->visible($request, $data['order_id']);

        return $this->run(fn () => $service->request($request->user(), $order, $data['version'], $data['qty'], $data['reason'], $data['request_key']), 'Đã gửi yêu cầu, chờ quản lý duyệt.');
    }

    public function action(Request $request, int $change, string $action, OrderChangeService $service)
    {
        $change = ChangeRequest::findOrFail($change);
        $this->visible($request, $change->order_id);
        $note = (string) ($request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? '');
        $this->simulate($request);

        return $this->run(fn () => match ($action) {
            'approve' => $service->decide($request->user(), $change, true, $note),
            'reject' => $service->decide($request->user(), $change, false, $note),
            'release' => ReleaseReservationJob::dispatchSync($request->user(), $change),
        }, 'Đã xử lý yêu cầu đổi/hủy.');
    }
}
