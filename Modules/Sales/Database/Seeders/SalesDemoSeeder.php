<?php

namespace Modules\Sales\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Sales\Models\SalesOrder;
use Spatie\Permission\Models\Permission;


class SalesDemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403, 'Seeder demo chỉ chạy ở local/testing.');
        Permission::findOrCreate('access Sales', 'web');
        Permission::findOrCreate('approve sales changes', 'web');

        $staff = $this->user('sales.nv@erp.test', 'Nhân viên demo', ['access Sales']);
        $this->user('sales.ql@erp.test', 'Quản lý demo', ['access Sales', 'approve sales changes']);

        // [mã, khách, [sản phẩm, đặt, đã giao, giá]]
        foreach ([
            ['SO-DEMO-01', 'Công ty An Phát', [['Ghế văn phòng', 10, 4, 1200000], ['Bàn làm việc', 5, 5, 2500000]]],
            ['SO-DEMO-02', 'Cửa hàng Minh Long', [['Máy in', 3, 0, 4000000]]],
        ] as [$code, $customer, $lines]) {
            $order = SalesOrder::firstOrCreate(['code' => $code], ['customer_name' => $customer, 'salesperson_id' => $staff->id]);
            if (! $order->wasRecentlyCreated) continue;
            foreach ($lines as [$name, $ordered, $delivered, $price]) {
                $order->lines()->create(['product_name' => $name, 'ordered_qty' => $ordered,
                    'delivered_qty' => $delivered, 'unit_price' => $price]);
            }
        }
    }

    private function user(string $email, string $name, array $permissions): User
    {
        $user = User::where('email', $email)->first();
        if (! $user) {
            $password = Str::password(14, symbols: false);
            $user = User::create(['email' => $email, 'name' => $name, 'password' => $password]);
            $this->command?->info("Tài khoản demo: {$email}  mật khẩu: {$password}  (chỉ hiện một lần)");
        }
        $user->givePermissionTo($permissions);

        return $user;
    }
}
