"""Central configuration, paths, palette, and thresholds for Noulicieus."""

from pathlib import Path

ROOT_DIR: Path = Path(__file__).resolve().parent.parent
RAW_DIR: Path = ROOT_DIR / "data" / "raw"
CLEAN_DIR: Path = ROOT_DIR / "data" / "clean"
FIG_DIR: Path = ROOT_DIR / "reports" / "figures"
LOGO_PATH: Path = ROOT_DIR / "assets" / "brand_logo.jpg"

SEED: int = 42
START_DATE: str = "2026-10-01"
NUM_DAYS: int = 31
OPEN_HOUR: int = 8
CLOSE_HOUR: int = 18
PEAK_HOURS: tuple[int, ...] = (12, 13)
NUM_ORDERS: int = 650

SLA_STD_MIN: float = 15.0
SLA_MAX_MIN: float = 20.0
MIN_PREP_MIN: float = 2.0
MAX_PREP_MIN: float = 60.0
MIN_MENU_MARGIN_PCT: float = 20.0
TARGET_ONTIME_PCT: float = 90.0
TARGET_SLA20_PCT: float = 95.0
TARGET_NET_MARGIN_PCT: float = 10.0
OPEX_RATIO: float = 0.25
LOW_STOCK_THRESHOLD: int = 15
PRICE_HIKE_PCT: float = 0.15
PRICE_ELASTICITY: float = -0.6
FIG_DPI: int = 180
MAP_CENTER: tuple[float, float] = (-0.626, 100.362)
MAP_ZOOM: float = 7.5

BRAND_COLORS: dict[str, str] = {
    "primary": "#4A235A",
    "dark": "#1B1624",
    "gold": "#D4A87E",
    "bronze": "#8B5A2B",
    "bg": "#FAF8FC",
    "success": "#1E7B4C",
    "warning": "#9A6700",
    "danger": "#B42318",
    "neutral": "#4A4356",
}
