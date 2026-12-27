# Sales: những gì đã làm cho SAL-MF-04 và SAL-MF-05

Người phụ trách: Hoài Bin

## Đã hoàn thành trong code
| Yêu cầu | Đã làm | File chính |
|---|---|---|
| MF-04 bước 1, 2 | Chọn đơn, số lượng; đối chiếu phần đã lập | `Services/OrderRules.php` |
| MF-04 bước 3, 4 | Gửi Invoicing (giả lập), nhận số hóa đơn, ghi nhận thu tiền | `Services/InvoiceService.php` |
| MF-04 bước 5 | Chỉ đóng đơn khi hết nghĩa vụ | `Services/OrderRules.php` |
| MF-04 ngoại lệ | Hóa đơn lỗi hiện lý do, thử lại cùng tham chiếu | `Services/InvoiceService.php` |
| MF-05 bước 1 đến 3 | Chọn dòng, lý do; kiểm tra phần đã giao/lập hóa đơn; hiện giá trị hủy và công nợ | `Services/OrderChangeService.php` |
| MF-05 bước 4, 5 | Quản lý duyệt, lưu bản đơn cũ, nhả giữ hàng (giả lập) | `Services/OrderChangeService.php` |
| MF-05 ngoại lệ | Nhả hàng lỗi thì "cần đối soát" và chạy lại được | `Services/OrderChangeService.php` |

Trên máy của tôi:
- [ ] Đã chạy được bằng Docker
- [ ] Đã thử các bước demo bên dưới

## Phần GIẢ LẬP (phải nói rõ khi báo cáo)
- MF-01..03: `SalesDemoSeeder` tạo sẵn đơn đã xác nhận và số đã giao.
- Invoicing, Inventory: `FakeInvoicing`, `FakeInventory` (chỉ local/testing). Môi trường khác để "đang chờ" / "cần đối soát".
- Thu tiền: nút "Giả lập đã thu tiền".

## Chưa làm
- Tăng số lượng, đổi giá, trả hàng, chứng từ điều chỉnh (credit note).
- Thuế; số lượng lẻ (đang dùng số nguyên, giá VND).
- Queue (đang gọi gateway trực tiếp; tích hợp thật nên chuyển sang job).
- Chặn truy cập theo đơn vị/phòng ban (mới chặn theo người phụ trách).

## Chính sách CẦN CHỐT (mình đang tạm giả định)
1. Lập hóa đơn theo số **đã giao** (`Config/options.php`, đổi thành `ordered` nếu lập theo số đặt).
2. Người có quyền `approve sales changes` xem mọi đơn và được duyệt.
3. Mọi yêu cầu hủy đều phải duyệt, không có hạn mức.

## Cách chạy (Docker, APP_ENV=local)
```bash
docker compose --profile mysql up -d
docker compose --profile mysql exec app php artisan optimize:clear
docker compose --profile mysql exec app php artisan migrate
docker compose --profile mysql exec app php artisan db:seed --class='Modules\Sales\Database\Seeders\SalesDemoSeeder'
docker compose --profile mysql exec app php Modules/Sales/Tests/verify.php
```
Seeder in ra mật khẩu của `sales.nv@erp.test` và `sales.ql@erp.test` (chỉ một lần).
Đăng nhập tại `/login`, rồi mở `http://localhost:8080/modules/sales/orders`.

## Cách hoạt động
```
Route -> Request (kiểm tra input) -> Controller -> Service (luật nghiệp vụ, transaction) -> Model/DB
                                                     └-> Gateway (Invoicing / Inventory)
```
**Lập hóa đơn:** khóa đơn -> kiểm tra version và số được lập -> lưu `pending` -> gửi Invoicing -> `issued` hoặc `failed`.

**Hủy đơn:** `pending_approval` -> quản lý duyệt -> lưu bản chụp, cộng `cancelled_qty` -> `releasing` -> `applied` hoặc `needs_reconciliation`.

**Công thức mỗi dòng** (`Services/OrderRules.php`):
- Được lập = phần đủ điều kiện − đã yêu cầu/đã lập (yêu cầu lỗi vẫn giữ chỗ đến khi bấm "Bỏ").
- Được hủy = đặt − đã hủy − max(đã giao, đã yêu cầu/đã lập hóa đơn).

## Thử nhanh khi demo (đơn SO-DEMO-01)
1. Nhân viên: nhập 5 ghế để lập hóa đơn, bị chặn vì mới giao 4.
2. Tích "Giả lập lỗi", gửi 4 ghế, rồi bấm "Thử lại".
3. Yêu cầu hủy 6 ghế.
4. Quản lý: duyệt, có thể tích "Giả lập lỗi kho" rồi bấm "Nhả giữ hàng lại".
5. Nhân viên: lập hóa đơn 5 bàn, bấm thu tiền cả hai hóa đơn, đơn chuyển "Hoàn tất".

## Bản đồ file
| File | Việc |
|---|---|
| `Services/OrderRules.php` | công thức, điều kiện đóng đơn |
| `Services/InvoiceService.php` | MF-04 |
| `Services/OrderChangeService.php` | MF-05 |
| `Services/*Gateway.php, Fake*, Pending*` | nối (giả) với module khác |
| `Http/Controllers/`, `Http/Requests/` | nhận và kiểm tra request |
| `Jobs/` | gửi lại hóa đơn, nhả hàng lại (chạy ngay, chưa dùng hàng đợi) |
| `Database/Migrations` | các bảng |
| `Tests/verify.php` | kiểm thử tự động |
