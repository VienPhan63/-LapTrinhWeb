<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title', 'Sales Fulfillment')</title>
<style>
body{font-family:system-ui,Arial,sans-serif;background:#f5f7fb;color:#172033;margin:0}.wrap{max-width:1100px;margin:32px auto;padding:0 18px}.card{background:white;border:1px solid #e2e8f0;border-radius:12px;padding:18px;margin:14px 0}.row{display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}table{width:100%;border-collapse:collapse;margin-top:10px}th,td{text-align:left;padding:10px;border-bottom:1px solid #e5e7eb}input{padding:8px;border:1px solid #cbd5e1;border-radius:6px;max-width:150px}button,.btn{background:#2563eb;color:white;border:0;border-radius:7px;padding:9px 13px;text-decoration:none;cursor:pointer}.muted{color:#64748b}.success{background:#ecfdf5;padding:10px;border-radius:8px}.warning{background:#fffbeb;padding:10px;border-radius:8px}.error{color:#b91c1c}.pill{font-size:12px;padding:4px 8px;border-radius:20px;background:#e2e8f0}.actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
</style></head><body><main class="wrap"><div class="row"><h1>@yield('heading', 'Sales — Xử lý đơn bán')</h1><a href="{{ route('modules.sales.fulfillment.index') }}">Danh sách nghiệp vụ</a></div>
@if(session('status'))<div class="success">{{ session('status') }}</div>@endif
@if($errors->any())<div class="warning"><strong>Không thể thực hiện:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main></body></html>
