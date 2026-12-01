import Chart from 'chart.js/auto';

window.Chart = Chart;
window.dispatchEvent(new Event('basoku:chart-ready'));
