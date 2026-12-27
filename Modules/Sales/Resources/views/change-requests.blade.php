@extends('layout')
@section('content')
@include('sales::nav')
<h1 class="mb-4 text-2xl font-bold">Yêu cầu đổi/hủy đơn</h1>
@php $labels = ['pending_approval' => 'Chờ duyệt', 'rejected' => 'Từ chối', 'releasing' => 'Đang nhả giữ hàng', 'applied' => 'Đã áp dụng', 'needs_reconciliation' => 'Cần đối soát']; @endphp
<div class="rounded border bg-white p-4">
@forelse($items as $item)
    <p class="border-b py-2"><a class="text-indigo-600 underline" href="{{ route('sales.orders.show', $item->order_id) }}">{{ $item->order->code }}</a>
        #{{ $item->id }}: {{ $labels[$item->status] }} ({{ $item->reason }})</p>
@empty
    <p>Chưa có yêu cầu nào.</p>
@endforelse
</div>
{{ $items->links() }}
@endsection
