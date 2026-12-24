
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

    return pd.read_csv(path)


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
    Chuyển các cột ngày tháng sang định dạng datetime.
    """
    result = df.copy()

    for column in date_columns:
        if column not in result.columns:
            raise ValueError(f"Không tìm thấy cột ngày: {column}")

        result[column] = pd.to_datetime(
            result[column],
            errors="coerce"
        )

    return result


def remove_duplicates(
    df: pd.DataFrame,
    subset: list[str] | None = None
) -> pd.DataFrame:
    """
    Loại bỏ bản ghi trùng lặp theo tiêu chí được chỉ định.
    """
    return df.drop_duplicates(subset=subset).copy()


def report_missing_values(df: pd.DataFrame) -> pd.DataFrame:
    """
    Thống kê số lượng và tỷ lệ dữ liệu thiếu.
    """
    report = pd.DataFrame({
        "missing_count": df.isna().sum(),
        "missing_percentage": df.isna().mean() * 100
    })

    return report


def preprocess_dataframe(
    df: pd.DataFrame,
    required_columns: list[str],
    date_columns: list[str],
    duplicate_columns: list[str] | None = None
) -> pd.DataFrame:
    """
    Quy trình tiền xử lý tổng quát.
    """

    result = df.copy()

    # 1. Kiểm tra cấu trúc dữ liệu
    validate_columns(result, required_columns)

    # 2. Chuyển đổi ngày tháng
    result = convert_date_columns(result, date_columns)

    # 3. Kiểm tra dữ liệu thiếu
    missing_report = report_missing_values(result)
    print("Báo cáo dữ liệu thiếu:")
    print(missing_report)

    # 4. Loại bỏ bản ghi trùng lặp theo khóa được chỉ định
    result = remove_duplicates(
        result,
        subset=duplicate_columns
    )

    return result
