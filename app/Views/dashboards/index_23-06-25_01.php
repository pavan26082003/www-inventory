<!-- Bootstrap CSS-->
    <!--link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/bootstrap/css/bootstrap.min.css"-->
    <!-- Font Awesome CSS-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/font-awesome/css/font-awesome.min.css">
    <!-- Fontastic Custom icon font-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/fontastic.css">
    <!-- Google fonts - Roboto -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700">
    <!-- jQuery Circle-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/grasp_mobile_progress_circle-1.0.0.min.css">
    <!-- Custom Scrollbar-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.css">
    <!-- theme stylesheet-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/style.default.css" id="theme-stylesheet">
    <!-- Custom stylesheet - for your changes-->
    <link rel="stylesheet" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/css/custom.css">
    <!-- Favicon-->
    <link rel="shortcut icon" href="https://d19m59y37dris4.cloudfront.net/dashboard/1-4-5/img/favicon.ico">
    
    










<?php
$user_id = $login_user->id;
session_start();
$_SESSION['user_id'] = $user_id;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>

 <script>
    let currentUnreadCount = <?php echo count_unread_message(); ?>;
    
    // Function to update title with unread count
    function updateTitleWithUnreadCount() {
        fetch('<?php echo site_url("messages/get_unread_count"); ?>?t=' + Date.now())
            .then(response => response.json())
            .then(data => {
                if (data.unread_count !== currentUnreadCount) {
                    currentUnreadCount = data.unread_count; // Fixed property name (was unreadCount)
                    const newTitle = `(${data.unread_count}) Dashboard`;
                    document.title = newTitle;
                    lockTitle(newTitle); // Call lockTitle after update
                }
            })
            .catch(error => console.error('Error fetching unread count:', error))
            .finally(() => {
                // Schedule next check in 5 seconds
                setTimeout(updateTitleWithUnreadCount, 5000);
            });
    } // Added missing closing brace for the function

    // Function to lock the title
    function lockTitle(title) {
        if (typeof Object.defineProperty === 'function') {
            try {
                Object.defineProperty(document, 'title', {
                    set: function(value) {
                        return title;
                    },
                    get: function() {
                        return title;
                    },
                    configurable: true
                });
            } catch (e) {
                console.warn("Title lock failed:", e);
            }
        }
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Set initial title and lock it
        const initialTitle = `(${currentUnreadCount}) Dashboard`;
        document.title = initialTitle;
        lockTitle(initialTitle);
        
        // Start periodic checking
        updateTitleWithUnreadCount();
        
        // Update when clicking messages (if on messages page)
        if (window.location.pathname.includes('messages')) {
            document.addEventListener('click', function(e) {
                if (e.target.closest('.message-row')) {
                    setTimeout(updateTitleWithUnreadCount, 1000);
                }
            });
        }
    });
</script>



     
    

    <style>
         body {
            font-family: 'Roboto', sans-serif;
            background-color: #DADADA;
            color: #333;
	     margin: auto 0px;
            padding: 0px;
	    
        }

.dashboard-header {
    background-color: #2E8BC0; 
    border-bottom: 2px solid #d1e3f0; 
    padding: 40px 30px;
    margin-bottom: 20px; 
    border-radius: 12px; 
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.12); 
    transition: all 0.3s ease; 
}

.dashboard-header:hover {
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15); 
}

.dashboard-header h1 {
    font-size: 2.75rem; 
    font-weight: 800; 
    color: #ffffff; 
    margin-bottom: 12px; 
    letter-spacing: 1px; 
}

.dashboard-header p {
    font-size: 1.25rem; 
    color: #e0f7ff; 
    margin-bottom: 0;
    line-height: 1.6; 
}
     
