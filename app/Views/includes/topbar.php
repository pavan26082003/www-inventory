<?php load_js(array("assets/js/push_notification/pusher/pusher.min.js")); ?>
<?php
$user = $login_user->id;
$hidden_topbar_menus = explode(",", get_setting("user_" . $user . "_hidden_topbar_menus"));
?>
<style>


/* =========================================================
   KI PREMIUM RESPONSIVE NAVBAR
   CSS ONLY - DO NOT CHANGE HTML / PHP / JS
   Professional Google-style responsive topbar
========================================================= */

html body {
    --ki-sidebar-width: 228px !important;
    --ki-sidebar-mini-width: 72px !important;
    --ki-topbar-height: 60px !important;

    --ki-nav-bg: #ffffff !important;
    --ki-nav-card: #ffffff !important;
    --ki-nav-text: #161a2e !important;
    --ki-nav-muted: #81869b !important;
    --ki-nav-soft: #81869b !important;
    --ki-nav-border: #e9ebf3 !important;
    --ki-nav-hover: #fafbff !important;
    --ki-nav-active: #ecebff !important;
    --ki-nav-blue: #6863ed !important;
    --ki-nav-danger: #ef4444 !important;

    --ki-nav-shadow: none !important;
    --ki-menu-shadow: 0 8px 24px rgba(22, 26, 46, 0.08) !important;
}

/* Navbar shell */
html body #kiPremiumNavbar.navbar-custom,
html body #default-navbar.ki-premium-navbar {
    position: fixed !important;
    top: 0 !important;

    min-height: var(--ki-topbar-height) !important;
    height: var(--ki-topbar-height) !important;

    padding: 0 16px !important;
    margin: 0 !important;

    background: var(--ki-nav-bg) !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;

    border: 0 !important;
    border-bottom: 1px solid var(--ki-nav-border) !important;
    box-shadow: none !important;

    z-index: 1040 !important;
    transition: left 0.22s ease, width 0.22s ease, height 0.22s ease, padding 0.22s ease !important;
}

/* Desktop alignment with sidebar */
@media (min-width: 992px) {
    html body.ki-has-premium-sidebar #kiPremiumNavbar,
    html body.ki-has-premium-sidebar #default-navbar.ki-premium-navbar {
        left: var(--ki-sidebar-width) !important;
        width: calc(100% - var(--ki-sidebar-width)) !important;
    }

    html body.ki-has-premium-sidebar.ki-sidebar-collapsed #kiPremiumNavbar,
    html body.ki-has-premium-sidebar.ki-sidebar-collapsed #default-navbar.ki-premium-navbar {
        left: var(--ki-sidebar-mini-width) !important;
        width: calc(100% - var(--ki-sidebar-mini-width)) !important;
    }
}

/* Main container */
html body #kiPremiumNavbar .container-fluid {
    width: 100% !important;
    max-width: 100% !important;
    height: 100% !important;
    min-height: var(--ki-topbar-height) !important;

    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px !important;

    padding: 0 !important;
    margin: 0 !important;
}

/* Force navbar content visible and responsive */
html body #kiPremiumNavbar .navbar-collapse,
html body #kiPremiumNavbar .navbar-collapse.collapse,
html body #kiPremiumNavbar .navbar-collapse.collapse:not(.show) {
    height: 100% !important;

    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;

    flex: 1 1 auto !important;
    min-width: 0 !important;

    visibility: visible !important;
    opacity: 1 !important;
}

/* Left section */
html body #kiPremiumNavbar .ki-navbar-left {
    height: 100% !important;

    display: flex !important;
    align-items: center !important;

    flex: 1 1 auto !important;
    min-width: 0 !important;
    max-width: 720px !important;
}

/* Right section */
html body #kiPremiumNavbar .ki-navbar-right {
    height: 100% !important;

    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;

    flex: 0 0 auto !important;
    min-width: max-content !important;

    margin-left: auto !important;
}

/* Navbar list */
html body #kiPremiumNavbar .ki-navbar-list,
html body #kiPremiumNavbar .navbar-nav {
    height: 100% !important;

    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: flex-end !important;
    gap: 6px !important;

    margin: 0 !important;
    padding: 0 !important;
    list-style: none !important;

    flex-wrap: nowrap !important;
}

/* Nav items */
html body #kiPremiumNavbar .nav-item {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;

    margin: 0 !important;
    padding: 0 !important;

    position: relative !important;
}

/* Mobile/sidebar button */
html body #kiPremiumNavbar .ki-mobile-sidebar-btn {
    width: 40px !important;
    height: 40px !important;
    min-width: 40px !important;

    display: none !important;
    align-items: center !important;
    justify-content: center !important;

    padding: 0 !important;
    margin: 0 !important;

    border: 1px solid transparent !important;
    border-radius: 999px !important;

    background: transparent !important;
    color: var(--ki-nav-muted) !important;

    box-shadow: none !important;
    outline: none !important;
    cursor: pointer !important;
}

html body #kiPremiumNavbar .ki-mobile-sidebar-btn:hover,
html body #kiPremiumNavbar .ki-mobile-sidebar-btn:focus {
    background: var(--ki-nav-hover) !important;
    color: var(--ki-nav-text) !important;
    border-color: transparent !important;
    box-shadow: none !important;
}

html body #kiPremiumNavbar .ki-mobile-sidebar-btn svg {
    width: 20px !important;
    height: 20px !important;
    stroke: currentColor !important;
}

/* Bootstrap toggler safety */
html body #kiPremiumNavbar .navbar-toggler {
    width: 40px !important;
    height: 40px !important;
    min-width: 40px !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    padding: 0 !important;
    margin: 0 !important;

    border: 1px solid transparent !important;
    border-radius: 999px !important;

    background: transparent !important;
    color: var(--ki-nav-muted) !important;

    box-shadow: none !important;
    outline: none !important;
}

html body #kiPremiumNavbar .navbar-toggler:hover,
html body #kiPremiumNavbar .navbar-toggler:focus {
    background: var(--ki-nav-hover) !important;
    color: var(--ki-nav-text) !important;
    box-shadow: none !important;
}

/* Search wrapper */
html body #kiPremiumNavbar .global-search-btn-wrapper {
    width: 100% !important;
    max-width: 640px !important;

    display: flex !important;
    align-items: center !important;

    min-width: 0 !important;
}

