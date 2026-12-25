<?php
declare(strict_types=1);

if (!function_exists('rs_state_e')) {
    function rs_state_e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rs_state_icon')) {
    function rs_state_icon(string $name): string
    {
        $map = [
            '404' => 'fa-solid fa-map-location-dot',
            '500' => 'fa-solid fa-triangle-exclamation',
            'offline' => 'fa-solid fa-wifi-slash',
            'api_retry' => 'fa-solid fa-rotate-right',
            'session_expired' => 'fa-solid fa-user-clock',
            'access_denied' => 'fa-solid fa-lock',
            'fetch_failed' => 'fa-solid fa-database',
            'form_failed' => 'fa-solid fa-circle-xmark',

            'no_orders' => 'fa-solid fa-receipt',
            'no_tables' => 'fa-solid fa-table-cells-large',
            'no_menu_items' => 'fa-solid fa-utensils',
            'no_staff' => 'fa-solid fa-user-group',
            'no_requests' => 'fa-solid fa-bell-concierge',
            'no_bills' => 'fa-solid fa-file-invoice',
            'no_alerts' => 'fa-solid fa-bell-slash',
            'no_search_results' => 'fa-solid fa-magnifying-glass',

            'new_order' => 'fa-solid fa-sparkles',
            'kitchen_ready' => 'fa-solid fa-fire-burner',
            'waiter_call' => 'fa-solid fa-bell',
            'bill_generated' => 'fa-solid fa-file-circle-check',
            'table_changed' => 'fa-solid fa-arrows-rotate',
            'live' => 'fa-solid fa-circle',
            'auto_refresh' => 'fa-solid fa-rotate',

            'order_success' => 'fa-solid fa-circle-check',
            'staff_success' => 'fa-solid fa-user-check',
            'menu_success' => 'fa-solid fa-bowl-food',
            'table_success' => 'fa-solid fa-table',
            'request_success' => 'fa-solid fa-check-double',
            'payment_success' => 'fa-solid fa-credit-card',
        ];

        return $map[$name] ?? 'fa-solid fa-circle-info';
    }
}

