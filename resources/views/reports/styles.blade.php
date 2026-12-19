@php
    $geometric = rawurlencode(<<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#f4f2f7"/>
      <stop offset="45%" stop-color="#f6f4f9"/>
      <stop offset="100%" stop-color="#f2f5fa"/>
    </linearGradient>
    <linearGradient id="beam" x1="0%" y1="0%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="#ffffff" stop-opacity="0"/>
      <stop offset="50%" stop-color="#ffffff" stop-opacity="0.7"/>
      <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
    </linearGradient>
  </defs>
  <rect width="1600" height="900" fill="url(#bg)"/>
  <g opacity="0.28">
    <path d="M-100 200 L900 -80 L980 -40 L-20 240 Z" fill="url(#beam)"/>
    <path d="M200 980 L1400 200 L1480 240 L280 1020 Z" fill="url(#beam)"/>
    <path d="M900 1000 L1800 400 L1880 440 L980 1040 Z" fill="url(#beam)"/>
  </g>
  <g fill="#c4bdd4" opacity="0.1">
    <circle cx="220" cy="160" r="90"/>
    <circle cx="1320" cy="220" r="120"/>
    <circle cx="1180" cy="720" r="140"/>
    <circle cx="360" cy="680" r="100"/>
  </g>
</svg>
SVG);
@endphp
<link rel="stylesheet" href="{{ \Vanadi\Account\Enums\ReportFont::stylesheetHref() }}">
<style>
    .o-report-body { margin: 0; background: #e9ecef; color: #212529; }
    .o-toolbar {
        display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center;
        max-width: 210mm; margin: 0 auto 0.8rem; font-family: Lato, sans-serif; font-size: 14px;
    }
    .o-toolbar a, .o-toolbar button {
        border: 1px solid #ced4da; background: #fff; color: #212529;
        border-radius: 6px; padding: 0.4rem 0.75rem; text-decoration: none; cursor: pointer; font: inherit;
    }
    .o-toolbar button.is-primary { background: #F1511B; border-color: #F1511B; color: #fff; }
    .o-toolbar span { color: #6c757d; }

    .o-sheet {
        --o-primary: #F1511B;
        --o-secondary: #286291;
        --o-on-primary: #fff;
        width: 210mm;
        min-height: 297mm;
        margin: 0 auto;
        background: #fff;
        color: #212529;
        padding: 10mm 8mm 14mm;
        box-sizing: border-box;
        position: relative;
        display: flex;
        flex-direction: column;
        font-size: 13px;
        line-height: 1.45;
        box-shadow: 0 10px 30px rgba(33, 37, 41, 0.08);
        overflow: hidden;
    }
    .o_layout_bg_demo {
        background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='240' height='240'><text x='24' y='130' transform='rotate(-32 120 120)' fill='%23000' fill-opacity='0.06' font-size='42' font-family='sans-serif'>DEMO</text></svg>");
        background-repeat: repeat;
    }
    .o_layout_bg_geometric {
        background-image: url("data:image/svg+xml;utf8,{{ $geometric }}");
        background-repeat: no-repeat;
        background-position: center;
        background-size: cover;
    }
    .o_article, .o_header, .o_footer { position: relative; z-index: 1; }
    .o_article { flex: 1; }
    .o_company_logo { display: block; object-fit: contain; }
    .o_company_tagline { color: var(--o-primary); font-weight: 700; margin-top: 6px; }
    .o_company_details { white-space: pre-line; }
    .o_company_details.is-name { font-weight: 700; font-size: 16px; }
    .o_vat { margin-top: 2px; }
    .o_header_top, .o_header_split { display: flex; justify-content: space-between; gap: 18px; align-items: flex-start; }
    .o_header--light .o_company_details { max-width: 52%; margin-top: 8px; }
    .o_header_rule { border-bottom: 1px solid #000; margin: 8px 0 4px; }
    .o_header--boxed .o_header_company,
    .o_header--bold .o_header_company,
    .o_header--striped .o_header_company,
    .o_header--bubble .o_header_company,
    .o_header--wave .o_header_company { width: 46%; text-align: right; }
    .o_header--boxed {
        background: color-mix(in srgb, var(--o-secondary) 10%, white);
        margin: -10mm -8mm 12px;
        padding: 8mm 8mm 6mm;
    }
    .o_header { margin-bottom: 8px; }

    .o_folder_header {
        position: relative;
        margin: -10mm -8mm 16px;
        min-height: 158px;
        color: color-mix(in srgb, var(--o-primary) 14%, white);
    }
    .o_folder_svg { position: absolute; inset: 0; width: 100%; height: 100%; }
    .o_folder_identity {
        position: relative;
        z-index: 1;
        max-width: 56%;
        padding: 14px 8mm 18px;
        color: #212529;
    }
    .o_folder_identity .o_company_tagline { margin-top: 4px; }
    .o_folder_identity .o_company_details { margin-top: 6px; font-size: 12px; color: #343a40; }
    .o_folder_identity .o_company_details.is-name { font-size: 16px; color: #212529; }
    .o_folder_tab {
        position: absolute;
        z-index: 1;
        top: 16px;
        right: 7mm;
        width: 36%;
        text-align: right;
    }
    .o_folder_title {
        margin: 0;
        color: var(--o-primary);
        font-size: 22px;
        font-weight: 650;
        line-height: 1.25;
        letter-spacing: -0.02em;
    }

    .o_wave_header, .o_wave_footer { position: absolute; left: 0; width: 100%; pointer-events: none; }
    .o_wave_header { top: 0; height: 150px; color: color-mix(in srgb, var(--o-primary) 18%, transparent); }
    .o_wave_footer { bottom: 0; height: 100px; color: color-mix(in srgb, var(--o-secondary) 16%, transparent); }
    .o_header--wave { min-height: 108px; padding-top: 8px; }
    .o_footer--wave { position: relative; min-height: 78px; }
    .o_footer--wave .o_footer_content { position: relative; z-index: 1; border-top: 0; padding-top: 28px; }

    .o_shape_bubble {
        position: absolute; width: 620px; height: 620px; border-radius: 50%;
        background: color-mix(in srgb, var(--o-primary) 12%, transparent);
        top: -300px; left: -240px; z-index: 0;
    }
    .o_shape_bubble_footer {
        position: absolute; width: 300px; height: 170px; border-radius: 0 220px 0 0;
        background: color-mix(in srgb, var(--o-secondary) 14%, transparent);
        left: -30px; bottom: -40px; z-index: 0;
    }

    .o_address_row { display: flex; justify-content: flex-start; margin: 8px 0 14px; }
    .o_address { font-style: normal; min-width: 42%; }
    .o_address strong { font-size: 14px; }
    .o_report_layout_bubble .o_address_row { justify-content: space-between; align-items: flex-end; }
    .o_document_title { color: var(--o-primary); font-weight: 500; font-size: 23px; margin: 0 0 14px; letter-spacing: -0.02em; }
    .o_report_layout_folder .o_pdf_spacer { height: 0; margin: 0; overflow: hidden; opacity: 0; }
    .o_report_layout_bubble .o_document_title { margin: 0; text-align: right; }

    .o_informations { display: flex; gap: 28px; margin-bottom: 16px; }
    .o_informations strong { color: var(--o-secondary); display: block; font-size: 13px; }
    .o_report_layout_bubble .o_informations,
    .o_report_layout_wave .o_informations {
        border: 1px solid var(--o-secondary);
        background: color-mix(in srgb, var(--o-secondary) 8%, white);
        border-radius: 6px;
        padding: 8px 12px;
    }

    .o_main_table { width: 100%; border-collapse: collapse; }
    .o_main_table th { text-align: left; padding: 6px 8px; border-bottom: 1px solid #dee2e6; font-weight: 700; }
    .o_main_table td { padding: 7px 8px; vertical-align: top; }
    .text-end { text-align: right; }
    .o_line_muted { color: #6c757d; font-size: 12px; }
    .o_report_layout_striped .o_main_table tbody tr:nth-child(odd),
    .o_report_layout_wave .o_main_table tbody tr:nth-child(odd),
    .o_report_layout_folder .o_main_table tbody tr:nth-child(odd) { background: rgba(0, 0, 0, 0.045); }
    .o_report_layout_boxed .o_main_table th,
    .o_report_layout_boxed .o_main_table td { border: 1px solid #dee2e6; }
    .o_report_layout_bold .o_main_table thead th { border-top: 3px solid var(--o-secondary); }
    .o_report_layout_bold .o_main_table tbody tr:last-child td { border-bottom: 3px solid var(--o-secondary); }
    .o_report_layout_bubble .o_main_table thead th {
        background: var(--o-primary); color: var(--o-on-primary); border: 0;
    }

    .o_totals_wrap { display: flex; justify-content: flex-end; margin-top: 10px; }
    .o_total_table { border-collapse: collapse; min-width: 260px; }
    .o_total_table td { padding: 4px 8px; }
    .o_total strong { color: var(--o-primary); }
    .o_report_layout_boxed .o_total td,
    .o_report_layout_bubble .o_total td { background: var(--o-primary); color: var(--o-on-primary); }
    .o_report_layout_boxed .o_total strong,
    .o_report_layout_bubble .o_total strong { color: var(--o-on-primary); }

    .o_payment { margin-top: 18px; }
    .o_payment p { margin: 0 0 4px; }

    .o_footer { margin-top: 22px; }
    .o_footer_content { border-top: 1px solid #dee2e6; padding-top: 8px; font-size: 12px; color: #6c757d; }
    .o_footer_content.is-split { display: flex; justify-content: space-between; gap: 16px; align-items: flex-start; }
    .o_footer_content.is-center { text-align: center; }
    .o_footer_end { text-align: right; }
    .o_footer_content.is-center .o_footer_end { text-align: center; }
    .o_report_layout_folder .o_footer_content { border-top: 1px solid var(--o-secondary); }
    .o_footer_tagline { display: block; margin-bottom: 2px; }

    @media print {
        .no-print { display: none !important; }
        .o-report-body { background: #fff; }
        .o-sheet { box-shadow: none; margin: 0; }
        .o-sheet, .o_total td, .o_main_table thead th, .o_shape_bubble, .o_shape_bubble_footer, .o_folder_svg, .o_wave_header, .o_wave_footer, .o_header--boxed {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
    @page { size: A4; margin: 8mm; }
</style>
