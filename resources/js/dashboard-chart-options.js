export const palette = { blue: '#376fce', green: '#21876a', orange: '#b6781a', red: '#c34152', purple: '#7957bb', cyan: '#16899e', navy: '#183c66' };
const statuses = { SUBMITTED: palette.orange, IN_REVIEW: palette.blue, REVISED: palette.cyan, REVISION_REQUIRED: palette.red, APPROVED: '#4e9c80', REJECTED: '#973748', COMPLETED: palette.green };

export function chartConfiguration(spec, reducedMotion = false) {
    const doughnut = spec.type === 'doughnut';
    return {
        type: spec.type,
        data: {
            labels: spec.labels,
            datasets: spec.series.map((series, index) => {
                const color = palette[series.color] || Object.values(palette)[index % Object.keys(palette).length];
                return {
                    label: series.label,
                    data: series.values,
                    backgroundColor: doughnut ? spec.labels.map((_, i) => statuses[series.keys?.[i]] || Object.values(palette)[i % 7]) : color,
                    borderColor: doughnut ? '#fff' : color,
                    borderWidth: doughnut ? 3 : 2,
                    borderRadius: spec.type === 'bar' ? 4 : 0,
                    maxBarThickness: 35,
                    tension: 0.25,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                };
            }),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            locale: 'id-ID',
            animation: reducedMotion ? false : { duration: 200 },
            indexAxis: spec.horizontal ? 'y' : 'x',
            ...(doughnut ? { cutout: '68%' } : { scales: {
                x: { stacked: spec.stacked, grid: { display: !!spec.horizontal, color: '#edf1f7' }, ticks: { color: '#617187', font: { size: 10 }, maxRotation: 30, ...(spec.horizontal ? { precision: 0 } : {}) }, border: { display: false }, ...(spec.horizontal ? { beginAtZero: true } : {}) },
                y: { stacked: spec.stacked, beginAtZero: true, grid: { display: !spec.horizontal, color: '#edf1f7' }, ticks: { color: '#617187', font: { size: 10 }, ...(!spec.horizontal ? { precision: 0 } : {}) }, border: { display: false } },
            } }),
            plugins: {
                legend: { display: doughnut || spec.series.length > 1, position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 7, padding: 16, color: '#52667e', font: { size: 10 } } },
                tooltip: { backgroundColor: '#183553', padding: 10, cornerRadius: 6, displayColors: true },
            },
        },
    };
}

export function dashboardFilterUrl(endpoint, entries) {
    const url = new URL(endpoint);
    for (const [key, value] of entries) {
        if (String(value).trim()) url.searchParams.set(key, value);
    }
    return url;
}
