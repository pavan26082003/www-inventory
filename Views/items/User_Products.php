<?php
session_start();
$user_id = $login_user->id ?? null;
$_SESSION['user_id'] = $user_id;

// Example product details fallback
$product_details = $product_details ?? [];
?>

<div id="page-content" class="page-wrapper clearfix">
    <div class="card">
        <h1>User & Product Details</h1>
        
        <div>
            <?php foreach ($product_details as $key => $value): ?>
                <div>
                    <strong><?= ucfirst(str_replace('_', ' ', $key)); ?>:</strong> <?= htmlspecialchars($value); ?><br>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="overflow: auto; display: flex; flex-direction: row;">
            <table id="item-table2" class="display" cellspacing="0" style="width: 30%; margin-right: 20px;"></table>
            <table id="item-table6" class="display" cellspacing="0" style="width: 100%; font-size: 16px; border: 2px solid grey;"></table>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    // Example object to populate table2
    const details = <?php echo json_encode($product_details); ?>;

    let $table2 = $('#item-table2');
    $.each(details, function (key, value) {
        let $row = $('<tr></tr>');
        $row.append($('<th></th>').text(key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())));
        $row.append($('<td></td>').text(value));
        $table2.append($row);
    });
});
</script>