/* Search button */
html body #kiPremiumNavbar #global-search-btn,
html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link {
    width: 100% !important;
    height: 38px !important;
    min-height: 38px !important;

    display: flex !important;
    align-items: center !important;
    justify-content: flex-start !important;
    gap: 10px !important;

    padding: 0 14px !important;
    margin: 0 !important;

    background: #ffffff !important;
    border: 1px solid #e5e8f1 !important;
    border-radius: 8px !important;

    color: var(--ki-nav-muted) !important;

    font-size: 13px !important;
    font-weight: 400 !important;
    line-height: 1 !important;
    letter-spacing: 0 !important;

    box-shadow: none !important;
    outline: none !important;
    text-decoration: none !important;

    white-space: nowrap !important;
    overflow: hidden !important;

    transition: box-shadow 0.16s ease, border-color 0.16s ease, background 0.16s ease, color 0.16s ease !important;
}

html body #kiPremiumNavbar #global-search-btn:hover,
html body #kiPremiumNavbar #global-search-btn:focus,
html body #kiPremiumNavbar #global-search-btn:active,
html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link:hover,
html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link:focus,
html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link:active {
    background: #ffffff !important;
    border-color: #6863ed !important;
    color: var(--ki-nav-text) !important;
    box-shadow: none !important;
}

/* Search icon */
html body #kiPremiumNavbar #global-search-btn i,
html body #kiPremiumNavbar #global-search-btn svg,
html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link i,
html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link svg {
    width: 18px !important;
    height: 18px !important;
    min-width: 18px !important;

    color: var(--ki-nav-soft) !important;
    stroke: currentColor !important;
    fill: none !important;
}

/* Search text */
html body #kiPremiumNavbar .search-text {
    min-width: 0 !important;

    display: block !important;

    color: var(--ki-nav-muted) !important;

    font-size: 14px !important;
    font-weight: 400 !important;
    line-height: 1 !important;

    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
}

/* General navbar links/buttons */
html body #kiPremiumNavbar .navbar-nav .nav-link,
html body #kiPremiumNavbar .language-selector-btn,
html body #kiPremiumNavbar .more-dropdown-btn {
    height: 40px !important;
    min-width: 40px !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 7px !important;

    padding: 0 10px !important;
    margin: 0 !important;

    background: transparent !important;
    border: 1px solid transparent !important;
    border-radius: 999px !important;

    color: var(--ki-nav-muted) !important;

    font-size: 14px !important;
    font-weight: 500 !important;
    line-height: 1 !important;

    box-shadow: none !important;
    outline: none !important;
    text-decoration: none !important;

    cursor: pointer !important;
    white-space: nowrap !important;

    transition: background 0.16s ease, color 0.16s ease, border-color 0.16s ease !important;
    -webkit-tap-highlight-color: transparent !important;
}

html body #kiPremiumNavbar .navbar-nav .nav-link:hover,
html body #kiPremiumNavbar .navbar-nav .nav-link:focus,
html body #kiPremiumNavbar .language-selector-btn:hover,
html body #kiPremiumNavbar .language-selector-btn:focus,
html body #kiPremiumNavbar .more-dropdown-btn:hover,
html body #kiPremiumNavbar .more-dropdown-btn:focus {
    background: var(--ki-nav-hover) !important;
    color: var(--ki-nav-text) !important;
    border-color: transparent !important;
    box-shadow: none !important;
    text-decoration: none !important;
}

/* Icon consistency */
html body #kiPremiumNavbar .navbar-nav .nav-link i,
html body #kiPremiumNavbar .navbar-nav .nav-link svg,
html body #kiPremiumNavbar .language-selector-btn i,
html body #kiPremiumNavbar .language-selector-btn svg,
html body #kiPremiumNavbar .more-dropdown-btn i,
html body #kiPremiumNavbar .more-dropdown-btn svg {
    width: 18px !important;
    height: 18px !important;
    min-width: 18px !important;

    color: currentColor !important;
    stroke: currentColor !important;
    fill: none !important;

    opacity: 1 !important;
    visibility: visible !important;
}

/* Notification bell */
html body #kiPremiumNavbar .notification-bell {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}

html body #kiPremiumNavbar .notification-bell-link {
    width: 40px !important;
    height: 40px !important;
    min-width: 40px !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    position: relative !important;
    overflow: visible !important;

    padding: 0 !important;
    margin: 0 !important;

    background: #ffffff !important;
    border: 1px solid var(--ki-nav-border) !important;
    border-radius: 999px !important;

    color: var(--ki-nav-muted) !important;
    text-decoration: none !important;

    box-shadow: none !important;
    outline: none !important;

    transition: background 0.16s ease, color 0.16s ease, border-color 0.16s ease !important;
}

html body #kiPremiumNavbar .notification-bell-link:hover,
html body #kiPremiumNavbar .notification-bell-link:focus {
    background: var(--ki-nav-hover) !important;
    color: var(--ki-nav-text) !important;
    border-color: transparent !important;
    box-shadow: none !important;
}

html body #kiPremiumNavbar .notification-bell-svg {
    width: 19px !important;
    height: 19px !important;

    display: block !important;

    fill: none !important;
    stroke: currentColor !important;
    stroke-width: 2 !important;
    stroke-linecap: round !important;
    stroke-linejoin: round !important;

    color: currentColor !important;
}

/* Badge */
html body #kiPremiumNavbar #unread-message-count,
html body #kiPremiumNavbar .notification-bell-badge {
    position: absolute !important;
    top: -3px !important;
    right: -3px !important;

    min-width: 17px !important;
    height: 17px !important;
    padding: 0 5px !important;

    display: none;
    align-items: center !important;
    justify-content: center !important;

    background: var(--ki-nav-danger) !important;
    color: #ffffff !important;

    border: 2px solid #ffffff !important;
    border-radius: 999px !important;

    font-size: 9px !important;
    font-weight: 800 !important;
    line-height: 1 !important;

    box-shadow: 0 4px 10px rgba(239, 68, 68, 0.28) !important;
    z-index: 4 !important;
}

/* Language selector */
html body #kiPremiumNavbar .language-selector-wrapper {
    display: flex !important;
    align-items: center !important;
}

html body #kiPremiumNavbar .language-selector-btn {
    min-width: auto !important;
    max-width: 160px !important;
}

html body #kiPremiumNavbar .selected-language-text {
    color: currentColor !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    line-height: 1 !important;

    max-width: 96px !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
}

html body #kiPremiumNavbar .language-selector-btn::after {
    margin-left: 3px !important;
    color: currentColor !important;
}

/* User avatar */
html body #kiPremiumNavbar #user-dropdown {
    width: 40px !important;
    height: 40px !important;
    min-width: 40px !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    padding: 2px !important;
    margin: 0 !important;

    background: transparent !important;
    border: 1px solid transparent !important;
    border-radius: 999px !important;

    color: var(--ki-nav-muted) !important;
    box-shadow: none !important;
    outline: none !important;
}

html body #kiPremiumNavbar #user-dropdown:hover,
html body #kiPremiumNavbar #user-dropdown:focus {
    background: var(--ki-nav-hover) !important;
    color: var(--ki-nav-text) !important;
}

