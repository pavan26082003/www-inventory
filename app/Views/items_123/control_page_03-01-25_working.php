<?php
// Initialize variables
$response = $response ?? '';
$jsonResponse = $jsonResponse ?? '';
$components = $components ?? [];

$data = json_decode($response, true) ?? [];
$data2 = json_decode($jsonResponse, true) ?? [];
$additionalData = $components['additionalData'] ?? [];

$node_id = $additionalData['node_id'] ?? null;
$modelNumber = $additionalData['modelNumber'] ?? null;
$pageNo = $additionalData['pageNo'] ?? null;
$userID = $additionalData['userID'] ?? null;

// Handle status page API call
$apiResponse = null;
$deviceStatus = null;
$errorMessage = null;

if ($pageNo === 'Status' && $node_id) {
    try {
        $apiUrl = "https://efactor.tech/v8/api.php?action=auto_get_nodes_params&node_id=$node_id&device_id=$node_id";
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        
        $apiResponse = curl_exec($ch);
        
        if (curl_errno($ch)) {
            throw new Exception('API request failed: ' . curl_error($ch));
        }
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("API returned HTTP status $httpCode");
        }
        
        $deviceStatus = json_decode($apiResponse, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response: ' . json_last_error_msg());
        }
        
    } catch (Exception $e) {
        $errorMessage = "Error: " . $e->getMessage();
    }
}

// Helper function to extract component parameters
function extractComponentParams($component) {
    $result = [
        'ui_type' => '',
        'default_name' => '',
        'parameter_id' => '',
        'value' => '',
        'ui_permission' => '',
        'slider_step' => '',
        'range_min' => '',
        'range_max' => '',
        'dropdown_map' => []
    ];
    
    if ($component['Field_description'] === "Data") {
        $cmd_names = explode(',', $component['Field_description'] ?? '');
        $ui_types = explode(',', $component['ui_type'] ?? '');
        $ui_descriptions = explode(',', $component['ui_description'] ?? '');
        
        $position = array_search("Data", $cmd_names);
        
        if ($position !== false) {
            $result['ui_type'] = $ui_types[$position] ?? '';
            $result['default_name'] = $component['default_name'] ?? '';
            $result['parameter_id'] = $component['parameter_id'] ?? '';
            $result['slider_step'] = $component['cmd_sliderstepvalue'] ?? '';
            $result['range_min'] = $component['display_value']['min'] ?? '';
            $result['range_max'] = $component['display_value']['max'] ?? '';
            $result['ui_permission'] = $ui_descriptions[$position] ?? '';
        }
    }
    
    return $result;
}

