<?php

namespace Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Sales\Models\SalesDelivery;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Models\SalesQuote;
use Modules\Sales\Services\SalesDeliveryService;
use Modules\Sales\Services\SalesOrderService;

class SalesFulfillmentController extends Controller
{
    public function __construct(
        private readonly SalesOrderService $orders,
        private readonly SalesDeliveryService $deliveries,
    ) {}

    public function index()
    {
        $quotes = SalesQuote::query()->with('lines')->where('status', 'accepted')->latest()->paginate(15);
        $orders = SalesOrder::query()->with('lines')->latest()->limit(10)->get();
        return view('sales::index', compact('quotes', 'orders'));
    }

    public function convert(Request $request, int $quote)
    {
        $data = $request->validate([
            'quote_version' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:100'],
        ]);
        $order = $this->orders->convertAcceptedQuote($quote, (int) $data['quote_version'], $data['idempotency_key'], $request->user()?->id);
        return redirect()->route('modules.sales.fulfillment.orders.show', $order)->with('status', 'Đã xử lý yêu cầu chuyển báo giá. Trạng thái kho: '.$order->status);
    }

    public function retryReservation(Request $request, SalesOrder $order)
    {
        $order = $this->orders->retryReservation($order->id, $request->user()?->id);
        return redirect()->route('modules.sales.fulfillment.orders.show', $order)->with('status', 'Đã gửi lại yêu cầu đặt giữ kho. Trạng thái hiện tại: '.$order->status);
    }

    public function showOrder(SalesOrder $order)
    {
        $order->load(['quote', 'lines', 'deliveries.lines']);
        return view('sales::order', ['order' => $order, 'idempotencyKey' => (string) Str::uuid()]);
    }

    public function createDelivery(Request $request, SalesOrder $order)
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:16', 'max:100'],
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);
        $delivery = $this->deliveries->createAndDispatch($order->id, $data['quantities'], $data['idempotency_key'], $request->user()?->id);
        return redirect()->route('modules.sales.fulfillment.orders.show', $order)->with('status', 'Đã xử lý đợt giao '.$delivery->delivery_number.' — '.$delivery->status);
    }

    public function retryDelivery(Request $request, SalesOrder $order, SalesDelivery $delivery)
    {
        $delivery = $this->deliveries->retryDispatch($order->id, $delivery->id, $request->user()?->id);
        return redirect()->route('modules.sales.fulfillment.orders.show', $order)->with('status', 'Đã gửi lại yêu cầu xuất kho cho đợt '.$delivery->delivery_number.' — '.$delivery->status);
    }
}
