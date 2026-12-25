
<div class="sidebar sidebar-off ki-premium-sidebar" id="kiPremiumSidebar">
    <?php
    $user = $login_user->id;
    $dashboard_link = get_uri("dashboard");
    $user_dashboard = get_setting("user_" . $user . "_dashboard");

    if ($user_dashboard) {
        $dashboard_link = get_uri("dashboard/view/" . $user_dashboard);
    }
    ?>

    <!-- SIDEBAR TOP -->
    <div class="ki-sidebar-top">
        <a class="sidebar-brand brand-logo ki-brand-logo" href="<?php echo $dashboard_link; ?>" aria-label="Dashboard">
            <img src="/files/system/EFactor-logo.svg" alt="Logo">
        </a>

        <a class="sidebar-brand brand-logo-mini ki-brand-logo-mini" href="<?php echo $dashboard_link; ?>" aria-label="Dashboard">
            <img class="dashboard-image" src="<?php echo get_favicon_url(); ?>" alt="Mini Logo">
        </a>

        <a class="sidebar-toggle-btn ki-sidebar-toggle" href="javascript:void(0);" aria-label="Toggle sidebar">
            <svg viewBox="0 0 24 24" aria-hidden="true">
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
                        <i data-feather="<?php echo $main_menu['class']; ?>" class="icon ki-menu-icon"></i>

                        <span class="menu-text ki-menu-text <?php echo isset($main_menu['custom_class']) ? $main_menu['custom_class'] : ''; ?>">
                            <?php echo $main_label; ?>
                        </span>

                        <?php if ($badge) { ?>
                            <span class="badge rounded-pill ki-menu-badge <?php echo $badge_class; ?>">
                                <?php echo $badge; ?>
                            </span>
                        <?php } ?>

                        <?php if ($has_submenu) { ?>
                            <i data-feather="chevron-down" class="ki-submenu-arrow"></i>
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
    --ki-sidebar-width: 240px !important;
    --ki-sidebar-mini-width: 86px !important;
    --ki-topbar-height: 84px !important;
    --ki-blue: #2563eb !important;
    --ki-blue-soft: #eff6ff !important;
    --ki-blue-border: #dbeafe !important;
    --ki-text: #111827 !important;
    --ki-muted: #64748b !important;
    --ki-border: #e6edf7 !important;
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
    background: rgba(255, 255, 255, 0.98) !important;
    border-right: 1px solid var(--ki-border) !important;
    box-shadow: 1px 0 0 rgba(15, 23, 42, 0.03) !important;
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
    width: 132px !important;
    max-width: 132px !important;
    height: auto !important;
    max-height: 42px !important;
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
    width: 42px !important;
    height: 42px !important;
    min-width: 42px !important;
    max-width: 42px !important;
    padding: 0 !important;
    margin: 0 !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    background: transparent !important;
    border: 1px solid transparent !important;
    border-radius: 14px !important;

    color: #334155 !important;
    text-decoration: none !important;

    outline: none !important;
    box-shadow: none !important;
    -webkit-tap-highlight-color: transparent !important;

    transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease !important;
}

html body .sidebar.ki-premium-sidebar .ki-sidebar-toggle:hover,
html body .sidebar.ki-premium-sidebar .sidebar-toggle-btn:hover {
    background: #f6f9ff !important;
    border-color: #edf3ff !important;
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
    color: #334155 !important;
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
    padding: 14px 12px 18px !important;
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
    margin: 0 0 6px 0 !important;
    padding: 0 !important;
    background: transparent !important;
}

/* Main menu links */
html body .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main > a,
html body .sidebar.ki-premium-sidebar .sidebar-menu > li.main > a {
    min-height: 50px !important;
    width: 100% !important;

    display: flex !important;
    align-items: center !important;
    gap: 12px !important;

    padding: 12px 14px !important;
    margin: 0 !important;

    border-radius: 16px !important;
    border: 1px solid transparent !important;

    background: transparent !important;
    color: #334155 !important;

    font-size: 14px !important;
    font-weight: 650 !important;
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
    background: #f7faff !important;
    color: var(--ki-blue) !important;
    border-color: #edf3ff !important;
    box-shadow: none !important;
}

/* Lite selected / open */
html body .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main.active > a,
html body .sidebar.ki-premium-sidebar .ki-sidebar-menu > li.main.open > a,
html body .sidebar.ki-premium-sidebar .sidebar-menu > li.main.active > a,
html body .sidebar.ki-premium-sidebar .sidebar-menu > li.main.open > a {
    background: #f1f6ff !important;
    color: var(--ki-blue) !important;
    border-color: var(--ki-blue-border) !important;
    box-shadow: none !important;
}

/* Menu icon */
html body .sidebar.ki-premium-sidebar .ki-menu-icon,
html body .sidebar.ki-premium-sidebar .sidebar-menu .icon,
html body .sidebar.ki-premium-sidebar .sidebar-menu svg {
    width: 20px !important;
    height: 20px !important;
    min-width: 20px !important;
    max-width: 20px !important;
    color: currentColor !important;
    stroke: currentColor !important;
    stroke-width: 1.9 !important;
    opacity: 1 !important;
    visibility: visible !important;
    display: inline-block !important;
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

    border-radius: 12px !important;
    border: 1px solid transparent !important;

    background: transparent !important;
    color: #64748b !important;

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
    background: #f8fbff !important;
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
    padding: 0 28px !important;
    background: rgba(255, 255, 255, 0.96) !important;
    backdrop-filter: blur(18px) !important;
    -webkit-backdrop-filter: blur(18px) !important;
    border-bottom: 1px solid var(--ki-border) !important;
    box-shadow: 0 1px 0 rgba(15, 23, 42, 0.04), 0 12px 35px rgba(15, 23, 42, 0.035) !important;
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
        --ki-topbar-height: 72px !important;
    }

    html body .sidebar.ki-premium-sidebar {
        width: 286px !important;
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
        color: #111827 !important;

        outline: none !important;
        box-shadow: none !important;
    }

    html body .ki-mobile-sidebar-btn:hover {
        background: #f6f9ff !important;
        color: var(--ki-blue) !important;
        border-color: #edf3ff !important;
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
    background: #f6f9ff !important;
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
    color: #334155 !important;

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
    background: #f6f9ff !important;
    border-color: #edf3ff !important;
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