// Helper function to get parameter values from API response
function getParameterValue($default_name, $params, $component = null) {
    if (isset($params[$default_name])) {
        return $params[$default_name];
    }
    
    // Check if there's a display name mapping in the API response
    $displayName = $default_name;
    
    // Try to find the parameter with different naming conventions
    foreach ($params as $key => $value) {
        // Try exact match
        if (strtolower(trim($key)) === strtolower(trim($default_name))) {
            return $value;
        }
        
        // Try removing spaces and special characters
        $cleanKey = preg_replace('/[^a-zA-Z0-9]/', '', $key);
        $cleanDefault = preg_replace('/[^a-zA-Z0-9]/', '', $default_name);
        
        if (strtolower($cleanKey) === strtolower($cleanDefault)) {
            return $value;
        }
    }
    
    // If no match found, return the component's default value
    if ($component && isset($component['asperui_value'])) {
        return $component['asperui_value'];
    }
    
    return '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Device Control Panel - <?php echo htmlspecialchars($pageNo ?? 'Dashboard'); ?></title>
    
    <!-- Material Design Components -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/material-components-web/11.0.0/material-components-web.min.css">
    
    <style>
        :root {
            --mdc-theme-primary: #6200ee;
            --mdc-theme-secondary: #6200ee;
            --mdc-theme-surface: #ffffff;
            --mdc-theme-background: #f5f5f5;
            
            --card-bg: #ffffff;
            --card-border: #e0e0e0;
            --card-shadow: 0 2px 4px rgba(0,0,0,0.1);
            --spacing-xs: 8px;
            --spacing-sm: 16px;
            --spacing-md: 24px;
            --spacing-lg: 32px;
            --border-radius: 8px;
        }
        
        body {
            background-color: var(--mdc-theme-background);
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            color: #333;
        }
        
        /* Layout */
        .main-content {
            padding: 80px var(--spacing-md) var(--spacing-md);
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Device Info Banner */
        .device-info-banner {
            background: linear-gradient(135deg, var(--mdc-theme-primary), #3700b3);
            color: white;
            border-radius: var(--border-radius);
            padding: var(--spacing-md);
            margin-bottom: var(--spacing-md);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .device-info-content h2 {
            margin: 0 0 var(--spacing-xs);
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        }
        
        .device-meta {
            display: flex;
            gap: var(--spacing-md);
            flex-wrap: wrap;
        }
        
        .device-meta-item {
            background: rgba(255, 255, 255, 0.1);
            padding: 4px 12px;
            border-radius: 16px;
            font-size: 0.9rem;
        }
        
        .status-summary {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: var(--spacing-xs);
        }
        
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 12px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
        }
        
        .status-indicator.active {
            background: rgba(76, 175, 80, 0.2);
            color: #4CAF50;
        }
        
        .last-updated {
            font-size: 0.85rem;
            opacity: 0.9;
        }
        
        /* Console Section */
        .console-section {
            margin-bottom: var(--spacing-md);
        }
        
        .console-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-sm);
        }
        
        .console-header h3 {
            margin: 0;
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        }
        
        .console-actions {
            display: flex;
            gap: var(--spacing-xs);
        }
        
        .console-card {
            padding: 0;
            overflow: hidden;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
        }
        
        .console-content {
            padding: var(--spacing-md);
            max-height: 400px;
            overflow-y: auto;
            background: #fafafa;
            border-bottom: 1px solid var(--card-border);
        }
        
        .console-message {
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
            padding: var(--spacing-xs) var(--spacing-sm);
            border-radius: 4px;
            margin-bottom: var(--spacing-sm);
        }
        
        .console-message.info {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .console-message.error {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .console-message.success {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .console-json {
            background: #263238;
            color: #eceff1;
            padding: var(--spacing-md);
            border-radius: 4px;
            overflow-x: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            margin: var(--spacing-sm) 0;
        }
        
        .display-value {
            background: white;
            border: 1px solid var(--card-border);
            border-radius: 4px;
            padding: var(--spacing-sm);
            margin-top: var(--spacing-sm);
        }
        
        .display-label {
            font-weight: 500;
            margin-bottom: 4px;
            color: #666;
        }
        
        .display-content {
            font-family: 'Courier New', monospace;
            padding: 8px;
            background: #f5f5f5;
            border-radius: 4px;
        }
        
        .console-input-section {
            display: flex;
            gap: var(--spacing-sm);
            padding: var(--spacing-md);
            background: white;
        }
        
        .console-input-section .mdc-text-field {
            flex: 1;
        }
        
        /* Control Grid */
        .control-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: var(--spacing-md);
        }
        
        .control-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .control-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .control-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--spacing-sm);
            border-bottom: 1px solid var(--card-border);
        }
        
        .control-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 500;
        }
        
        .permission-badge {
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 10px;
            background: #e0e0e0;
            color: #666;
        }
        
        .permission-badge.read-write {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .permission-badge.read {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .control-body {
            padding: var(--spacing-sm);
        }
        
        .control-footer {
            padding: var(--spacing-sm);
            border-top: 1px solid var(--card-border);
            display: flex;
            justify-content: flex-end;
        }
        
        /* Component Specific Styles */
        .toggle-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
        }
        
        .toggle-label {
            flex-grow: 1;
            margin-right: 20px;
        }
        
        .toggle-status {
            margin-left: 12px;
            font-weight: 500;
            min-width: 40px;
        }
        
        .toggle-status.on {
            color: #4CAF50;
        }
        
        .toggle-status.off {
            color: #F44336;
        }
        
        .slider-container {
            display: flex;
            flex-direction: column;
            gap: var(--spacing-xs);
        }
        
        .slider-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .slider-value {
            font-weight: 500;
            color: var(--mdc-theme-primary);
            min-width: 40px;
            text-align: right;
        }
        
        /* Simple Slider Styles (without MDC complexity) */
        .simple-slider {
            width: 100%;
            margin: 16px 0;
        }
        
        .simple-slider input[type="range"] {
            width: 100%;
            height: 4px;
            -webkit-appearance: none;
            appearance: none;
            background: #e0e0e0;
            border-radius: 2px;
            outline: none;
        }
        
        .simple-slider input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--mdc-theme-primary);
            cursor: pointer;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .simple-slider input[type="range"]::-moz-range-thumb {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--mdc-theme-primary);
            cursor: pointer;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .simple-slider-track {
            position: relative;
            width: 100%;
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            margin-top: 8px;
        }
        
        .simple-slider-fill {
            position: absolute;
            height: 100%;
            background: var(--mdc-theme-primary);
            border-radius: 2px;
        }
        
        .dropdown-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 12px 0;
        }
        
        .color-palette-container {
            margin: 16px 0;
        }
        
        .colorPaletteBar {
            position: relative;
            width: 100%;
            height: 24px;
            border-radius: 12px;
            background: linear-gradient(to right, 
                #ff0000, #ffff00, #00ff00, #00ffff, #0000ff, #ff00ff, #ff0000, #ffffff);
            margin: 12px 0;
            cursor: pointer;
        }
        
        .colorPaletteBar .selector {
            width: 32px;
            height: 32px;
            position: absolute;
            border-radius: 50%;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            top: -4px;
            transform: translateX(-50%);
            cursor: pointer;
            z-index: 2;
        }
        
        .button-container {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }
        
        .mdc-button {
            border-radius: 24px;
            padding: 0 24px;
            height: 48px;
            font-weight: 500;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content {
                padding: 72px var(--spacing-sm) var(--spacing-sm);
            }
            
            .control-grid {
                grid-template-columns: 1fr;
            }
            
            .device-info-banner {
                flex-direction: column;
                align-items: flex-start;
                gap: var(--spacing-sm);
            }
            
            .status-summary {
                align-self: flex-start;
            }
        }
        
        /* Scrollbar styling */
        .console-content::-webkit-scrollbar {
            width: 8px;
        }
        
        .console-content::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        .console-content::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }
        
        .console-content::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
    </style>
