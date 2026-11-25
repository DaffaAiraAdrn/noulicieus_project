"""Chart generation engine producing all nine Noulicieus visual artifacts."""

import matplotlib
matplotlib.use("Agg")
import matplotlib.dates as mdates
import matplotlib.pyplot as plt
from matplotlib.colors import LinearSegmentedColormap
from matplotlib.ticker import FuncFormatter
import pandas as pd
import plotly.express as px
import seaborn as sns
from wordcloud import WordCloud
from src.config import (
    BRAND_COLORS, CLEAN_DIR, FIG_DIR, FIG_DPI, MAP_CENTER, MAP_ZOOM, MIN_MENU_MARGIN_PCT, SEED, SLA_STD_MIN,
)

FIG_SIZE: tuple[float, float] = (9.0, 4.8)
MILLION, PCT_SCALE = 1_000_000.0, 100.0
PALETTE_SEQ: list[str] = [BRAND_COLORS[k] for k in ("primary", "bronze", "success", "gold", "danger")]
ID_STOPWORDS: set[str] = set("yang dan di ke dari ini itu dengan untuk pada adalah juga tidak tapi sangat sekali bisa ada sudah saya kami nya saja lebih agak banget ya jadi karena kalau saat lagi masih".split())

def style_axes(ax: plt.Axes, title: str, xlabel: str, ylabel: str) -> None:
    """Apply unified Noulicieus styling and remove non-data chart junk."""
    ax.set_facecolor(BRAND_COLORS["bg"])
    ax.spines[["top", "right"]].set_visible(False)
    ax.set_title(title, fontsize=12, fontweight="bold", color=BRAND_COLORS["dark"], pad=10, loc="left")
    ax.set_xlabel(xlabel, fontsize=10, color=BRAND_COLORS["dark"])
    ax.set_ylabel(ylabel, fontsize=10, color=BRAND_COLORS["dark"])
    ax.tick_params(colors=BRAND_COLORS["dark"], labelsize=9)
    ax.grid(True, linestyle="--", alpha=0.22, color=BRAND_COLORS["dark"])
    ax.set_axisbelow(True)

def save_fig(fig: plt.Figure, filename: str) -> str:
    """Save a Matplotlib figure to FIG_DIR at FIG_DPI and return its path."""
    FIG_DIR.mkdir(parents=True, exist_ok=True)
    path = FIG_DIR / filename
    fig.tight_layout()
    fig.savefig(path, dpi=FIG_DPI, bbox_inches="tight", facecolor=BRAND_COLORS["bg"])
    plt.close(fig)
    return str(path)

def _category_palette(series: pd.Series) -> dict[str, str]:
    """Build deterministic brand color mapping for distinct category values."""
    return {k: PALETTE_SEQ[i % len(PALETTE_SEQ)] for i, k in enumerate(sorted(series.dropna().unique()))}

def load_clean_tables() -> tuple[pd.DataFrame, pd.DataFrame, pd.DataFrame]:
    """Load cleaned branches, menus, and orders datasets from CLEAN_DIR."""
    branches, menus = pd.read_csv(CLEAN_DIR / "branches.csv"), pd.read_csv(CLEAN_DIR / "menus.csv")
    return branches, menus, pd.read_csv(CLEAN_DIR / "orders.csv", parse_dates=["order_date"])

