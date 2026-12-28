# Sales customization — SAL-MF-02 / SAL-MF-03

- Mã thay đổi: SAL-FR-02 / SAL-MF-02 / SAL-AC-02 và SAL-FR-03 / SAL-MF-03 / SAL-AC-03.
- Phạm vi: chuyển quote đã accepted thành sales order; theo dõi reserved/shortage; tạo nhiều delivery batch; ghi nhận dispatched quantity theo từng đợt; audit trạng thái.
- Nguồn nghiệp vụ: `Modules/Sales/REQUIREMENTS.md`, mục 5–8. Inventory ownership theo `Modules/Inventory/REQUIREMENTS.md`; Sales không tự ghi tồn kho.
- Route: `GET /modules/sales/fulfillment`; `POST /modules/sales/fulfillment/quotes/{quote}/convert`; `GET /modules/sales/fulfillment/orders/{order}`; `POST /modules/sales/fulfillment/orders/{order}/deliveries`.
- Quyền: `auth` + `can:access Sales`; module scanner tiếp tục áp `module.active:Sales`.
- Dữ liệu: sales_quotes/lines là snapshot đầu vào quote; sales_orders/lines lưu snapshot giá, phiên bản, đặt giữ và thiếu; sales_deliveries/lines lưu từng đợt; sales_order_audits lưu chuyển trạng thái.
- Idempotency: unique key cho order request, quote/version; unique key cho delivery request; Inventory phải deduplicate theo order_number/delivery_number khi retry.
- Transaction: lock quote/order/order-lines; tạo chứng từ Sales trong transaction; gọi Inventory ngoài transaction; áp kết quả Inventory trong transaction mới. Không giữ transaction DB trong lúc gọi hệ thống khác.
- Inventory integration: `InventoryGateway` là contract. Mặc định `UnavailableInventoryGateway` fail-closed vì module Inventory trong source hiện chưa có stock ledger/reservation/dispatch service. Leader/nhóm Inventory phải thay adapter sau khi thống nhất contract trả `accepted`, `available`, `message`, `lines[{sku,reserved_quantity}]` cho reserve và `lines[{sku,dispatched_quantity}]` cho dispatch.
- Chưa triển khai: nguồn tạo/chấp nhận báo giá chính thức (SAL-MF-01 hiện là draft validator); đồng bộ CRM customer; hạn mức tín dụng thực tế; lịch giao/nhà vận chuyển; event/outbox bền vững cho distributed transaction; retry queue có giám sát; quyền theo nhân viên/đơn vị ngoài permission module.
- Migration: migration mới, không sửa migration cũ. Chạy trên DB dev riêng; chỉ Leader tích hợp repo gốc.
