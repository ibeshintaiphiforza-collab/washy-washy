import './bootstrap';

import Alpine from 'alpinejs';
import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    LinearScale,
    CategoryScale,
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

// Chart.js di-bundle lewat Vite (tanpa CDN). Hanya komponen yang dipakai
// yang di-register supaya bundle tetap kecil.
Chart.register(
    LineController,
    LineElement,
    PointElement,
    LinearScale,
    CategoryScale,
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    Tooltip,
    Legend,
    Filler,
);

window.Chart = Chart;
window.Alpine = Alpine;

Alpine.start();
