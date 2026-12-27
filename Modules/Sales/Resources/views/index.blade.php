@extends('layout')
@section('content')
@include('sales::nav')
<h1 class="mb-4 text-2xl font-bold">Đơn bán</h1>
<div class="overflow-x-auto rounded border bg-white">
<table class="w-full text-left text-sm">
    <tr class="border-b"><th class="p-3">Mã đơn</th><th class="p-3">Khách hàng</th><th class="p-3">Trạng thái</th></tr>
    @forelse($orders as $order)
        <tr class="border-b">
            <td class="p-3"><a class="text-indigo-600 underline" href="{{ route('sales.orders.show', $order->id) }}">{{ $order->code }}</a></td>
            <td class="p-3">{{ $order->customer_name }}</td>
            <td class="p-3">{{ ['confirmed' => 'Đang thực hiện', 'completed' => 'Hoàn tất', 'cancelled' => 'Đã hủy'][$order->status] }}</td>
        </tr>
    @empty
        <tr><td class="p-3" colspan="3">Chưa có đơn. Chạy SalesDemoSeeder để tạo đơn mẫu.</td></tr>
    @endforelse
</table>
</div>
{{ $orders->links() }}
@endsection
