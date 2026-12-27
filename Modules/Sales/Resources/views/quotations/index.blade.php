```html
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Quản lý báo giá</h2>
            <p class="text-muted mb-0">
                Quản lý danh sách và trạng thái báo giá khách hàng.
            </p>
        </div>

        <button class="btn btn-primary">
            + Tạo báo giá
        </button>
    </div>

    <!-- Bộ lọc -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Tìm kiếm</label>
                    <input type="text"
                           class="form-control"
                           placeholder="Mã báo giá hoặc khách hàng">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Trạng thái</label>
                    <select class="form-select">
                        <option value="">Tất cả</option>
                        <option>Nháp</option>
                        <option>Chờ duyệt</option>
                        <option>Đã duyệt</option>
                        <option>Từ chối</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Ngày tạo</label>
                    <input type="date" class="form-control">
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-outline-primary w-100">
                        Lọc
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Danh sách báo giá -->
    <div class="card">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Danh sách báo giá</h5>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Mã báo giá</th>
                            <th>Khách hàng</th>
                            <th>Ngày tạo</th>
                            <th>Ngày hết hạn</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Chưa có dữ liệu báo giá.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
```