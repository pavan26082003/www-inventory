<?php
/**
 * Inline Feather-compatible SVGs for the sidebar.
 * Renders with HTML (no feather.replace / CDN wait) so icons paint instantly.
 */
if (!function_exists('ki_sidebar_inline_icon')) {
    function ki_sidebar_inline_icon($name, $extra_class = 'icon ki-menu-icon') {
        static $paths = null;
        if ($paths === null) {
            $paths = array(
                'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
                'layout' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
                'mail' => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
                'package' => '<line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
                'headphones' => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
                'life-buoy' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><line x1="4.93" y1="4.93" x2="9.17" y2="9.17"/><line x1="14.83" y1="14.83" x2="19.07" y2="19.07"/><line x1="14.83" y1="9.17" x2="19.07" y2="4.93"/><line x1="4.93" y1="19.07" x2="9.17" y2="14.83"/>',
                'book-open' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
                'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
                'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
                'folder' => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
                'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
                'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
                'shopping-bag' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
                'shopping-cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
                'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>',
                'dollar-sign' => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
                'credit-card' => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
                'check-square' => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
                'map' => '<polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/>',
                'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
                'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
                'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
                'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
                'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
                'layers' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
                'file' => '<path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/>',
                'message-circle' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
                'chevron-down' => '<polyline points="6 9 12 15 18 9"/>',
                'circle' => '<circle cx="12" cy="12" r="10"/>',
                'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
                'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
                'list' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
                'help-circle' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
            );
        }

        $key = strtolower(trim((string) $name));
        $inner = isset($paths[$key]) ? $paths[$key] : $paths['circle'];
        $class = htmlspecialchars((string) $extra_class, ENT_QUOTES, 'UTF-8');

        return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . $class . '" aria-hidden="true" focusable="false">' . $inner . '</svg>';
    }
}
?>

