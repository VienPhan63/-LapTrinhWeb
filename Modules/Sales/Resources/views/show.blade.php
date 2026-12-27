@extends('layout')
@section('content')
@php
    $labels = ['confirmed' => 'Đang thực hiện', 'completed' => 'Hoàn tất', 'cancelled' => 'Đã hủy',
        'pending' => 'Đang chờ Invoicing', 'issued' => 'Đã lập', 'failed' => 'Lỗi', 'voided' => 'Đã bỏ',
        'unpaid' => 'Chưa thu', 'paid' => 'Đã thu', 'pending_approval' => 'Chờ duyệt', 'rejected' => 'Từ chối',
        'releasing' => 'Đang nhả giữ hàng', 'applied' => 'Đã áp dụng', 'needs_reconciliation' => 'Cần đối soát'];
    $names = $order->lines->pluck('product_name', 'id');
    $btn = 'rounded bg-indigo-600 px-3 py-1 text-white';
    $box = 'mb-6 overflow-x-auto rounded border bg-white p-4';
@endphp
@include('sales::nav')
<h1 class="text-2xl font-bold">{{ $order->code }}: {{ $order->customer_name }}</h1>
<p class="mb-4">{{ $labels[$order->status] }}</p>
@if(session('status'))<p class="mb-4 rounded bg-green-100 p-3">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="mb-4 rounded bg-red-100 p-3">{{ $error }}</p>@endforeach

<div class="{{ $box }}">
<table class="w-full text-left text-sm">
    <tr><th>Sản phẩm</th><th>Đơn giá</th><th>Đặt</th><th>Giao</th><th>Hủy</th><th>Hóa đơn (kể cả đang chờ)</th><th>Được lập thêm</th><th>Được hủy</th></tr>
    @foreach($order->lines as $line)
    <tr class="border-t"><td>{{ $line->product_name }}</td><td>{{ number_format($line->unit_price) }}</td>
        <td>{{ $line->ordered_qty }}</td><td>{{ $line->delivered_qty }}</td><td>{{ $line->cancelled_qty }}</td>
        <td>{{ $rules->billed($line) }}</td><td>{{ $rules->invoiceable($line) }}</td><td>{{ $rules->cancellable($line) }}</td></tr>
    @endforeach
</table>
</div>

@if($isOwner && $order->status === 'confirmed')
<form class="{{ $box }}" method="post" action="{{ route('sales.invoice-requests.store') }}">
    @csrf <input type="hidden" name="order_id" value="{{ $order->id }}"><input type="hidden" name="version" value="{{ $order->version }}"><input type="hidden" name="request_key" value="{{ $key() }}">
    <h2 class="font-bold">Yêu cầu lập hóa đơn</h2>
    @foreach($order->lines as $line)
        <label class="my-2 block">{{ $line->product_name }}
            <input class="w-24 rounded border p-1" type="number" name="qty[{{ $line->id }}]" min="0" max="{{ $rules->invoiceable($line) }}" value="0"></label>
    @endforeach
    @if($local)<label class="mr-3"><input type="checkbox" name="fail" value="1"> Giả lập lỗi</label>@endif
    <button class="{{ $btn }}">Gửi sang Invoicing</button>
</form>
@endif

<div class="{{ $box }}">
<h2 class="font-bold">Hóa đơn</h2>
@forelse($order->invoiceRequests as $inv)
    <div class="border-t py-2">
        #{{ $inv->id }} {{ $inv->invoice_number }}: {{ $labels[$inv->status] }}, {{ $labels[$inv->payment_status] }}.
        {{ $inv->lines->map(fn ($l) => $names[$l->order_line_id].' x '.$l->qty)->implode(', ') }}
        <span class="text-red-600">{{ $inv->error }}</span>
        @if($isOwner)
            @foreach(array_filter(['retry' => in_array($inv->status, ['pending', 'failed']) ? 'Thử lại' : null,
                'void' => $inv->status === 'failed' ? 'Bỏ yêu cầu lỗi' : null,
                'paid' => $local && $inv->status === 'issued' && $inv->payment_status === 'unpaid' ? 'Giả lập đã thu tiền' : null]) as $action => $text)
                <form class="inline" method="post" action="{{ route('sales.invoice-requests.action', [$inv->id, $action]) }}">@csrf<button class="{{ $btn }}">{{ $text }}</button></form>
            @endforeach
        @endif
    </div>
