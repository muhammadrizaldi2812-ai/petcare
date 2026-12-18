<?php
require_once 'config/config.php';

// Redirect otomatis jika sudah login (staf atau pelanggan)
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
if (isCustomerLoggedIn()) {
    header('Location: portal/index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetCare</title>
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
            box-shadow: 0 6px 14px var(--color-primary-shadow, rgba(2, 132, 199, 0.25));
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
            box-shadow: 0 8px 20px -4px var(--color-primary-shadow, rgba(2, 132, 199, 0.45));
        }

        .lp-btn-primary:hover {
            box-shadow: 0 12px 26px -4px var(--color-primary-shadow-strong, rgba(2, 132, 199, 0.55));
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
                radial-gradient(600px circle at var(--mouse-x, 50%) var(--mouse-y, 20%), var(--color-primary-glow, rgba(2, 132, 199, 0.14)), transparent 60%),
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
            background: radial-gradient(circle at 60% 40%, var(--color-primary-glow-strong, rgba(14, 165, 233, 0.22)), var(--color-primary-soft, rgba(2, 132, 199, 0.04)) 65%, transparent 80%);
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
            background: var(--color-primary-soft, #e0f2fe);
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
            background: linear-gradient(180deg, var(--color-primary-deeper, #0f172a) 0%, var(--color-primary-deep, #1e293b) 100%);
            color: #ffffff;
            border-color: var(--color-primary-border, rgba(56, 189, 248, 0.45));
            box-shadow: 0 22px 44px -14px var(--color-primary-shadow, rgba(2, 132, 199, 0.35));
        }

        .lp-plan-featured:hover {
            border-color: var(--color-primary-tint, #38bdf8);
            box-shadow: 0 26px 50px -14px var(--color-primary-shadow-strong, rgba(2, 132, 199, 0.45));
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

        .lp-plan-featured .lp-plan-tier { color: var(--color-primary-tint, #38bdf8); }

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
            background: var(--color-primary-soft-dark, rgba(56, 189, 248, 0.2));
            color: var(--color-primary-tint, #38bdf8);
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
            border-color: var(--color-primary-border, rgba(2, 132, 199, 0.35));
            box-shadow: 0 16px 34px -14px rgba(15, 23, 42, 0.08);
        }

        .lp-span-7 { grid-column: span 7; }
        .lp-span-5 { grid-column: span 5; }
        .lp-span-6 { grid-column: span 6; }

        .lp-bento-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--color-primary-soft, #f0f9ff) 0%, #ffffff 100%);
            border: 1px solid var(--color-primary-border, rgba(2, 132, 199, 0.18));
            color: var(--lp-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            box-shadow: 0 6px 14px var(--color-primary-soft, rgba(2, 132, 199, 0.08));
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
            border: 1px solid var(--color-primary-border, rgba(2, 132, 199, 0.2));
            padding: 5px 11px;
            border-radius: 999px;
        }

        /* Bottom CTA Banner */
        .lp-cta-box {
            background: linear-gradient(135deg, var(--color-primary-deeper, #0f172a) 0%, var(--lp-primary-dark) 100%);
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
            padding: 44px 0 28px;
            border-top: 1px solid var(--lp-border);
            background: var(--lp-surface);
            color: var(--lp-muted);
            font-size: 0.96rem;
        }

        .lp-footer-grid {
            display: grid;
            grid-template-columns: 1.4fr 0.8fr 0.9fr 1.3fr;
            gap: 28px;
            padding-bottom: 28px;
            border-bottom: 1px solid var(--lp-border);
        }

        .lp-footer-desc {
            margin: 10px 0 0;
            max-width: 290px;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .lp-footer-socials {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 14px;
        }

        .lp-social-btn {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            border: 1px solid var(--lp-border);
            background: var(--lp-bg);
            color: var(--lp-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.16s ease;
        }

        .lp-social-btn:hover {
            color: var(--lp-primary);
            border-color: var(--color-primary-border, rgba(2, 132, 199, 0.35));
            background: var(--lp-primary-soft);
        }

        .lp-newsletter-desc {
            margin: 0 0 12px;
            font-size: 0.93rem;
            line-height: 1.5;
        }

        .lp-newsletter-form {
            display: flex;
            gap: 8px;
        }

        .lp-newsletter-form input[type="email"] {
            flex: 1;
            min-width: 0;
            padding: 10px 12px;
            border: 1px solid var(--lp-border);
            border-radius: 10px;
            background: var(--lp-bg);
            color: var(--lp-ink);
            font: inherit;
            font-size: 0.92rem;
            outline: none;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .lp-newsletter-form input[type="email"]:focus {
            border-color: var(--lp-primary);
            box-shadow: 0 0 0 3px var(--lp-primary-soft);
            background: #ffffff;
        }

        .lp-newsletter-msg {
            margin-top: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #059669;
            display: none;
        }

        .lp-footer-title {
            margin: 0 0 12px;
            color: var(--lp-ink);
            font-size: 0.98rem;
            font-weight: 700;
        }

        .lp-footer-col-links {
            display: flex;
            flex-direction: column;
            gap: 9px;
            font-size: 0.94rem;
        }

        .lp-footer-col-links a {
            color: var(--lp-muted);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.16s ease;
        }

        .lp-footer-col-links a:hover { color: var(--lp-ink); }

        .lp-footer-bottom {
            padding-top: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 0.9rem;
        }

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
            .lp-footer-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 720px) {
            .lp-container { padding: 0 16px; }
            .lp-nav-inner { height: 64px; gap: 10px; }
            .lp-brand { font-size: 1.3rem; gap: 11px; }
            .lp-brand-icon { width: 38px; height: 38px; min-width: 38px; min-height: 38px; border-radius: 10px; }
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
            .lp-footer { padding: 32px 0 24px; }
            .lp-footer-grid { grid-template-columns: 1fr; gap: 24px; }
            .lp-footer-bottom { flex-direction: column; text-align: center; gap: 6px; }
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
                <span>PetCare</span>
            </a>

            <div class="lp-nav-links">
                <a href="#kamar-hotel">Pet Hotel</a>
                <a href="#fitur-utama">Layanan</a>
                <a href="#mulai-sekarang">Gabung</a>
            </div>

            <div class="lp-nav-actions">
                <a href="login.php?tab=register" class="lp-btn lp-btn-ghost">Daftar</a>
                <a href="login.php" class="lp-btn lp-btn-primary">Masuk</a>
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
                        <span>Pet Shop &amp; Pet Hotel Digital</span>
                    </div>

                    <h1>
                        Perawatan &amp; Pet Hotel <span class="lp-gradient-text">Lebih Mudah &amp; Nyaman</span>
                    </h1>

                    <p class="lp-hero-sub">
                        Belanja pakan, reservasi kamar Pet Hotel, hingga pantau kondisi anabul secara real-time dalam satu aplikasi.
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
                                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                                <polyline points="10 17 15 12 10 7"></polyline>
                                <line x1="15" x2="3" y1="12" y2="12"></line>
                            </svg>
                            Masuk
                        </a>
                        <a href="login.php?tab=register" class="lp-btn lp-btn-secondary lp-btn-lg">
                            <svg class="lp-svg-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <line x1="19" x2="19" y1="8" y2="14"></line>
                                <line x1="22" x2="16" y1="11" y2="11"></line>
                            </svg>
                            Daftar
                        </a>
                    </div>
                </div>

                <div class="lp-hero-visual">
                    <div class="lp-float-card lp-float-top">
                        <span class="lp-float-icon"><img src="assets/img/pet-cat-cozy.jpg" alt="Mochi"></span>
                        <div>
                            <div class="lp-float-title">Mochi &amp; Sahabat</div>
                            <div class="lp-float-sub">Pet Hotel Nyaman</div>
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
                            <div class="lp-float-title">Perawatan Terjaga</div>
                            <div class="lp-float-sub">Pakan &amp; ruang higienis</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lp-stats">
                <div class="lp-stat-card">
                    <div class="lp-stat-value">4 Pilihan Kamar</div>
                    <div class="lp-stat-label">Small hingga VIP ber-AC</div>
                </div>
                <div class="lp-stat-card">
                    <div class="lp-stat-value">Booking Online</div>
                    <div class="lp-stat-label">Reservasi cepat tanpa antre</div>
                </div>
                <div class="lp-stat-card">
                    <div class="lp-stat-value">Live Tracking</div>
                    <div class="lp-stat-label">Pantau status inap real-time</div>
                </div>
                <div class="lp-stat-card">
                    <div class="lp-stat-value">Struk Digital</div>
                    <div class="lp-stat-label">Riwayat transaksi tersimpan</div>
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
                <p>Tarif transparan per malam sesuai ukuran dan kenyamanan anabul Anda.</p>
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
                        <p class="lp-plan-desc">Kamar tenang untuk anabul berukuran kecil.</p>
                        <div class="lp-plan-price">
                            <span class="lp-plan-amount">Rp50.000</span>
                            <span class="lp-plan-unit">/ malam</span>
                        </div>
                        <ul class="lp-plan-list">
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Ruang istirahat pribadi</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Makan &amp; minum</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Pembersihan rutin</span></li>
                        </ul>
                        <a href="login.php" class="lp-btn lp-btn-secondary lp-plan-cta">Reservasi</a>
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
                        <p class="lp-plan-desc">Ruang lebih lega untuk anabul berukuran sedang.</p>
                        <div class="lp-plan-price">
                            <span class="lp-plan-amount">Rp75.000</span>
                            <span class="lp-plan-unit">/ malam</span>
                        </div>
                        <ul class="lp-plan-list">
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Kamar lebih luas</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Makan &amp; minum</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Pembersihan rutin</span></li>
                        </ul>
                        <a href="login.php" class="lp-btn lp-btn-secondary lp-plan-cta">Reservasi</a>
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
                        <p class="lp-plan-desc">Kamar ekstra lega untuk anabul ras besar.</p>
                        <div class="lp-plan-price">
                            <span class="lp-plan-amount">Rp110.000</span>
                            <span class="lp-plan-unit">/ malam</span>
                        </div>
                        <ul class="lp-plan-list">
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Ruang gerak luas</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Makan &amp; minum</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Pembersihan rutin</span></li>
                        </ul>
                        <a href="login.php" class="lp-btn lp-btn-secondary lp-plan-cta">Reservasi</a>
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
                        <p class="lp-plan-desc">Kamar premium ber-AC untuk kenyamanan maksimal.</p>
                        <div class="lp-plan-price">
                            <span class="lp-plan-amount">Rp175.000</span>
                            <span class="lp-plan-unit">/ malam</span>
                        </div>
                        <ul class="lp-plan-list">
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Kamar ber-AC terjaga</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Makan &amp; minum</span></li>
                            <li><span class="lp-check" aria-hidden="true"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;stroke-width:3;fill:none;stroke-linecap:round;stroke-linejoin:round;"><polyline points="20 6 9 17 4 12"></polyline></svg></span><span>Pembersihan prioritas</span></li>
                        </ul>
                        <a href="login.php" class="lp-btn lp-btn-primary lp-plan-cta">Reservasi VIP</a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- Fitur Utama (Bento Grid) -->
    <section class="lp-section lp-bento-section" id="fitur-utama">
        <div class="lp-container">
            <div class="lp-section-header">
                <span class="lp-eyebrow">Layanan Digital</span>
                <h2>Semua Kebutuhan Anabul dalam Satu Platform</h2>
                <p>Belanja pakan hingga pantau penginapan anabul secara lebih praktis dan transparan.</p>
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
                    <h3>Belanja Pakan &amp; Kebutuhan</h3>
                    <p>
                        Pilihan pakan kemasan utuh maupun eceran higienis dengan pencatatan struk digital yang rapi.
                    </p>
                    <div class="lp-bento-tags">
                        <span class="lp-tag">Pakan Berkualitas</span>
                        <span class="lp-tag">Kemasan Higienis</span>
                        <span class="lp-tag">Struk Digital</span>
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
                    <h3>Pet Hotel &amp; Reservasi</h3>
                    <p>
                        Pilih kamar Small hingga VIP ber-AC dengan tarif transparan dan opsi pakan fleksibel.
                    </p>
                    <div class="lp-bento-tags">
                        <span class="lp-tag">Booking Cepat</span>
                        <span class="lp-tag">Pakan Fleksibel</span>
                    </div>
                </div>

                <div class="lp-bento-card lp-span-6">
                    <div class="lp-bento-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <rect width="14" height="20" x="5" y="2" rx="2" ry="2"></rect>
                            <path d="M12 18h.01"></path>
                        </svg>
                    </div>
                    <h3>Anabul &amp; Live Tracking</h3>
                    <p>
                        Simpan data kesehatan serta alergi anabul dan pantau status penitipan secara real-time.
                    </p>
                    <div class="lp-bento-tags">
                        <span class="lp-tag">Profil Anabul</span>
                        <span class="lp-tag">Pantau Real-Time</span>
                    </div>
                </div>

                <div class="lp-bento-card lp-span-6">
                    <div class="lp-bento-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                    </div>
                    <h3>Pembayaran &amp; Riwayat</h3>
                    <p>
                        Pembayaran digital praktis dengan bukti transaksi dan riwayat perawatan yang selalu tersimpan.
                    </p>
                    <div class="lp-bento-tags">
                        <span class="lp-tag">Bayar Praktis</span>
                        <span class="lp-tag">Riwayat Transaksi</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Bottom CTA -->
    <section class="lp-section" id="mulai-sekarang">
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
                <h2>Siap Berikan Perawatan Terbaik?</h2>
                <p>Masuk untuk memesan kamar Pet Hotel dan memantau kondisi anabul secara real-time.</p>
                <div class="lp-cta-actions">
                    <a href="login.php" class="lp-btn lp-btn-white lp-btn-lg">Masuk</a>
                    <a href="login.php?tab=register" class="lp-btn lp-btn-outline-light lp-btn-lg">Daftar Akun</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="lp-footer">
        <div class="lp-container">
            <div class="lp-footer-grid">
                <div>
                    <a href="index.php" class="lp-brand">
                        <span class="lp-brand-icon" aria-hidden="true">
                            <svg class="lp-svg-icon" style="width: 20px; height: 20px;" viewBox="0 0 24 24">
                                <circle cx="11" cy="4" r="2"></circle>
                                <circle cx="18" cy="8" r="2"></circle>
                                <circle cx="20" cy="16" r="2"></circle>
                                <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path>
                            </svg>
                        </span>
                        <span>PetCare</span>
                    </a>
                    <p class="lp-footer-desc">Layanan Pet Shop, perawatan harian, dan Pet Hotel digital untuk kenyamanan anabul Anda.</p>
                    <div class="lp-footer-socials" aria-label="Media Sosial PetCare">
                        <a href="#mulai-sekarang" class="lp-social-btn" aria-label="Instagram" title="Instagram">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"></line></svg>
                        </a>
                        <a href="#mulai-sekarang" class="lp-social-btn" aria-label="Facebook" title="Facebook">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
                        </a>
                        <a href="#mulai-sekarang" class="lp-social-btn" aria-label="WhatsApp" title="WhatsApp">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
                        </a>
                    </div>
                </div>

                <div>
                    <h4 class="lp-footer-title">Navigasi</h4>
                    <div class="lp-footer-col-links">
                        <a href="#kamar-hotel">Pet Hotel</a>
                        <a href="#fitur-utama">Layanan</a>
                        <a href="#mulai-sekarang">Gabung</a>
                    </div>
                </div>

                <div>
                    <h4 class="lp-footer-title">Akun &amp; Operasional</h4>
                    <div class="lp-footer-col-links">
                        <a href="login.php">Masuk</a>
                        <a href="login.php?tab=register">Daftar Akun</a>
                        <span>08.00 – 20.00 WIB</span>
                    </div>
                </div>

                <div>
                    <h4 class="lp-footer-title">Newsletter</h4>
                    <p class="lp-newsletter-desc">Dapatkan info promo &amp; tips terbaru seputar anabul.</p>
                    <form class="lp-newsletter-form" id="newsletterForm">
                        <input type="email" id="newsletterEmail" placeholder="Email Anda..." required aria-label="Email newsletter">
                        <button type="submit" class="lp-btn lp-btn-primary" style="padding: 9px 14px; font-size: 0.84rem; flex-shrink: 0;">Kirim</button>
                    </form>
                    <div class="lp-newsletter-msg" id="newsletterMsg">Terima kasih! Email Anda telah terdaftar.</div>
                </div>
            </div>

            <div class="lp-footer-bottom">
                <div>&copy; <?php echo date('Y'); ?> PetCare.</div>
                <div>Pet Shop, Perawatan &amp; Pet Hotel.</div>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var hero = document.getElementById('heroSpotlight');
            if (hero) {
                hero.addEventListener('mousemove', function (e) {
                    var rect = hero.getBoundingClientRect();
                    hero.style.setProperty('--mouse-x', (e.clientX - rect.left) + 'px');
                    hero.style.setProperty('--mouse-y', (e.clientY - rect.top) + 'px');
                });
            }

            var nlForm = document.getElementById('newsletterForm');
            var nlMsg = document.getElementById('newsletterMsg');
            if (nlForm && nlMsg) {
                nlForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    nlMsg.style.display = 'block';
                    nlForm.reset();
                });
            }
        })();
    </script>
</body>
</html>
