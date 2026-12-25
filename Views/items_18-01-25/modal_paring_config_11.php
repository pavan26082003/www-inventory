<?php echo form_open(get_uri("items/save_paring_config"), array("id" => "file-form2", "class" => "general-form", "role" => "form")); ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Pairing Config</title>
</head>
<body>
    <h1>Save Pairing Configuration</h1>



    <!-- Form fields -->
    <label for="device_name">Device Name:</label>
    <input type="text" name="device_name" id="device_name" value="<?= set_value('device_name') ?>" required>
    <br>

    <label for="device_type">Device Type:</label>
    <input type="text" name="device_type" id="device_type" value="<?= set_value('device_type') ?>" required>
    <br>

    <label for="pairing_key">Pairing Key:</label>
    <input type="text" name="pairing_key" id="pairing_key" value="<?= set_value('pairing_key') ?>" required>
    <br>

    <!-- Submit button -->
    <button type="submit">Save Configuration</button>
</form>
</body>
</html>