@empty<p>Chưa có yêu cầu nào.</p>@endforelse
</div>

@if($isOwner && $order->status === 'confirmed')
<form class="{{ $box }}" method="post" action="{{ route('sales.change-requests.store') }}">
    @csrf <input type="hidden" name="order_id" value="{{ $order->id }}"><input type="hidden" name="version" value="{{ $order->version }}"><input type="hidden" name="request_key" value="{{ $key() }}">
    <h2 class="font-bold">Yêu cầu hủy / giảm số lượng</h2>
    @foreach($order->lines as $line)
        <label class="my-2 block">{{ $line->product_name }}: hủy
            <input class="w-24 rounded border p-1" type="number" name="qty[{{ $line->id }}]" min="0" max="{{ $rules->cancellable($line) }}" value="0"></label>
    @endforeach
    <input class="w-full rounded border p-2" name="reason" placeholder="Lý do / căn cứ yêu cầu của khách" required maxlength="500">
    <button class="{{ $btn }} mt-2">Gửi quản lý duyệt</button>
</form>
@endif

<div class="{{ $box }}">
<h2 class="font-bold">Đổi / hủy đơn</h2>
@forelse($order->changeRequests as $change)
    @php
        // MF-05 bước 3: ảnh hưởng đến giao hàng và công nợ
        $lost = $change->lines->sum(fn ($l) => $l->cancel_qty * $order->lines->find($l->order_line_id)->unit_price);
        $debt = $order->invoiceRequests->where('status', 'issued')->where('payment_status', 'unpaid')
            ->sum(fn ($i) => $i->lines->sum(fn ($l) => $l->qty * $order->lines->find($l->order_line_id)->unit_price));
    @endphp
    <div class="border-t py-2">
        #{{ $change->id }}: {{ $labels[$change->status] }}. Lý do: {{ $change->reason }}.
        Hủy {{ $change->lines->map(fn ($l) => $names[$l->order_line_id].' x '.$l->cancel_qty)->implode(', ') }}.
        Giá trị hủy {{ number_format($lost) }} đ; công nợ hóa đơn hiện chưa thu {{ number_format($debt) }} đ.
        {{ $change->decision_note }}
        @if($isManager && $change->status === 'pending_approval')
            @foreach(['approve' => 'Duyệt', 'reject' => 'Từ chối'] as $action => $text)
            <form class="mt-1" method="post" action="{{ route('sales.change-requests.action', [$change->id, $action]) }}">@csrf
                <input class="rounded border p-1" name="note" placeholder="Ghi chú" @required($action === 'reject')>
                @if($local && $action === 'approve')<label><input type="checkbox" name="fail" value="1"> Giả lập lỗi kho</label>@endif
                <button class="{{ $btn }}">{{ $text }}</button></form>
            @endforeach
        @endif
        @if($isManager && in_array($change->status, ['releasing', 'needs_reconciliation']))
            <form class="inline" method="post" action="{{ route('sales.change-requests.action', [$change->id, 'release']) }}">@csrf<button class="{{ $btn }}">Nhả giữ hàng lại</button></form>
        @endif
    </div>
@empty<p>Chưa có yêu cầu nào.</p>@endforelse
</div>

<div class="{{ $box }} text-sm">
<h2 class="font-bold">Lịch sử thao tác</h2>
@foreach($audits as $audit)<p>{{ $audit->created_at }}: {{ $audit->action }} (người dùng {{ $audit->user_id }})</p>@endforeach
</div>
@endsection
