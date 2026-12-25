/**
 * SIPS Sawit Shared Chart.js Theme Configuration
 * Strict adherence to Final Design System Tokens.
 */
export const SIPS_CHART_THEME = {
    palette: [
        '#1F7A4F', // primary
        '#5DB07A', // leaf
        '#12382A', // deep
        '#A8670A', // warning / amber
        '#B83232', // danger / red
        '#5D7066', // muted / neutral
    ],
    status: {
        success: '#1F7A4F',
        successBg: '#E2F2E9',
        warning: '#A8670A',
        warningBg: '#FCEFD3',
        danger: '#B83232',
        dangerBg: '#FBE4E4',
        neutral: '#5D7066',
        neutralBg: '#F3F6F4',
        track: '#DFE7E2',
    },
    colors: {
        primary: '#1F7A4F',
        primarySoft: 'rgba(31, 122, 79, 0.12)',
        deep: '#12382A',
        leaf: '#5DB07A',
        ink: '#12261C',
        muted: '#5D7066',
        border: '#DFE7E2',
        surface: '#FFFFFF',
        canvas: '#F3F6F4',
    },
    fontFamily: '"Plus Jakarta Sans", system-ui, -apple-system, sans-serif',
};

export function applySipsChartDefaults(Chart) {
    if (!Chart || !Chart.defaults) {
        return;
    }
    Chart.defaults.font.family = SIPS_CHART_THEME.fontFamily;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = SIPS_CHART_THEME.colors.muted;
    Chart.defaults.borderColor = SIPS_CHART_THEME.colors.border;
}
