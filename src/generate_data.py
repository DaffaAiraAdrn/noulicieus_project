"""Synthetic raw data generator for the Noulicieus restaurant dashboard."""

import numpy as np
import pandas as pd

from src.config import (
    CLOSE_HOUR, MIN_PREP_MIN, NUM_DAYS, NUM_ORDERS, OPEN_HOUR, PEAK_HOURS, RAW_DIR, SEED, SLA_STD_MIN, START_DATE)

POS_REVIEWS: tuple[str, ...] = (
    "Rasa wagyu steak luar biasa, suasana elegan dan pelayanan cepat.",
    "Truffle risotto lembut dan segar, harga sepadan kualitas premium.",
    "Matcha ceremonial autentik, waktu tunggu cepat dan staf ramah.",
)
NEG_REVIEWS: tuple[str, ...] = (
    "Waktu tunggu terlalu lambat saat jam makan siang, agak kecewa.",
    "Pelayanan lambat padahal harga premium, steak datang kurang hangat.",
    "Suasana elegan namun risotto dan matcha disajikan sangat lambat.",
)
OUTLIER_PREPS: tuple[float, ...] = (-3.0, 150.0, 0.5, 120.0, -5.0)
DIRTY_SVC: dict[str, tuple[str, ...]] = {"Dine-in": ("dine in", "DINE-IN"), "Takeaway": ("take away", "TAKEAWAY")}


def build_branches() -> pd.DataFrame:
    """Create the two West Sumatra branch master records."""
    return pd.DataFrame([
        ("BR-PDG", "Noulicieus Padang", "Padang", -0.9471, 100.3543),
        ("BR-BKT", "Noulicieus Bukittinggi", "Bukittinggi", -0.3056, 100.3692),
    ], columns=["branch_id", "branch_name", "city", "latitude", "longitude"])


def build_menus() -> pd.DataFrame:
    """Create 12 fine-dining menus with 2 low-margin (<20%) and 3 low-stock items."""
    return pd.DataFrame([
        ("MN-01", "Wagyu Striploin Steak", "Main Course", 245000, 209000, 8),
        ("MN-02", "Pan-Seared Salmon", "Main Course", 165000, 136000, 12),
        ("MN-03", "Truffle Mushroom Risotto", "Main Course", 125000, 72000, 28),
        ("MN-04", "Duck Confit Herb Jus", "Main Course", 145000, 88000, 32),
        ("MN-05", "Seared Scallop Carpaccio", "Appetizer", 95000, 58000, 14),
        ("MN-06", "Crispy Calamari Aioli", "Appetizer", 75000, 39000, 40),
        ("MN-07", "Burrata Heirloom Salad", "Appetizer", 85000, 46000, 35),
        ("MN-08", "Valrhona Lava Cake", "Dessert", 68000, 29000, 26),
        ("MN-09", "Vanilla Creme Brulee", "Dessert", 62000, 24000, 30),
        ("MN-10", "Yuzu Matcha Ceremonial", "Trendy Beverages", 55000, 18000, 45),
        ("MN-11", "Rosemary Cold Brew", "Trendy Beverages", 52000, 17000, 50),
        ("MN-12", "Lychee Rose Sparkling", "Trendy Beverages", 48000, 16000, 42),
    ], columns=["menu_id", "menu_name", "category", "selling_price", "food_cost", "stock_qty"])


def build_tables(rng: np.random.Generator) -> pd.DataFrame:
    """Create 20 dining tables (10 per branch) with zone, capacity, and status."""
    zones, caps, statuses = ("Main Dining", "Indoor VIP", "Garden Terrace", "Window Lounge"), (2, 4, 4, 6, 8), ("Occupied", "Available", "Reserved")
    rows = [
        (f"TB-{code}-{i:02d}", bid, zones[i % 4], caps[i % 5], str(rng.choice(statuses, p=p)))
        for bid, code, p in (("BR-PDG", "PDG", [0.5, 0.3, 0.2]), ("BR-BKT", "BKT", [0.3, 0.5, 0.2])) for i in range(1, 11)
    ]
    return pd.DataFrame(rows, columns=["table_id", "branch_id", "zone", "capacity", "status"])


def _sample_timestamps(rng: np.random.Generator) -> pd.DatetimeIndex:
    """Sample sorted order timestamps across the month with lunch peak weighting."""
    hours = np.arange(OPEN_HOUR, CLOSE_HOUR)
    weights = np.where(np.isin(hours, PEAK_HOURS), 3.2, 1.0)
    days = pd.to_timedelta(rng.integers(0, NUM_DAYS, NUM_ORDERS), unit="D")
    hrs = pd.to_timedelta(rng.choice(hours, NUM_ORDERS, p=weights / weights.sum()), unit="h")
    secs = pd.to_timedelta(rng.integers(0, 3600, NUM_ORDERS), unit="s")
    return pd.DatetimeIndex(pd.Timestamp(START_DATE) + days + hrs + secs).sort_values()


