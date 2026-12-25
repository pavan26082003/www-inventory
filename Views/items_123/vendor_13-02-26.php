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
 <!-- //ADD THIS FOR SINGLE ACTION -->
<style>
    /* .table-responsive {
    overflow: visible !important;
}

.dropdown-menu {
    z-index: 9999 !important;
} */
.table-responsive {
    overflow: visible !important;
}

.dataTables_wrapper {
    overflow: visible !important;
}

#item-table td {
    position: relative; /* dropdown ko apne cell ke respect me dikhane ke liye */
}

.dropdown-menu {
    z-index: 1050 !important; /* bootstrap modal se bhi upar */
}

</style>
<div id="page-content" class="page-wrapper clearfix">
    <div class="card">
    <?php if(session()->has('error')): ?>
    <div class="alert alert-danger" role="alert">
        <?php echo session('error'); ?>
    </div>
<?php endif; ?>
<?php if(session()->has('success')): ?>
    <div class="alert alert-success" role="alert">
        <?php echo session('success'); ?>
    </div>
<?php endif; ?>
        <div class="page-title clearfix">
            <h1> <?php echo 'Model'; //echo $client_id; ?></h1>
          <div class="title-button-group">
                <?php
                echo '<div style="display:flex">';
echo '<div class="wrapper count-title d-flex"  id="addbrand" >';
echo '<div class="icon"><i class="icon-info"></i></div>';
echo '<div class="name">';
echo '<div class="download-link">';
echo '<a href="' . site_url('items/brand') . '" class="btn btn-primary" style="width:100px;background-color:rgb(47, 170, 47);border:none">ADD BRAND</a>';
echo '</div>';
echo '</div>';
echo '</div>';
 
echo '<div class="wrapper count-title d-flex" id="addproduct" style="margin-right:18px;">';
echo '<div class="icon"><i class="icon-info"></i></div>';
echo '<div class="name">';
echo '<div class="download-link">';
echo '<a href="' . site_url('items/product') . '" class="btn btn-primary" style="width:100px;background-color:rgb(47, 170, 47);border:none">ADD PRODUCT</a>';
echo '</div>';
echo '</div>';
echo '</div>';
 
 if($user_id !== '1'){
echo modal_anchor(get_uri("items/modal_vendorproduct"),'ADD MODEL', array("class" => "btn btn-default", "title" => 'Add Model', "style" => "background-color: rgb(47, 170, 47); color: white;")); 
}else{
echo modal_anchor(get_uri("items/modal_vendor_admin_product"),'ASSIGN MODEL', array("class" => "btn btn-default", "title" => 'Add Model', "style" => "background-color: rgb(47, 170, 47); color: white;"));
}
//echo modal_anchor(get_uri("items/modal_config"),'Add Config', array("class" => "btn btn-default", "title" => 'Add Config', "style" => "background-color: rgb(47, 170, 47); color: white;"));
//echo '<div class="wrapper count-title d-flex" id="addconfig" style="margin-right:18px;">';
//echo '<div class="icon"><i class="icon-info"></i></div>';
//echo '<div class="name">';
//echo '<div class="download-link">';
//echo '<a href="' . site_url('items/modal_config') . '" class="btn btn-primary" style="width:120px;background-color:rgb(47, 170, 47);border:none">PRODUCT CONFIG</a>';
//echo '</div>';
//echo '</div>';
//echo '</div>';


echo '<div class="wrapper count-title d-flex" id="addconfig" style="margin-right:18px;">';
echo '<div class="icon"><i class="icon-info"></i></div>';
echo '<div class="name">';
echo '<div class="download-link">';
echo '<a href="' . site_url('items/copy_api') . '" class="btn btn-primary" style="width:120px;background-color:rgb(47, 170, 47);border:none">Copy Api</a>';
echo '</div>';
echo '</div>';
echo '</div>';


?>
              
            </div> 
        </div>
        <div class="table-responsive">
            <table id="item-table" class="display" cellspacing="0" width="100%">            
            </table>
        </div>
    </div>
</div>


<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Bootstrap JS for dropdowns -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.1/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">



<script type="text/javascript">
$(document).ready(function () { 
    $("#item-table").appTable({
        source: '<?php echo_uri("items/list_data1vendor") ?>',
        order: [[0, 'desc']],
        filterDropdown: [
            {name: "category_id", class: "w200", options: <?php echo $categories_dropdown; ?>}
        ],
        columns: [
            {title: "Model Name"},
            // {title: "Brand Logo", "class": "text-center w100"},  
            // {title: "Modal Logo", "class": "text-center w100"},  
            {title: "Brand Name"},
            {title: "Product Name"},
            {title: "Model No"},
            {title: "<i data-feather='menu' class='icon-16'></i>", "class": "text-center option w100"}
        ],
        printColumns: [0, 1, 2, 3, 4, 5],
        xlsColumns: [0, 1, 2, 3, 4, 5]
    });

    // ✅ Dropdown close karna jab option click ho
    $(document).on("click", "#item-table .dropdown-menu a, #item-table .dropdown-menu button", function () {
        var $dropdown = $(this).closest(".dropdown");
        $dropdown.removeClass("show");
        $dropdown.find(".dropdown-menu").removeClass("show");
    });
});
</script>



