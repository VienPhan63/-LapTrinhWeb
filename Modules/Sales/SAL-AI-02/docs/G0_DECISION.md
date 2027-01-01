## 1. Bài toán đã chốt

Khi người bán yêu cầu gợi ý trên một phiên bản báo giá, xếp hạng tối đa 5 sản phẩm trong tập ứng viên hợp lệ theo các dòng quote tại thời điểm yêu cầu, lịch sử mua được phép trước cutoff và thuộc tính sản phẩm. Target là sản phẩm được thêm/chấp nhận sau khi đề nghị được hiển thị trong chính vòng đời quote tương ứng.

Model chỉ đưa ra đề nghị. Người bán có quyền mới quyết định nhận/từ chối. Sales kiểm tra lại quote version và validator, đồng thời tự lấy giá/chiết khấu. Giá và khả dụng được lấy từ dịch vụ nghiệp vụ lúc hiển thị, không do model dự đoán.

## 2. Phạm vi triển khai đã chốt

- Một ranker được train để chấm điểm/xếp hạng ứng viên; không xây chatbot hay nhiều model nghiệp vụ riêng.
- Ranker dùng biểu diễn ngữ cảnh từ các dòng quote và lịch sử trước cutoff; nhánh nội dung nhỏ dùng thuộc tính catalog để hỗ trợ sản phẩm mới/ít lịch sử.
- Negative sampling có hard negatives.
- Đầu ra: tối đa 5 sản phẩm, score/confidence, lý do dựa trên tín hiệu có thể truy vết, availability timestamp và metadata snapshot/cutoff/model/source/schema. Có thể trả ít hơn 5 hoặc abstain khi không đủ căn cứ.
- Giá, tồn/khả dụng, ACL, trạng thái ngừng bán và tương thích combo do nguồn nghiệp vụ có thẩm quyền quyết định. Không xác minh được điều kiện thì loại ứng viên hoặc abstain.
- Train/evaluate/inference chạy nội bộ; không gọi API AI bên thứ ba.

## 3. Dữ liệu, nhãn và thời điểm đã chốt

**Đơn vị context:** một lần yêu cầu gợi ý gắn với một quote version/session. Sửa quote tạo version/context mới.

**Cutoff:** thời điểm server chốt snapshot khi người bán yêu cầu gợi ý. Chỉ dùng dữ liệu đã có tại hoặc trước cutoff.

**Positive:** sản phẩm có sự kiện được thêm/chấp nhận sau khi gợi ý đã hiển thị và nối được với context/version trong cùng vòng đời quote. Vòng quan sát kết thúc khi quote được chấp nhận, từ chối hoặc hết hiệu lực; quote còn mở/chưa đủ thời gian quan sát là chưa có nhãn.

**Negative:** chỉ sản phẩm đủ điều kiện đã được hiển thị/đánh giá trong context nhưng không được thêm sau khi vòng quan sát kết thúc. Không click, không hiển thị, không đủ điều kiện hoặc chưa quan sát đủ đều là unknown, không tự gán negative.

**Hard negative:** ứng viên đủ điều kiện và đủ bằng chứng quan sát nhưng không được chọn, có mức gần gũi cao theo nhóm/thuộc tính hoặc thường bị nhầm với positive; ít nhất 30% negative trong tập theo yêu cầu.

**Điều kiện dữ liệu:** cần log nối được impression (gợi ý đã hiển thị), quote version, candidate và outcome. Nếu dữ liệu lịch sử không có impression/outcome tương ứng thì chưa có ground truth đúng target; không dùng proxy từ mua kèm làm test nghiệm thu. Proxy chỉ được đề xuất riêng và phải có phê duyệt trước khi dùng.

## 4. Nguồn dữ liệu, quyền và feasibility

Dataset dự kiến lấy từ quote lines, sự kiện hiển thị/chọn gợi ý, lịch sử mua được cấp quyền và catalog có version. Manifest phải nêu owner, căn cứ quyền/consent, thời gian, schema, checksum, nhãn, trường bị loại và chính sách lưu. Không đưa PII hoặc dữ liệu khách hàng lên Git.

Mức sàn: **500 contexts độc lập, 2.000 candidate objects, 5.000 cặp có nhãn, ít nhất 100 contexts test và tối thiểu 30% hard negatives**; có cold-start/no-match và candidate pool test thực tế. Đây là ngưỡng đề bài, chưa phải số liệu hiện có.

**Feasibility hiện tại: CHƯA XÁC MINH.** Workspace chưa có dataset/manifest hay bằng chứng quyền và số lượng. Trước G1 phải kiểm kê số context/candidate/pair, tỷ lệ positive/unknown, khả năng nối impression/outcome, các nhóm khó và quyền sử dụng. Nếu thiếu dữ liệu thật/hợp pháp/phù hợp thì dừng, không bù bằng test tổng hợp.

## 5. Split đã chốt

