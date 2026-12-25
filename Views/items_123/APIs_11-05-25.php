 
<?php 
if($user_type !== "User"){
$keys_to_remove = [
    "id", "device_type", "brandlogo", "product_image", "auto_testing", "model_number", "developer_name", "developer_id", "number_of_pages", 
    "page_names", "timestamp", "payload", "node_id", "module_type", "client_name", "client_id", 
    "user_name", "access_token", "request_id", "mac", "add_gateway", "is_added", 
    "secret_key", "req_status", "mob_device_token", "ipaddress", "current_devicetype", 
    "ping", "latitude", "longitude", "signin_latitude", "signin_longitude", "node_latitude", 
    "node_longitude", "phone", "email", "app_version", "fw_version", "add_node_time", 
    "ssid", "wifi_pwd", "auto_test", "selected", "SUID", "DUID", "UDP_CMD", "UDP_ACK", "MEDIA", 
    "Frame", "FID", "UserID", "SDUID_Enable", "UID_DATA"
];
}else{
$keys_to_remove = [
    "id", "device_type", "brandlogo", "product_image", "auto_testing", "model_number", "developer_name", "developer_id", "number_of_pages", 
    "page_names", "timestamp", "payload", "node_id", "module_type", "client_name", "client_id", 
    "user_name", "access_token", "request_id", "mac", "add_gateway", "is_added", 
    "secret_key", "req_status", "mob_device_token", "ipaddress", "current_devicetype", 
    "ping", "latitude", "longitude", "signin_latitude", "signin_longitude", "node_latitude", 
    "node_longitude", "phone", "email", "app_version", "fw_version", "add_node_time", 
    "ssid", "wifi_pwd", "auto_test", "TZ_properties", "BR_properties", "UMI_properties", "EC_properties", "CM_properties", 
    "TU_properties", "LC_properties", "display_properties", "selected", "SUID", "DUID", "UDP_CMD", "UDP_ACK", "MEDIA", 
    "Frame", "FID", "UserID", "SDUID_Enable", "UID_DATA"
];
 }
foreach ($keys_to_remove as $key) {
    unset($api_info[0][$key]);
}
 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Info</title>
    <style>
        :root {
            --primary-color: #4a6bff;
            --secondary-color: #f8f9ff;
            --border-color: #e0e3ff;
            --text-color: #333;
            --text-light: #666;
            --success-color: #28a745;
            --success-hover: #218838;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--secondary-color);
            color: var(--text-color);
            line-height: 1.6;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .api-info {
            padding: 25px;
        }
        
        .info-section {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
            align-items: center;
        }
        
        .row:last-child {
            border-bottom: none;
        }
        
        .key {
            font-weight: 600;
            width: 40%;
            color: var(--text-color);
        }
        
        .value {
            width: 60%;
            color: var(--text-light);
            word-break: break-word;
        }
        
        .checkbox-container {
            display: flex;
            align-items: center;
        }
        
        .checkbox-label {
            margin-left: 10px;
            color: var(--text-light);
        }
        
        .checkbox-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .form-footer {
            margin-top: 30px;
            text-align: right;
        }
        
        .submit-btn {
            background-color: var(--success-color);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .submit-btn:hover {
            background-color: var(--success-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--success-color);
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        @media (max-width: 768px) {
            .row {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .key, .value {
                width: 100%;
            }
            
            .value {
                margin-top: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            Device Information
        </div>
        
        <div class="api-info">
            <div class="info-section">
                <h3 class="section-title">General Information</h3>
                <?php  
                if($user_type == "User"){
                    foreach ($api_info[0] as $key => $value) {
                        echo "<div class='row'>";
                        echo "<div class='key'>" . htmlspecialchars($key) . "</div>";
                        echo "<div class='value'>" . htmlspecialchars($value) . "</div>";
                        echo "</div>";
                    }
                } else {
                    $property_keys = ["TZ_properties", "BR_properties", "UMI_properties", "EC_properties", "CM_properties", "TU_properties", "LC_properties", "display_properties"];
                    $regular_values = [];  
     
                    foreach ($api_info[0] as $key => $value) {
                        if (in_array($key, $property_keys)) {
                            continue;  
                        }
                        $regular_values[] = ['key' => htmlspecialchars($key), 'value' => htmlspecialchars($value)];
                    }
     
                    foreach ($regular_values as $item) {
                        echo "<div class='row'>";
                        echo "<div class='key'>" . $item['key'] . "</div>";
                        echo "<div class='value'>" . $item['value'] . "</div>";
                        echo "</div>";
                    }
                }
                ?> 
            </div>
            
            <?php if ($user_type != "User"): ?>
            <div class="info-section">
                <h3 class="section-title">Properties Configuration</h3>
                <?php echo form_open_multipart(get_uri("items/efactprod"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?>
                <form id="myForm" action="items.php" name="myForm" onsubmit="return validateForm()" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>" />
                    <input type="hidden" name="node_id" value="<?php echo $node_id; ?>" />
                    <input type="hidden" name="model_number" value="<?php echo $model_number; ?>" />
                    
                    <?php
                    $property_keys = ["TZ_properties", "BR_properties", "UMI_properties", "EC_properties", "CM_properties", "TU_properties", "LC_properties", "display_properties"];
                    foreach ($api_info[0] as $key => $value) {
                        if (in_array($key, $property_keys)) {
                            $is_checked = ($value == "read/write") ? "checked" : ""; 
                            echo "<div class='checkbox-row'>";
                            echo "<div class='key'>" . htmlspecialchars($key) . "</div>"; 
                            echo "<div class='value'>
                                    <label class='toggle-switch'>
                                        <input type='checkbox' name='" . htmlspecialchars($key) . "' class='property-checkbox' value='read/write' $is_checked onclick='updateStatus(this, \"$key\")'>
                                        <span class='slider'></span>
                                    </label>
                                    <input type='hidden' name='" . htmlspecialchars($key) . "' value='" . ($value == "read/write" ? "read/write" : "") . "'>
                                  </div>";
                            echo "</div>";
                        }
                    }
                    ?>
                    
                   </form>
                <?php echo form_close(); ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script> 
        function updateStatus(checkbox, key) { 
            var hiddenInput = checkbox.parentElement.parentElement.querySelector("input[type='hidden']");
            hiddenInput.value = checkbox.checked ? "read/write" : "";
        }
    </script>
</body>
</html>