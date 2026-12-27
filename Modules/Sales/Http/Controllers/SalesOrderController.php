<?php

namespace Modules\Sales\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Sales\Http\Controllers\Concerns\HandlesSales;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Services\OrderRules;

/** Danh sách và chi tiết đơn bán. */
class SalesOrderController
{
    use HandlesSales;

    public function index(Request $request)
    {
        $query = SalesOrder::query()->orderBy('code');
        if (! $request->user()->can('approve sales changes')) $query->where('salesperson_id', $request->user()->id);

        return view('sales::index', ['orders' => $query->paginate(20)]);
    }

    public function show(Request $request, int $order, OrderRules $rules)
    {
        $order = $this->visible($request, $order)->load('lines', 'invoiceRequests.lines', 'changeRequests.lines');

        return view('sales::show', [
            'order' => $order, 'rules' => $rules,
            'isOwner' => $order->salesperson_id === $request->user()->id,
            'isManager' => $request->user()->can('approve sales changes'),
            'local' => app()->environment('local', 'testing'),
            'audits' => DB::table('sales_audits')->where('order_id', $order->id)->orderByDesc('id')->limit(30)->get(),
            'key' => fn () => (string) Str::uuid(),
        ]);
    }
}