def plot_daily_trend(orders: pd.DataFrame) -> str:
    """Render dual-axis daily revenue and order volume trend line chart."""
    daily = orders.groupby("order_date", as_index=False).agg(rev=("revenue", "sum"), cnt=("order_id", "count"))
    fig, ax1 = plt.subplots(figsize=FIG_SIZE)
    l1 = ax1.plot(daily["order_date"], daily["rev"] / MILLION, color=BRAND_COLORS["primary"], marker="o", ms=4, lw=2, label="Pendapatan (Juta Rp)")
    style_axes(ax1, "Tren Pendapatan & Volume Pesanan Harian", "Tanggal", "Pendapatan (Juta Rp)")
    ax1.xaxis.set_major_formatter(mdates.DateFormatter("%d %b"))
    ax1.yaxis.label.set_color(BRAND_COLORS["primary"])
    ax1.tick_params(axis="y", colors=BRAND_COLORS["primary"])
    ax2 = ax1.twinx()
    l2 = ax2.plot(daily["order_date"], daily["cnt"], color=BRAND_COLORS["bronze"], ls="--", marker="s", ms=3.5, lw=1.8, label="Jumlah Pesanan")
    ax2.spines["top"].set_visible(False)
    ax2.spines["right"].set_color(BRAND_COLORS["bronze"])
    ax2.set_ylabel("Jumlah Pesanan", fontsize=10, color=BRAND_COLORS["bronze"])
    ax2.tick_params(axis="y", colors=BRAND_COLORS["bronze"], labelsize=9)
    ax1.legend(l1 + l2, [ln.get_label() for ln in l1 + l2], frameon=False, loc="upper left")
    fig.autofmt_xdate(rotation=30)
    return save_fig(fig, "v01_daily_trend.png")

def plot_menu_margin(menus: pd.DataFrame) -> str:
    """Render ascending horizontal bar chart of menu margin percentages."""
    df = menus.sort_values("margin_pct", ascending=True)
    colors = [BRAND_COLORS["danger"] if v < MIN_MENU_MARGIN_PCT else BRAND_COLORS["primary"] for v in df["margin_pct"]]
    fig, ax = plt.subplots(figsize=(FIG_SIZE[0], 5.4))
    bars = ax.barh(df["menu_name"], df["margin_pct"], color=colors, height=0.68)
    ax.axvline(MIN_MENU_MARGIN_PCT, color=BRAND_COLORS["warning"], ls="--", lw=1.6, label=f"Batas Minimum ({MIN_MENU_MARGIN_PCT:.0f}%)")
    ax.bar_label(bars, fmt="%.1f%%", padding=4, fontsize=8, color=BRAND_COLORS["dark"])
    style_axes(ax, "Margin Keuntungan per Menu", "Margin (%)", "Nama Menu")
    ax.set_xlim(right=max(df["margin_pct"].max(), MIN_MENU_MARGIN_PCT) * 1.15)
    ax.legend(frameon=False, loc="lower right")
    return save_fig(fig, "v02_menu_margin.png")

def plot_prep_distribution(orders: pd.DataFrame) -> str:
    """Render preparation time histogram with KDE and SLA threshold line."""
    fig, ax = plt.subplots(figsize=FIG_SIZE)
    sns.histplot(data=orders, x="prep_minutes", kde=True, color=BRAND_COLORS["primary"], alpha=0.55, edgecolor=BRAND_COLORS["bg"], ax=ax)
    ax.axvline(SLA_STD_MIN, color=BRAND_COLORS["danger"], ls="--", lw=1.8, label=f"Target SLA ({SLA_STD_MIN:.0f} Menit)")
    style_axes(ax, "Distribusi Waktu Penyajian Pesanan", "Waktu Penyajian (Menit)", "Jumlah Pesanan")
    ax.legend(frameon=False)
    return save_fig(fig, "v03_prep_distribution.png")

