<?php
echo form_open_multipart(get_uri("items/saveconfig"), [
    "id"    => "copy-api-form",
    "class" => "general-form",
    "role"  => "form"
]);

/* -----------------------
   Model Dropdown
------------------------ */
$model_options = ['' => 'Select Model'];

if (!empty($models)) {
    foreach ($models as $m) {
        if (!empty($m['modelname'])) {
            $model_options[$m['modelname']] = $m['modelname'];
        }
    }
}

/* -----------------------
   Product Dropdown
------------------------ */
/*$product_options = ['None' => 'None'];


print_r($Products);

if (!empty($Products)) {
    foreach ($Products as $p) {
        if (!empty($p['product_name'])) {
            $product_options[$p['product_name']] = $p['product_name'];
        }
    }
}*/


$product_options = ['None' => 'None'];
$seen_products = [];

if (!empty($Products)) {
    foreach ($Products as $p) {

        $product = trim($p['product_type'] ?? '');

        if ($product === '') {
            continue;
        }

        // Case-insensitive uniqueness
        $key = strtolower($product);

        if (!isset($seen_products[$key])) {
            $seen_products[$key] = true;
            $product_options[$product] = $product;
        }
    }
}





/* -----------------------
   Page Name Dropdown
------------------------ */
/*$page_options = ['' => 'Select Page'];

print_r($page_name);

if (!empty($page_name)) {
    foreach ($page_name as $pg) {
        if (!empty($pg['page_name'])) {
            $page_options[$pg['page_name']] = $pg['page_name'];
        }
    }
}*/


$page_options = ['' => 'Select Page'];
$seen_pages = [];

if (!empty($page_name)) {
    foreach ($page_name as $pg) {

        $page = trim($pg['page_names'] ?? '');

        if ($page === '' || $page === '1') {
            continue; // ignore empty / junk values
        }

        $key = strtolower($page);

        if (!isset($seen_pages[$key])) {
            $seen_pages[$key] = true;
            $page_options[$page] = $page;
        }
    }
}








?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Copy API Configuration</title>

<style>
body {
    background:#f8f8f8;
    font-family: Arial, sans-serif;
}
.form-container {
    margin:40px auto;
    background:#fff;
    max-width:650px;
    padding:20px;
    box-shadow:0 0 10px rgba(0,0,0,0.1);
    border-radius:5px;
}
h1 {
    text-align:center;
    margin-bottom:30px;
}
.form-row {
    display:flex;
    align-items:center;
    margin:15px auto;
}
.form-row label {
    width:240px;
    text-align:right;
    margin-right:15px;
    font-weight:bold;
}
.form-row input,
.form-row select {
    flex:1;
    height:35px;
    padding:5px 10px;
}
.button-row {
    text-align:center;
    margin-top:30px;
}
.button-row button {
    width:120px;
    height:40px;
    background:#4CAF50;
    color:#fff;
    border:none;
    font-size:18px;
    border-radius:5px;
}
</style>
</head>

<body>
<div class="form-container">
<h1>Copy API Between Models</h1>

<div class="form-row">
<label>From Model Name:</label>
<select name="from_model" required>
<?php foreach ($model_options as $k => $v): ?>
<option value="<?= $k ?>"><?= $v ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="form-row">
<label>To Model Name:</label>
<select name="to_model" required>
<?php foreach ($model_options as $k => $v): ?>
<option value="<?= $k ?>"><?= $v ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="form-row">
<label>Existing Parameter:</label>
<input type="text" name="existing_param" required>
</div>

<div class="form-row">
<label>New Parameter Name:</label>
<input type="text" name="new_param" required>
</div>

<div class="form-row">
<label>New Product Name:</label>
<select name="new_product" required>
<?php foreach ($product_options as $k => $v): ?>
<option value="<?= $k ?>"><?= $v ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="form-row">
<label>Page Name:</label>
<select name="page_name" required>
<?php foreach ($page_options as $k => $v): ?>
<option value="<?= $k ?>"><?= $v ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="button-row">
<button type="submit">Copy</button>
</div>

</form>
</div>
</body>
</html>