html body #kiPremiumNavbar #user-dropdown::after {
    display: none !important;
}

html body #kiPremiumNavbar #user-dropdown .avatar-xs {
    width: 34px !important;
    height: 34px !important;
    min-width: 34px !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    margin: 0 !important;

    border-radius: 999px !important;
    overflow: hidden !important;

    box-shadow: 0 0 0 1px rgba(60, 64, 67, 0.12) !important;
}

html body #kiPremiumNavbar #user-dropdown .avatar-xs img {
    width: 100% !important;
    height: 100% !important;
    display: block !important;
    object-fit: cover !important;
    border-radius: inherit !important;
}

/* More button */
html body #kiPremiumNavbar .more-dropdown-wrapper {
    display: flex !important;
    align-items: center !important;
    margin: 0 !important;
}

html body #kiPremiumNavbar .more-dropdown-btn {
    width: 40px !important;
    min-width: 40px !important;
    padding: 0 !important;
}

html body #kiPremiumNavbar .more-dropdown-btn span,
html body #kiPremiumNavbar .more-dropdown-btn::after {
    display: none !important;
}

/* Dropdown menus */
html body #kiPremiumNavbar .dropdown-menu,
html body #kiPremiumNavbar .more-dropdown-menu,
html body #kiPremiumNavbar .language-dropdown {
    margin-top: 9px !important;
    padding: 8px !important;

    background: #ffffff !important;
    border: 1px solid var(--ki-nav-border) !important;
    border-radius: 16px !important;

    box-shadow: var(--ki-menu-shadow) !important;

    min-width: 220px !important;
    max-width: min(320px, calc(100vw - 24px)) !important;

    overflow: hidden !important;
    z-index: 3000 !important;
}

html body #kiPremiumNavbar .dropdown-menu-end {
    right: 0 !important;
    left: auto !important;
}

/* Dropdown items */
html body #kiPremiumNavbar .dropdown-item,
html body #kiPremiumNavbar .dropdown-menu li > a,
html body #kiPremiumNavbar .more-dropdown-menu li > a {
    min-height: 38px !important;

    display: flex !important;
    align-items: center !important;
    gap: 10px !important;

    padding: 9px 11px !important;
    margin: 0 !important;

    background: transparent !important;
    border-radius: 11px !important;

    color: #3c4043 !important;

    font-size: 13px !important;
    font-weight: 500 !important;
    line-height: 1.25 !important;

    text-decoration: none !important;
    outline: none !important;

    transition: background 0.16s ease, color 0.16s ease !important;
}

html body #kiPremiumNavbar .dropdown-item:hover,
html body #kiPremiumNavbar .dropdown-item:focus,
html body #kiPremiumNavbar .dropdown-menu li > a:hover,
html body #kiPremiumNavbar .dropdown-menu li > a:focus,
html body #kiPremiumNavbar .more-dropdown-menu li > a:hover,
html body #kiPremiumNavbar .more-dropdown-menu li > a:focus {
    background: var(--ki-nav-hover) !important;
    color: var(--ki-nav-text) !important;
}

/* Dropdown icons */
html body #kiPremiumNavbar .dropdown-item i,
html body #kiPremiumNavbar .dropdown-item svg,
html body #kiPremiumNavbar .dropdown-menu li > a i,
html body #kiPremiumNavbar .dropdown-menu li > a svg {
    width: 17px !important;
    height: 17px !important;
    min-width: 17px !important;

    color: currentColor !important;
    stroke: currentColor !important;
}

/* Divider */
html body #kiPremiumNavbar .dropdown-divider {
    margin: 7px 4px !important;
    border-color: var(--ki-nav-border) !important;
    opacity: 1 !important;
}

/* Remove focus decoration */
html body #kiPremiumNavbar a,
html body #kiPremiumNavbar button {
    outline: none !important;
    text-decoration: none !important;
    -webkit-tap-highlight-color: transparent !important;
}

html body #kiPremiumNavbar a:focus,
html body #kiPremiumNavbar button:focus {
    outline: none !important;
    box-shadow: none !important;
}

/* Notification toast container */
html body #notification-container {
    position: fixed !important;
    right: 22px !important;
    bottom: 22px !important;

    display: flex !important;
    flex-direction: column !important;
    gap: 10px !important;

    width: 360px !important;
    max-width: calc(100vw - 32px) !important;

    z-index: 9999 !important;
}

html body .in-app-notification {
    width: 100% !important;
    max-width: 100% !important;

    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 12px !important;

    padding: 14px !important;

    background: #ffffff !important;
    border: 1px solid var(--ki-nav-border) !important;
    border-radius: 18px !important;

    box-shadow: var(--ki-menu-shadow) !important;

    cursor: pointer !important;
    animation: kiSlideInRight 0.24s ease both !important;
}

html body .notification-content {
    display: flex !important;
    align-items: flex-start !important;
    gap: 12px !important;
    min-width: 0 !important;
}

html body .notification-avatar {
    width: 38px !important;
    height: 38px !important;
    min-width: 38px !important;

    border-radius: 999px !important;
    object-fit: cover !important;
}

html body .notification-content strong {
    display: block !important;

    color: #161a2e !important;

    font-size: 14px !important;
    font-weight: 700 !important;
    line-height: 1.25 !important;
}

html body .notification-content p {
    margin: 4px 0 0 !important;

    color: var(--ki-nav-muted) !important;

    font-size: 13px !important;
    line-height: 1.35 !important;
}

html body .notification-close {
    width: 28px !important;
    height: 28px !important;
    min-width: 28px !important;

    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;

    padding: 0 !important;

    border: 0 !important;
    border-radius: 999px !important;

    background: var(--ki-nav-hover) !important;
    color: var(--ki-nav-muted) !important;

    font-size: 18px !important;
    line-height: 1 !important;

    cursor: pointer !important;
}

html body .notification-close:hover {
    background: var(--ki-nav-active) !important;
    color: var(--ki-nav-blue) !important;
}

/* Animations */
@keyframes kiSlideInRight {
    from {
        transform: translateX(120%) !important;
        opacity: 0 !important;
    }
    to {
        transform: translateX(0) !important;
        opacity: 1 !important;
    }
}

html body #kiPremiumNavbar .pulse {
    animation: kiPulse 0.6s cubic-bezier(0.4, 0, 0.6, 1) !important;
}

@keyframes kiPulse {
    0% {
        transform: scale(1) !important;
    }
    50% {
        transform: scale(1.18) !important;
    }
    100% {
        transform: scale(1) !important;
    }
}

