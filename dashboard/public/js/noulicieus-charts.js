window.NOULICIEUS = {
    fontFamily: "'Montserrat', system-ui, sans-serif",
    colors: {
        primary: '#4A235A',
        dark: '#1B1624',
        gold: '#D4A87E',
        bronze: '#8B5A2B',
        neutral: '#4A4356',
        canvas: '#FAF8FC',
        bg: '#FFFFFF',
        success: '#1E7B4C',
        warning: '#9A6700',
        danger: '#B42318',
    },
    config: { responsive: true, displayModeBar: false },
};

function normalizeAxis(axis) {
    if (!axis) return { automargin: true, tickfont: { size: 12 } };
    const baseTitleFont = { size: 14, weight: 600 };
    const titleObj = typeof axis.title === 'string'
        ? { text: axis.title, standoff: 16, font: baseTitleFont }
        : axis.title
            ? {
                standoff: 16,
                ...axis.title,
                font: { ...baseTitleFont, ...(axis.title.font || {}) },
            }
            : undefined;

    return {
        automargin: true,
        ...axis,
        tickfont: { size: 12, ...(axis.tickfont || {}) },
        ...(titleObj ? { title: titleObj } : {}),
    };
}

function renderChart(elementId, traces, layout = {}) {
    const defaultRight = layout.yaxis2 ? 84 : 44;
    const finalLayout = {
        ...layout,
        paper_bgcolor: NOULICIEUS.colors.bg,
        plot_bgcolor: NOULICIEUS.colors.bg,
        font: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 13 },
        margin: { l: 84, r: defaultRight, t: 36, b: 60, ...(layout.margin || {}) },
        hoverlabel: {
            bgcolor: NOULICIEUS.colors.dark,
            font: { family: NOULICIEUS.fontFamily, color: '#FFFFFF', size: 13 },
            namelength: -1,
            ...(layout.hoverlabel || {}),
        },
        xaxis: normalizeAxis(layout.xaxis),
        yaxis: normalizeAxis(layout.yaxis),
        ...(layout.yaxis2 ? { yaxis2: normalizeAxis(layout.yaxis2) } : {}),
    };

    const draw = () => {
        const container = document.getElementById(elementId);
        if (!container) return;
        if (typeof window.Plotly === 'undefined') {
            container.innerHTML = '<div class="chart-load-error" role="alert"><i class="bi bi-wifi-off me-2" aria-hidden="true"></i>Gagal memuat pustaka grafik interaktif. Periksa koneksi jaringan Anda lalu muat ulang halaman.</div>';
            return;
        }
        Plotly.newPlot(elementId, traces, finalLayout, NOULICIEUS.config);
    };
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(draw);
    } else {
        draw();
    }
}

function renderBranchMap(elementId, branches) {
    const maxRev = Math.max(...branches.map((b) => b.revenue), 1);
    const trace = {
        type: 'scattermap',
        mode: 'markers+text',
        lat: branches.map((b) => b.lat),
        lon: branches.map((b) => b.lon),
        text: branches.map((b) => b.city),
        textposition: 'middle center',
        textfont: { family: NOULICIEUS.fontFamily, color: '#FFFFFF', size: 12 },
        customdata: branches.map((b) => [
            b.branch_name,
            b.orders,
            'Rp ' + Math.round(b.revenue).toLocaleString('id-ID'),
            b.avg_prep,
            b.delayed_pct,
        ]),
        hovertemplate: '<b>%{customdata[0]}</b><br>Pesanan: %{customdata[1]}<br>Pendapatan: %{customdata[2]}<br>Rata-rata Saji: %{customdata[3]} mnt<br>Keterlambatan: %{customdata[4]}%<extra></extra>',
        marker: {
            size: branches.map((b) => 42 + (b.revenue / maxRev) * 26),
            color: branches.map((b) => b.delayed_pct),
            cmin: 0,
            cmax: 25,
            colorscale: [[0, NOULICIEUS.colors.success], [0.5, NOULICIEUS.colors.warning], [1, NOULICIEUS.colors.danger]],
            colorbar: { title: { text: 'Telat (%)', font: { size: 13 } }, thickness: 14, tickfont: { size: 12 } },
        },
    };

    const layout = {
        font: { family: NOULICIEUS.fontFamily, size: 13 },
        margin: { l: 0, r: 0, t: 10, b: 0 },
        map: {
            style: 'carto-voyager',
            center: { lat: -0.6263, lon: 100.3618 },
            zoom: 7.2,
        },
    };

    const draw = () => {
        const container = document.getElementById(elementId);
        if (!container) return;
        if (typeof window.Plotly === 'undefined') {
            container.innerHTML = '<div class="chart-load-error" role="alert"><i class="bi bi-wifi-off me-2" aria-hidden="true"></i>Gagal memuat peta cabang interaktif. Periksa koneksi jaringan Anda lalu muat ulang halaman.</div>';
            return;
        }
        Plotly.newPlot(elementId, [trace], layout, NOULICIEUS.config);
    };
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(draw);
    } else {
        draw();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-filter-form]').forEach((filterForm) => {
        filterForm.addEventListener('submit', () => {
            const submitButton = filterForm.querySelector('[data-filter-submit]');
            if (submitButton && !submitButton.disabled) {
                submitButton.disabled = true;
                submitButton.setAttribute('aria-busy', 'true');
                submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memuat...';
            }
        });

        const resetLink = filterForm.querySelector('[data-filter-reset]');
        if (resetLink) {
            resetLink.addEventListener('click', () => {
                resetLink.classList.add('disabled');
                resetLink.setAttribute('aria-busy', 'true');
                resetLink.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mereset...';
            });
        }
    });
});