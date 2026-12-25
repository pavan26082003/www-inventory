<?php
declare(strict_types=1);

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rs_valid_entity_id')) {
    function rs_valid_entity_id(?string $value): bool
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return false;
        }

        return preg_match('/^[a-f0-9]{32}$/i', $value) === 1
            || preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $value) === 1;
    }
}

if (!function_exists('rs_entity_or_default')) {
    function rs_entity_or_default(?string $value, string $default): string
    {
        return rs_valid_entity_id($value) ? strtolower(trim((string) $value)) : strtolower($default);
    }
}

if (!function_exists('rs_brand_initials')) {
    function rs_brand_initials(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            return 'RS';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $initials = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $initials .= function_exists('mb_substr') ? mb_substr($part, 0, 1) : substr($part, 0, 1);
            }

            if ((function_exists('mb_strlen') ? mb_strlen($initials) : strlen($initials)) >= 2) {
                break;
            }
        }

        $initials = strtoupper($initials);

        return $initials !== '' ? $initials : 'RS';
    }
}

$defaultBrandId  = '00000000-0000-0000-0000-000000000001';
$defaultBranchId = '00000000-0000-0000-0000-000000000101';

$brandId  = rs_entity_or_default((string) ($brandId ?? $defaultBrandId), $defaultBrandId);
$branchId = rs_entity_or_default((string) ($branchId ?? $defaultBranchId), $defaultBranchId);

$brandProfile = is_array($brandProfile ?? null) ? $brandProfile : [];
$moduleUrls   = is_array($moduleUrls ?? null) ? $moduleUrls : [];

$pageTitle        = trim((string) ($pageTitle ?? 'Restaurant Management System'));
$brandName        = trim((string) ($brandProfile['brand_name'] ?? 'Restaurant System'));
$platformName     = trim((string) ($brandProfile['platform_name'] ?? 'Restaurant Management System'));
$brandStatus      = trim((string) ($brandProfile['status'] ?? 'Active'));
$scope            = trim((string) ($brandProfile['scope'] ?? 'Brand & branch scoped access'));
$currency         = trim((string) ($brandProfile['currency'] ?? 'INR'));
$timezone         = trim((string) ($brandProfile['timezone'] ?? 'Asia/Kolkata'));
$subscriptionPlan = trim((string) ($brandProfile['subscription_plan'] ?? 'starter'));
$mailId           = trim((string) ($brandProfile['mail_id'] ?? ''));
$mobile           = trim((string) ($brandProfile['mobile'] ?? ''));
$setupCompleted   = (int) ($brandProfile['is_setup_completed'] ?? 0);

$branchName       = trim((string) ($brandProfile['branch_name'] ?? 'Main Branch'));
$branchCode       = trim((string) ($brandProfile['branch_code'] ?? ''));
$branchCity       = trim((string) ($brandProfile['branch_city'] ?? ''));
$branchAddress    = trim((string) ($brandProfile['branch_address'] ?? ''));
$branchPhone      = trim((string) ($brandProfile['branch_phone'] ?? ''));
$branchEmail      = trim((string) ($brandProfile['branch_email'] ?? ''));
$branchStatus     = trim((string) ($brandProfile['branch_status'] ?? 'Active'));

$branchesCount       = (int) ($brandProfile['branches_count'] ?? 0);
$todayOrders         = (int) ($brandProfile['today_orders'] ?? 0);
$totalTables         = (int) ($brandProfile['total_tables'] ?? 0);
$activeTables        = (int) ($brandProfile['active_tables'] ?? 0);
$pendingRequests     = (int) ($brandProfile['pending_requests'] ?? 0);
$liveKitchenTickets  = (int) ($brandProfile['live_kitchen_tickets'] ?? 0);

$brandInitials = rs_brand_initials($brandName);
$brandLogo     = trim((string) ($brandProfile['logo'] ?? ''));
$brandFavicon  = trim((string) ($brandProfile['favicon'] ?? ''));

