

<!DOCTYPE html>
<html lang="en">
<head>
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
    
    <link rel="shortcut icon" href="https://efactor.tech/files/system/_file60ed85245779a-favicon.png">

    <!-- Load jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Load Feather Icons -->
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>

    <!-- Load Custom CSS and JS for Chat -->
    <link rel="stylesheet" href="<?php echo base_url('assets/css/chat.css'); ?>">
    <script src="<?php echo base_url('assets/js/chat.js'); ?>"></script>

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f4f7fa;
            color: #333;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #6a11cb, #2575fc);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .chart-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .video-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .video-section .video-link {
            display: block;
            background: #2575fc;
            color: white;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 10px;
            text-decoration: none;
            transition: background 0.3s ease;
        }

        .video-section .video-link:hover {
            background: #1a5bbf;
        }

        video {
            width: 100%;
            height: 400px;
            visibility: hidden;
            opacity: 0;
            height: 0;
            transition: opacity 0.5s ease-in-out, height 0.3s ease-in-out;
        }

        video.show {
            visibility: visible;
            opacity: 1;
            height: 400px;
        }

        .count-widget {
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin: 20px;
        }

        .count-number {
            font-size: 2rem;
            font-weight: bold;
        }

        .count-title {
            font-size: 1rem;
            margin-top: 10px;
        }

        .wrapper {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .wrapper .icon {
            font-size: 2rem;
            color: #2575fc;
        }

        .wrapper .name strong {
            font-size: 1rem;
        }

        .wrapper .download-link .btn {
            width: 100%;
        }

        /* Custom Pie Chart Size */
        #pieChartContainer {
            max-width: 300px; /* Adjust the size of the pie chart */
            margin: 0 auto; /* Center the chart */
        }

        /* Chat Icon and Chat Box Styles */
        .chat-icon {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #007bff; /* Blue color */
            color: white;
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
            background-color: #0056b3; /* Darker blue on hover */
        }

        .chat-icon i {
            font-size: 24px;
        }

        .chat-box {
            position: fixed;
            bottom: 80px;
            right: 20px;
            width: 300px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: none; /* Hidden by default */
        }

        .chat-box.show {
            display: block; /* Show when toggled */
        }

        .chat-header {
            background-color: #007bff;
            color: white;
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
            color: white;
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
            border-top: 1px solid #ddd;
            display: flex;
            gap: 10px;
        }

        .chat-footer input {
            flex: 1;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .chat-footer button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }

        .chat-footer button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <!-- Chat Icon -->
    <!--div class="chat-icon" onclick="toggleChatBox()">
        <i class="fas fa-comment-dots"></i>
    </div-->

    <!-- Chat Box -->
    <!--div class="chat-box" id="chatBox">
        <div class="chat-header">
            <h3>Chat</h3>
            <button class="close-btn" onclick="toggleChatBox()">×</button>
        </div>
        <div class="chat-body">
            <p>Welcome! How can we help you?</p>
        </div>
        <div class="chat-footer">
            <input type="text" placeholder="Type a message...">
            <button>Send</button>
        </div>
    </div-->

    <div class="container-fluid">
      
            <!-- Dashboard Header -->
            <div class="dashboard-header text-center my-4">
                <h1>Welcome,</h1>
            </div>

            <!-- Count Widgets -->
            <div class="row text-center mb-4"> 
                <div class="col-md-4">
                    <a href="items/index">
                        <div class="count-widget bg-success text-white p-4 rounded shadow-sm">
                            <div class="count-number h2"><?php echo htmlspecialchars($totalusermodules); ?></div>
                            <div class="count-title">Total User Modules</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="items/index?search=Online">
                        <div class="count-widget bg-primary text-white p-4 rounded shadow-sm">
                            <div class="count-number h2"><?php echo htmlspecialchars($totaluseronlinemodules); ?></div>
                            <div class="count-title">Online Modules</div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="items/index?search=Offline">
                        <div class="count-widget bg-warning text-white p-4 rounded shadow-sm">
                            <div class="count-number h2"><?php echo htmlspecialchars($totaluserofflinemodules); ?></div>
                            <div class="count-title">Offline Modules</div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Add Model Section -->
            <div class="row mb-4">
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="wrapper count-title d-flex justify-content-between align-items-center p-3 shadow-sm" id="addmodel">
                        <div class="icon">
                            <i class="fas fa-plus text-primary h4 mb-0"></i>
                        </div>
                        <div class="name text-center">
                            <strong class="text-uppercase d-block">Add Model</strong>
                            <div class="download-link mt-2">
                                <a href="<?php echo site_url('items/vendor'); ?>" class="btn btn-primary btn-sm w-100">
                                    Add Model
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        

        <!-- Charts Section -->
        <div class="row" style="display: flex; justify-content: space-between;">
            <!-- Line Chart -->
            <div class="col-lg-6 col-md-12 flex-lg-last flex-md-first align-self-baseline" style="flex: 1;">
                <div class="card sales-report">
                    <h2 class="display h4">Devices</h2>
                    <p></p>
                    <div id="chart-container">
                        <canvas id="chart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Pie Chart (Modules) -->
            <div class="col-lg-3 col-md-6" style="flex: 1;">
                <div class="card project-progress">
                    <h2 class="display h4" style="margin-left: 100px;">Modules</h2>
                    <p></p>
                    <div class="pie-chart" style="width: 200px; height: 200px; margin-left: 20px;">
                        <canvas id="myDoughnutChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Pie Chart (Online & Offline) -->
            <div class="col-lg-3 col-md-6" style="flex: 1;">
                <div class="card project-progress">
                    <h2 class="display h4" style="margin-left: 100px;">Online & Offline</h2>
                    <p></p>
                    <div class="pie-chart2" style="width: 200px; height: 200px; margin-left: 40px;">
                        <canvas id="myDoughnutChart2"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Video and Download Section -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="video-section p-3 shadow-sm rounded bg-light">
                    <h4>Video Tutorials</h4>
                    <a href="#" class="video-link d-block mb-2" onclick="showVideo('installVideo')">APP INSTALL VIDEO</a>
                    <a href="#" class="video-link d-block mb-2" onclick="showVideo('peerVideo')">PEER TO PEER</a>
                    <a href="#" class="video-link d-block mb-2" onclick="showVideo('pingVideo')">PING</a>
                    <a href="#" class="video-link d-block mb-2" onclick="showVideo('networkVideo')">ADDING DEVICE TO NETWORK</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="download-section p-3 shadow-sm rounded bg-light">
                    <h4>Download API</h4>
                    <p>File Name: API_Specification.xlsx</p>
                    <a href="https://efactor.tech/appstore/API_Specification.xlsx" class="btn btn-primary" download>Download</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="download-section p-3 shadow-sm rounded bg-light">
                    <h4>Efactor Library</h4>
                    <a href="https://efactor.tech/v8/EfactorLibrary.html" class="btn btn-primary" target="_blank">Open</a>
                </div>
            </div>
        </div>

        <!-- Video Display Section -->
        <div class="row mt-4">
            <div class="col-md-12">
                                <video id="installVideo" width="100%" height="400" controls>
                    <source src="https://efactor.tech/appstore/app_install.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <video id="peerVideo" width="100%" height="400" controls>
                    <source src="https://efactor.tech/appstore/peer-to-peer.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <video id="pingVideo" width="100%" height="400" controls>
                    <source src="https://efactor.tech/appstore/ping.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <video id="networkVideo" width="100%" height="400" controls>
                    <source src="https://efactor.tech/appstore/addnet.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>
        </div>
    </div>

    <!-- JavaScript for Charts and Videos -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


    <script>