<div class="sidebar sidebar-off ki-premium-sidebar" id="kiPremiumSidebar">
    <?php
    $user = $login_user->id;
    $dashboard_link = get_uri("dashboard");
    $user_dashboard = get_setting("user_" . $user . "_dashboard");

    if ($user_dashboard) {
        $dashboard_link = get_uri("dashboard/view/" . $user_dashboard);
    }

    $sidebar_logo_url = get_logo_url();
    if (!$sidebar_logo_url) {
        $sidebar_logo_url = get_file_uri(get_setting("system_file_path") . "EFactor-logo.svg");
    }
    ?>

    <!-- SIDEBAR TOP -->
    <div class="ki-sidebar-top">
        <a class="sidebar-brand brand-logo ki-brand-logo" href="<?php echo $dashboard_link; ?>" aria-label="Dashboard">
            <img src="<?php echo $sidebar_logo_url; ?>" alt="Logo" decoding="async" fetchpriority="high" width="140" height="36">
        </a>

        <a class="sidebar-brand brand-logo-mini ki-brand-logo-mini" href="<?php echo $dashboard_link; ?>" aria-label="Dashboard">
            <img class="dashboard-image" src="<?php echo get_favicon_url(); ?>" alt="Mini Logo" decoding="async" width="32" height="32">
        </a>

        <a class="sidebar-toggle-btn ki-sidebar-toggle" href="javascript:void(0);" aria-label="Toggle sidebar">
            <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="18" height="18" x="3" y="3" rx="2"></rect>
                <path d="M9 3v18"></path>
            </svg>
        </a>
    </div>

    <!-- SIDEBAR MENU -->
    <div class="sidebar-scroll ki-sidebar-scroll">
        <ul id="sidebar-menu" class="sidebar-menu ki-sidebar-menu">
            <?php
            if (!$is_preview) {
                $sidebar_menu = get_active_menu($sidebar_menu);
            }

            foreach ($sidebar_menu as $main_menu) {
                if (!isset($main_menu["name"])) {
                    continue;
                }

                if ($main_menu["name"] == "projects" || $main_menu["name"] == "users") {
                    continue;
                }

                $submenu = get_array_value($main_menu, "submenu");
                $has_submenu = !empty($submenu);

                $expand_class = $has_submenu ? "expand" : "";
                $active_class = isset($main_menu["is_active_menu"]) ? "active" : "";
                $submenu_open_class = ($has_submenu && $active_class) ? "open" : "";

                $badge = get_array_value($main_menu, "badge");
                $badge_class = get_array_value($main_menu, "badge_class");

                $target_attr = "";
                $rel_attr = "";

                if (
                    isset($main_menu["is_custom_menu_item"]) &&
                    isset($main_menu["open_in_new_tab"]) &&
                    $main_menu["open_in_new_tab"]
                ) {
                    $target_attr = "target='_blank'";
                    $rel_attr = "rel='noopener noreferrer'";
                }

                $main_url = isset($main_menu["is_custom_menu_item"])
                    ? $main_menu["url"]
                    : get_uri($main_menu["url"]);

                /* Parent menu with submenu should open dropdown, not navigate */
                $main_href = $has_submenu ? "javascript:void(0);" : $main_url;

                $main_label = "";
                if ($main_menu["name"] == "items") {
                    $main_label = "Products";
                } else {
                    $main_label = isset($main_menu["is_custom_menu_item"])
                        ? $main_menu["name"]
                        : app_lang($main_menu["name"]);
                }

                // Best-matching Feather icons by menu key (overrides stale saved icons).
                $sidebar_icon_map = array(
                    "dashboard" => "home",
                    "applications" => "layout",
                    "messages" => "mail",
                    "items" => "package",
                    "help_and_support" => "headphones",
                    "tickets" => "life-buoy",
                    "knowledge_base" => "book-open",
                    "vendors" => "briefcase",
                    "app_users" => "users",
                    "users" => "users",
                    "clients" => "briefcase",
                    "projects" => "folder",
                    "settings" => "settings",
                    "my_profile" => "user",
                    "files" => "folder",
                    "store" => "shopping-bag",
                    "orders" => "shopping-cart",
                    "invoices" => "file-text",
                    "invoice_payments" => "dollar-sign",
                    "finance" => "dollar-sign",
                    "expenses" => "credit-card",
                    "todo" => "check-square",
                    "mapped" => "map",
                    "announcements" => "bell",
                    "events" => "calendar",
                    "notes" => "book",
                    "team_members" => "users",
                    "attendance" => "clock",
                    "leaves" => "log-out",
                    "leads" => "layers",
                    "estimates" => "file",
                    "chat" => "message-circle",
                );

                $menu_icon = isset($sidebar_icon_map[$main_menu["name"]])
                    ? $sidebar_icon_map[$main_menu["name"]]
                    : (isset($main_menu["class"]) && $main_menu["class"] ? $main_menu["class"] : "circle");
                ?>

                <li class="main <?php echo $active_class . ' ' . $expand_class . ' ' . $submenu_open_class; ?>">
                    <a
                        <?php echo $target_attr; ?>
                        <?php echo $rel_attr; ?>
                        href="<?php echo $main_href; ?>"
                        class="ki-menu-link <?php echo $has_submenu ? 'ki-parent-menu-link' : ''; ?>"
                        data-menu-url="<?php echo $main_url; ?>"
                        aria-expanded="<?php echo $submenu_open_class ? 'true' : 'false'; ?>"
                    >
                        <?php echo ki_sidebar_inline_icon($menu_icon, 'icon ki-menu-icon'); ?>

                        <span class="menu-text ki-menu-text <?php echo isset($main_menu['custom_class']) ? $main_menu['custom_class'] : ''; ?>">
                            <?php echo $main_label; ?>
                        </span>

                        <?php if ($badge) { ?>
                            <span class="badge rounded-pill ki-menu-badge <?php echo $badge_class; ?>">
                                <?php echo $badge; ?>
                            </span>
                        <?php } ?>

                        <?php if ($has_submenu) { ?>
                            <?php echo ki_sidebar_inline_icon('chevron-down', 'ki-submenu-arrow'); ?>
                        <?php } ?>
                    </a>

                    <?php if ($has_submenu) { ?>
                        <ul class="submenu ki-submenu">
                            <?php
                            foreach ($submenu as $s_menu) {
                                if (!isset($s_menu["name"])) {
                                    continue;
                                }

                                $sub_menu_target = "";
                                $sub_menu_rel = "";

                                if (
                                    isset($s_menu["is_custom_menu_item"]) &&
                                    isset($s_menu["open_in_new_tab"]) &&
                                    $s_menu["open_in_new_tab"]
                                ) {
                                    $sub_menu_target = "target='_blank'";
                                    $sub_menu_rel = "rel='noopener noreferrer'";
                                }

                                $sub_menu_url = isset($s_menu["is_custom_menu_item"])
                                    ? $s_menu["url"]
                                    : get_uri($s_menu["url"]);

                                $sub_menu_label = isset($s_menu["is_custom_menu_item"])
                                    ? $s_menu["name"]
                                    : app_lang($s_menu["name"]);
                                ?>

                                <li>
                                    <a
                                        <?php echo $sub_menu_target; ?>
                                        <?php echo $sub_menu_rel; ?>
                                        href="<?php echo $sub_menu_url; ?>"
                                        class="ki-submenu-link"
                                    >
                                        <span class="ki-submenu-dot"></span>
                                        <span><?php echo $sub_menu_label; ?></span>
                                    </a>
                                </li>

                            <?php } ?>
                        </ul>
                    <?php } ?>
                </li>

            <?php } ?>
        </ul>
    </div>
</div>

<style>
/* =========================================================
   KI PREMIUM SIDEBAR INJECTION
   High-specificity + !important to beat theme CSS / SCSS
========================================================= */

