<?php
declare(strict_types=1);

require_once __DIR__ . '/rest_ui_states.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant UI States Demo</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <?php rs_ui_states_style(); ?>
    <?php rs_ui_states_script(); ?>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(37,99,235,0.08), transparent 30%),
                radial-gradient(circle at top right, rgba(245,158,11,0.08), transparent 25%),
                linear-gradient(180deg, #f8fbff 0%, #f1f5f9 100%);
            color: #0F172A;
        }

        .demo-shell {
            width: min(1380px, calc(100% - 32px));
            margin: 0 auto;
            padding: 28px 0 56px;
        }

        .demo-hero {
            position: sticky;
            top: 0;
            z-index: 20;
            backdrop-filter: blur(12px);
            background: rgba(248, 250, 252, 0.82);
            border-bottom: 1px solid rgba(148, 163, 184, 0.14);
            margin-bottom: 24px;
        }

        .demo-hero-inner {
            width: min(1380px, calc(100% - 32px));
            margin: 0 auto;
            padding: 18px 0;
            display: flex;
            gap: 20px;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .demo-title-block h1 {
            margin: 0 0 6px;
            font-size: 28px;
            line-height: 1.1;
            font-weight: 800;
            color: #0F172A;
        }

        .demo-title-block p {
            margin: 0;
            font-size: 14px;
            color: #475569;
            max-width: 820px;
        }

        .demo-toolbar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .demo-btn {
            border: 0;
            border-radius: 14px;
            padding: 11px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .demo-btn:hover { transform: translateY(-1px); }

        .demo-btn-primary {
            background: #2563EB;
            color: #fff;
            box-shadow: 0 14px 30px rgba(37, 99, 235, 0.20);
        }

        .demo-btn-soft {
            background: rgba(15, 23, 42, 0.06);
            color: #0F172A;
        }

        .demo-grid {
            display: grid;
            gap: 22px;
        }

        .demo-section {
            border-radius: 28px;
            background: rgba(255,255,255,0.72);
            border: 1px solid rgba(148,163,184,0.12);
            box-shadow: 0 24px 60px rgba(15,23,42,0.06);
            padding: 24px;
        }

        .demo-section-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .demo-section-head h2 {
            margin: 0 0 4px;
            font-size: 22px;
            line-height: 1.2;
            font-weight: 800;
            color: #0F172A;
        }

        .demo-section-head p {
            margin: 0;
            font-size: 13px;
            color: #64748B;
        }

        .demo-cards {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .demo-live-grid,
        .demo-success-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .demo-actions-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }

        .demo-note {
            margin-top: 14px;
            padding: 14px 16px;
            border-radius: 16px;
            background: rgba(37,99,235,0.06);
            color: #1E3A8A;
            font-size: 13px;
            line-height: 1.6;
            border: 1px solid rgba(37,99,235,0.10);
        }

        .demo-highlight-target {
            border-radius: 24px;
            padding: 18px;
            background: linear-gradient(180deg, rgba(255,255,255,0.95), rgba(248,250,252,0.95));
            border: 1px solid rgba(148,163,184,0.14);
            box-shadow: 0 16px 36px rgba(15,23,42,0.06);
        }

        .demo-highlight-target h3 {
            margin: 0 0 8px;
            font-size: 17px;
        }

        .demo-highlight-target p {
            margin: 0;
            font-size: 13px;
            color: #64748B;
        }

        .demo-mini-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        @media (max-width: 1100px) {
            .demo-cards,
            .demo-live-grid,
            .demo-success-grid,
            .demo-mini-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 720px) {
            .demo-cards,
            .demo-live-grid,
            .demo-success-grid,
            .demo-mini-grid {
                grid-template-columns: 1fr;
            }

            .demo-shell {
                width: min(100%, calc(100% - 20px));
            }

            .demo-hero-inner {
                width: min(100%, calc(100% - 20px));
            }

            .demo-title-block h1 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>

<div class="demo-hero">
    <div class="demo-hero-inner">
        <div class="demo-title-block">
            <h1>Restaurant Global UI States Demo</h1>
            <p>
                This page shows the global error states, empty states, realtime/live cards, success states,
                toast notifications, and highlight effects from <strong>rest_ui_states.php</strong>.
            </p>
        </div>

        <div class="demo-toolbar">
            <button class="demo-btn demo-btn-primary" type="button" onclick="showDemoToasts()">
                <i class="fa-solid fa-bell"></i>
                Show Toast Demo
            </button>

            <button class="demo-btn demo-btn-soft" type="button" onclick="window.rsUiStates.markHighlight('#demoHighlightCard')">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                Highlight Card
            </button>
        </div>
    </div>
</div>

<div class="demo-shell">
    <div class="demo-grid">

        <section class="demo-section">
            <div class="demo-section-head">
                <div>
                    <h2>Error States</h2>
                    <p>Global error blocks for page-level and section-level failure handling.</p>
                </div>
            </div>

            <div class="demo-cards">
                <?php rs_render_404_state('The requested module page or route could not be located in the restaurant system.'); ?>
                <?php rs_render_500_state('A server-side exception occurred while loading the dashboard snapshot.'); ?>

                <?php rs_render_offline_state(); ?>
                <?php rs_render_api_failed_state(); ?>

                <?php rs_render_session_expired_state(); ?>
                <?php rs_render_access_denied_state(); ?>

                <?php rs_render_fetch_failed_block('Dashboard fetch failed', 'The manager dashboard widgets could not be loaded right now.'); ?>
                <?php rs_render_form_submit_failed_state('The submitted data did not pass validation or could not be saved.'); ?>
            </div>
        </section>

        <section class="demo-section">
            <div class="demo-section-head">
                <div>
                    <h2>Empty States</h2>
                    <p>Use these across manager, waiter, kitchen, customer, and brand pages where no data exists.</p>
                </div>
            </div>

            <div class="demo-cards">
                <?php rs_render_empty_state('no_orders', 'No orders yet', 'New incoming orders will appear here when customers place them.'); ?>
                <?php rs_render_empty_state('no_tables', 'No tables found', 'Add branch tables to start dine-in table operations.'); ?>
                <?php rs_render_empty_state('no_menu_items', 'No menu items available', 'Create branch menu items to populate the catalog.'); ?>
                <?php rs_render_empty_state('no_staff', 'No staff added', 'Add staff and branch access to manage operations.'); ?>
                <?php rs_render_empty_state('no_requests', 'No service requests', 'Customer and waiter service calls will appear here.'); ?>
                <?php rs_render_empty_state('no_bills', 'No open bills', 'Generated and pending bills will appear here.'); ?>
                <?php rs_render_empty_state('no_alerts', 'No alerts right now', 'Operational alerts and urgent events will show here.'); ?>
                <?php rs_render_empty_state('no_search_results', 'No search results', 'Try a different keyword, filter, or category.'); ?>
            </div>
        </section>

        <section class="demo-section">
            <div class="demo-section-head">
                <div>
                    <h2>Realtime / Live States</h2>
                    <p>Use for live dashboards, topbars, queue cards, event highlights, and realtime sections.</p>
                </div>
            </div>

            <div class="demo-live-grid">
                <?php rs_render_live_indicator('new_order', 'New order received', 'Table T01 placed a fresh dine-in order.'); ?>
                <?php rs_render_live_indicator('kitchen_ready', 'Kitchen ready alert', 'Order ORD-20260403-0003 is plated and ready for service.'); ?>
                <?php rs_render_live_indicator('waiter_call', 'Waiter call active', 'A customer requested immediate assistance.'); ?>
                <?php rs_render_live_indicator('bill_generated', 'Bill generated', 'The final bill is ready for review or payment collection.'); ?>
                <?php rs_render_live_indicator('table_changed', 'Table status changed', 'Table T04 moved from available to occupied.'); ?>
                <?php rs_render_live_indicator('live', 'Live sync connected', 'Realtime updates are currently active for this branch.'); ?>
            </div>

            <div style="margin-top:18px;">
                <div class="demo-highlight-target" id="demoHighlightCard">
                    <h3>Auto refresh indicator + highlight target</h3>
                    <p>
                        Use the button at the top to trigger highlight animation on this card. 
                        The refresh icon below spins continuously and can be used in header toolbars.
                    </p>

                    <div class="demo-actions-bar" style="margin-top:14px;">
                        <span class="rs-live-pill">
                            <i class="fa-solid fa-rotate rs-auto-refresh-icon"></i>
                            Auto Refresh Running
                        </span>

                        <span class="rs-live-pill">
                            <span class="rs-live-dot"></span>
                            Live Updates
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section class="demo-section">
            <div class="demo-section-head">
                <div>
                    <h2>Success States</h2>
                    <p>Use after successful post/save/update actions in modals, forms, drawers, and dashboards.</p>
                </div>
            </div>

            <div class="demo-success-grid">
                <?php rs_render_success_state('order_success', 'Order placed successfully', 'The order has been sent to the kitchen queue.'); ?>
                <?php rs_render_success_state('staff_success', 'Staff created/updated successfully', 'The staff profile and branch access were saved.'); ?>
                <?php rs_render_success_state('menu_success', 'Menu item saved successfully', 'The branch menu item is now updated and live.'); ?>
                <?php rs_render_success_state('table_success', 'Table saved successfully', 'The table details were updated successfully.'); ?>
                <?php rs_render_success_state('request_success', 'Request resolved successfully', 'The service request has been closed.'); ?>
                <?php rs_render_success_state('payment_success', 'Payment completed successfully', 'The bill has been marked as paid.'); ?>
            </div>
        </section>

        <section class="demo-section">
            <div class="demo-section-head">
                <div>
                    <h2>Toast + Micro Interaction Demo</h2>
                    <p>Use these for live notifications, success messages, and quick API feedback.</p>
                </div>
            </div>

            <div class="demo-actions-bar">
                <button class="demo-btn demo-btn-primary" type="button" onclick="showSuccessToast()">
                    <i class="fa-solid fa-circle-check"></i>
                    Success Toast
                </button>

                <button class="demo-btn demo-btn-soft" type="button" onclick="showLiveToast()">
                    <i class="fa-solid fa-bolt"></i>
                    Live Toast
                </button>

                <button class="demo-btn demo-btn-soft" type="button" onclick="showErrorToast()">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Error Toast
                </button>

                <button class="demo-btn demo-btn-soft" type="button" onclick="shakeDemoButton(this)">
                    <i class="fa-solid fa-bell"></i>
                    Shake Demo
                </button>
            </div>

            <div class="demo-mini-grid">
                <div class="demo-highlight-target rs-rise-in">
                    <h3>Rise In</h3>
                    <p>Used for cards entering the screen after data loads.</p>
                </div>

                <div class="demo-highlight-target rs-fade-in">
                    <h3>Fade In</h3>
                    <p>Used for subtle state transitions and overlays.</p>
                </div>

                <div class="demo-highlight-target rs-slide-in-right">
                    <h3>Slide In Right</h3>
                    <p>Used for notifications, drawers, or fixed panels.</p>
                </div>

                <div class="demo-highlight-target">
                    <h3>Pulse / Spin</h3>
                    <p>
                        <span class="rs-live-pill">
                            <span class="rs-pulse-dot"></span>
                            Pulse
                        </span>
                        <span class="rs-live-pill" style="margin-left:8px;">
                            <i class="fa-solid fa-rotate rs-auto-refresh-icon"></i>
                            Spin
                        </span>
                    </p>
                </div>
            </div>

            <div class="demo-note">
                Demo tip: click the top-right buttons and the toast buttons in this section.
                That will show you how the global JS helpers behave in real pages.
            </div>
        </section>

    </div>
</div>

<script>
    function showSuccessToast() {
        window.rsUiStates.toast({
            type: 'success',
            title: 'Menu item saved',
            text: 'The menu item was updated successfully.',
            icon: 'fa-solid fa-bowl-food'
        });
    }

    function showLiveToast() {
        window.rsUiStates.toast({
            type: 'live',
            title: 'New order received',
            text: 'Table T01 placed a new live order.',
            icon: 'fa-solid fa-sparkles'
        });
    }

    function showErrorToast() {
        window.rsUiStates.toast({
            type: 'error',
            title: 'API request failed',
            text: 'Unable to load dashboard snapshot right now.',
            icon: 'fa-solid fa-triangle-exclamation'
        });
    }

    function showDemoToasts() {
        showSuccessToast();
        setTimeout(showLiveToast, 250);
        setTimeout(showErrorToast, 500);
    }

    function shakeDemoButton(button) {
        if (!button) return;
        button.classList.remove('rs-shake');
        void button.offsetWidth;
        button.classList.add('rs-shake');
    }
</script>

</body>
</html>