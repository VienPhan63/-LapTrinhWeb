
from pathlib import Path

import pandas as pd


# ==========================================
# SAL-AI-01: DATA PREPROCESSING
# ==========================================


def load_csv(file_path: str) -> pd.DataFrame:
    """
    Đọc dữ liệu từ file CSV.
    """
    path = Path(file_path)

    if not path.exists():
        raise FileNotFoundError(f"Không tìm thấy file: {path}")

    if not path.is_file():
        raise ValueError(f"Đường dẫn không phải file: {path}")

    try:
        return pd.read_csv(path)
    except pd.errors.EmptyDataError as error:
        raise ValueError(f"File CSV rỗng: {path}") from error


def validate_columns(
    df: pd.DataFrame,
    required_columns: list[str]
) -> None:
    """
    Kiểm tra các cột bắt buộc có tồn tại hay không.
    """
    missing_columns = [
        column
        for column in required_columns
        if column not in df.columns
    ]

    if missing_columns:
        raise ValueError(
            f"Thiếu các cột bắt buộc: {missing_columns}"
        )


def convert_date_columns(
    df: pd.DataFrame,
    date_columns: list[str]
) -> pd.DataFrame:
    """
    Chuyển các cột ngày tháng sang datetime.

    Giá trị không chuyển đổi được sẽ thành NaT.
    Không tự động xóa các dòng chứa ngày không hợp lệ.
    """
    result = df.copy()

    validate_columns(result, date_columns)

    for column in date_columns:
        result[column] = pd.to_datetime(
            result[column],
            errors="coerce"
        )

    return result


def report_invalid_dates(
    df: pd.DataFrame,
    date_columns: list[str]
) -> pd.DataFrame:
    """
    Thống kê số lượng và tỷ lệ ngày tháng không hợp lệ.
    """
    validate_columns(df, date_columns)

    report = pd.DataFrame(index=date_columns)

    report["invalid_count"] = [
        df[column].isna().sum()
        for column in date_columns
    ]

    report["invalid_percentage"] = [
        df[column].isna().mean() * 100
        if len(df) > 0 else 0.0
        for column in date_columns
    ]

    return report


def report_duplicates(
    df: pd.DataFrame,
    subset: list[str] | None = None
) -> dict:
    """
    Thống kê số dòng trùng lặp mà không xóa dữ liệu.
    """
    if subset is not None:
        validate_columns(df, subset)

    duplicate_mask = df.duplicated(subset=subset)

    return {
        "duplicate_count": int(duplicate_mask.sum()),
        "duplicate_percentage": (
            float(duplicate_mask.mean() * 100)
            if len(df) > 0 else 0.0
        )
    }


def remove_duplicates(
    df: pd.DataFrame,
    subset: list[str] | None = None
) -> pd.DataFrame:
    """
    Loại bỏ bản ghi trùng lặp khi được yêu cầu rõ ràng.
    """
    if subset is not None:
        validate_columns(df, subset)

    return df.drop_duplicates(subset=subset).copy()


def report_missing_values(df: pd.DataFrame) -> pd.DataFrame:
    """
    Thống kê số lượng và tỷ lệ dữ liệu thiếu.
    """
    report = pd.DataFrame({
        "missing_count": df.isna().sum(),
        "missing_percentage": (
            df.isna().mean() * 100
            if len(df) > 0
            else 0.0
        )
    })

    return report


def preprocess_dataframe(
    df: pd.DataFrame,
    required_columns: list[str],
    date_columns: list[str],
    duplicate_columns: list[str] | None = None,
    remove_duplicate_rows: bool = False
) -> pd.DataFrame:
    """
    Quy trình tiền xử lý tổng quát.

    Mặc định chỉ báo cáo dữ liệu trùng, không tự động xóa.
    """
    result = df.copy()

    # 1. Kiểm tra cấu trúc dữ liệu
    validate_columns(result, required_columns)

    # 2. Chuyển đổi ngày tháng
    result = convert_date_columns(
        result,
        date_columns
    )

    # 3. Báo cáo dữ liệu thiếu
    print("\n========== MISSING VALUE REPORT ==========")
    print(report_missing_values(result))

    # 4. Báo cáo ngày tháng không hợp lệ
    print("\n========== INVALID DATE REPORT ==========")
    print(report_invalid_dates(result, date_columns))

    # 5. Báo cáo dữ liệu trùng
    print("\n========== DUPLICATE REPORT ==========")
    print(report_duplicates(result, duplicate_columns))

    # 6. Chỉ xóa dòng trùng khi được yêu cầu
    if remove_duplicate_rows:
        result = remove_duplicates(
            result,
            subset=duplicate_columns
        )

    return result
