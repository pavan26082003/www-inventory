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
        <h1>User&Product Details</h1>
        

             
            <div style="overflow: auto;display:flex;flex-direction:row">
                <table id="item-table2" class="display" cellspacing="0" width="0%" >            
                 
                </table>
                <table id="item-table6" class="display" cellspacing="0" width="100%" style="font-size:16px;border:2px solid grey;">            
                 
                </table>
            </div>
        </div>
    </div>
</div>


<script type="text/javascript">
$(document).ready(function () {
    
    var columnTitles = [
         
    ];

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






    var table = {
source: '<?php echo_uri("items/list_data_product") ?>',
order: [[0, 'desc']],
columns: columns
};

// Assuming "#item-table6" is a container element where the data will be displayed vertically
var $container = $("#item-table6");

$.getJSON(table.source, function(data) {
console.log(data); // Log the data to see its structure
$.each(data, function(index, row) {
    // Iterate over each property in the row object
    $.each(row, function(key, value) {
        $container.append("<div><strong>Category :</strong>"+ value[0] + "</div>");
        $container.append("<div><strong>Module Type :</strong>"+ value[1] + "</div>");
        $container.append("<div><strong>Vender Name :</strong>"+ value[2] + "</div>");
        $container.append("<div><strong>Vender ID :</strong>"+ value[3] + "</div>");
        $container.append("<div><strong>Mac :</strong>"+ value[4] + "</div>");
        $container.append("<div><strong>Request ID :</strong>"+ value[5] + "</div>");
        $container.append("<div><strong>IP Address :</strong>"+ value[6] + "</div>");
        $container.append("<div><strong>Time :</strong>"+ value[7] + "</div>");
        $container.append("<div><strong>Phone :</strong>"+ value[8] + "</div>");
        $container.append("<div><strong>Product Status :</strong>"+ value[9] + "</div>");
        $container.append("<div><strong>Current Device Status :</strong>"+ value[10] + "</div>");
        $container.append("<div><strong>Share User :</strong>"+ value[11] + "</div>");
        $container.append("<div><strong>User Priority :</strong>"+ value[12] + "</div>");
        $container.append("<div><strong>Email :</strong>"+ value[13] + "</div>");
        $container.append("<div><strong>App Version :</strong>"+ value[14] + "</div>");
        $container.append("<div><strong>Share Request ID :</strong>"+ value[15] + "</div>");
        $container.append("<div><strong>Connect Type :</strong>"+ value[16] + "</div>");
        $container.append("<div><strong>Share Request Status :</strong>"+ value[17] + "</div>");
        $container.append("<div><strong>Add Node Time :</strong>"+ value[18] + "</div>");
        $container.append("<div><strong>SSID :</strong>"+ value[19] + "</div>");
        $container.append("<div><strong>Wifi Password :</strong>"+ value[20] + "</div>");
        $container.append("<div><strong>Access Token :</strong>"+ value[21] + "</div>");
        
       

       


        $container.append("<div></div><br>");
    });
    // Add a line break after each row
    $container.append("<br>");
});
});







});

    
</script>
