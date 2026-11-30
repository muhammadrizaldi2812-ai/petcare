<?php
require_once 'config/config.php';

// Redirect ke dashboard jika staf sudah login
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Solusi Terpadu Pet Shop, Salon &amp; Hotel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        :root {
            --lp-bg: #f8fafc;
            --lp-surface: #ffffff;
            --lp-ink: #0f172a;
            --lp-muted: #64748b;
            --lp-border: #e2e8f0;
            --lp-primary: var(--color-primary, #0284c7);
            --lp-primary-dark: var(--color-primary-dark, #0369a1);
            --lp-primary-soft: var(--color-primary-soft, rgba(2, 132, 199, 0.1));
        }

        * { box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body.landing-body {
            margin: 0;
            background: var(--lp-bg);
            color: var(--lp-ink);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .lp-container {
            max-width: 1160px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* Sticky Glass Navbar */
        .lp-nav {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(248, 250, 252, 0.8);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        }

        .lp-nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 68px;
            gap: 16px;
        }

        .lp-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--lp-ink);
            font-weight: 800;
            font-size: 1.1rem;
            letter-spacing: -0.02em;
            min-width: 0;
        }

        .lp-brand > span:last-child {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .lp-brand-icon {
            width: 36px;
            height: 36px;
            min-width: 36px;
            min-height: 36px;
            aspect-ratio: 1 / 1;
            flex-shrink: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--lp-primary), var(--lp-primary-dark));
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            box-shadow: 0 6px 14px rgba(2, 132, 199, 0.25);
        }

        .lp-nav-links {
            display: flex;
            align-items: center;
            gap: 28px;
        }

        .lp-nav-links a {
            color: var(--lp-muted);
            text-decoration: none;
            font-size: 0.92rem;
            font-weight: 600;
            transition: color 0.18s ease;
        }

        .lp-nav-links a:hover { color: var(--lp-ink); }

        .lp-nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Buttons */
        .lp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.92rem;
            text-decoration: none;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
            cursor: pointer;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .lp-btn:hover { transform: translateY(-1px); }

        .lp-btn-primary {
            background: linear-gradient(135deg, var(--lp-primary), var(--lp-primary-dark));
            color: #ffffff;
            box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.45);
        }

        .lp-btn-primary:hover {
            box-shadow: 0 12px 26px -4px rgba(2, 132, 199, 0.55);
            color: #ffffff;
        }

        .lp-btn-secondary {
            background: #ffffff;
            color: var(--lp-ink);
            border-color: var(--lp-border);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .lp-btn-secondary:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
        }

        .lp-btn-ghost {
            background: transparent;
            color: var(--lp-muted);
            border-color: transparent;
        }

        .lp-btn-ghost:hover {
            color: var(--lp-ink);
            background: rgba(15, 23, 42, 0.04);
        }

        .lp-btn-lg {
            padding: 14px 26px;
            font-size: 0.98rem;
            border-radius: 14px;
        }

        /* Hero Section (21st.dev Marketing Hero with Spotlight & Grid) */
        .lp-hero {
            position: relative;
            padding: 84px 0 72px;
            overflow: hidden;
            background:
                radial-gradient(600px circle at var(--mouse-x, 50%) var(--mouse-y, 20%), rgba(2, 132, 199, 0.12), transparent 60%),
                linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border-bottom: 1px solid var(--lp-border);
        }

        .lp-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(to right, rgba(148, 163, 184, 0.12) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(148, 163, 184, 0.12) 1px, transparent 1px);
            background-size: 48px 48px;
            mask-image: radial-gradient(ellipse 80% 70% at 50% 25%, #000 40%, transparent 100%);
            -webkit-mask-image: radial-gradient(ellipse 80% 70% at 50% 25%, #000 40%, transparent 100%);
            pointer-events: none;
        }

        .lp-hero-grid {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: minmax(0, 1.08fr) minmax(0, 0.92fr);
            gap: 44px;
            align-items: center;
        }

        .lp-hero-content {
            position: relative;
            z-index: 2;
            text-align: left;
            max-width: 620px;
            margin: 0;
        }

        .lp-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: #ffffff;
            border: 1px solid var(--lp-border);
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--lp-muted);
            margin-bottom: 20px;
        }

        .lp-pill-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.18);
        }

        .lp-hero h1 {
            margin: 0 0 18px;
            font-size: clamp(2.15rem, 4.1vw, 3.25rem);
            line-height: 1.1;
            font-weight: 800;
            letter-spacing: -0.035em;
            color: var(--lp-ink);
        }

        .lp-gradient-text {
            background: linear-gradient(135deg, var(--lp-primary) 0%, var(--lp-primary-dark) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .lp-hero-sub {
            margin: 0 0 24px;
            max-width: 560px;
            font-size: 1.02rem;
            line-height: 1.7;
            color: var(--lp-muted);
        }

        .lp-pet-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 28px;
        }

        .lp-pet-chip {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px 5px 6px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid var(--lp-border);
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }

        .lp-pet-chip img {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            object-fit: cover;
            display: block;
        }

        .lp-svg-icon {
            width: 17px;
            height: 17px;
            stroke: currentColor;
            stroke-width: 1.9;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
            flex-shrink: 0;
        }

        .lp-float-icon img {
            width: 100%;
            height: 100%;
            border-radius: 10px;
            object-fit: cover;
            display: block;
        }

        .lp-hero-cta {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 12px;
            flex-wrap: wrap;
        }

        .lp-hero-meta {
            margin-top: 16px;
            font-size: 0.85rem;
            color: var(--lp-muted);
        }

        .lp-hero-meta a {
            color: var(--lp-primary);
            font-weight: 600;
            text-decoration: none;
        }

        .lp-hero-meta a:hover { text-decoration: underline; }

        /* Hero Visual Showcase */
        .lp-hero-visual {
            position: relative;
        }

        .lp-hero-visual::before {
            content: "";
            position: absolute;
            inset: -16px;
            border-radius: 32px;
            background: radial-gradient(circle at 60% 40%, rgba(14, 165, 233, 0.22), rgba(2, 132, 199, 0.04) 65%, transparent 80%);
            z-index: 0;
            pointer-events: none;
        }

        .lp-hero-frame {
            position: relative;
            z-index: 1;
            border-radius: 24px;
            overflow: hidden;
            border: 4px solid #ffffff;
            box-shadow: 0 24px 54px -18px rgba(15, 23, 42, 0.22);
            background: #e0f2fe;
            aspect-ratio: 4 / 3;
        }

        .lp-hero-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.6s ease;
        }

        .lp-hero-frame:hover img {
            transform: scale(1.03);
        }

        .lp-float-card {
            position: absolute;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 14px 30px -10px rgba(15, 23, 42, 0.18);
        }

        .lp-float-top {
            top: -16px;
            left: -14px;
        }

        .lp-float-bottom {
            bottom: -16px;
            right: -12px;
        }

        .lp-float-icon {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            background: var(--lp-primary-soft);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .lp-float-title {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--lp-ink);
            line-height: 1.25;
        }

        .lp-float-sub {
            font-size: 0.74rem;
            color: var(--lp-muted);
            font-weight: 500;
            line-height: 1.25;
        }

        /* Stats Strip */
        .lp-stats {
            position: relative;
            z-index: 2;
            margin: 56px auto 0;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .lp-stat-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(8px);
            border: 1px solid var(--lp-border);
            border-radius: 16px;
            padding: 18px 20px;
            text-align: left;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        }

        .lp-stat-value {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--lp-ink);
            margin-bottom: 4px;
        }

        .lp-stat-label {
            font-size: 0.82rem;
            color: var(--lp-muted);
            font-weight: 500;
        }

        /* Section Header */
        .lp-section {
            padding: 84px 0;
        }

        .lp-section-header {
            text-align: center;
            max-width: 640px;
            margin: 0 auto 48px;
        }

        .lp-eyebrow {
            display: inline-block;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--lp-primary);
            background: var(--lp-primary-soft);
            padding: 6px 12px;
            border-radius: 999px;
            margin-bottom: 14px;
        }

        .lp-section-header h2 {
            margin: 0 0 12px;
            font-size: clamp(1.75rem, 3vw, 2.35rem);
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--lp-ink);
        }

        .lp-section-header p {
            margin: 0;
            color: var(--lp-muted);
            font-size: 1rem;
            line-height: 1.65;
        }

        /* Pricing / Pet Hotel Cards (21st.dev Pricing Section style) */
        .lp-pricing-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            align-items: stretch;
        }

        .lp-plan {
            position: relative;
            background: var(--lp-surface);
            border: 1px solid var(--lp-border);
            border-radius: 20px;
            padding: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
        }

        .lp-plan-media {
            position: relative;
            aspect-ratio: 16 / 10;
            overflow: hidden;
            background: #e2e8f0;
        }

        .lp-plan-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.45s ease;
        }

        .lp-plan:hover .lp-plan-media img {
            transform: scale(1.06);
        }

        .lp-plan-pet-tag {
            position: absolute;
            left: 12px;
            bottom: 10px;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 600;
        }

        .lp-plan-body {
            padding: 22px 22px 24px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .lp-plan:hover {
            transform: translateY(-4px);
            border-color: #cbd5e1;
            box-shadow: 0 18px 36px -12px rgba(15, 23, 42, 0.1);
        }

        .lp-plan-featured {
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            border-color: rgba(56, 189, 248, 0.45);
            box-shadow: 0 22px 44px -14px rgba(2, 132, 199, 0.35);
        }

        .lp-plan-featured:hover {
            border-color: #38bdf8;
            box-shadow: 0 26px 50px -14px rgba(2, 132, 199, 0.45);
        }

        .lp-plan-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 3;
            background: linear-gradient(135deg, var(--lp-primary), var(--lp-primary-dark));
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 5px 12px;
            border-radius: 999px;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.25);
        }

        .lp-plan-tier {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--lp-primary);
            margin-bottom: 6px;
        }

        .lp-plan-featured .lp-plan-tier { color: #38bdf8; }

        .lp-plan h3 {
            margin: 0 0 8px;
            font-size: 1.2rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .lp-plan-desc {
            margin: 0 0 20px;
            font-size: 0.88rem;
            line-height: 1.55;
            color: var(--lp-muted);
            min-height: 44px;
        }

        .lp-plan-featured .lp-plan-desc { color: #94a3b8; }

        .lp-plan-price {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 22px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--lp-border);
        }

        .lp-plan-featured .lp-plan-price {
            border-bottom-color: rgba(148, 163, 184, 0.2);
        }

        .lp-plan-amount {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .lp-plan-unit {
            font-size: 0.82rem;
            color: var(--lp-muted);
            font-weight: 500;
        }

        .lp-plan-featured .lp-plan-unit { color: #94a3b8; }

        .lp-plan-list {
            list-style: none;
            padding: 0;
            margin: 0 0 26px;
            display: flex;
            flex-direction: column;
            gap: 11px;
            flex: 1;
        }

        .lp-plan-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 0.88rem;
            color: #334155;
            line-height: 1.45;
        }

        .lp-plan-featured .lp-plan-list li { color: #e2e8f0; }

        .lp-check {
            width: 18px;
            height: 18px;
            border-radius: 999px;
            background: rgba(16, 185, 129, 0.14);
            color: #059669;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.72rem;
            font-weight: 800;
            margin-top: 1px;
        }

        .lp-plan-featured .lp-check {
            background: rgba(56, 189, 248, 0.2);
            color: #38bdf8;
        }

        .lp-plan-cta {
            width: 100%;
            text-align: center;
        }

        /* Bento Grid Features (21st.dev Bento Grid style) */
        .lp-bento-section {
            background: #ffffff;
            border-top: 1px solid var(--lp-border);
            border-bottom: 1px solid var(--lp-border);
        }

        .lp-bento-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 20px;
        }

        .lp-bento-card {
            background: #f8fafc;
            border: 1px solid var(--lp-border);
            border-radius: 22px;
            padding: 30px;
            position: relative;
            overflow: hidden;
            transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
        }

        .lp-bento-card:hover {
            transform: translateY(-3px);
            border-color: rgba(2, 132, 199, 0.35);
            box-shadow: 0 16px 34px -14px rgba(15, 23, 42, 0.08);
        }

        .lp-span-7 { grid-column: span 7; }
        .lp-span-5 { grid-column: span 5; }
        .lp-span-6 { grid-column: span 6; }

        .lp-bento-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, #f0f9ff 0%, #ffffff 100%);
            border: 1px solid rgba(2, 132, 199, 0.18);
            color: var(--lp-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            box-shadow: 0 6px 14px rgba(2, 132, 199, 0.08);
        }

        .lp-bento-icon svg {
            width: 22px;
            height: 22px;
            stroke: currentColor;
            stroke-width: 1.9;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .lp-bento-card h3 {
            margin: 0 0 10px;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--lp-ink);
        }

        .lp-bento-card p {
            margin: 0;
            color: var(--lp-muted);
            font-size: 0.94rem;
            line-height: 1.65;
        }

        .lp-bento-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 20px;
        }

        .lp-tag {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--lp-primary-dark);
            background: #ffffff;
            border: 1px solid rgba(2, 132, 199, 0.2);
            padding: 5px 11px;
            border-radius: 999px;
        }

        /* Bottom CTA Banner */
        .lp-cta-box {
            background: linear-gradient(135deg, #0f172a 0%, var(--lp-primary-dark) 100%);
            border-radius: 24px;
            padding: 52px 36px;
            text-align: center;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 24px 48px -18px rgba(15, 23, 42, 0.38);
        }

        .lp-cta-box h2 {
            margin: 0 0 12px;
            font-size: clamp(1.6rem, 3vw, 2.15rem);
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .lp-cta-box p {
            margin: 0 auto 28px;
            max-width: 560px;
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.98rem;
            line-height: 1.6;
        }

        .lp-cta-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .lp-btn-white {
            background: #ffffff;
            color: #0f172a;
            font-weight: 700;
        }

        .lp-btn-white:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .lp-btn-outline-light {
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.3);
        }

        .lp-btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        /* Footer */
        .lp-footer {
            padding: 36px 0;
            border-top: 1px solid var(--lp-border);
            background: var(--lp-bg);
            color: var(--lp-muted);
            font-size: 0.88rem;
        }

        .lp-footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .lp-footer-links {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .lp-footer-links a {
            color: var(--lp-muted);
            text-decoration: none;
            font-weight: 500;
        }

        .lp-footer-links a:hover { color: var(--lp-ink); }

        .lp-cta-avatars {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
        }

        .lp-cta-avatars img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255, 255, 255, 0.9);
            margin-left: -12px;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.25);
        }

        .lp-cta-avatars img:first-child {
            margin-left: 0;
        }

        .lp-cta-paw {
            position: absolute;
            font-size: 5.5rem;
            opacity: 0.08;
            pointer-events: none;
            user-select: none;
        }

        .lp-cta-paw-left {
            top: -10px;
            left: 24px;
            transform: rotate(-18deg);
        }

        .lp-cta-paw-right {
            bottom: -14px;
            right: 28px;
            transform: rotate(22deg);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .lp-hero-grid { grid-template-columns: 1fr; gap: 36px; }
            .lp-hero-content { text-align: center; margin: 0 auto; max-width: 720px; }
            .lp-hero-sub { margin-left: auto; margin-right: auto; }
            .lp-pet-chips, .lp-hero-cta { justify-content: center; }
            .lp-hero-visual { max-width: 600px; margin: 0 auto; width: 100%; }
            .lp-pricing-grid { grid-template-columns: repeat(2, 1fr); }
            .lp-stats { grid-template-columns: repeat(2, 1fr); }
            .lp-span-7, .lp-span-5, .lp-span-6 { grid-column: span 12; }
        }

        @media (max-width: 720px) {
            .lp-container { padding: 0 16px; }
            .lp-nav-inner { height: 60px; gap: 10px; }
            .lp-brand { font-size: 0.98rem; gap: 8px; }
            .lp-brand-icon { width: 34px; height: 34px; min-width: 34px; min-height: 34px; border-radius: 9px; }
            .lp-nav-links { display: none; }
            .lp-nav-actions { gap: 6px; flex-shrink: 0; }
            .lp-nav-actions .lp-btn { padding: 8px 12px; font-size: 0.82rem; border-radius: 10px; }

            .lp-hero { padding: 36px 0 40px; }
            .lp-pill { font-size: 0.74rem; padding: 5px 12px; margin-bottom: 16px; }
            .lp-hero h1 { font-size: clamp(1.75rem, 7vw, 2.25rem); line-height: 1.14; margin-bottom: 14px; }
            .lp-hero-sub { font-size: 0.94rem; line-height: 1.6; margin-bottom: 20px; }
            .lp-pet-chips { gap: 6px; margin-bottom: 22px; }
            .lp-pet-chip { font-size: 0.76rem; padding: 4px 10px 4px 5px; }
            .lp-hero-cta { flex-direction: column; align-items: stretch; gap: 10px; }
            .lp-hero-cta .lp-btn { width: 100%; padding: 13px 18px; font-size: 0.92rem; }

            .lp-hero-frame { border-radius: 18px; border-width: 3px; }
            .lp-float-card { padding: 7px 10px; border-radius: 12px; gap: 8px; }
            .lp-float-top { top: 10px; left: 10px; }
            .lp-float-bottom { bottom: 10px; right: 10px; }
            .lp-float-icon { width: 28px; height: 28px; border-radius: 8px; }
            .lp-float-title { font-size: 0.74rem; }
            .lp-float-sub { font-size: 0.66rem; }

            .lp-stats { margin-top: 32px; gap: 10px; }
            .lp-stat-card { padding: 14px; border-radius: 14px; }
            .lp-stat-value { font-size: 1.05rem; }
            .lp-stat-label { font-size: 0.75rem; line-height: 1.35; }

            .lp-section { padding: 48px 0; }
            .lp-section-header { margin-bottom: 32px; }
            .lp-pricing-grid { grid-template-columns: 1fr; gap: 16px; }
            .lp-bento-card { padding: 22px 18px; border-radius: 18px; }
            .lp-cta-box { padding: 32px 20px; border-radius: 20px; }
            .lp-cta-actions { flex-direction: column; }
            .lp-cta-actions .lp-btn { width: 100%; }
            .lp-cta-avatars img { width: 40px; height: 40px; }
            .lp-footer { padding: 28px 0; }
            .lp-footer-inner { flex-direction: column; text-align: center; gap: 12px; }
            .lp-footer-links { justify-content: center; gap: 16px; }
        }

        @media (max-width: 420px) {
            .lp-nav-actions .lp-btn-ghost { display: none; }
        }
    </style>