</head>
<body>
    <div class="mdc-drawer-app-content">
        <!-- Top App Bar -->
        <header class="mdc-top-app-bar">
            <div class="mdc-top-app-bar__row">
                <section class="mdc-top-app-bar__section mdc-top-app-bar__section--align-start">
                    <button class="material-icons mdc-top-app-bar__navigation-icon mdc-icon-button">menu</button>
                    <span class="mdc-top-app-bar__title">Efactor SmartThings</span>
                </section>
                <section class="mdc-top-app-bar__section mdc-top-app-bar__section--align-end">
                    <span class="device-status-badge">
                        <i class="material-icons">device_hub</i>
                        <span><?php echo htmlspecialchars($pageNo ?? 'Dashboard'); ?></span>
                    </span>
                </section>
            </div>
        </header>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Device Info Banner -->
            <div class="device-info-banner">
                <div class="device-info-content">
                    <h2>
                        <i class="material-icons">devices</i>
                        Device Control Panel
                    </h2>
                    <div class="device-meta">
                        <span class="device-meta-item">
                            <strong>Device ID:</strong> <?php echo htmlspecialchars($node_id ?? 'N/A'); ?>
                        </span>
                        <span class="device-meta-item">
                            <strong>Model:</strong> <?php echo htmlspecialchars($modelNumber ?? 'N/A'); ?>
                        </span>
                        <span class="device-meta-item">
                            <strong>Page:</strong> <?php echo htmlspecialchars($pageNo ?? 'N/A'); ?>
                        </span>
                    </div>
                </div>
                
                <?php if ($pageNo === 'Status' && isset($deviceStatus)): ?>
                <div class="status-summary">
                    <div class="status-indicator active">
                        <i class="material-icons">check_circle</i>
                        <span>Online</span>
                    </div>
                    <div class="last-updated">
                        Last updated: <?php echo date('H:i:s'); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Console Section for Status Page -->
            <?php if ($pageNo === 'Status'): ?>
            <div class="console-section">
                <div class="console-header">
                    <h3>
                        <i class="material-icons">terminal</i>
                        Device Status Console
                    </h3>
                    <div class="console-actions">
                        <button class="mdc-button mdc-button--outlined refresh-status">
                            <i class="material-icons">refresh</i>
                            Refresh
                        </button>
                        <button class="mdc-button mdc-button--outlined clear-console">
                            <i class="material-icons">clear_all</i>
                            Clear
                        </button>
                    </div>
                </div>
                
                <div class="mdc-card console-card">
                    <div class="console-content" id="status-console">
                        <?php if (isset($errorMessage)): ?>
                            <div class="console-message error">
                                <i class="material-icons">error</i>
                                <span><?php echo htmlspecialchars($errorMessage); ?></span>
                            </div>
                        <?php elseif (isset($deviceStatus)): ?>
                            <div class="console-message info">
                                <i class="material-icons">info</i>
                                <span>Status fetched successfully at <?php echo date('Y-m-d H:i:s'); ?></span>
                            </div>
                            
                            <pre class="console-json"><?php 
                                echo htmlspecialchars(json_encode($deviceStatus, JSON_PRETTY_PRINT));
                            ?></pre>
                            
                            <?php if (isset($deviceStatus['fan_7E0005E8']['Status']['Display'])): ?>
                            <div class="display-value">
                                <div class="display-label">Display Value:</div>
                                <div class="display-content">
                                    <?php echo htmlspecialchars($deviceStatus['fan_7E0005E8']['Status']['Display']); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="console-message info">
                                <i class="material-icons">info</i>
                                <span>No status data available. Click Refresh to fetch current status.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="console-input-section">
                        <div class="mdc-text-field mdc-text-field--outlined mdc-text-field--with-trailing-icon">
                            <input type="text" 
                                   class="mdc-text-field__input console-input" 
                                   id="console-command"
                                   placeholder="Enter command (e.g., get_status, get_params)">
                            <div class="mdc-notched-outline">
                                <div class="mdc-notched-outline__leading"></div>
                                <div class="mdc-notched-outline__notch">
                                    <label class="mdc-floating-label">Console Command</label>
                                </div>
                                <div class="mdc-notched-outline__trailing"></div>
                            </div>
                            <i class="material-icons mdc-text-field__icon">keyboard_return</i>
                        </div>
                        <button class="mdc-button mdc-button--raised send-command">
                            <span class="mdc-button__label">Execute</span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Control Components Grid -->
            <div class="control-grid">
                <?php if (isset($data['node_details']) && is_array($data['node_details'])): ?>
                    <?php 
                    $node2 = null;
                    $page = null;
                    $modelNumber = null;
                    
                    foreach ($components as $comp):
                        $node2 = $comp['node_id'] ?? null;
                        $page = $comp['pageNo'] ?? null;
                        $modelNumber = $comp['modelNumber'] ?? null;
                    endforeach;
                    
                    // Debug: Show what we're looking for
                    echo "<!-- Debug: Looking for node_id: " . htmlspecialchars($node2 ?? 'null') . " -->\n";
                    echo "<!-- Debug: Looking for page: " . htmlspecialchars($page ?? 'null') . " -->\n";
                    ?>
                    
                    <?php foreach ($data['node_details'] as $node): ?>
                        <?php if (isset($node2) && $node2 === $node['id']): ?>
                            <?php
                            $pages_array = $node['config']['devices'][0]['pages'] ?? [];
                            $params = [];
                            
                            // Extract parameters from API response
                            if (isset($data2['url']) && $data2['url'] == 'action=auto_get_nodes_params') {
                                // Find the page data in the response
                                foreach ($data2 as $key => $value) {
                                    if (is_array($value)) {
                                        // Check for exact page match first
                                        if (isset($value[$page])) {
                                            $params = $value[$page];
                                            break;
                                        }
                                        
                                        // Check for page with suffix (like "Page1.Operation")
                                        foreach ($value as $pageKey => $pageData) {
                                            if (strpos($pageKey, $page) === 0) {
                                                $params = $pageData;
                                                break 2;
                                            }
                                        }
                                        
                                        // Check if the array contains any page data
                                        foreach ($value as $pageKey => $pageData) {
                                            if (is_array($pageData) && !empty($pageData)) {
                                                $params = $pageData;
                                                break 2;
                                            }
                                        }
                                    }
                                }
                            }
                            
                            // Debug: Show what parameters we found
                            echo "<!-- Debug: Found " . count($params) . " parameters -->\n";
                            if (!empty($params)) {
                                echo "<!-- Debug: Parameters: " . htmlspecialchars(json_encode($params)) . " -->\n";
                            }
                            ?>
                            
                            <?php foreach ($pages_array as $pageKey => $pageData): ?>
                                <?php if ($page === $pageKey): ?>
                                    <?php foreach ($pageData as $frame): ?>
                                        <?php foreach ($frame['frame']['commands'] ?? [] as $component): ?>
                                            <?php if ($component['Field_description'] === "Data" && ($component['ui_type'] ?? '') !== "None"): ?>
                                                <?php 
                                                $compParams = extractComponentParams($component);
                                                
                                                // Get parameter value using the helper function
                                                $paramValue = getParameterValue($compParams['default_name'], $params, $component);
                                                
                                                // Debug: Show component info
                                                echo "<!-- Debug Component: " . htmlspecialchars($compParams['default_name']) . " = " . htmlspecialchars($paramValue) . " -->\n";
                                                ?>
                                                
                                                <div class="control-card <?php echo htmlspecialchars($compParams['ui_type']); ?>">
                                                    <div class="control-header">
                                                        <h4 class="control-title">
                                                            <?php echo htmlspecialchars($compParams['default_name']); ?>
                                                        </h4>
                                                        <?php if ($compParams['ui_permission']): ?>
                                                            <span class="permission-badge <?php echo strtolower(str_replace('/', '-', $compParams['ui_permission'])); ?>">
                                                                <?php echo htmlspecialchars($compParams['ui_permission']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="control-body">
                                                        <!-- Toggle Switch -->
                                                        <?php if ($compParams['ui_type'] === 'Toggle Switch'): ?>
                                                            <?php
                                                            $ui_dropdown = $component['asperui'] ?? [];
                                                            $ui_dropdown_value = $component['asperui_values'] ?? [];
                                                            $dropdown_map = array_combine($ui_dropdown_value, $ui_dropdown);
                                                            
                                                            $value2 = $paramValue;
                                                            $value3 = empty($value2) ? "00" : $value2;
                                                            $displayValue = $dropdown_map[$value3] ?? 'false';
                                                            $isChecked = ($displayValue === 'true');
                                                            ?>
                                                            <div class="toggle-wrapper">
                                                                <span class="toggle-label"><?php echo htmlspecialchars($compParams['default_name']); ?></span>
                                                                <div class="mdc-switch" data-switch-id="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                    <div class="mdc-switch__track"></div>
                                                                    <div class="mdc-switch__thumb-underlay">
                                                                        <div class="mdc-switch__thumb">
                                                                            <input type="checkbox" 
                                                                                   id="<?php echo htmlspecialchars($compParams['default_name']); ?>" 
                                                                                   class="mdc-switch__native-control" 
                                                                                   role="switch" 
                                                                                   <?php echo $isChecked ? 'checked' : ''; ?>>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <span id="switchValueDisplay-<?php echo htmlspecialchars($compParams['default_name']); ?>" 
                                                                      class="toggle-status <?php echo $isChecked ? 'on' : 'off'; ?>">
                                                                    <?php echo $isChecked ? 'ON' : 'OFF'; ?>
                                                                </span>
                                                            </div>
                                                        
                                                        <!-- Slider -->
                                                        <?php elseif ($compParams['ui_type'] === 'Slider' || $compParams['ui_type'] === 'Brightness Slider' || 
                                                                   $compParams['ui_type'] === 'CCT Slider' || $compParams['ui_type'] === 'Saturation Slider'): ?>
                                                            <?php 
                                                            $ui_step_value = explode(',', $component['slider_step_value'] ?? '');
                                                            $ui_range_min_value = explode(',', $component['display_value']['min'] ?? '');
                                                            $ui_range_max_value = explode(',', $component['display_value']['max'] ?? '');
                                                            
                                                            $ui_step = $ui_step_value[0] ?? '1';
                                                            $ui_range_min = $ui_range_min_value[0] ?? '0';
                                                            $ui_range_max = $ui_range_max_value[0] ?? '100';
                                                            
                                                            $value = is_numeric($paramValue) ? floatval($paramValue) : $ui_range_min;
                                                            $value = max($ui_range_min, min($ui_range_max, $value));
                                                            ?>
                                                            <div class="slider-container">
                                                                <div class="slider-header">
                                                                    <label class="control-title" for="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                        <?php echo htmlspecialchars($compParams['default_name']); ?>
                                                                    </label>
                                                                    <span id="sliderValueDisplay-<?php echo htmlspecialchars($compParams['default_name']); ?>" class="slider-value">
                                                                        <?php echo htmlspecialchars($value); ?>
                                                                    </span>
                                                                </div>
                                                                <div class="simple-slider">
                                                                    <input type="range" 
                                                                           class="slider-input"
                                                                           id="slider-<?php echo htmlspecialchars($compParams['default_name']); ?>"
                                                                           min="<?php echo htmlspecialchars($ui_range_min); ?>" 
                                                                           max="<?php echo htmlspecialchars($ui_range_max); ?>"
                                                                           value="<?php echo htmlspecialchars($value); ?>" 
                                                                           step="<?php echo htmlspecialchars($ui_step); ?>"
                                                                           data-param="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                    <div class="simple-slider-track">
                                                                        <div class="simple-slider-fill" id="fill-<?php echo htmlspecialchars($compParams['default_name']); ?>"></div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        
                                                        <!-- Airflow Slider -->
                                                        <?php elseif ($compParams['ui_type'] === 'Airflow Slider'): ?>
                                                            <?php 
                                                            $ui_step_value = explode(',', $component['slider_step_value'] ?? '');
                                                            $ui_range_min_value = explode(',', $component['display_value']['min'] ?? '');
                                                            $ui_range_max_value = explode(',', $component['display_value']['max'] ?? '');
                                                            
                                                            $ui_step = $ui_step_value[0] ?? '1';
                                                            $ui_range_min = $ui_range_min_value[0] ?? '0';
                                                            $ui_range_max = $ui_range_max_value[0] ?? '100';
                                                            $value = is_numeric($paramValue) ? floatval($paramValue) : $ui_range_min;
                                                            $value = max($ui_range_min, min($ui_range_max, $value));
                                                            ?>
                                                            <div class="slider-container">
                                                                <div class="slider-header">
                                                                    <label class="control-title" for="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                        <?php echo htmlspecialchars($compParams['default_name']); ?>
                                                                    </label>
                                                                    <span id="sliderValueDisplay-<?php echo htmlspecialchars($compParams['default_name']); ?>" class="slider-value">
                                                                        <?php echo htmlspecialchars($value); ?>
                                                                    </span>
                                                                </div>
                                                                <div class="fan-speed-icons" style="display: flex; align-items: center; gap: 16px; margin: 16px 0;">
                                                                    <img class="fan-speed-icon" src="https://efactor.tech/factor_17-05/files/home/lowspd.png" alt="Low Speed" style="width: 60px; height: 60px;">
                                                                    <div class="simple-slider" style="flex-grow: 1;">
                                                                        <input type="range" 
                                                                               class="slider-input"
                                                                               id="slider-<?php echo htmlspecialchars($compParams['default_name']); ?>"
                                                                               min="<?php echo htmlspecialchars($ui_range_min); ?>" 
                                                                               max="<?php echo htmlspecialchars($ui_range_max); ?>"
                                                                               value="<?php echo htmlspecialchars($value); ?>" 
                                                                               step="<?php echo htmlspecialchars($ui_step); ?>"
                                                                               data-param="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                        <div class="simple-slider-track">
                                                                            <div class="simple-slider-fill" id="fill-<?php echo htmlspecialchars($compParams['default_name']); ?>"></div>
                                                                        </div>
                                                                    </div>
                                                                    <img class="fan-speed-icon" src="https://efactor.tech/factor_17-05/files/home/highspd.png" alt="High Speed" style="width: 60px; height: 60px;">
                                                                </div>
                                                            </div>
                                                        
                                                        <!-- Drop Down -->
                                                        <?php elseif ($compParams['ui_type'] === 'Drop Down' && $compParams['default_name'] !== 'Recipe' && $compParams['default_name'] !== 'direction'): ?>
                                                            <?php
                                                            $ui_dropdown = $component['asperui'] ?? [];
                                                            $ui_dropdown_value = $component['asperui_values'] ?? [];
                                                            $dropdown_map = array_combine($ui_dropdown_value, $ui_dropdown);
                                                            
                                                            $value2 = $paramValue;
                                                            $value3 = $value2;
                                                            $value = $dropdown_map[$value3] ?? '';
                                                            ?>
                                                            <div class="dropdown-container">
                                                                <div class="label-container">
                                                                    <label class="control-title" for="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                        <?php echo htmlspecialchars($compParams['default_name']); ?>
                                                                    </label>
                                                                </div>
                                                                <div class="mdc-select mdc-select--filled" id="select-<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                    <div class="mdc-select__anchor" role="button" aria-haspopup="listbox" aria-expanded="false">
                                                                        <span class="mdc-select__ripple"></span>
                                                                        <span class="mdc-select__selected-text"><?php echo htmlspecialchars($value); ?></span>
                                                                        <span class="mdc-select__dropdown-icon">
                                                                            <svg class="mdc-select__dropdown-icon-graphic" viewBox="7 10 10 5" focusable="false">
                                                                                <polygon class="mdc-select__dropdown-icon-inactive" stroke="none" fill-rule="evenodd" points="7 10 12 15 17 10"></polygon>
                                                                                <polygon class="mdc-select__dropdown-icon-active" stroke="none" fill-rule="evenodd" points="7 15 12 10 17 15"></polygon>
                                                                            </svg>
                                                                        </span>
                                                                    </div>
                                                                    <div class="mdc-select__menu mdc-menu mdc-menu-surface mdc-menu-surface--fullwidth">
                                                                        <ul class="mdc-list" role="listbox">
                                                                            <?php foreach ($dropdown_map as $key => $option): ?>
                                                                                <?php $isSelected = ($option === $value); ?>
                                                                                <li class="mdc-list-item <?php echo $isSelected ? 'mdc-list-item--selected' : ''; ?>" 
                                                                                    role="option" aria-selected="<?php echo $isSelected ? 'true' : 'false'; ?>" 
                                                                                    data-value="<?php echo htmlspecialchars($key); ?>">
                                                                                    <span class="mdc-list-item__ripple"></span>
                                                                                    <span class="mdc-list-item__text"><?php echo htmlspecialchars($option); ?></span>
                                                                                </li>
                                                                            <?php endforeach; ?>
                                                                        </ul>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        
                                                        <!-- Button -->
                                                        <?php elseif ($compParams['ui_type'] === 'Button'): ?>
                                                            <div class="button-container">
                                                                <button class="mdc-button mdc-button--raised dynamic-action-button" 
                                                                        data-action="<?php echo htmlspecialchars($component['asperui_value'] ?? ''); ?>">
                                                                    <span class="mdc-button__label"><?php echo htmlspecialchars($compParams['default_name']); ?></span>
                                                                </button>
                                                            </div>
                                                        
                                                        <!-- Text Input -->
                                                        <?php elseif ($compParams['ui_type'] === 'Enter Text'): ?>
                                                            <div class="text-input-container">
                                                                <label class="control-title" for="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                    Hexa Text
                                                                </label>
                                                                <div class="mdc-text-field mdc-text-field--outlined" style="width: 100%;">
                                                                    <input type="text" 
                                                                           class="mdc-text-field__input" 
                                                                           id="<?php echo htmlspecialchars($compParams['default_name']); ?>" 
                                                                           placeholder="Enter data here"
                                                                           value="<?php echo htmlspecialchars($paramValue); ?>"
                                                                           <?php echo $compParams['ui_permission'] === 'Read' ? 'disabled' : ''; ?>>
                                                                    <div class="mdc-notched-outline">
                                                                        <div class="mdc-notched-outline__leading"></div>
                                                                        <div class="mdc-notched-outline__notch">
                                                                            <label for="<?php echo htmlspecialchars($compParams['default_name']); ?>" class="mdc-floating-label">Input</label>
                                                                        </div>
                                                                        <div class="mdc-notched-outline__trailing"></div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        
                                                        <!-- Display -->
                                                        <?php elseif ($compParams['ui_type'] === 'display'): ?>
                                                            <div class="text-input-container">
                                                                <label class="control-title" for="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                    <?php echo htmlspecialchars($compParams['default_name']); ?>
                                                                </label>
                                                                <div class="mdc-text-field mdc-text-field--filled <?php echo $compParams['ui_permission'] == 'Read' ? 'mdc-text-field--disabled' : ''; ?>">
                                                                    <span class="mdc-text-field__ripple"></span>
                                                                    <input class="mdc-text-field__input display-input" 
                                                                           type="text" 
                                                                           id="<?php echo htmlspecialchars($compParams['default_name']); ?>" 
                                                                           aria-labelledby="<?php echo htmlspecialchars($compParams['default_name']); ?>-label" 
                                                                           <?php echo $compParams['ui_permission'] != 'Write' && $compParams['ui_permission'] != 'Read/Write' ? 'disabled' : ''; ?> 
                                                                           value="<?php echo htmlspecialchars($paramValue); ?>">
                                                                </div>
                                                            </div>
                                                        
                                                        <!-- Hue Slider -->
                                                        <?php elseif ($compParams['ui_type'] === 'Hue Slider Custom' || $compParams['ui_type'] === 'Hue Slider'): ?>
                                                            <?php 
                                                            $ui_range_min = $compParams['range_min'] ?? '0';
                                                            $ui_range_max = $compParams['range_max'] ?? '360';
                                                            $value = max($ui_range_min, min($ui_range_max, $paramValue));
                                                            ?>
                                                            <div class="color-palette-container">
                                                                <label class="control-title" for="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                                    <?php echo htmlspecialchars($compParams['default_name']); ?>
                                                                </label>
                                                                <div class="colorPaletteBar" 
                                                                     data-min="<?php echo htmlspecialchars($ui_range_min); ?>" 
                                                                     data-max="<?php echo htmlspecialchars($ui_range_max); ?>" 
                                                                     data-value="<?php echo htmlspecialchars($value); ?>">
                                                                    <div class="selector" data-slider-id="<?php echo htmlspecialchars($compParams['default_name']); ?>"></div>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if ($compParams['ui_permission'] === 'Read/Write'): ?>
                                                    <div class="control-footer">
                                                        <button class="mdc-button mdc-button--outlined apply-control"
                                                                data-param="<?php echo htmlspecialchars($compParams['default_name']); ?>">
                                                            <span class="mdc-button__label">Apply</span>
                                                        </button>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            
                                            <!-- Trigger Components -->
                                            <?php elseif ($component['Field_description'] === "Trigger"): ?>
                                                <?php 
                                                $cmd_defaultvalue = explode(',', $component['default_name'] ?? '');
                                                $cmd_uitype = explode(',', $component['ui_type'] ?? '');
                                                
                                                foreach ($cmd_defaultvalue as $index => $default_value):
                                                    if (trim($default_value) === '') continue;
                                                    
                                                    $uitype = $cmd_uitype[$index] ?? '';
                                                    if ($uitype === 'Button'):
                                                ?>
                                                <div class="control-card trigger">
                                                    <div class="control-body">
                                                        <button type="button" 
                                                                class="mdc-button mdc-button--raised trigger-button"
                                                                data-trigger-name="<?php echo htmlspecialchars(trim($default_value)); ?>">
                                                            <span class="mdc-button__label">
                                                                <?php echo htmlspecialchars(trim($default_value)); ?>
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                                <?php
                                                    endif;
                                                endforeach;
                                                ?>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-components-message" style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #666;">
                        <i class="material-icons" style="font-size: 48px; margin-bottom: 16px;">devices_off</i>
                        <h3 style="margin: 0 0 8px;">No Device Components Found</h3>
                        <p style="margin: 0;">Please check the device configuration or connection.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/material-components-web/11.0.0/material-components-web.min.js"></script>
    
    <script>
        // Configuration
        const APP_CONFIG = {
            userId: <?php echo json_encode($userID); ?>,
            modelName: <?php echo json_encode($modelNumber); ?>,
            nodeId: <?php echo json_encode($node_id); ?>,
            pageType: <?php echo json_encode($pageNo); ?>,
            apiEndpoints: {
                control: "https://efactor.tech/v6/studio_mqtt.php",
                status: "https://efactor.tech/v8/api.php"
            }
        };

        console.log("APP_CONFIG:", APP_CONFIG);

        // Initialize all MDC components
        document.addEventListener('DOMContentLoaded', function() {
            mdc.autoInit();
            initializeApp();
        });

        function initializeApp() {
            initializeSwitches();
            initializeSliders();
            initializeSelects();
            initializeButtons();
            initializeConsole();
            initializeTextFields();
            initializeColorPalette();
        }

        // Status Console Functions
        function initializeConsole() {
            const consoleContent = document.getElementById('status-console');
            const refreshBtn = document.querySelector('.refresh-status');
            const clearBtn = document.querySelector('.clear-console');
            const sendBtn = document.querySelector('.send-command');
            const consoleInput = document.querySelector('.console-input');

            // Refresh status
            if (refreshBtn && APP_CONFIG.pageType === 'Status') {
                refreshBtn.addEventListener('click', fetchAndDisplayStatus);
            }

            // Clear console
            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    if (consoleContent) {
                        consoleContent.innerHTML = '';
                        addConsoleMessage('info', 'Console cleared');
                    }
                });
            }

            // Send command
            if (sendBtn && consoleInput) {
                sendBtn.addEventListener('click', sendConsoleCommand);
                consoleInput.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') sendConsoleCommand();
                });
            }
        }

        async function fetchAndDisplayStatus() {
            if (!APP_CONFIG.nodeId) {
                addConsoleMessage('error', 'Node ID is required to fetch status');
                return;
            }

            const consoleContent = document.getElementById('status-console');
            if (!consoleContent) return;

            try {
                addConsoleMessage('info', 'Fetching device status...');
                
                const response = await fetch(
                    `${APP_CONFIG.apiEndpoints.status}?action=auto_get_nodes_params&node_id=${APP_CONFIG.nodeId}&device_id=${APP_CONFIG.nodeId}`,
                    {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const data = await response.json();
                
                // Clear and update console
                consoleContent.innerHTML = '';
                
                const timestamp = new Date().toLocaleString();
                addConsoleMessage('success', `Status fetched successfully at ${timestamp}`);
                
                // Pretty print JSON
                const pre = document.createElement('pre');
                pre.className = 'console-json';
                pre.textContent = JSON.stringify(data, null, 2);
                consoleContent.appendChild(pre);

                // Display specific values if available
                if (data.fan_7E0005E8?.Status?.Display) {
                    const displayDiv = document.createElement('div');
                    displayDiv.className = 'display-value';
                    displayDiv.innerHTML = `
                        <div class="display-label">Display Value:</div>
                        <div class="display-content">${data.fan_7E0005E8.Status.Display}</div>
                    `;
                    consoleContent.appendChild(displayDiv);
                }

            } catch (error) {
                addConsoleMessage('error', `Failed to fetch status: ${error.message}`);
            }
        }

        function addConsoleMessage(type, message) {
            const consoleContent = document.getElementById('status-console');
            if (!consoleContent) return;

            const messageDiv = document.createElement('div');
            messageDiv.className = `console-message ${type}`;
            
            const icon = document.createElement('i');
            icon.className = 'material-icons';
            
            switch(type) {
                case 'error': icon.textContent = 'error'; break;
                case 'success': icon.textContent = 'check_circle'; break;
                default: icon.textContent = 'info';
            }
            
            const textSpan = document.createElement('span');
            textSpan.textContent = message;
            
            messageDiv.appendChild(icon);
            messageDiv.appendChild(textSpan);
            consoleContent.appendChild(messageDiv);
        }

        function sendConsoleCommand() {
            const input = document.querySelector('.console-input');
            if (!input || !input.value.trim()) return;

            const command = input.value.trim();
            addConsoleMessage('info', `Executing: ${command}`);
            
            // Handle different commands
            switch(command.toLowerCase()) {
                case 'get_status':
                case 'status':
                    fetchAndDisplayStatus();
                    break;
                case 'refresh':
                    location.reload();
                    break;
                default:
                    addConsoleMessage('warning', `Unknown command: ${command}`);
            }
            
            input.value = '';
        }

        // Control Component Functions
        function initializeSwitches() {
            document.querySelectorAll('.mdc-switch').forEach(switchEl => {
                try {
                    const switchControl = new mdc.switchControl.MDCSwitch(switchEl);
                    
                    switchEl.querySelector('.mdc-switch__native-control').addEventListener('change', function() {
                        const paramName = this.id || switchEl.getAttribute('data-switch-id');
                        const value = this.checked;
                        const statusDisplay = document.getElementById(`switchValueDisplay-${paramName}`);
                        
                        if (statusDisplay) {
                            statusDisplay.textContent = value ? 'ON' : 'OFF';
                            statusDisplay.className = value ? 'toggle-status on' : 'toggle-status off';
                        }
                        
                        sendControlCommand({
                            parameterName: paramName,
                            value: value,
                            type: 'toggle'
                        });
                    });
                } catch (error) {
                    console.warn('Could not initialize switch:', error);
                }
            });
        }

        function initializeSliders() {
            document.querySelectorAll('.slider-input').forEach(slider => {
                const paramName = slider.getAttribute('data-param');
                const min = parseFloat(slider.min) || 0;
                const max = parseFloat(slider.max) || 100;
                const value = parseFloat(slider.value) || min;
                const fillElement = document.getElementById(`fill-${paramName}`);
                
                // Update fill initially
                updateSliderFill(slider, fillElement, min, max);
                
                slider.addEventListener('input', function() {
                    const paramName = this.getAttribute('data-param');
                    const displayElement = document.getElementById(`sliderValueDisplay-${paramName}`);
                    const fillElement = document.getElementById(`fill-${paramName}`);
                    
                    if (displayElement) {
                        displayElement.textContent = this.value;
                    }
                    
                    updateSliderFill(this, fillElement, min, max);
                    
                    // Throttle the API calls
                    clearTimeout(this._timeout);
                    this._timeout = setTimeout(() => {
                        sendControlCommand({
                            parameterName: paramName,
                            value: this.value,
                            type: 'slider'
                        });
                    }, 300);
                });
                
                // Also update on change
                slider.addEventListener('change', function() {
                    const paramName = this.getAttribute('data-param');
                    
                    sendControlCommand({
                        parameterName: paramName,
                        value: this.value,
                        type: 'slider'
                    });
                });
            });
        }

        function updateSliderFill(slider, fillElement, min, max) {
            if (fillElement) {
                const percentage = ((slider.value - min) / (max - min)) * 100;
                fillElement.style.width = `${percentage}%`;
            }
        }

        function initializeSelects() {
            document.querySelectorAll('.mdc-select').forEach(selectEl => {
                try {
                    const select = mdc.select.MDCSelect.attachTo(selectEl);
                    
                    select.listen('MDCSelect:change', () => {
                        const paramName = selectEl.id.replace('select-', '');
                        const selectedItem = select.value;
                        
                        sendControlCommand({
                            parameterName: paramName,
                            value: selectedItem,
                            type: 'select'
                        });
                    });
                } catch (error) {
                    console.warn('Could not initialize select:', error);
                }
            });
        }

        function initializeButtons() {
            // Apply buttons
            document.querySelectorAll('.apply-control').forEach(button => {
                button.addEventListener('click', function() {
                    const paramName = this.getAttribute('data-param');
                    const controlCard = this.closest('.control-card');
                    
                    // Find the value based on control type
                    let value = '';
                    const input = controlCard.querySelector('input[type="text"], input[type="range"], select');
                    
                    if (input) {
                        value = input.type === 'checkbox' ? input.checked : input.value;
                    }
                    
                    sendControlCommand({
                        parameterName: paramName,
                        value: value,
                        type: 'apply'
                    });
                });
            });

            // Trigger buttons
            document.querySelectorAll('.trigger-button').forEach(button => {
                button.addEventListener('click', function() {
                    const triggerName = this.getAttribute('data-trigger-name');
                    
                    sendControlCommand({
                        parameterName: triggerName,
                        value: 'trigger',
                        type: 'trigger'
                    });
                });
            });

            // Dynamic action buttons
            document.querySelectorAll('.dynamic-action-button').forEach(button => {
                button.addEventListener('click', function() {
                    const action = this.getAttribute('data-action');
                    
                    if (action && action.startsWith('http')) {
                        window.location.href = action;
                    } else if (action) {
                        sendControlCommand({
                            parameterName: this.textContent.trim(),
                            value: action,
                            type: 'action'
                        });
                    }
                });
            });
        }

        function initializeTextFields() {
            document.querySelectorAll('.mdc-text-field').forEach(textField => {
                try {
                    mdc.textField.MDCTextField.attachTo(textField);
                } catch (error) {
                    console.warn('Could not initialize text field:', error);
                }
            });
        }

        function initializeColorPalette() {
            document.querySelectorAll('.colorPaletteBar').forEach(function(bar) {
                const selector = bar.querySelector('.selector');
                const min = parseFloat(bar.getAttribute('data-min'));
                const max = parseFloat(bar.getAttribute('data-max'));
                const value = parseFloat(bar.getAttribute('data-value'));
                
                function updateSelectorPosition(newLeft) {
                    selector.style.left = `${newLeft}px`;
                    changeSelectorColor(selector, newLeft, bar.offsetWidth);
                }

                function getPositionFromValue(val) {
                    const width = bar.offsetWidth;
                    return ((val - min) / (max - min)) * width;
                }

                // Set initial position
                const initialLeft = getPositionFromValue(value);
                updateSelectorPosition(initialLeft);

                bar.addEventListener('click', function(e) {
                    const rect = bar.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const newLeft = Math.max(0, Math.min(x, bar.offsetWidth - selector.offsetWidth));
                    updateSelectorPosition(newLeft);
                });
            });
        }

        function changeSelectorColor(selector, x, width) {
            const colorTransitionEnd = width * 0.895;
            let color;
            
            if (x > colorTransitionEnd) {
                color = '00';
            } else {
                const hue = (x / colorTransitionEnd) * 360;
                if(hue < 30) color = '03';
                else if(hue >= 30 && hue < 60) color = '02';
                else if(hue >= 60 && hue < 160) color = '06';
                else if(hue >= 101 && hue < 190) color = '04';
                else if(hue >= 190 && hue < 270) color = '05';
                else if(hue >= 270 && hue < 300) color = '01';
                else if(hue >= 300 && hue < 350) color = '03';
                else color = '00';
            }
            
            selector.style.backgroundColor = color;
            
            const sliderid = selector.getAttribute('data-slider-id'); 
            const data = {
                value: color,
                parameterName: sliderid,
                user_id: APP_CONFIG.userId,
                modelName: APP_CONFIG.modelName,
                node_id: APP_CONFIG.nodeId
            };
            
            sendControlCommand(data);
        }

        function sendControlCommand(commandData) {
            const payload = {
                ...commandData,
                user_id: APP_CONFIG.userId,
                modelName: APP_CONFIG.modelName,
                node_id: APP_CONFIG.nodeId,
                timestamp: new Date().toISOString()
            };

            console.log('Sending control command:', payload);

            fetch(APP_CONFIG.apiEndpoints.control, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(payload)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                return response.text();
            })
            .then(responseText => {
                console.log('Server response:', responseText);
                if (APP_CONFIG.pageType === 'Status') {
                    addConsoleMessage('success', `Command sent successfully: ${commandData.parameterName}`);
                }
            })
            .catch(error => {
                console.error('Error sending command:', error);
                if (APP_CONFIG.pageType === 'Status') {
                    addConsoleMessage('error', `Failed to send command: ${error.message}`);
                }
            });
        }
    </script>
</body>
</html>