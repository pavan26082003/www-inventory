<!-- Google Font -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.4.4/dist/tailwind.min.css" rel="stylesheet">

<style>
body {
    background: radial-gradient(circle at top, #eef2ff 0%, #f8fafc 48%, #f4f6f9 100%);
    font-family: 'Poppins', sans-serif;
}

/* Card */
.card {
    border-radius: 32px;
    box-shadow: 0 28px 70px rgba(15,23,42,0.08);
    border: 1px solid rgba(148,163,184,0.18);
    background: rgba(255, 255, 255, 0.98);
    padding: 32px;
}

/* Page Title */
.page-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(148,163,184,0.16);
}

.page-title h2 {
    font-weight: 700;
    color: #0f172a;
    font-size: 1.8rem;
    letter-spacing: -0.03em;
}

.page-title small {
    display: block;
    margin-top: 6px;
    color: #475569;
    font-weight: 500;
}

/* Buttons */
.btn-gradient,
.btn-success-modern,
.btn-dark-modern {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-size: 0.95rem;
    font-weight: 600;
    padding: 11px 22px;
    border-radius: 14px;
    transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    text-decoration: none;
}

.btn-gradient {
    background: linear-gradient(135deg, #4e73df 0%, #10b981 100%);
    color: #ffffff;
    box-shadow: 0 18px 36px rgba(79,70,229,0.18);
}

.btn-gradient:hover {
    transform: translateY(-2px);
    box-shadow: 0 22px 44px rgba(79,70,229,0.24);
}

.btn-success-modern {
    background: linear-gradient(135deg, #22c55e 0%, #10b981 100%);
    color: #ffffff;
    box-shadow: 0 18px 36px rgba(16,185,129,0.18);
}

.btn-success-modern:hover {
    transform: translateY(-2px);
}

.btn-dark-modern {
    background: linear-gradient(135deg, #0f172a 0%, #334155 100%);
    color: #ffffff;
    box-shadow: 0 18px 36px rgba(15,23,42,0.16);
}

.btn-dark-modern:hover {
    transform: translateY(-2px);
}

/* Table */
.table-responsive {
    border-radius: 28px;
    overflow: hidden;
    border: 1px solid rgba(148,163,184,0.16);
    background: #ffffff;
}

#item-table thead {
    background: linear-gradient(90deg, #4e73df 0%, #10b981 100%);
    color: #ffffff;
}

#item-table thead th {
    padding: 16px 18px !important;
    font-weight: 700;
    border-bottom: none;
}

#item-table tbody tr {
    transition: background 0.2s ease, transform 0.2s ease;
}

#item-table tbody tr:hover {
    background: #f0f9ff !important;
    transform: translateX(1px);
}

#item-table tbody td {
    padding: 16px 18px;
    vertical-align: middle;
}

.dataTables_filter input {
    border-radius: 999px !important;
    padding: 10px 16px !important;
    border: 1px solid rgba(148,163,184,0.24) !important;
    box-shadow: 0 8px 20px rgba(15,23,42,0.06) !important;
}

.alert {
    border-radius: 18px;
    padding: 16px 18px;
    font-weight: 600;
    margin-bottom: 20px;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.dropdown-menu {
    border-radius: 20px;
    box-shadow: 0 24px 56px rgba(15,23,42,0.16);
    border: none;
    padding: 10px;
    z-index: 9999 !important;
}

.dropdown-menu a {
    padding: 10px 14px;
    border-radius: 12px;
    transition: background 0.2s ease;
}

.dropdown-menu a:hover {
    background: #eff6ff;
}

@media (max-width: 991px) {
    .page-title {
        flex-direction: column;
        align-items: flex-start;
    }
    .page-title .d-flex {
        width: 100%;
        justify-content: flex-start;
        flex-wrap: wrap;
    }
    .btn-gradient,
    .btn-success-modern,
    .btn-dark-modern {
        width: 100%;
    }
}
</style>

<?php
$user_id = $login_user->id;
session_start();
$_SESSION['user_id'] = $user_id;
?>

<div id="page-content" class="page-wrapper clearfix px-4 py-6">
    <div class="card">

        <?php if(session()->has('error')): ?>
            <div class="alert alert-danger"><?= session('error'); ?></div>
        <?php endif; ?>

        <?php if(session()->has('success')): ?>
            <div class="alert alert-success"><?= session('success'); ?></div>
        <?php endif; ?>

        <!-- Header -->
        <div class="page-title">
            <div>
                <h2>Efactor Model Management</h2>
                <small class="text-muted">Manage Brands, Products & Models</small>
            </div>

            <div class="d-flex gap-3 flex-wrap items-center">
                <a href="<?= site_url('items/brand') ?>" class="btn btn-gradient">Add Brand</a>
                <a href="<?= site_url('items/product') ?>" class="btn btn-gradient">Add Product</a>

                <?php if($user_id !== '1'){ ?>
                    <?= modal_anchor(
                        get_uri("items/modal_vendorproduct"),
                        'Add Model',
                        ["class" => "btn btn-success-modern"]
                    ); ?>
                <?php } else { ?>
                    <?= modal_anchor(
                        get_uri("items/modal_vendor_admin_product"),
                        'Assign Model',
                        ["class" => "btn btn-success-modern"]
                    ); ?>
                <?php } ?>

                <a href="<?= site_url('items/copy_api') ?>" class="btn btn-dark-modern">Copy API</a>
            </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table id="item-table" class="display" width="100%"></table>
        </div>

    </div>
</div>

<!-- Bootstrap -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.1/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
$(document).ready(function () {

    $("#item-table").appTable({
        source: '<?php echo_uri("items/list_data1vendor") ?>',
        order: [[0, 'desc']],
        filterDropdown: [
            {name: "category_id", class: "w200", options: <?php echo $categories_dropdown; ?>}
        ],
        columns: [
            {title: "Model Name"},
            {title: "Brand Name"},
            {title: "Product Name"},
            {title: "Model No"},
            {title: "Version"},      // ✅ NEW
            {title: "Batch"},        // ✅ NEW
            {title: "<i class='fa fa-cogs'></i>", class: "text-center option w100"}
        ],
        printColumns: [0,1,2,3,4,5,6,7],
        xlsColumns: [0,1,2,3,4,5,6,7]
    });

    /* PERFECT DROPDOWN CONTROL */
    $(document).on("click", ".dropdown-toggle", function (e) {
        e.stopPropagation();
        $(".dropdown-menu").removeClass("show");
        $(this).next(".dropdown-menu").addClass("show");
    });

    $(document).on("click", function () {
        $(".dropdown-menu").removeClass("show");
    });

});
</script>