/*  .count-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2575fc;
        } */

        .count-title {
            font-size: 1rem;
            color: #666;
        }

        .video-section {
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .video-link {
            display: block;
            background-color: #2575fc;
            color: #ffffff;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 10px;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }

        .video-link:hover {
            background-color: #1a5bbf;
        }

        .download-section {
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            background-color: #2575fc;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            transition: background-color 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #1a5bbf;
        }

        video {
            width: 100%;
            height: 400px;
            border-radius: 10px;
            margin-top: 20px;
        }

        .chat-icon {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #2575fc;
            color: #ffffff;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            transition: background-color 0.3s ease;
        }

        .chat-icon:hover {
            background-color: #1a5bbf;
        }

        .chat-box {
            position: fixed;
            bottom: 80px;
            right: 20px;
            width: 300px;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: none;
        }

        .chat-box.show {
            display: block;
        }

        .chat-header {
            background-color: #2575fc;
            color: #ffffff;
            padding: 10px;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-header h3 {
            margin: 0;
            font-size: 16px;
        }

        .chat-header .close-btn {
            background: none;
            border: none;
            color: #ffffff;
            cursor: pointer;
            font-size: 18px;
        }

        .chat-body {
            padding: 10px;
            max-height: 300px;
            overflow-y: auto;
        }

        .chat-footer {
            padding: 10px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 10px;
        }

        .chat-footer input {
            flex: 1;
            padding: 8px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
        }

        .chat-footer button {
            background-color: #2575fc;
            color: #ffffff;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }

        .chat-footer button:hover {
            background-color: #1a5bbf;
        }


     
.count-widget {
    background-color: #ffffff;
    border: 1px solid #e0e0e0;
    border-radius: 16px;
    padding: 40px 30px;
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
    width: 100%;
    max-width: 320px;
    margin: 20px auto;
}

.count-widget:hover {
    transform: translateY(-8px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
}

/* .count-number {
    font-size: 3.5rem;
    font-weight: 800;
    color: #1d4ed8; 
    margin-bottom: 10px;
} */

.count-title {
    font-size: 1.25rem;
    color: #4b5563; /* Tailwind-inspired gray tone */
    font-weight: 500;
    letter-spacing: 0.5px;
}












    </style>
</head>
<body>
    
    <div class="container-fluid">
        <!-- Dashboard Header -->


       <?php if ($login_user->is_admin) { ?>
     
        <div class="dashboard-header text-center py-5">
            <h1 class="display-4 font-weight-bold text-dark mb-3">Welcome, <?php echo htmlspecialchars($appusername); ?></h1>
            
        </div>




    <div class="row text-center mb-4">
        <div class="col-md-4 mb-3">
            <a href="clients/index" class="text-decoration-none">
                <div class="count-widget p-4 rounded shadow-sm border">
                    <div class="count-number h2 text-dark"><?php echo htmlspecialchars($vendorCount); ?></div>
                    <div class="count-title text-muted">Vendors</div>
                </div>
            </a>
        </div>
        <div class="col-md-4 mb-3">
            <a href="user_details/index" class="text-decoration-none">
                <div class="count-widget p-4 rounded shadow-sm border">
                    <div class="count-number h2 text-dark"><?php echo htmlspecialchars($appusers); ?></div>
                    <div class="count-title text-muted">App Users</div>
                </div>
            </a>
        </div>
        <div class="col-md-4 mb-3">
            <a href="items/index?search=Online" class="text-decoration-none">
                <div class="count-widget p-4 rounded shadow-sm border">
                    <div class="count-number h2 text-dark"><?php echo htmlspecialchars($onlineproducts); ?></div>
                    <div class="count-title text-muted">Online Products</div>
                </div>
            </a>
        </div>
        <div class="col-md-4 mb-3">
            <a href="items/index?search=Offline" class="text-decoration-none">
                <div class="count-widget p-4 rounded shadow-sm border">
                    <div class="count-number h2 text-dark"><?php echo htmlspecialchars($offlineproducts); ?></div>
                    <div class="count-title text-muted">Offline Products</div>
                </div>
            </a>
        </div>
        <div class="col-md-4 mb-3">
            <a href="items/index" class="text-decoration-none">
                <div class="count-widget p-4 rounded shadow-sm border">
                    <div class="count-number h2 text-dark"><?php echo htmlspecialchars($totalmodules); ?></div>
                    <div class="count-title text-muted">Total Modules</div>
                </div>
            </a>
        </div>
    </div>
<?php } else { ?>




<div class="dashboard-header text-center py-5">
    <h1 class="display-4 font-weight-bold text-dark mb-3">
        Dashboard <?php echo htmlspecialchars($appusername); ?>
    </h1>
</div>



       <!-- <div class="dashboard-header text-center py-5">
            <h1 class="display-4 font-weight-bold text-dark mb-3">Dashboard<?php echo htmlspecialchars($appusername); ?></h1>
            
        </div>-->
        <!-- Count Widgets -->
        <div class="row text-center mb-4">
            <div class="col-md-4">
                <a href="items/index" class="text-decoration-none">
                    <div class="count-widget">
                        <div class="count-number"><?php echo htmlspecialchars($totalusermodules); ?></div>
                        <div class="count-title">Total User Modules</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="items/index?search=Online" class="text-decoration-none">
                    <div class="count-widget">
                        <div class="count-number"><?php echo htmlspecialchars($totaluseronlinemodules); ?></div>
                        <div class="count-title">Online Modules</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="items/index?search=Offline" class="text-decoration-none">
                    <div class="count-widget">
                        <div class="count-number"><?php echo htmlspecialchars($totaluserofflinemodules); ?></div>
                        <div class="count-title">Offline Modules</div>
                    </div>
                </a>
            </div>
        </div>

       <div class="row mb-4">

<div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">Devices Overview</div>
                    <div class="card-body">
                        <canvas id="lineChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">Modules Distribution</div>
                    <div class="card-body">
                        <canvas id="doughnutChart"></canvas>
                    </div>
                </div>
            </div>
        </div>



    <!-- Add Model Button --
    <div class="col-xl-2 col-md-4 col-6">
        <div class="wrapper count-title d-flex justify-content-between align-items-center p-3 shadow-sm border" id="addmodel">
            <div class="icon">
                <i class="fas fa-plus text-primary h4 mb-0"></i>
            </div>
          
            <div class="name text-center">
                <strong class="text-uppercase d-block text-dark">Add Model</strong>
                <div class="download-link mt-2">
                    <a href="<?php echo site_url('items/vendor'); ?>" class="btn btn-outline-primary btn-sm w-100">
                        Add Model
                    </a>
                </div>
            </div>
        </div>
    </div>-->
    <style>
    
/* -------------------- Global -------------------- */
body {
    background-color: #f3f6fd;
    font-family: 'Segoe UI', sans-serif;
}

/* -------------------- Header -------------------- */
.dashboard-header {
    background: linear-gradient(to right, #007bff, #0046b8);
    border-radius: 15px;
    color: white;
    padding: 30px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.1);
    animation: slideDown 0.8s ease;
}

/* -------------------- Count Widget -------------------- */
.count-widget {
    background: white;
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.15);
    transition: 0.4s ease;
    animation: fadeInUp 0.6s ease;
    position: relative;
    overflow: hidden;
}

.count-widget::before {
    content: "";
    position: absolute;
    width: 120%;
    height: 100%;
    background: linear-gradient(120deg, rgba(0,123,255,0.15), transparent);
    top: 0;
    left: -100%;
    transform: skewX(-25deg);
    animation: shine 2s infinite;
}

.count-widget:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 123, 255, 0.3);
}

.count-number {
    font-size:10px;
    font-weight: 700;
    color: #007bff;
    margin-bottom:0px;
}

.count-title {
    font-size: 14px;
    color: #555;
    font-weight: 600;
    text-transform: uppercase;
}

/* -------------------- Cards (Charts) -------------------- */
.card {
    border-radius: 18px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
    animation: fadeIn 1s ease;
}

.card-header {
    background-color: #f1f4f8;
    font-weight: 700;
    font-size: 16px;
    color: #333;
    border-top-left-radius: 18px;
    border-top-right-radius: 18px;
}

/* -------------------- Add Model Box -------------------- */


/* -------------------- Animations -------------------- */
@keyframes slideDown {
    from { transform: translateY(-40px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes fadeInUp {
    from { transform: translateY(30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

@keyframes shine {
    0% { left: -100%; }
    100% { left: 100%; }
}

.dashboard-header {
    position: relative;
    background: linear-gradient(135deg, #007bff, #00c6ff);
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0, 123, 255, 0.3);
    padding: 60px 20px;
    color: white;
    overflow: hidden;
}

/* Welcome Line (Before) */
.dashboard-header::before {
    content: "Welcome to Our Dashboard";
    display: block;
    font-size: 28px;
    font-weight: 700;
    color: white;
    opacity: 0;
    animation: slideDown 1s ease forwards, fadeOut 0.5s ease forwards 3.5s;
    text-align: center;
}

/* Main Title */
.dashboard-header h1 {
    opacity: 0;
    font-size: 40px;
    font-weight: 900;
    letter-spacing: 1px;
    background: linear-gradient(90deg, #ffffff, #e6f3ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-top: 20px;
    animation: fadeUp 1s ease forwards;
    animation-delay: 1.5s;
}

/* Animation Keyframes */
@keyframes slideDown {
    from { transform: translateY(-40px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

@keyframes fadeUp {
    from { transform: translateY(20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

@keyframes fadeOut {
    to { opacity: 0; transform: translateY(-20px); }
}
/* ------------------ Animated Dashboard Boxes ------------------ */


/* Hover Glow + Elevation */


/* Slide + Fade Animation on Load */
@keyframes cardFadeIn {
    0% {
        transform: translateY(30px);
        opacity: 0;
    }
    100% {
        transform: translateY(0);
        opacity: 1;
    }
}
.dashboard-card-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 24px;
    margin: 30px 0;
}



@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

</style>

   
    <!-- Add Model Button -->
   <!-- <div class="col-xl-2 col-md-4 col-6">
        <div class="wrapper count-title d-flex justify-content-between align-items-center p-3 shadow-sm border" id="addmodel">
            <div class="icon">
                <i class="fas fa-plus text-primary h4 mb-0"></i>
            </div>
          
            <div class="name text-center">
                <strong class="text-uppercase d-block text-dark">Add Model</strong>
                <div class="download-link mt-2">
                    <a href="<?php echo site_url('items/vendor'); ?>" class="btn btn-outline-primary btn-sm w-100">
                        Add Model
                    </a>
                </div>
            </div>
        </div>
    </div>
-->
    <!-- APP ID Generation Button -->
   <!-- <div class="col-xl-2 col-md-4 col-6">
        <div class="wrapper count-title d-flex justify-content-between align-items-center p-3 shadow-sm border" id="addmodel">
            <div class="icon">
                <i class="fas fa-plus text-primary h4 mb-0"></i>
            </div>
            <div class="name text-center">
                <strong class="text-uppercase d-block text-dark">APP ID Generation</strong>
                <div class="download-link mt-2">
                    <a href="<?php echo site_url('items/vendor'); ?>" class="btn btn-outline-primary btn-sm w-100">
                        APP ID Generation
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>





<div class="row mb-4">
            <div class="col-xl-2 col-md-4 col-6">
                <div class="wrapper count-title d-flex flex-column justify-content-between align-items-center p-3 shadow-sm border" id="apkUpload">
                    <div class="icon mb-2">
                        <i class="fas fa-upload text-success h4 mb-0"></i>
                    </div>
                    <div class="name text-center w-100">
                        <strong class="text-uppercase d-block text-dark">App Registration</strong>
                        <form id="apkUploadForm" class="mt-2">
                            <div class="form-group mb-2">
                                <input type="file" class="form-control-file d-none" id="apkFile" accept=".apk" required>
                                <label for="apkFile" class="btn btn-outline-success btn-sm w-100">Choose APK</label>
                                <small id="fileName" class="form-text text-muted">No file chosen</small>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm w-100">Register</button>
                        </form>
                        <div id="registrationResult" class="mt-2 d-none">
                            <p class="mb-1 text-center"><strong>Unique ID:</strong></p>
                            <div class="input-group">
                                <input type="text" class="form-control form-control-sm" id="uniqueId" readonly>
                                <div class="input-group-append">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="copyUniqueId()">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>-->
       <!-- Flex Container for Cards -->
<div class="row d-flex justify-content-center gap-3" id="dashboard-cards">

    <!-- Add Model -->
    <div class="col-xl-2 col-md-4 col-10 animate-card" style="animation-delay: 0s;">
        <div class="wrapper text-center p-3 shadow-sm border" id="addmodel">
            <div class="icon">
                <i class="fas fa-plus text-primary h4 mb-2"></i>
            </div>
            <strong class="text-uppercase text-dark">Add Model</strong>
            <div class="download-link mt-2">
                <a href="<?php echo site_url('items/vendor'); ?>" class="btn btn-outline-primary btn-sm w-100">Add Model</a>
            </div>
        </div>
    </div>

    <!-- APP ID Generation -->
    <div class="col-xl-2 col-md-4 col-10 animate-card" style="animation-delay: 0.3s;">
        <div class="wrapper text-center p-3 shadow-sm border" id="appidgen">
            <div class="icon">
                <i class="fas fa-key text-success h4 mb-2"></i>
            </div>
            <strong class="text-uppercase text-dark">APP ID Generation</strong>
            <div class="download-link mt-2">
                <a href="<?php echo site_url('items/vendor'); ?>" class="btn btn-outline-success btn-sm w-100">APP ID Generation</a>
            </div>
        </div>
    </div>

    <!-- App Registration -->
    <div class="col-xl-2 col-md-4 col-10 animate-card" style="animation-delay: 0.6s;">
        <div class="wrapper text-center p-3 shadow-sm border" id="apkUpload">
            <div class="icon">
                <i class="fas fa-upload text-info h4 mb-2"></i>
            </div>
            <strong class="text-uppercase text-dark">App Registration</strong>
            <form id="apkUploadForm" class="mt-2">
                <input type="file" class="form-control-file d-none" id="apkFile" accept=".apk" required>
                <label for="apkFile" class="btn btn-outline-info btn-sm w-100">Choose APK</label>
                <small id="fileName" class="form-text text-muted">No file chosen</small>
                <button type="submit" class="btn btn-info btn-sm w-100 mt-2">Register</button>
            </form>
        </div>
    </div>

</div>
<style>
.wrapper {
    background: white;
    border-radius: 20px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    transition: transform 0.3s ease-in-out;
}

.wrapper:hover {
    transform: translateY(-5px);
    box-shadow: 0 16px 30px rgba(0, 0, 0, 0.15);
}

.animate-card {
    opacity: 0;
    transform: translateX(-80px);
    animation: slideIn 0.6s ease forwards;
}

@keyframes slideIn {
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
</style>


<?php } ?>

        <!-- Charts Section -->
        
            
          

        <!-- Video and Download Section -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="video-section">
                    <h4>Video Tutorials</h4>
                    <a href="#" class="video-link" onclick="showVideo('installVideo')">APP INSTALL VIDEO</a>
                    <a href="#" class="video-link" onclick="showVideo('peerVideo')">PEER TO PEER</a>
                    <a href="#" class="video-link" onclick="showVideo('pingVideo')">PING</a>
                    <a href="#" class="video-link" onclick="showVideo('networkVideo')">ADDING DEVICE TO NETWORK</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="download-section">
                    <h4>Download API</h4>
                    <p>File Name: API_Specification.xlsx</p>
                    <a href="https://efactor.tech/appstore/API_Specification.xlsx" class="btn btn-primary" download>Download</a>
                </div>
                <div class="download-section mt-4">
                    <h4>Efactor Library</h4>
                    <a href="https://efactor.tech/v8/EfactorLibrary.html" class="btn btn-primary" target="_blank">Open</a>
                </div>
            </div>


           <div class="mt-3">
            <h5>Download Files:</h5>
            <ul class="list-unstyled">
                <li>
                    <a href="https://efactor.tech/v8/ProvisionActivity.java" download="ProvisionActivity.java" class="btn btn-outline-secondary btn-sm">
                        Download ProvisionActivity.java
                    </a>
                </li>
                <li class="mt-2">
                    <a href="https://efactor.tech/v8/activity_provision.xml" download="activity_provision.xml" class="btn btn-outline-secondary btn-sm">
                        Download activity_provision.xml
                    </a>
                </li>
            </ul>
        </div>







        </div>

        <!-- Video Display Section -->
        <div class="row mb-4">
            <div class="col-md-12">
                <video id="installVideo" controls>
                    <source src="https://efactor.tech/appstore/app_install.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <video id="peerVideo" controls>
                    <source src="https://efactor.tech/appstore/peer-to-peer.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <video id="pingVideo" controls>
                    <source src="https://efactor.tech/appstore/ping.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <video id="networkVideo" controls>
                    <source src="https://efactor.tech/appstore/addnet.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>
        </div>
    </div>

    <!-- JavaScript for Charts and Videos -->
    <script>
document.addEventListener("DOMContentLoaded", () => {
    const cards = document.querySelectorAll("#dashboard-cards .wrapper");
    cards.forEach((card, i) => {
        setTimeout(() => {
            card.style.opacity = "1";
        }, i * 200); // 200ms delay between cards
    });
});
</script>

    <script>
document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll('.count-number').forEach(el => {
        const target = +el.textContent;
        let count = 0;
        const step = Math.ceil(target / 40);

        const update = () => {
            count += step;
            if (count > target) count = target;
            el.textContent = count;
            if (count < target) setTimeout(update, 20);
        };

        el.textContent = '0';
        update();
    });
});
</script>
<script>
        // Line Chart
        const lineChartCtx = document.getElementById('lineChart').getContext('2d');
        const lineChart = new Chart(lineChartCtx, {
            type: 'line',
            data: {
                labels: ['January', 'February', 'March', 'April', 'May', 'June', 'July'],
                datasets: [{
                    label: 'Devices',
                    data: [65, 59, 80, 81, 56, 55, 40],
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    },
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)',
                        },
                    },
                },
            },
        });

        // Doughnut Chart (Modules)
        const doughnutChartCtx = document.getElementById('doughnutChart').getContext('2d');
        const doughnutChart = new Chart(doughnutChartCtx, {
            type: 'doughnut',
            data: {
                labels: ['WiFi', 'Gateway', 'RF'],
                datasets: [{
                    label: 'Modules',
                    data: [30, 50, 20],
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.6)',
                        'rgba(54, 162, 235, 0.6)',
                        'rgba(255, 206, 86, 0.6)',
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                    ],
                    borderWidth: 1,
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                    },
                },
            },
        });
    document.addEventListener("DOMContentLoaded", function() {
        const wrappers = document.querySelectorAll('.wrapper');
        wrappers.forEach((el, i) => {
            el.style.animationDelay = (i * 0.15) + 's';
            el.classList.add('show');
        });
    });


        // Video Toggle Function
        function showVideo(videoId) {
            const videos = ['installVideo', 'peerVideo', 'pingVideo', 'networkVideo'];
            videos.forEach(id => {
                const videoElement = document.getElementById(id);
                if (id === videoId) {
                    videoElement.style.display = 'block';
                    videoElement.play();
                } else {
                    videoElement.style.display = 'none';
                    videoElement.pause();
                }
            });
        }

        // Initially hide all videos
        document.addEventListener('DOMContentLoaded', () => {
            const videos = document.querySelectorAll('video');
            videos.forEach(video => video.style.display = 'none');
        });

        // Toggle Chat Box
        function toggleChatBox() {
            const chatBox = document.getElementById('chatBox');
            chatBox.classList.toggle('show');
        }
    </script>


<script>
            // Display selected file name
            document.getElementById('apkFile').addEventListener('change', function(e) {
                const fileName = e.target.files[0] ? e.target.files[0].name : 'No file chosen';
                document.getElementById('fileName').textContent = fileName;
            });

            // Handle form submission
            document.getElementById('apkUploadForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const fileInput = document.getElementById('apkFile');
                if (!fileInput.files.length) {
                    alert('Please select an APK file');
                    return;
                }
                
                // Simulate server request (replace with actual AJAX call)
                setTimeout(() => {
                    // Generate a mock unique ID (replace with server response)
                    const uniqueId = 'APP-' + Math.random().toString(36).substr(2, 9).toUpperCase();
                    
                    document.getElementById('uniqueId').value = uniqueId;
                    document.getElementById('registrationResult').classList.remove('d-none');
                    
                    // You would typically submit the form here using AJAX
                    // For example:
                    /*
                    const formData = new FormData();
                    formData.append('apk', fileInput.files[0]);
                    
                    fetch('your-server-endpoint', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        document.getElementById('uniqueId').value = data.uniqueId;
                        document.getElementById('registrationResult').classList.remove('d-none');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Registration failed');
                    });
                    */
                }, 1000);
            });

            function copyUniqueId() {
                const uniqueIdInput = document.getElementById('uniqueId');
                uniqueIdInput.select();
                document.execCommand('copy');
                alert('Unique ID copied to clipboard!');
            }
        </script>


















</body>
</html>  
