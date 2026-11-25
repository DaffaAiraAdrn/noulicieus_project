"""Clean raw Noulicieus CSVs and write enriched datasets to data/clean."""

import numpy as np
import pandas as pd

from src.config import (
    CLEAN_DIR, MAX_PREP_MIN, MIN_PREP_MIN, PEAK_HOURS, RAW_DIR, SLA_STD_MIN,
)

VALID_SERVICE_TYPES: tuple[str, str] = ("Dine-in", "Takeaway")


def deduplicate_orders(df: pd.DataFrame) -> tuple[pd.DataFrame, dict[str, int]]:
    """Remove duplicate order_id rows and report before/after counts."""
    found = int(df.duplicated(subset=["order_id"]).sum())
    cleaned = df.drop_duplicates(subset=["order_id"], keep="first").copy()
    remaining = int(cleaned.duplicated(subset=["order_id"]).sum())
    return cleaned, {"found": found, "remaining": remaining}


def standardize_service_type(df: pd.DataFrame) -> tuple[pd.DataFrame, dict[str, int]]:
    """Standardize service_type values to exact Dine-in or Takeaway."""
    found = int((~df["service_type"].isin(VALID_SERVICE_TYPES)).sum())
    norm = df["service_type"].fillna("").astype(str).str.lower().str.replace(r"[\s_-]+", "", regex=True)
    fallback = df["service_type"].fillna("").astype(str).str.strip()
    df["service_type"] = np.where(
        norm.str.contains("dine"), "Dine-in",
        np.where(norm.str.contains("take"), "Takeaway", fallback),
    )
    remaining = int((~df["service_type"].isin(VALID_SERVICE_TYPES)).sum())
    return df, {"found": found, "remaining": remaining}


def parse_order_dates(df: pd.DataFrame) -> pd.DataFrame:
    """Parse order_datetime and add order_date, order_hour, and day_of_week."""
    dt = pd.to_datetime(df["order_datetime"], format="mixed")
    df["order_datetime"] = dt.dt.strftime("%Y-%m-%d %H:%M:%S")
    df["order_date"] = dt.dt.strftime("%Y-%m-%d")
    df["order_hour"] = dt.dt.hour.astype(int)
    df["day_of_week"] = dt.dt.day_name()
    return df


def clean_prep_minutes(df: pd.DataFrame) -> tuple[pd.DataFrame, dict[str, dict[str, int]]]:
    """Replace prep_minutes outliers and impute missing values via group median."""
    prep = pd.to_numeric(df["prep_minutes"], errors="coerce")
    missing_found = int(prep.isna().sum())
    outlier_mask = (prep < MIN_PREP_MIN) | (prep > MAX_PREP_MIN)
    outlier_found = int(outlier_mask.sum())
    prep = prep.mask(outlier_mask, np.nan)
    group_med = prep.groupby([df["branch_id"], df["order_hour"]]).transform("median")
    prep = prep.fillna(group_med).fillna(prep.median()).round(1)
    df["prep_minutes"] = prep
    outlier_rem = int(((prep < MIN_PREP_MIN) | (prep > MAX_PREP_MIN)).sum())
    issues = {
        "prep_outliers": {"found": outlier_found, "remaining": outlier_rem},
        "missing_prep_minutes": {"found": missing_found, "remaining": int(prep.isna().sum())},
    }
    return df, issues


def enrich_menus(menus: pd.DataFrame) -> pd.DataFrame:
    """Add gross margin_pct derived column to menus."""
    out = menus.copy()
    out["margin_pct"] = ((out["selling_price"] - out["food_cost"]) / out["selling_price"] * 100).round(2)
    return out


def enrich_orders(orders: pd.DataFrame, menus: pd.DataFrame) -> pd.DataFrame:
    """Add financial and operational derived columns to cleaned orders."""
    merged = orders.merge(menus[["menu_id", "selling_price", "food_cost"]], on="menu_id", how="left")
    merged["revenue"] = merged["quantity"] * merged["selling_price"]
    merged["food_cost_total"] = merged["quantity"] * merged["food_cost"]
    merged["gross_profit"] = merged["revenue"] - merged["food_cost_total"]
    merged["is_peak"] = merged["order_hour"].isin(PEAK_HOURS)
    merged["is_delayed"] = merged["prep_minutes"] > SLA_STD_MIN
    return merged.drop(columns=["selling_price", "food_cost"])


def clean_all() -> dict[str, dict[str, int]]:
    """Run full cleaning pipeline from RAW_DIR to CLEAN_DIR and return issue counts."""
    CLEAN_DIR.mkdir(parents=True, exist_ok=True)
    branches = pd.read_csv(RAW_DIR / "branches.csv")
    menus = enrich_menus(pd.read_csv(RAW_DIR / "menus.csv"))
    tables = pd.read_csv(RAW_DIR / "tables.csv")
    orders = pd.read_csv(RAW_DIR / "orders.csv")
    orders, dup_info = deduplicate_orders(orders)
    orders, svc_info = standardize_service_type(orders)
    orders = parse_order_dates(orders)
    orders, prep_info = clean_prep_minutes(orders)
    orders = enrich_orders(orders, menus)
    for name, frame in [("branches", branches), ("menus", menus), ("tables", tables), ("orders", orders)]:
        frame.to_csv(CLEAN_DIR / f"{name}.csv", index=False)
    return {"duplicate_orders": dup_info, "inconsistent_service_type": svc_info, **prep_info}
