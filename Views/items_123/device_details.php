<div id="page-content" class="page-wrapper clearfix">

    <div class="card p-4">

        <div class="text-center mb-4">
            <img src="https://via.placeholder.com/150"
                class="img-fluid rounded mb-3"
                style="max-height:150px;">

            <h2>
                <?= $item->device_type ?? '--' ?>
            </h2>

            <p><strong>Node ID:</strong> <?= $item->node_id ?? '--' ?> </p>

            <span class="badge-status <?= ($item->internet == 'true') ? 'online' : 'offline' ?>">
                <?= ($item->internet == 'true') ? 'Online' : 'Offline' ?>
            </span>
        </div>

        <hr>

        <h4 class="mb-3">Device Information</h4>

        <div class="row">

            <div class="col-md-6 mb-3">
                <strong>Product Name:</strong> <?= $item->model_name ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Device Type:</strong> <?= $item->device_type ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Model Number:</strong> <?= $item->model_number ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Brand:</strong> <?= $item->vendor_name ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Internet:</strong>
                <span class="badge-status <?= ($item->internet == 'true') ? 'online' : 'offline' ?>">
                    <?= ($item->internet == 'true') ? 'Online' : 'Offline' ?>
                </span>
            </div>

            <div class="col-md-6 mb-3">
                <strong>RSSI:</strong> <?= $item->RSSI ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>FW Version:</strong> <?= $item->fw_version ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>BaudRate:</strong> <?= $item->Baud_Rate ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Power:</strong> 
                <?= ($item->power == 'true') ? 'ON' : 'OFF' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Latitude:</strong> <?= $item->latitude ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Longitude:</strong> <?= $item->longitude ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>User ID:</strong> <?= $item->user_id ?? '--' ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Phone:</strong> <?= $item->phone ?? '--' ?>
            </div>

        </div>

        <hr>

        <h4 class="mb-3">Actions</h4>

        <div class="d-flex flex-wrap gap-4 mt-3 mb-4">

            <a href="<?= site_url('items/modal_productinfo/' . $item->node_id) ?>" class="btn btn-primary ef-btn ef-primary">
                Product Info
            </a>

            <a href="<?= site_url('items/modal_apisinfo/' . $item->node_id) ?>" class="btn btn-secondary ef-btn ef-secondary">
                APIs Info
            </a>

            <a href="<?= site_url('items/controlDisplayFunction/' . $item->model_number . '?node_id=' . $item->node_id . '&userid=' . $item->user_id) ?>" class="btn btn-warning ef-btn ef-warning">
                Control
            </a>

            <a href="<?= site_url('items/ChatDisplayFunction/DEVICE_MODEL?node_id=' . $item->node_id) ?>" class="btn btn-success ef-btn ef-success">
                Chat
            </a>

            <a href="<?= site_url('items/fw_update?node_id=' . $item->node_id) ?>" class="btn btn-danger ef-btn ef-danger">
                FW Update
            </a>

        </div>

    </div>

</div>