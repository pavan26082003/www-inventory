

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
session_start();
$user_id = $login_user->id ?? null;
$_SESSION['user_id'] = $user_id;

// Get the 'search' parameter from the URL
$searchQuery = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';
?>

<style>
    #item-table th {
        position: sticky;
        top: 0;
        z-index: 2;
        background-color: #f0f1ff;
    }
</style>

<div id="page-content" class="page-wrapper clearfix">
    <div class="card">
        <h1>Products</h1>
        <!-- Uncomment this block if you need the Add Product modal -->
        <!--
        <div class="title-button-group">
            <?= modal_anchor(get_uri("items/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> Add Product", ["class" => "btn btn-default", "title" => "Add Product"]); ?>
        </div>
        -->
        <!--<table id="item-table" class="display" cellspacing="0" width="100%"></table>-->
        <div class="row mt-4">

            <?php foreach ($items as $item) { ?>

                <div class="col-md-3 mb-4">

                    <div class="card p-3 h-100">

                        <div class="text-center mb-3" 
                            style="height:150px; display:flex; align-items:center; justify-content:center; background:#f5f5f5; border-radius:10px;">

                            <span style="font-size:50px;">📟</span>

                        </div>

                        <h5>
                            <?= !empty($item->model_name) ? $item->model_name : $item->device_type ?>
                        </h5>

                        <p>
                            <strong>Node ID:</strong>
                            <?= $item->node_id ?? '--' ?>
                        </p>

                        <p class="text-success">
                            <?= ($item->internet == 'true') ? '🟢 Online' : '🔴 Offline' ?>
                        </p>

                        <p>
                            📶 RSSI:
                            <?= $item->RSSI ?? '--' ?>
                        </p>

                        <p>
                            ⚙ FW:
                            <?= $item->fw_version ?? '--' ?>
                        </p>

                        <a href="<?= site_url('items/device_details/' . $item->node_id) ?>"
                        class="btn btn-primary w-100">
                        View Details
                        </a>

                    </div>

                </div>

            <?php } ?>

        </div>

    </div>
</div>

<script type="text/javascript">
  


   $(document).ready(function () {
        const searchQuery = "<?= $searchQuery ?>";

        const table = $("#item-table").DataTable({
            ajax: "<?= echo_uri('items/list_data') ?>",
            order: [[0, 'desc']],
            columns: [
                 { title: "User" },
            { title: "Auto Test" },
            { title: "mode" },
            { title: "Node ID" },
            { title: "Brand" },
            { title: "Brand logo" },
            { title: "Device Type" },
            { title: "model_number" },
            { title: "Product Name" },
            { title: "Device" },
            { title: "User ID" },
            { title: "Phone" },
            { title: "Internet" },

            { title: "BaudRate" },
            { title: "RSSI" },

            { title: "FW_Version" },   
            { title: "power" },
            { title: "latitude" },
            { title: "longitude" },
            { title: "signin_latitude" },
            { title: "signin_longitude" },
            { title: "Product Info" },
            { title: "APIs Info" },
            { title: "Control" },
            { title: "Chat" },
            { title: "Fw_Update" }            ]
        });

        if (searchQuery) {
            table.search(searchQuery).draw();
        }
    });


</script>
