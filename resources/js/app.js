import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { SIPS_CHART_THEME, applySipsChartDefaults } from './chart-theme';
import './qr-scanner';
import './otp-input';
import './harvest-qr-export';
import './app-loader';

applySipsChartDefaults(Chart);

window.Alpine = Alpine;
window.Chart = Chart;
window.SIPS_CHART_THEME = SIPS_CHART_THEME;

Alpine.start();