$faviconType = 'image/x-icon';
if ($brandFavicon !== '') {
    $ext = strtolower((string) pathinfo((string) parse_url($brandFavicon, PHP_URL_PATH), PATHINFO_EXTENSION));
    
    // Replace match expression with switch statement for PHP 7.4 compatibility
    switch ($ext) {
        case 'svg':
            $faviconType = 'image/svg+xml';
            break;
        case 'png':
            $faviconType = 'image/png';
            break;
        case 'jpg':
        case 'jpeg':
            $faviconType = 'image/jpeg';
            break;
        case 'webp':
            $faviconType = 'image/webp';
            break;
        case 'ico':
            $faviconType = 'image/x-icon';
            break;
        default:
            $faviconType = 'image/x-icon';
            break;
    }
}

$brandPageUrl    = (string) ($moduleUrls['brand'] ?? '#');
$customerPageUrl = (string) ($moduleUrls['customer'] ?? '#');
$waiterPageUrl   = (string) ($moduleUrls['waiter'] ?? '#');
$kitchenPageUrl  = (string) ($moduleUrls['kitchen'] ?? '#');
$managerPageUrl  = (string) ($moduleUrls['manager'] ?? '#');

$navCards = [
    [
        'id' => 'brand',
        'number' => '01',
        'title' => 'Brand',
        'subtitle' => 'Central business administration, branch structure, identity, settings, and ownership controls.',
        'href' => $brandPageUrl,
        'tag' => 'Administration',
        'metric' => 'Brand & Branch Control',
        'icon' => '
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 21h18"></path>
                <path d="M5 21V7l7-4 7 4v14"></path>
                <path d="M9 10h.01"></path>
                <path d="M15 10h.01"></path>
                <path d="M9 14h.01"></path>
                <path d="M15 14h.01"></path>
            </svg>
        ',
    ],
    [
        'id' => 'customer',
        'number' => '02',
        'title' => 'Customer',
        'subtitle' => 'Guest ordering flow, live order tracking, service requests, and premium dining interaction layer.',
        'href' => $customerPageUrl,
        'tag' => 'Guest Experience',
        'metric' => 'Ordering & Service Access',
        'icon' => '
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M8 3v8"></path>
                <path d="M12 3v8"></path>
                <path d="M10 11v10"></path>
                <path d="M17 3c1.657 0 3 1.79 3 4s-1.343 4-3 4v10"></path>
                <path d="M4 3v5a4 4 0 0 0 4 4"></path>
            </svg>
        ',
    ],
    [
        'id' => 'waiter',
        'number' => '03',
        'title' => 'Waiter',
        'subtitle' => 'Live floor handling, table actions, request response, order support, and service coordination for dine-in operations.',
        'href' => $waiterPageUrl,
        'tag' => 'Service Operations',
        'metric' => 'Live Table Workflow',
        'icon' => '
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M7 22v-6"></path>
                <path d="M17 22v-6"></path>
                <path d="M5 10h14"></path>
                <path d="M6 10l2-5h8l2 5"></path>
                <path d="M9 14h6"></path>
            </svg>
        ',
    ],
    [
        'id' => 'kitchen',
        'number' => '04',
        'title' => 'Kitchen',
        'subtitle' => 'Preparation board, KOT flow, item readiness, queue execution, and production-side status movement.',
        'href' => $kitchenPageUrl,
        'tag' => 'Production',
        'metric' => 'Kitchen Queue & Output',
        'icon' => '
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M8 4h8"></path>
                <path d="M7 8h10"></path>
                <path d="M6 12h12"></path>
                <path d="M8 16h8"></path>
                <path d="M10 20h4"></path>
            </svg>
        ',
    ],
    [
        'id' => 'manager',
        'number' => '05',
        'title' => 'Manager',
        'subtitle' => 'Billing visibility, staff overview, operational monitoring, alerts, branch performance, and control center.',
        'href' => $managerPageUrl,
        'tag' => 'Management',
        'metric' => 'Control & Analytics',
        'icon' => '
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 19V10"></path>
                <path d="M10 19V5"></path>
                <path d="M16 19v-8"></path>
                <path d="M22 19v-4"></path>
                <path d="M3 19h19"></path>
            </svg>
        ',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <?php if ($brandFavicon !== ''): ?>
        <link rel="icon" type="<?= e($faviconType) ?>" href="<?= e($brandFavicon) ?>">
    <?php endif; ?>
    <style>
        :root {
            --app-max-width: 1380px;
            --app-side-padding: 24px;
            --bg-1: #07111f;
            --bg-2: #0c1729;
            --surface: rgba(12, 21, 38, 0.72);
            --line: rgba(255,255,255,0.10);
            --text: #f8fbff;
            --text-soft: #c7d4ea;
            --text-dim: #8da0bf;
            --primary: #6d63ff;
            --primary-2: #4f86ff;
            --accent: #13d5be;
            --success: #3dd598;
            --shadow-xl: 0 35px 90px rgba(0, 0, 0, 0.42);
            --shadow-lg: 0 22px 55px rgba(0, 0, 0, 0.28);
            --shadow-md: 0 16px 34px rgba(0, 0, 0, 0.22);
            --radius-2xl: 34px;
            --radius-xl: 28px;
            --radius-lg: 22px;
            --radius-md: 18px;
            --transition: 220ms ease;
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at 12% 10%, rgba(109, 99, 255, 0.24), transparent 26%),
                radial-gradient(circle at 90% 12%, rgba(19, 213, 190, 0.18), transparent 24%),
                linear-gradient(180deg, var(--bg-1) 0%, var(--bg-2) 48%, #07101d 100%);
            overflow-x: hidden;
        }

        a { color: inherit; text-decoration: none; }
        button { font: inherit; }

        .app-container {
            width: 100%;
            max-width: var(--app-max-width);
            margin: 0 auto;
            padding-left: var(--app-side-padding);
            padding-right: var(--app-side-padding);
        }

        .landing-page {
            position: relative;
            min-height: 100vh;
            padding: 30px 0 54px;
            overflow: hidden;
        }

        .hero-shell { position: relative; z-index: 2; }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 28px;
            padding: 16px 18px;
            border-radius: 24px;
            border: 1px solid var(--line);
            background: rgba(11, 21, 37, 0.58);
            backdrop-filter: blur(18px);
            box-shadow: var(--shadow-md);
        }

        .brand-chip {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .brand-logo,
        .brand-logo-fallback {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            overflow: hidden;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            color: #fff;
            font-weight: 800;
            background: linear-gradient(135deg, rgba(109, 99, 255, 0.55), rgba(19, 213, 190, 0.42));
            border: 1px solid rgba(255,255,255,0.12);
        }

        .brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .brand-copy h1 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: var(--text);
        }

        .brand-copy p {
            margin: 5px 0 0;
            font-size: 13px;
            color: var(--text-soft);
            line-height: 1.55;
        }

        .topbar-status {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 11px 15px;
            border-radius: 999px;
            white-space: nowrap;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            color: var(--text-soft);
            font-size: 13px;
            font-weight: 700;
        }

        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--success);
            box-shadow: 0 0 0 6px rgba(61, 213, 152, 0.13);
        }

        .hero-card {
            display: grid;
            grid-template-columns: 1.16fr 0.84fr;
            gap: 26px;
            margin-bottom: 28px;
            padding: 36px;
            border-radius: var(--radius-2xl);
            background: linear-gradient(180deg, rgba(14, 25, 45, 0.94), rgba(8, 15, 29, 0.97));
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: var(--shadow-xl);
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 15px;
            margin-bottom: 18px;
            border-radius: 999px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            color: #dbe6fb;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
        }

        .hero-title {
            margin: 0 0 14px;
            font-size: clamp(32px, 4vw, 54px);
            line-height: 1.01;
            letter-spacing: -0.04em;
            color: var(--text);
        }

        .hero-title .accent {
            background: linear-gradient(135deg, #ffffff 10%, #aafcff 80%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero-desc {
            margin: 0;
            max-width: 760px;
            color: var(--text-soft);
            font-size: 15px;
            line-height: 1.85;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 30px;
        }

        .btn {
            appearance: none;
            border: 0;
            outline: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 54px;
            padding: 0 22px;
            border-radius: 18px;
            cursor: pointer;
            transition: transform var(--transition), box-shadow var(--transition), background var(--transition);
            font-weight: 800;
        }

        .btn:hover { transform: translateY(-2px); }

        .btn-primary {
            color: #fff;
            background: linear-gradient(135deg, var(--primary), var(--primary-2) 55%, var(--accent));
            box-shadow: 0 18px 34px rgba(79, 134, 255, 0.22);
        }

        .btn-secondary {
            color: var(--text);
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.10);
        }

        .hero-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .stat-card {
            padding: 20px;
            border-radius: 24px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
        }

        .stat-card strong {
            display: block;
            margin-bottom: 10px;
            font-size: 28px;
            color: var(--text);
        }

        .stat-card span {
            display: block;
            color: var(--text-soft);
            font-size: 13px;
            line-height: 1.65;
        }

        .stat-card small {
            display: inline-flex;
            margin-top: 14px;
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(255,255,255,0.06);
            color: #dde8ff;
            font-size: 11px;
            font-weight: 800;
        }

        .quick-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .quick-card {
            padding: 20px 22px;
            border-radius: 24px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: var(--shadow-md);
        }

        .quick-label {
            margin: 0 0 10px;
            color: var(--text-dim);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .quick-value {
            margin: 0;
            color: var(--text);
            font-size: 26px;
            font-weight: 900;
        }

        .quick-note {
            margin: 8px 0 0;
            color: var(--text-soft);
            font-size: 13px;
            line-height: 1.65;
        }

        .section-head {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 16px;
            margin: 24px 0 18px;
        }

        .section-head h2 {
            margin: 0;
            color: var(--text);
            font-size: 28px;
            font-weight: 900;
        }

        .section-head p {
            margin: 7px 0 0;
            color: var(--text-soft);
            font-size: 14px;
            line-height: 1.7;
        }

        .section-meta {
            color: var(--text-dim);
            font-size: 13px;
            font-weight: 700;
        }

        .nav-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .nav-card {
            display: flex;
            flex-direction: column;
            min-height: 280px;
            padding: 24px;
            border-radius: 28px;
            background: linear-gradient(180deg, rgba(14, 25, 45, 0.96), rgba(8, 15, 27, 0.98));
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: var(--shadow-lg);
            transition: transform var(--transition), border-color var(--transition), box-shadow var(--transition);
        }

        .nav-card:hover {
            transform: translateY(-7px);
            border-color: rgba(109, 99, 255, 0.34);
            box-shadow: 0 30px 65px rgba(0, 0, 0, 0.34);
        }

        .nav-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 18px;
        }

        .nav-icon {
            width: 66px;
            height: 66px;
            border-radius: 20px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, rgba(109,99,255,0.22), rgba(19,213,190,0.18));
            border: 1px solid rgba(255,255,255,0.10);
            color: #fff;
            flex-shrink: 0;
        }

        .nav-icon svg {
            width: 30px;
            height: 30px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .nav-tag {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 76px;
            min-height: 34px;
            padding: 0 12px;
            border-radius: 999px;
            color: #eaf2ff;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .nav-number {
            color: var(--text-dim);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .nav-title {
            margin: 8px 0 10px;
            color: var(--text);
            font-size: 26px;
            font-weight: 900;
        }

        .nav-subtitle {
            margin: 0;
            color: var(--text-soft);
            font-size: 14px;
            line-height: 1.75;
        }

        .nav-metric {
            display: inline-flex;
            width: fit-content;
            margin-top: 15px;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            color: #ecf3ff;
            font-size: 12px;
            font-weight: 800;
        }

        .nav-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: auto;
            padding-top: 24px;
        }

        .nav-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-height: 48px;
            padding: 0 16px;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(109,99,255,0.24), rgba(19,213,190,0.18));
            border: 1px solid rgba(255,255,255,0.08);
            color: #fff;
            font-size: 14px;
            font-weight: 800;
        }

        .nav-pulse {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-dim);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .nav-pulse::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 0 6px rgba(19, 213, 190, 0.10);
        }

        .footer-note {
            margin-top: 28px;
            padding: 18px 20px;
            border-radius: 22px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            color: var(--text-soft);
            font-size: 14px;
            line-height: 1.8;
            box-shadow: var(--shadow-md);
        }

        .reveal {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.55s ease, transform 0.55s ease;
        }

        .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        @media (max-width: 1180px) {
            .hero-card,
            .nav-grid {
                grid-template-columns: 1fr;
            }

            .quick-strip {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 820px) {
            :root { --app-side-padding: 16px; }
            .topbar { flex-direction: column; align-items: stretch; }
            .hero-card { padding: 24px; }
            .hero-stats { grid-template-columns: 1fr 1fr; }
            .section-head { flex-direction: column; align-items: flex-start; }
        }

        @media (max-width: 580px) {
            .hero-title { font-size: 35px; }
            .hero-actions { flex-direction: column; }
            .btn { width: 100%; }
            .hero-stats { grid-template-columns: 1fr; }
            .nav-card { min-height: 240px; }
            .nav-footer { flex-direction: column; align-items: stretch; }
            .nav-link { justify-content: center; }
        }
    </style>
</head>
<body>
<main class="landing-page">
    <div class="app-container hero-shell">
        <header class="topbar reveal">
            <div class="brand-chip">
                <?php if ($brandLogo !== ''): ?>
                    <div class="brand-logo">
                        <img src="<?= e($brandLogo) ?>" alt="<?= e($brandName) ?>" loading="eager" decoding="async">
                    </div>
                <?php else: ?>
                    <div class="brand-logo-fallback"><?= e($brandInitials) ?></div>
                <?php endif; ?>

                <div class="brand-copy">
                    <h1><?= e($platformName) ?></h1>
                    <p><?= e($brandName) ?> · <?= e($branchName) ?> · Brand ID: <?= e($brandId) ?></p>
                </div>
            </div>

            <div class="topbar-status">
                <span class="status-dot"></span>
                <span><?= e($brandStatus) ?> · <?= e($scope) ?></span>
            </div>
        </header>

        <section class="hero-card reveal">
            <div class="hero-left">
                <div class="eyebrow">Enterprise Restaurant Control</div>

                <h2 class="hero-title">
                    Premium access to
                    <span class="accent">every restaurant operation layer</span>
                </h2>

                <p class="hero-desc">
                    This is the central navigation hub for your restaurant SaaS system. It loads the current brand identity,
                    branch context, branding assets, and operational summary from the database, then opens each module with the
                    correct brand and branch scope.
                </p>

                <div class="hero-actions">
                    <a class="btn btn-primary" href="#modules">Explore Modules</a>
                    <button class="btn btn-secondary" type="button" id="scrollTopBtn">Back to Top</button>
                </div>
            </div>

            <div class="hero-right">
                <div class="hero-stats">
                    <div class="stat-card">
                        <strong><?= e((string) $branchesCount) ?></strong>
                        <span>Total branches currently mapped to this restaurant brand.</span>
                        <small>Branches</small>
                    </div>

                    <div class="stat-card">
                        <strong><?= e((string) $todayOrders) ?></strong>
                        <span>Orders created today for the current branch context.</span>
                        <small>Today Orders</small>
                    </div>

                    <div class="stat-card">
                        <strong><?= e((string) $pendingRequests) ?></strong>
                        <span>Open service activity requiring attention in the current branch.</span>
                        <small>Requests</small>
                    </div>

                    <div class="stat-card">
                        <strong><?= e((string) $liveKitchenTickets) ?></strong>
                        <span>Live kitchen workload currently active for this branch.</span>
                        <small>Kitchen</small>
                    </div>
                </div>
            </div>
        </section>

        <section class="quick-strip">
            <article class="quick-card reveal">
                <p class="quick-label">Brand Identity</p>
                <h3 class="quick-value"><?= e($brandName) ?></h3>
                <p class="quick-note"><?= e($mailId !== '' ? $mailId : 'Brand email not available') ?><?= $mobile !== '' ? ' · ' . e($mobile) : '' ?></p>
            </article>

            <article class="quick-card reveal">
                <p class="quick-label">Branch Context</p>
                <h3 class="quick-value"><?= e($branchName) ?></h3>
                <p class="quick-note">
                    <?= e($branchCode !== '' ? $branchCode : 'Code unavailable') ?>
                    <?= $branchCity !== '' ? ' · ' . e($branchCity) : '' ?>
                    <?= $branchStatus !== '' ? ' · ' . e($branchStatus) : '' ?>
                </p>
            </article>

            <article class="quick-card reveal">
                <p class="quick-label">Setup & Region</p>
                <h3 class="quick-value"><?= $setupCompleted === 1 ? 'Completed' : 'Pending' ?></h3>
                <p class="quick-note"><?= e(ucfirst($subscriptionPlan)) ?> · <?= e(strtoupper($currency)) ?> · <?= e($timezone) ?></p>
            </article>
        </section>

        <section class="quick-strip">
            <article class="quick-card reveal">
                <p class="quick-label">Tables</p>
                <h3 class="quick-value"><?= e((string) $totalTables) ?></h3>
                <p class="quick-note">Total tables in this branch. Active tables: <?= e((string) $activeTables) ?></p>
            </article>

            <article class="quick-card reveal">
                <p class="quick-label">Branch Contact</p>
                <h3 class="quick-value"><?= e($branchPhone !== '' ? $branchPhone : 'Not Set') ?></h3>
                <p class="quick-note"><?= e($branchEmail !== '' ? $branchEmail : 'Branch email not available') ?></p>
            </article>

            <article class="quick-card reveal">
                <p class="quick-label">Branch Address</p>
                <h3 class="quick-value"><?= e($branchCity !== '' ? $branchCity : 'Location') ?></h3>
                <p class="quick-note"><?= e($branchAddress !== '' ? $branchAddress : 'Branch address not available') ?></p>
            </article>
        </section>

        <section id="modules">
            <div class="section-head reveal">
                <div>
                    <h2>Operational Modules</h2>
                    <p>Choose a module to continue into its live restaurant workflow and control environment.</p>
                </div>
                <div class="section-meta">Navigation Control Hub</div>
            </div>

            <div class="nav-grid">
                <?php foreach ($navCards as $card): ?>
                    <article class="nav-card reveal" id="<?= e($card['id']) ?>">
                        <div class="nav-top">
                            <div class="nav-icon" aria-hidden="true"><?= $card['icon'] ?></div>
                            <div class="nav-tag"><?= e($card['tag']) ?></div>
                        </div>

                        <div class="nav-number">Module <?= e($card['number']) ?></div>
                        <h3 class="nav-title"><?= e($card['title']) ?></h3>
                        <p class="nav-subtitle"><?= e($card['subtitle']) ?></p>
                        <div class="nav-metric"><?= e($card['metric']) ?></div>

                        <div class="nav-footer">
                            <a class="nav-link" href="<?= e($card['href']) ?>">
                                <span>Open <?= e($card['title']) ?></span>
                                <span>→</span>
                            </a>
                            <span class="nav-pulse">Premium Access</span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="footer-note reveal">
            This main page is the premium navigation layer for your restaurant SaaS. It should only load brand identity,
            branch context, and summary metrics from DB, while business actions stay inside their respective module pages.
        </div>
    </div>
</main>

<script>
(function () {
    const revealItems = Array.from(document.querySelectorAll('.reveal'));
    const scrollTopBtn = document.getElementById('scrollTopBtn');

    function revealOnView() {
        const trigger = window.innerHeight * 0.9;

        revealItems.forEach((item, index) => {
            const rect = item.getBoundingClientRect();

            if (rect.top < trigger) {
                setTimeout(() => {
                    item.classList.add('is-visible');
                }, Math.min(index * 55, 320));
            }
        });
    }

    revealOnView();
    window.addEventListener('scroll', revealOnView, { passive: true });
    window.addEventListener('resize', revealOnView);

    if (scrollTopBtn) {
        scrollTopBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    const navCards = Array.from(document.querySelectorAll('.nav-card'));

    navCards.forEach((card) => {
        card.addEventListener('mousemove', function (event) {
            const rect = card.getBoundingClientRect();
            const x = event.clientX - rect.left;
            const y = event.clientY - rect.top;

            card.style.background = `
                radial-gradient(circle at ${x}px ${y}px, rgba(109, 99, 255, 0.16), transparent 24%),
                linear-gradient(180deg, rgba(14, 25, 45, 0.96), rgba(8, 15, 27, 0.98))
            `;
        });

        card.addEventListener('mouseleave', function () {
            card.style.background = 'linear-gradient(180deg, rgba(14, 25, 45, 0.96), rgba(8, 15, 27, 0.98))';
        });
    });
})();
</script>
</body>
</html>
