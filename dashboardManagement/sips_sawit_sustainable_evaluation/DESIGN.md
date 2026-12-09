---
name: SIPS Sawit Sustainable Evaluation
colors:
  surface: '#e8ffef'
  surface-dim: '#c8e0d0'
  surface-bright: '#e8ffef'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#e1f9e9'
  surface-container: '#dcf4e4'
  surface-container-high: '#d6eede'
  surface-container-highest: '#d0e8d8'
  on-surface: '#0b1f16'
  on-surface-variant: '#3f4942'
  inverse-surface: '#20352a'
  inverse-on-surface: '#dff7e6'
  outline: '#6f7a71'
  outline-variant: '#bec9bf'
  surface-tint: '#066c43'
  primary: '#00603a'
  on-primary: '#ffffff'
  primary-container: '#1f7a4f'
  on-primary-container: '#aeffcc'
  inverse-primary: '#82d8a5'
  secondary: '#416656'
  on-secondary: '#ffffff'
  secondary-container: '#c3ecd7'
  on-secondary-container: '#476c5b'
  tertiary: '#4d5551'
  on-tertiary: '#ffffff'
  tertiary-container: '#656d69'
  on-tertiary-container: '#e7efea'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#9ef5c0'
  primary-fixed-dim: '#82d8a5'
  on-primary-fixed: '#002111'
  on-primary-fixed-variant: '#005231'
  secondary-fixed: '#c3ecd7'
  secondary-fixed-dim: '#a7cfbb'
  on-secondary-fixed: '#002115'
  on-secondary-fixed-variant: '#294e3f'
  tertiary-fixed: '#dce4df'
  tertiary-fixed-dim: '#c0c8c4'
  on-tertiary-fixed: '#161d1a'
  on-tertiary-fixed-variant: '#414845'
  background: '#e8ffef'
  on-background: '#0b1f16'
  surface-variant: '#d0e8d8'
typography:
  display-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 44px
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.015em
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 22px
    fontWeight: '600'
    lineHeight: 30px
    letterSpacing: -0.01em
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 18px
    fontWeight: '600'
    lineHeight: 26px
  body-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  body-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 13px
    fontWeight: '400'
    lineHeight: 18px
  label-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 14px
    fontWeight: '600'
    lineHeight: 20px
  label-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.02em
  label-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 11px
    fontWeight: '600'
    lineHeight: 14px
    letterSpacing: 0.04em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  gutter-mobile: 1rem
  margin: 2rem
  margin-mobile: 1rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
---

## Brand & Style

SIPS Sawit (Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan) conveys institutional authority, environmental compliance, and high-trust analytical rigor. The target audience comprises corporate sustainability auditors, supply chain directors, procurement leads, and environmental verification officers within the palm oil industry in Indonesia.

The UI avoids decorative excess, relying on a **Modern B2B / Clean Data-Dense** aesthetic. It blends crisp institutional structure with organic undertones:
- Structured calm: Clean white analytical cards set against a soft, tinted neutral canvas.
- Scientific credibility: Strict visual hierarchy, unambiguous compliance badges, and high legibility.
- Purposeful spaciousness: Generous white space prevents visual fatigue when reviewing complex audit matrices and NDPE (No Deforestation, No Peat, No Exploitation) compliance scores.

## Colors

The palette grounds the interface in environmental sustainability while ensuring high contrast for complex operational workflows.

### Primary & Deep Tones
- **Primary Green (`#1F7A4F`)**: Used for affirmative actions, primary callouts, verified metrics, active navigational anchors, and main CTA buttons.
- **Deep Forest Green (`#12382A`)**: Represents structural authority. Applied to top-level headers, sidebar branding panels, critical summary statistics, and emphasized analytical metrics.

### Neutral & Surface Hierarchy
- **Canvas / Background (`#F3F6F4`)**: A soft sage-tinted neutral that eliminates sterile glare during long analytical sessions.
- **Surface Card (`#FFFFFF`)**: Pure white containers for discrete data sections, tables, and inspection forms.
- **Structural Border (`#DFE7E2`)**: 1px subtle divider maintaining visual containment without harsh visual breaks.
- **Text Main (`#12261C`)**: High-contrast, near-black evergreen tone for primary typography, titles, and table contents.
- **Text Muted (`#5D7066`)**: Balanced mid-tone green-gray for secondary descriptors, table headers, breadcrumbs, and metadata.

### Semantic Status Palette (Status & Evaluasi)
- **Terverifikasi / Lolos (Success)**: Foreground `#1F7A4F` over Background `#E2F2E9`.
- **Dalam Peninjauan / Perhatian (Warning)**: Foreground `#A8670A` over Background `#FCEFD3`.
- **Tidak Patuh / Kritis (Danger)**: Foreground `#B83232` over Background `#FBE4E4`.

## Typography

The typography system relies solely on **Plus Jakarta Sans**, utilizing its geometric clarity, modern proportions, and legible numeric figures for enterprise dashboards.

- **Bahasa Indonesia Tone**: Language strings must use clear, formal Indonesian terminology (e.g., *Ringkasan Evaluasi Pemasok*, *Kepatuhan Lacak Balak*, *Status Audit Pabrik*, *Unduh Laporan Penilaian*).
- **Tabular Data**: Numeric figures in tables, yield rates (Ton TBS/Ha), and verification scores must employ `font-variant-numeric: tabular-nums` to preserve vertical decimal alignment.
- **Section Hierarchy**: Top-level dashboard headers leverage `headline-lg` in `#12382A`. Table column headers apply `label-md` uppercase styling with `#5D7066`.

