"""End-to-end pipeline runner for the Noulicieus analytics project."""

from typing import Any
from src.generate_data import generate_all
from src.clean_data import clean_all
from src.metrics import compute_all_metrics
from src.charts import generate_all_charts


def _fmt(value: Any) -> str:
    """Format numeric and scalar values cleanly for terminal display."""
    return f"{value:,.2f}" if isinstance(value, float) else (f"{value:,}" if isinstance(value, int) and not isinstance(value, bool) else str(value))


def _print_summary(audit: Any, metrics: dict[str, Any], chart_count: int) -> None:
    """Print audit log, KPIs, rule checks, price projection, and chart count."""
    print("=== NOULICIEUS PIPELINE SUMMARY ===\n[Cleaning Audit]")
    rows = audit.to_dict("records") if hasattr(audit, "to_dict") else audit
    for item in rows.items() if isinstance(rows, dict) else rows:
        issue, val = item if isinstance(item, tuple) else (item.get("issue", "item"), item)
        stat = f"{val.get('found', val.get('before', 0))} -> {val.get('remaining', val.get('after', 0))}" if isinstance(val, dict) else (f"{val[0]} -> {val[1]}" if isinstance(val, (tuple, list)) and len(val) == 2 else str(val))
        print(f"  - {issue}: {stat}")
    print("\n[Baseline KPIs]\n" + "\n".join(f"  - {k}: {_fmt(v)}" for k, v in metrics["kpis"].items()))
    print("\n[Operational Rules]\n" + "\n".join(f"  - [{'PASS' if r['passed'] else 'FAIL'}] {r['rule']}: {_fmt(r['actual'])} (target: {r['target']})" for r in metrics["rules"]))
    proj = metrics["price_projection"].to_dict("records") if hasattr(metrics["price_projection"], "to_dict") else metrics["price_projection"]
    print("\n[+15% Price Projection]\n" + "\n".join(f"  - {k}: {_fmt(v)}" for k, v in (proj.items() if isinstance(proj, dict) else enumerate(proj, 1))) + f"\n\n[Generated Charts] {chart_count}")


def main() -> None:
    """Run data generation, cleaning, metrics, and charting sequentially."""
    generate_all()
    audit = clean_all()
    metrics = compute_all_metrics()
    charts = generate_all_charts()
    _print_summary(audit, metrics, len(charts))


if __name__ == "__main__":
    main()