const lineChartCtx = document.getElementById('chart').getContext('2d');
    const lineChart = new Chart(lineChartCtx, {
        type: 'line',
        data: {
             labels: ['January', 'February', 'March', 'April', 'May', 'June', 'July'],
               datasets: [
                    {
                        label: 'WiFi Modules',
                        data: <?php echo json_encode($wifi_counts); ?>,
                        borderColor: 'rgba(128, 0, 128, 0.8)',
                        fill: false,
                    },
                    {
                        label: 'Gateway Modules',
                        data: <?php echo json_encode($gateway_counts); ?>,
                        borderColor: 'rgba(54, 162, 235, 0.8)',
                        fill: false,
                    },
                    {
                        label: 'RF Modules',
                        data: <?php echo json_encode($rf_counts); ?>,
                        borderColor: 'rgba(255, 206, 86, 0.8)',
                        fill: false,
                    }
                ]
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

    // Doughnut Chart (Modules) Configuration
    const doughnutChartCtx = document.getElementById('myDoughnutChart').getContext('2d');
    const doughnutChart = new Chart(doughnutChartCtx, {
        type: 'doughnut',
        data: {
            labels: ['WiFi', 'Gateway', 'RF'],
            datasets: [{
                label: 'Modules',
                data: [<?php echo htmlspecialchars($totaluserwifimodules); ?>,
                        <?php echo htmlspecialchars($totalusergatewaymodules); ?>,
                        <?php echo htmlspecialchars($totaluserrfmodules); ?>],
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

    // Doughnut Chart (Online & Offline) Configuration
    const doughnutChart2Ctx = document.getElementById('myDoughnutChart2').getContext('2d');
    const doughnutChart2 = new Chart(doughnutChart2Ctx, {
        type: 'doughnut',
        data: {
            labels: ['Online', 'Offline'],
            datasets: [{
                label: 'Online & Offline',
                data: [<?php echo htmlspecialchars($totaluseronlinemodules); ?>,
                        <?php echo htmlspecialchars($totaluserofflinemodules); ?>],
                backgroundColor: [
                    'rgba(75, 192, 192, 0.6)',
                    'rgba(255, 99, 132, 0.6)',
                ],
                borderColor: [
                    'rgba(75, 192, 192, 1)',
                    'rgba(255, 99, 132, 1)',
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









        // Video Toggle Function
        function showVideo(videoId) {
            var videos = ['installVideo', 'peerVideo', 'pingVideo', 'networkVideo'];
            videos.forEach(function(id) {
                var videoElement = document.getElementById(id);
                if (id === videoId) {
                    videoElement.classList.add('show');
                    videoElement.play();
                } else {
                    videoElement.classList.remove('show');
                    videoElement.pause();
                }
            });
        }

        // Initially hide all videos
        document.addEventListener('DOMContentLoaded', function() {
            var videos = document.querySelectorAll('video');
            videos.forEach(function(video) {
                video.classList.remove('show');
            });
        });
    </script>


<script>
        // Function to toggle chat box visibility
        function toggleChatBox() {
            const chatBox = document.getElementById('chatBox');
            chatBox.classList.toggle('show');
        }
    </script>


</body>
</html>
