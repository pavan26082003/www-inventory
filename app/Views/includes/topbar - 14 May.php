<?php load_js(array("assets/js/push_notification/pusher/pusher.min.js")); ?>
<?php $user = $login_user->id; ?>

<style>
/* Notification styles */
.notification-bell {
    position: relative;
    margin-right: 15px;
    font-size: 1.25rem;
    display: flex;
    align-items: center;
}

#unread-message-count {
    display: none;
    font-size: 0.6rem;
    padding: 3px 6px;
}

.pulse {
    animation: pulse 1s;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.3); }
    100% { transform: scale(1); }
}

.in-app-notification {
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    padding: 15px;
    margin-bottom: 10px;
    width: 300px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    justify-content: space-between;
    align-items: center;
    animation: slideIn 0.5s forwards;
}

.in-app-notification:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.2);
}

.notification-content {
    display: flex;
    align-items: center;
    width: 100%;
}

.notification-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    margin-right: 10px;
    object-fit: cover;
}

.notification-close {
    background: none;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    color: #999;
    padding: 0 5px;
}

.notification-close:hover {
    color: #333;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
</style>

<nav class="navbar navbar-expand-lg navbar-light navbar-custom shadow-sm fixed-top" role="navigation" id="default-navbar">
    <div class="container-fluid">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Notification Bell -->
        <div class="notification-bell">
            <a href="<?php echo site_url('messages'); ?>" class="position-relative">
                <i class="fas fa-bell"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="unread-message-count">
                    0
                </span>
            </a>
        </div>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link sidebar-toggle-btn" href="#">
                        <i data-feather="menu" class="icon"></i>
                    </a>
                </li>

                <?php
                // Check visibility of topbar menu items
                $hidden_topbar_menus = explode(",", get_setting("user_" . $user . "_hidden_topbar_menus"));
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
                ?>

                <?php if (has_my_open_timers()) { echo view("projects/open_timers_topbar_icon"); } ?>
            </ul>

            <div class="d-flex">
                <ul class="navbar-nav">

                    <?php
                    if ($login_user->user_type == "User") {
                        load_js(array("assets/js/awesomplete/awesomplete.min.js"));
                        ?>
                        <li class="nav-item" title="<?php echo app_lang('search') . ' (/)'; ?>" data-bs-toggle="tooltip" data-placement="left">
                            <?php echo modal_anchor(get_uri("search/search_modal_form"), "<i data-feather='search' class='icon'></i>", array("class" => "nav-link", "data-modal-title" => app_lang('search') . ' (/)', "data-post-hide-header" => true, "id" => "global-search-btn")); ?>
                        </li>
                    <?php } ?>

                    <?php if (!in_array("quick_add", $hidden_topbar_menus)) {
                        echo view("settings/topbar_parts/quick_add");
                    } ?>

                    <?php if (!in_array("language", $hidden_topbar_menus) && (($login_user->user_type == "User" && !get_setting("disable_language_selector_for_team_members")) || ($login_user->user_type == "client" && !get_setting("disable_language_selector_for_clients")))) { ?>
                        <li class="nav-item dropdown">
                            <?php echo js_anchor("<i data-feather='globe' class='icon'></i>", array("id" => "personal-language-icon", "class" => "nav-link dropdown-toggle", "data-bs-toggle" => "dropdown")); ?>

                            <ul class="dropdown-menu dropdown-menu-end language-dropdown">
                                <li>
                                    <?php
                                    $user_language = get_setting("user_" . $login_user->id . "_personal_language");
                                    $system_language = get_setting("language");

                                    foreach (get_language_list() as $language) {
                                        $language_status = "";
                                        $language_text = $language;

                                        if ($user_language == strtolower($language) || (!$user_language && $system_language == strtolower($language))) {
                                            $language_status = "<span class='float-end checkbox-checked m0'></span>";
                                            $language_text = "<strong>" . $language . "</strong>";
                                        }

                                        if ($login_user->user_type == "User") {
                                            echo ajax_anchor(get_uri("team_members/save_personal_language/$language"), $language_text . $language_status, array("class" => "dropdown-item clearfix", "data-reload-on-success" => "1"));
                                        } else {
                                            echo ajax_anchor(get_uri("clients/save_personal_language/$language"), $language_text . $language_status, array("class" => "dropdown-item clearfix", "data-reload-on-success" => "1"));
                                        }
                                    }
                                    ?>
                                </li>
                            </ul>
                        </li>
                    <?php } ?>

                    <li class="nav-item dropdown">
                        <a id="user-dropdown" href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" role="button" aria-expanded="false">
                            <span class="avatar-xs avatar me-1">
                                <img alt="..." src="<?php echo get_avatar($login_user->image); ?>">
                            </span>
                            <span class="user-name ml10"><?php echo $login_user->first_name . " " . $login_user->last_name; ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if ($login_user->user_type == "Brand") { ?>
                                <li><?php echo get_client_contact_profile_link($login_user->id . '/general', "<i data-feather='user' class='icon-16 me-2' color='white'></i>" . app_lang('my_profile'), array("class" => "dropdown-item")); ?></li>
                                <li><?php echo get_client_contact_profile_link($login_user->id . '/account', "<i data-feather='key' class='icon-16 me-2' color='white'></i>" . app_lang('change_password'), array("class" => "dropdown-item")); ?></li>
                                <li><?php echo get_client_contact_profile_link($login_user->id . '/my_preferences', "<i data-feather='settings' class='icon-16 me-2' color='white'></i>" . app_lang('my_preferences'), array("class" => "dropdown-item")); ?></li>
                            <?php } else { ?>
                                <li><?php echo get_team_member_profile_link($login_user->id . '/general', "<i data-feather='user' class='icon-16 me-2' color='white'></i>" . app_lang('my_profile'), array("class" => "dropdown-item")); ?></li>
                                <li><?php echo get_team_member_profile_link($login_user->id . '/account', "<i data-feather='key' class='icon-16 me-2' color='white'></i>" . app_lang('change_password'), array("class" => "dropdown-item")); ?></li>
                                <li><?php echo get_team_member_profile_link($login_user->id . '/my_preferences', "<i data-feather='settings' class='icon-16 me-2' color='white'></i>" . app_lang('my_preferences'), array("class" => "dropdown-item")); ?></li>
                            <?php } ?>
                            <li class="dropdown-divider"></li>
                            <li><a href="<?php echo_uri('signin/sign_out'); ?>" class="dropdown-item"><i data-feather="log-out" class='icon-16 me-2'></i> <?php echo app_lang('sign_out'); ?></a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<script type="text/javascript">
$(document).ready(function () {
    // Initialize Pusher if push notifications are enabled
    if (<?php echo (get_setting("enable_push_notification") && get_setting("enable_chat_via_pusher")) ? 'true' : 'false'; ?>) {
        // Initialize Pusher
        const pusher = new Pusher('<?php echo get_setting("pusher_app_key"); ?>', {
            cluster: '<?php echo get_setting("pusher_cluster"); ?>',
            encrypted: true
        });

        // Subscribe to the user's private channel
        const channel = pusher.subscribe('private-user-channel-<?php echo $login_user->id; ?>');

        // Listen for new message events
        channel.bind('new-message', function(data) {
            handleNewMessageNotification(data);
        });
    }

    // Function to handle new message notifications
    function handleNewMessageNotification(data) {
        // Play notification sound
        playNotificationSound();
        
        // Update unread count
        updateUnreadMessageCount();
        
        // Show desktop notification if permission granted
        if (Notification.permission === "granted") {
            showDesktopNotification(data);
        } else if (Notification.permission !== "denied") {
            Notification.requestPermission().then(permission => {
                if (permission === "granted") {
                    showDesktopNotification(data);
                }
            });
        }
        
        // Show in-app notification
        showInAppNotification(data);
    }
    
    // Function to play notification sound
    function playNotificationSound() {
        const audio = new Audio('<?php echo base_url("assets/sounds/notification.mp3"); ?>');
        audio.play().catch(e => console.log("Audio play failed:", e));
    }
    
    // Function to show desktop notification
    function showDesktopNotification(data) {
        if (!("Notification" in window)) return;
        
        const notification = new Notification("New message from " + data.sender_name, {
            body: data.message.substring(0, 100) + (data.message.length > 100 ? "..." : ""),
            icon: data.sender_avatar || '<?php echo base_url("assets/images/default-user.png"); ?>'
        });
        
        notification.onclick = function() {
            window.focus();
            window.location.href = "<?php echo site_url('messages'); ?>";
        };
    }
    
    // Function to show in-app notification
    function showInAppNotification(data) {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = 'in-app-notification';
        notification.innerHTML = `
            <div class="notification-content">
                <img src="${data.sender_avatar || '<?php echo base_url("assets/images/default-user.png"); ?>'}" class="notification-avatar">
                <div>
                    <strong>New message from ${data.sender_name}</strong>
                    <p>${data.message.substring(0, 50)}${data.message.length > 50 ? "..." : ""}</p>
                </div>
            </div>
            <button class="notification-close">&times;</button>
        `;
        
        // Add click handler to open messages
        notification.addEventListener('click', function() {
            window.location.href = "<?php echo site_url('messages'); ?>";
        });
        
        // Add close button handler
        notification.querySelector('.notification-close').addEventListener('click', function(e) {
            e.stopPropagation();
            notification.remove();
        });
        
        // Add to notification container
        let container = document.getElementById('notification-container');
        if (!container) {
            // Create container if it doesn't exist
            container = document.createElement('div');
            container.id = 'notification-container';
            container.style.position = 'fixed';
            container.style.bottom = '20px';
            container.style.right = '20px';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
        
        // Insert new notification at the top
        if (container.firstChild) {
            container.insertBefore(notification, container.firstChild);
        } else {
            container.appendChild(notification);
        }
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }
    
    // Function to update unread message count
    function updateUnreadMessageCount() {
        $.ajax({
            url: '<?php echo site_url("messages/get_unread_count"); ?>',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                const badge = document.getElementById('unread-message-count');
                if (badge) {
                    badge.textContent = data.unread_count;
                    if (data.unread_count > 0) {
                        badge.style.display = 'block';
                        // Add pulse animation
                        badge.classList.add('pulse');
                        setTimeout(() => {
                            badge.classList.remove('pulse');
                        }, 1000);
                    } else {
                        badge.style.display = 'none';
                    }
                }
            },
            error: function(error) {
                console.error('Error fetching unread count:', error);
            }
        });
    }
    
    // Initial update of unread count
    updateUnreadMessageCount();
    
    // Update every 30 seconds in case of missed Pusher events
    setInterval(updateUnreadMessageCount, 30000);

    // Rest of your existing document.ready code...
    var messageOptions = {},
            messageIcon = "#message-notification-icon",
            notificationIcon = "#web-notification-icon";

    messageOptions.notificationUrl = "<?php echo_uri('messages/get_notifications'); ?>";
    messageOptions.notificationStatusUpdateUrl = "<?php echo_uri('messages/update_notification_checking_status'); ?>";
    messageOptions.checkNotificationAfterEvery = "<?php echo get_setting('check_notification_after_every'); ?>";
    messageOptions.icon = "mail";
    messageOptions.notificationSelector = $(messageIcon);
    messageOptions.isMessageNotification = true;

    checkNotifications(messageOptions);

    window.updateLastMessageCheckingStatus = function () {
        checkNotifications(messageOptions, true);
    };

    $('body').on('show.bs.dropdown', messageIcon, function () {
        checkNotifications(messageOptions, true);
    });

    notificationOptions.notificationUrl = "<?php echo_uri('notifications/count_notifications'); ?>";
    notificationOptions.notificationStatusUpdateUrl = "<?php echo_uri('notifications/update_notification_checking_status'); ?>";
    notificationOptions.checkNotificationAfterEvery = "<?php echo get_setting('check_notification_after_every'); ?>";
    notificationOptions.icon = "bell";
    notificationOptions.notificationSelector = $(notificationIcon);
    notificationOptions.notificationType = "web";
    notificationOptions.pushNotification = "<?php echo get_setting("enable_push_notification") && $login_user->enable_web_notification && !get_setting('user_' . $login_user->id . '_disable_push_notification') ? true : false ?>";

    checkNotifications(notificationOptions);

    if (isMobile()) {
        notificationOptions.notificationUrlForMobile = "<?php echo_uri('notifications/get_notifications'); ?>";
        checkNotifications(notificationOptions);
    }

    $('body').on('show.bs.dropdown', notificationIcon, function () {
        notificationOptions.notificationUrl = "<?php echo_uri('notifications/get_notifications'); ?>";
        checkNotifications(notificationOptions, true);
    });

    $('[data-bs-toggle="tooltip"]').tooltip();
});

$(document).click(function (e) {
    if (!$(e.target).is('#navbar') && isMobile()) {
        $('#navbar').collapse('hide');
    }
});
</script>