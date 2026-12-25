<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
            margin:20px;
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
    </style>
</head>
<body>
    <div class="container-fluid">
    <?php if ($login_user->is_admin) { ?> 
            
              <div class="row text-center mb-4">
            <div class="col-md-4">
             <a href="clients/index">
                <div class="count-widget bg-success text-white p-4 rounded shadow-sm">
                    <div class="count-number h2"><?php echo htmlspecialchars($vendorCount); ?></div>
                    <div class="count-title">Vendors</div>
                </div>
                 </a>
            </div>
              
            <div class="col-md-4">
             <a href="user_details/index">
                <div class="count-widget bg-primary text-white p-4 rounded shadow-sm">
                    <div class="count-number h2"><?php echo htmlspecialchars($appusers); ?></div>
                    <div class="count-title">App Users</div>
                </div>
                 </a>
            </div>
              
            <div class="col-md-4">
            <a href="items/index?search=Online">
                <div class="count-widget bg-warning text-white p-4 rounded shadow-sm">
                    <div class="count-number h2"><?php echo htmlspecialchars($onlineproducts); ?></div>
                    <div class="count-title">Online Products</div>
                </div>
                </a>
            </div>
               
            <div class="col-md-4">
             <a href="items/index?search=Offline">
                <div class="count-widget bg-primary text-white p-4 rounded shadow-sm">
                    <div class="count-number h2"><?php echo htmlspecialchars($offlineproducts); ?></div>
                    <div class="count-title">Offline Products</div>
                </div>
                </a>
            </div>
               
            <div class="col-md-4">
             <a href="items/index">
                <div class="count-widget bg-warning text-white p-4 rounded shadow-sm">
                    <div class="count-number h2"><?php echo htmlspecialchars($totalmodules); ?></div>
                    <div class="count-title">Total Modules</div>
                </div>
                 </a>
            </div> 
        </div>

 
 
       <?php  } else { ?>
        <!-- Dashboard Header -->
        <div class="dashboard-header text-center my-4">
            <h1>Welcome, <?php echo htmlspecialchars($appusername); ?></h1>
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
         <?php   } ?>
        </div>

        <!-- Charts Section -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="chart-container p-3 shadow-sm rounded bg-light">
                    <h4>Devices Overview</h4>
                    <canvas id="lineChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container p-3 shadow-sm rounded bg-light">
                    <h4>Modules Distribution</h4>
                    <div id="pieChartContainer">
                        <canvas id="pieChart"></canvas>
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
    <script>
        // Line Chart
        var lineCtx = document.getElementById('lineChart').getContext('2d');
        var lineChart = new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($month_labels); ?>,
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
                        position: 'top',
                    },
                },
                scales: {
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)',
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)',
                        }
                    }
                }
            }
        });

        // Pie Chart
        var pieCtx = document.getElementById('pieChart').getContext('2d');
        var pieChart = new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: ['WiFi', 'Gateway', 'RF'],
                datasets: [{
                    data: [
                        <?php echo htmlspecialchars($totaluserwifimodules); ?>,
                        <?php echo htmlspecialchars($totalusergatewaymodules); ?>,
                        <?php echo htmlspecialchars($totaluserrfmodules); ?>
                    ],
                    backgroundColor: [
                        'rgba(128, 0, 128, 0.6)',
                        'rgba(54, 162, 235, 0.6)',
                        'rgba(255, 206, 86, 0.6)'
                    ],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false, // Disable aspect ratio to control size
                plugins: {
                    legend: {
                        position: 'bottom', // Move legend to the bottom
                        labels: {
                            font: {
                                size: 14, // Increase legend font size
                            },
                        },
                    },
                    tooltip: {
                        enabled: true,
                        bodyFont: {
                            size: 14, // Increase tooltip font size
                        },
                    },
                },
            }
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
</body>
</html>
