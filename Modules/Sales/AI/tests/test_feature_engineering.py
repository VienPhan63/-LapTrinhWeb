
import sys
from pathlib import Path

import pandas as pd
import pytest


# ============================================================
# 1. IMPORT FEATURE ENGINEERING MODULE
# ============================================================

PROJECT_ROOT = Path(__file__).resolve().parents[1]
SRC_DIR = PROJECT_ROOT / "src"

sys.path.insert(0, str(SRC_DIR))

from feature_engineering import (
    create_time_features,
    create_lag_features,
    create_rolling_features,
    validate_weekly_data,
)


# ============================================================
# 2. TEST TIME FEATURES
# ============================================================

def test_create_time_features_generates_correct_columns():
    df = pd.DataFrame({
        "week_date": pd.to_datetime([
            "2026-01-05",
            "2026-02-14",
        ])
    })

    result = create_time_features(df, "week_date")

    expected_columns = [
        "year",
        "month",
        "quarter",
        "week_of_year",
        "day_of_week",
        "is_weekend",
    ]

    for column in expected_columns:
        assert column in result.columns


def test_create_time_features_extracts_correct_values():
    df = pd.DataFrame({
        "week_date": pd.to_datetime([
            "2026-01-05",
            "2026-02-14",
        ])
    })

    result = create_time_features(df, "week_date")

    assert result.loc[0, "year"] == 2026
    assert result.loc[0, "month"] == 1
    assert result.loc[0, "quarter"] == 1

    assert result.loc[0, "day_of_week"] == 0
    assert result.loc[0, "is_weekend"] == 0

    assert result.loc[1, "is_weekend"] == 1


# ============================================================
# 3. TEST LAG FEATURES
# ============================================================

def test_create_lag_features_calculates_correct_values():
    df = pd.DataFrame({
        "team": ["A"] * 5,
        "week_date": pd.date_range(
            "2026-01-05",
            periods=5,
            freq="7D"
        ),
        "revenue": [100, 120, 150, 130, 180],
    })

    result = create_lag_features(
        df,
        target_column="revenue",
        group_columns=["team"],
    )

    assert pd.isna(result.loc[0, "revenue_lag_1"])
    assert result.loc[1, "revenue_lag_1"] == 100
    assert result.loc[4, "revenue_lag_1"] == 130

    assert pd.isna(result.loc[3, "revenue_lag_4"])
    assert result.loc[4, "revenue_lag_4"] == 100


def test_create_lag_features_separates_groups():
    df = pd.DataFrame({
        "team": ["A", "A", "B", "B"],
        "week_date": [
            "2026-01-05",
            "2026-01-12",
            "2026-01-05",
            "2026-01-12",
        ],
        "revenue": [100, 120, 300, 350],
    })

    result = create_lag_features(
        df,
        target_column="revenue",
        group_columns=["team"],
        lag_periods=(1,),
    )

    team_a = result[result["team"] == "A"].reset_index(drop=True)
    team_b = result[result["team"] == "B"].reset_index(drop=True)

    assert pd.isna(team_a.loc[0, "revenue_lag_1"])
    assert team_a.loc[1, "revenue_lag_1"] == 100

    assert pd.isna(team_b.loc[0, "revenue_lag_1"])
    assert team_b.loc[1, "revenue_lag_1"] == 300


# ============================================================
# 4. TEST ROLLING FEATURES
# ============================================================

def test_create_rolling_features_calculates_correct_mean():
    df = pd.DataFrame({
        "team": ["A"] * 5,
        "week_date": pd.date_range(
            "2026-01-05",
            periods=5,
            freq="7D"
        ),
        "revenue": [100, 120, 150, 130, 180],
    })

    result = create_rolling_features(
        df,
        target_column="revenue",
        group_columns=["team"],
        windows=(4,),
    )

    assert pd.isna(result.loc[3, "revenue_rolling_mean_4"])
    assert result.loc[4, "revenue_rolling_mean_4"] == 125


def test_create_rolling_features_prevents_target_leakage():
    df = pd.DataFrame({
        "team": ["A"] * 5,
        "week_date": pd.date_range(
            "2026-01-05",
            periods=5,
            freq="7D"
        ),
        "revenue": [100, 120, 150, 130, 180],
    })

    original = create_rolling_features(
        df,
        target_column="revenue",
        group_columns=["team"],
        windows=(4,),
    )

    changed_df = df.copy()
    changed_df.loc[4, "revenue"] = 999

    changed = create_rolling_features(
        changed_df,
        target_column="revenue",
        group_columns=["team"],
        windows=(4,),
    )

    assert original.loc[4, "revenue_rolling_mean_4"] == 125
    assert changed.loc[4, "revenue_rolling_mean_4"] == 125


# ============================================================
# 5. TEST WEEKLY DATA VALIDATION
# ============================================================

def test_validate_weekly_data_accepts_valid_weekly_data():
    df = pd.DataFrame({
        "team": ["A"] * 5,
        "week_date": pd.date_range(
            "2026-01-05",
            periods=5,
            freq="7D"
        ),
        "revenue": [100, 120, 150, 130, 180],
    })

    result = validate_weekly_data(
        df,
        group_columns=["team"],
        require_continuous_weeks=True,
    )

    assert len(result) == 5
    assert result["week_date"].is_monotonic_increasing


def test_validate_weekly_data_detects_duplicate_weeks():
    df = pd.DataFrame({
        "team": ["A", "A", "A"],
        "week_date": [
            "2026-01-05",
            "2026-01-12",
            "2026-01-12",
        ],
        "revenue": [100, 120, 150],
    })

    with pytest.raises(ValueError):
        validate_weekly_data(
            df,
            group_columns=["team"],
        )


def test_validate_weekly_data_detects_missing_week():
    df = pd.DataFrame({
        "team": ["A", "A", "A"],
        "week_date": [
            "2026-01-05",
            "2026-01-12",
            "2026-01-26",
        ],
        "revenue": [100, 120, 150],
    })

    with pytest.raises(ValueError):
        validate_weekly_data(
            df,
            group_columns=["team"],
            require_continuous_weeks=True,
        )


# ============================================================
# 6. TEST INVALID INPUT
# ============================================================

def test_create_lag_features_rejects_invalid_lag_period():
    df = pd.DataFrame({
        "team": ["A", "A"],
        "week_date": pd.date_range(
            "2026-01-05",
            periods=2,
            freq="7D"
        ),
        "revenue": [100, 120],
    })

    with pytest.raises(ValueError):
        create_lag_features(
            df,
            target_column="revenue",
            group_columns=["team"],
            lag_periods=(0,),
        )


def test_create_rolling_features_rejects_invalid_window():
    df = pd.DataFrame({
        "team": ["A", "A"],
        "week_date": pd.date_range(
            "2026-01-05",
            periods=2,
            freq="7D"
        ),
        "revenue": [100, 120],
    })

    with pytest.raises(ValueError):
        create_rolling_features(
            df,
            target_column="revenue",
            group_columns=["team"],
            windows=(0,),
        )