html body {
    --ki-sidebar-width: 228px !important;
    --ki-sidebar-mini-width: 72px !important;
    --ki-topbar-height: 60px !important;
    --ki-blue: #6863ed !important;
    --ki-blue-soft: #ecebff !important;
    --ki-blue-border: #ddd9ff !important;
    --ki-text: #161a2e !important;
    --ki-muted: #81869b !important;
    --ki-border: #e9ebf3 !important;
    --ki-bg: #ffffff !important;
}

/* Sidebar shell */
html body .sidebar.ki-premium-sidebar {
    position: fixed !important;
    inset: 0 auto 0 0 !important;
    width: var(--ki-sidebar-width) !important;
    height: 100vh !important;
    min-height: 100vh !important;
    margin: 0 !important;
    padding: 0 !important;
    background: #ffffff !important;
    border-right: 1px solid var(--ki-border) !important;
    box-shadow: none !important;
    overflow: hidden !important;
    z-index: 1045 !important;
    transition: width 0.24s ease, transform 0.24s ease !important;
}

/* Sidebar top */
html body .sidebar.ki-premium-sidebar .ki-sidebar-top {
    height: var(--ki-topbar-height) !important;
    min-height: var(--ki-topbar-height) !important;
    width: 100% !important;
    padding: 0 16px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px !important;
    background: #ffffff !important;
   
}

/* Logo */
html body .sidebar.ki-premium-sidebar .ki-brand-logo {
    display: flex !important;
    align-items: center !important;
    min-width: 0 !important;
    flex: 1 !important;
    text-decoration: none !important;
}

html body .sidebar.ki-premium-sidebar .ki-brand-logo img {
    width: 118px !important;
    max-width: 118px !important;
    height: auto !important;
    max-height: 34px !important;
    object-fit: contain !important;
    display: block !important;
}

html body .sidebar.ki-premium-sidebar .ki-brand-logo-mini {
    display: none !important;
    align-items: center !important;
    justify-content: center !important;
    text-decoration: none !important;
}

html body .sidebar.ki-premium-sidebar .ki-brand-logo-mini img {
    width: 38px !important;
    height: 38px !important;
    object-fit: contain !important;
    display: block !important;
}

/* Toggle button - no ugly selection/focus decoration */
html body .sidebar.ki-premium-sidebar .ki-sidebar-toggle,
html body .sidebar.ki-premium-sidebar .sidebar-toggle-btn {
    width: 36px !important;
    height: 36px !important;
    min-width: 36px !important;
    max-width: 36px !important;
    padding: 0 !important;
    margin: 0 !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    background: transparent !important;
    border: 1px solid transparent !important;
    border-radius: 8px !important;

    color: #161a2e !important;
    text-decoration: none !important;

    outline: none !important;
    box-shadow: none !important;
    -webkit-tap-highlight-color: transparent !important;

    transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease !important;
}

html body .sidebar.ki-premium-sidebar .ki-sidebar-toggle:hover,
html body .sidebar.ki-premium-sidebar .sidebar-toggle-btn:hover {
    background: #fafbff !important;
    border-color: #ddd9ff !important;
    color: var(--ki-blue) !important;
    outline: none !important;
    box-shadow: none !important;
    text-decoration: none !important;
}

html body .sidebar.ki-premium-sidebar .ki-sidebar-toggle:focus,
html body .sidebar.ki-premium-sidebar .ki-sidebar-toggle:focus-visible,
html body .sidebar.ki-premium-sidebar .ki-sidebar-toggle:active,
html body .sidebar.ki-premium-sidebar .sidebar-toggle-btn:focus,
html body .sidebar.ki-premium-sidebar .sidebar-toggle-btn:focus-visible,
html body .sidebar.ki-premium-sidebar .sidebar-toggle-btn:active {
    background: transparent !important;
    border-color: transparent !important;
    color: #161a2e !important;
    outline: none !important;
    box-shadow: none !important;
    text-decoration: none !important;
}

html body .sidebar.ki-premium-sidebar .ki-sidebar-toggle svg,
html body .sidebar.ki-premium-sidebar .sidebar-toggle-btn svg {
    width: 21px !important;
    height: 21px !important;
    stroke: currentColor !important;
    stroke-width: 1.8 !important;
    fill: none !important;
    display: block !important;
}

/* Scroll area */
html body .sidebar.ki-premium-sidebar .ki-sidebar-scroll {
    height: calc(100vh - var(--ki-topbar-height)) !important;
    max-height: calc(100vh - var(--ki-topbar-height)) !important;
    padding: 10px 10px 14px !important;
    margin: 0 !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    background: #ffffff !important;
}

html body .sidebar.ki-premium-sidebar .ki-sidebar-scroll::-webkit-scrollbar {
    width: 6px !important;
}

html body .sidebar.ki-premium-sidebar .ki-sidebar-scroll::-webkit-scrollbar-thumb {
    background: #dbe4f0 !important;
    border-radius: 999px !important;
}

html body .sidebar.ki-premium-sidebar .ki-sidebar-scroll::-webkit-scrollbar-track {
    background: transparent !important;
}

