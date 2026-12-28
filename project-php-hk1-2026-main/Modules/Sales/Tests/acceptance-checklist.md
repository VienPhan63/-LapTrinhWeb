# SAL-MF-02 / SAL-MF-03 acceptance checklist

## SAL-AC-02 — one accepted quote creates at most one order

- [ ] Quote status khác `accepted`: bị từ chối.
- [ ] Quote chưa có `accepted_at`: bị từ chối.
- [ ] Quote hết hạn: bị từ chối.
- [ ] Version request khác version quote: bị từ chối.
- [ ] Thiếu delivery/payment terms hoặc credit check chưa approved: bị từ chối.
- [ ] Gửi lại cùng idempotency key: trả lại cùng order.
- [ ] Gửi key khác nhưng cùng quote/version: trả lại cùng order do unique quote/version.
- [ ] Hai request đồng thời: row lock + unique quote/version không tạo hai order.
- [ ] Inventory không khả dụng: order giữ `pending_inventory`, không giả nhận giữ hàng.
- [ ] Inventory từ chối: order `waiting_inventory`.
- [ ] Inventory xác nhận một phần: line giữ reserved/shortage; order `confirmed_partial`.

## SAL-AC-03 — partial delivery preserves remainder

- [ ] Chỉ order `confirmed`, `confirmed_partial`, `in_progress` được tạo delivery.
- [ ] Tổng requested không vượt reserved - delivered - pending deliveries.
- [ ] Một delivery request có idempotency key duy nhất.
- [ ] Inventory không khả dụng/từ chối: batch vẫn chờ, không cộng delivered.
- [ ] Inventory trả dispatched quantity nhỏ hơn requested: chỉ cộng lượng thực tế.
- [ ] Retry cùng delivery number: Inventory adapter phải trả kết quả idempotent; Sales chỉ apply kết quả một lần.
- [ ] Một phần giao không đóng order; chỉ completed khi delivered đủ ordered quantity của mọi line.
- [ ] Audit ghi lại tác nhân, hành động và trạng thái trước/sau.

## Environment verification

1. `composer install`
2. Cấu hình `.env` và database dev.
3. `php artisan migrate`
4. Cấp permission `access Sales` qua seeder hiện có.
5. Thêm quote/quote lines có nguồn hợp lệ với status `accepted`, accepted_at, version, valid_until, delivery_terms, payment_terms và credit_check_status phù hợp.
6. Tích hợp adapter Inventory thật trước khi demo kết quả đặt giữ/xuất kho thành công.
7. `php artisan route:list --path=modules/sales/fulfillment`
8. `php artisan migrate:rollback --step=1` chỉ trong DB dev nếu cần kiểm tra rollback; lưu ý migration rollback theo thứ tự thực tế.

### Local demo data (development database only)

After migration, create one accepted quote for UI smoke testing:

`php artisan db:seed --class="Modules\\Sales\\Database\\Seeders\\SalesDemoSeeder"`

The demo quote is not production data and does not create stock. With the default unavailable adapter, conversion remains pending until the Inventory integration is supplied.

Run source-level checks:

`php Modules/Sales/Tests/verify.php`

These checks do not replace Laravel HTTP/database concurrency tests.
