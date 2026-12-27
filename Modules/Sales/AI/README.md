# SAL-AI-01 - Dự báo doanh thu theo Pipeline và kỳ

## 1. Giới thiệu

SAL-AI-01 là nhiệm vụ xây dựng thành phần AI dự báo doanh thu thuộc phân hệ Sales của dự án ERP.Core.

Mục tiêu là phát triển mô hình Machine Learning để dự báo doanh thu trong tương lai dựa trên dữ liệu đơn hàng đã xác nhận, doanh thu lịch sử và dữ liệu Pipeline tại từng thời điểm.

Phần AI được phát triển độc lập trước khi tích hợp vào phân hệ Sales chính thức.

## 2. Mục tiêu

- Dự báo doanh thu trong 4, 8 và 12 tuần tiếp theo.
- Cung cấp khoảng dự báo (Prediction Intervals).
- Phân tích xu hướng và các yếu tố ảnh hưởng đến kết quả dự báo.
- Hỗ trợ dự báo theo Team và Product.
- Đảm bảo số liệu tổng hợp có thể đối soát với các cấp dữ liệu chi tiết.

## 3. Dữ liệu đầu vào

Mô hình sử dụng ba nhóm dữ liệu chính:

1. Confirmed Sales Orders: Đơn hàng đã được xác nhận.
2. Historical Revenue: Dữ liệu doanh thu lịch sử.
3. Pipeline Snapshot: Dữ liệu Pipeline được lưu tại một thời điểm cụ thể.

Lưu ý:
- Giá trị Quote không được mặc định xem là doanh thu đã ghi nhận.
- Cần phân biệt đơn hàng đã xác nhận với doanh thu thực tế được ghi nhận.

## 4. Phương pháp thực hiện

Quy trình phát triển dự kiến:

1. Thu thập và kiểm tra dữ liệu.
2. Tiền xử lý dữ liệu (Data Preprocessing).
3. Xây dựng đặc trưng đầu vào (Feature Engineering).
4. Xây dựng mô hình dự báo (Model Training).
5. Xây dựng và so sánh các mô hình Baseline.
6. Đánh giá bằng Rolling Validation.
7. Phân tích sai số và thực hiện Ablation Study.

## 5. Yêu cầu đánh giá mô hình

- Có ít nhất 20 chuỗi dữ liệu với 104 điểm dữ liệu theo tuần hoặc tương đương.
- Sử dụng ít nhất 3 Rolling Folds.
- Tập Final Test có tối thiểu 12 điểm dữ liệu.
- Không sử dụng Random Split cho dữ liệu chuỗi thời gian.
- Không để xảy ra rò rỉ dữ liệu tương lai (Data Leakage).
- Chỉ thực hiện chuẩn hóa dựa trên tập Train.
- So sánh với Seasonal Naive và Weighted Pipeline Fixed Ratio.
- Thực hiện tối thiểu 2 Ablation Studies.

## 6. Nguyên tắc thực hiện

- Mô hình phải được tự xây dựng và huấn luyện.
- Lưu mã nguồn huấn luyện và checkpoint của mô hình.
- Có báo cáo đánh giá và phân tích sai số.
- Không sử dụng API AI bên thứ ba cho các công đoạn bị cấm trong yêu cầu dự án.
- Kết quả dự báo chỉ phục vụ mục đích tham khảo và báo cáo.
- Không tự động xác nhận đơn hàng hoặc ghi nhận doanh thu kế toán.

## 7. Cấu trúc thư mục

```text
SAL-AI-01/
|
|-- data/
|   |-- raw/
|   |-- processed/
|
|-- manifests/
|   |-- dataset_manifest.json
|
|-- src/
|   |-- preprocessing.py
|   |-- feature_engineering.py
|
|-- README.md
|-- requirements.txt
```

## 8. Trạng thái thực hiện

- [x] Tạo workspace độc lập.
- [ ] Hoàn thiện tài liệu README.
- [ ] Xây dựng Dataset Manifest.
- [ ] Xây dựng quy trình tiền xử lý dữ liệu.
- [ ] Xây dựng Feature Engineering.
- [ ] Xây dựng Baseline Models.
- [ ] Phát triển mô hình dự báo.
- [ ] Huấn luyện và đánh giá mô hình.
- [ ] Phân tích sai số và Ablation Study.
- [ ] Chuẩn bị tích hợp vào phân hệ Sales.

## 9. Công nghệ dự kiến

- Python: Ngôn ngữ lập trình chính.
- Pandas: Xử lý dữ liệu.
- NumPy: Tính toán số học.
- Scikit-learn: Tiền xử lý và các công cụ Machine Learning.
- PyTorch: Có thể sử dụng để xây dựng mô hình học sâu nếu phù hợp.

Danh sách thư viện chính thức sẽ được khai báo trong requirements.txt.

## 10. Phạm vi triển khai

Workspace này phục vụ riêng nhiệm vụ SAL-AI-01.

Việc tích hợp mã nguồn vào phân hệ Sales sẽ được thực hiện sau khi nhóm thống nhất cấu trúc thư mục, giao diện tích hợp và quy trình làm việc với nhóm trưởng.