/* Menu reset */
html body .sidebar.ki-premium-sidebar .ki-sidebar-menu,
html body .sidebar.ki-premium-sidebar .sidebar-menu {
    list-style: none !important;
    margin: 0 !important;
    padding: 0 !important;
    background: transparent !important;
}

html body .sidebar.ki-premium-sidebar .ki-sidebar-menu li,
html body .sidebar.ki-premium-sidebar .sidebar-menu li {
    list-style: none !important;
    margin: 0 0 4px 0 !important;
    padding: 0 !important;
    background: transparent !important;
}

/* Main menu links */
html body .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main > a,
html body .sidebar.ki-premium-sidebar .sidebar-menu > li.main > a {
    min-height: 42px !important;
    width: 100% !important;

    display: flex !important;
    align-items: center !important;
    gap: 10px !important;

    padding: 9px 12px !important;
    margin: 0 !important;

    border-radius: 8px !important;
    border: 1px solid transparent !important;

    background: transparent !important;
    color: #161a2e !important;

    font-size: 13px !important;
    font-weight: 600 !important;
    line-height: 1.25 !important;

    text-decoration: none !important;
    box-shadow: none !important;
    outline: none !important;

    position: relative !important;
    overflow: hidden !important;

    -webkit-tap-highlight-color: transparent !important;
    transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease !important;
}

/* Lite hover */
html body .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main > a:hover,
html body .sidebar.ki-premium-sidebar .sidebar-menu > li.main > a:hover {
    background: #fafbff !important;
    color: var(--ki-blue) !important;
    border-color: transparent !important;
    box-shadow: none !important;
}

/* Lite selected / open */
html body .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main.active > a,
html body .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main.open > a,
html body .sidebar.ki-premium-sidebar .sidebar-menu > li.main.active > a,
html body .sidebar.ki-premium-sidebar .sidebar-menu > li.main.open > a {
    background: #ecebff !important;
    color: var(--ki-blue) !important;
    border-color: transparent !important;
    box-shadow: none !important;
}

/* Menu icon — inline SVG paints immediately (no feather.js wait) */
html body .sidebar.ki-premium-sidebar .ki-menu-icon,
html body .sidebar.ki-premium-sidebar .sidebar-menu .icon,
html body .sidebar.ki-premium-sidebar .sidebar-menu svg.ki-menu-icon,
html body .sidebar.ki-premium-sidebar .sidebar-menu svg {
    width: 18px !important;
    height: 18px !important;
    min-width: 18px !important;
    max-width: 18px !important;
    flex-shrink: 0 !important;
    color: currentColor !important;
    stroke: currentColor !important;
    stroke-width: 1.9 !important;
    opacity: 1 !important;
    visibility: visible !important;
    display: inline-block !important;
    content-visibility: auto;
}

/* Text */
html body .sidebar.ki-premium-sidebar .ki-menu-text,
html body .sidebar.ki-premium-sidebar .menu-text {
    flex: 1 1 auto !important;
    min-width: 0 !important;
    color: currentColor !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}

/* Badge */
html body .sidebar.ki-premium-sidebar .ki-menu-badge {
    margin-left: auto !important;
    padding: 4px 8px !important;
    border-radius: 999px !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    line-height: 1 !important;
}

/* Arrow */
html body .sidebar.ki-premium-sidebar .ki-submenu-arrow {
    width: 17px !important;
    height: 17px !important;
    min-width: 17px !important;
    margin-left: auto !important;
    color: currentColor !important;
    stroke: currentColor !important;
    transition: transform 0.2s ease !important;
}

html body .sidebar.ki-premium-sidebar li.main.open > a .ki-submenu-arrow {
    transform: rotate(180deg) !important;
}

/* Submenu */
html body .sidebar.ki-premium-sidebar .ki-submenu,
html body .sidebar.ki-premium-sidebar .submenu,
html body .sidebar.ki-premium-sidebar li.expand > ul {
    display: none !important;
    list-style: none !important;
    margin: 6px 0 8px 0 !important;
    padding: 4px 0 4px 34px !important;
    background: transparent !important;
}

html body .sidebar.ki-premium-sidebar li.main.open > .ki-submenu,
html body .sidebar.ki-premium-sidebar li.main.open > .submenu,
html body .sidebar.ki-premium-sidebar li.main.open > ul {
    display: block !important;
}

html body .sidebar.ki-premium-sidebar .ki-submenu li,
html body .sidebar.ki-premium-sidebar .submenu li {
    margin: 2px 0 !important;
    padding: 0 !important;
}

html body .sidebar.ki-premium-sidebar .ki-submenu-link,
html body .sidebar.ki-premium-sidebar .submenu li a {
    min-height: 38px !important;

    display: flex !important;
    align-items: center !important;
    gap: 10px !important;

    padding: 9px 12px !important;
    margin: 0 !important;

    border-radius: 8px !important;
    border: 1px solid transparent !important;

    background: transparent !important;
    color: #81869b !important;

    font-size: 13px !important;
    font-weight: 550 !important;
    line-height: 1.25 !important;

    text-decoration: none !important;
    box-shadow: none !important;
    outline: none !important;

    transition: background 0.18s ease, color 0.18s ease !important;
}

