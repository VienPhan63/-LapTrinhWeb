@extends('sales::layout')
@section('title', 'Sales — Báo giá và đơn bán')
@section('heading', 'SAL-MF-02 / SAL-MF-03 — Bán hàng')
@section('content')
<div class="card"><h2>1. Báo giá đã được chấp nhận</h2><p class="muted">Chỉ báo giá accepted, còn hiệu lực, đủ điều kiện giao nhận/thanh toán mới được chuyển thành đơn.</p>
<table><thead><tr><th>Báo giá</th><th>Khách hàng</th><th>Phiên bản</th><th>Hết hạn</th><th>Dòng hàng</th><th></th></tr></thead><tbody>
@forelse($quotes as $quote)<tr><td>{{ $quote->quote_number }}</td><td>{{ $quote->customer_name }}</td><td>v{{ $quote->version }}</td><td>{{ $quote->valid_until?->format('d/m/Y') }}</td><td>{{ $quote->lines->count() }}</td><td><form method="post" action="{{ route('modules.sales.fulfillment.quotes.convert', $quote) }}">@csrf<input type="hidden" name="quote_version" value="{{ $quote->version }}"><input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><button type="submit">Chuyển thành đơn</button></form></td></tr>
@empty<tr><td colspan="6" class="muted">Chưa có báo giá được chấp nhận. Báo giá phải được tạo từ luồng SAL-MF-01 hoặc đồng bộ từ nguồn hợp lệ.</td></tr>@endforelse
</tbody></table>{{ $quotes->links() }}</div>
<div class="card"><h2>2. Đơn bán gần đây</h2><table><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Trạng thái</th><th>Tổng tiền</th><th></th></tr></thead><tbody>
@forelse($orders as $order)<tr><td>{{ $order->order_number }}</td><td>{{ $order->customer_name }}</td><td><span class="pill">{{ $order->status }}</span></td><td>{{ number_format((float)$order->total_amount, 2) }}</td><td><a href="{{ route('modules.sales.fulfillment.orders.show', $order) }}">Chi tiết / giao hàng</a></td></tr>@empty<tr><td colspan="5" class="muted">Chưa có đơn bán.</td></tr>@endforelse
</tbody></table></div>
<div class="warning">Tích hợp kho hiện ở chế độ fail-closed: nếu Inventory chưa cung cấp adapter thật, đơn/đợt giao sẽ giữ trạng thái chờ và không tự ghi nhận đặt giữ hoặc xuất kho thành công.</div>
@endsection
