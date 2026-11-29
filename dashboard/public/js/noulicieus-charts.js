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
        cbSafeLow: '#E5C39F',
        cbSafeMid: '#B86E00',
        cbSafeHigh: '#B42318',
    },
    config: { responsive: true, displayModeBar: false },
};

function formatIdNumber(val, decimals = 1) {
    return Number(val || 0).toLocaleString('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
}

function normalizeAxis(axis) {
    if (!axis) return { automargin: true, tickfont: { size: 12 } };
    const baseTitleFont = { size: 13, weight: 600 };
    const titleObj = typeof axis.title === 'string'
        ? { text: axis.title, standoff: 14, font: baseTitleFont }
        : axis.title
            ? {
                standoff: 14,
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
    const defaultRight = layout.yaxis2 ? 80 : 40;
    const mergedLegend = {
        font: {
            family: NOULICIEUS.fontFamily,
            size: 13,
            weight: 700,
            color: NOULICIEUS.colors.dark,
        },
        ...(layout.legend || {}),
        ...(layout.legend && layout.legend.font
            ? { font: { family: NOULICIEUS.fontFamily, size: 13, weight: 700, color: NOULICIEUS.colors.dark, ...layout.legend.font } }
            : {}),
    };

    const finalLayout = {
        separators: ',.',
        ...layout,
        legend: mergedLegend,
        paper_bgcolor: NOULICIEUS.colors.bg,
        plot_bgcolor: NOULICIEUS.colors.bg,
        font: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 12.5 },
        margin: { l: 80, r: defaultRight, t: 32, b: 56, ...(layout.margin || {}) },
        hoverlabel: {
            bgcolor: '#FFFFFF',
            bordercolor: NOULICIEUS.colors.primary,
            font: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 13 },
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
        text: branches.map((b) => `${b.city} (${formatIdNumber(b.delayed_pct, 1)}% telat)`),
        textposition: 'top center',
        textfont: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 12, weight: 700 },
        customdata: branches.map((b) => [
            b.branch_name,
            b.orders,
            'Rp ' + Math.round(b.revenue).toLocaleString('id-ID'),
            formatIdNumber(b.avg_prep, 1),
            formatIdNumber(b.on_time_pct, 2),
            formatIdNumber(b.delayed_pct, 2),
        ]),
        hovertemplate:
            '<b>%{customdata[0]}</b><br>' +
            'Pesanan: <b>%{customdata[1]}</b><br>' +
            'Pendapatan: <b>%{customdata[2]}</b><br>' +
            'Rata-rata Saji: <b>%{customdata[3]} menit</b><br>' +
            'Ketepatan SLA (≤ 15 mnt): <b>%{customdata[4]}%</b><br>' +
            'Terlambat (> 15 mnt): <b>%{customdata[5]}%</b><extra></extra>',
        marker: {
            size: branches.map((b) => 24 + (b.revenue / maxRev) * 14),
            color: branches.map((b) => b.delayed_pct),
            cmin: 0,
            cmax: 25,
            colorscale: [
                [0, NOULICIEUS.colors.cbSafeLow],
                [0.5, NOULICIEUS.colors.cbSafeMid],
                [1, NOULICIEUS.colors.cbSafeHigh],
            ],
            colorbar: {
                title: { text: '<b>Telat (%)</b>', font: { size: 12.5, weight: 700, color: NOULICIEUS.colors.dark } },
                thickness: 14,
                tickfont: { size: 12, weight: 700, color: NOULICIEUS.colors.dark },
            },
        },
    };

    const layout = {
        separators: ',.',
        font: { family: NOULICIEUS.fontFamily, size: 12.5 },
        hoverlabel: {
            bgcolor: '#FFFFFF',
            bordercolor: NOULICIEUS.colors.primary,
            font: { family: NOULICIEUS.fontFamily, color: NOULICIEUS.colors.dark, size: 13 },
            namelength: -1,
        },
        margin: { l: 0, r: 0, t: 6, b: 0 },
        map: {
            style: 'carto-voyager',
            center: { lat: -0.6263, lon: 100.3618 },
            zoom: 6.9,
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
    const sidebar = document.getElementById('filter-sidebar');
    if (sidebar) {
        const setCollapsed = (collapsed) => {
            sidebar.classList.toggle('is-collapsed', collapsed);
            try { localStorage.setItem('nl_sidebar_collapsed', collapsed ? '1' : '0'); } catch (_) {}
            setTimeout(() => window.dispatchEvent(new Event('resize')), 220);
        };
        try {
            if (localStorage.getItem('nl_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
                sidebar.classList.add('is-collapsed');
            }
        } catch (_) {}

        document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => setCollapsed(!sidebar.classList.contains('is-collapsed')));
        });
    }

    const isoToDmy = (iso) => {
        const parts = String(iso || '').split('-');
        return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : iso;
    };

    const dmyToIso = (dmy) => {
        const match = String(dmy || '').trim().match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/);
        if (!match) return null;
        const day = match[1].padStart(2, '0');
        const month = match[2].padStart(2, '0');
        return `${match[3]}-${month}-${day}`;
    };

    const markFormDirty = (filterForm) => {
        if (!filterForm) return;
        const dirtyBanner = filterForm.querySelector('[data-filter-dirty]');
        const serverBanner = filterForm.querySelector('[data-filter-server-msg]');
        if (dirtyBanner) dirtyBanner.classList.remove('d-none');
        if (serverBanner) serverBanner.classList.add('d-none');
    };

    document.querySelectorAll('[data-dmy-group]').forEach((group) => {
        const isoInput = group.querySelector('[data-dmy-iso]');
        const pickerInput = group.querySelector('[data-dmy-picker]');
        const displayInput = group.querySelector('[data-dmy-display]');
        const triggerBtn = group.querySelector('[data-dmy-trigger]');
        const parentForm = group.closest('form[data-filter-form]');

        if (!isoInput || !pickerInput || !displayInput) return;

        if (triggerBtn) {
            triggerBtn.addEventListener('click', () => {
                if (typeof pickerInput.showPicker === 'function') {
                    pickerInput.showPicker();
                } else {
                    displayInput.focus();
                }
            });
        }

        pickerInput.addEventListener('change', () => {
            if (pickerInput.value) {
                isoInput.value = pickerInput.value;
                displayInput.value = isoToDmy(pickerInput.value);
                markFormDirty(parentForm);
            }
        });

        const syncFromText = () => {
            const parsedIso = dmyToIso(displayInput.value);
            if (parsedIso && parsedIso !== isoInput.value) {
                isoInput.value = parsedIso;
                pickerInput.value = parsedIso;
                displayInput.value = isoToDmy(parsedIso);
                markFormDirty(parentForm);
            }
        };

        displayInput.addEventListener('input', () => markFormDirty(parentForm));
        displayInput.addEventListener('change', syncFromText);
        displayInput.addEventListener('blur', syncFromText);
    });

    document.querySelectorAll('form[data-filter-form]').forEach((filterForm) => {
        filterForm.querySelectorAll('select').forEach((sel) => {
            sel.addEventListener('change', () => markFormDirty(filterForm));
        });

        filterForm.addEventListener('submit', () => {
            filterForm.querySelectorAll('[data-dmy-group]').forEach((group) => {
                const displayInput = group.querySelector('[data-dmy-display]');
                const isoInput = group.querySelector('[data-dmy-iso]');
                const parsedIso = displayInput ? dmyToIso(displayInput.value) : null;
                if (isoInput && parsedIso) {
                    isoInput.value = parsedIso;
                }
            });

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