- Chia theo thời gian theo tỷ lệ ban đầu **70% train / 10% validation / 20% test**, đảm bảo tối thiểu 100 context test; nếu chưa đủ thì tăng tổng dữ liệu, không giảm test để đủ tỷ lệ.
- Quote/session/context và các version cùng nguồn không được tách qua các tập. Giữ thứ tự thời gian trong từng customer/session để không đưa tương lai vào feature.
- Tách trước mọi augmentation, sampling và fit normalizer/vocabulary. Fit bước học thống kê trên train.
- Khóa candidate pool và hash cho mỗi split; báo cáo full-catalog riêng với sampled-candidate.
- Có lát cắt cold-start giữ item chưa xuất hiện trong train để đo riêng; định nghĩa overlap item của đánh giá chính được ghi trong manifest/protocol.
- Test cuối chỉ mở sau khi model, baseline và ngưỡng đã khóa.

## 6. Model, baseline và ablation đã chốt

**Model học:** kiến trúc nhỏ, chạy CPU được: embedding sản phẩm/ngữ cảnh và thuộc tính catalog được gộp thành vector context; bộ chấm điểm gọn xếp hạng từng candidate. Nhánh content dùng metadata sản phẩm cho cold-start. Dùng pairwise ranking loss (BPR) với negative sampling có hard negatives. Kích thước embedding, seed và hyperparameter sẽ ghi trong config trước train; không dùng model/API tải sẵn làm phần học thay thế.

**Hai baseline:**

1. Popularity: xếp theo tần suất positive trong train, chỉ tính dữ liệu có sẵn tại cutoff.
2. Item-item co-occurrence statistical ranker: điểm candidate theo cosine similarity của vector đồng xuất hiện với các sản phẩm trong quote, smoothing cố định; không cần dựng hệ association rules phức tạp.

Cả hai dùng cùng split, cutoff-visible input và candidate pool. Nếu code baseline thứ hai chuyển thành họ association rules thay vì co-occurrence statistical ranker, thêm đối chứng thống kê/frozen-backbone theo RQ-06.

**Hai ablation:** (1) bỏ hard-negative sampling; (2) tắt nhánh content/cold-start. Giữ các phần khác và ngân sách giống model đầy đủ.

## 7. Metric và ngưỡng đã chốt

- Metric chính: **NDCG@5 ≥ 0,65**.
- Metric phụ: **Recall@5 ≥ 0,80**, MRR, no-match precision/recall.
- Báo cáo overall và các slice cold-start, no-match, khách không lịch sử, quote có sản phẩm gần trùng, discontinued và combo không tương thích.
- Kết quả chính cần cải thiện ít nhất **5 điểm phần trăm** so với baseline mạnh nhất đã khóa; báo cáo CI 95% của chênh lệch. Nếu baseline gần trần hoặc metric không hợp, chỉ đổi tiêu chí bằng phê duyệt trước train/test.
- Bootstrap CI 95% theo context/session độc lập; ba seed nếu có ngẫu nhiên. Chốt calibration và ngưỡng abstain trên validation, không dùng test để tune.
- Đây là ngưỡng đề bài ban đầu; chưa có kết quả đo và chưa hàm ý model đạt.

## 8. Compute và vận hành đã chốt

- Thiết kế model nhỏ, **CPU-only**, không yêu cầu GPU; không phụ thuộc dịch vụ ngoài.
- Trước G1/G2, ghi cấu hình máy thực tế (CPU/RAM), số context/candidate tối đa, thời gian train và p50/p95 inference; nếu cấu hình không đáp ứng thì Leader duyệt thay đổi trước khi train.
- Job inference phải idempotent, có timeout/retry/failed state; model registry/version/checksum. ACL/source/version thay đổi làm đề nghị hết hiệu lực. Model down không chặn quote.
- Test vận hành và network allowlist/local-only evidence thuộc G3/G4, không được thay bằng cam kết trong tài liệu.

## 9. Bảng trạng thái G0

| Quyết định | Chốt hiện tại | Trạng thái |
| --- | --- | --- |
| Bài toán/đầu ra | Xếp hạng tối đa 5 sản phẩm, human-in-the-loop | Đã chốt thiết kế |
| Context/cutoff/label window | Một quote version/session; cutoff lúc request; outcome tới accepted/rejected/expired | Đã chốt thiết kế; cần xác nhận event có trong nguồn |
| Negative/unknown | Negative phải đủ điều kiện và có exposure/đủ quan sát; còn lại unknown | Đã chốt thiết kế |
| Model | Ranker nhỏ, BPR + hard negatives, content branch cold-start, CPU-only | Đã chốt thiết kế |
| Baseline/ablation | Popularity; co-occurrence statistical ranker; bỏ hard negatives; tắt content branch | Đã chốt thiết kế |
| Split/metric | Chronological 70/10/20, NDCG@5/Recall@5/MRR/no-match và CI | Đã chốt thiết kế |
| Nguồn/owner/quyền/consent | Chưa có dataset/manifest để xác minh | Chưa xác minh — blocker |
| Data feasibility và mức sàn | Chưa có inventory thực tế | Chưa xác minh — blocker |
| Hardware thực tế | Phương án CPU-only đã chốt; chưa đo trên máy/dataset thật | Chờ ghi nhận trước train |
| Phê duyệt Leader/chủ nghiệp vụ | Chưa có chữ ký/xác nhận trong workspace | Chờ phê duyệt chính thức |