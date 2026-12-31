
import pandas as pd
from numbers import Integral


# ==========================================
# SAL-AI-01: FEATURE ENGINEERING
# ==========================================


def _prepare_time_series(
    df: pd.DataFrame,
    group_columns: list[str],
    date_column: str,
    target_column: str | None = None
) -> pd.DataFrame:
    """
    Kiểm tra và chuẩn bị dữ liệu chuỗi thời gian.
    """
    required_columns = group_columns + [date_column]

    if target_column is not None:
        required_columns.append(target_column)

    missing_columns = [
        column
        for column in required_columns
        if column not in df.columns
    ]

    if missing_columns:
        raise ValueError(
            f"Thiếu các cột bắt buộc: {missing_columns}"
        )

    result = df.copy()

    if result[group_columns].isna().any().any():
        raise ValueError(
            "Phát hiện giá trị thiếu trong cột nhóm."
        )

    result[date_column] = pd.to_datetime(
        result[date_column],
        errors="coerce"
    )

    if result[date_column].isna().any():
        raise ValueError(
            "Phát hiện ngày tháng không hợp lệ."
        )

    duplicate_mask = result.duplicated(
        subset=required_columns[:len(group_columns) + 1],
        keep=False
    )

    if duplicate_mask.any():
        raise ValueError(
            "Phát hiện dữ liệu trùng nhóm và ngày:\n"
            f"{result.loc[duplicate_mask, required_columns]}"
        )

    result = result.sort_values(
        group_columns + [date_column]
    ).reset_index(drop=True)

    return result


def _validate_periods(
    periods: list[int] | tuple[int, ...],
    name: str
) -> None:
    """
    Kiểm tra danh sách lag hoặc rolling window.
    """
    if not periods:
        raise ValueError(f"{name} không được để trống.")

    if any(
        not isinstance(value, Integral)
        or isinstance(value, bool)
        or value <= 0
        for value in periods
    ):
        raise ValueError(
            f"Tất cả giá trị trong {name} phải là số nguyên dương."
        )

    if len(set(periods)) != len(periods):
        raise ValueError(
            f"{name} không được chứa giá trị trùng lặp."
        )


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

    # Năm
    result["year"] = dates.dt.year

    # Tháng
    result["month"] = dates.dt.month

    # Quý
    result["quarter"] = dates.dt.quarter

    # Tuần trong năm theo ISO
    result["week_of_year"] = (
        dates.dt.isocalendar().week
    )

    # Ngày trong tuần: thứ Hai = 0, Chủ nhật = 6
    result["day_of_week"] = dates.dt.day_of_week

    # Đánh dấu cuối tuần
    result["is_weekend"] = (
        dates.dt.day_of_week >= 5
    ).astype("Int64")

    return result


def create_lag_features(
    df: pd.DataFrame,
    target_column: str,
    group_columns: list[str],
    lag_periods: list[int] | tuple[int, ...] = (1, 4, 12),
    date_column: str = "week_date"
) -> pd.DataFrame:
    """
    Tạo đặc trưng lag từ giá trị quá khứ theo từng nhóm.

    Ví dụ:
    lag_1: doanh thu kỳ trước.
    lag_4: doanh thu cách 4 kỳ.
    lag_12: doanh thu cách 12 kỳ.

    Không sử dụng giá trị tương lai.
    """

    _validate_periods(lag_periods, "lag_periods")

    result = _prepare_time_series(
        df,
        group_columns,
        date_column,
        target_column
    )

    for period in lag_periods:
        result[f"{target_column}_lag_{period}"] = (
            result.groupby(
                group_columns,
                sort=False
            )[target_column].shift(period)
        )

    return result


def create_rolling_features(
    df: pd.DataFrame,
    target_column: str,
    group_columns: list[str],
    windows: list[int] | tuple[int, ...] = (4, 12),
    date_column: str = "week_date"
) -> pd.DataFrame:
    """
    Tạo đặc trưng trung bình trượt từ doanh thu quá khứ.

    shift(1) đảm bảo không sử dụng doanh thu
    của kỳ hiện tại trong đặc trưng đầu vào.
    """

    _validate_periods(windows, "windows")

    result = _prepare_time_series(
        df,
        group_columns,
        date_column,
        target_column
    )

    for window in windows:
        result[
            f"{target_column}_rolling_mean_{window}"
        ] = (
            result.groupby(
                group_columns,
                sort=False
            )[target_column]
            .transform(
                lambda series: (
                    series.shift(1)
                    .rolling(
                        window=window,
                        min_periods=window
                    )
                    .mean()
                )
            )
        )

    return result


def validate_weekly_data(
    df: pd.DataFrame,
    group_columns: list[str],
    date_column: str = "week_date",
    require_continuous_weeks: bool = False
) -> pd.DataFrame:
    """
    Kiểm tra dữ liệu theo tuần:

    - Kiểm tra cột bắt buộc.
    - Kiểm tra giá trị thiếu.
    - Kiểm tra ngày không hợp lệ.
    - Phát hiện trùng nhóm và tuần.
    - Sắp xếp theo nhóm và thời gian.
    - Có thể kiểm tra tuần bị thiếu.
    """

    if not group_columns:
        raise ValueError(
            "Phải cung cấp ít nhất một cột nhóm."
        )

    required_columns = group_columns + [date_column]

    result = df.copy()

    # 1. Kiểm tra cột bắt buộc
    missing_columns = [
        column
        for column in required_columns
        if column not in result.columns
    ]

    if missing_columns:
        raise ValueError(
            f"Thiếu các cột bắt buộc: {missing_columns}"
        )

    # 2. Kiểm tra dữ liệu thiếu
    if result[required_columns].isna().any().any():
        raise ValueError(
            "Dữ liệu nhóm hoặc ngày tuần đang có giá trị thiếu."
        )

    # 3. Chuẩn hóa kiểu ngày
    result[date_column] = pd.to_datetime(
        result[date_column],
        errors="coerce"
    )

    if result[date_column].isna().any():
        raise ValueError(
            "Phát hiện ngày tuần không hợp lệ."
        )

    # 4. Kiểm tra trùng nhóm trong cùng tuần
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

    # 6. Kiểm tra tuần liên tục nếu được yêu cầu
    if require_continuous_weeks:
        for group_key, group_data in result.groupby(
            group_columns,
            sort=False
        ):
            dates = group_data[date_column]

            differences = dates.diff().dropna()

            if not differences.eq(
                pd.Timedelta(days=7)
            ).all():
                raise ValueError(
                    "Phát hiện tuần bị thiếu hoặc khoảng cách "
                    f"không hợp lệ trong nhóm: {group_key}"
                )

    return result
