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
        <table id="item-table" class="display" cellspacing="0" width="100%"></table>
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
            { title: "power" },
            { title: "latitude" },
            { title: "longitude" },
            { title: "signin_latitude" },
            { title: "signin_longitude" },
            { title: "node_latitude" },
            { title: "node_longitude" },
            { title: "Product Info" },
            { title: "APIs Info" },
            { title: "Control" },
            { title: "Chat" },
            { title: "Enable Brand" }
            ]
        });

        if (searchQuery) {
            table.search(searchQuery).draw();
        }
    });


</script>