html body .sidebar.ki-premium-sidebar .ki-submenu-link:hover,
html body .sidebar.ki-premium-sidebar .submenu li a:hover {
    background: #ecebff !important;
    color: var(--ki-blue) !important;
    border-color: transparent !important;
    box-shadow: none !important;
}

html body .sidebar.ki-premium-sidebar .ki-submenu-dot {
    width: 6px !important;
    height: 6px !important;
    min-width: 6px !important;
    border-radius: 999px !important;
    background: #cbd5e1 !important;
    display: inline-block !important;
}

html body .sidebar.ki-premium-sidebar .ki-submenu-link:hover .ki-submenu-dot {
    background: var(--ki-blue) !important;
}

/* Desktop collapsed */
html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar {
    width: var(--ki-sidebar-mini-width) !important;
}

html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-brand-logo {
    display: none !important;
}

html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-brand-logo-mini {
    display: flex !important;
}

html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-sidebar-top {
    padding: 0 10px !important;
    justify-content: center !important;
}

html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-sidebar-toggle {
    position: absolute !important;
    right: 8px !important;
    top: 21px !important;
    width: 34px !important;
    height: 34px !important;
    min-width: 34px !important;
}

html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main > a {
    justify-content: center !important;
    padding: 12px !important;
}

html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-menu-text,
html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-menu-badge,
html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-submenu-arrow,
html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-submenu,
html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .submenu {
    display: none !important;
}

/* Topbar alignment/theme */
html body .navbar-custom,
html body #default-navbar {
    min-height: var(--ki-topbar-height) !important;
    height: var(--ki-topbar-height) !important;
    left: var(--ki-sidebar-width) !important;
    width: calc(100% - var(--ki-sidebar-width)) !important;
    padding: 0 20px !important;
    background: #ffffff !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    border-bottom: 1px solid var(--ki-border) !important;
    box-shadow: none !important;
    transition: left 0.24s ease, width 0.24s ease !important;
}

html body.ki-sidebar-collapsed .navbar-custom,
html body.ki-sidebar-collapsed #default-navbar {
    left: var(--ki-sidebar-mini-width) !important;
    width: calc(100% - var(--ki-sidebar-mini-width)) !important;
}

/* Mobile topbar sidebar button */
html body .ki-mobile-sidebar-btn {
    display: none !important;
}

/* Mobile */
@media (max-width: 991.98px) {
    html body {
        --ki-topbar-height: 56px !important;
    }

    html body .sidebar.ki-premium-sidebar {
        width: min(268px, 86vw) !important;
        max-width: 268px !important;
        transform: translateX(-106%) !important;
        box-shadow: 24px 0 70px rgba(15, 23, 42, 0.20) !important;
    }

    html body.ki-sidebar-open .sidebar.ki-premium-sidebar {
        transform: translateX(0) !important;
    }

    html body .navbar-custom,
    html body #default-navbar,
    html body.ki-sidebar-collapsed .navbar-custom,
    html body.ki-sidebar-collapsed #default-navbar {
        left: 0 !important;
        width: 100% !important;
        min-height: var(--ki-topbar-height) !important;
        height: auto !important;
        padding: 10px 14px !important;
    }

    html body .ki-mobile-sidebar-btn {
        width: 44px !important;
        height: 44px !important;
        min-width: 44px !important;
        margin-right: 8px !important;

        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;

        border: 1px solid var(--ki-border) !important;
        border-radius: 14px !important;

        background: #ffffff !important;
        color: #161a2e !important;

        outline: none !important;
        box-shadow: none !important;
    }

    html body .ki-mobile-sidebar-btn:hover {
        background: #fafbff !important;
        color: var(--ki-blue) !important;
        border-color: #ddd9ff !important;
    }

    html body .ki-mobile-sidebar-btn svg {
        width: 21px !important;
        height: 21px !important;
        stroke: currentColor !important;
    }

    html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-brand-logo {
        display: flex !important;
    }

    html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-brand-logo-mini {
        display: none !important;
    }

    html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-menu-text,
    html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-menu-badge,
    html body.ki-sidebar-collapsed .sidebar.ki-premium-sidebar .ki-submenu-arrow {
        display: inline-flex !important;
    }
}

/* Backdrop */
html body .ki-sidebar-backdrop {
    position: fixed !important;
    inset: 0 !important;
    background: rgba(15, 23, 42, 0.38) !important;
    backdrop-filter: blur(4px) !important;
    -webkit-backdrop-filter: blur(4px) !important;
    opacity: 0 !important;
    visibility: hidden !important;
    z-index: 1040 !important;
    transition: opacity 0.2s ease, visibility 0.2s ease !important;
}

html body.ki-sidebar-open .ki-sidebar-backdrop {
    opacity: 1 !important;
    visibility: visible !important;
}
/* =========================================================
   FIX: DUPLICATE SIDEBAR ARROW + HIDE LOGO ON COLLAPSE
   Add at VERY BOTTOM of sidebar CSS
========================================================= */