def _sample_prep_minutes(rng: np.random.Generator, branch_id: str, hour: int) -> float:
    """Generate realistic kitchen prep minutes by branch and lunch peak."""
    is_pdg, is_peak = branch_id == "BR-PDG", hour in PEAK_HOURS
    mean, std = ((15.1, 2.7) if is_peak else (10.6, 2.4)) if is_pdg else ((11.5, 2.0) if is_peak else (8.5, 1.6))
    return round(float(np.clip(rng.normal(mean, std), MIN_PREP_MIN + 1.0, 23.5)), 1)


def _sample_feedback(rng: np.random.Generator, prep_min: float) -> tuple[float, str | None]:
    """Generate optional customer rating (40% response) and Indonesian review text."""
    if rng.random() > 0.40:
        return np.nan, None
    probs = [0.22, 0.38, 0.28, 0.09, 0.03] if prep_min > SLA_STD_MIN else [0.01, 0.03, 0.10, 0.36, 0.50]
    rating = int(rng.choice([1, 2, 3, 4, 5], p=probs))
    return float(rating), str(rng.choice(POS_REVIEWS if rating >= 4 else NEG_REVIEWS))


def build_orders(rng: np.random.Generator, menus: pd.DataFrame, tables: pd.DataFrame) -> pd.DataFrame:
    """Simulate clean orders with branch, lunch-peak, and service-type patterns."""
    tbl_map, menu_ids = tables.groupby("branch_id")["table_id"].apply(list).to_dict(), menus["menu_id"].tolist()
    dine_w = np.where(menus["category"].isin(["Main Course", "Appetizer"]), 3.5, 1.0)
    take_w = np.where(menus["category"].isin(["Trendy Beverages", "Dessert"]), 3.5, 1.0)
    rows = []
    for idx, ts in enumerate(_sample_timestamps(rng), start=1):
        branch, svc = str(rng.choice(["BR-PDG", "BR-BKT"], p=[0.58, 0.42])), str(rng.choice(["Dine-in", "Takeaway"], p=[0.62, 0.38]))
        is_dine = svc == "Dine-in"
        w = dine_w if is_dine else take_w
        menu_id, table_id = str(rng.choice(menu_ids, p=w / w.sum())), (str(rng.choice(tbl_map[branch])) if is_dine else None)
        qty = int(rng.choice([1, 2, 3, 4], p=[0.22, 0.40, 0.26, 0.12])) if is_dine else int(rng.choice([1, 2], p=[0.65, 0.35]))
        prep = _sample_prep_minutes(rng, branch, ts.hour)
        rating, review = _sample_feedback(rng, prep)
        rows.append((f"ORD-{idx:04d}", branch, menu_id, table_id, ts.strftime("%Y-%m-%d %H:%M:%S"), svc, qty, prep, rating, review))
    cols = ["order_id", "branch_id", "menu_id", "table_id", "order_datetime", "service_type", "quantity", "prep_minutes", "rating", "review_text"]
    return pd.DataFrame(rows, columns=cols).astype({"rating": "Int64"})


def inject_order_flaws(df: pd.DataFrame, rng: np.random.Generator) -> pd.DataFrame:
    """Inject trackable duplicates, missing prep times, outliers, and casing flaws."""
    dirty = df.copy()
    picked = rng.choice(len(dirty), size=35, replace=False)
    miss_idx, out_idx, case_idx, dup_idx = picked[:10], picked[10:15], picked[15:25], picked[25:35]
    dirty.loc[miss_idx, "prep_minutes"] = np.nan
    dirty.loc[out_idx, "prep_minutes"] = OUTLIER_PREPS
    for idx in case_idx:
        dirty.at[idx, "service_type"] = str(rng.choice(DIRTY_SVC[str(dirty.at[idx, "service_type"])]))
    return pd.concat([dirty, dirty.iloc[dup_idx]], ignore_index=True)


def generate_all() -> None:
    """Generate all four raw Noulicieus CSV tables into RAW_DIR."""
    RAW_DIR.mkdir(parents=True, exist_ok=True)
    rng = np.random.default_rng(SEED)
    branches, menus, tables = build_branches(), build_menus(), build_tables(rng)
    orders = inject_order_flaws(build_orders(rng, menus, tables), rng)
    for name, frame in (("branches", branches), ("menus", menus), ("tables", tables), ("orders", orders)):
        frame.to_csv(RAW_DIR / f"{name}.csv", index=False)


if __name__ == "__main__":
    generate_all()