/* =========================================================
   RESPONSIVE TABLET
========================================================= */
@media (max-width: 991.98px) {
    html body {
        --ki-topbar-height: 58px !important;
    }

    html body #kiPremiumNavbar.navbar-custom,
    html body #default-navbar.ki-premium-navbar,
    html body #kiPremiumNavbar {
        left: 0 !important;
        width: 100% !important;

        min-height: var(--ki-topbar-height) !important;
        height: var(--ki-topbar-height) !important;

        padding: 0 12px !important;
    }

    html body #kiPremiumNavbar .container-fluid {
        min-height: var(--ki-topbar-height) !important;
        height: var(--ki-topbar-height) !important;
        gap: 8px !important;
        flex-wrap: nowrap !important;
    }

    html body #kiPremiumNavbar .ki-mobile-sidebar-btn {
        display: inline-flex !important;
        width: 38px !important;
        height: 38px !important;
        min-width: 38px !important;
    }

    html body #kiPremiumNavbar .navbar-collapse,
    html body #kiPremiumNavbar .navbar-collapse.collapse,
    html body #kiPremiumNavbar .navbar-collapse.collapse:not(.show),
    html body #kiPremiumNavbar .navbar-collapse.show {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;

        flex: 1 1 auto !important;
        min-width: 0 !important;

        height: var(--ki-topbar-height) !important;

        margin: 0 !important;
        padding: 0 !important;

        background: transparent !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
    }

    html body #kiPremiumNavbar .ki-navbar-left {
        height: var(--ki-topbar-height) !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        max-width: none !important;
    }

    html body #kiPremiumNavbar .ki-navbar-right {
        height: var(--ki-topbar-height) !important;
        flex: 0 0 auto !important;
        min-width: max-content !important;
    }

    html body #kiPremiumNavbar .ki-navbar-list,
    html body #kiPremiumNavbar .navbar-nav {
        height: var(--ki-topbar-height) !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        gap: 4px !important;
    }

    html body #kiPremiumNavbar .global-search-btn-wrapper {
        max-width: none !important;
        min-width: 0 !important;
    }

    html body #kiPremiumNavbar #global-search-btn,
    html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link {
        height: 38px !important;
        min-height: 38px !important;
        padding: 0 13px !important;
        gap: 9px !important;
    }

    html body #kiPremiumNavbar .navbar-nav .nav-link,
    html body #kiPremiumNavbar .language-selector-btn,
    html body #kiPremiumNavbar .more-dropdown-btn,
    html body #kiPremiumNavbar .notification-bell-link,
    html body #kiPremiumNavbar #user-dropdown {
        width: 38px !important;
        height: 38px !important;
        min-width: 38px !important;
        padding: 0 !important;
    }

    html body #kiPremiumNavbar #user-dropdown {
        padding: 2px !important;
    }

    html body #kiPremiumNavbar #user-dropdown .avatar-xs {
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
    }

    html body #kiPremiumNavbar .selected-language-text {
        display: none !important;
    }

    html body #kiPremiumNavbar .language-selector-btn::after {
        display: none !important;
    }
}

/* =========================================================
   RESPONSIVE MOBILE
========================================================= */
@media (max-width: 575.98px) {
    html body {
        --ki-topbar-height: 56px !important;
    }

    html body #kiPremiumNavbar.navbar-custom,
    html body #default-navbar.ki-premium-navbar,
    html body #kiPremiumNavbar {
        min-height: var(--ki-topbar-height) !important;
        height: var(--ki-topbar-height) !important;

        padding: 0 8px !important;
    }

    html body #kiPremiumNavbar .container-fluid {
        min-height: var(--ki-topbar-height) !important;
        height: var(--ki-topbar-height) !important;
        gap: 6px !important;
    }

    html body #kiPremiumNavbar .ki-mobile-sidebar-btn {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
    }

    html body #kiPremiumNavbar .navbar-collapse,
    html body #kiPremiumNavbar .navbar-collapse.collapse,
    html body #kiPremiumNavbar .navbar-collapse.collapse:not(.show),
    html body #kiPremiumNavbar .navbar-collapse.show {
        height: var(--ki-topbar-height) !important;
    }

    html body #kiPremiumNavbar .ki-navbar-left,
    html body #kiPremiumNavbar .ki-navbar-right,
    html body #kiPremiumNavbar .ki-navbar-list,
    html body #kiPremiumNavbar .navbar-nav {
        height: var(--ki-topbar-height) !important;
    }

    html body #kiPremiumNavbar .ki-navbar-list,
    html body #kiPremiumNavbar .navbar-nav {
        gap: 2px !important;
    }

    html body #kiPremiumNavbar #global-search-btn,
    html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link {
        height: 36px !important;
        min-height: 36px !important;
        padding: 0 11px !important;
        gap: 8px !important;
    }

    html body #kiPremiumNavbar .search-text {
        font-size: 13px !important;
    }

    html body #kiPremiumNavbar .navbar-nav .nav-link,
    html body #kiPremiumNavbar .language-selector-btn,
    html body #kiPremiumNavbar .more-dropdown-btn,
    html body #kiPremiumNavbar .notification-bell-link,
    html body #kiPremiumNavbar #user-dropdown {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
    }

    html body #kiPremiumNavbar #user-dropdown .avatar-xs {
        width: 30px !important;
        height: 30px !important;
        min-width: 30px !important;
    }

    html body #kiPremiumNavbar .navbar-nav .nav-link i,
    html body #kiPremiumNavbar .navbar-nav .nav-link svg,
    html body #kiPremiumNavbar .language-selector-btn i,
    html body #kiPremiumNavbar .language-selector-btn svg,
    html body #kiPremiumNavbar .more-dropdown-btn i,
    html body #kiPremiumNavbar .more-dropdown-btn svg,
    html body #kiPremiumNavbar .notification-bell-svg {
        width: 17px !important;
        height: 17px !important;
        min-width: 17px !important;
    }

    html body #kiPremiumNavbar .dropdown-menu,
    html body #kiPremiumNavbar .more-dropdown-menu,
    html body #kiPremiumNavbar .language-dropdown {
        position: absolute !important;
        right: 0 !important;
        left: auto !important;

        min-width: 210px !important;
        max-width: calc(100vw - 18px) !important;

        margin-top: 8px !important;
        border-radius: 14px !important;
    }

    html body #notification-container {
        right: 12px !important;
        bottom: 12px !important;
        width: calc(100vw - 24px) !important;
        max-width: calc(100vw - 24px) !important;
    }

    html body .in-app-notification {
        border-radius: 16px !important;
    }
}