## Layout & Spacing

The layout is built for desktop-first enterprise data consumption:

- **Grid Architecture**: 12-column fluid grid system with a fixed persistent sidebar (260px width) and an expansive main content canvas spanning up to 1600px max width.
- **Rhythm**: Standard 8px scale driving internal card margins and element grouping.
- **Responsive Adaptations**:
  - *Desktop (>=1200px)*: Multi-column analytical widgets, side-by-side verification checklists, full-width data grids with persistent column actions.
  - *Tablet (768px - 1199px)*: Sidebar collapses into an icon-rail or top drawer; 2-column KPI summaries stack into single rows where necessary.
  - *Mobile (<768px)*: Single column card views replace complex data grids, with priority indicators retained at the top of cards.

## Elevation & Depth

This system avoids heavy drop shadows, adopting a **structured low-contrast outline and subtle ambient depth** model:

- **Level 0 (Kanvas Dasar)**: `#F3F6F4` page background.
- **Level 1 (Kartu Konten & Tabel)**: Pure white `#FFFFFF` bounded by a strict `1px solid #DFE7E2` border. Elevation relies on boundary contrast rather than shadow.
- **Level 2 (Dropdown, Popover & Filter Aktif)**: `#FFFFFF` surface with `1px solid #DFE7E2` and an ultra-soft tinted ambient shadow: `0 4px 16px -2px rgba(18, 38, 28, 0.06), 0 2px 6px -1px rgba(18, 38, 28, 0.04)`.
- **Level 3 (Modal Dialog Audit & Drawer)**: `#FFFFFF` accompanied by an environmental scrim overlay `rgba(18, 38, 28, 0.45)` and ambient drop `0 16px 36px -4px rgba(18, 38, 28, 0.12)`.

## Shapes

The interface embraces a unified structural radius:

- **Cards & Data Tables**: Standard `12px` border radius (`rounded-lg`), delivering a modern, approachable enterprise frame while maintaining rigid interior organization.
- **Form Controls & Buttons**: Matched `8px` (`space-sm * 2`) to `10px` radius for interactive controls.
- **Status Badges & Chips**: Fully rounded pill shapes (`9999px`) to immediately distinguish contextual status indicators from rectangular data containers.
- **Nested Inner Containers**: Metric stat boxes nested within parent cards scale down to an `8px` radius to maintain proportional concentricity.

## Components

### Tombol (Buttons)
- **Utama (Primary)**: Background `#1F7A4F`, text `#FFFFFF`, border none, hover background `#186340`. Padding: `10px 18px`. Typography: `label-lg`.
- **Sekunder (Secondary / Outline)**: Background `#FFFFFF`, text `#12382A`, border `1px solid #DFE7E2`, hover background `#F3F6F4` with border `#1F7A4F`.
- **Batal / Ghost**: Background transparent, text `#5D7066`, hover background `#E2F2E9` and text `#1F7A4F`.

### Label Status (Status Chips / Badges)
Pill-shaped badges with uppercase `label-sm` weight, `4px 10px` padding:
- **Terverifikasi (Success)**: Text `#1F7A4F`, background `#E2F2E9`.
- **Dalam Peninjauan (Warning)**: Text `#A8670A`, background `#FCEFD3`.
- **Tidak Patuh (Danger)**: Text `#B83232`, background `#FBE4E4`.
- **Draft / Netral**: Text `#5D7066`, background `#F3F6F4`, border `1px solid #DFE7E2`.

### Kartu & Panel Evaluasi (Cards)
- Background `#FFFFFF`, border `1px solid #DFE7E2`, border-radius `12px`, padding `20px` to `24px`.
- Card headers feature an inline title in `headline-sm` (`#12382A`) paired with an action button or status chip on the right. Divider lines use `1px solid #DFE7E2`.

### Kolom Input & Pemilihan (Form Inputs & Selects)
- Height `40px`, border `1px solid #DFE7E2`, border-radius `8px`, background `#FFFFFF`, text `#12261C`, font `body-md`.
- Focus state: Border color `#1F7A4F` with an outer ring `0 0 0 3px rgba(31, 122, 79, 0.12)`.
- Helper and validation text uses `body-sm` (`#5D7066` or `#B83232`).

### Kotak Centang & Radio (Checkboxes & Radios)
- Box size `18px x 18px`, border `1.5px solid #DFE7E2`, border-radius `4px` (checkbox) or circular (radio).
- Checked state: `#1F7A4F` fill with crisp white vector checkmark.

### Tabel Data Kepatuhan Pemasok (Data Tables)
- Surface background `#FFFFFF` enclosed within `12px` rounded card with `overflow: hidden`.
- Header row: `#F3F6F4` fill, border-bottom `1px solid #DFE7E2`, text `label-md` in `#5D7066`.
- Data rows: Min height `48px`, border-bottom `1px solid #DFE7E2`, hover state `#F8FAF9`.
- Primary identifiers (e.g., Nama Pemasok, Nomor Sertifikasi ISPO/RSPO) styled in `label-lg` `#12261C`.

### Indikator Skor Kepatuhan (Compliance Metric Gauge)
- Circular or linear progress meter with `#1F7A4F` bar over `#DFE7E2` track.
- Numeric display in bold tabular Plus Jakarta Sans (`headline-md`) alongside percentage sign.