# SAL-AI-02 — Gợi ý bán kèm theo ngữ cảnh báo giá

Workspace độc lập để thiết kế, huấn luyện, đánh giá và chuẩn bị tích hợp SAL-AI-02.

## Cấu trúc

```text
SAL-AI-02/
├── configs/                  # Cấu hình train/evaluate/serve đã version hóa
├── data/
│   ├── raw/                  # Dữ liệu nguồn có quyền; không commit dữ liệu riêng
│   ├── interim/              # Dữ liệu trung gian đã làm sạch
│   ├── processed/            # Feature/label đã chuẩn hóa
│   └── splits/               # ID/hash split và leakage audit
├── artifacts/
│   ├── checkpoints/          # Checkpoint; lưu ngoài Git
│   ├── registry/             # Manifest/version/checksum model
│   └── reports/              # Metric, CI, slices, ablation, lỗi
├── integration/
│   ├── api-contract/         # Hợp đồng request/response và trạng thái
│   └── laravel/              # Tài liệu/adapter phía ERP khi được triển khai
├── src/
│   ├── data/                 # Nạp, validate, tạo nhãn và feature
│   ├── models/               # Encoder/ranker và cold-start content branch
│   ├── training/             # Train và baseline
│   ├── evaluation/           # Metric, slice, CI, ablation, error analysis
│   └── inference/            # Inference nội bộ và guardrails
```

## Hợp đồng chức năng cần giữ

- Input: dòng báo giá, lịch sử mua trước cutoff, thuộc tính sản phẩm; giá và khả dụng lấy từ dịch vụ Sales tại lúc hiển thị.
- Học: basket/context encoder và candidate ranker, negative sampling có hard negatives, nhánh cold-start dựa trên nội dung.
- Output: top-5, lý do, thời điểm kiểm tra khả dụng, confidence/uncertainty và truy vết snapshot/cutoff/model/source/schema; abstain nếu thiếu căn cứ.
- So sánh: Popularity và item-item co-occurrence/association rules; ít nhất hai ablation và metric ranking với CI/slices.
- Tích hợp: model chỉ đề xuất. Chỉ người bán có quyền mới chấp nhận; server kiểm tra version/nguồn lại, Sales tính giá/chiết khấu và chèn dòng.
- Vận hành: model nội bộ, không gọi API bên thứ ba; job có idempotency, timeout, retry và trạng thái failed/expired.

## Yêu cầu dữ liệu tối thiểu

Theo SAL-AI-02 và chuẩn AI chung: 500 context, 2.000 candidates, 5.000 cặp có nhãn, ít nhất 100 context test và ít nhất 30% hard negatives; có cold-start/no-match, candidate pool test thực tế và leakage audit.
