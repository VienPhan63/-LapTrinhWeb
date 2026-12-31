
import sys
from pathlib import Path

import pandas as pd
import pytest


# ============================================================
# 1. IMPORT PREPROCESSING MODULE
# ============================================================

PROJECT_ROOT = Path(__file__).resolve().parents[1]
SRC_DIR = PROJECT_ROOT / "src"

sys.path.insert(0, str(SRC_DIR))

from preprocessing import (
    validate_columns,
    convert_date_columns,
    report_invalid_dates,
    report_duplicates,
    report_missing_values,
    preprocess_dataframe,
)


# ============================================================
# 2. TEST VALIDATE COLUMNS
# ============================================================

def test_validate_columns_passes():
    df = pd.DataFrame({
        "order_id": [1, 2],
        "order_date": ["2026-01-05", "2026-01-12"],
        "amount": [100, 200],
    })

    validate_columns(
        df,
        ["order_id", "order_date", "amount"]
    )


def test_validate_columns_raises_for_missing_column():
    df = pd.DataFrame({
        "order_id": [1, 2]
    })

    with pytest.raises(ValueError):
        validate_columns(
            df,
            ["order_id", "amount"]
        )


# ============================================================
# 3. TEST DATE CONVERSION
# ============================================================

def test_convert_date_columns_converts_valid_dates():
    df = pd.DataFrame({
        "order_date": [
            "2026-01-05",
            "2026-02-14",
        ]
    })

    result = convert_date_columns(
        df,
        ["order_date"]
    )

    assert pd.api.types.is_datetime64_any_dtype(
        result["order_date"]
    )

    assert result["order_date"].notna().all()


def test_convert_date_columns_marks_invalid_dates():
    df = pd.DataFrame({
        "order_date": [
            "2026-01-05",
            "invalid",
        ]
    })

    result = convert_date_columns(
        df,
        ["order_date"]
    )

    assert result["order_date"].isna().sum() == 1


# ============================================================
# 4. TEST INVALID DATE REPORT
# ============================================================

def test_report_invalid_dates_detects_invalid_values():
    df = pd.DataFrame({
        "order_date": pd.to_datetime([
            "2026-01-05",
            None,
        ])
    })

    report = report_invalid_dates(
        df,
        ["order_date"]
    )

    assert report.loc[
        "order_date", "invalid_count"
    ] == 1

    assert report.loc[
        "order_date", "invalid_percentage"
    ] == 50.0


# ============================================================
# 5. TEST DUPLICATE REPORT
# ============================================================

def test_report_duplicates_detects_duplicate_rows():
    df = pd.DataFrame({
        "order_id": [1, 2, 2, 3]
    })

    report = report_duplicates(
        df,
        ["order_id"]
    )

    assert report["duplicate_count"] == 1

    assert report["duplicate_percentage"] == 25.0


# ============================================================
# 6. TEST MISSING VALUE REPORT
# ============================================================

def test_report_missing_values_counts_missing_data():
    df = pd.DataFrame({
        "order_id": [1, 2, None],
        "amount": [100, None, 300],
    })

    report = report_missing_values(df)

    assert report.loc[
        "order_id", "missing_count"
    ] == 1

    assert report.loc[
        "amount", "missing_count"
    ] == 1

    assert report.loc[
        "order_id", "missing_percentage"
    ] == pytest.approx(33.333333)

    assert report.loc[
        "amount", "missing_percentage"
    ] == pytest.approx(33.333333)


# ============================================================
# 7. TEST PREPROCESS DATAFRAME
# ============================================================

def test_preprocess_dataframe_preserves_duplicates_by_default():
    df = pd.DataFrame({
        "order_id": [1, 2, 2, 3],
        "order_date": [
            "2026-01-05",
            "2026-01-12",
            "2026-01-12",
            "2026-01-19",
        ],
        "amount": [100, 200, 200, 300],
    })

    result = preprocess_dataframe(
        df,
        required_columns=[
            "order_id",
            "order_date",
            "amount",
        ],
        date_columns=["order_date"],
        duplicate_columns=["order_id"],
    )

    # Original number of rows must be preserved
    assert len(result) == 4

    # Duplicate rows must not be removed by default
    assert result.duplicated(
        subset=["order_id"]
    ).sum() == 1