def plot_menu_volume_vs_margin(menus: pd.DataFrame, orders: pd.DataFrame) -> str:
    """Render scatter plot of menu quantity sold against margin percentage."""
    sold = orders.groupby("menu_id", as_index=False)["quantity"].sum()
    df = menus.merge(sold, on="menu_id", how="left").fillna({"quantity": 0})
    fig, ax = plt.subplots(figsize=FIG_SIZE)
    sns.scatterplot(data=df, x="quantity", y="margin_pct", hue="category", palette=_category_palette(df["category"]), s=90, edgecolor=BRAND_COLORS["dark"], alpha=0.9, ax=ax)
    ax.axhline(MIN_MENU_MARGIN_PCT, color=BRAND_COLORS["danger"], ls="--", lw=1.5, label=f"Batas Margin ({MIN_MENU_MARGIN_PCT:.0f}%)")
    for _, row in df[df["margin_pct"] < MIN_MENU_MARGIN_PCT].iterrows():
        ax.annotate(row["menu_name"], (row["quantity"], row["margin_pct"]), xytext=(5, 4), textcoords="offset points", fontsize=8, color=BRAND_COLORS["danger"])
    style_axes(ax, "Volume Penjualan vs Margin per Menu", "Total Kuantitas Terjual", "Margin (%)")
    ax.legend(title="Kategori", frameon=False, loc="best")
    return save_fig(fig, "v04_menu_volume_vs_margin.png")

def plot_branch_prep_boxplot(branches: pd.DataFrame, orders: pd.DataFrame) -> str:
    """Render boxplot comparing preparation minutes across branches with SLA line."""
    df = orders.merge(branches[["branch_id", "branch_name"]], on="branch_id", how="left")
    fig, ax = plt.subplots(figsize=FIG_SIZE)
    sns.boxplot(data=df, x="branch_name", y="prep_minutes", hue="branch_name", palette=_category_palette(df["branch_name"]), legend=False, width=0.48, ax=ax)
    ax.axhline(SLA_STD_MIN, color=BRAND_COLORS["danger"], ls="--", lw=1.6, label=f"Target SLA ({SLA_STD_MIN:.0f} Menit)")
    style_axes(ax, "Perbandingan Waktu Penyajian Antar Cabang", "Cabang", "Waktu Penyajian (Menit)")
    ax.legend(frameon=False, loc="upper right")
    return save_fig(fig, "v05_branch_prep_boxplot.png")

def plot_channel_spend_boxplot(orders: pd.DataFrame) -> str:
    """Render boxplot comparing order revenue between Dine-in and Takeaway."""
    fig, ax = plt.subplots(figsize=FIG_SIZE)
    sns.boxplot(data=orders, x="service_type", y="revenue", hue="service_type", palette=_category_palette(orders["service_type"]), legend=False, width=0.48, ax=ax)
    ax.yaxis.set_major_formatter(FuncFormatter(lambda val, _: f"Rp {val:,.0f}"))
    style_axes(ax, "Perbandingan Nilai Transaksi per Layanan", "Tipe Layanan", "Pendapatan per Pesanan (Rp)")
    return save_fig(fig, "v06_channel_spend_boxplot.png")

def plot_rating_participation(branches: pd.DataFrame, orders: pd.DataFrame) -> str:
    """Render stacked bar chart of rated versus unrated orders per branch."""
    df = orders.merge(branches[["branch_id", "branch_name"]], on="branch_id", how="left")
    groups = [(n, g["rating"]) for n, g in df.groupby("branch_name")] + [("Keseluruhan", df["rating"])]
    labels, rated, unrated = zip(*[(n, s.notna().mean() * PCT_SCALE, s.isna().mean() * PCT_SCALE) for n, s in groups])
    fig, ax = plt.subplots(figsize=FIG_SIZE)
    b1 = ax.bar(labels, rated, color=BRAND_COLORS["primary"], width=0.5, label="Sudah Dinilai")
    b2 = ax.bar(labels, unrated, bottom=rated, color=BRAND_COLORS["gold"], width=0.5, label="Belum Dinilai")
    ax.bar_label(b1, fmt="%.1f%%", label_type="center", color="white", fontweight="bold", fontsize=9)
    ax.bar_label(b2, fmt="%.1f%%", label_type="center", color=BRAND_COLORS["dark"], fontweight="bold", fontsize=9)
    style_axes(ax, "Partisipasi Rating Pelanggan per Cabang", "Cabang", "Persentase Pesanan (%)")
    ax.set_ylim(0, PCT_SCALE * 1.12)
    ax.legend(frameon=False, loc="upper right", ncol=2)
    return save_fig(fig, "v07_rating_participation.png")

