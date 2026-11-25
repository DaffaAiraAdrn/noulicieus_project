"""Compute business KPIs, rule evaluations, and price elasticity projection."""

import pandas as pd

from src.config import (
    CLEAN_DIR, LOW_STOCK_THRESHOLD, MIN_MENU_MARGIN_PCT, OPEX_RATIO,
    PRICE_ELASTICITY, PRICE_HIKE_PCT, SLA_MAX_MIN, SLA_STD_MIN,
    TARGET_NET_MARGIN_PCT, TARGET_ONTIME_PCT, TARGET_SLA20_PCT,
)


def load_clean_tables() -> dict[str, pd.DataFrame]:
    """Load cleaned CSV tables from CLEAN_DIR."""
    return {name: pd.read_csv(CLEAN_DIR / f"{name}.csv") for name in ("menus", "orders", "branches", "tables")}


def compute_kpis(orders: pd.DataFrame) -> dict[str, float | int]:
    """Calculate core operational, financial, and customer rating KPIs."""
    total_orders = int(len(orders))
    total_rev = float(orders["revenue"].sum())
    total_gross = float(orders["gross_profit"].sum())
    net_profit = total_gross - total_rev * OPEX_RATIO
    rating_col = "rating" if "rating" in orders.columns else "customer_rating"
    rated = pd.to_numeric(orders[rating_col], errors="coerce").dropna()
    return {
        "total_revenue": round(total_rev, 2),
        "total_orders": total_orders,
        "avg_order_value": round(total_rev / total_orders, 2) if total_orders else 0.0,
        "avg_prep_min": round(float(orders["prep_minutes"].mean()), 2) if total_orders else 0.0,
        "on_time_rate_pct": round(float((orders["prep_minutes"] <= SLA_STD_MIN).mean() * 100), 2) if total_orders else 0.0,
        "within_20_rate_pct": round(float((orders["prep_minutes"] <= SLA_MAX_MIN).mean() * 100), 2) if total_orders else 0.0,
        "gross_margin_pct": round(total_gross / total_rev * 100, 2) if total_rev else 0.0,
        "net_margin_pct": round(net_profit / total_rev * 100, 2) if total_rev else 0.0,
        "rating_rate_pct": round(len(rated) / total_orders * 100, 2) if total_orders else 0.0,
        "avg_rating": round(float(rated.mean()), 2) if len(rated) else 0.0,
    }


def evaluate_rules(kpis: dict[str, float | int], menus: pd.DataFrame) -> list[dict[str, str | bool]]:
    """Evaluate the five business health rules against configured targets."""
    low_margin = menus.loc[menus["margin_pct"] < MIN_MENU_MARGIN_PCT, "menu_name"].tolist()
    low_stock = menus.loc[menus["stock_qty"] <= LOW_STOCK_THRESHOLD, "menu_name"].tolist()
    margin_txt = f"{len(low_margin)} ({', '.join(low_margin)})" if low_margin else "0 menus"
    stock_txt = f"{len(low_stock)} ({', '.join(low_stock)})" if low_stock else "0 menus"
    return [
        {"rule": f"Standard Prep SLA <= {SLA_STD_MIN:g}m", "target": f"> {TARGET_ONTIME_PCT:g}%",
         "actual": f"{kpis['on_time_rate_pct']:.2f}%", "passed": bool(kpis["on_time_rate_pct"] > TARGET_ONTIME_PCT)},
        {"rule": f"Menu Margin >= {MIN_MENU_MARGIN_PCT:g}%", "target": "0 menus",
         "actual": margin_txt, "passed": len(low_margin) == 0},
        {"rule": f"Max Prep Tolerance <= {SLA_MAX_MIN:g}m", "target": f">= {TARGET_SLA20_PCT:g}%",
         "actual": f"{kpis['within_20_rate_pct']:.2f}%", "passed": bool(kpis["within_20_rate_pct"] >= TARGET_SLA20_PCT)},
        {"rule": f"Critical Stock <= {LOW_STOCK_THRESHOLD}", "target": "0 menus",
         "actual": stock_txt, "passed": len(low_stock) == 0},
        {"rule": f"Net Profit Margin >= {TARGET_NET_MARGIN_PCT:g}%", "target": f">= {TARGET_NET_MARGIN_PCT:g}%",
         "actual": f"{kpis['net_margin_pct']:.2f}%", "passed": bool(kpis["net_margin_pct"] >= TARGET_NET_MARGIN_PCT)},
    ]


def compute_price_projection(orders: pd.DataFrame, menus: pd.DataFrame) -> dict[str, str | int | float]:
    """Project revenue and gross profit impact of a price hike on the top-selling menu."""
    qty_by_menu = orders.groupby("menu_id")["quantity"].sum()
    top_id = qty_by_menu.idxmax()
    row = menus.loc[menus["menu_id"] == top_id].iloc[0]
    curr_price, food_cost = round(float(row["selling_price"]), 2), float(row["food_cost"])
    new_price = round(curr_price * (1 + PRICE_HIKE_PCT), 2)
    curr_qty = int(qty_by_menu.loc[top_id])
    proj_qty = int(round(curr_qty * (1 + PRICE_ELASTICITY * PRICE_HIKE_PCT)))
    curr_rev, proj_rev = round(curr_price * curr_qty, 2), round(new_price * proj_qty, 2)
    curr_prof = round((curr_price - food_cost) * curr_qty, 2)
    proj_prof = round((new_price - food_cost) * proj_qty, 2)
    delta_pct = round((proj_prof - curr_prof) / curr_prof * 100, 2) if curr_prof else 0.0
    menu_id = top_id.item() if hasattr(top_id, "item") else str(top_id)
    return {
        "menu_id": menu_id, "menu_name": str(row["menu_name"]),
        "current_price": curr_price, "new_price": new_price,
        "current_qty": curr_qty, "projected_qty": proj_qty,
        "current_revenue": curr_rev, "projected_revenue": proj_rev,
        "current_profit": curr_prof, "projected_profit": proj_prof,
        "profit_delta_pct": delta_pct,
    }


def compute_all_metrics() -> dict:
    """Compute KPIs, business rules, and price projection from CLEAN_DIR."""
    tables = load_clean_tables()
    kpis = compute_kpis(tables["orders"])
    return {"kpis": kpis, "rules": evaluate_rules(kpis, tables["menus"]),
            "price_projection": compute_price_projection(tables["orders"], tables["menus"])}
