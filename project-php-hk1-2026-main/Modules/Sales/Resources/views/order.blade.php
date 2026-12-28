@extends('sales::layout')
@section('title', 'Đơn '.$order->order_number)
@section('heading', 'Đơn bán '.$order->order_number)
@section('content')
<div class="card"><div class="row"><div><strong>{{ $order->customer_name }}</strong><p class="muted">Báo giá {{ $order->quote?->quote_number }} — phiên bản {{ $order->quote_version }}</p></div>
<div class="actions"><span class="pill">{{ $order->status }}</span>
@if(in_array($order->status, ['pending_inventory', 'waiting_inventory'], true))
<form method="post" action="{{ route('modules.sales.fulfillment.orders.retry_reservation', $order) }}">@csrf<button type="submit">Gửi lại yêu cầu đặt giữ kho</button></form>
@endif
</div></div>
@if($order->inventory_message)<div class="warning">{{ $order->inventory_message }}</div>@endif
<table><thead><tr><th>SKU</th><th>Sản phẩm</th><th>Đặt</th><th>Đã giữ</th><th>Thiếu</th><th>Đã giao</th><th>Còn phải giao</th></tr></thead><tbody>
@foreach($order->lines as $line)<tr><td>{{ $line->sku }}</td><td>{{ $line->product_name }}</td><td>{{ $line->ordered_quantity }}</td><td>{{ $line->reserved_quantity }}</td><td>{{ $line->shortage_quantity }}</td><td>{{ $line->delivered_quantity }}</td><td>{{ max(0, $line->ordered_quantity - $line->delivered_quantity) }}</td></tr>@endforeach
</tbody></table><p><strong>Tổng tiền:</strong> {{ number_format((float)$order->total_amount, 2) }}</p></div>
<div class="card"><h2>Tạo đợt giao hàng (SAL-MF-03)</h2><p class="muted">Chỉ nhập số lượng trong phần đã được Inventory đặt giữ và chưa giao. Giao thiếu không tự hoàn tất đơn.</p>
<form method="post" action="{{ route('modules.sales.fulfillment.deliveries.store', $order) }}">@csrf<input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
<table><thead><tr><th>SKU</th><th>Sản phẩm</th><th>Đã giữ</th><th>Đã giao</th><th>Số lượng đợt này</th></tr></thead><tbody>
@foreach($order->lines as $line)<tr><td>{{ $line->sku }}</td><td>{{ $line->product_name }}</td><td>{{ $line->reserved_quantity }}</td><td>{{ $line->delivered_quantity }}</td><td><input type="number" min="0" max="{{ max(0, $line->reserved_quantity - $line->delivered_quantity) }}" name="quantities[{{ $line->id }}]" value="0"></td></tr>@endforeach
</tbody></table><p><button type="submit">Gửi yêu cầu xuất/giao kho</button></p></form></div>
<div class="card"><h2>Lịch sử các đợt giao</h2><table><thead><tr><th>Mã đợt</th><th>Trạng thái</th><th>Chi tiết số lượng</th><th>Thông báo kho</th><th></th></tr></thead><tbody>
@forelse($order->deliveries as $delivery)<tr><td>{{ $delivery->delivery_number }}</td><td><span class="pill">{{ $delivery->status }}</span></td><td>@foreach($delivery->lines as $line){{ $line->sku }}: {{ $line->dispatched_quantity }}/{{ $line->requested_quantity }}@if(!$loop->last), @endif @endforeach</td><td>{{ $delivery->inventory_message }}</td><td>
@if(in_array($delivery->status, ['pending_inventory', 'waiting_inventory'], true))
<form method="post" action="{{ route('modules.sales.fulfillment.deliveries.retry', [$order, $delivery]) }}">@csrf<button type="submit">Gửi lại kho</button></form>
@endif
</td></tr>@empty<tr><td colspan="5" class="muted">Chưa có đợt giao.</td></tr>@endforelse
</tbody></table></div>
@endsection