/* =========================================================
   EXTRA SMALL MOBILE
========================================================= */
@media (max-width: 420px) {
    html body #kiPremiumNavbar {
        padding: 0 6px !important;
    }

    html body #kiPremiumNavbar .container-fluid {
        gap: 4px !important;
    }

    html body #kiPremiumNavbar .ki-mobile-sidebar-btn {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
    }

    html body #kiPremiumNavbar #global-search-btn,
    html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link {
        width: 38px !important;
        min-width: 38px !important;
        max-width: 38px !important;

        justify-content: center !important;
        padding: 0 !important;
    }

    html body #kiPremiumNavbar .search-text {
        display: none !important;
    }

    html body #kiPremiumNavbar .navbar-nav .nav-link,
    html body #kiPremiumNavbar .language-selector-btn,
    html body #kiPremiumNavbar .more-dropdown-btn,
    html body #kiPremiumNavbar .notification-bell-link,
    html body #kiPremiumNavbar #user-dropdown {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
    }

    html body #kiPremiumNavbar #user-dropdown .avatar-xs {
        width: 28px !important;
        height: 28px !important;
        min-width: 28px !important;
    }

    html body #kiPremiumNavbar #unread-message-count,
    html body #kiPremiumNavbar .notification-bell-badge {
        top: -2px !important;
        right: -2px !important;

        min-width: 15px !important;
        height: 15px !important;

        font-size: 8px !important;
        border-width: 2px !important;
    }
}
/* =========================================================
   KI TOPBAR RESPONSIVE FIX: 575px to 995px
   Fix search, bell gap, profile dropdown, more dropdown
   Add at VERY BOTTOM of navbar CSS
========================================================= */

@media (min-width: 575px) and (max-width: 995px) {
    html body {
        --ki-topbar-height: 58px !important;
    }

    html body #kiPremiumNavbar.navbar-custom,
    html body #default-navbar.ki-premium-navbar,
    html body #kiPremiumNavbar {
        left: 0 !important;
        width: 100% !important;

        min-height: var(--ki-topbar-height) !important;
        height: var(--ki-topbar-height) !important;

        padding: 0 10px !important;

        overflow: visible !important;
        z-index: 99980 !important;
    }

    html body #kiPremiumNavbar .container-fluid {
        width: 100% !important;
        max-width: 100% !important;

        height: var(--ki-topbar-height) !important;
        min-height: var(--ki-topbar-height) !important;

        display: flex !important;
        align-items: center !important;
        justify-content: flex-start !important;

        gap: 8px !important;

        padding: 0 !important;
        margin: 0 !important;

        flex-wrap: nowrap !important;
        overflow: visible !important;
    }

    html body #kiPremiumNavbar .navbar-collapse,
    html body #kiPremiumNavbar .navbar-collapse.collapse,
    html body #kiPremiumNavbar .navbar-collapse.collapse:not(.show),
    html body #kiPremiumNavbar .navbar-collapse.show {
        width: auto !important;
        min-width: 0 !important;
        flex: 1 1 auto !important;

        height: var(--ki-topbar-height) !important;
        min-height: var(--ki-topbar-height) !important;

        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;

        padding: 0 !important;
        margin: 0 !important;

        background: transparent !important;
        border: 0 !important;
        box-shadow: none !important;

        overflow: visible !important;
        visibility: visible !important;
        opacity: 1 !important;
    }

    html body #kiPremiumNavbar .ki-navbar-left {
        height: var(--ki-topbar-height) !important;

        flex: 1 1 auto !important;
        min-width: 0 !important;
        max-width: none !important;

        display: flex !important;
        align-items: center !important;

        overflow: hidden !important;
    }

    html body #kiPremiumNavbar .ki-navbar-right {
        height: var(--ki-topbar-height) !important;

        flex: 0 0 auto !important;
        min-width: max-content !important;

        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;

        margin-left: 6px !important;

        overflow: visible !important;
    }

    html body #kiPremiumNavbar .ki-navbar-list,
    html body #kiPremiumNavbar .navbar-nav {
        height: var(--ki-topbar-height) !important;

        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: flex-end !important;

        flex-wrap: nowrap !important;

        gap: 3px !important;

        margin: 0 !important;
        padding: 0 !important;

        overflow: visible !important;
    }

    html body #kiPremiumNavbar .nav-item {
        margin: 0 !important;
        padding: 0 !important;

        display: flex !important;
        align-items: center !important;
        justify-content: center !important;

        position: relative !important;

        overflow: visible !important;
    }

    /* Search should shrink properly instead of pushing icons */
    html body #kiPremiumNavbar .global-search-btn-wrapper {
        width: 100% !important;
        max-width: none !important;
        min-width: 0 !important;

        flex: 1 1 auto !important;

        display: flex !important;
        align-items: center !important;

        overflow: hidden !important;
    }

    html body #kiPremiumNavbar #global-search-btn,
    html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;

        height: 38px !important;
        min-height: 38px !important;

        padding: 0 12px !important;
        gap: 8px !important;

        border-radius: 8px !important;

        overflow: hidden !important;
    }

    html body #kiPremiumNavbar .search-text {
        display: block !important;

        min-width: 0 !important;
        max-width: 100% !important;

        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;

        font-size: 13px !important;
    }

    html body #kiPremiumNavbar #global-search-btn i,
    html body #kiPremiumNavbar #global-search-btn svg,
    html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link i,
    html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link svg {
        width: 17px !important;
        height: 17px !important;
        min-width: 17px !important;
    }

    /* Compact topbar buttons */
    html body #kiPremiumNavbar .navbar-nav .nav-link,
    html body #kiPremiumNavbar .language-selector-btn,
    html body #kiPremiumNavbar .more-dropdown-btn,
    html body #kiPremiumNavbar .notification-bell-link,
    html body #kiPremiumNavbar #user-dropdown {
        width: 38px !important;
        height: 38px !important;
        min-width: 38px !important;
        max-width: 38px !important;

        padding: 0 !important;
        margin: 0 !important;

        border-radius: 999px !important;

        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;

        overflow: visible !important;
    }

    /* Reduce bell/profile/more spacing */
    html body #kiPremiumNavbar .notification-bell {
        margin: 0 !important;
        padding: 0 !important;
    }

    html body #kiPremiumNavbar .more-dropdown-wrapper {
        margin: 0 !important;
        padding: 0 !important;
    }

    /* Avatar compact */
    html body #kiPremiumNavbar #user-dropdown {
        padding: 2px !important;
    }

    html body #kiPremiumNavbar #user-dropdown .avatar-xs {
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;

        margin: 0 !important;
        padding: 0 !important;
    }

    html body #kiPremiumNavbar #user-dropdown .avatar-xs img {
        width: 100% !important;
        height: 100% !important;

        object-fit: cover !important;
        border-radius: 999px !important;
    }

    /* Hide language text in this width range to save space */
    html body #kiPremiumNavbar .selected-language-text {
        display: none !important;
    }

    html body #kiPremiumNavbar .language-selector-btn::after {
        display: none !important;
    }

    /* Icon sizing */
    html body #kiPremiumNavbar .navbar-nav .nav-link i,
    html body #kiPremiumNavbar .navbar-nav .nav-link svg,
    html body #kiPremiumNavbar .language-selector-btn i,
    html body #kiPremiumNavbar .language-selector-btn svg,
    html body #kiPremiumNavbar .more-dropdown-btn i,
    html body #kiPremiumNavbar .more-dropdown-btn svg,
    html body #kiPremiumNavbar .notification-bell-svg {
        width: 17px !important;
        height: 17px !important;
        min-width: 17px !important;

        margin: 0 !important;
    }

    /* Badge position */
    html body #kiPremiumNavbar #unread-message-count,
    html body #kiPremiumNavbar .notification-bell-badge {
        top: -3px !important;
        right: -3px !important;

        min-width: 16px !important;
        height: 16px !important;

        padding: 0 5px !important;

        font-size: 8px !important;
        border-width: 2px !important;
    }

    /* Dropdowns should not get clipped */
    html body #kiPremiumNavbar .dropdown,
    html body #kiPremiumNavbar .dropdown-menu,
    html body #kiPremiumNavbar .more-dropdown-menu,
    html body #kiPremiumNavbar .language-dropdown {
        overflow: visible !important;
    }

    html body #kiPremiumNavbar .dropdown-menu,
    html body #kiPremiumNavbar .more-dropdown-menu,
    html body #kiPremiumNavbar .language-dropdown {
        position: absolute !important;

        top: 100% !important;
        right: 0 !important;
        left: auto !important;

        min-width: 220px !important;
        max-width: calc(100vw - 20px) !important;

        margin-top: 8px !important;
        padding: 8px !important;

        border-radius: 14px !important;

        z-index: 100000 !important;

        transform: none !important;
    }

    /* Profile dropdown special fix */
    html body #kiPremiumNavbar #user-dropdown + .dropdown-menu,
    html body #kiPremiumNavbar li.dropdown > #user-dropdown ~ .dropdown-menu {
        right: 0 !important;
        left: auto !important;

        min-width: 220px !important;
        max-width: calc(100vw - 20px) !important;
    }

    /* More dropdown special fix */
    html body #kiPremiumNavbar .more-dropdown-wrapper .dropdown-menu,
    html body #kiPremiumNavbar .more-dropdown-wrapper .more-dropdown-menu {
        right: 0 !important;
        left: auto !important;

        min-width: 220px !important;
        max-width: calc(100vw - 20px) !important;
    }

    /* Mobile/sidebar button compact */
    html body #kiPremiumNavbar .ki-mobile-sidebar-btn,
    html body .ki-mobile-sidebar-btn {
        width: 38px !important;
        height: 38px !important;
        min-width: 38px !important;
        max-width: 38px !important;

        margin: 0 !important;
        padding: 0 !important;

        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;

        flex: 0 0 38px !important;
    }
}

