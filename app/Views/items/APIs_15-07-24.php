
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

<div id="page-content" class="page-wrapper clearfix">
    <div class="card">
        <h1>User & API Details</h1>
        <div>
            <?php foreach ($api_details as $key => $value): ?>
                <div><strong><?php echo ucfirst(str_replace('_', ' ', $key)); ?>:</strong> <?php echo htmlspecialchars($value); ?><br></div>
            <?php endforeach; ?>
        </div>

        <div style="overflow: auto;display:flex;flex-direction:row">
            <table id="item-table2" class="display" cellspacing="0" width="0%"></table>
            <table id="item-table6" class="display" cellspacing="0" width="100%" style="font-size:16px;border:2px solid grey;"></table>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    var columnTitles = [];

    var columns = [];
    $.each(columnTitles, function (index, title, value) {
        var newRow = $("<tr></tr>");
        newRow.append($("<th></th>").text("<?php echo '"+title+":' ?>"));
        newRow.append($("<td></td>").text(value));
        columns.push(newRow);
    });

    $.each(columns, function (index, row) {
        $('#item-table2').append(row);
    });
});
</script>

