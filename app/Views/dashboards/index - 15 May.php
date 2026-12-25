<?php
// Fix the unread count function - define it if it doesn't exist
if (!function_exists('count_unread_message')) {
    function count_unread_message()
    {
        return 0;
    }
}

$user_id = $login_user->id;
session_start();
$_SESSION['user_id'] = $user_id;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Dashboard - Efactor</title>

    <!-- Stylesheets -->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/fontastic.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700">
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/grasp_mobile_progress_circle-1.0.0.min.css">
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.css">
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/style.default.css" id="theme-stylesheet">
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">

    <style>
        /* ===== MAIN LAYOUT - LEFT CONTENT & RIGHT NOTIFICATIONS ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        /* Dashboard Container */
        .dashboard-container {
            max-width: 1600px;
            margin: 0 auto;
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        /* LEFT SECTION - All Content */
        .left-content {
            flex: 2;
            min-width: 300px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 30px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
        }

        /* RIGHT SECTION - Notification Boxes */
        .right-notifications {
            flex: 1;
            min-width: 350px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 30px;
            padding: 25px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        /* Header Styles */
        .dashboard-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
        }

        .dashboard-header h1 {
            font-size: 28px;
            color: #333;
            margin-bottom: 20px;
        }

        .header-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .profile-btn,
        .visiting-card-btn {
            padding: 12px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }

        .profile-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .visiting-card-btn {
            background: linear-gradient(135deg, #ff7e5f, #feb47b);
            color: white;
            box-shadow: 0 5px 15px rgba(255, 126, 95, 0.4);
        }

        .profile-btn:hover,
        .visiting-card-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }



        .restaurant-btn {
            padding: 12px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;

            background: linear-gradient(135deg, #00b09b, #96c93d);
            color: white;
            box-shadow: 0 5px 15px rgba(0, 176, 155, 0.4);
        }

        .restaurant-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        /* Stats Cards Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff, #f8f9ff);
            border-radius: 20px;
            padding: 25px 20px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            cursor: pointer;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .stat-number {
            font-size: 2.8rem;
            font-weight: 800;
            color: #667eea;
            margin-bottom: 10px;
        }

        .stat-title {
            font-size: 1rem;
            color: #666;
            font-weight: 500;
        }





        /* Module Stats Row */
        .module-stats-row {
            display: flex;
            justify-content: space-around;
            gap: 20px;
            margin: 40px 0;
            flex-wrap: wrap;
        }

        .module-card {
            flex: 1;
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #f5f7ff, #ffffff);
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .module-circle {
            width: 120px;
            height: 120px;
            margin: 0 auto 15px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .module-number {
            font-size: 2rem;
            font-weight: 700;
            color: white;
        }

        .module-label {
            font-size: 0.9rem;
            font-weight: 600;
            color: #555;
        }

        /* Action Buttons Grid */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin: 40px 0;
        }

        .action-btn {
            background: white;
            border-radius: 15px;
            padding: 20px 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .action-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 10px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .action-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #333;
        }

        /* Video Section */
        .video-section {
            margin: 40px 0;
        }

        .video-title {
            font-size: 24px;
            text-align: center;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: bold;
        }

        .scroll-container {
            overflow-x: auto;
            white-space: nowrap;
            padding-bottom: 15px;
        }

        .video-row {
            display: inline-flex;
            gap: 20px;
        }

        .video-card {
            min-width: 300px;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        video {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .video-card-title {
            padding: 10px;
            text-align: center;
            font-weight: 500;
            font-size: 14px;
        }

        /* Download Section */
        .download-section {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            margin: 30px 0;
        }

        .download-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            min-width: 200px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .download-card h4 {
            margin-bottom: 10px;
            color: #333;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
        }

        /* ===== 3D NOTIFICATION BOXES ===== */
        .notification-header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
        }

        .notification-header h3 {
            font-size: 24px;
            color: #333;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .notif-badge {
            background: linear-gradient(135deg, #ff6b6b, #ff8e53);
            color: white;
            border-radius: 50px;
            padding: 4px 12px;
            font-size: 14px;
            margin-left: 10px;
        }

        #notification-window {
            max-height: 600px;
            overflow-y: auto;
            padding: 5px;
        }

        /* 3D Notification Card */
        .notification-item {
            background: white;
            border-radius: 20px;
            padding: 18px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.35s cubic-bezier(0.2, 0.9, 0.4, 1.1);
            border-left: 5px solid #667eea;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            transform-style: preserve-3d;
            animation: notificationSlideIn 0.5s ease-out;
        }

        .notification-item:hover {
            transform: translateY(-5px) translateX(5px) rotateX(2deg);
            box-shadow: 0 20px 30px rgba(102, 126, 234, 0.25);
            border-left-width: 6px;
        }

        /* New Notification Animation */
        .notification-item.new-notification {
            animation: notificationGlide 0.6s cubic-bezier(0.34, 1.2, 0.64, 1);
            background: linear-gradient(135deg, #ffffff, #f0f2ff);
            border-left-color: #ff7e5f;
            box-shadow: 0 12px 28px rgba(255, 126, 95, 0.3);
        }

        @keyframes notificationGlide {
            0% {
                transform: translateX(50px) scale(0.95);
                opacity: 0;
            }

            40% {
                transform: translateX(-8px) scale(1.01);
            }

            70% {
                transform: translateX(3px);
            }

            100% {
                transform: translateX(0) scale(1);
                opacity: 1;
            }
        }

        @keyframes notificationSlideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .notification-date {
            display: inline-block;
            background: linear-gradient(135deg, #eef2ff, #e0e8ff);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            color: #667eea;
            margin-bottom: 12px;
        }

        .user-list {
            margin-top: 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .user-item {
            background: #f5f7ff;
            border-radius: 20px;
            padding: 5px 12px;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }

        .user-item:hover {
            background: #e8edff;
            transform: translateY(-1px);
        }

        /* Scrollbar */
        #notification-window::-webkit-scrollbar {
            width: 8px;
        }

        #notification-window::-webkit-scrollbar-track {
            background: #f0f0f0;
            border-radius: 10px;
        }

        #notification-window::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 10px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-container {
                flex-direction: column;
            }

            .right-notifications {
                position: static;
                margin-top: 20px;
            }
        }

        @media (max-width: 768px) {
            .left-content {
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>

    <?php
    // Initialize variables with defaults
    $vendorCount = $vendorCount ?? 54;
    $appusers = $appusers ?? 2;
    $onlineproducts = $onlineproducts ?? 52;
    $offlineproducts = $offlineproducts ?? 48;
    $totalmodules = $totalmodules ?? 86;
    $totalusermodules = $totalusermodules ?? 54;
    $totaluseronlinemodules = $totaluseronlinemodules ?? 2;
    $totaluserofflinemodules = $totaluserofflinemodules ?? 52;
    $appusername = $appusername ?? 'prafulsshah@yahoo.com';
    $login_user = $login_user ?? (object)['is_admin' => true, 'id' => 1];
    ?>

    <div class="dashboard-container">
        <!-- LEFT SIDE - All Content -->
        <div class="left-content">
            <!-- Header -->
            <div class="dashboard-header">
                <h1>Welcome, <?php echo htmlspecialchars($appusername); ?></h1>
                <div class="header-buttons">

                    <!-- GRID -->
                    <a href="https://efactor.tech/efactor_visiting_profile.php?user_id=<?php echo urlencode($user_id); ?>" class="profile-btn">
                        <i class="fas fa-user-circle"></i> GRID
                    </a>

                    <!-- Visiting Card Studio -->
                    <a href="https://efactor.tech/visiting_card_studio.php?user_id=<?php echo urlencode($user_id); ?>" class="visiting-card-btn">
                        <i class="fas fa-id-card"></i> Visiting Card Studio
                    </a>

                    <!-- Restaurant -->
                    <a href="<?= base_url('restaurant-system/main') . '?user_id=' . urlencode($user_id) . '&appuser=' . urlencode($appusername) ?>" class="restaurant-btn">
                        <i class="fas fa-utensils"></i> Restaurant
                    </a>

                </div>
            </div>

            <?php if ($login_user->is_admin) { ?>
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card" onclick="location.href='clients/index'">
                        <div class="stat-number"><?php echo $vendorCount; ?></div>
                        <div class="stat-title">Vendors</div>
                    </div>
                    <div class="stat-card" onclick="location.href='user_details/index'">
                        <div class="stat-number"><?php echo $appusers; ?></div>
                        <div class="stat-title">App Users</div>
                    </div>
                    <div class="stat-card" onclick="location.href='items/index?search=Online'">
                        <div class="stat-number"><?php echo $onlineproducts; ?></div>
                        <div class="stat-title">Online Products</div>
                    </div>
                    <div class="stat-card" onclick="location.href='items/index'">
                        <div class="stat-number"><?php echo $offlineproducts; ?></div>
                        <div class="stat-title">Offline Products</div>
                    </div>
                    <div class="stat-card" onclick="location.href='items/index?search=Offline'">
                        <div class="stat-number"><?php echo $totalmodules; ?></div>
                        <div class="stat-title">Total Modules</div>
                    </div>
                    <div class="stat-card" onclick="location.href='<?= base_url('dashboard/user_verification') ?>'">
                        <div class="stat-number">📋</div>
                        <div class="stat-title">USER INFO</div>
                    </div>
                </div>

                <!-- Module Stats -->
                <div class="module-stats-row">
                    <div class="module-card">
                        <div class="module-circle">
                            <div class="module-number"><?php echo $totalusermodules; ?></div>
                        </div>
                        <div class="module-label">TOTAL USER MODULES</div>
                    </div>
                    <div class="module-card">
                        <div class="module-circle">
                            <div class="module-number"><?php echo $totaluseronlinemodules; ?></div>
                        </div>
                        <div class="module-label">ONLINE MODULES</div>
                    </div>
                    <div class="module-card">
                        <div class="module-circle">
                            <div class="module-number"><?php echo $totaluserofflinemodules; ?></div>
                        </div>
                        <div class="module-label">OFFLINE MODULES</div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="actions-grid">
                    <div class="action-btn" onclick="location.href='<?= site_url('items/vendor'); ?>'">
                        <div class="action-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="action-label">View Efactor Models</div>
                    </div>
                    <div class="action-btn" onclick="location.href='<?= site_url('items/vendor'); ?>'">
                        <div class="action-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                            <i class="fas fa-key"></i>
                        </div>
                        <div class="action-label">APP ID Generation</div>
                    </div>
                    <div class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                            <i class="fas fa-upload"></i>
                        </div>
                        <div class="action-label">App Registration</div>
                    </div>
                    <div class="action-btn" onclick="window.location.href='http://localhost/resources.html'">
                        <div class="action-icon" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <div class="action-label">HOW TO ADD API FORM</div>
                    </div>
                </div>
            <?php } else { ?>
                <!-- Non-admin view module stats -->
                <div class="module-stats-row">
                    <div class="module-card">
                        <div class="module-circle">
                            <div class="module-number"><?php echo $totalusermodules; ?></div>
                        </div>
                        <div class="module-label">TOTAL USER MODULES</div>
                    </div>
                    <div class="module-card">
                        <div class="module-circle">
                            <div class="module-number"><?php echo $totaluseronlinemodules; ?></div>
                        </div>
                        <div class="module-label">ONLINE MODULES</div>
                    </div>
                    <div class="module-card">
                        <div class="module-circle">
                            <div class="module-number"><?php echo $totaluserofflinemodules; ?></div>
                        </div>
                        <div class="module-label">OFFLINE MODULES</div>
                    </div>
                </div>

                <!-- Action Buttons for non-admin -->
                <div class="actions-grid">
                    <div class="action-btn" onclick="location.href='<?= site_url('items/vendor'); ?>'">
                        <div class="action-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="action-label">View Efactor Models</div>
                    </div>
                    <div class="action-btn" onclick="location.href='<?= site_url('items/vendor'); ?>'">
                        <div class="action-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                            <i class="fas fa-key"></i>
                        </div>
                        <div class="action-label">APP ID Generation</div>
                    </div>
                    <div class="action-btn">
                        <div class="action-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
                            <i class="fas fa-upload"></i>
                        </div>
                        <div class="action-label">App Registration</div>
                    </div>
                    <div class="action-btn" onclick="window.location.href='http://localhost/resources.html'">
                        <div class="action-icon" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <div class="action-label">HOW TO ADD API FORM</div>
                    </div>
                </div>
            <?php } ?>

            <!-- Video Section -->
            <div class="video-section">
                <div class="video-title">
                    <i class="fas fa-play-circle"></i> Video Tutorials
                </div>
                <div class="scroll-container" id="scrollContainer">
                    <div class="video-row" id="videoRow">
                        <div class="video-card">
                            <video controls>
                                <source src="https://efactor.tech/appstore/app_install.mp4" type="video/mp4">
                            </video>
                            <div class="video-card-title">APP INSTALL VIDEO</div>
                        </div>
                        <div class="video-card">
                            <video controls>
                                <source src="https://efactor.tech/appstore/peer-to-peer.mp4" type="video/mp4">
                            </video>
                            <div class="video-card-title">PEER TO PEER</div>
                        </div>
                        <div class="video-card">
                            <video controls>
                                <source src="https://efactor.tech/appstore/ping.mp4" type="video/mp4">
                            </video>
                            <div class="video-card-title">PING</div>
                        </div>
                        <div class="video-card">
                            <video controls>
                                <source src="https://efactor.tech/appstore/addnet.mp4" type="video/mp4">
                            </video>
                            <div class="video-card-title">ADDING DEVICE TO NETWORK</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Download Section -->
            <div class="download-section">
                <div class="download-card">
                    <h4><i class="fas fa-download"></i> Download API</h4>
                    <p>API_Specification.xlsx</p>
                    <a href="https://efactor.tech/appstore/API_Specification.xlsx" class="btn-primary" download>Download</a>
                </div>
                <div class="download-card">
                    <h4><i class="fas fa-book"></i> Efactor Library</h4>
                    <a href="https://efactor.tech/v8/EfactorLibrary.html" class="btn-primary" target="_blank">Open Library</a>
                </div>
                <div class="download-card">
                    <h4><i class="fas fa-file-code"></i> Provision Files</h4>
                    <a href="https://efactor.tech/v8/ProvisionActivity.java" class="btn-primary" download>Java File</a>
                    <a href="https://efactor.tech/v8/activity_provision.xml" class="btn-primary" download style="margin-left: 10px;">XML File</a>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE - 3D Notification Boxes -->
        <div class="right-notifications">
            <div class="notification-header">
                <h3>
                    <i class="fas fa-bell"></i> Live Notifications
                    <span id="notifCountBadge" class="notif-badge">0</span>
                </h3>
                <p style="font-size: 12px; color: #888; margin-top: 5px;">Real-time updates & alerts</p>
            </div>
            <div id="notification-window">
                <div class="text-muted text-center py-4">
                    <i class="fas fa-spinner fa-spin"></i> Loading notifications...
                </div>
            </div>
        </div>
    </div>

    <script>
        // ===== 3D NOTIFICATION SYSTEM =====
        let lastNotificationData = [];

        function fetchNotifications() {
            fetch("<?= base_url('dashboard/notifications') ?>")
                .then(res => {
                    if (!res.ok) throw new Error('Network error');
                    return res.json();
                })
                .then(data => {
                    const container = document.getElementById("notification-window");
                    if (!container) return;

                    const previousIds = lastNotificationData.map(item => item.date + item.count);

                    container.innerHTML = "";

                    if (!data || data.length === 0) {
                        container.innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-bell-slash fa-2x"></i><p style="margin-top: 10px;">No new notifications</p></div>';
                        document.getElementById('notifCountBadge').innerText = '0';
                        lastNotificationData = data;
                        return;
                    }

                    let totalUsersCount = 0;

                    data.forEach((item, idx) => {
                        const dateLabel = item.date || "Just now";
                        totalUsersCount += item.count || 0;

                        let usersHtml = "";
                        if (!item.users || item.users.length === 0) {
                            usersHtml = '<div class="user-item"><i class="fas fa-user"></i> No users registered</div>';
                        } else {
                            usersHtml = item.users.map(u => `<div class="user-item"><i class="fas fa-envelope"></i> ${escapeHtml(u.email || 'N/A')}</div>`).join("");
                        }

                        const card = document.createElement("div");
                        card.className = "notification-item";

                        const isNew = lastNotificationData.length > 0 &&
                            !previousIds.includes(item.date + item.count);

                        if (isNew) {
                            card.classList.add("new-notification");
                            setTimeout(() => {
                                card.scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'center'
                                });
                            }, 100);
                        }

                        card.innerHTML = `
                    <div class="notification-date">
                        <i class="far fa-calendar-alt"></i> ${escapeHtml(dateLabel)} • ${item.count} new user${item.count !== 1 ? 's' : ''}
                    </div>
                    <div class="user-list">
                        ${usersHtml}
                    </div>
                    <div style="font-size: 10px; margin-top: 12px; color: #aaa;">
                        <i class="fas fa-clock"></i> ${isNew ? '✨ New arrival' : 'Earlier'}
                    </div>
                `;

                        container.appendChild(card);
                    });

                    document.getElementById('notifCountBadge').innerText = totalUsersCount;
                    lastNotificationData = data;
                })
                .catch(err => {
                    console.error("Notification fetch error:", err);
                    const container = document.getElementById("notification-window");
                    if (container && container.innerHTML.includes('Loading')) {
                        container.innerHTML = '<div class="text-center text-danger py-5"><i class="fas fa-exclamation-triangle fa-2x"></i><p style="margin-top: 10px;">Unable to load notifications</p></div>';
                    }
                });
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }

        // Poll notifications every 30 seconds
        setInterval(fetchNotifications, 30000);
        fetchNotifications();

        // Video scrolling animation
        const scrollContainer = document.getElementById('scrollContainer');
        const videoRow = document.getElementById('videoRow');

        function startScrolling() {
            if (videoRow) videoRow.style.animationPlayState = 'running';
        }

        function stopScrolling() {
            if (videoRow) videoRow.style.animationPlayState = 'paused';
        }

        if (scrollContainer) {
            scrollContainer.addEventListener('mouseenter', stopScrolling);
            scrollContainer.addEventListener('mouseleave', startScrolling);
            startScrolling();
        }

        // Title update with unread count
        let currentUnreadCount = 0;

        function updateTitleWithUnreadCount() {
            fetch('<?php echo site_url("messages/get_unread_count"); ?>?t=' + Date.now())
                .then(response => {
                    if (!response.ok) throw new Error('Network error');
                    return response.json();
                })
                .then(data => {
                    if (data.unread_count !== undefined && data.unread_count !== currentUnreadCount) {
                        currentUnreadCount = data.unread_count;
                        document.title = `(${data.unread_count}) Dashboard`;
                    }
                })
                .catch(error => console.error('Error fetching unread count:', error))
                .finally(() => {
                    setTimeout(updateTitleWithUnreadCount, 5000);
                });
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateTitleWithUnreadCount();
        });
    </script>

</body>

</html>