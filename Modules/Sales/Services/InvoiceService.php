<?php

namespace Modules\Sales\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Sales\Models\{InvoiceRequest, SalesOrder};
use Throwable;

/**
 * SAL-MF-04. Trình tự: (1) transaction lưu yêu cầu 'pending' -> (2) gửi Invoicing NGOÀI transaction
 * -> (3) ghi kết quả. Nếu lỗi giữa chừng, yêu cầu vẫn còn và gửi lại được bằng cùng tham chiếu.
 */
class InvoiceService
{
    public function __construct(private OrderRules $rules, private InvoicingGateway $gateway) {}

    public function create(User $user, SalesOrder $order, int $version, array $qtyByLine, string $key): InvoiceRequest
    {
        abort_unless($order->salesperson_id === $user->id, 403, 'Chỉ người phụ trách đơn được lập yêu cầu.');
        $qtyByLine = $this->rules->normalize($qtyByLine);
        $hash = hash('sha256', json_encode($qtyByLine));

        $request = DB::transaction(function () use ($user, $order, $version, $qtyByLine, $key, $hash) {
            $order = $this->rules->lock($order->id);

            // Bấm gửi hai lần: cùng key + cùng nội dung thì trả yêu cầu cũ, không tạo thêm.
            if ($old = InvoiceRequest::where('request_key', $key)->first()) {
                abort_unless($old->order_id === $order->id && $old->payload_hash === $hash, 409, 'Mã yêu cầu đã dùng cho nội dung khác.');
                return $old;
            }
            abort_unless($order->version === $version, 409, 'Đơn đã thay đổi, hãy tải lại trang.');
            abort_unless($order->status === 'confirmed', 409, 'Đơn đã đóng hoặc đã hủy.');

            foreach ($qtyByLine as $lineId => $qty) {
                $line = $order->lines()->findOrFail($lineId); // dòng phải thuộc đúng đơn này
                abort_if($qty > $this->rules->invoiceable($line), 422, "{$line->product_name}: vượt phần đủ điều kiện lập hóa đơn.");
            }

            $request = $order->invoiceRequests()->create(['request_key' => $key, 'payload_hash' => $hash,
                'status' => 'pending', 'created_by' => $user->id]);
            foreach ($qtyByLine as $lineId => $qty) $request->lines()->create(['order_line_id' => $lineId, 'qty' => $qty]);
            $order->increment('version');
            $this->rules->audit($order, $user->id, 'invoice.requested', $qtyByLine);

            return $request;
        });

        return $this->send($user, $request);
    }

    /** Gửi lần đầu hoặc thử lại. Đã 'issued'/'voided' thì không gửi nữa. */
    public function send(User $user, InvoiceRequest $request): InvoiceRequest
    {
        abort_unless($request->order->salesperson_id === $user->id, 403);
        if (! in_array($request->refresh()->status, ['pending', 'failed'], true)) return $request;

        try {
            $result = $this->gateway->send($request);
        } catch (Throwable $e) {
            report($e); // không biết Invoicing đã nhận chưa: giữ 'pending', KHÔNG coi là thành công
            return $request;
        }

        return DB::transaction(function () use ($user, $request, $result) {
            $order = $this->rules->lock($request->order_id);
            $fresh = InvoiceRequest::findOrFail($request->id);
            if (! in_array($fresh->status, ['pending', 'failed'], true)) return $fresh; // phản hồi đến trễ

            $fresh->update(['status' => $result['status'], 'invoice_number' => $result['invoice_number'] ?? null,
                'error' => $result['error'] ?? null]);
            $order->increment('version');
            $this->rules->audit($order, $user->id, 'invoice.'.$result['status'], ['request' => $fresh->id]);
            $this->rules->refreshStatus($order);

            return $fresh;
        });
    }

    /** Bỏ hẳn một yêu cầu LỖI để trả lại số lượng (ví dụ trước khi hủy đơn). */
    public function void(User $user, InvoiceRequest $request): void
    {
        abort_unless($request->order->salesperson_id === $user->id, 403);
        DB::transaction(function () use ($user, $request) {
            $order = $this->rules->lock($request->order_id);
            $fresh = InvoiceRequest::findOrFail($request->id);
            abort_unless($fresh->status === 'failed', 409, 'Chỉ bỏ được yêu cầu đang lỗi.');
            $fresh->update(['status' => 'voided']);
            $order->increment('version');
            $this->rules->audit($order, $user->id, 'invoice.voided', ['request' => $fresh->id]);
            $this->rules->refreshStatus($order);
        });
    }

    /** Bước 4: trạng thái thanh toán do Invoicing báo về, Sales không tự suy ra từ việc đã giao. */
    public function markPaid(User $user, InvoiceRequest $request): void
    {
        abort_unless($request->order->salesperson_id === $user->id, 403);
        DB::transaction(function () use ($user, $request) {
            $order = $this->rules->lock($request->order_id);
            $fresh = InvoiceRequest::findOrFail($request->id);
            abort_unless($fresh->status === 'issued', 409, 'Chưa có hóa đơn để ghi nhận thanh toán.');
            if ($fresh->payment_status === 'paid') return;
            $fresh->update(['payment_status' => 'paid']);
            $order->increment('version');
            $this->rules->audit($order, $user->id, 'invoice.paid', ['request' => $fresh->id]);
            $this->rules->refreshStatus($order);
        });
    }
}