/* =========================================================
   EXTRA FIX: 900px to 995px desktop-edge range
   Bootstrap lg begins around 992px, so this prevents overflow
========================================================= */

@media (min-width: 900px) and (max-width: 995px) {
    html body #kiPremiumNavbar .global-search-btn-wrapper {
        max-width: 520px !important;
    }

    html body #kiPremiumNavbar .ki-navbar-list,
    html body #kiPremiumNavbar .navbar-nav {
        gap: 4px !important;
    }
}

/* =========================================================
   EXTRA FIX: 575px to 700px
   Keep search usable but prevent icon overflow
========================================================= */

@media (min-width: 575px) and (max-width: 700px) {
    html body #kiPremiumNavbar {
        padding: 0 8px !important;
    }

    html body #kiPremiumNavbar .container-fluid {
        gap: 5px !important;
    }

    html body #kiPremiumNavbar .ki-navbar-right {
        margin-left: 4px !important;
    }

    html body #kiPremiumNavbar .ki-navbar-list,
    html body #kiPremiumNavbar .navbar-nav {
        gap: 1px !important;
    }

    html body #kiPremiumNavbar #global-search-btn,
    html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link {
        height: 36px !important;
        min-height: 36px !important;
        padding: 0 10px !important;
    }

    html body #kiPremiumNavbar .navbar-nav .nav-link,
    html body #kiPremiumNavbar .language-selector-btn,
    html body #kiPremiumNavbar .more-dropdown-btn,
    html body #kiPremiumNavbar .notification-bell-link,
    html body #kiPremiumNavbar #user-dropdown,
    html body #kiPremiumNavbar .ki-mobile-sidebar-btn,
    html body .ki-mobile-sidebar-btn {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        max-width: 36px !important;
    }

    html body #kiPremiumNavbar #user-dropdown .avatar-xs {
        width: 30px !important;
        height: 30px !important;
        min-width: 30px !important;
    }
}

/* =========================================================
   ULTRA-SMALL SCREENS (320px+)
========================================================= */
@media (max-width: 359.98px) {
    html body {
        --ki-topbar-height: 50px !important;
    }

    html body #kiPremiumNavbar.navbar-custom,
    html body #default-navbar.ki-premium-navbar,
    html body #kiPremiumNavbar {
        padding: 0 6px !important;
    }

    html body #kiPremiumNavbar .container-fluid {
        gap: 4px !important;
    }

    html body #kiPremiumNavbar .ki-mobile-sidebar-btn,
    html body #kiPremiumNavbar .navbar-nav .nav-link,
    html body #kiPremiumNavbar .language-selector-btn,
    html body #kiPremiumNavbar .more-dropdown-btn,
    html body #kiPremiumNavbar .notification-bell-link,
    html body #kiPremiumNavbar #user-dropdown {
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
    }

    html body #kiPremiumNavbar #global-search-btn,
    html body #kiPremiumNavbar .global-search-btn-wrapper .nav-link {
        width: 32px !important;
        min-width: 32px !important;
        max-width: 32px !important;
        height: 32px !important;
        min-height: 32px !important;
        padding: 0 !important;
        justify-content: center !important;
    }

    html body #kiPremiumNavbar .search-text {
        display: none !important;
    }

    html body #kiPremiumNavbar #user-dropdown .avatar-xs {
        width: 26px !important;
        height: 26px !important;
        min-width: 26px !important;
    }
}

