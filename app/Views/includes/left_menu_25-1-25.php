<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <!-- Feather Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.28.0/feather.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/custom-style.css">
    <style>
        /* Add any inline styles for demonstration purposes */
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .sidebar {
            background-color: #ffffff; /* Light sidebar background */
            border-right: 1px solid #ddd;
            height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
            transition: all 0.3s;
        }
        .sidebar .sidebar-scroll {
            padding: 15px;
        }
        .sidebar .sidebar-menu .main {
            list-style: none;
            padding: 10px 0;
        }
        .sidebar .sidebar-menu a {
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 10px;
            color: #333;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        .sidebar .sidebar-menu a:hover {
            background-color: #f0f0f0;
        }
        .sidebar .sidebar-menu a.active {
            background-color: #007bff;
            color: #ffffff;
        }
        .sidebar .sidebar-menu a i {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <!-- Sidebar HTML -->
    <div class="sidebar sidebar-off">
        <?php
        $user = $login_user->id;
        $dashboard_link = get_uri("dashboard");
        $user_dashboard = get_setting("user_" . $user . "_dashboard");
        if ($user_dashboard) {
            $dashboard_link = get_uri("dashboard/view/" . $user_dashboard);
        }
        ?>
        <a class="sidebar-toggle-btn hide" href="#">
            <i data-feather="menu" class="icon mt-1 text-dark"></i>
        </a>

        <a class="sidebar-brand brand-logo" href="<?php echo $dashboard_link; ?>">
            <img class="dashboard-image" src="<?php echo get_logo_url(); ?>" alt="Dashboard Logo" />
        </a>
        <a class="sidebar-brand brand-logo-mini" href="<?php echo $dashboard_link; ?>">
            <img class="dashboard-image" src="<?php echo get_favicon_url(); ?>" alt="Dashboard Favicon" />
        </a>

        <div class="sidebar-scroll">
            <ul id="sidebar-menu" class="sidebar-menu">
                <?php
                if (!$is_preview) {
                    $sidebar_menu = get_active_menu($sidebar_menu);
                }

                foreach ($sidebar_menu as $main_menu) {
                    if ($main_menu['name'] == 'projects' || $main_menu['name'] == 'users') continue;

                    if (isset($main_menu["name"])) {
                        $submenu = get_array_value($main_menu, "submenu");
                        $expend_class = $submenu ? " expand " : "";
                        $active_class = isset($main_menu["is_active_menu"]) ? "active" : "";
                        $submenu_open_class = $expend_class && $active_class ? " open " : "";

                        $badge = get_array_value($main_menu, "badge");
                        $badge_class = get_array_value($main_menu, "badge_class");
                        $target = (isset($main_menu['is_custom_menu_item']) && isset($main_menu['open_in_new_tab']) && $main_menu['open_in_new_tab']) ? "target='_blank'" : "";
                        ?>
                        <li class="<?php echo $active_class . " " . $expend_class . " " . $submenu_open_class; ?> main">
                            <a <?php echo $target; ?> href="<?php echo isset($main_menu['is_custom_menu_item']) ? $main_menu['url'] : get_uri($main_menu['url']); ?>">
                                <i data-feather="<?php echo ($main_menu['class']); ?>" class="icon"></i>
                                <span class="menu-text <?php echo isset($main_menu['custom_class']) ? $main_menu['custom_class'] : ""; ?>">
                                    <?php
                                    if ($main_menu['name'] == 'items') echo 'Products';
                                    else echo isset($main_menu['is_custom_menu_item']) ? $main_menu['name'] : app_lang($main_menu['name']);
                                    ?>
                                </span>
                                <?php
                                if ($badge) {
                                    echo "<span class='badge rounded-pill $badge_class'>$badge</span>";
                                }
                                ?>
                            </a>
                            <?php
                            if ($submenu) {
                                echo "<ul>";
                                foreach ($submenu as $s_menu) {
                                    if (isset($s_menu['name'])) {
                                        $sub_menu_target = (isset($s_menu['is_custom_menu_item']) && isset($s_menu['open_in_new_tab']) && $s_menu['open_in_new_tab']) ? "target='_blank'" : "";
                                        ?>
                                        <li>
                                            <a <?php echo $sub_menu_target; ?> href="<?php echo isset($s_menu['is_custom_menu_item']) ? $s_menu['url'] : get_uri($s_menu['url']); ?>">
                                                <i data-feather='minus' width='12'></i>
                                                <span><?php echo isset($s_menu['is_custom_menu_item']) ? $s_menu['name'] : app_lang($s_menu['name']); ?></span>
                                            </a>
                                        </li>
                                        <?php
                                    }
                                }
                                echo "</ul>";
                            }
                            ?>
                        </li>
                        <?php
                    }
                }
                ?>
            </ul>
        </div>
    </div><!-- sidebar menu end -->

    <!-- Main Content -->
    <div style="margin-left: 250px; padding: 20px;">
        <h1>Welcome to the Dashboard</h1>
        <p>Use the sidebar to navigate through the sections.</p>
    </div>

    <!-- Feather Icons JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.28.0/feather.min.js"></script>
    <script>
        feather.replace();
    </script>
</body>
</html>