</head>
<body class="landing-body">
    <!-- Sticky Glass Navbar -->
    <nav class="lp-nav">
        <div class="lp-container lp-nav-inner">
            <a href="index.php" class="lp-brand">
                <span class="lp-brand-icon" aria-hidden="true">
                    <svg class="lp-svg-icon" style="width: 20px; height: 20px;" viewBox="0 0 24 24">
                        <circle cx="11" cy="4" r="2"></circle>
                        <circle cx="18" cy="8" r="2"></circle>
                        <circle cx="20" cy="16" r="2"></circle>
                        <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path>
                    </svg>
                </span>
                <span><?php echo htmlspecialchars(APP_NAME); ?></span>
            </a>

            <div class="lp-nav-links">
                <a href="#kamar-hotel">Pet Hotel</a>
                <a href="#fitur-utama">Fitur Utama</a>
                <a href="portal/index.php">Portal Pelanggan</a>
            </div>

            <div class="lp-nav-actions">
                <a href="portal/index.php" class="lp-btn lp-btn-ghost">Portal</a>
                <a href="login.php" class="lp-btn lp-btn-primary">Masuk POS</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="lp-hero" id="heroSpotlight">
        <div class="lp-container">
            <div class="lp-hero-grid">
                <div class="lp-hero-content">
                    <div class="lp-pill">
                        <span class="lp-pill-dot"></span>
                        <span>Platform Terpadu Pet Shop, Repack &amp; Pet Hotel</span>
                    </div>

                    <h1>
                        Kelola <span class="lp-gradient-text">Pet Shop &amp; Pet Hotel</span> Lebih Cepat, Rapi, dan Otomatis
                    </h1>

                    <p class="lp-hero-sub">
                        Satu sistem operasional untuk kasir POS ritel pakan, pemecahan karung (<em>repack</em>) dengan pencatatan susut gram, serta reservasi kamar inap yang nyaman untuk anabul kesayangan.
                    </p>

                    <div class="lp-pet-chips">
                        <span class="lp-pet-chip"><img src="assets/img/pet-cat-cozy.jpg" alt="Kucing"> Kucing</span>
                        <span class="lp-pet-chip"><img src="assets/img/pet-dog-comfort.jpg" alt="Anjing"> Anjing</span>
                        <span class="lp-pet-chip"><img src="assets/img/pet-vip-suite.jpg" alt="Kelinci"> Kelinci</span>
                        <span class="lp-pet-chip"><img src="assets/img/pet-dog-large.jpg" alt="Ras Besar"> Ras Besar</span>
                    </div>

                    <div class="lp-hero-cta">
                        <a href="login.php" class="lp-btn lp-btn-primary lp-btn-lg">
                            <svg class="lp-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="8" cy="21" r="1"></circle>
                                <circle cx="19" cy="21" r="1"></circle>
                                <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                            </svg>
                            Masuk ke Sistem Kasir &amp; Staf (POS)
                        </a>
                        <a href="portal/index.php" class="lp-btn lp-btn-secondary lp-btn-lg">
                            <svg class="lp-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path>
                                <path d="M2 12h20"></path>
                            </svg>
                            Buka Portal Mandiri Pelanggan
                        </a>
                    </div>

                    <div class="lp-hero-meta">
                        Baru instalasi?
                        <a href="install.php" style="display: inline-flex; align-items: center; gap: 4px; vertical-align: middle;">
                            <svg class="lp-svg-icon" style="width: 14px; height: 14px;" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                            </svg>
                            Buka Setup Database
                        </a>
                    </div>
                </div>

                <div class="lp-hero-visual">
                    <div class="lp-float-card lp-float-top">
                        <span class="lp-float-icon"><img src="assets/img/pet-cat-cozy.jpg" alt="Mochi"></span>
                        <div>
                            <div class="lp-float-title">Mochi &amp; Sahabat</div>
                            <div class="lp-float-sub">Kamar Pet Hotel Nyaman</div>
                        </div>
                    </div>

                    <div class="lp-hero-frame">
                        <img src="assets/img/hero-pets.jpg" alt="Kucing, anjing golden retriever, dan kelinci putih di Pet Shop & Pet Hotel">
                    </div>

                    <div class="lp-float-card lp-float-bottom">
                        <span class="lp-float-icon" style="color: var(--lp-primary);" aria-hidden="true">
                            <svg class="lp-svg-icon" style="width: 19px; height: 19px;" viewBox="0 0 24 24">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path>
                                <path d="m9 12 2 2 4-4"></path>
                            </svg>
                        </span>
                        <div>
                            <div class="lp-float-title">Perawatan Penuh Kasih</div>
                            <div class="lp-float-sub">Pakan terukur &amp; ruang higienis</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lp-stats">
                <div class="lp-stat-card">
                    <div class="lp-stat-value">4 Tipe Kamar</div>
                    <div class="lp-stat-label">Small, Medium, Large hingga VIP AC</div>
                </div>
                <div class="lp-stat-card">
                    <div class="lp-stat-value">POS + Repack</div>
                    <div class="lp-stat-label">Pecah karung &amp; susut gram otomatis</div>
                </div>
                <div class="lp-stat-card">
                    <div class="lp-stat-value">Auto Overstay</div>
                    <div class="lp-stat-label">Kalkulasi denda keterlambatan per jam</div>
                </div>
                <div class="lp-stat-card">
                    <div class="lp-stat-value">Portal Mandiri</div>
                    <div class="lp-stat-label">Profil anabul &amp; reservasi online</div>
                </div>
            </div>
        </div>
    </header>

    <!-- Paket Pet Hotel (Pricing Cards) -->
    <section class="lp-section" id="kamar-hotel">
        <div class="lp-container">
            <div class="lp-section-header">
                <span class="lp-eyebrow">Pet Hotel</span>
                <h2>Pilihan Kamar Pet Hotel</h2>
                <p>Harga transparan per malam. Pilih ukuran dan fasilitas kamar terbaik sesuai kenyamanan anabul kesayangan Anda.</p>
            </div>

            <div class="lp-pricing-grid">
                <article class="lp-plan">
                    <div class="lp-plan-media">
                        <img src="assets/img/pet-cat-cozy.jpg" alt="Kucing kecil bersantai di kamar Small Cozy Stay" loading="lazy">
                        <span class="lp-plan-pet-tag">Kucing &amp; Kelinci</span>
                    </div>
                    <div class="lp-plan-body">
                        <div class="lp-plan-tier">Small</div>
                        <h3>Cozy Stay</h3>
                        <p class="lp-plan-desc">Kamar nyaman dan tenang untuk anabul berukuran kecil.</p>
                        <div class="lp-plan-price">
                            <span class="lp-plan-amount">Rp50.000</span>
                            <span class="lp-plan-unit">/ malam</span>
                        </div>
                        <ul class="lp-plan-list">
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Ruang istirahat pribadi</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Tempat makan dan minum</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Pembersihan area kamar rutin</span></li>
                        </ul>
                        <a href="portal/index.php" class="lp-btn lp-btn-secondary lp-plan-cta">Reservasi Kamar</a>
                    </div>
                </article>

                <article class="lp-plan">
                    <div class="lp-plan-media">
                        <img src="assets/img/pet-dog-comfort.jpg" alt="Anjing Corgi ceria di kamar Medium Comfort Stay" loading="lazy">
                        <span class="lp-plan-pet-tag">Anjing Sedang / Kucing</span>
                    </div>
                    <div class="lp-plan-body">
                        <div class="lp-plan-tier">Medium</div>
                        <h3>Comfort Stay</h3>
                        <p class="lp-plan-desc">Ruang lebih lega untuk anabul berukuran sedang agar tetap aktif.</p>
                        <div class="lp-plan-price">
                            <span class="lp-plan-amount">Rp75.000</span>
                            <span class="lp-plan-unit">/ malam</span>
                        </div>
                        <ul class="lp-plan-list">
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Kamar lebih luas</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Tempat makan dan minum</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Pembersihan area kamar rutin</span></li>
                        </ul>
                        <a href="portal/index.php" class="lp-btn lp-btn-secondary lp-plan-cta">Reservasi Kamar</a>
                    </div>
                </article>

                <article class="lp-plan">
                    <div class="lp-plan-media">
                        <img src="assets/img/pet-dog-large.jpg" alt="Anjing Golden Retriever nyaman di kamar Large Spacious Stay" loading="lazy">
                        <span class="lp-plan-pet-tag">Anjing Ras Besar</span>
                    </div>
                    <div class="lp-plan-body">
                        <div class="lp-plan-tier">Large</div>
                        <h3>Spacious Stay</h3>
                        <p class="lp-plan-desc">Kamar ekstra lega untuk anabul ras besar yang butuh ruang gerak.</p>
                        <div class="lp-plan-price">
                            <span class="lp-plan-amount">Rp110.000</span>
                            <span class="lp-plan-unit">/ malam</span>
                        </div>
                        <ul class="lp-plan-list">
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Ruang gerak lebih luas</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Tempat makan dan minum</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Pembersihan area kamar rutin</span></li>
                        </ul>
                        <a href="portal/index.php" class="lp-btn lp-btn-secondary lp-plan-cta">Reservasi Kamar</a>
                    </div>
                </article>

                <article class="lp-plan lp-plan-featured">
                    <span class="lp-plan-badge">Premium AC</span>
                    <div class="lp-plan-media">
                        <img src="assets/img/pet-vip-suite.jpg" alt="Kucing Persia dan kelinci bersantai di kamar VIP AC" loading="lazy">
                        <span class="lp-plan-pet-tag">Semua Anabul • VIP</span>
                    </div>
                    <div class="lp-plan-body">
                        <div class="lp-plan-tier">VIP AC</div>
                        <h3>VIP Stay</h3>
                        <p class="lp-plan-desc">Penginapan premium ber-AC dengan kenyamanan maksimal untuk anabul.</p>
                        <div class="lp-plan-price">
                            <span class="lp-plan-amount">Rp175.000</span>
                            <span class="lp-plan-unit">/ malam</span>
                        </div>
                        <ul class="lp-plan-list">
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Kamar ber-AC suhu terjaga</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Tempat makan dan minum</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Pembersihan area kamar prioritas</span></li>
                        </ul>
                        <a href="portal/index.php" class="lp-btn lp-btn-primary lp-plan-cta">Reservasi VIP</a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- Fitur Utama (Bento Grid) -->
    <section class="lp-section lp-bento-section" id="fitur-utama">
        <div class="lp-container">
            <div class="lp-section-header">
                <span class="lp-eyebrow">Fitur Unggulan</span>
                <h2>Dirancang untuk Operasional Harian Tanpa Ribet</h2>
                <p>Semua proses penting pet shop dan pet hotel terhubung dalam satu alur kerja yang akurat.</p>
            </div>

            <div class="lp-bento-grid">
                <div class="lp-bento-card lp-span-7">
                    <div class="lp-bento-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <circle cx="8" cy="21" r="1"></circle>
                            <circle cx="19" cy="21" r="1"></circle>
                            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                        </svg>
                    </div>
                    <h3>Kasir POS Hibrida &amp; Repack Pakan</h3>
                    <p>
                        Transaksi penjualan ritel terintegrasi langsung dengan fitur pemecahan karung pakan besar ke kemasan eceran, lengkap dengan pencatatan susut gram otomatis agar stok selalu akurat.
                    </p>
                    <div class="lp-bento-tags">
                        <span class="lp-tag">Kasir Cepat</span>
                        <span class="lp-tag">Pecah Karung (Repack)</span>
                        <span class="lp-tag">Susut Gram Otomatis</span>
                    </div>
                </div>

                <div class="lp-bento-card lp-span-5">
                    <div class="lp-bento-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 10.5 12 3l9 7.5"></path>
                            <path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"></path>
                            <path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"></path>
                        </svg>
                    </div>
                    <h3>Pet Hotel &amp; Denda Overstay</h3>
                    <p>
                        Reservasi kamar inap berbagai ukuran (Small hingga VIP), opsi pakan harian, serta perhitungan denda keterlambatan penjemputan otomatis per jam.
                    </p>
                    <div class="lp-bento-tags">
                        <span class="lp-tag">Check-in / Check-out</span>
                        <span class="lp-tag">Kalkulasi Overstay</span>
                    </div>
                </div>

                <div class="lp-bento-card lp-span-6">
                    <div class="lp-bento-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <rect width="14" height="20" x="5" y="2" rx="2" ry="2"></rect>
                            <path d="M12 18h.01"></path>
                        </svg>
                    </div>
                    <h3>Portal Mandiri Pelanggan</h3>
                    <p>
                        Pelanggan dapat mendaftarkan profil anabul, memantau status reservasi kamar, hingga melihat riwayat transaksi secara mandiri dari perangkat mereka.
                    </p>
                    <div class="lp-bento-tags">
                        <span class="lp-tag">Profil Anabul</span>
                        <span class="lp-tag">Riwayat Transaksi</span>
                    </div>
                </div>

                <div class="lp-bento-card lp-span-6">
                    <div class="lp-bento-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                    </div>
                    <h3>Transaksi ACID &amp; Kontrol Stok</h3>
                    <p>
                        Dibangun dengan arsitektur PHP modern yang memisahkan logika bisnis dan menjamin integritas data stok serta transaksi harian tetap konsisten.
                    </p>
                    <div class="lp-bento-tags">
                        <span class="lp-tag">ACID Transactions</span>
                        <span class="lp-tag">Audit Stok</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Bottom CTA -->
    <section class="lp-section">
        <div class="lp-container">
            <div class="lp-cta-box">
                <span class="lp-cta-paw lp-cta-paw-left" aria-hidden="true">
                    <svg style="width: 96px; height: 96px; stroke: currentColor; stroke-width: 1.5; fill: none;" viewBox="0 0 24 24">
                        <circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle>
                        <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path>
                    </svg>
                </span>
                <span class="lp-cta-paw lp-cta-paw-right" aria-hidden="true">
                    <svg style="width: 96px; height: 96px; stroke: currentColor; stroke-width: 1.5; fill: none;" viewBox="0 0 24 24">
                        <circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle>
                        <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path>
                    </svg>
                </span>
                <div class="lp-cta-avatars">
                    <img src="assets/img/pet-cat-cozy.jpg" alt="Kucing">
                    <img src="assets/img/pet-dog-comfort.jpg" alt="Anjing Corgi">
                    <img src="assets/img/pet-vip-suite.jpg" alt="Kucing Persia dan Kelinci">
                    <img src="assets/img/pet-dog-large.jpg" alt="Anjing Golden Retriever">
                </div>
                <h2>Siap Mulai Menggunakan <?php echo htmlspecialchars(APP_NAME); ?>?</h2>
                <p>Masuk ke dashboard kasir &amp; staf untuk mengelola operasional, atau buka portal pelanggan untuk melakukan reservasi kamar anabul kesayangan Anda.</p>
                <div class="lp-cta-actions">
                    <a href="login.php" class="lp-btn lp-btn-white lp-btn-lg">Masuk ke Sistem POS</a>
                    <a href="portal/index.php" class="lp-btn lp-btn-outline-light lp-btn-lg">Buka Portal Pelanggan</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="lp-footer">
        <div class="lp-container lp-footer-inner">
            <div>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(APP_NAME); ?>. Solusi Terpadu Pet Shop, Salon &amp; Pet Hotel.</div>
            <div class="lp-footer-links">
                <a href="login.php">Login Staf</a>
                <a href="portal/index.php">Portal Pelanggan</a>
                <a href="install.php">Setup Database</a>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var hero = document.getElementById('heroSpotlight');
            if (!hero) return;
            hero.addEventListener('mousemove', function (e) {
                var rect = hero.getBoundingClientRect();
                hero.style.setProperty('--mouse-x', (e.clientX - rect.left) + 'px');
                hero.style.setProperty('--mouse-y', (e.clientY - rect.top) + 'px');
            });
        })();
    </script>
</body>
</html>
