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
<?php
// Start the session if needed
session_start();

// Get the 'search' parameter from the URL
$searchQuery = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';
?>

<style>
    #page-content.ef-products-page { background: #f5f6fc; color: #161a2e; font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif; }
    #page-content.ef-products-page > .card { margin: 16px; padding: 16px 18px 8px; border: 1px solid #e9ebf3; border-radius: 8px; background: #fff; box-shadow: 0 1px 2px rgba(22, 26, 46, 0.04); }
    #page-content.ef-products-page h1 { margin: 0 0 12px; font-size: 22px; font-weight: 650; letter-spacing: -0.02em; }
    #item-table th { position: sticky; top: 0; z-index: 2; background: #fafbff; color: #81869b; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; }
    #page-content.ef-products-page .dataTables_filter input,
    #page-content.ef-products-page .dataTables_length select { border: 1px solid #e5e8f1; border-radius: 8px; min-height: 36px; }
</style>





<div id="page-content" class="page-wrapper clearfix ef-products-page">
    <div class="card">
        <!--div class="page-title clearfix"-->
            <!--div class="fixed-menu"-->
            <h1>Products</h1>
                        <!--div class="title-button-group"-->
                <!--?php echo modal_anchor(get_uri("items/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . 'Add Product', array("class" => "btn btn-default", "title" => 'Add Product')); ?>
            </div-->
        </div>
        <!--div class="table-responsive"-->
            
            <table id="item-table" class="display" cellspacing="0" width="100%">     
                    
            </table>
            </table>
            
        </div>
    </div>
</div>


  

<script type="text/javascript">
    $(document).ready(function () {
        // Retrieve the search query from PHP
        var searchQuery = "<?php echo $searchQuery; ?>";

        // Initialize DataTable
        var table = $("#item-table").DataTable({
            "ajax": "<?php echo_uri('items/list_data') ?>",
            "order": [[0, 'desc']],
            "columns": [
                {title: "User", className: "text-right w100"}, 
                {title: "Auto Test", className: "text-right w100"}, 
                {title: "mode", className: "text-right w100"},   
                {title: "Node ID"}, 
                {title: "Brand", className: "text-right w100"}, 
                {title: "Brand logo", className: "text-right w100"},     
                {title: "Device Type", className: "text-right w100"},
                {title: "model_number", className: "text-right w100"}, 
                {title: "Product Name", className: "text-right w100"}, 
                {title: "Device", className: "text-right w100"},
                {title: "User ID", className: "text-right w100"},
                {title: "Phone", className: "text-right w100"},
                {title: "Internet", className: "text-right w100"},
                {title: "power", className: "text-right w100"},
                {title: "latitude", className: "text-right w100"},
                {title: "longitude", className: "text-right w100"},
                {title: "signin_latitude", className: "text-right w100"},
                {title: "signin_longitude", className: "text-right w100"},
                {title: "node_latitude", className: "text-right w100"},
                {title: "node_longitude", className: "text-right w100"},
                {title: "Product Info", className: "text-right w100"},
                {title: "APIs Info", className: "text-right w100"},
                {title: "Control", className: "text-right w100"},
            ]
        });

        // Apply the search query
        if (searchQuery) {
            table.search(searchQuery).draw();
        }
    });
</script>


 