@media (min-width: 1600px) {
    html body #kiPremiumNavbar .ki-navbar-left {
        max-width: 760px !important;
    }
}
</style>
<nav class="navbar navbar-expand-lg navbar-light navbar-custom fixed-top ki-premium-navbar" role="navigation" id="kiPremiumNavbar">
    <div class="container-fluid">

        <button class="ki-mobile-sidebar-btn" type="button" aria-label="Open sidebar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 6h16"></path>
                <path d="M4 12h16"></path>
                <path d="M4 18h16"></path>
            </svg>
        </button>

        

        <div class="collapse navbar-collapse" id="kiNavbarNav">

            <div class="ki-navbar-left">
                <?php if ($login_user->user_type == "User") { ?>
                    <div class="global-search-btn-wrapper">
                        <?php
                        echo modal_anchor(
                            get_uri("search/search_modal_form"),
                            '<i data-feather="search" class="icon"></i><span class="search-text">Search projects, tasks, clients...</span>',
                            array(
                                "class" => "nav-link",
                                "data-modal-title" => app_lang('search') . ' (/)',
                                "data-post-hide-header" => true,
                                "id" => "global-search-btn"
                            )
                        );
                        ?>
                    </div>
                <?php } ?>
            </div>

            <div class="ki-navbar-right">
                <ul class="navbar-nav ki-navbar-list">

                    <li class="nav-item notification-bell">
                        <a href="<?php echo site_url('messages'); ?>" class="notification-bell-link" aria-label="Messages">
                            <svg class="notification-bell-svg" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>

                            <span class="notification-bell-badge" id="unread-message-count">0</span>
                        </a>
                    </li>

                    <?php
                    if (!in_array("quick_add", $hidden_topbar_menus)) {
                        echo view("settings/topbar_parts/quick_add");
                    }
                    ?>

                    <?php
                    if (
                        !in_array("language", $hidden_topbar_menus) &&
                        (
                            ($login_user->user_type == "User" && !get_setting("disable_language_selector_for_team_members")) ||
                            ($login_user->user_type == "client" && !get_setting("disable_language_selector_for_clients"))
                        )
                    ) {
                        $user_language = get_setting("user_" . $login_user->id . "_personal_language");
                        $system_language = get_setting("language");
                        $current_lang = $user_language ? ucfirst($user_language) : ucfirst($system_language);
                        ?>
                        <li class="nav-item dropdown language-selector-wrapper">
                            <?php
                            echo js_anchor(
                                '<i data-feather="globe" class="icon"></i><span class="selected-language-text">' . $current_lang . '</span>',
                                array(
                                    "id" => "personal-language-icon",
                                    "class" => "nav-link dropdown-toggle language-selector-btn",
                                    "data-bs-toggle" => "dropdown"
                                )
                            );
                            ?>

                            <ul class="dropdown-menu dropdown-menu-end language-dropdown">
                                <?php
                                foreach (get_language_list() as $language) {
                                    $language_status = "";
                                    $language_text = $language;

                                    if ($user_language == strtolower($language) || (!$user_language && $system_language == strtolower($language))) {
                                        $language_status = "<span class='float-end checkbox-checked m0'></span>";
                                        $language_text = "<strong>" . $language . "</strong>";
                                    }

                                    echo "<li>";

                                    if ($login_user->user_type == "User") {
                                        echo ajax_anchor(
                                            get_uri("team_members/save_personal_language/$language"),
                                            $language_text . $language_status,
                                            array("class" => "dropdown-item clearfix", "data-reload-on-success" => "1")
                                        );
                                    } else {
                                        echo ajax_anchor(
                                            get_uri("clients/save_personal_language/$language"),
                                            $language_text . $language_status,
                                            array("class" => "dropdown-item clearfix", "data-reload-on-success" => "1")
                                        );
                                    }

                                    echo "</li>";
                                }
                                ?>
                            </ul>
                        </li>
                    <?php } ?>

                    <li class="nav-item dropdown">
                        <a id="user-dropdown" href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-label="User menu">
                            <span class="avatar-xs avatar me-1">
                                <img alt="Profile" src="<?php echo get_avatar($login_user->image); ?>">
                            </span>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($login_user->user_type == "Brand") { ?>
                                <li><?php echo get_client_contact_profile_link($login_user->id . '/general', "<i data-feather='user' class='icon-16 me-2'></i>" . app_lang('my_profile'), array("class" => "dropdown-item")); ?></li>
                                <li><?php echo get_client_contact_profile_link($login_user->id . '/account', "<i data-feather='key' class='icon-16 me-2'></i>" . app_lang('change_password'), array("class" => "dropdown-item")); ?></li>
                                <li><?php echo get_client_contact_profile_link($login_user->id . '/my_preferences', "<i data-feather='settings' class='icon-16 me-2'></i>" . app_lang('my_preferences'), array("class" => "dropdown-item")); ?></li>
                            <?php } else { ?>
                                <li><?php echo get_team_member_profile_link($login_user->id . '/general', "<i data-feather='user' class='icon-16 me-2'></i>" . app_lang('my_profile'), array("class" => "dropdown-item")); ?></li>
                                <li><?php echo get_team_member_profile_link($login_user->id . '/account', "<i data-feather='key' class='icon-16 me-2'></i>" . app_lang('change_password'), array("class" => "dropdown-item")); ?></li>
                                <li><?php echo get_team_member_profile_link($login_user->id . '/my_preferences', "<i data-feather='settings' class='icon-16 me-2'></i>" . app_lang('my_preferences'), array("class" => "dropdown-item")); ?></li>
                            <?php } ?>

                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a href="<?php echo_uri('signin/sign_out'); ?>" class="dropdown-item">
                                    <i data-feather="log-out" class="icon-16 me-2"></i>
                                    <?php echo app_lang('sign_out'); ?>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown more-dropdown-wrapper">
                        <button class="btn more-dropdown-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More">
                            <i data-feather="more-vertical"></i>
                            <span>More</span>
                        </button>

                        <ul class="dropdown-menu dropdown-menu-end more-dropdown-menu">
                            <?php
                            if (!in_array("to_do", $hidden_topbar_menus)) {
                                echo view("todo/topbar_icon");
                            }

                            if (!in_array("favorite_projects", $hidden_topbar_menus) && !(get_setting("disable_access_favorite_project_option_for_clients") && $login_user->user_type == "client")) {
                                echo view("projects/star/topbar_icon");
                            }

                            if (!in_array("favorite_clients", $hidden_topbar_menus)) {
                                echo view("clients/star/topbar_icon");
                            }

                            if (!in_array("dashboard_customization", $hidden_topbar_menus) && (get_setting("disable_new_dashboard_icon") != 1)) {
                                echo view("dashboards/list/topbar_icon");
                            }

                            if (has_my_open_timers()) {
                                echo view("projects/open_timers_topbar_icon");
                            }
                            ?>
                        </ul>
                    </li>

                </ul>
            </div>

        </div>
    </div>
</nav>