/* Remove old theme/SCSS auto arrow */
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar .sidebar-menu li.expand > a::after,
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar .sidebar-menu li.expand > a::before,
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-menu li.expand > a::after,
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-menu li.expand > a::before,
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar li.main.expand > a::after,
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar li.main.expand > a::before {
    content: none !important;
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
    width: 0 !important;
    height: 0 !important;
    border: 0 !important;
    background: none !important;
}

/* Keep only your custom feather arrow */
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-submenu-arrow {
    display: inline-block !important;
    width: 14px !important;
    height: 14px !important;
    min-width: 14px !important;
    max-width: 14px !important;
    margin-left: auto !important;
    color: currentColor !important;
    stroke: currentColor !important;
    opacity: 0.65 !important;
    visibility: visible !important;
    transform: rotate(0deg) !important;
    transition: transform 0.2s ease, opacity 0.2s ease !important;
}

/* Rotate only your custom arrow when open */
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar li.main.open > a .ki-submenu-arrow {
    transform: rotate(180deg) !important;
    opacity: 1 !important;
}

/* Hide full logo AND mini logo when sidebar is collapsed */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo-mini,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo-mini {
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
    width: 0 !important;
    max-width: 0 !important;
    min-width: 0 !important;
    overflow: hidden !important;
}

/* Hide logo images too, in case old CSS forces image display */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo img,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo-mini img,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo img,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo-mini img {
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
}

/* Collapsed header should show only the toggle button */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-top {
    padding: 0 !important;
    justify-content: center !important;
    align-items: center !important;
}

/* Keep toggle visible and clean when collapsed */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-toggle,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .sidebar-toggle-btn {
    position: static !important;
    width: 38px !important;
    height: 38px !important;
    min-width: 38px !important;
    max-width: 38px !important;
    margin: 0 auto !important;
    display: inline-flex !important;
    opacity: 1 !important;
    visibility: visible !important;
}

/* Mobile override: collapsed should still hide logo */
@media (max-width: 991.98px) {
    html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo,
    html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo-mini,
    html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo,
    html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo-mini {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        width: 0 !important;
        max-width: 0 !important;
        min-width: 0 !important;
    }

    html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-top {
        padding: 0 !important;
        justify-content: center !important;
    }
}
/* =========================================================
   CHATGPT-STYLE COLLAPSED SIDEBAR HEADER
   Collapsed: show mini logo
   Hover: show panel toggle icon
   Add at VERY BOTTOM of sidebar CSS
========================================================= */

/* Make sidebar top position-safe */
html body #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-top {
    position: relative !important;
}

/* COLLAPSED: hide full logo only */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo:not(.ki-brand-logo-mini) {
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
    width: 0 !important;
    max-width: 0 !important;
    min-width: 0 !important;
    pointer-events: none !important;
}

/* COLLAPSED: show mini logo by default */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo-mini,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo-mini {
    width: 42px !important;
    height: 42px !important;
    min-width: 42px !important;
    max-width: 42px !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    transform: translate(-50%, -50%) !important;

    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;

    border-radius: 14px !important;
    background: transparent !important;
    text-decoration: none !important;

    z-index: 2 !important;
    transition: opacity 0.16s ease, transform 0.16s ease, background 0.16s ease !important;
}

/* Mini logo image */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo-mini img,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo-mini img {
    width: 32px !important;
    height: 32px !important;
    min-width: 32px !important;
    max-width: 32px !important;

    display: block !important;
    object-fit: contain !important;

    opacity: 1 !important;
    visibility: visible !important;
}

/* Mini logo hover feel */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo-mini:hover,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .brand-logo-mini:hover {
    background: #fafbff !important;
}

/* COLLAPSED: keep toggle hidden until hover */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-toggle,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .sidebar-toggle-btn {
    width: 42px !important;
    height: 42px !important;
    min-width: 42px !important;
    max-width: 42px !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    right: auto !important;
    transform: translate(-50%, -50%) !important;

    margin: 0 !important;
    padding: 0 !important;

    border-radius: 14px !important;
    border: 1px solid transparent !important;

    background: transparent !important;
    color: #161a2e !important;

    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;

    z-index: 5 !important;

    outline: none !important;
    box-shadow: none !important;
    text-decoration: none !important;

    transition: opacity 0.16s ease, visibility 0.16s ease, background 0.16s ease, color 0.16s ease !important;
}

/* When collapsed header is hovered: hide mini logo */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-top:hover .ki-brand-logo-mini,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-top:hover .brand-logo-mini {
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
}

/* When collapsed header is hovered: show panel toggle */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-top:hover .ki-sidebar-toggle,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-top:hover .sidebar-toggle-btn {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
}

/* Toggle hover style */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-toggle:hover,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .sidebar-toggle-btn:hover {
    background: #fafbff !important;
    border-color: #ddd9ff !important;
    color: var(--ki-blue) !important;
    outline: none !important;
    box-shadow: none !important;
}

