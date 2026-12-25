<!-- Bootstrap CSS (already included via custom theme) -->
<!-- Font Awesome & Roboto already linked -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
<style>
    .page-wrapper {
        padding: 30px;
        font-family: 'Roboto', sans-serif;
        background: linear-gradient(to right, #f0f2f5, #ffffff);
    }
    .card {
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        padding: 20px;
        background: #fff;
    }
    .page-title h1 {
        font-weight: 600;
        font-size: 28px;
        color: #333;
    }
    .btn.btn-default {
        background: #007bff;
        color: white;
        border-radius: 8px;
        padding: 8px 20px;
        transition: background 0.3s ease;
    }
    .btn.btn-default:hover {
        background: #0056b3;
    }
    table.display {
        border-collapse: collapse;
        width: 100%;
        margin-top: 20px;
        background-color: white;
    }
    table.display th,
    table.display td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    table.display th {
        background-color: #f8f9fa;
        font-weight: 600;
    }
</style>

<div id="page-content" class="page-wrapper clearfix">
    <div class="card animate__animated animate__fadeIn">
        <?php if(session()->has('error')): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo session('error'); ?>
            </div>
        <?php endif; ?>
        <div class="page-title clearfix">
            <h1><i class="fa fa-tags"></i> <?php echo 'Brand'; ?></h1>
            <div class="title-button-group">
                <?php echo modal_anchor(get_uri("items/modal_formbrand"), "<i data-feather='plus-circle' class='icon-16'></i> " . 'Add Brand', array("class" => "btn btn-default", "title" => 'Add Brand')); ?>
            </div> 
        </div>
        <div class="table-responsive">
            <table id="item-table" class="display" cellspacing="0" width="100%">            
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () { 
        $("#item-table").appTable({
            source: '<?php echo_uri("items/list_data30") ?>',
            order: [[0, 'desc']],
            filterDropdown: [
                {name: "category_id", class: "w200"}
            ],
            columns: [
                {title: "<?php echo 'Brand Name' ?>", "class": "w20p"},
                {title: "<?php echo 'Brand Logo' ?>", "class": "w20p"},
                {title: "<i data-feather='menu' class='icon-16'></i>", "class": "text-center option w100"}
            ],
            printColumns: [0, 1, 2],
            xlsColumns: [0, 1, 2]
        });
    });
</script>