if (!function_exists('rs_ui_states_style')) {
    function rs_ui_states_style(): void
    {
        static $printed = false;
        if ($printed) {
            return;
        }
        $printed = true;
        ?>
        <style>
            .rs-state-card,
            .rs-live-card,
            .rs-success-card {
                position: relative;
                overflow: hidden;
                border-radius: 24px;
                border: 1px solid rgba(37, 99, 235, 0.10);
                background: linear-gradient(180deg, rgba(255,255,255,0.98) 0%, rgba(248,250,252,0.98) 100%);
                box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
                padding: 24px;
            }

            .rs-state-card::before,
            .rs-live-card::before,
            .rs-success-card::before {
                content: "";
                position: absolute;
                inset: 0;
                background:
                    radial-gradient(circle at top right, rgba(37, 99, 235, 0.08), transparent 35%),
                    radial-gradient(circle at bottom left, rgba(245, 158, 11, 0.08), transparent 30%);
                pointer-events: none;
            }

            .rs-state-shell {
                position: relative;
                z-index: 1;
                display: flex;
                align-items: center;
                gap: 18px;
            }

            .rs-state-icon {
                flex: 0 0 68px;
                width: 68px;
                height: 68px;
                border-radius: 20px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(135deg, rgba(37,99,235,0.16), rgba(37,99,235,0.06));
                color: #2563EB;
                font-size: 26px;
                box-shadow: inset 0 1px 0 rgba(255,255,255,0.65);
            }

            .rs-state-content {
                min-width: 0;
                flex: 1;
            }

            .rs-state-kicker {
                display: inline-block;
                margin-bottom: 6px;
                font-size: 12px;
                font-weight: 700;
                letter-spacing: 0.12em;
                text-transform: uppercase;
                color: #2563EB;
            }

            .rs-state-title {
                margin: 0 0 6px;
                font-size: 22px;
                line-height: 1.2;
                font-weight: 700;
                color: #0F172A;
            }

            .rs-state-text {
                margin: 0;
                font-size: 14px;
                line-height: 1.65;
                color: #475569;
            }

            .rs-state-actions {
                margin-top: 14px;
                display: flex;
                flex-wrap: wrap;
                gap: 10px;
            }

            .rs-state-btn {
                border: 0;
                border-radius: 14px;
                padding: 10px 16px;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                transition: transform 0.18s ease, box-shadow 0.18s ease, opacity 0.18s ease;
            }

            .rs-state-btn:hover {
                transform: translateY(-1px);
            }

            .rs-state-btn-primary {
                background: #2563EB;
                color: #fff;
                box-shadow: 0 10px 24px rgba(37, 99, 235, 0.22);
            }

            .rs-state-btn-secondary {
                background: rgba(15, 23, 42, 0.05);
                color: #0F172A;
            }

            .rs-state-compact {
                padding: 18px 20px;
                border-radius: 20px;
            }

            .rs-state-compact .rs-state-icon {
                width: 54px;
                height: 54px;
                font-size: 20px;
                border-radius: 16px;
                flex-basis: 54px;
            }

            .rs-state-compact .rs-state-title {
                font-size: 18px;
            }

            .rs-empty-grid {
                display: grid;
                gap: 18px;
            }

            .rs-live-pill,
            .rs-success-pill {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 8px 12px;
                border-radius: 999px;
                font-size: 12px;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
            }

            .rs-live-pill {
                background: rgba(239, 68, 68, 0.08);
                color: #DC2626;
            }

            .rs-success-pill {
                background: rgba(34, 197, 94, 0.10);
                color: #15803D;
            }

            .rs-live-dot,
            .rs-pulse-dot {
                width: 10px;
                height: 10px;
                border-radius: 50%;
                background: currentColor;
                animation: rsPulse 1.4s infinite ease-in-out;
            }

            .rs-auto-refresh-icon {
                animation: rsSpin 1.1s linear infinite;
                display: inline-block;
            }

            .rs-highlight-flash {
                animation: rsFlash 1.4s ease;
            }

            .rs-shake {
                animation: rsShake 0.55s ease;
            }

            .rs-rise-in {
                animation: rsRiseIn 0.45s ease;
            }

            .rs-fade-in {
                animation: rsFadeIn 0.35s ease;
            }

            .rs-slide-in-right {
                animation: rsSlideRight 0.4s ease;
            }

            .rs-state-404 .rs-state-icon,
            .rs-state-500 .rs-state-icon,
            .rs-state-offline .rs-state-icon,
            .rs-state-fetch_failed .rs-state-icon,
            .rs-state-form_failed .rs-state-icon,
            .rs-state-access_denied .rs-state-icon,
            .rs-state-session_expired .rs-state-icon {
                color: #EF4444;
                background: linear-gradient(135deg, rgba(239,68,68,0.15), rgba(248,113,113,0.06));
            }

            .rs-state-no_orders .rs-state-icon,
            .rs-state-no_tables .rs-state-icon,
            .rs-state-no_menu_items .rs-state-icon,
            .rs-state-no_staff .rs-state-icon,
            .rs-state-no_requests .rs-state-icon,
            .rs-state-no_bills .rs-state-icon,
            .rs-state-no_alerts .rs-state-icon,
            .rs-state-no_search_results .rs-state-icon {
                color: #7C3AED;
                background: linear-gradient(135deg, rgba(124,58,237,0.14), rgba(139,92,246,0.05));
            }

            .rs-toast-stack {
                position: fixed;
                top: 22px;
                right: 22px;
                z-index: 99999;
                display: flex;
                flex-direction: column;
                gap: 12px;
                width: min(380px, calc(100vw - 24px));
            }

            .rs-toast {
                position: relative;
                overflow: hidden;
                border-radius: 18px;
                padding: 16px 16px 16px 15px;
                background: rgba(255,255,255,0.97);
                border: 1px solid rgba(148,163,184,0.18);
                box-shadow: 0 18px 50px rgba(15,23,42,0.12);
                backdrop-filter: blur(12px);
                display: flex;
                gap: 12px;
                align-items: flex-start;
                animation: rsSlideRight 0.28s ease;
            }

            .rs-toast::after {
                content: "";
                position: absolute;
                left: 0;
                top: 0;
                bottom: 0;
                width: 4px;
                background: #2563EB;
            }

            .rs-toast.success::after { background: #22C55E; }
            .rs-toast.error::after { background: #EF4444; }
            .rs-toast.live::after { background: #F59E0B; }

            .rs-toast-icon {
                width: 42px;
                height: 42px;
                border-radius: 14px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: rgba(37,99,235,0.10);
                color: #2563EB;
                flex: 0 0 42px;
            }

            .rs-toast.success .rs-toast-icon {
                background: rgba(34,197,94,0.12);
                color: #16A34A;
            }

            .rs-toast.error .rs-toast-icon {
                background: rgba(239,68,68,0.12);
                color: #DC2626;
            }

            .rs-toast.live .rs-toast-icon {
                background: rgba(245,158,11,0.12);
                color: #D97706;
            }

            .rs-toast-title {
                margin: 0 0 3px;
                font-size: 14px;
                font-weight: 700;
                color: #0F172A;
            }

            .rs-toast-text {
                margin: 0;
                font-size: 13px;
                line-height: 1.5;
                color: #475569;
            }

            .rs-toast-close {
                margin-left: auto;
                border: 0;
                background: transparent;
                color: #64748B;
                cursor: pointer;
                font-size: 14px;
                padding: 4px;
            }

            @keyframes rsPulse {
                0% { transform: scale(0.92); opacity: 0.85; }
                50% { transform: scale(1.14); opacity: 1; }
                100% { transform: scale(0.92); opacity: 0.85; }
            }

            @keyframes rsSpin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }

            @keyframes rsFlash {
                0% { box-shadow: 0 0 0 rgba(37,99,235,0); }
                35% { box-shadow: 0 0 0 8px rgba(37,99,235,0.08); }
                100% { box-shadow: 0 0 0 rgba(37,99,235,0); }
            }

            @keyframes rsShake {
                0%,100% { transform: translateX(0); }
                20% { transform: translateX(-4px); }
                40% { transform: translateX(4px); }
                60% { transform: translateX(-3px); }
                80% { transform: translateX(3px); }
            }

            @keyframes rsRiseIn {
                from { opacity: 0; transform: translateY(16px) scale(0.985); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }

            @keyframes rsFadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }

            @keyframes rsSlideRight {
                from { opacity: 0; transform: translateX(18px); }
                to { opacity: 1; transform: translateX(0); }
            }

            @media (max-width: 768px) {
                .rs-state-shell {
                    align-items: flex-start;
                    flex-direction: column;
                }

                .rs-toast-stack {
                    left: 12px;
                    right: 12px;
                    width: auto;
                    top: 12px;
                }
            }
        </style>
        <?php
    }
}

if (!function_exists('rs_ui_states_script')) {
    function rs_ui_states_script(): void
    {
        static $printed = false;
        if ($printed) {
            return;
        }
        $printed = true;
        ?>
        <script>
            window.rsUiStates = window.rsUiStates || {};

            window.rsUiStates.ensureToastStack = function () {
                let stack = document.getElementById('rsToastStack');
                if (!stack) {
                    stack = document.createElement('div');
                    stack.id = 'rsToastStack';
                    stack.className = 'rs-toast-stack';
                    document.body.appendChild(stack);
                }
                return stack;
            };

            window.rsUiStates.toast = function (options) {
                const cfg = Object.assign({
                    type: 'default',
                    title: 'Notice',
                    text: '',
                    icon: 'fa-solid fa-circle-info',
                    timeout: 3200
                }, options || {});

                const stack = window.rsUiStates.ensureToastStack();
                const toast = document.createElement('div');
                toast.className = 'rs-toast ' + cfg.type;

                toast.innerHTML = ''
                    + '<div class="rs-toast-icon"><i class="' + cfg.icon + '"></i></div>'
                    + '<div class="rs-toast-body">'
                    + '  <h4 class="rs-toast-title">' + cfg.title + '</h4>'
                    + '  <p class="rs-toast-text">' + cfg.text + '</p>'
                    + '</div>'
                    + '<button class="rs-toast-close" type="button" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>';

                toast.querySelector('.rs-toast-close').addEventListener('click', function () {
                    toast.remove();
                });

                stack.prepend(toast);

                if (cfg.timeout > 0) {
                    setTimeout(function () {
                        toast.remove();
                    }, cfg.timeout);
                }

                return toast;
            };

            window.rsUiStates.markHighlight = function (selector) {
                const el = typeof selector === 'string' ? document.querySelector(selector) : selector;
                if (!el) return;
                el.classList.remove('rs-highlight-flash');
                void el.offsetWidth;
                el.classList.add('rs-highlight-flash');
            };
        </script>
        <?php
    }
}

if (!function_exists('rs_render_state_card')) {
    function rs_render_state_card(array $config = []): void
    {
        rs_ui_states_style();
        rs_ui_states_script();

        $type = trim((string)($config['type'] ?? 'info'));
        $kicker = trim((string)($config['kicker'] ?? 'Status'));
        $title = trim((string)($config['title'] ?? 'Something happened'));
        $text = trim((string)($config['text'] ?? ''));
        $compact = !empty($config['compact']);
        $actions = is_array($config['actions'] ?? null) ? $config['actions'] : [];

        $classes = 'rs-state-card rs-state-' . rs_state_e($type) . ' rs-rise-in';
        if ($compact) {
            $classes .= ' rs-state-compact';
        }
        ?>
        <section class="<?= $classes ?>">
            <div class="rs-state-shell">
                <div class="rs-state-icon" aria-hidden="true">
                    <i class="<?= rs_state_e(rs_state_icon($type)) ?>"></i>
                </div>

                <div class="rs-state-content">
                    <span class="rs-state-kicker"><?= rs_state_e($kicker) ?></span>
                    <h3 class="rs-state-title"><?= rs_state_e($title) ?></h3>
                    <?php if ($text !== ''): ?>
                        <p class="rs-state-text"><?= rs_state_e($text) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($actions)): ?>
                        <div class="rs-state-actions">
                            <?php foreach ($actions as $action): ?>
                                <?php
                                $label = trim((string)($action['label'] ?? 'Action'));
                                $href = trim((string)($action['href'] ?? ''));
                                $onclick = trim((string)($action['onclick'] ?? ''));
                                $variant = trim((string)($action['variant'] ?? 'secondary'));
                                $btnClass = $variant === 'primary' ? 'rs-state-btn-primary' : 'rs-state-btn-secondary';
                                ?>
                                <?php if ($href !== ''): ?>
                                    <a class="rs-state-btn <?= $btnClass ?>" href="<?= rs_state_e($href) ?>">
                                        <span><?= rs_state_e($label) ?></span>
                                    </a>
                                <?php else: ?>
                                    <button class="rs-state-btn <?= $btnClass ?>" type="button" <?= $onclick !== '' ? 'onclick="' . rs_state_e($onclick) . '"' : '' ?>>
                                        <span><?= rs_state_e($label) ?></span>
                                    </button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php
    }
}

if (!function_exists('rs_render_404_state')) {
    function rs_render_404_state(string $text = 'The page you requested could not be found.'): void
    {
        rs_render_state_card([
            'type' => '404',
            'kicker' => 'Error State',
            'title' => '404 · Page Not Found',
            'text' => $text,
            'actions' => [
                ['label' => 'Go Back', 'onclick' => 'history.back()', 'variant' => 'secondary'],
                ['label' => 'Reload', 'onclick' => 'window.location.reload()', 'variant' => 'primary'],
            ],
        ]);
    }
}

if (!function_exists('rs_render_500_state')) {
    function rs_render_500_state(string $text = 'Something went wrong while processing this page.'): void
    {
        rs_render_state_card([
            'type' => '500',
            'kicker' => 'Server Error',
            'title' => '500 · Internal Server Error',
            'text' => $text,
            'actions' => [
                ['label' => 'Retry', 'onclick' => 'window.location.reload()', 'variant' => 'primary'],
            ],
        ]);
    }
}

if (!function_exists('rs_render_offline_state')) {
    function rs_render_offline_state(): void
    {
        rs_render_state_card([
            'type' => 'offline',
            'kicker' => 'Connection',
            'title' => 'No internet connection',
            'text' => 'Your network looks disconnected. Reconnect and try again.',
            'compact' => true,
        ]);
    }
}

if (!function_exists('rs_render_api_failed_state')) {
    function rs_render_api_failed_state(): void
    {
        rs_render_state_card([
            'type' => 'api_retry',
            'kicker' => 'Request Failed',
            'title' => 'Unable to load live data',
            'text' => 'The server request did not complete successfully. Retry the request.',
            'compact' => true,
            'actions' => [
                ['label' => 'Retry Now', 'onclick' => 'window.location.reload()', 'variant' => 'primary'],
            ],
        ]);
    }
}

if (!function_exists('rs_render_session_expired_state')) {
    function rs_render_session_expired_state(): void
    {
        rs_render_state_card([
            'type' => 'session_expired',
            'kicker' => 'Session',
            'title' => 'Session expired',
            'text' => 'Please sign in again to continue securely.',
            'compact' => true,
        ]);
    }
}

if (!function_exists('rs_render_access_denied_state')) {
    function rs_render_access_denied_state(): void
    {
        rs_render_state_card([
            'type' => 'access_denied',
            'kicker' => 'Access',
            'title' => 'Access denied',
            'text' => 'You do not have permission to open this section.',
            'compact' => true,
        ]);
    }
}

if (!function_exists('rs_render_fetch_failed_block')) {
    function rs_render_fetch_failed_block(string $title = 'Data fetch failed', string $text = 'Unable to load this section right now.'): void
    {
        rs_render_state_card([
            'type' => 'fetch_failed',
            'kicker' => 'Section Error',
            'title' => $title,
            'text' => $text,
            'compact' => true,
        ]);
    }
}

if (!function_exists('rs_render_form_submit_failed_state')) {
    function rs_render_form_submit_failed_state(string $text = 'Please review the entered data and try again.'): void
    {
        rs_render_state_card([
            'type' => 'form_failed',
            'kicker' => 'Form Error',
            'title' => 'Form submission failed',
            'text' => $text,
            'compact' => true,
        ]);
    }
}

if (!function_exists('rs_render_empty_state')) {
    function rs_render_empty_state(string $type, string $title, string $text): void
    {
        rs_render_state_card([
            'type' => $type,
            'kicker' => 'Empty State',
            'title' => $title,
            'text' => $text,
            'compact' => true,
        ]);
    }
}

if (!function_exists('rs_render_live_indicator')) {
    function rs_render_live_indicator(string $type, string $title, string $text = ''): void
    {
        rs_ui_states_style();
        ?>
        <div class="rs-live-card rs-fade-in">
            <div class="rs-state-shell">
                <div class="rs-state-icon" aria-hidden="true">
                    <i class="<?= rs_state_e(rs_state_icon($type)) ?>"></i>
                </div>
                <div class="rs-state-content">
                    <span class="rs-live-pill">
                        <span class="rs-live-dot"></span>
                        Live
                    </span>
                    <h4 class="rs-state-title" style="font-size:18px;margin-top:10px;"><?= rs_state_e($title) ?></h4>
                    <?php if ($text !== ''): ?>
                        <p class="rs-state-text"><?= rs_state_e($text) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}

if (!function_exists('rs_render_success_state')) {
    function rs_render_success_state(string $type, string $title, string $text = ''): void
    {
        rs_ui_states_style();
        ?>
        <div class="rs-success-card rs-rise-in">
            <div class="rs-state-shell">
                <div class="rs-state-icon" aria-hidden="true" style="color:#16A34A;background:linear-gradient(135deg, rgba(34,197,94,0.16), rgba(34,197,94,0.06));">
                    <i class="<?= rs_state_e(rs_state_icon($type)) ?>"></i>
                </div>
                <div class="rs-state-content">
                    <span class="rs-success-pill">
                        <i class="fa-solid fa-circle-check"></i>
                        Success
                    </span>
                    <h4 class="rs-state-title" style="font-size:18px;margin-top:10px;"><?= rs_state_e($title) ?></h4>
                    <?php if ($text !== ''): ?>
                        <p class="rs-state-text"><?= rs_state_e($text) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}

if (!function_exists('rs_render_global_empty_states_demo')) {
    function rs_render_global_empty_states_demo(): void
    {
        rs_ui_states_style();
        ?>
        <div class="rs-empty-grid">
            <?php rs_render_empty_state('no_orders', 'No orders yet', 'New incoming orders will appear here.'); ?>
            <?php rs_render_empty_state('no_tables', 'No tables found', 'Add branch tables to start floor operations.'); ?>
            <?php rs_render_empty_state('no_menu_items', 'No menu items available', 'Create menu items to display them here.'); ?>
            <?php rs_render_empty_state('no_staff', 'No staff added', 'Create team members and assign branch access.'); ?>
            <?php rs_render_empty_state('no_requests', 'No service requests', 'Customer and waiter requests will appear here.'); ?>
            <?php rs_render_empty_state('no_bills', 'No open bills', 'Generated bills will appear in this section.'); ?>
            <?php rs_render_empty_state('no_alerts', 'No alerts right now', 'Critical branch alerts will show up here.'); ?>
            <?php rs_render_empty_state('no_search_results', 'No search results', 'Try another keyword or adjust your filters.'); ?>
        </div>
        <?php
    }
}