/* Toggle SVG size */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-toggle svg,
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .sidebar-toggle-btn svg {
    width: 20px !important;
    height: 20px !important;
    stroke: currentColor !important;
    stroke-width: 1.8 !important;
    fill: none !important;
    display: block !important;
}

/* Collapsed header layout */
html body.ki-sidebar-collapsed #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-top {
    padding: 0 !important;
    justify-content: center !important;
    align-items: center !important;
}

/* Mobile safety: when sidebar is open on mobile, keep normal full logo */
@media (max-width: 991.98px) {
    html body.ki-sidebar-open #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo {
        display: flex !important;
        opacity: 1 !important;
        visibility: visible !important;
        width: auto !important;
        max-width: 132px !important;
        pointer-events: auto !important;
    }

    html body.ki-sidebar-open #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-brand-logo-mini {
        display: none !important;
    }

    html body.ki-sidebar-open #kiPremiumSidebar.sidebar.ki-premium-sidebar .ki-sidebar-toggle {
        position: static !important;
        opacity: 1 !important;
        visibility: visible !important;
        pointer-events: auto !important;
        transform: none !important;
    }
}

/* =========================================================
   KI RESPONSIVE SHELL: sidebar + topbar + content (320px–1900px)
========================================================= */
html body.ki-has-premium-sidebar .page-container {
    margin-top: var(--ki-topbar-height) !important;
    margin-left: var(--ki-sidebar-width) !important;
    width: calc(100% - var(--ki-sidebar-width)) !important;
    min-height: calc(100vh - var(--ki-topbar-height)) !important;
    transition: margin-left 0.24s ease, width 0.24s ease !important;
}

html body.ki-has-premium-sidebar.ki-sidebar-collapsed .page-container {
    margin-left: var(--ki-sidebar-mini-width) !important;
    width: calc(100% - var(--ki-sidebar-mini-width)) !important;
}

html body.ki-has-premium-sidebar .scrollable-page,
html body.ki-has-premium-sidebar .main-scrollable-page {
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: hidden !important;
}

html body.ki-has-premium-sidebar #page-content.page-wrapper,
html body.ki-has-premium-sidebar .page-wrapper.clearfix {
    width: 100% !important;
    max-width: 100% !important;
    padding: clamp(10px, 1.4vw, 18px) !important;
    box-sizing: border-box !important;
}

html body.ki-has-premium-sidebar #left-menu-toggle-mask {
    width: 100% !important;
    overflow-x: hidden !important;
}

@media (min-width: 1200px) and (max-width: 1599px) {
    html body.ki-has-premium-sidebar .page-container {
        width: calc(100% - var(--ki-sidebar-width)) !important;
    }
}

@media (min-width: 1600px) {
    html body {
        --ki-sidebar-width: 232px !important;
    }

    html body.ki-has-premium-sidebar #page-content.page-wrapper,
    html body.ki-has-premium-sidebar .page-wrapper.clearfix {
        padding: clamp(14px, 1.2vw, 22px) !important;
    }
}

@media (min-width: 1900px) {
    html body.ki-has-premium-sidebar .scrollable-page {
        max-width: 100% !important;
    }
}

@media (max-width: 991.98px) {
    html body {
        --ki-topbar-height: 56px !important;
    }

    html body.ki-has-premium-sidebar .page-container,
    html body.ki-has-premium-sidebar.ki-sidebar-collapsed .page-container {
        margin-left: 0 !important;
        width: 100% !important;
    }

    html body .sidebar.ki-premium-sidebar {
        width: min(268px, 86vw) !important;
        max-width: 268px !important;
    }
}

@media (max-width: 575.98px) {
    html body {
        --ki-topbar-height: 52px !important;
    }

    html body.ki-has-premium-sidebar #page-content.page-wrapper,
    html body.ki-has-premium-sidebar .page-wrapper.clearfix {
        padding: 10px !important;
    }
}

@media (max-width: 359.98px) {
    html body {
        --ki-topbar-height: 50px !important;
        --ki-sidebar-mini-width: 0px !important;
    }

    html body .sidebar.ki-premium-sidebar {
        width: min(260px, 92vw) !important;
    }

    html body.ki-has-premium-sidebar #page-content.page-wrapper,
    html body.ki-has-premium-sidebar .page-wrapper.clearfix {
        padding: 8px !important;
    }

    html body .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main > a,
    html body .sidebar.ki-premium-sidebar .sidebar-menu > li.main > a {
        min-height: 40px !important;
        padding: 8px 10px !important;
        font-size: 12px !important;
    }
}

</style>

