## Câu hỏi nghiên cứu

Với snapshot báo giá, lịch sử mua được phép trước cutoff và thuộc tính sản phẩm, một ranker nhỏ được huấn luyện có xếp được các sản phẩm đủ điều kiện có khả năng được thêm/chấp nhận sau khi gợi ý hiển thị không, kể cả cold-start và no-match?

## Đơn vị mẫu, target và cutoff

- Một context là một lần yêu cầu gợi ý gắn với quote version/session. Sửa quote tạo context/version mới.
- Cutoff là lúc server chốt snapshot khi người bán yêu cầu gợi ý. Input chỉ gồm dữ liệu có tại hoặc trước cutoff.
- Positive: sản phẩm được thêm/chấp nhận sau khi đề nghị đã hiển thị trong vòng đời quote đó; cửa sổ kết thúc khi quote accepted, rejected hoặc expired.
- Negative: sản phẩm đủ điều kiện đã được hiển thị và đủ thời gian quan sát nhưng không được thêm. Không click, không hiển thị, không đủ điều kiện hoặc chưa kết thúc cửa sổ quan sát là unknown.
- Chỉ train khi nguồn nối được impression, quote version, candidate và outcome. Nếu historical data không có các event đó, chưa có target độc lập; proxy label cần quyết định riêng và không được dùng làm test nghiệm thu nếu chưa có phê duyệt.

## Dữ liệu và chia tập

- Mức sàn: 500 contexts, 2.000 candidate objects, 5.000 cặp có nhãn, ít nhất 100 contexts test, tối thiểu 30% hard negatives.
- Bắt buộc có cold-start/no-match và slice cho discontinued, combo không tương thích, sản phẩm đã có trong quote, khách chưa có lịch sử.
- Manifest ghi nguồn/owner/quyền, khoảng thời gian, schema/version/checksum, label guide, thống kê và bản ghi bị loại. Không đưa PII lên Git.
- Split chronological 70/10/20 theo thời gian; giữ quote/session/context và version cùng nguồn trong một tập; giữ thứ tự lịch sử customer/session để không leak tương lai. Tách trước augmentation/sampling/fit normalizer; fit các bước học thống kê trên train.
- Khóa candidate pool/hash; báo cáo full-catalog và sampled-candidate riêng; giữ test cuối cho tới khi cấu hình khóa. Nếu chia 20% không tạo đủ 100 context test, phải tăng dữ liệu.

## Model, baseline và ablation

- Model: ranker nhỏ chạy CPU; biểu diễn quote/context bằng embedding sản phẩm và feature/catalog metadata, candidate được chấm điểm bằng ranker gọn. Nhánh content hỗ trợ item mới/ít lịch sử. Dùng BPR pairwise ranking loss với hard-negative sampling.
- Baseline 1: popularity chỉ tính từ train trước cutoff.
- Baseline 2: item-item co-occurrence statistical ranker, cosine similarity với smoothing cố định. Không cần triển khai association-rule system phức tạp.
- Ablation 1: bỏ hard-negative sampling. Ablation 2: tắt nhánh content/cold-start.
- Model và baseline dùng chung split, cutoff-visible features, candidate pool và ngân sách tuning.

## Metric và tiêu chí

- Chính: NDCG@5 ≥ 0,65.
- Phụ: Recall@5 ≥ 0,80, MRR và no-match precision/recall.
- Yêu cầu cải thiện metric chính ít nhất 5 điểm phần trăm so baseline mạnh nhất đã khóa; báo cáo CI 95% của chênh lệch, bootstrap theo context/session độc lập.
- Báo cáo slice cold-start, no-match, khách không history, item đã có trong quote, discontinued và combo không tương thích. Dùng ba seed nếu có ngẫu nhiên.
- Chốt calibration/ngưỡng abstain trên validation; không tune trên test cuối. Đây là ngưỡng đề bài, chưa phải kết quả đo.

## Hạn chế vận hành và compute

- Giá/availability lấy từ Sales/catalog lúc hiển thị; ACL, eligibility, discontinued và compatibility được service nghiệp vụ xác minh. Không kiểm chứng được thì loại/abstain.
- Người bán quyết định nhận/từ chối; Sales kiểm tra ACL/version/validator, tự tính giá và chiết khấu.
- Train/inference nội bộ, CPU-only, không API bên thứ ba. Job có idempotency, timeout/retry/failed state và model version/checksum; source/ACL/version đổi thì output expired.
- Trước train phải ghi cấu hình CPU/RAM thực tế, thời gian train và p50/p95 inference trên candidate pool đã khóa. Feasibility, quyền dữ liệu và phê duyệt chính thức hiện vẫn pending.
