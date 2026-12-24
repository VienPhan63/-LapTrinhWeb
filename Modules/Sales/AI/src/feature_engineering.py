
import pandas as pd


# ==========================================
# SAL-AI-01: FEATURE ENGINEERING
# ==========================================

def create_time_features(
    df: pd.DataFrame,
    date_column: str
) -> pd.DataFrame:
    """
    Tạo các đặc trưng thời gian từ cột ngày tháng.
    """

    if date_column not in df.columns:
        raise ValueError(
            f"Không tìm thấy cột ngày: {date_column}"
        )

    result = df.copy()

    result[date_column] = pd.to_datetime(
        result[date_column],
        errors="coerce"
    )

    dates = result[date_column]

    # Đặc trưng năm
    result["year"] = dates.dt.year

    # Đặc trưng tháng
    result["month"] = dates.dt.month

    # Đặc trưng quý
    result["quarter"] = dates.dt.quarter

    # Tuần trong năm
    result["week_of_year"] = (
        dates.dt.isocalendar().week.astype("Int64")
    )

    # Ngày trong tuần
    result["day_of_week"] = dates.dt.dayofweek

    # Đánh dấu cuối tuần
    result["is_weekend"] = (
        dates.dt.dayofweek >= 5
    ).astype("Int64")

    return result

def create_lag_features(
    df: pd.DataFrame,
    target_column: str,
    group_columns: list[str],
    lag_periods: list[int] = [1, 4, 12]
) -> pd.DataFrame:
    """
    Tạo đặc trưng doanh thu quá khứ theo từng nhóm.
    Dữ liệu cần được sắp xếp theo thời gian trước khi gọi hàm.
    """

    if target_column not in df.columns:
        raise ValueError(
            f"Không tìm thấy cột doanh thu: {target_column}"
        )

    for column in group_columns:
        if column not in df.columns:
            raise ValueError(
                f"Không tìm thấy cột nhóm: {column}"
            )

    if any(period <= 0 for period in lag_periods):
        raise ValueError("Lag period phải lớn hơn 0.")

    result = df.copy()

    result = result.sort_values(
        group_columns + ["week_date"]
    )

    for period in lag_periods:
        result[f"{target_column}_lag_{period}"] = (
            result.groupby(group_columns)[target_column]
            .shift(period)
        )

    return result

def create_rolling_features(
    df: pd.DataFrame,
    target_column: str,
    group_columns: list[str],
    windows: list[int] = [4, 12]
) -> pd.DataFrame:
    """
    Tạo đặc trưng trung bình trượt từ doanh thu quá khứ.
    Không sử dụng doanh thu của tuần hiện tại.
    """

    if target_column not in df.columns:
        raise ValueError(
            f"Không tìm thấy cột doanh thu: {target_column}"
        )

    for column in group_columns:
        if column not in df.columns:
            raise ValueError(
                f"Không tìm thấy cột nhóm: {column}"
            )

    if any(window <= 0 for window in windows):
        raise ValueError("Window phải lớn hơn 0.")

    result = df.copy()

    result = result.sort_values(
        group_columns + ["week_date"]
    )

    for window in windows:
        result[f"{target_column}_rolling_mean_{window}"] = (
            result.groupby(group_columns)[target_column]
            .transform(
                lambda series: (
                    series.shift(1)
                    .rolling(window=window, min_periods=window)
                    .mean()
                )
            )
        )

    return result

def validate_weekly_data(
    df: pd.DataFrame,
    group_columns: list[str],
    date_column: str = "week_date"
) -> pd.DataFrame:
    """
    Kiểm tra dữ liệu theo tuần:
    - Kiểm tra các cột bắt buộc.
    - Kiểm tra dữ liệu thiếu ở khóa nhóm và ngày.
    - Kiểm tra ngày không hợp lệ.
    - Phát hiện trùng nhóm trong cùng một tuần.
    - Sắp xếp dữ liệu theo nhóm và thời gian.
    """

    result = df.copy()

    # 1. Kiểm tra các cột bắt buộc
    required_columns = group_columns + [date_column]

    missing_columns = [
        column
        for column in required_columns
        if column not in result.columns
    ]

    if missing_columns:
        raise ValueError(
            f"Thiếu các cột bắt buộc: {missing_columns}"
        )

    # 2. Kiểm tra dữ liệu thiếu ở khóa nhóm
    if result[required_columns].isna().any().any():
        raise ValueError(
            "Dữ liệu nhóm hoặc ngày tuần đang có giá trị thiếu."
        )

    # 3. Chuyển đổi ngày
    result[date_column] = pd.to_datetime(
        result[date_column],
        errors="coerce"
    )

    if result[date_column].isna().any():
        raise ValueError(
            "Phát hiện ngày tuần không hợp lệ."
        )

    # 4. Kiểm tra trùng nhóm trong cùng một tuần
    duplicate_mask = result.duplicated(
        subset=required_columns,
        keep=False
    )

    if duplicate_mask.any():
        duplicates = result.loc[
            duplicate_mask,
            required_columns
        ]

        raise ValueError(
            "Phát hiện dữ liệu trùng nhóm và tuần:\n"
            f"{duplicates}"
        )

    # 5. Sắp xếp dữ liệu
    result = result.sort_values(
        required_columns
    ).reset_index(drop=True)

    return result
