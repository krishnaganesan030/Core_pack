<div
    class="eci-dash"
    x-data="{
        hoveredPoint: null,
        rangeOpen: false,
        showCustomInputs: {{ $period === 'custom' ? 'true' : 'false' }},
        donutHover: null,
        confirmClearFilters: false
    }"
    @keydown.escape.window="if (confirmClearFilters) { confirmClearFilters = false; } else { $wire.closeFilterDrawer(); }"
>
    <style>
        .eci-dash [wire\:loading] { display: none; }
        .eci-dash {
            --eci-pearl: #F5F8F4;
            --eci-white: #FFFFFF;
            --eci-lavender: #EBF5E8;
            --eci-violet: #1F4D1A;
            --eci-purple: #143311;
            --eci-navy: #111111;
            --eci-sky: #3695FF;
            --eci-teal: #13B99A;
            --eci-emerald: #18B77B;
            --eci-red: #F04452;
            --eci-orange: #F59E36;
            --eci-green: #16B981;
            --eci-grey: #8992A8;
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 1.15rem;
            color: var(--eci-navy);
            font-family: 'Inter', 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }

        /* Bold Modern Uppercase Section Typography & Hover Info Tooltips */
        .eci-h-caps {
            font-family: 'Montserrat', 'Poppins', 'Inter', ui-sans-serif, system-ui, sans-serif;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.055em;
            color: #0F172A;
        }
        .eci-info-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            outline: none;
        }
        .eci-info-dot {
            width: 17px;
            height: 17px;
            border-radius: 9999px;
            background: #E6F2E3;
            border: 1px solid #D4C8FF;
            color: #143311;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 10.5px;
            font-weight: 800;
            font-style: italic;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: help;
            transition: background 140ms ease, color 140ms ease, border-color 140ms ease;
        }
        .eci-info-wrap:hover,
        .eci-info-wrap:focus-within {
            z-index: 80;
        }
        .eci-info-wrap:hover .eci-info-dot,
        .eci-info-wrap:focus-visible .eci-info-dot,
        .eci-info-wrap:focus-within .eci-info-dot {
            background: #143311;
            border-color: #143311;
            color: #FFFFFF;
        }
        .eci-info-tip {
            position: absolute;
            bottom: calc(100% + 8px);
            left: 50%;
            transform: translateX(-50%) translateY(4px);
            width: max-content;
            max-width: 260px;
            padding: 0.48rem 0.74rem;
            border-radius: 10px;
            background: #111111;
            color: #FFFFFF;
            font-family: 'Inter', system-ui, sans-serif;
            font-size: 11.5px;
            font-weight: 600;
            text-transform: none;
            letter-spacing: 0;
            line-height: 1.42;
            white-space: normal;
            text-align: center;
            box-shadow: 0 14px 30px -6px rgba(17, 24, 61, 0.42);
            pointer-events: none;
            opacity: 0;
            visibility: hidden;
            transition: opacity 150ms ease, transform 150ms ease;
            z-index: 95;
        }
        .eci-info-tip-bottom {
            top: calc(100% + 8px);
            bottom: auto;
            transform: translateX(0) translateY(-4px);
            left: 0;
            text-align: left;
        }
        .eci-info-tip-right {
            left: 0;
            transform: translateX(0) translateY(4px);
            text-align: left;
        }
        .eci-info-tip-left {
            left: auto;
            right: 0;
            transform: translateX(0) translateY(4px);
            text-align: left;
        }
        .eci-info-wrap:hover .eci-info-tip,
        .eci-info-wrap:focus-visible .eci-info-tip,
        .eci-info-wrap:focus-within .eci-info-tip {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(0);
        }
        .eci-info-wrap:hover .eci-info-tip-right,
        .eci-info-wrap:focus-visible .eci-info-tip-right,
        .eci-info-wrap:focus-within .eci-info-tip-right,
        .eci-info-wrap:hover .eci-info-tip-left,
        .eci-info-wrap:focus-visible .eci-info-tip-left,
        .eci-info-wrap:focus-within .eci-info-tip-left,
        .eci-info-wrap:hover .eci-info-tip-bottom,
        .eci-info-wrap:focus-visible .eci-info-tip-bottom,
        .eci-info-wrap:focus-within .eci-info-tip-bottom {
            transform: translateX(0) translateY(0);
        }
        .eci-section-filter-btn {
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #1F4D1A, #143311);
            border: 0;
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 10px -3px rgba(113, 59, 255, 0.55);
            transition: transform 140ms ease, box-shadow 140ms ease;
        }
        .eci-section-filter-btn:hover {
            transform: scale(1.08);
            box-shadow: 0 6px 14px -3px rgba(113, 59, 255, 0.65);
        }

        /* 1. Ambient Hero Row + Range & Filter Controls */
        .eci-top-ambient {
            position: relative;
            margin: -0.75rem -0.5rem -0.35rem;
            padding: 0.4rem 0.5rem 0.35rem;
        }
        .eci-hero-grid {
            position: relative;
            z-index: 40;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }
        @media (min-width: 1080px) {
            .eci-hero-grid {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                min-height: 108px;
            }
        }
        .eci-hero-copy { max-width: 540px; }
        .eci-hero-title {
            margin: 0;
            font-size: clamp(1.42rem, 2.15vw, 1.82rem);
            line-height: 1.15;
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
        }
        .eci-hero-stage {
            display: none;
            position: relative;
            align-items: center;
            justify-content: center;
            margin: -34px auto -26px;
            pointer-events: none;
        }
        @media (min-width: 1120px) {
            .eci-hero-stage { display: flex; }
        }
        .eci-hero-cart-img {
            height: 162px;
            width: auto;
            object-fit: contain;
            position: relative;
            z-index: 2;
            filter: drop-shadow(0 18px 26px rgba(84, 37, 219, 0.24));
        }
        .eci-hero-floor {
            position: absolute;
            bottom: 10px;
            width: 196px;
            height: 20px;
            border-radius: 9999px;
            background: radial-gradient(ellipse at center, rgba(113, 59, 255, 0.24) 0%, transparent 72%);
            z-index: 1;
        }

        .eci-header-controls {
            position: relative;
            z-index: 25;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.6rem;
        }
        .eci-range-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }
        .eci-range-trigger, .eci-filter-trigger {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.55rem 0.98rem;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(113, 59, 255, 0.18);
            box-shadow: 0 10px 24px -12px rgba(17, 24, 61, 0.2);
            color: #1E293B;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: transform 150ms ease, box-shadow 150ms ease, border-color 150ms ease;
        }
        .eci-range-trigger:hover, .eci-filter-trigger:hover {
            transform: translateY(-1px);
            border-color: rgba(113, 59, 255, 0.42);
            box-shadow: 0 14px 28px -12px rgba(113, 59, 255, 0.28);
        }
        .eci-filter-badge {
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 9999px;
            background: linear-gradient(135deg, var(--eci-violet), var(--eci-purple));
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .eci-range-pop {
            position: absolute;
            right: 0;
            top: calc(100% + 10px);
            z-index: 45;
            width: 292px;
            padding: 0.8rem;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(113, 59, 255, 0.18);
            box-shadow: 0 22px 48px -14px rgba(17, 24, 61, 0.28);
        }
        .eci-range-opt {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border: 0;
            background: transparent;
            padding: 0.48rem 0.7rem;
            border-radius: 10px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            text-align: left;
            transition: background 140ms ease, color 140ms ease;
        }
        .eci-range-opt:hover { background: #F4F1FF; color: #143311; }
        .eci-range-opt.is-active {
            background: linear-gradient(90deg, var(--eci-violet) 0%, var(--eci-purple) 100%);
            color: #FFFFFF;
        }

        /* Active Filter Chips */
        .eci-chips-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.42rem;
            margin-top: 0.55rem;
        }
        .eci-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.22rem 0.58rem;
            border-radius: 9999px;
            background: #F3EFFF;
            border: 1px solid #DCD2FF;
            color: #143311;
            font-size: 11px;
            font-weight: 600;
        }
        .eci-chip button {
            border: 0;
            background: transparent;
            color: #1F4D1A;
            font-weight: 800;
            cursor: pointer;
            padding: 0 2px;
            line-height: 1;
        }
        .eci-chip button:hover { color: #F04452; }
        .eci-chip-clear {
            border: 0;
            background: transparent;
            color: #E11D48;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: underline;
        }

        /* Shared Glass Card & Corners */
        .eci-card {
            position: relative;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(234, 230, 255, 0.95);
            border-radius: 20px;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 14px 36px -20px rgba(17, 24, 61, 0.22), 0 2px 6px rgba(113, 59, 255, 0.04);
            transition: transform 180ms ease, box-shadow 180ms ease;
            overflow: visible;
            z-index: 1;
        }
        .eci-card:hover,
        .eci-card:focus-within {
            z-index: 30;
            box-shadow: 0 22px 44px -20px rgba(113, 59, 255, 0.22);
        }
        .eci-card-wave-br {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 360 120' preserveAspectRatio='none'%3E%3Cpath d='M0,120 C110,115 190,45 360,24 L360,120 Z' fill='%238B5CF6' fill-opacity='0.065'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: bottom right;
            background-size: 72% 90px;
        }
        .eci-card-wave-bl {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 320 120' preserveAspectRatio='none'%3E%3Cpath d='M0,25 C120,65 180,105 320,120 L0,120 Z' fill='%233695FF' fill-opacity='0.075'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: bottom left;
            background-size: 75% 92px;
        }

        /* 4 KPI Grid */
        .eci-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1.05rem;
        }
        @media (min-width: 640px) { .eci-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1024px) { .eci-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .eci-kpi-card {
            padding: 1.05rem 1.15rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            text-decoration: none;
            color: inherit;
        }
        .eci-kpi-card:hover { transform: translateY(-3px); }
        .eci-kpi-violet { background: linear-gradient(135deg, rgba(255, 255, 255, 0.94) 0%, rgba(238, 233, 255, 0.92) 100%); }
        .eci-kpi-blue { background: linear-gradient(135deg, rgba(236, 246, 255, 0.92) 0%, rgba(255, 255, 255, 0.95) 55%, rgba(226, 240, 255, 0.9) 100%); }
        .eci-kpi-green { background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(234, 252, 244, 0.92) 100%); }
        .eci-kpi-orange { background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(255, 244, 232, 0.92) 100%); }
        .eci-kpi-badge {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            flex-shrink: 0;
        }
        .eci-kpi-val {
            margin: 0.14rem 0 0;
            font-size: clamp(1.12rem, 1.38vw, 1.3rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0F172A;
            line-height: 1.15;
            white-space: nowrap;
        }

        /* Unified Single Analytics & Intelligence Panel */
        .eci-analytics-section {
            display: block;
        }
        .eci-analytics-card {
            display: flex;
            flex-direction: column;
            padding: 1.4rem 1.55rem;
        }
        .eci-chart-type-select {
            appearance: none;
            -webkit-appearance: none;
            min-width: 205px;
            padding: 0.52rem 2.25rem 0.52rem 0.9rem;
            border-radius: 12px;
            border: 1px solid rgba(113, 59, 255, 0.24);
            background-color: #F7F5FF;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%235425DB' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.8' d='m6 8 4 4 4-4'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.65rem center;
            background-size: 16px 16px;
            color: #111111;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 6px 16px -8px rgba(84, 37, 219, 0.25);
            transition: border-color 160ms ease, box-shadow 160ms ease, background-color 160ms ease;
        }
        .eci-chart-type-select:hover,
        .eci-chart-type-select:focus {
            outline: none;
            border-color: #1F4D1A;
            background-color: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(113, 59, 255, 0.14);
        }
        .eci-analytics-body {
            flex: 1 1 auto;
            min-height: 310px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            margin-top: 1rem;
        }
        .eci-perf-svg {
            width: 100%;
            height: auto;
            display: block;
            aspect-ratio: 1200 / 326;
            min-height: 290px;
            max-height: 430px;
            overflow: visible;
        }
        .eci-trend-summary {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            margin-bottom: 0.6rem;
        }
        .eci-trend-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .eci-trend-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.34rem 0.72rem;
            border-radius: 10px;
            background: #F8F6FF;
            border: 1px solid #EAE4FF;
            font-size: 11.5px;
            color: #475569;
        }
        .eci-trend-pill strong { color: #111111; font-weight: 800; }
        .eci-selected-callout {
            margin-top: 0.65rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 14px;
            background: linear-gradient(135deg, #F6F3FF 0%, #FFFFFF 100%);
            border: 1px solid #D6C8FF;
            box-shadow: 0 8px 20px -12px rgba(84, 37, 219, 0.25);
        }
        .eci-sales-subgrid {
            margin-top: 1.15rem;
            padding-top: 1.15rem;
            border-top: 1px solid #EFEAFF;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
        }
        @media (min-width: 1024px) {
            .eci-sales-subgrid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .eci-subchart-card {
            border-radius: 16px;
            border: 1px solid #EAE4FF;
            background: linear-gradient(180deg, #FDFCFF 0%, #F7F5FF 100%);
            padding: 1rem 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 0.78rem;
        }
        .eci-hbar-track {
            height: 7px;
            width: 100%;
            border-radius: 9999px;
            background: #E6F2E3;
            overflow: hidden;
        }
        .eci-hbar-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 260ms ease;
        }
        .eci-tier-bars {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            align-items: end;
            gap: 0.65rem;
            height: 122px;
            padding-top: 0.5rem;
        }
        .eci-tier-col {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            height: 100%;
            gap: 0.28rem;
        }
        .eci-tier-bar {
            width: 100%;
            max-width: 38px;
            border-radius: 8px 8px 4px 4px;
            transition: height 220ms ease, opacity 160ms ease;
        }
        .eci-split-panel {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.75rem;
            align-items: center;
        }
        @media (min-width: 960px) {
            .eci-split-panel {
                grid-template-columns: 440px minmax(0, 1fr);
            }
        }
        .eci-mode-wrap {
            display: inline-flex;
            flex-wrap: wrap;
            padding: 3px;
            border-radius: 9999px;
            background: rgba(240, 237, 255, 0.92);
            border: 1px solid rgba(113, 59, 255, 0.16);
            gap: 2px;
        }
        .eci-mode-btn {
            border: 0;
            border-radius: 9999px;
            padding: 4px 12px;
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            background: transparent;
            cursor: pointer;
            white-space: nowrap;
            transition: all 160ms ease;
        }
        .eci-mode-btn:hover { color: #143311; }
        .eci-mode-btn.is-active {
            background: linear-gradient(90deg, var(--eci-violet) 0%, var(--eci-purple) 100%);
            color: #FFFFFF;
            box-shadow: 0 6px 14px -4px rgba(113, 59, 255, 0.55);
        }
        .eci-status-list {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 0.32rem;
        }
        .eci-status-btn {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 7px 11px;
            border-radius: 12px;
            border: 1px solid #EFEAFF;
            background: #FFFFFF;
            font-size: 12px;
            cursor: pointer;
            transition: all 140ms ease;
        }
        .eci-status-btn:hover { background: var(--eci-lavender); border-color: #DCD2FF; }
        .eci-status-btn.is-selected {
            background: #F3EFFF;
            border-color: #2D6A27;
            box-shadow: 0 6px 16px -6px rgba(113, 59, 255, 0.32);
        }
        .eci-status-btn.is-dimmed { opacity: 0.48; }
        .eci-context-card {
            border-radius: 16px;
            border: 1px solid #EAE4FF;
            background: linear-gradient(180deg, #FCFBFF 0%, #F7F4FF 100%);
            padding: 1rem 1.1rem;
        }
        .eci-dd-stage {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0.85rem;
            border-radius: 18px;
            background: linear-gradient(180deg, #FAF9FF 0%, #F3F0FF 100%);
            border: 1px solid #EAE4FF;
            min-height: 290px;
        }
        .eci-dd-arc {
            cursor: pointer;
            transition: opacity 180ms ease, transform 180ms ease, filter 180ms ease;
            transform-origin: 130px 130px;
        }
        .eci-dd-arc:hover { filter: brightness(1.06); }
        .eci-dd-tooltip {
            position: absolute;
            bottom: 10px;
            left: 50%;
            transform: translateX(-50%);
            background: #111111;
            color: #FFFFFF;
            padding: 0.38rem 0.72rem;
            border-radius: 9px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
            box-shadow: 0 10px 22px rgba(17, 24, 61, 0.28);
            pointer-events: none;
            z-index: 10;
        }
        .eci-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: rgba(17, 24, 61, 0.46);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
        }
        .eci-modal-card {
            width: 100%;
            max-width: 28rem;
            border-radius: 20px;
            border: 1px solid #EAE4FF;
            background: #FFFFFF;
            padding: 1.5rem;
            box-shadow: 0 28px 60px -16px rgba(17, 24, 61, 0.38);
        }
        .eci-crumb-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.42rem 0.68rem;
            border-radius: 12px;
            background: #F7F5FF;
            border: 1px solid #EAE4FF;
            font-size: 11.5px;
        }
        .eci-crumb-btn {
            border: 0;
            background: transparent;
            color: #143311;
            font-weight: 700;
            cursor: pointer;
            padding: 2px 4px;
        }
        .eci-crumb-btn:hover { text-decoration: underline; }
        .eci-cat-row {
            display: flex;
            flex-direction: column;
            gap: 0.32rem;
            padding: 0.52rem 0.72rem;
            border-radius: 12px;
            border: 1px solid #EFEAFF;
            background: #FFFFFF;
            cursor: pointer;
            transition: border-color 150ms ease, box-shadow 150ms ease, background 150ms ease;
            text-align: left;
            width: 100%;
        }
        .eci-cat-row:hover {
            border-color: #C9BAFF;
            background: #FAF9FF;
            box-shadow: 0 8px 18px -10px rgba(113, 59, 255, 0.22);
        }
        .eci-cat-progress-bg {
            height: 5px;
            width: 100%;
            border-radius: 9999px;
            background: #F1EEFF;
            overflow: hidden;
        }
        .eci-cat-progress-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 240ms ease;
        }

        /* 3 Interactive Stats Cards */
        .eci-stats-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.15rem;
        }
        @media (min-width: 1120px) { .eci-stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .eci-panel-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
        }
        .eci-panel-title-wrap { display: flex; align-items: center; gap: 0.55rem; }
        .eci-panel-ico {
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            flex-shrink: 0;
            box-shadow: 0 6px 14px -6px rgba(17, 24, 61, 0.28);
        }
        .eci-stat-body { display: flex; align-items: center; gap: 0.7rem; }
        .eci-stat-art {
            position: relative;
            width: 68px;
            height: 74px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            filter: drop-shadow(0 12px 16px rgba(84, 37, 219, 0.24));
        }
        .eci-stat-art img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .eci-tiles-4 {
            flex: 1 1 auto;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.45rem;
        }
        @media (min-width: 480px) { .eci-tiles-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .eci-tiles-3 {
            flex: 1 1 auto;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.45rem;
        }
        .eci-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-radius: 14px;
            padding: 0.62rem 0.3rem;
            border: 1.5px solid transparent;
            cursor: pointer;
            background: #FFFFFF;
            min-width: 0;
            transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease;
        }
        .eci-tile:hover { transform: translateY(-2px); box-shadow: 0 12px 22px -12px rgba(17, 24, 61, 0.24); }
        .eci-tile.is-active-tile { border-color: var(--eci-violet) !important; box-shadow: 0 10px 22px -10px rgba(113, 59, 255, 0.42); }
        .eci-tile-ico {
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            margin-bottom: 5px;
        }
        .eci-tile-label { font-size: 9.5px; font-weight: 600; line-height: 1.2; }
        .eci-tile-val { font-size: 1.05rem; font-weight: 800; margin-top: 3px; }
        .eci-t-blue { background: rgba(239, 246, 255, 0.88); border-color: #DBEAFE; color: #143311; }
        .eci-t-blue .eci-tile-ico { background: #3695FF; }
        .eci-t-red { background: rgba(255, 241, 242, 0.88); border-color: #FFE4E6; color: #E11D48; }
        .eci-t-red .eci-tile-ico { background: #F04452; }
        .eci-t-orange { background: rgba(255, 247, 237, 0.9); border-color: #FFEDD5; color: #D97706; }
        .eci-t-orange .eci-tile-ico { background: #F59E36; }
        .eci-t-green { background: rgba(236, 253, 245, 0.88); border-color: #D1FAE5; color: #059669; }
        .eci-t-green .eci-tile-ico { background: #16B981; }
        .eci-t-indigo { background: rgba(238, 242, 255, 0.88); border-color: #E0E7FF; color: #1F4D1A; }
        .eci-t-indigo .eci-tile-ico { background: #1F4D1A; }
        .eci-t-gray { background: rgba(241, 245, 249, 0.88); border-color: #E2E8F0; color: #475569; }
        .eci-t-gray .eci-tile-ico { background: #8992A8; }

        /* Recent Orders & Customers Tables */
        .eci-tables-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.25rem;
            align-items: stretch;
        }
        @media (min-width: 1080px) { .eci-tables-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .eci-table-card {
            display: flex;
            flex-direction: column;
            min-height: 416px;
        }
        .eci-table-head-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 1rem 1.35rem;
            border-bottom: 1px solid #ECE7FF;
            background: linear-gradient(90deg, rgba(246, 243, 255, 0.85) 0%, rgba(255, 255, 255, 0.95) 100%);
            border-top-left-radius: 20px;
            border-top-right-radius: 20px;
        }
        .eci-view-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.36rem 0.78rem;
            border-radius: 9999px;
            background: #F4F0FF;
            border: 1px solid #DFD5FF;
            color: #143311;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            text-decoration: none;
            white-space: nowrap;
            transition: background 150ms ease, color 150ms ease;
        }
        .eci-view-pill:hover {
            background: #143311;
            color: #FFFFFF;
            border-color: #143311;
        }
        .eci-table-scroll {
            flex: 1 1 auto;
            overflow-x: auto;
            border-bottom-left-radius: 20px;
            border-bottom-right-radius: 20px;
        }
        .eci-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 11.5px; }
        .eci-thead {
            background: rgba(248, 246, 255, 0.88);
            border-bottom: 1px solid #ECE7FF;
            color: #475569;
            font-family: 'Montserrat', 'Poppins', 'Inter', sans-serif;
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .eci-table th { padding: 0.78rem 0.24rem; white-space: nowrap; }
        .eci-table td { padding: 0.95rem 0.24rem; border-bottom: 1px solid rgba(241, 245, 249, 0.95); }
        .eci-table th:first-child, .eci-table td:first-child { padding-left: 0.85rem; }
        .eci-table th:last-child, .eci-table td:last-child { padding-right: 0.85rem; }
        .eci-table tbody tr:last-child td { border-bottom: 0; }
        .eci-table tbody tr:hover { background: rgba(240, 237, 255, 0.38); }
        .eci-avatar {
            width: 30px;
            height: 30px;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 800;
            color: #FFFFFF;
            background: linear-gradient(135deg, var(--eci-violet) 0%, var(--eci-sky) 100%);
            flex-shrink: 0;
        }
        .eci-empty-art { height: 64px; width: auto; object-fit: contain; }

        /* Slide-In Right Filter Drawer */
        .eci-drawer-overlay {
            position: fixed;
            inset: 0;
            z-index: 90;
            background: rgba(17, 24, 61, 0.38);
            backdrop-filter: blur(4px);
            display: flex;
            justify-content: flex-end;
        }
        .eci-drawer-panel {
            width: min(460px, 100vw);
            height: 100vh;
            background: #FFFFFF;
            border-left: 1px solid #EAE6FF;
            box-shadow: -20px 0 50px rgba(17, 24, 61, 0.24);
            display: flex;
            flex-direction: column;
            animation: eciSlideIn 200ms ease-out;
        }
        @keyframes eciSlideIn {
            from { transform: translateX(32px); opacity: 0.6; }
            to { transform: translateX(0); opacity: 1; }
        }
        .eci-drawer-head {
            position: relative;
            z-index: 40;
            padding: 1.05rem 1.25rem;
            border-bottom: 1px solid #EFEAFF;
            background: linear-gradient(135deg, #F8F7FF 0%, #FFFFFF 100%);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .eci-drawer-body {
            flex: 1 1 auto;
            overflow-y: auto;
            padding: 1rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .eci-drawer-foot {
            padding: 0.85rem 1.25rem;
            border-top: 1px solid #EFEAFF;
            background: #FAF9FF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.55rem;
            flex-wrap: wrap;
        }
        .eci-wf-card {
            position: relative;
            border: 1.5px solid #DFD7FF;
            border-radius: 14px;
            background: #FFFFFF;
            padding: 1rem 1.05rem;
            box-shadow: 0 8px 22px -14px rgba(113, 59, 255, 0.25);
        }
        .eci-wf-card:hover,
        .eci-wf-card:focus-within,
        .eci-wf-card-soft:hover,
        .eci-wf-card-soft:focus-within {
            z-index: 25;
        }
        .eci-wf-card-soft {
            position: relative;
            border: 1.5px solid #DCD2FF;
            border-radius: 14px;
            background: linear-gradient(135deg, #F8F6FF 0%, #FFFFFF 100%);
            padding: 0.95rem 1.05rem;
        }
        .eci-wf-section-title {
            font-size: 12.5px;
            font-weight: 800;
            letter-spacing: 0.03em;
            color: #0F172A;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .eci-wf-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (max-width: 440px) { .eci-wf-grid { grid-template-columns: 1fr; } }
        .eci-wf-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            border-radius: 9999px;
            padding: 0.22rem 0.62rem;
            font-size: 11px;
            font-weight: 800;
            line-height: 1.2;
        }
        .eci-wf-badge-unsaved { background: #FEF3C7; color: #92400E; }
        .eci-wf-badge-saved { background: #E6F2E3; color: #4C1D95; }
        .eci-wf-badge-applied { background: #DCFCE7; color: #166534; }
        .eci-wf-search-wrap { position: relative; }
        .eci-wf-search-btn {
            width: 100%;
            border-radius: 10px;
            border: 1.5px solid #D5CBFF;
            background: #FFFFFF;
            padding: 0.52rem 0.75rem;
            font-size: 13px;
            font-weight: 600;
            color: #0F172A;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
            text-align: left;
            cursor: pointer;
        }
        .eci-wf-search-btn:hover { border-color: #9D85FF; }
        .eci-wf-search-pop {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            z-index: 40;
            border: 1.5px solid #D5CBFF;
            border-radius: 12px;
            background: #FFFFFF;
            padding: 0.5rem;
            box-shadow: 0 14px 32px -12px rgba(17, 24, 61, 0.28);
        }
        .eci-wf-search-opt {
            width: 100%;
            border: 0;
            background: transparent;
            border-radius: 8px;
            padding: 0.44rem 0.6rem;
            font-size: 12.5px;
            font-weight: 600;
            color: #0F172A;
            text-align: left;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
        }
        .eci-wf-search-opt:hover, .eci-wf-search-opt.is-selected {
            background: #EBF5E8;
            color: #143311;
        }
        .eci-wf-saved-item {
            border: 1.5px solid #E2DAFF;
            border-radius: 12px;
            background: #FAF9FF;
            padding: 0.75rem 0.85rem;
            display: flex;
            flex-direction: column;
            gap: 0.48rem;
        }
        .eci-wf-chip {
            display: inline-flex;
            align-items: center;
            border-radius: 9999px;
            background: #FFFFFF;
            border: 1px solid #B8D8B2;
            color: #3B0764;
            padding: 0.2rem 0.58rem;
            font-size: 11.5px;
            font-weight: 700;
        }
        .eci-wf-mini-btn {
            border: 1px solid #B8D8B2;
            border-radius: 8px;
            background: #FFFFFF;
            color: #4C1D95;
            padding: 0.26rem 0.62rem;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .eci-wf-mini-btn:hover { background: #EBF5E8; }
        .eci-wf-mini-btn-danger {
            border-color: #FDA4AF;
            color: #BE123C;
        }
        .eci-wf-mini-btn-danger:hover { background: #FFF1F2; }
        .eci-d-label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 0.3rem;
        }
        .eci-d-input, .eci-d-select {
            width: 100%;
            border-radius: 10px;
            border: 1.5px solid #D5CBFF;
            background: #FFFFFF;
            padding: 0.52rem 0.75rem;
            font-size: 13px;
            font-weight: 600;
            color: #0F172A;
        }
        .eci-d-input:focus, .eci-d-select:focus {
            outline: none;
            border-color: var(--eci-violet);
            box-shadow: 0 0 0 3px rgba(113, 59, 255, 0.14);
        }
        .eci-btn-violet {
            border: 0;
            border-radius: 10px;
            padding: 0.52rem 1.05rem;
            background: linear-gradient(135deg, #7C4DFF, #143311);
            color: #FFFFFF;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 8px 18px -6px rgba(113, 59, 255, 0.52);
            transition: transform 120ms ease, box-shadow 120ms ease;
        }
        .eci-btn-violet:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px -6px rgba(113, 59, 255, 0.62);
        }
        .eci-btn-ghost {
            border: 1px solid #DCD4FF;
            border-radius: 10px;
            padding: 0.5rem 0.85rem;
            background: #FFFFFF;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .eci-btn-ghost:hover { background: #F6F4FF; }
    </style>

    {{-- 1. Hero Welcome Row + Global Date Range Dropdown + Filter Drawer Trigger --}}
    <section class="eci-top-ambient">
        <div class="eci-hero-grid">
            <div class="eci-hero-copy">
                <h1 class="eci-hero-title eci-h-caps">
                    <span>Welcome Back, Admin</span>
                    <span class="eci-info-wrap" tabindex="0" aria-label="Dashboard period details">
                        <span class="eci-info-dot" aria-hidden="true">i</span>
                        <span class="eci-info-tip eci-info-tip-bottom" role="tooltip">
                            {{ $activeRangeLabel }} &middot; {{ $periodRange['from'] }} – {{ $periodRange['to'] }}
                        </span>
                    </span>
                </h1>
                @if ($dateError)
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $dateError }}</p>
                @endif
            </div>

            <div class="eci-hero-stage" aria-hidden="true">
                <div class="eci-hero-floor"></div>
                <img src="{{ asset('assets/admin-theme/illustrations/hero-cart.webp') }}" alt="" class="eci-hero-cart-img" loading="eager" decoding="async" />
            </div>

            <div class="eci-header-controls">
                <div class="eci-range-wrap" role="group" aria-label="Dashboard global date range">
                    <button
                        type="button"
                        @click="rangeOpen = !rangeOpen"
                        class="eci-range-trigger"
                    >
                        <x-filament::icon icon="heroicon-o-calendar-days" class="size-4" style="color: #143311;" />
                        <span>{{ $activeRangeLabel }}</span>
                        <x-filament::icon icon="heroicon-m-chevron-down" class="size-4 text-slate-400" />
                    </button>

                    <div x-show="rangeOpen" x-cloak @click.outside="rangeOpen = false" class="eci-range-pop">
                        <div class="space-y-1">
                            @foreach ($periodLabels as $key => $label)
                                <button
                                    type="button"
                                    wire:click="setPeriod('{{ $key }}')"
                                    @click="rangeOpen = false; showCustomInputs = false"
                                    @class(['eci-range-opt', 'is-active' => $period === $key])
                                >
                                    <span>{{ $label }}</span>
                                    @if ($period === $key)
                                        <span>&#10003;</span>
                                    @endif
                                </button>
                            @endforeach

                            <button
                                type="button"
                                @click="showCustomInputs = !showCustomInputs"
                                @class(['eci-range-opt', 'is-active' => $period === 'custom'])
                            >
                                <span>Custom Range</span>
                                <span>{{ $period === 'custom' ? '✓' : '▸' }}</span>
                            </button>
                        </div>

                        <div x-show="showCustomInputs" class="mt-2.5 space-y-2 border-t border-slate-100 pt-2.5 text-xs">
                            <label class="block">
                                <span class="font-semibold text-slate-600">Start Date</span>
                                <input type="date" wire:model="customFrom" class="eci-d-input mt-0.5" />
                            </label>
                            <label class="block">
                                <span class="font-semibold text-slate-600">End Date</span>
                                <input type="date" wire:model="customTo" class="eci-d-input mt-0.5" />
                            </label>
                            @if ($dateError)
                                <p class="text-[11px] font-semibold text-rose-600">{{ $dateError }}</p>
                            @endif
                            <div class="flex gap-2">
                                <button type="button" wire:click="resetCustomRange" @click="rangeOpen = false; showCustomInputs = false" class="eci-btn-ghost flex-1">
                                    Reset
                                </button>
                                <button type="button" wire:click="applyCustomRange" class="eci-btn-violet flex-1">
                                    Apply
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    wire:click="openFilterDrawer"
                    class="eci-filter-trigger"
                    title="Open Dashboard Filters"
                >
                    <x-filament::icon icon="heroicon-o-adjustments-horizontal" class="size-4" style="color: #143311;" />
                    <span>Filters</span>
                    @if ($activeFilterCount > 0)
                        <span class="eci-filter-badge">{{ $activeFilterCount }}</span>
                    @endif
                </button>
            </div>
        </div>
    </section>

    {{-- 2. Primary 4 KPI Cards --}}
    <section class="eci-kpi-grid">
        <a href="{{ $urls['orders'] }}" class="eci-card eci-kpi-card eci-kpi-violet">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <span class="eci-kpi-badge" style="background: linear-gradient(135deg, #2D6A27, #143311); box-shadow: 0 12px 22px -6px rgba(113, 59, 255, 0.55);">
                    <x-filament::icon icon="heroicon-o-currency-rupee" class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="eci-h-caps text-[10.5px] text-slate-500">Total Revenue</p>
                    <p class="eci-kpi-val">{{ $metrics['revenue']['range'] }}</p>
                    <p class="mt-0.5 whitespace-nowrap text-[10.5px] font-semibold" style="color: {{ $metrics['revenue']['trend'] !== 'down' ? '#16B981' : '#F04452' }};">
                        {{ $metrics['revenue']['trend'] !== 'down' ? '↗' : '↘' }} {{ $metrics['revenue']['growth'] }}
                    </p>
                </div>
            </div>
            <svg width="48" height="26" viewBox="0 0 88 32" style="width: 48px; height: 26px;" class="shrink-0 overflow-visible">
                <path d="{{ $metrics['revenue']['spark']['line'] }}" fill="none" stroke="#1F4D1A" stroke-width="2.2" stroke-linecap="round" />
            </svg>
        </a>

        <a href="{{ $urls['orders'] }}" class="eci-card eci-kpi-card eci-kpi-blue">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <span class="eci-kpi-badge" style="background: linear-gradient(135deg, #38BDF8, #1F4D1A); box-shadow: 0 12px 22px -6px rgba(54, 149, 255, 0.52);">
                    <x-filament::icon icon="heroicon-o-shopping-cart" class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="eci-h-caps text-[10.5px] text-slate-500">Total Orders</p>
                    <p class="eci-kpi-val">{{ $metrics['orders']['range'] }}</p>
                    <p class="mt-0.5 whitespace-nowrap text-[10.5px] font-semibold" style="color: {{ $metrics['orders']['trend'] !== 'down' ? '#16B981' : '#F04452' }};">
                        {{ $metrics['orders']['trend'] !== 'down' ? '↗' : '↘' }} {{ $metrics['orders']['growth'] }}
                    </p>
                </div>
            </div>
            <svg width="48" height="26" viewBox="0 0 88 32" style="width: 48px; height: 26px;" class="shrink-0 overflow-visible">
                <path d="{{ $metrics['orders']['spark']['line'] }}" fill="none" stroke="#3695FF" stroke-width="2.2" stroke-linecap="round" />
            </svg>
        </a>

        <a href="{{ $urls['products'] }}" class="eci-card eci-kpi-card eci-kpi-green">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <span class="eci-kpi-badge" style="background: linear-gradient(135deg, #34D399, #059669); box-shadow: 0 12px 22px -6px rgba(22, 185, 129, 0.48);">
                    <x-filament::icon icon="heroicon-o-cube" class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="eci-h-caps text-[10.5px] text-slate-500">Total Products</p>
                    <p class="eci-kpi-val">{{ $metrics['products']['total'] }}</p>
                    <p class="mt-0.5 whitespace-nowrap text-[10.5px] font-semibold text-emerald-600">
                        +{{ number_format($metrics['products']['added_in_period']) }} new
                    </p>
                </div>
            </div>
            <svg width="48" height="26" viewBox="0 0 88 32" style="width: 48px; height: 26px;" class="shrink-0 overflow-visible">
                <path d="{{ $metrics['products']['spark']['line'] }}" fill="none" stroke="#18B77B" stroke-width="2.2" stroke-linecap="round" />
            </svg>
        </a>

        <a href="{{ $urls['customers'] }}" class="eci-card eci-kpi-card eci-kpi-orange">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <span class="eci-kpi-badge" style="background: linear-gradient(135deg, #FBBF24, #EA580C); box-shadow: 0 12px 22px -6px rgba(245, 158, 54, 0.5);">
                    <x-filament::icon icon="heroicon-o-users" class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="eci-h-caps text-[10.5px] text-slate-500">Total Customers</p>
                    <p class="eci-kpi-val">{{ $metrics['customers']['total'] }}</p>
                    <p class="mt-0.5 whitespace-nowrap text-[10.5px] font-semibold text-emerald-600">
                        +{{ number_format($metrics['customers']['new_in_period']) }} new
                    </p>
                </div>
            </div>
            <svg width="48" height="26" viewBox="0 0 88 32" style="width: 48px; height: 26px;" class="shrink-0 overflow-visible">
                <path d="{{ $metrics['customers']['spark']['line'] }}" fill="none" stroke="#F59E36" stroke-width="2.2" stroke-linecap="round" />
            </svg>
        </a>
    </section>

    {{-- 3. Unified Analytics & Intelligence Panel --}}
    <section class="eci-analytics-section">
        <div class="eci-card eci-card-wave-br eci-analytics-card">
            {{-- Panel Header: Single Bold Uppercase Heading + Hover Info Tooltip + Chart Type Dropdown --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl text-white" style="background: linear-gradient(135deg, #1F4D1A, #143311); box-shadow: 0 8px 18px -6px rgba(113, 59, 255, 0.55);">
                        <x-filament::icon icon="heroicon-o-chart-bar-square" class="size-5" />
                    </span>
                    <div class="flex items-center gap-2">
                        <h2 class="eci-h-caps text-base">Analytics</h2>
                        <span class="eci-info-wrap" tabindex="0" aria-label="Analytics section overview">
                            <span class="eci-info-dot" aria-hidden="true">i</span>
                            <span class="eci-info-tip eci-info-tip-right" role="tooltip">
                                {{ $chartTypeOptions[$chartType] ?? 'Sales & Orders' }} &middot; {{ $activeRangeLabel }}. Hover or click chart points to inspect metrics.
                            </span>
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <select
                        id="analytics-chart-selector"
                        aria-label="Select chart type"
                        wire:model.live="chartType"
                        class="eci-chart-type-select"
                    >
                        @foreach ($chartTypeOptions as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Interactive Analytics Chart Body --}}
            <div class="eci-analytics-body" wire:key="unified-chart-{{ $chartType }}">
                @if ($chartType === 'revenue_trend' || $chartType === 'orders_trend')
                    @if ($chartType === 'revenue_trend')
                    <div class="eci-trend-summary">
                        <div class="eci-trend-pills">
                            <span class="eci-trend-pill">
                                <span class="size-2.5 rounded-sm" style="background: #1F4D1A;"></span>
                                TOTAL SALES:
                                <strong>{{ $performance['total_revenue_formatted'] }}</strong>
                            </span>
                            <span class="eci-trend-pill">
                                PERIOD AVG:
                                <strong>{{ $performance['avg_daily_rev_formatted'] }}</strong>
                            </span>
                            <span class="eci-trend-pill">
                                AVG ORDER VALUE:
                                <strong>{{ $performance['avg_order_value_formatted'] }}</strong>
                            </span>
                            <span class="eci-trend-pill">
                                PEAK ({{ $performance['peak_rev_label'] }}):
                                <strong class="text-emerald-700">{{ $performance['peak_rev_formatted'] }}</strong>
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-sm" style="background: #1F4D1A;"></span>
                                <span>3D Sales Bars</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-0.5 w-3.5 rounded-full" style="background: #10B981;"></span>
                                <span>3-Period Avg</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-0.5 w-3.5 border-t-2 border-dashed" style="border-color: #F59E0B;"></span>
                                <span>Period Avg</span>
                            </span>
                        </div>
                    </div>

                    <div class="relative w-full rounded-2xl border border-violet-100/80 bg-white/80 p-3 sm:p-4">
                        <svg viewBox="0 0 1200 326" class="eci-perf-svg" role="img" aria-label="3D Sales bar chart with moving average and period benchmark">
                            <defs>
                                <linearGradient id="eci3DBarBlue" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#4E8A3E" />
                                    <stop offset="100%" stop-color="#143311" />
                                </linearGradient>
                                <linearGradient id="eci3DBarSelected" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#F59E0B" />
                                    <stop offset="100%" stop-color="#D97706" />
                                </linearGradient>
                            </defs>

                            {{-- Horizontal Gridlines + Y-Axis --}}
                            @foreach ([30, 90.5, 151, 211.5, 272] as $lineIdx => $yPos)
                                <line x1="64" y1="{{ $yPos }}" x2="1156" y2="{{ $yPos }}" stroke="#E2E8F0" stroke-dasharray="3 3" stroke-width="1" />
                                <text x="54" y="{{ $yPos + 4 }}" text-anchor="end" fill="#475569" font-size="13" font-weight="700">
                                    {{ $performance['revYLabels'][$lineIdx] ?? '0' }}
                                </text>
                            @endforeach

                            {{-- Baseline Shelf (3D floor edge) --}}
                            <line x1="64" y1="272" x2="1156" y2="272" stroke="#CBD5E1" stroke-width="1.5" />

                            @if ($selectedTrendPoint !== null)
                                <line x1="{{ $selectedTrendPoint['x'] }}" y1="22" x2="{{ $selectedTrendPoint['x'] }}" y2="272" stroke="#1F4D1A" stroke-dasharray="4 3" stroke-width="1.6" opacity="0.6" />
                            @endif

                            {{-- 3D Extruded Sales Columns --}}
                            @foreach ($performance['chartPoints'] as $idx => $pt)
                                @php
                                    $isSel = $selectedTrendPointIndex === $idx;
                                    $barOpacity = ($selectedTrendPointIndex !== null && ! $isSel) ? '0.38' : '1';
                                    $frontFill = $isSel ? 'url(#eci3DBarSelected)' : 'url(#eci3DBarBlue)';
                                    $topColor = $isSel ? '#FCD34D' : '#93C5FD';
                                    $sideColor = $isSel ? '#B45309' : '#1E3A8A';
                                @endphp
                                <g class="cursor-pointer" style="opacity: {{ $barOpacity }}; transition: opacity 150ms ease;" @mouseenter="hoveredPoint = {{ $idx }}" @mouseleave="hoveredPoint = null" wire:click="selectTrendPoint({{ $idx }})">
                                    <rect x="{{ $pt['bar_x'] - 4 }}" y="20" width="{{ $pt['bar_w'] + $pt['depth_x'] + 8 }}" height="254" fill="transparent" />
                                    @if ($pt['bar_h'] > 0)
                                        <polygon points="{{ $pt['rev_top_pts'] }}" fill="{{ $topColor }}" />
                                        <polygon points="{{ $pt['rev_side_pts'] }}" fill="{{ $sideColor }}" />
                                        <rect
                                            x="{{ $pt['bar_x'] }}"
                                            y="{{ $pt['bar_y'] }}"
                                            width="{{ $pt['bar_w'] }}"
                                            height="{{ $pt['bar_h'] }}"
                                            fill="{{ $frontFill }}"
                                        />
                                    @else
                                        <rect x="{{ $pt['bar_x'] }}" y="269" width="{{ $pt['bar_w'] }}" height="3" fill="#CBD5E1" rx="1.5" />
                                    @endif
                                </g>
                            @endforeach

                            {{-- Period Average Benchmark Dashed Reference Line --}}
                            @if ($performance['hasRevenueData'])
                                <line x1="64" y1="{{ $performance['avgRevY'] }}" x2="1156" y2="{{ $performance['avgRevY'] }}" stroke="#F59E0B" stroke-width="1.8" stroke-dasharray="6 4" opacity="0.88" style="pointer-events: none;" />
                            @endif

                            {{-- Rolling Moving Average Line + Nodes --}}
                            @if ($performance['hasRevenueData'] && $performance['revMaPath'] !== '')
                                <path d="{{ $performance['revMaPath'] }}" fill="none" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" opacity="0.82" style="pointer-events: none;" />
                                <path d="{{ $performance['revMaPath'] }}" fill="none" stroke="#10B981" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" style="pointer-events: none;" />
                                @foreach ($performance['chartPoints'] as $pt)
                                    <circle cx="{{ $pt['x'] }}" cy="{{ $pt['rev_ma_y'] }}" r="3.6" fill="#10B981" stroke="#FFFFFF" stroke-width="1.5" style="pointer-events: none;" />
                                @endforeach
                            @endif

                            @if ($performance['hasRevenueData'])
                                <rect x="1046" y="{{ max(8, $performance['avgRevY'] - 24) }}" width="108" height="20" rx="6" fill="#FEF3C7" stroke="#F59E0B" stroke-width="1" style="pointer-events: none;" />
                                <text x="1100" y="{{ max(21, $performance['avgRevY'] - 11) }}" text-anchor="middle" fill="#92400E" font-size="11" font-weight="800" style="pointer-events: none;">
                                    AVG {{ $performance['avg_daily_rev_formatted'] }}
                                </text>
                            @endif

                            {{-- X-Axis Labels --}}
                            @php
                                $totalPts = count($performance['chartPoints']);
                                $labelStep = max(1, (int) ceil($totalPts / 10));
                            @endphp
                            @foreach ($performance['chartPoints'] as $idx => $pt)
                                @if ($totalPts <= 12 || ($idx % $labelStep === 0 && ($totalPts - 1 - $idx) >= max(2, (int) floor($labelStep / 2))) || $idx === $totalPts - 1)
                                    <text x="{{ $pt['x'] }}" y="302" text-anchor="middle" fill="#475569" font-size="12.5" font-weight="600">
                                        {{ $pt['label'] }}
                                    </text>
                                @endif
                            @endforeach

                            {{-- Hover Tooltip --}}
                            @foreach ($performance['chartPoints'] as $idx => $pt)
                                <g x-show="hoveredPoint === {{ $idx }}" x-cloak style="pointer-events: none;">
                                    @php $tipX = min(978, max(68, $pt['x'] - 102)); @endphp
                                    <g transform="translate({{ $tipX }}, 8)">
                                        <rect width="208" height="84" rx="11" fill="#111111" />
                                        <text x="14" y="21" fill="#E0D7FF" font-size="11.5" font-weight="700">{{ $pt['full_label'] }}</text>
                                        <text x="14" y="40" fill="#FFFFFF" font-size="14" font-weight="800">{{ $pt['rev_formatted'] }}</text>
                                        <text x="14" y="57" fill="#34D399" font-size="11.5" font-weight="700">3-Period Avg: {{ $pt['rev_ma_formatted'] }}</text>
                                        <text x="14" y="73" fill="#93C5FD" font-size="11" font-weight="600">{{ $pt['ord_formatted'] }} &bull; AOV {{ $pt['aov_formatted'] }}</text>
                                    </g>
                                </g>
                            @endforeach
                        </svg>
                    </div>

                @elseif ($chartType === 'orders_trend')
                    <div class="eci-trend-summary">
                        <div class="eci-trend-pills">
                            <span class="eci-trend-pill">
                                <span class="size-2.5 rounded-full" style="background: #1F4D1A;"></span>
                                TOTAL ORDERS:
                                <strong>{{ number_format($performance['total_orders']) }}</strong>
                            </span>
                            <span class="eci-trend-pill">
                                PERIOD AVG:
                                <strong>{{ $performance['avg_daily_orders_formatted'] }} orders</strong>
                            </span>
                            <span class="eci-trend-pill">
                                DELIVERED:
                                <strong class="text-emerald-700">{{ number_format($performance['fulfilled_orders']) }} ({{ $performance['fulfilled_rate'] }}%)</strong>
                            </span>
                            <span class="eci-trend-pill">
                                PEAK ({{ $performance['peak_ord_label'] }}):
                                <strong class="text-violet-700">{{ number_format($performance['peak_ord_count']) }} orders</strong>
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3.5 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-full" style="background: #1F4D1A;"></span>
                                <span>Order Volume</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-0.5 w-3.5 rounded-full" style="background: #10B981;"></span>
                                <span>3-Period Avg</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-0.5 w-3.5 border-t-2 border-dashed" style="border-color: #F59E0B;"></span>
                                <span>Period Avg</span>
                            </span>
                        </div>
                    </div>

                    <div class="relative w-full rounded-2xl border border-violet-100/80 bg-white/80 p-3 sm:p-4">
                        <svg viewBox="0 0 1200 326" class="eci-perf-svg" role="img" aria-label="Orders volume area and line chart with 3-period average">
                            <defs>
                                <linearGradient id="eciOrdVioletArea" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#1F4D1A" stop-opacity="0.32" />
                                    <stop offset="70%" stop-color="#2D6A27" stop-opacity="0.10" />
                                    <stop offset="100%" stop-color="#1F4D1A" stop-opacity="0.01" />
                                </linearGradient>
                            </defs>

                            {{-- Horizontal Gridlines + Y-Axis --}}
                            @foreach ([30, 90.5, 151, 211.5, 272] as $lineIdx => $yPos)
                                <line x1="64" y1="{{ $yPos }}" x2="1156" y2="{{ $yPos }}" stroke="#E2E8F0" stroke-dasharray="3 3" stroke-width="1" />
                                <text x="54" y="{{ $yPos + 4 }}" text-anchor="end" fill="#475569" font-size="13" font-weight="700">
                                    {{ $performance['ordYLabels'][$lineIdx] ?? '0' }}
                                </text>
                            @endforeach

                            {{-- Baseline --}}
                            <line x1="64" y1="272" x2="1156" y2="272" stroke="#CBD5E1" stroke-width="1.5" />

                            @if ($selectedTrendPoint !== null)
                                <line x1="{{ $selectedTrendPoint['x'] }}" y1="22" x2="{{ $selectedTrendPoint['x'] }}" y2="272" stroke="#1F4D1A" stroke-dasharray="4 3" stroke-width="1.6" opacity="0.6" />
                            @endif

                            {{-- Smooth Filled Gradient Area Under Order Volume Line --}}
                            @if ($performance['hasOrderChartData'] && $performance['ordAreaPath'] !== '')
                                <path d="{{ $performance['ordAreaPath'] }}" fill="url(#eciOrdVioletArea)" style="pointer-events: none;" />
                            @endif

                            {{-- Period Average Dashed Reference Line --}}
                            @if ($performance['hasOrderChartData'])
                                <line x1="64" y1="{{ $performance['avgOrdY'] }}" x2="1156" y2="{{ $performance['avgOrdY'] }}" stroke="#F59E0B" stroke-width="1.8" stroke-dasharray="6 4" opacity="0.88" style="pointer-events: none;" />
                            @endif

                            {{-- 3-Period Rolling Average Smooth Line --}}
                            @if ($performance['hasOrderChartData'] && $performance['ordMaPath'] !== '')
                                <path d="{{ $performance['ordMaPath'] }}" fill="none" stroke="#10B981" stroke-width="2.4" stroke-dasharray="6 4" stroke-linecap="round" stroke-linejoin="round" opacity="0.9" style="pointer-events: none;" />
                            @endif

                            {{-- Primary Orders Trend Line --}}
                            @if ($performance['hasOrderChartData'] && $performance['ordLinePath'] !== '')
                                <path d="{{ $performance['ordLinePath'] }}" fill="none" stroke="#FFFFFF" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" opacity="0.85" style="pointer-events: none;" />
                                <path d="{{ $performance['ordLinePath'] }}" fill="none" stroke="#143311" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" style="pointer-events: none;" />
                            @endif

                            {{-- Interactive Circular Data Nodes & Hit Zones --}}
                            @foreach ($performance['chartPoints'] as $idx => $pt)
                                @php
                                    $isSel = $selectedTrendPointIndex === $idx;
                                    $nodeOpacity = ($selectedTrendPointIndex !== null && ! $isSel) ? '0.42' : '1';
                                @endphp
                                <g class="cursor-pointer" style="opacity: {{ $nodeOpacity }}; transition: opacity 150ms ease;" @mouseenter="hoveredPoint = {{ $idx }}" @mouseleave="hoveredPoint = null" wire:click="selectTrendPoint({{ $idx }})">
                                    <rect x="{{ $pt['bar_x'] - 5 }}" y="20" width="{{ $pt['bar_w'] + 10 }}" height="254" fill="transparent" />
                                    <line x1="{{ $pt['x'] }}" y1="{{ $pt['ord_y'] }}" x2="{{ $pt['x'] }}" y2="272" stroke="#1F4D1A" stroke-width="1" stroke-dasharray="2 3" opacity="0.28" />
                                    <circle
                                        cx="{{ $pt['x'] }}"
                                        cy="{{ $pt['ord_y'] }}"
                                        r="{{ $isSel ? 7 : ($pt['order_count'] > 0 ? 5.2 : 3.4) }}"
                                        fill="{{ $isSel ? '#F59E0B' : ($pt['order_count'] > 0 ? '#1F4D1A' : '#CBD5E1') }}"
                                        stroke="#FFFFFF"
                                        stroke-width="2.2"
                                    />
                                </g>
                            @endforeach

                            {{-- Period Average Pill Rendered On Top of Lines --}}
                            @if ($performance['hasOrderChartData'])
                                <rect x="1038" y="{{ max(8, $performance['avgOrdY'] - 24) }}" width="116" height="20" rx="6" fill="#FEF3C7" stroke="#F59E0B" stroke-width="1" style="pointer-events: none;" />
                                <text x="1096" y="{{ max(21, $performance['avgOrdY'] - 11) }}" text-anchor="middle" fill="#92400E" font-size="11" font-weight="800" style="pointer-events: none;">
                                    AVG {{ $performance['avg_daily_orders_formatted'] }} orders
                                </text>
                            @endif

                            {{-- X-Axis Labels --}}
                            @php
                                $totalPts = count($performance['chartPoints']);
                                $labelStep = max(1, (int) ceil($totalPts / 10));
                            @endphp
                            @foreach ($performance['chartPoints'] as $idx => $pt)
                                @if ($totalPts <= 12 || ($idx % $labelStep === 0 && ($totalPts - 1 - $idx) >= max(2, (int) floor($labelStep / 2))) || $idx === $totalPts - 1)
                                    <text x="{{ $pt['x'] }}" y="302" text-anchor="middle" fill="#475569" font-size="12.5" font-weight="600">
                                        {{ $pt['label'] }}
                                    </text>
                                @endif
                            @endforeach

                            {{-- Hover Tooltip --}}
                            @foreach ($performance['chartPoints'] as $idx => $pt)
                                <g x-show="hoveredPoint === {{ $idx }}" x-cloak style="pointer-events: none;">
                                    @php $tipX = min(960, max(68, $pt['x'] - 108)); @endphp
                                    <g transform="translate({{ $tipX }}, 8)">
                                        <rect width="218" height="84" rx="11" fill="#111111" />
                                        <text x="14" y="21" fill="#E0D7FF" font-size="11.5" font-weight="700">{{ $pt['full_label'] }}</text>
                                        <text x="14" y="40" fill="#FFFFFF" font-size="14" font-weight="800">{{ $pt['ord_formatted'] }}</text>
                                        <text x="14" y="57" fill="#34D399" font-size="11.5" font-weight="700">3-Period Avg: {{ $pt['ord_ma'] }} orders</text>
                                        <text x="14" y="73" fill="#93C5FD" font-size="11" font-weight="600">Sales: {{ $pt['rev_formatted'] }} &bull; AOV {{ $pt['aov_formatted'] }}</text>
                                    </g>
                                </g>
                            @endforeach
                        </svg>
                    </div>
                    @endif

                    @if ($selectedTrendPoint !== null)
                        <div class="eci-selected-callout">
                            <div class="flex flex-wrap items-center gap-5 text-xs">
                                <div>
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-violet-600">Period</span>
                                    <strong class="text-sm font-extrabold text-slate-900">{{ $selectedTrendPoint['full_label'] }}</strong>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Sales</span>
                                    <strong class="text-sm font-extrabold text-slate-900">{{ $selectedTrendPoint['rev_formatted'] }}</strong>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Orders</span>
                                    <strong class="text-sm font-extrabold text-slate-900">{{ number_format($selectedTrendPoint['order_count']) }}</strong>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Avg Order Value</span>
                                    <strong class="text-sm font-extrabold text-slate-900">{{ $selectedTrendPoint['aov_formatted'] }}</strong>
                                </div>
                            </div>
                            <button type="button" wire:click="clearTrendPoint" class="rounded-lg bg-violet-100 px-3 py-1.5 text-xs font-bold text-violet-700 hover:bg-violet-200">
                                Clear selection
                            </button>
                        </div>
                    @endif

                @elseif ($chartType === 'order_status' || $chartType === 'order_status_pie')
                    @php $isPieMode = $chartType === 'order_status_pie'; @endphp
                    @if (! $orderDistribution['hasData'])
                        <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-violet-200 bg-violet-50/40 px-5 py-10 text-center">
                            <p class="text-sm font-bold text-slate-800">No orders in selected range</p>
                            <a href="{{ $urls['orders'] }}" class="eci-btn-violet" style="text-decoration: none;">View Orders &rarr;</a>
                        </div>
                    @else
                        @php $singleOrderArc = count($orderDistribution['arcs']) === 1; @endphp
                        <div class="eci-split-panel">
                            {{-- Left: Big Interactive SVG Order Status Donut OR Solid Pie Chart --}}
                            <div class="eci-dd-stage" style="padding: 1.5rem 1.25rem; min-height: 390px;">
                                <svg viewBox="0 0 260 260" style="width: 345px; height: 345px; max-width: 100%; overflow: visible;" role="img" aria-label="{{ $isPieMode ? 'Order status pie chart' : 'Order status donut chart' }}">
                                    @foreach ($orderDistribution['arcs'] as $arc)
                                        @php
                                            $opacity = $arc['dimmed'] ? '0.24' : '1';
                                            $stroke = $arc['active'] ? '#111111' : ($singleOrderArc ? 'none' : '#FFFFFF');
                                            $sw = $arc['active'] ? '2.5' : ($singleOrderArc ? '0' : '1.4');
                                        @endphp
                                        <path
                                            d="{{ $isPieMode ? $arc['pie_path'] : $arc['path'] }}"
                                            fill="{{ $arc['color'] }}"
                                            fill-rule="evenodd"
                                            stroke="{{ $stroke }}"
                                            stroke-width="{{ $sw }}"
                                            style="opacity: {{ $opacity }};"
                                            class="eci-dd-arc"
                                            @mouseenter="donutHover = '{{ e($arc['label']) }} &bull; {{ number_format($arc['count']) }} orders ({{ $arc['pct'] }}%)'"
                                            @mouseleave="donutHover = null"
                                            wire:click="toggleOrderStatusSlice('{{ $arc['key'] }}')"
                                        />
                                        @if ($isPieMode && $arc['show_pie_label'])
                                            <text
                                                x="{{ $arc['pie_label_x'] }}"
                                                y="{{ $arc['pie_label_y'] }}"
                                                text-anchor="middle"
                                                dominant-baseline="middle"
                                                fill="#FFFFFF"
                                                font-size="11.5"
                                                font-weight="800"
                                                style="pointer-events: none; text-shadow: 0 1px 3px rgba(0,0,0,0.45);"
                                            >
                                                {{ round($arc['pct']) }}%
                                            </text>
                                        @endif
                                    @endforeach

                                    @if (! $isPieMode)
                                        <circle cx="130" cy="130" r="56" fill="#FFFFFF" />
                                        <text x="130" y="125" text-anchor="middle" fill="#111111" font-size="22" font-weight="800">
                                            {{ number_format($orderDistribution['centerCount']) }}
                                        </text>
                                        <text x="130" y="143" text-anchor="middle" fill="#143311" font-size="11" font-weight="700">
                                            {{ \Illuminate\Support\Str::limit($orderDistribution['centerTitle'], 18) }}
                                        </text>
                                    @endif
                                </svg>
                                <div x-show="donutHover" x-cloak class="eci-dd-tooltip" x-text="donutHover"></div>
                            </div>

                            {{-- Right: Order Status List & Value Breakdown --}}
                            <div class="flex flex-col justify-center gap-3">
                                @if ($orderDistribution['selectedItem'])
                                    @php $sel = $orderDistribution['selectedItem']; @endphp
                                    <div class="eci-context-card flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="size-3 rounded-full" style="background: {{ $sel['color'] }};"></span>
                                            <span class="text-sm font-extrabold text-slate-900">{{ $sel['label'] }}: {{ number_format($sel['count']) }} Orders ({{ $sel['revenue_formatted'] }})</span>
                                        </div>
                                        <button type="button" wire:click="clearOrderStatusSelection" class="rounded-lg bg-violet-100 px-2.5 py-1 text-[11px] font-bold text-violet-700 hover:bg-violet-200">
                                            Clear selection
                                        </button>
                                    </div>
                                @endif

                                <div class="eci-status-list">
                                    @foreach ($orderDistribution['items'] as $item)
                                        <button
                                            type="button"
                                            wire:click="toggleOrderStatusSlice('{{ $item['key'] }}')"
                                            @class([
                                                'eci-status-btn',
                                                'is-selected' => $item['selected'],
                                                'is-dimmed' => $item['dimmed'],
                                            ])
                                        >
                                            <span class="flex items-center gap-2 font-semibold text-slate-800">
                                                <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $item['color'] }};"></span>
                                                <span>{{ $item['label'] }}</span>
                                            </span>
                                            <span class="flex items-center gap-3">
                                                <span class="text-[11px] font-semibold text-slate-500">{{ $item['revenue_formatted'] }}</span>
                                                <strong class="tabular-nums font-bold text-slate-900">{{ number_format($item['count']) }}</strong>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                @elseif ($chartType === 'category_distribution')
                    @if (! $categoryHierarchy['hasCategories'])
                        <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-violet-200 bg-violet-50/40 px-5 py-10 text-center">
                            <p class="text-sm font-bold text-slate-800">No categories created yet</p>
                            <a href="{{ $urls['categories'] }}" class="eci-btn-violet" style="text-decoration: none;">Manage Categories &rarr;</a>
                        </div>
                    @else
                        @php
                            $singleOuterArc = count($categoryHierarchy['outerArcs']) === 1;
                            $singleInnerArc = count($categoryHierarchy['innerArcs']) === 1;
                        @endphp
                        <div class="flex flex-col gap-3.5">
                            {{-- Compact Breadcrumb + Quick Category Selector --}}
                            <div class="eci-crumb-bar">
                                <div class="flex flex-wrap items-center gap-1">
                                    <button type="button" wire:click="clearCategorySelection" class="eci-crumb-btn">
                                        All Categories
                                    </button>
                                    @if ($categoryHierarchy['selectedParent'])
                                        <span class="text-slate-400">&rsaquo;</span>
                                        <button
                                            type="button"
                                            wire:click="selectParentCategory({{ $categoryHierarchy['selectedParent']['id'] }})"
                                            class="eci-crumb-btn"
                                        >
                                            {{ $categoryHierarchy['selectedParent']['name'] }}
                                        </button>
                                    @endif
                                    @if ($categoryHierarchy['selectedChild'])
                                        <span class="text-slate-400">&rsaquo;</span>
                                        <span class="px-1 font-bold text-slate-900">{{ $categoryHierarchy['selectedChild']['name'] }}</span>
                                    @endif
                                    @if ($chartSelectedParentCategory !== null || $chartSelectedChildCategory !== null)
                                        <button type="button" wire:click="clearCategorySelection" class="ml-2 rounded-md bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-600 hover:bg-rose-100">
                                            Back to All Categories
                                        </button>
                                    @endif
                                </div>

                                <select
                                    aria-label="Filter category analytics"
                                    wire:model.live="categoryDropdown"
                                    class="eci-d-select"
                                    style="width: auto; min-width: 195px; max-width: 250px; padding: 0.3rem 0.55rem; font-size: 11.5px;"
                                >
                                    <option value="">All Categories ({{ number_format($categoryHierarchy['totalProducts']) }})</option>
                                    @foreach ($categoryDropdownOptions as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="eci-split-panel">
                                {{-- Left: Large Double-Ring Category Donut (Zero-cut seamless rendering for single-child rings) --}}
                                <div class="eci-dd-stage" style="padding: 1.5rem 1.25rem; min-height: 410px;">
                                    <svg viewBox="0 0 260 260" style="width: 355px; height: 355px; max-width: 100%; overflow: visible;" role="img" aria-label="Hierarchical category double donut chart">
                                        @foreach ($categoryHierarchy['outerArcs'] as $arc)
                                            @php
                                                $opacity = $arc['dimmed'] ? '0.24' : '1';
                                                $stroke = $arc['active'] ? '#111111' : ($singleOuterArc ? 'none' : '#FFFFFF');
                                                $sw = $arc['active'] ? '2.2' : ($singleOuterArc ? '0' : '1.1');
                                            @endphp
                                            <path
                                                d="{{ $arc['path'] }}"
                                                fill="{{ $arc['color'] }}"
                                                fill-rule="evenodd"
                                                stroke="{{ $stroke }}"
                                                stroke-width="{{ $sw }}"
                                                style="opacity: {{ $opacity }};"
                                                class="eci-dd-arc"
                                                @mouseenter="donutHover = '{{ e($arc['name']) }} &bull; {{ $arc['count'] }} products ({{ $arc['pct'] }}%)'"
                                                @mouseleave="donutHover = null"
                                                @if ($arc['id'] !== null && ! $arc['is_direct'])
                                                    wire:click="selectChildCategory({{ $arc['id'] }}, {{ $arc['parent_id'] }})"
                                                @else
                                                    wire:click="selectParentCategory({{ $arc['parent_id'] }})"
                                                @endif
                                            />
                                        @endforeach

                                        @foreach ($categoryHierarchy['innerArcs'] as $arc)
                                            @php
                                                $opacity = $arc['dimmed'] ? '0.24' : '1';
                                                $stroke = $arc['active'] ? '#111111' : ($singleInnerArc ? 'none' : '#FFFFFF');
                                                $sw = $arc['active'] ? '2.2' : ($singleInnerArc ? '0' : '1.2');
                                            @endphp
                                            <path
                                                d="{{ $arc['path'] }}"
                                                fill="{{ $arc['color'] }}"
                                                fill-rule="evenodd"
                                                stroke="{{ $stroke }}"
                                                stroke-width="{{ $sw }}"
                                                style="opacity: {{ $opacity }};"
                                                class="eci-dd-arc"
                                                @mouseenter="donutHover = '{{ e($arc['name']) }} &bull; {{ $arc['count'] }} products ({{ $arc['pct'] }}%)'"
                                                @mouseleave="donutHover = null"
                                                wire:click="selectParentCategory({{ $arc['id'] }})"
                                            />
                                        @endforeach

                                        <circle cx="130" cy="130" r="44" fill="#FFFFFF" />
                                        <text x="130" y="122" text-anchor="middle" fill="#111111" font-size="18" font-weight="800">
                                            {{ number_format($categoryHierarchy['centerCount']) }}
                                        </text>
                                        <text x="130" y="137" text-anchor="middle" fill="#143311" font-size="9.5" font-weight="700">
                                            {{ \Illuminate\Support\Str::limit($categoryHierarchy['centerTitle'], 15) }}
                                        </text>
                                        <text x="130" y="149" text-anchor="middle" fill="#64748B" font-size="7.8" font-weight="600">
                                            {{ \Illuminate\Support\Str::limit($categoryHierarchy['centerSubtitle'], 20) }}
                                        </text>
                                    </svg>

                                    <div class="mt-2 flex items-center gap-3 text-[10.5px] font-semibold text-slate-500">
                                        <span><strong class="text-slate-800">Inner:</strong> Parents</span>
                                        <span><strong class="text-slate-800">Outer:</strong> {{ $categoryHierarchy['selectedParent'] ? $categoryHierarchy['selectedParent']['name'].' Children' : 'Children' }}</span>
                                    </div>

                                    <div x-show="donutHover" x-cloak class="eci-dd-tooltip" x-text="donutHover"></div>
                                </div>

                                {{-- Right: Balanced Full-Width Category Breakdown & Matching SKUs --}}
                                <div class="flex flex-col justify-start gap-3">
                                    @if ($categoryHierarchy['selectedChild'] !== null)
                                        <div class="eci-context-card flex flex-wrap items-center justify-between gap-2">
                                            <span class="eci-h-caps text-xs text-slate-900">{{ $categoryHierarchy['selectedChild']['name'] }}</span>
                                            <div class="flex items-center gap-2">
                                                <span class="rounded-full px-3 py-1 text-xs font-bold" style="background: linear-gradient(135deg, #1F4D1A, #143311); color: #FFFFFF; box-shadow: 0 4px 12px -4px rgba(113, 59, 255, 0.45);">
                                                    {{ number_format($categoryHierarchy['selectedChild']['count']) }} Products
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="selectParentCategory({{ $categoryHierarchy['selectedParent']['id'] }})"
                                                    class="rounded-lg bg-violet-100 px-2.5 py-1 text-[11px] font-bold text-violet-700 hover:bg-violet-200"
                                                >
                                                    &larr; {{ $categoryHierarchy['selectedParent']['name'] }}
                                                </button>
                                            </div>
                                        </div>
                                    @elseif ($categoryHierarchy['selectedParent'] !== null)
                                        <div class="eci-context-card flex flex-wrap items-center justify-between gap-2">
                                            <strong class="eci-h-caps text-xs text-slate-900">
                                                {{ $categoryHierarchy['selectedParent']['name'] }}
                                            </strong>
                                            <span class="rounded-full px-3 py-1 text-xs font-bold" style="background: linear-gradient(135deg, #1F4D1A, #143311); color: #FFFFFF; box-shadow: 0 4px 12px -4px rgba(113, 59, 255, 0.45);">
                                                {{ number_format($categoryHierarchy['selectedParent']['count']) }} Products
                                            </span>
                                        </div>

                                        @php $childCount = count($categoryHierarchy['selectedParent']['children']); @endphp
                                        <div @class(['grid gap-2.5', 'grid-cols-1' => $childCount <= 1, 'grid-cols-1 sm:grid-cols-2' => $childCount > 1])>
                                            @forelse ($categoryHierarchy['selectedParent']['children'] as $child)
                                                <button
                                                    type="button"
                                                    wire:click="selectChildCategory({{ $child['id'] }}, {{ $child['parent_id'] }})"
                                                    class="eci-cat-row"
                                                >
                                                    <div class="flex items-center justify-between text-xs">
                                                        <span class="flex items-center gap-1.5 font-bold text-slate-800">
                                                            <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $child['color'] }};"></span>
                                                            <span class="truncate">{{ $child['name'] }}</span>
                                                        </span>
                                                        <span class="font-extrabold text-slate-900">{{ number_format($child['count']) }} ({{ $child['pct_of_parent'] }}%)</span>
                                                    </div>
                                                    <div class="eci-cat-progress-bg">
                                                        <div class="eci-cat-progress-fill" style="width: {{ max(3, min(100, $child['pct_of_parent'])) }}%; background: {{ $child['color'] }};"></div>
                                                    </div>
                                                </button>
                                            @empty
                                                <div class="rounded-xl border border-violet-100 bg-violet-50/40 p-3 text-xs text-slate-600">
                                                    <strong>{{ $categoryHierarchy['selectedParent']['name'] }}</strong> has no child subcategories.
                                                </div>
                                            @endforelse
                                        </div>
                                    @else
                                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                            @foreach ($categoryHierarchy['tree'] as $parent)
                                                <button
                                                    type="button"
                                                    wire:click="selectParentCategory({{ $parent['id'] }})"
                                                    class="eci-cat-row"
                                                >
                                                    <div class="flex items-center justify-between text-xs">
                                                        <span class="flex items-center gap-1.5 font-bold text-slate-800">
                                                            <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $parent['color'] }};"></span>
                                                            <span class="truncate">{{ $parent['name'] }}</span>
                                                        </span>
                                                        <span class="font-bold text-slate-900">{{ number_format($parent['count']) }} ({{ $parent['pct'] }}%)</span>
                                                    </div>
                                                    <div class="eci-cat-progress-bg">
                                                        <div class="eci-cat-progress-fill" style="width: {{ max(3, min(100, $parent['pct'])) }}%; background: {{ $parent['color'] }};"></div>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </section>

    {{-- 4. Three Section-Scoped Interactive Statistics Cards --}}
    <section class="eci-stats-grid">
        {{-- Product & Categories --}}
        <article class="eci-card p-5">
            <div class="eci-panel-head">
                <div class="eci-panel-title-wrap">
                    <span class="eci-panel-ico" style="background: linear-gradient(135deg, #FBBF24, #EA580C);">
                        <x-filament::icon icon="heroicon-s-chart-pie" class="size-4" />
                    </span>
                    <div class="flex items-center gap-1.5">
                        <h2 class="eci-h-caps text-xs">Products &amp; Categories</h2>
                        <span class="eci-info-wrap" tabindex="0" aria-label="Products & Categories overview">
                            <span class="eci-info-dot" aria-hidden="true">i</span>
                            <span class="eci-info-tip eci-info-tip-right" role="tooltip">
                                Live inventory &middot; {{ number_format($statistics['catalog']['categories_count']) }} categories &middot; +{{ number_format($statistics['catalog']['added_in_range']) }} added in {{ $activeRangeLabel }}
                            </span>
                        </span>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    @if (! empty($activeFilterChips['product']))
                        <span class="eci-info-wrap" tabindex="0" aria-label="Active section filters">
                            <button type="button" wire:click="openSectionFilter('product')" class="eci-section-filter-btn" title="Active Filters">
                                <x-filament::icon icon="heroicon-s-funnel" class="size-3" />
                            </button>
                            <span class="eci-info-tip eci-info-tip-left" role="tooltip">
                                {{ collect($activeFilterChips['product'])->pluck('label')->implode(' · ') }}
                            </span>
                        </span>
                    @endif
                    <a href="{{ $urls['products'] }}" class="eci-view-pill">View All &rarr;</a>
                </div>
            </div>

            <div class="eci-stat-body">
                <div class="eci-stat-art"><img src="{{ asset('assets/admin-theme/illustrations/stat-bag.webp') }}" alt="" loading="lazy" /></div>
                <div class="eci-tiles-4">
                    @foreach ($statistics['catalog']['tiles'] as $tile)
                        <a
                            href="{{ $tile['url'] }}"
                            style="text-decoration: none; color: inherit;"
                            @class(['eci-tile', 'eci-t-'.$tile['tone']])
                        >
                            <span class="eci-tile-ico" aria-hidden="true">
                                @if ($tile['icon'] === 'x-circle')
                                    <x-filament::icon icon="heroicon-m-x-mark" class="size-3.5" />
                                @elseif ($tile['icon'] === 'exclamation')
                                    <x-filament::icon icon="heroicon-m-exclamation-triangle" class="size-3.5" />
                                @elseif ($tile['icon'] === 'check-circle')
                                    <x-filament::icon icon="heroicon-m-check" class="size-3.5" />
                                @else
                                    <x-filament::icon icon="heroicon-m-cube" class="size-3.5" />
                                @endif
                            </span>
                            <span class="eci-tile-label">{{ $tile['label'] }}</span>
                            <strong class="eci-tile-val">{{ number_format($tile['value']) }}</strong>
                        </a>
                    @endforeach
                </div>
            </div>
        </article>

        {{-- Contact Inquiries --}}
        <article class="eci-card p-5">
            <div class="eci-panel-head">
                <div class="eci-panel-title-wrap">
                    <span class="eci-panel-ico" style="background: linear-gradient(135deg, #38BDF8, #1F4D1A);">
                        <x-filament::icon icon="heroicon-s-envelope" class="size-3.5" />
                    </span>
                    <div class="flex items-center gap-1.5">
                        <h2 class="eci-h-caps text-xs">Contact Inquiries</h2>
                        <span class="eci-info-wrap" tabindex="0" aria-label="Contact Inquiries overview">
                            <span class="eci-info-dot" aria-hidden="true">i</span>
                            <span class="eci-info-tip eci-info-tip-right" role="tooltip">
                                Inquiries received during {{ $activeRangeLabel }}
                            </span>
                        </span>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    @if (! empty($activeFilterChips['contact']))
                        <span class="eci-info-wrap" tabindex="0" aria-label="Active section filters">
                            <button type="button" wire:click="openSectionFilter('contact')" class="eci-section-filter-btn" title="Active Filters">
                                <x-filament::icon icon="heroicon-s-funnel" class="size-3" />
                            </button>
                            <span class="eci-info-tip eci-info-tip-left" role="tooltip">
                                {{ collect($activeFilterChips['contact'])->pluck('label')->implode(' · ') }}
                            </span>
                        </span>
                    @endif
                    <a href="{{ $urls['contact'] }}" class="eci-view-pill">View All &rarr;</a>
                </div>
            </div>

            <div class="eci-stat-body">
                <div class="eci-stat-art"><img src="{{ asset('assets/admin-theme/illustrations/stat-inquiries.webp') }}" alt="" loading="lazy" /></div>
                <div class="eci-tiles-4">
                    @foreach ($statistics['contact']['tiles'] as $tile)
                        <a
                            href="{{ $tile['url'] }}"
                            style="text-decoration: none; color: inherit;"
                            @class(['eci-tile', 'eci-t-'.$tile['tone']])
                        >
                            <span class="eci-tile-ico" aria-hidden="true">
                                @if ($tile['icon'] === 'check-circle')
                                    <x-filament::icon icon="heroicon-m-check" class="size-3.5" />
                                @elseif ($tile['icon'] === 'clock')
                                    <x-filament::icon icon="heroicon-m-clock" class="size-3.5" />
                                @elseif ($tile['icon'] === 'bell')
                                    <x-filament::icon icon="heroicon-m-exclamation-circle" class="size-3.5" />
                                @else
                                    <x-filament::icon icon="heroicon-m-envelope" class="size-3.5" />
                                @endif
                            </span>
                            <span class="eci-tile-label">{{ $tile['label'] }}</span>
                            <strong class="eci-tile-val">{{ number_format($tile['value']) }}</strong>
                        </a>
                    @endforeach
                </div>
            </div>
        </article>

        {{-- Newsletter Signups --}}
        <article class="eci-card p-5">
            <div class="eci-panel-head">
                <div class="eci-panel-title-wrap">
                    <span class="eci-panel-ico" style="background: linear-gradient(135deg, #2D6A27, #143311);">
                        <x-filament::icon icon="heroicon-s-paper-airplane" class="size-3.5" />
                    </span>
                    <div class="flex items-center gap-1.5">
                        <h2 class="eci-h-caps text-xs">Newsletter Signups</h2>
                        <span class="eci-info-wrap" tabindex="0" aria-label="Newsletter Signups overview">
                            <span class="eci-info-dot" aria-hidden="true">i</span>
                            <span class="eci-info-tip eci-info-tip-right" role="tooltip">
                                Subscribers added during {{ $activeRangeLabel }}
                            </span>
                        </span>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    @if (! empty($activeFilterChips['newsletter']))
                        <span class="eci-info-wrap" tabindex="0" aria-label="Active section filters">
                            <button type="button" wire:click="openSectionFilter('newsletter')" class="eci-section-filter-btn" title="Active Filters">
                                <x-filament::icon icon="heroicon-s-funnel" class="size-3" />
                            </button>
                            <span class="eci-info-tip eci-info-tip-left" role="tooltip">
                                {{ collect($activeFilterChips['newsletter'])->pluck('label')->implode(' · ') }}
                            </span>
                        </span>
                    @endif
                    <a href="{{ $urls['newsletter'] }}" class="eci-view-pill">View All &rarr;</a>
                </div>
            </div>

            <div class="eci-stat-body">
                <div class="eci-stat-art"><img src="{{ asset('assets/admin-theme/illustrations/stat-newsletter.webp') }}" alt="" loading="lazy" /></div>
                <div class="eci-tiles-3">
                    @foreach ($statistics['newsletter']['tiles'] as $tile)
                        <a
                            href="{{ $tile['url'] }}"
                            style="text-decoration: none; color: inherit;"
                            @class(['eci-tile', 'eci-t-'.$tile['tone']])
                        >
                            <span class="eci-tile-ico" aria-hidden="true">
                                @if ($tile['icon'] === 'check-circle')
                                    <x-filament::icon icon="heroicon-m-check" class="size-3.5" />
                                @elseif ($tile['icon'] === 'ban')
                                    <x-filament::icon icon="heroicon-m-no-symbol" class="size-3.5" />
                                @else
                                    <x-filament::icon icon="heroicon-m-paper-airplane" class="size-3.5" />
                                @endif
                            </span>
                            <span class="eci-tile-label">{{ $tile['label'] }}</span>
                            <strong class="eci-tile-val">{{ number_format($tile['value']) }}</strong>
                        </a>
                    @endforeach
                </div>
            </div>
        </article>
    </section>

    {{-- 6. Recent Orders & Recent Customers --}}
    <section class="eci-tables-grid">
        <div class="eci-card eci-card-wave-br eci-table-card">
            <div class="eci-table-head-bar">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-xl text-white" style="background: linear-gradient(135deg, #2D6A27, #143311); box-shadow: 0 6px 14px -6px rgba(113, 59, 255, 0.5);">
                        <x-filament::icon icon="heroicon-o-shopping-cart" class="size-4" />
                    </span>
                    <div class="flex items-center gap-1.5">
                        <h2 class="eci-h-caps text-xs">Recent Orders</h2>
                        <span class="eci-info-wrap" tabindex="0" aria-label="Recent Orders count info">
                            <span class="eci-info-dot" aria-hidden="true">i</span>
                            <span class="eci-info-tip eci-info-tip-right" role="tooltip">
                                Showing latest {{ $recentOrders['rows']->count() }} of {{ number_format($recentOrders['matching_count']) }} matching orders ({{ $activeRangeLabel }})
                            </span>
                        </span>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    @if (! empty($activeFilterChips['recent_orders']))
                        <span class="eci-info-wrap" tabindex="0" aria-label="Active section filters">
                            <button type="button" wire:click="openSectionFilter('recent_orders')" class="eci-section-filter-btn" title="Active Filters">
                                <x-filament::icon icon="heroicon-s-funnel" class="size-3" />
                            </button>
                            <span class="eci-info-tip eci-info-tip-left" role="tooltip">
                                {{ collect($activeFilterChips['recent_orders'])->pluck('label')->implode(' · ') }}
                            </span>
                        </span>
                    @endif
                    <a href="{{ $recentOrders['view_all_url'] }}" class="eci-view-pill">View All &rarr;</a>
                </div>
            </div>

            <div class="eci-table-scroll">
                <table class="eci-table">
                    <thead class="eci-thead">
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th style="text-align: right;">Total</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentOrders['rows'] as $order)
                            <tr>
                                <td class="whitespace-nowrap font-bold text-slate-900">#{{ $order['number'] }}</td>
                                <td class="max-w-[100px] truncate font-medium text-slate-700" title="{{ $order['customer'] }}">{{ $order['customer'] }}</td>
                                <td class="whitespace-nowrap text-slate-500">{{ $order['date'] }}</td>
                                <td class="whitespace-nowrap">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold',
                                        'bg-emerald-50 text-emerald-700' => strtolower($order['payment_status']) === 'paid',
                                        'bg-amber-50 text-amber-700' => strtolower($order['payment_status']) !== 'paid',
                                    ])>{{ $order['payment_status'] }}</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold',
                                        'bg-emerald-50 text-emerald-700' => $order['raw_status'] === 'delivered',
                                        'bg-rose-50 text-rose-700' => in_array($order['raw_status'], ['cancelled', 'returned'], true),
                                        'bg-emerald-50 text-emerald-700' => in_array($order['raw_status'], ['shipped', 'in_transit', 'processing'], true),
                                        'bg-amber-50 text-amber-700' => ! in_array($order['raw_status'], ['delivered', 'cancelled', 'returned', 'shipped', 'in_transit', 'processing'], true),
                                    ])>{{ $order['status'] }}</span>
                                </td>
                                <td style="text-align: right;" class="whitespace-nowrap font-extrabold text-slate-900">{{ $order['amount'] }}</td>
                                <td style="text-align: right;" class="whitespace-nowrap"><a href="{{ $order['url'] }}" class="font-bold hover:underline" style="color: #1F4D1A;">View &rarr;</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 3rem 1rem; text-align: center;">
                                    <div class="inline-flex items-center gap-3.5 text-slate-500">
                                        <img src="{{ asset('assets/admin-theme/illustrations/empty-orders.webp') }}" alt="" class="eci-empty-art" loading="lazy" />
                                        <p class="text-xs font-semibold text-slate-600">No matching orders found</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="eci-card eci-card-wave-bl eci-table-card">
            <div class="eci-table-head-bar">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-xl text-white" style="background: linear-gradient(135deg, #1F4D1A, #3695FF); box-shadow: 0 6px 14px -6px rgba(54, 149, 255, 0.5);">
                        <x-filament::icon icon="heroicon-o-users" class="size-4" />
                    </span>
                    <div class="flex items-center gap-1.5">
                        <h2 class="eci-h-caps text-xs">Recent Customers</h2>
                        <span class="eci-info-wrap" tabindex="0" aria-label="Recent Customers count info">
                            <span class="eci-info-dot" aria-hidden="true">i</span>
                            <span class="eci-info-tip eci-info-tip-right" role="tooltip">
                                Showing latest {{ $recentCustomers['rows']->count() }} of {{ number_format($recentCustomers['matching_count']) }} registered customers ({{ $activeRangeLabel }})
                            </span>
                        </span>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    @if (! empty($activeFilterChips['recent_customers']))
                        <span class="eci-info-wrap" tabindex="0" aria-label="Active section filters">
                            <button type="button" wire:click="openSectionFilter('recent_customers')" class="eci-section-filter-btn" title="Active Filters">
                                <x-filament::icon icon="heroicon-s-funnel" class="size-3" />
                            </button>
                            <span class="eci-info-tip eci-info-tip-left" role="tooltip">
                                {{ collect($activeFilterChips['recent_customers'])->pluck('label')->implode(' · ') }}
                            </span>
                        </span>
                    @endif
                    <a href="{{ $recentCustomers['view_all_url'] }}" class="eci-view-pill">View All &rarr;</a>
                </div>
            </div>

            <div class="eci-table-scroll">
                <table class="eci-table">
                    <thead class="eci-thead">
                        <tr>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Joined</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentCustomers['rows'] as $customer)
                            <tr>
                                <td>
                                    <a href="{{ $customer['url'] }}" class="flex items-center gap-2 font-bold text-slate-900 hover:text-emerald-700" style="text-decoration: none;">
                                        <span class="eci-avatar">{{ $customer['initials'] }}</span>
                                        <span class="truncate">{{ $customer['name'] }}</span>
                                    </a>
                                </td>
                                <td class="text-slate-600">{{ $customer['email'] }}</td>
                                <td class="whitespace-nowrap text-slate-500">{{ $customer['joined'] }}</td>
                                <td class="whitespace-nowrap">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-[10.5px] font-bold',
                                        'bg-emerald-50 text-emerald-700' => $customer['is_active'],
                                        'bg-slate-100 text-slate-600' => ! $customer['is_active'],
                                    ])>{{ $customer['status'] }}</span>
                                </td>
                                <td style="text-align: right;" class="whitespace-nowrap"><a href="{{ $customer['url'] }}" class="font-bold hover:underline" style="color: #1F4D1A;">View &rarr;</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 3rem 1rem; text-align: center;">
                                    <div class="inline-flex items-center gap-3.5 text-slate-500">
                                        <img src="{{ asset('assets/admin-theme/illustrations/empty-customers.webp') }}" alt="" class="eci-empty-art" loading="lazy" />
                                        <p class="text-xs font-semibold text-slate-600">No matching customers found</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- 7. CLEAN SIMPLIFIED SIDEBAR FILTER DRAWER --}}
    @if ($filterDrawerOpen)
        <div class="eci-drawer-overlay" wire:click.self="closeFilterDrawer" role="dialog" aria-modal="true" aria-label="Dashboard Filters">
            <aside class="eci-drawer-panel">
                {{-- A. Clean Uppercase Header --}}
                <header class="eci-drawer-head">
                    <div class="flex items-center gap-2">
                        <h3 class="eci-h-caps m-0 text-[15px]">Dashboard Filters</h3>
                        <span class="eci-info-wrap" tabindex="0">
                            <span class="eci-info-dot" aria-hidden="true">i</span>
                            <span class="eci-info-tip eci-info-tip-bottom" role="tooltip">
                                Global Filter applies across the dashboard. Section Filter updates only the selected section.
                            </span>
                        </span>
                    </div>
                    <button type="button" wire:click="closeFilterDrawer" class="eci-btn-ghost" style="padding: 0.38rem 0.72rem; font-size: 15px;" aria-label="Close filter drawer">&times;</button>
                </header>

                <div class="eci-drawer-body">
                    {{-- B. Global Date Filter (Applies to all sections) --}}
                    <div class="eci-wf-card-soft space-y-2.5">
                        <div class="eci-wf-section-title">
                            <div class="flex items-center gap-1.5">
                                <span class="eci-h-caps text-xs">Global Filter</span>
                                <span class="eci-info-wrap" tabindex="0">
                                    <span class="eci-info-dot" aria-hidden="true">i</span>
                                    <span class="eci-info-tip eci-info-tip-bottom" role="tooltip">Applies to every section across the dashboard.</span>
                                </span>
                            </div>
                            <span class="eci-wf-badge eci-wf-badge-saved">{{ $drawerPeriodRange['from'] }} – {{ $drawerPeriodRange['to'] }}</span>
                        </div>

                        <div>
                            <select id="eci-drawer-global-period" aria-label="Global Date Range" wire:model.live="draftPeriod" class="eci-d-select font-semibold">
                                @foreach ($periodLabels as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                                <option value="custom">Custom Range</option>
                            </select>
                        </div>

                        @if ($draftPeriod === 'custom')
                            <div class="eci-wf-grid">
                                <div>
                                    <label for="eci-drawer-from" class="eci-d-label">From</label>
                                    <input id="eci-drawer-from" type="date" wire:model="draftCustomFrom" class="eci-d-input" />
                                </div>
                                <div>
                                    <label for="eci-drawer-to" class="eci-d-label">To</label>
                                    <input id="eci-drawer-to" type="date" wire:model="draftCustomTo" class="eci-d-input" />
                                </div>
                            </div>
                        @endif

                        @if ($drawerDateError)
                            <p class="text-[11px] font-semibold text-rose-600">{{ $drawerDateError }}</p>
                        @endif
                    </div>

                    {{-- C. Single Section Filter (Applies ONLY to selected section) --}}
                    <div class="eci-wf-card space-y-3">
                        <div class="eci-wf-section-title">
                            <div class="flex items-center gap-1.5">
                                <label for="eci-widget-selector" class="eci-h-caps text-xs">Section Filter</label>
                                <span class="eci-info-wrap" tabindex="0">
                                    <span class="eci-info-dot" aria-hidden="true">i</span>
                                    <span class="eci-info-tip eci-info-tip-bottom" role="tooltip">Only updates the selected dashboard section without changing other widgets.</span>
                                </span>
                            </div>
                            @if ($isCurrentWidgetApplied)
                                <span class="eci-wf-badge eci-wf-badge-applied">Editing &bull; Active</span>
                            @elseif ($isCurrentWidgetSaved)
                                <span class="eci-wf-badge eci-wf-badge-saved">Editing &bull; Saved</span>
                            @endif
                        </div>

                        <select id="eci-widget-selector" wire:model.live="selectedFilterWidget" class="eci-d-select font-semibold">
                            @foreach ($widgetCatalog as $wKey => $wMeta)
                                <option value="{{ $wKey }}">
                                    {{ $wMeta['label'] }}@if (isset($savedWidgetFilters[$wKey])) &bull; Filtered @endif
                                </option>
                            @endforeach
                        </select>

                        {{-- D. Dynamic Inputs for Selected Section Only --}}
                        <div class="border-t border-violet-100 pt-3" wire:key="wf-editor-{{ $selectedFilterWidget }}">
                            @if ($selectedFilterWidget === 'product')
                                @php
                                    $selectedParentId = (string) ($activeWidgetDraft['parent_category_id'] ?? '');
                                    $selectedChildId = (string) ($activeWidgetDraft['child_category_id'] ?? '');
                                    $selectedParentName = $drawerOptions['parents']->firstWhere('id', (int) $selectedParentId)?->name ?? 'All Parents';
                                    $selectedChildName = $drawerOptions['activeChildren']->firstWhere('id', (int) $selectedChildId)?->name ?? 'All Children';
                                @endphp

                                <div class="space-y-2.5">
                                    <div class="eci-wf-grid">
                                        <div class="eci-wf-search-wrap" x-data="{ open: false, q: '' }" @click.outside="open = false">
                                            <span class="eci-d-label">Parent Category</span>
                                            <button type="button" class="eci-wf-search-btn" @click="open = !open; q = ''">
                                                <span class="truncate">{{ $selectedParentName }}</span>
                                                <x-filament::icon icon="heroicon-m-chevron-down" class="size-3.5 shrink-0 text-slate-400" />
                                            </button>
                                            <div x-show="open" x-cloak class="eci-wf-search-pop">
                                                <input type="text" x-model="q" placeholder="Search..." class="eci-d-input mb-1.5" style="padding: 0.32rem 0.5rem; font-size: 11.5px;" />
                                                <button type="button" wire:click="$set('activeWidgetDraft.parent_category_id', '')" @click="open = false" @class(['eci-wf-search-opt', 'is-selected' => $selectedParentId === ''])>
                                                    <span>All Parents</span>
                                                </button>
                                                @foreach ($drawerOptions['parents'] as $p)
                                                    <button
                                                        type="button"
                                                        x-show="q === '' || '{{ strtolower(addslashes($p->name)) }}'.includes(q.toLowerCase())"
                                                        wire:click="$set('activeWidgetDraft.parent_category_id', '{{ $p->id }}')"
                                                        @click="open = false"
                                                        @class(['eci-wf-search-opt', 'is-selected' => $selectedParentId === (string) $p->id])
                                                    >
                                                        <span>{{ $p->name }}</span>
                                                        @if ($selectedParentId === (string) $p->id)
                                                            <span>&#10003;</span>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="eci-wf-search-wrap" x-data="{ open: false, q: '' }" @click.outside="open = false">
                                            <span class="eci-d-label">Child Category</span>
                                            <button type="button" class="eci-wf-search-btn" @click="open = !open; q = ''">
                                                <span class="truncate">{{ $selectedChildName }}</span>
                                                <x-filament::icon icon="heroicon-m-chevron-down" class="size-3.5 shrink-0 text-slate-400" />
                                            </button>
                                            <div x-show="open" x-cloak class="eci-wf-search-pop">
                                                <input type="text" x-model="q" placeholder="Search..." class="eci-d-input mb-1.5" style="padding: 0.32rem 0.5rem; font-size: 11.5px;" />
                                                <button type="button" wire:click="$set('activeWidgetDraft.child_category_id', '')" @click="open = false" @class(['eci-wf-search-opt', 'is-selected' => $selectedChildId === ''])>
                                                    <span>All Children</span>
                                                </button>
                                                @forelse ($drawerOptions['activeChildren'] as $c)
                                                    <button
                                                        type="button"
                                                        x-show="q === '' || '{{ strtolower(addslashes($c->name)) }}'.includes(q.toLowerCase())"
                                                        wire:click="$set('activeWidgetDraft.child_category_id', '{{ $c->id }}')"
                                                        @click="open = false"
                                                        @class(['eci-wf-search-opt', 'is-selected' => $selectedChildId === (string) $c->id])
                                                    >
                                                        <span>{{ $c->name }}</span>
                                                        @if ($selectedChildId === (string) $c->id)
                                                            <span>&#10003;</span>
                                                        @endif
                                                    </button>
                                                @empty
                                                    <p class="px-2 py-1 text-[11px] text-slate-400">No children</p>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>

                                    @if ($selectedFilterWidget === 'product')
                                        <div class="eci-wf-grid">
                                            <div>
                                                <label for="eci-wf-prod-status" class="eci-d-label">Product Status</label>
                                                <select id="eci-wf-prod-status" wire:model.live="activeWidgetDraft.status" class="eci-d-select">
                                                    <option value="">All</option>
                                                    <option value="active">Active</option>
                                                    <option value="inactive">Inactive</option>
                                                    <option value="draft">Draft</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label for="eci-wf-prod-stock" class="eci-d-label">Stock Status</label>
                                                <select id="eci-wf-prod-stock" wire:model.live="activeWidgetDraft.stock_status" class="eci-d-select">
                                                    <option value="">All</option>
                                                    <option value="in_stock">In Stock</option>
                                                    <option value="low_stock">Low Stock</option>
                                                    <option value="out_of_stock">Out of Stock</option>
                                                </select>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @elseif ($selectedFilterWidget === 'contact')
                                <div class="eci-wf-grid">
                                    <div>
                                        <label for="eci-wf-contact-status" class="eci-d-label">Inquiry Status</label>
                                        <select id="eci-wf-contact-status" wire:model.live="activeWidgetDraft.status" class="eci-d-select">
                                            <option value="">All Messages</option>
                                            <option value="unread">Unread</option>
                                            <option value="read">Need to Respond (Read)</option>
                                            <option value="replied">Responded (Replied / Resolved)</option>
                                            <option value="not_replied">Not Replied (Unread + Read)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="eci-wf-contact-search" class="eci-d-label">Search Name / Email</label>
                                        <input id="eci-wf-contact-search" type="text" wire:model.live.debounce.250ms="activeWidgetDraft.search" class="eci-d-input" placeholder="Sender name, email or subject..." />
                                    </div>
                                </div>
                            @elseif ($selectedFilterWidget === 'newsletter')
                                <div class="eci-wf-grid">
                                    <div>
                                        <label for="eci-wf-news-sub" class="eci-d-label">Status</label>
                                        <select id="eci-wf-news-sub" wire:model.live="activeWidgetDraft.subscription_status" class="eci-d-select">
                                            <option value="">All</option>
                                            <option value="subscribed">Subscribed</option>
                                            <option value="unsubscribed">Unsubscribed</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="eci-wf-news-email" class="eci-d-label">Email</label>
                                        <input id="eci-wf-news-email" type="text" wire:model.live.debounce.250ms="activeWidgetDraft.search" class="eci-d-input" placeholder="subscriber@email.com" />
                                    </div>
                                </div>
                            @elseif ($selectedFilterWidget === 'recent_orders')
                                <div class="eci-wf-grid">
                                    <div>
                                        <label for="eci-wf-ord-status" class="eci-d-label">Order Status</label>
                                        <select id="eci-wf-ord-status" wire:model.live="activeWidgetDraft.order_status" class="eci-d-select">
                                            <option value="">All Statuses</option>
                                            @foreach ($drawerOptions['orderStatuses'] as $k => $v)
                                                <option value="{{ $k }}">{{ $v }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="eci-wf-ord-pay" class="eci-d-label">Payment Status</label>
                                        <select id="eci-wf-ord-pay" wire:model.live="activeWidgetDraft.payment_status" class="eci-d-select">
                                            <option value="">All</option>
                                            @foreach ($drawerOptions['paymentStatuses'] as $pk => $pv)
                                                <option value="{{ $pk }}">{{ $pv }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @elseif ($selectedFilterWidget === 'recent_customers')
                                <div class="space-y-2.5">
                                    <div class="eci-wf-grid">
                                        <div class="eci-wf-search-wrap" x-data="{ open: false }" @click.outside="open = false">
                                            <label for="eci-wf-cust-search" class="eci-d-label">Customer</label>
                                            <input
                                                id="eci-wf-cust-search"
                                                type="text"
                                                wire:model.live.debounce.250ms="activeWidgetDraft.search"
                                                @focus="open = true"
                                                @input="open = true"
                                                class="eci-d-input"
                                                placeholder="Name or email..."
                                            />
                                            @if ($drawerOptions['customers']->isNotEmpty())
                                                <div x-show="open" x-cloak class="eci-wf-search-pop">
                                                    @php
                                                        $custTerm = strtolower(trim((string) ($activeWidgetDraft['search'] ?? '')));
                                                        $matchingCustomers = $drawerOptions['customers']->filter(function ($cust) use ($custTerm) {
                                                            if ($custTerm === '') {
                                                                return true;
                                                            }
                                                            return str_contains(strtolower((string) $cust->name), $custTerm)
                                                                || str_contains(strtolower((string) $cust->email), $custTerm);
                                                        })->take(6);
                                                    @endphp
                                                    @forelse ($matchingCustomers as $cust)
                                                        <button
                                                            type="button"
                                                            wire:click="$set('activeWidgetDraft.search', '{{ addslashes($cust->email) }}')"
                                                            @click="open = false"
                                                            class="eci-wf-search-opt"
                                                        >
                                                            <span class="truncate">{{ $cust->name }} &middot; {{ $cust->email }}</span>
                                                        </button>
                                                    @empty
                                                        <p class="px-2 py-1 text-[11px] text-slate-400">No matches</p>
                                                    @endforelse
                                                </div>
                                            @endif
                                        </div>

                                        <div>
                                            <label for="eci-wf-cust-reg" class="eci-d-label">Joined</label>
                                            <select id="eci-wf-cust-reg" wire:model.live="activeWidgetDraft.registration_period" class="eci-d-select">
                                                <option value="">All</option>
                                                @foreach ($drawerOptions['registrationPeriods'] as $rKey => $rLabel)
                                                    <option value="{{ $rKey }}">{{ $rLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="eci-wf-cust-status" class="eci-d-label">Account Status</label>
                                        <select id="eci-wf-cust-status" wire:model.live="activeWidgetDraft.status" class="eci-d-select">
                                            <option value="">All Accounts</option>
                                            <option value="active">Active</option>
                                            <option value="inactive">Inactive</option>
                                        </select>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1.5">
                            <span class="text-xs font-bold text-violet-700">
                                @if ($drawerStatusMessage)
                                    {{ $drawerStatusMessage }}
                                @elseif ($isCurrentWidgetSaved)
                                    Changes auto-update in Configured Sections
                                @endif
                            </span>
                            @if (! $isCurrentWidgetSaved)
                                <button type="button" wire:click="saveWidgetFilter" class="eci-btn-ghost shrink-0 text-violet-800">
                                    + Add Filter
                                </button>
                            @else
                                <button type="button" wire:click="saveWidgetFilter" class="eci-btn-ghost shrink-0 text-violet-800">
                                    Update Filter
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- E. Active Section Filters (only displayed when at least 1 section filter exists) --}}
                    @if ($savedWidgetsDisplay !== [])
                        <div class="eci-wf-card space-y-2.5">
                            <div class="eci-wf-section-title">
                                <span class="eci-h-caps text-xs">Configured Sections</span>
                                <span class="eci-wf-badge eci-wf-badge-saved">{{ count($savedWidgetsDisplay) }}</span>
                            </div>

                            @foreach ($savedWidgetsDisplay as $item)
                                @php $isBeingEdited = $selectedFilterWidget === $item['key']; @endphp
                                <div @class(['eci-wf-saved-item', 'ring-2 ring-violet-400/70' => $isBeingEdited])>
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex min-w-0 items-center gap-1.5">
                                            <span class="truncate text-[13px] font-extrabold text-slate-900">{{ $item['label'] }}</span>
                                            @if ($isBeingEdited)
                                                <span class="eci-wf-badge eci-wf-badge-saved shrink-0">Editing</span>
                                            @endif
                                            <span @class([
                                                'eci-wf-badge shrink-0',
                                                'eci-wf-badge-applied' => $item['is_applied'],
                                                'eci-wf-badge-saved' => ! $item['is_applied'],
                                            ])>
                                                {{ $item['is_applied'] ? 'Active' : 'Saved' }}
                                            </span>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            <button type="button" wire:click="editSavedWidgetFilter('{{ $item['key'] }}')" class="eci-wf-mini-btn">Edit</button>
                                            <button type="button" wire:click="removeSavedWidgetFilter('{{ $item['key'] }}')" class="eci-wf-mini-btn eci-wf-mini-btn-danger">&times;</button>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($item['badges'] as $badge)
                                            <span class="eci-wf-chip">{{ $badge }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- F. Clean Footer Actions --}}
                <footer class="eci-drawer-foot">
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="resetCurrentWidgetDraft" class="eci-btn-ghost">Reset</button>
                        @if ($savedWidgetsDisplay !== [] || $activeFilterCount > 0)
                            <button
                                type="button"
                                @click="confirmClearFilters = true"
                                class="eci-btn-ghost text-rose-600"
                            >
                                Clear All
                            </button>
                        @endif
                    </div>
                    <button type="button" wire:click="applyAllFilters" class="eci-btn-violet">Apply Filters</button>
                </footer>
            </aside>
        </div>
    @endif

    {{-- Styled Confirmation Modal (replaces native browser alert/confirm) --}}
    <div
        x-show="confirmClearFilters"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="clear-filters-modal-title"
        class="eci-modal-backdrop"
        @click.self="confirmClearFilters = false"
    >
        <div class="eci-modal-card">
            <div class="flex items-start gap-3.5">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl text-white" style="background: linear-gradient(135deg, #1F4D1A, #143311); box-shadow: 0 8px 18px -6px rgba(113, 59, 255, 0.5);">
                    <x-filament::icon icon="heroicon-o-funnel" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <h3 id="clear-filters-modal-title" class="text-base font-extrabold text-slate-900">Clear All Saved Filters?</h3>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                        This will remove all saved widget filter configurations and reset active dashboard filters back to defaults.
                    </p>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                <button
                    type="button"
                    @click="confirmClearFilters = false"
                    class="eci-btn-ghost"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="confirmClearFilters = false; $wire.clearAllSavedWidgetFilters()"
                    class="eci-btn-violet"
                >
                    Yes, Clear All
                </button>
            </div>
        </div>
    </div>
</div>