def plot_branch_map(branches: pd.DataFrame, orders: pd.DataFrame) -> str:
    """Render interactive Plotly map of branches sized by revenue and delay rate."""
    agg = orders.groupby("branch_id", as_index=False).agg(
        total_revenue=("revenue", "sum"), total_orders=("order_id", "count"), avg_prep=("prep_minutes", "mean"),
        delayed_pct=("is_delayed", lambda s: s.astype(float).mean() * PCT_SCALE), avg_rating=("rating", "mean"),
    )
    df = branches.merge(agg, on="branch_id", how="left").fillna({"total_revenue": 0.0, "delayed_pct": 0.0})
    fig = px.scatter_map(
        df, lat="latitude", lon="longitude", size="total_revenue", color="delayed_pct", hover_name="branch_name", text="city",
        size_max=34, map_style="carto-voyager", center={"lat": MAP_CENTER[0], "lon": MAP_CENTER[1]}, zoom=MAP_ZOOM,
        hover_data={"city": True, "total_orders": True, "total_revenue": ":,.0f", "avg_prep": ":.1f", "delayed_pct": ":.1f", "avg_rating": ":.2f", "latitude": False, "longitude": False},
        labels={"city": "Kota", "total_orders": "Pesanan", "total_revenue": "Pendapatan (Rp)", "avg_prep": "Rata-rata Saji (Menit)", "delayed_pct": "Keterlambatan (%)", "avg_rating": "Rata-rata Rating"},
        color_continuous_scale=[BRAND_COLORS["success"], BRAND_COLORS["warning"], BRAND_COLORS["danger"]],
        title="Sebaran Cabang Noulicieus: Pendapatan & Keterlambatan",
    )
    fig.update_layout(margin={"r": 16, "t": 48, "l": 16, "b": 16}, paper_bgcolor=BRAND_COLORS["bg"])
    FIG_DIR.mkdir(parents=True, exist_ok=True)
    path = FIG_DIR / "v08_branch_map.html"
    fig.update_traces(textposition="middle center", textfont={"color": "black", "size": 11})
    fig.write_html(str(path), include_plotlyjs="cdn")
    return str(path)

def plot_review_wordcloud(orders: pd.DataFrame) -> str:
    """Render review word cloud excluding Indonesian stopwords in brand tones."""
    text = " ".join(orders["review_text"].dropna().astype(str)) or "noulicieus"
    cmap = LinearSegmentedColormap.from_list("noulicieus", [BRAND_COLORS["primary"], BRAND_COLORS["bronze"], BRAND_COLORS["dark"]])
    wc = WordCloud(width=900, height=480, background_color=BRAND_COLORS["bg"], stopwords=ID_STOPWORDS, colormap=cmap, random_state=SEED, max_words=80).generate(text)
    fig, ax = plt.subplots(figsize=FIG_SIZE)
    ax.imshow(wc, interpolation="bilinear")
    style_axes(ax, "Kata Kunci Ulasan Pelanggan", "", "")
    ax.axis("off")
    return save_fig(fig, "v09_review_wordcloud.png")

def generate_all_charts() -> list[str]:
    """Generate all nine Noulicieus visual artifacts and return their output paths."""
    branches, menus, orders = load_clean_tables()
    return [
        plot_daily_trend(orders), plot_menu_margin(menus), plot_prep_distribution(orders),
        plot_menu_volume_vs_margin(menus, orders), plot_branch_prep_boxplot(branches, orders),
        plot_channel_spend_boxplot(orders), plot_rating_participation(branches, orders),
        plot_branch_map(branches, orders), plot_review_wordcloud(orders),
    ]
