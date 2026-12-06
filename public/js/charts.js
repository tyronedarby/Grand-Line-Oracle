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
        new window.Chart(canvas, {
            type:'line',
            data:{labels:points.map(p => p.date),datasets:[{label:'Yes %',data:points.map(p => p.yes),borderColor:'#52c99b'}]},
            options:{maintainAspectRatio:false,animation:false,scales:{y:{min:0,max:100}}}
        });
    }).catch(() => { canvas.closest('.chart').hidden = true; });
}
