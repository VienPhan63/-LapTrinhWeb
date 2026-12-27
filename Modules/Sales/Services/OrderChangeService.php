<?php

namespace Modules\Sales\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Sales\Models\{ChangeRequest, SalesOrder};
use Throwable;

/**
 * SAL-MF-05. Đợt này hỗ trợ HỦY / GIẢM số lượng (chưa hỗ trợ tăng số lượng, đổi giá).
 * Trình tự: nhân viên gửi yêu cầu -> quản lý duyệt -> lưu bản cũ + cập nhật -> nhả giữ hàng.
 */
class OrderChangeService
{
    public function __construct(private OrderRules $rules, private InventoryGateway $inventory) {}

    public function request(User $user, SalesOrder $order, int $version, array $qtyByLine, string $reason, string $key): ChangeRequest
    {
        abort_unless($order->salesperson_id === $user->id, 403, 'Chỉ người phụ trách đơn được yêu cầu đổi/hủy.');
        abort_if(trim($reason) === '', 422, 'Phải ghi lý do.');
        $qtyByLine = $this->rules->normalize($qtyByLine);
        $hash = hash('sha256', json_encode([$qtyByLine, $reason]));

        return DB::transaction(function () use ($user, $order, $version, $qtyByLine, $reason, $key, $hash) {
            $order = $this->rules->lock($order->id);
            if ($old = ChangeRequest::where('request_key', $key)->first()) {
                abort_unless($old->order_id === $order->id && $old->payload_hash === $hash, 409, 'Mã yêu cầu đã dùng cho nội dung khác.');
                return $old;
            }
            abort_unless($order->version === $version, 409, 'Đơn đã thay đổi, hãy tải lại trang.');
            abort_unless($order->status === 'confirmed', 409, 'Đơn đã đóng hoặc đã hủy.');
            abort_if($order->changeRequests()->where('status', 'pending_approval')->exists(), 409, 'Đơn đang có yêu cầu chờ duyệt.');
            $this->check($order, $qtyByLine);

            $change = $order->changeRequests()->create(['request_key' => $key, 'payload_hash' => $hash,
                'reason' => $reason, 'status' => 'pending_approval', 'requested_by' => $user->id]);
            foreach ($qtyByLine as $lineId => $qty) $change->lines()->create(['order_line_id' => $lineId, 'cancel_qty' => $qty]);
            $order->increment('version');
            $this->rules->audit($order, $user->id, 'change.requested', $qtyByLine);

            return $change;
        });
    }

    public function decide(User $manager, ChangeRequest $change, bool $approve, string $note = ''): ChangeRequest
    {
        abort_unless($manager->can('approve sales changes'), 403, 'Bạn không có quyền duyệt.');
        abort_if(! $approve && trim($note) === '', 422, 'Từ chối phải ghi lý do.');

        DB::transaction(function () use ($manager, $change, $approve, $note) {
            $order = $this->rules->lock($change->order_id);
            $fresh = ChangeRequest::findOrFail($change->id);
            abort_unless($fresh->status === 'pending_approval', 409, 'Yêu cầu này đã được xử lý.');

            if ($approve) {
                $qtyByLine = $fresh->lines()->pluck('cancel_qty', 'order_line_id')->all();
                // Tính LẠI lúc duyệt: trong lúc chờ có thể đã giao thêm hoặc đã lập hóa đơn.
                $this->check($order, $qtyByLine);
                DB::table('sales_order_revisions')->insert(['order_id' => $order->id, 'change_request_id' => $fresh->id,
                    'version' => $order->version, 'created_at' => now(),
                    'snapshot' => json_encode($order->load('lines')->toArray())]);
                // Không xóa dòng, không sửa số đặt: chỉ cộng vào số đã hủy.
                foreach ($qtyByLine as $lineId => $qty) $order->lines()->findOrFail($lineId)->increment('cancelled_qty', $qty);
            }

            $fresh->update(['status' => $approve ? 'releasing' : 'rejected', 'decided_by' => $manager->id, 'decision_note' => $note]);
            $order->increment('version');
            $this->rules->audit($order, $manager->id, $approve ? 'change.approved' : 'change.rejected', ['change' => $fresh->id]);
            $this->rules->refreshStatus($order);
        });

        return $approve ? $this->release($manager, $change) : $change->refresh();
    }

    /** Nhả giữ hàng. Lỗi thì để 'needs_reconciliation' và cho chạy lại. */
    public function release(User $manager, ChangeRequest $change): ChangeRequest
    {
        abort_unless($manager->can('approve sales changes'), 403);
        if (! in_array($change->refresh()->status, ['releasing', 'needs_reconciliation'], true)) return $change;

        try {
            $ok = $this->inventory->release($change);
        } catch (Throwable $e) {
            report($e);
            $ok = false;
        }

        DB::transaction(function () use ($manager, $change, $ok) {
            $order = $this->rules->lock($change->order_id);
            $fresh = ChangeRequest::findOrFail($change->id);
            if ($fresh->status === 'applied') return;
            $fresh->update(['status' => $ok ? 'applied' : 'needs_reconciliation']);
            $order->increment('version');
            $this->rules->audit($order, $manager->id, $ok ? 'stock.released' : 'stock.release_failed', ['change' => $fresh->id]);
            $this->rules->refreshStatus($order);
        });

        return $change->refresh();
    }

    private function check(SalesOrder $order, array $qtyByLine): void
    {
        foreach ($qtyByLine as $lineId => $qty) {
            $line = $order->lines()->findOrFail($lineId);
            abort_if($qty > $this->rules->cancellable($line), 422,
                "{$line->product_name}: chỉ hủy được {$this->rules->cancellable($line)}. Phần đã giao/đã lập hóa đơn phải trả hàng hoặc điều chỉnh.");
        }
    }
}
