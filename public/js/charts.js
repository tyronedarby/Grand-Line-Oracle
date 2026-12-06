let chartLibrary;
export function drawChart(container) {
    const canvas = container.querySelector('canvas[data-history]');
    if (!canvas) return;
    if (!chartLibrary) {
        chartLibrary = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = new URL('../vendor/chartjs/chart.umd.min.js', import.meta.url);
            script.onload = resolve;
            script.onerror = reject;
            document.head.append(script);
        });
    }
    chartLibrary.then(() => {
        if (!canvas.isConnected) return;
        const points = JSON.parse(canvas.dataset.history);
        const colors = ['#52c99b','#dc8298','#d4af37','#65b7f5','#b39af4','#ee9c64'];
        const datasets = Object.entries(JSON.parse(canvas.dataset.answers)).map(([key, answer], index) => ({
            label: answer + ' %',
            data: points.map(point => point.shares[key]),
            borderColor: colors[index],
        }));
        new window.Chart(canvas, {
            type:'line',
            data:{labels:points.map(p => p.date),datasets},
            options:{maintainAspectRatio:false,animation:false,scales:{y:{min:0,max:100}}}
        });
    }).catch(() => { canvas.closest('.chart').hidden = true; });
}