<script>
(function () {
    "use strict";

    function ready(callback) {
        if (document.readyState !== "loading") {
            callback();
            return;
        }

        document.addEventListener("DOMContentLoaded", callback);
    }

    ready(function () {
        var body = document.body;
        var sidebar = document.getElementById("kiPremiumSidebar");
        var menu = document.getElementById("sidebar-menu");

        if (!sidebar || !menu) {
            return;
        }

        /* Add mobile button to topbar safely */
        var topbarContainer =
            document.querySelector(".navbar-custom .container-fluid") ||
            document.querySelector("#default-navbar .container-fluid") ||
            document.querySelector(".navbar-custom") ||
            document.querySelector("#default-navbar");

        if (topbarContainer && !document.querySelector(".ki-mobile-sidebar-btn")) {
            var mobileBtn = document.createElement("button");
            mobileBtn.type = "button";
            mobileBtn.className = "ki-mobile-sidebar-btn";
            mobileBtn.setAttribute("aria-label", "Open sidebar");
            mobileBtn.innerHTML =
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" ' +
                'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                '<path d="M4 6h16"></path><path d="M4 12h16"></path><path d="M4 18h16"></path></svg>';

            topbarContainer.insertBefore(mobileBtn, topbarContainer.firstChild);
        }

        /* Backdrop */
        if (!document.querySelector(".ki-sidebar-backdrop")) {
            var backdrop = document.createElement("div");
            backdrop.className = "ki-sidebar-backdrop";
            document.body.appendChild(backdrop);
        }

        /* Initialize submenu states */
        var parentItems = menu.querySelectorAll("li.expand");

        parentItems.forEach(function (li) {
            var submenu = li.querySelector(":scope > ul, :scope > .submenu");
            var link = li.querySelector(":scope > a");

            if (!submenu || !link) {
                return;
            }

            if (li.classList.contains("open") || li.classList.contains("active")) {
                li.classList.add("open");
                submenu.style.display = "block";
                link.setAttribute("aria-expanded", "true");
            } else {
                submenu.style.display = "none";
                link.setAttribute("aria-expanded", "false");
            }
        });

        /* Dropdown fix: Customer Support and every parent menu */
        menu.addEventListener("click", function (event) {
            var parentLink = event.target.closest("li.expand > a");

            if (!parentLink || !menu.contains(parentLink)) {
                return;
            }

            event.preventDefault();

            var currentLi = parentLink.closest("li.expand");
            var currentSubmenu = currentLi.querySelector(":scope > ul, :scope > .submenu");

            if (!currentSubmenu) {
                return;
            }

            var isOpen = currentLi.classList.contains("open");

            parentItems.forEach(function (li) {
                if (li === currentLi) {
                    return;
                }

                var submenu = li.querySelector(":scope > ul, :scope > .submenu");
                var link = li.querySelector(":scope > a");

                li.classList.remove("open");

                if (submenu) {
                    submenu.style.display = "none";
                }

                if (link) {
                    link.setAttribute("aria-expanded", "false");
                }
            });

            if (isOpen) {
                currentLi.classList.remove("open");
                currentSubmenu.style.display = "none";
                parentLink.setAttribute("aria-expanded", "false");
            } else {
                currentLi.classList.add("open");
                currentSubmenu.style.display = "block";
                parentLink.setAttribute("aria-expanded", "true");
            }

            if (window.feather && typeof window.feather.replace === "function") {
                window.feather.replace();
            }
        });

       /* Toggle sidebar - safe mobile + desktop */
document.addEventListener("click", function (event) {
    var toggle = event.target.closest(".ki-sidebar-toggle, .sidebar-toggle-btn, .ki-mobile-sidebar-btn");

    if (!toggle) {
        return;
    }

    event.preventDefault();

    /*
      IMPORTANT:
      On mobile, always open when clicking topbar hamburger.
      This prevents double-toggle conflicts with navbar JS.
    */
    if (window.innerWidth <= 991) {
        if (toggle.classList.contains("ki-mobile-sidebar-btn")) {
            body.classList.add("ki-sidebar-open");
        } else {
            body.classList.toggle("ki-sidebar-open");
        }

        body.classList.remove("ki-sidebar-collapsed");
    } else {
        body.classList.toggle("ki-sidebar-collapsed");
        body.classList.remove("ki-sidebar-open");
    }

    if (window.feather && typeof window.feather.replace === "function") {
        window.feather.replace();
    }
});

        /* Backdrop close */
        document.addEventListener("click", function (event) {
            if (event.target.classList.contains("ki-sidebar-backdrop")) {
                body.classList.remove("ki-sidebar-open");
            }
        });

        /* Close mobile sidebar after submenu link click */
        menu.addEventListener("click", function (event) {
            var realLink = event.target.closest(".ki-submenu-link, li:not(.expand) > a");

            if (realLink && window.innerWidth <= 991) {
                body.classList.remove("ki-sidebar-open");
            }
        });

        /* Escape close */
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                body.classList.remove("ki-sidebar-open");
            }
        });

        /* Resize safety */
        window.addEventListener("resize", function () {
            if (window.innerWidth > 991) {
                body.classList.remove("ki-sidebar-open");
            }
        });

        if (window.feather && typeof window.feather.replace === "function") {
            window.feather.replace();
        }
    });
})();
</script>