<script type="text/javascript">
$(document).ready(function () {
    var body = document.body;

    if (document.getElementById("kiPremiumSidebar")) {
        body.classList.add("ki-has-premium-sidebar");
    }

    $(document)
        .off("click.kiNavbarSidebar")
        .on("click.kiNavbarSidebar", ".ki-mobile-sidebar-btn", function (e) {
            e.preventDefault();

            if (window.innerWidth <= 991) {
                $("body").toggleClass("ki-sidebar-open");
            } else {
                $("body").toggleClass("ki-sidebar-collapsed").removeClass("ki-sidebar-open");
            }
        });

    if (window.feather && typeof window.feather.replace === "function") {
        window.feather.replace();
    }

    if (window.lucide && typeof window.lucide.createIcons === "function") {
        window.lucide.createIcons();
    }

    function playNotificationSound() {
        var audio = new Audio('<?php echo base_url("assets/sounds/notification.mp3"); ?>');
        audio.play().catch(function (e) {
            console.log("Audio play failed:", e);
        });
    }

    function showDesktopNotification(data) {
        if (!("Notification" in window)) {
            return;
        }

        var notification = new Notification("New message from " + data.sender_name, {
            body: data.message.substring(0, 100) + (data.message.length > 100 ? "..." : ""),
            icon: data.sender_avatar || '<?php echo base_url("assets/images/default-user.png"); ?>'
        });

        notification.onclick = function () {
            window.focus();
            window.location.href = "<?php echo site_url('messages'); ?>";
        };
    }

    function showInAppNotification(data) {
        var notification = document.createElement("div");
        notification.className = "in-app-notification";

        notification.innerHTML =
            '<div class="notification-content">' +
                '<img src="' + (data.sender_avatar || '<?php echo base_url("assets/images/default-user.png"); ?>') + '" class="notification-avatar" alt="Avatar">' +
                '<div>' +
                    '<strong>New message from ' + data.sender_name + '</strong>' +
                    '<p>' + data.message.substring(0, 50) + (data.message.length > 50 ? "..." : "") + '</p>' +
                '</div>' +
            '</div>' +
            '<button class="notification-close" type="button">&times;</button>';

        notification.addEventListener("click", function () {
            window.location.href = "<?php echo site_url('messages'); ?>";
        });

        notification.querySelector(".notification-close").addEventListener("click", function (e) {
            e.stopPropagation();
            notification.remove();
        });

        var container = document.getElementById("notification-container");

        if (!container) {
            container = document.createElement("div");
            container.id = "notification-container";
            document.body.appendChild(container);
        }

        if (container.firstChild) {
            container.insertBefore(notification, container.firstChild);
        } else {
            container.appendChild(notification);
        }

        setTimeout(function () {
            notification.remove();
        }, 5000);
    }

    function updateUnreadMessageCount() {
        $.ajax({
            url: '<?php echo site_url("messages/get_unread_count"); ?>',
            type: "GET",
            dataType: "json",
            success: function (data) {
                var badge = document.getElementById("unread-message-count");
                var count = parseInt(data.unread_count || 0, 10);

                if (!badge) {
                    return;
                }

                badge.textContent = count;

                if (count > 0) {
                    badge.style.display = "flex";
                    badge.classList.add("pulse");

                    setTimeout(function () {
                        badge.classList.remove("pulse");
                    }, 1000);
                } else {
                    badge.style.display = "none";
                }
            },
            error: function (error) {
                console.error("Error fetching unread count:", error);
            }
        });
    }

    function handleNewMessageNotification(data) {
        playNotificationSound();
        updateUnreadMessageCount();

        if (Notification.permission === "granted") {
            showDesktopNotification(data);
        } else if (Notification.permission !== "denied") {
            Notification.requestPermission().then(function (permission) {
                if (permission === "granted") {
                    showDesktopNotification(data);
                }
            });
        }

        showInAppNotification(data);
    }

    if (
        <?php echo (get_setting("enable_push_notification") && get_setting("enable_chat_via_pusher")) ? 'true' : 'false'; ?> &&
        window.Pusher
    ) {
        var pusher = new Pusher('<?php echo get_setting("pusher_app_key"); ?>', {
            cluster: '<?php echo get_setting("pusher_cluster"); ?>',
            encrypted: true
        });

        var channel = pusher.subscribe('private-user-channel-<?php echo $login_user->id; ?>');

        channel.bind("new-message", function (data) {
            handleNewMessageNotification(data);
        });
    }

    updateUnreadMessageCount();
    setInterval(updateUnreadMessageCount, 30000);

    var messageOptions = {},
        notificationOptions = {},
        messageIcon = "#message-notification-icon",
        notificationIcon = "#web-notification-icon";

    messageOptions.notificationUrl = "<?php echo_uri('messages/get_notifications'); ?>";
    messageOptions.notificationStatusUpdateUrl = "<?php echo_uri('messages/update_notification_checking_status'); ?>";
    messageOptions.checkNotificationAfterEvery = "<?php echo get_setting('check_notification_after_every'); ?>";
    messageOptions.icon = "mail";
    messageOptions.notificationSelector = $(messageIcon);
    messageOptions.isMessageNotification = true;

    if (typeof checkNotifications === "function") {
        checkNotifications(messageOptions);
    }

    window.updateLastMessageCheckingStatus = function () {
        if (typeof checkNotifications === "function") {
            checkNotifications(messageOptions, true);
        }
    };

    $("body").on("show.bs.dropdown", messageIcon, function () {
        if (typeof checkNotifications === "function") {
            checkNotifications(messageOptions, true);
        }
    });

    notificationOptions.notificationUrl = "<?php echo_uri('notifications/count_notifications'); ?>";
    notificationOptions.notificationStatusUpdateUrl = "<?php echo_uri('notifications/update_notification_checking_status'); ?>";
    notificationOptions.checkNotificationAfterEvery = "<?php echo get_setting('check_notification_after_every'); ?>";
    notificationOptions.icon = "bell";
    notificationOptions.notificationSelector = $(notificationIcon);
    notificationOptions.notificationType = "web";
    notificationOptions.pushNotification = "<?php echo get_setting("enable_push_notification") && $login_user->enable_web_notification && !get_setting('user_' . $login_user->id . '_disable_push_notification') ? true : false ?>";

    if (typeof checkNotifications === "function") {
        checkNotifications(notificationOptions);
    }

    if (typeof isMobile === "function" && isMobile()) {
        notificationOptions.notificationUrlForMobile = "<?php echo_uri('notifications/get_notifications'); ?>";

        if (typeof checkNotifications === "function") {
            checkNotifications(notificationOptions);
        }
    }

    $("body").on("show.bs.dropdown", notificationIcon, function () {
        notificationOptions.notificationUrl = "<?php echo_uri('notifications/get_notifications'); ?>";

        if (typeof checkNotifications === "function") {
            checkNotifications(notificationOptions, true);
        }
    });

    $('[data-bs-toggle="tooltip"]').tooltip();
});

$(document).click(function (e) {
    if (!$(e.target).closest("#kiPremiumNavbar").length && typeof isMobile === "function" && isMobile()) {
        $("#kiNavbarNav").collapse("hide");
    }
});
</script>