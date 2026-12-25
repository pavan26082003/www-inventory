<?php 
$data = json_decode($response, true);
$data2 = json_decode($jsonResponse, true);

$additionalData = $components['additionalData'];

$node_id = $additionalData['node_id'];
$modelNumber = $additionalData['modelNumber'];
$pageNo = $additionalData['pageNo'];
$userID = $additionalData['userID'];

// Initialize status display data
$statusDisplayData = '';
$deviceStatus = 'OFFLINE';

if ($pageNo === 'Status') {
    try {
        $apiUrl = "https://efactor.tech/v8/api.php?action=auto_get_nodes_params&node_id=$node_id&device_id=$node_id";
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        
        $response_get = curl_exec($ch);
        
        if (curl_errno($ch)) {
            throw new Exception('API request failed: ' . curl_error($ch));
        }
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        // Validate response
        if ($httpCode !== 200) {
            throw new Exception("API returned HTTP status $httpCode");
        }
        
        $data_get = json_decode($response_get, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response: ' . json_last_error_msg());
        }
        
        // Store data_get for later use
        $deviceDataForConsole = $data_get;
        
        // Extract status display data
        if (isset($data_get['connected']) && $data_get['connected'] === 'true') {
            $deviceStatus = 'ONLINE';
            
            // Find device data
            foreach ($data_get as $key => $value) {
                if (strpos($key, 'fan_') === 0 || strpos($key, 'device_') === 0 || is_array($value)) {
                    if (isset($value['Status'])) {
                        // Format the status data for display
                        $statusData = $value['Status'];
                        $statusDisplayData = "Device Status: ONLINE\n";
                        
                        foreach ($statusData as $param => $val) {
                            if ($param !== 'name') {
                                $statusDisplayData .= ucfirst(str_replace('_', ' ', $param)) . ": " . htmlspecialchars($val) . "\n";
                            }
                        }
                        break;
                    }
                }
            }
        }
        
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage();
        $deviceDataForConsole = [];
        $statusDisplayData = "Error fetching status: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Device UI Components</title>
    <!-- Material CSS & other stylesheets -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/material-components-web/11.0.0/material-components-web.min.css">
    <link rel="stylesheet" href="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.css">
    <style>
      
 :root {
    --mdc-theme-primary: #03a9f4;
    --mdc-theme-secondary: #0288d1;
    --body-bg: #f0f4f8;
    --card-background: #ffffff;
    --header-height: 50px;
}

body {
    background-color: var(--body-bg);
    font-family: 'Segoe UI', system-ui, sans-serif;
    margin: 0;
    padding: 0;
    color: #455a64;
}

header, .app-bar { 
    height: var(--header-height);
    background-color: var(--mdc-theme-primary);
    color: white;
    display: flex;
    align-items: center;
    padding: 0 16px;
    position: fixed;
    top: 0;
    width: 100%;
    z-index: 1000;
}

.main-content {
    padding-top: calc(var(--header-height) + 12px); 
    padding-bottom: 10px;
    /* REDUCED WIDTH: Now looks like a professional mobile tool */
    max-width: 400px; 
    margin: 0 auto;
    padding-left: 10px;
    padding-right: 10px;
}

/* --- DEVICE ID: ROUNDED ALL AROUND --- */
.device-info {
    background: #e1f5fe;
    color: #01579b;
    padding: 10px;
    /* This now applies 8px to top-left, top-right, bottom-right, and bottom-left */
    border-radius: 8px; 
    text-align: center;
    font-size: 0.9rem;
    font-weight: 700;
    margin-bottom: 0; /* Keeps it touching the card */
    border: 1px solid #b3e5fc; /* Restored the full border so you see the bottom curve */
}

/* --- CARDS: NARROW & COMPACT --- */
.mdc-card {
    background: var(--card-background);
    border-radius: 8px;
    padding: 10px 10px;
    
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    border: 1px solid #d1d9e0;
}

/* Connects the first card directly to the Device ID box */
.device-info + .mdc-card {
    border-radius: 0 0 8px 8px; /* Flat top, rounded bottom */
}

/* --- TIGHTER INPUTS --- */
.mode-selection-wrapper {
    background: #f8fafc;
    padding: 6px 10px;
    border-radius: 4px;
    margin-bottom: 8px;
    display: flex;
    justify-content: center;
    gap: 15px;
    font-size: 0.85rem;
}

.mdc-text-field--outlined {
    width: 100%;
    height: 34px;
    margin-top: 2px;
}

/* --- SLIM BUTTONS --- */

/* 1. Base styles for all buttons */
.btn-send-data, .mdc-button {
    height: 35px !important;
    border-radius: 6px !important;
    font-weight: 600 !important;
    font-size: 0.8rem !important;
    text-transform: uppercase;
    
}

/* 2. Specific style for Send Data (50% width and centered) */
.btn-send-data {
    width: 50% !important;
    display: block !important; /* Ensures it respects margins */
    margin-left: auto !important; /* Centers the button */
    margin-right: auto !important; /* Centers the button */
}

/* 3. The other buttons remain full width */
.mdc-button:not(.btn-send-data) {
    width: 100% !important;
}


/* --- COMPACT CONSOLE --- */
.console-window {
    border-radius: 8px;
    margin-top: 4px;
    border: 1px solid #37474f;
}

.console-header {
    background-color: #263238;
    color: #80d8ff;
    padding: 6px 12px;
    font-size: 0.75rem;
}

.console-content {
    background-color: #1c262b;
    color: #cfd8dc;
    height: 120px; /* Shortened to save vertical space */
    padding: 8px;
    font-size: 0.75rem;
    font-family: 'Consolas', monospace;
}

/* --- STATUS DISPLAY STYLES --- */
.status-display-container {
    background-color: #f5f5f5;
    border-radius: 8px;
    padding: 15px;
    margin-top: 10px;
    border: 1px solid #e0e0e0;
}

.status-display-title {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.status-display-content {
    font-family: 'Consolas', 'Monaco', monospace;
    font-size: 13px;
    line-height: 1.6;
    white-space: pre-wrap;
    word-break: break-word;
    color: #424242;
    background-color: white;
    padding: 12px;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
    min-height: 100px;
    overflow-y: auto;
}

.status-online {
    color: #4CAF50;
    font-weight: bold;
}

.status-offline {
    color: #f44336;
    font-weight: bold;
}

/* Status display parameter styling */
.status-param {
    display: flex;
    justify-content: space-between;
    padding: 4px 0;
    border-bottom: 1px solid #f0f0f0;
}

.status-param:last-child {
    border-bottom: none;
}

.param-name {
    color: #616161;
    font-weight: 500;
}

.param-value {
    color: #212121;
    font-weight: 600;
}


/* --- RESPONSIVE ADJUSTMENTS --- */
@media screen and (max-width: 480px) {
    .main-content {
        /* Use more screen width on small mobile devices */
        max-width: 95%; 
        padding-top: calc(var(--header-height) + 8px);
        padding-left: 5px;
        padding-right: 5px;
    }
    
    .device-info {
        font-size: 0.85rem;
        padding: 8px;
    }

    .mdc-card {
        padding: 10px; /* Slimmer padding inside cards for mobile */
    }

    .btn-send-data {
        font-size: 0.7rem !important;
        padding: 0 8px !important;
    }

    .console-content {
        height: 100px; /* Smaller console for small screens to avoid scrolling */
        font-size: 0.7rem;
    }
}

    </style>
</head>
<body>
  <div class="mdc-drawer-app-content">
    <header class="mdc-top-app-bar">
        <div class="mdc-top-app-bar__row">
            <section class="mdc-top-app-bar__section mdc-top-app-bar__section--align-start">
                <span class="material-icons mdc-top-app-bar__navigation-icon">menu</span>
                <span class="mdc-top-app-bar__title">Efactor SmartThings</span>
            </section>
        </div>
    </header>
    
    <!-- Main content starts here -->
    <div class="main-content">
        <div class="device-info">
            Device ID: <?php echo isset($node2) ? $node2 : 'N/A'; ?>
        </div>
        
        <div class="mdc-layout-grid">
            <div class="mdc-layout-grid__inner">
                <?php foreach ($components as $comp): ?>
                    <?php 
                    $node2 = $comp['node_id'];
                    $page = $comp['pageNo'];
                    $modelNumber = $comp['modelNumber'];
                    ?>
                <?php endforeach; ?>
                
                <?php foreach ($data['node_details'] as $node): ?>
                    <?php if (isset($node2) && $node2 === $node['id']): ?>
                        <?php 
                        $pages_array = $node['config']['devices'][0]['pages'];
                        $params = []; 
                        ?>
                        
                        <?php foreach ($pages_array as $pageKey => $pageData): ?>
                            <?php if ($page === $pageKey): ?>
                                <?php foreach ($pageData as $frame): ?>
                                    <?php foreach ($frame['frame']['commands'] as $component): ?>
                                        <?php if ($component['Field_description'] === "Data" && $component['ui_type'] !== "None"): ?>
                                            <?php
                                            $cmd_names = explode(',', $component['Field_description']);
                                            $ui_types = explode(',', $component['ui_type']);
                                            $ui_permissions = explode(',', $component['ui_description']);
                                            $ui_datatypes = explode(',', $component['data_type']);
                                            
                                            $command_to_find = "Data";
                                            $position = array_search($command_to_find, $cmd_names);
                                            
                                            $ui_type = '';
                                            $ui_permission = '';
                                            $default_name = '';
                                            $parameter_id = '';
                                            $slider_step = '';
                                            $range_min = '';
                                            $range_max = '';
                                            
                                            if ($position !== false) {
                                                $ui_type = $ui_types[$position] ?? '';
                                                $default_name = $component['default_name'] ?? '';
                                                $parameter_id = $component['parameter_id'] ?? '';
                                                $slider_step = $component['cmd_sliderstepvalue'] ?? '';
                                                $range_min = $component['display_value']['min'] ?? '';
                                                $range_max = $component['display_value']['max'] ?? '';
                                            }
                                            
                                            if($data2['url'] == 'action=auto_get_nodes_params'){
                                                $params = [];
                                                if (isset($data2['node_id']) && $data2['node_id'] === $node2) {
                                                    foreach ($data2 as $key => $value) {
                                                        if (is_array($value) && isset($value[$page])) {
                                                            $params = $value[$page];
                                                            break;  
                                                        }
                                                    }
                                                }
                                            } else {
                                                foreach ($data['node_details'] as $node) {
                                                    $pages_array = $node['config']['devices'][0]['pages'];
                                                    $params = [];
                                                    foreach ($pages_array as $page) {
                                                        foreach ($page as $frame) {
                                                            foreach ($frame['frame']['commands'] as $command) {
                                                                if ($command['Field_description'] === "Data") {
                                                                    if ($command['ui_type'] === "Drop Down") {
                                                                        $params[$command['default_name']] = $command['value'] ?? null;
                                                                    } elseif ($command['ui_type'] === "Toggle Switch") {
                                                                        $params[$command['default_name']] = $command['value'] ?? null;
                                                                    } else {
                                                                        $params[$command['default_name']] = $command['asperui_value'] ?? null;
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                    break;
                                                }
                                            }
                                            ?>


                                            
                                            <div class="mdc-layout-grid__cell mdc-layout-grid__cell--span-12">
                                                <div class="mdc-card control-section">
                                                    <!-- Toggle Switch -->
                                                    <?php if ($ui_type === 'Toggle Switch'): ?>
                                                        <?php
                                                        $ui_dropdown = $component['asperui'];  
                                                        $ui_dropdown_value = $component['asperui_values'];  
                                                        $dropdown_map = array_combine($ui_dropdown_value,$ui_dropdown);
                                                        
                                                        $value2 = $params[$component['default_name']] ?? '';
                                                        $value3 = empty($value2) ? "00" : $value2;
                                                        $value = $dropdown_map[$value3] ?? ' ';
                                                        $powerValue = ($value === 'true') ? 'checked' : '';
                                                        ?>
                                                      



<div class="toggle-wrapper" style="display: flex; justify-content: space-between; align-items: center; width: 100%; padding: 2px; box-sizing: border-box;">
    
    <div style="display: flex; flex-direction: column; gap: 2px; padding-left: 0;">
        <label class="toggle-label" for="<?= esc($component['default_name']); ?>" style="color: #9e9e9e; font-size: 13px; font-weight: 400; margin: 0; padding: 0; text-transform: capitalize; line-height: 1.2;">
            <?= esc($component['default_name']); ?>
        </label>
        
        <span id="switchValueDisplay-<?= esc($component['default_name']); ?>" 
              class="status-indicator <?= $powerValue ? 'on' : 'off'; ?>" 
              style="color: #333; font-size: 15px; font-weight: 400; text-align: left; margin: 0; padding: 0; line-height: 1.2;">
            <?= $powerValue ? 'ON' : 'OFF'; ?>
        </span>
    </div>

    <div class="mdc-switch" data-switch-id="<?= esc($component['default_name']); ?>" style="margin-right: 4px;">
        <div class="mdc-switch__track"></div>
        <div class="mdc-switch__thumb-underlay">
            <div class="mdc-switch__thumb">
                <input type="checkbox" id="<?= esc($component['default_name']);?>" 
                       class="mdc-switch__native-control" role="switch" 
                       <?= $powerValue ? 'checked' : ''; ?>>
            </div>
        </div>
    </div>
</div>
                                                    
                                                    <!-- Slider -->
                                                    <?php elseif ($ui_type === 'Slider' || $ui_type === 'Brightness Slider' || $ui_type === 'CCT Slider' || $ui_type === 'Saturation Slider'): ?>
                                                        <?php 
                                                        $ui_step_value = explode(',', $component['slider_step_value']);
                                                        $ui_range_min_value = explode(',', $component['display_value']['min']);
                                                        $ui_range_max_value = explode(',', $component['display_value']['max']);
                                                        
                                                        $ui_step = $ui_step_value[$position] ?? '';
                                                        $ui_range_min = $ui_range_min_value[$position] ?? '';
                                                        $ui_range_max = $ui_range_max_value[$position] ?? '';
                                                        $ui_cmd_value = $ui_range_min;
                                                        
                                                        $value = $params[$component['default_name']] ?? '';
                                                        ?>
                                                        <div class="slider-container">
                                                            <div class="slider-header">
                                                                <label class="control-title" for="<?= esc($component['default_name']); ?>">
                                                                    <?= esc($component['default_name']); ?>
                                                                </label>
                                                                <span id="sliderValueDisplay-<?= esc($component['default_name']); ?>" class="slider-value">
                                                                    <?= esc($value); ?>
                                                                </span>
                                                            </div>
                                                            <div class="mdc-slider" id="slider-<?= esc($component['default_name']); ?>">
                                                                <input class="mdc-slider__input" type="range" 
                                                                       min="<?= esc($ui_range_min); ?>" max="<?= esc($ui_range_max); ?>"
                                                                       value="<?= esc($ui_cmd_value); ?>" step="<?= esc($ui_step); ?>"
                                                                       aria-labelledby="label-<?= esc($component['default_name']); ?>"
                                                                       oninput="updateSliderValue(this.value,'<?= esc($component['default_name']); ?>')">
                                                                <div class="mdc-slider__track">
                                                                    <div class="mdc-slider__track--inactive"></div>
                                                                    <div class="mdc-slider__track--active">
                                                                        <div class="mdc-slider__track--active_fill"></div>
                                                                    </div>
                                                                </div>
                                                                <div class="mdc-slider__thumb">
                                                                    <div class="mdc-slider__thumb-knob"></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    
                                                    <!-- Airflow Slider -->
                                                    <?php elseif ($ui_type === 'Airflow Slider'): ?>
                                                        <?php 
                                                        $ui_step_value = explode(',', $component['slider_step_value']);
                                                        $ui_range_min_value = explode(',', $component['display_value']['min']);
                                                        $ui_range_max_value = explode(',', $component['display_value']['max']);
                                                        
                                                        $ui_step = $ui_step_value[$position] ?? '';
                                                        $ui_range_min = $ui_range_min_value[$position] ?? '';
                                                        $ui_range_max = $ui_range_max_value[$position] ?? '';
                                                        $ui_cmd_value = $ui_range_min;
                                                        
                                                        $value = $params[$component['default_name']] ?? '';
                                                        ?>
                                                        <div class="slider-container">
                                                            <div class="slider-header">
                                                                <label class="control-title" for="<?= esc($component['default_name']); ?>">
                                                                    <?= esc($component['default_name']); ?>
                                                                </label>
                                                                <span id="sliderValueDisplay-<?= esc($component['default_name']); ?>" class="slider-value">
                                                                    <?= esc($value); ?>
                                                                </span>
                                                            </div>
                                                            <div class="fan-speed-icons">
                                                                <img class="fan-speed-icon" src="https://efactor.tech/factor_17-05/files/home/lowspd.png" alt="Low Speed">
                                                                <div class="mdc-slider" id="slider-<?= esc($component['default_name']); ?>" style="flex-grow: 1; margin: 0 16px;">
                                                                    <input class="mdc-slider__input" type="range" 
                                                                           min="<?= esc($ui_range_min); ?>" max="<?= esc($ui_range_max); ?>"
                                                                           value="<?= esc($ui_cmd_value); ?>" step="<?= esc($ui_step); ?>"
                                                                           aria-labelledby="label-<?= esc($component['default_name']); ?>"
                                                                           oninput="updateSliderValue(this.value,'<?= esc($component['default_name']); ?>')">
                                                                    <div class="mdc-slider__track">
                                                                        <div class="mdc-slider__track--inactive"></div>
                                                                        <div class="mdc-slider__track--active">
                                                                            <div class="mdc-slider__track--active_fill"></div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="mdc-slider__thumb">
                                                                        <div class="mdc-slider__thumb-knob"></div>
                                                                    </div>
                                                                </div>
                                                                <img class="fan-speed-icon" src="http://localhost/factor_17-05/files/home/highspd.png" alt="High Speed">
                                                            </div>
                                                        </div>
                                                    
                                                    <!-- Drop Down -->
                                                    <?php elseif ($ui_type === 'Drop Down' && $component['default_name'] !== 'Recipe' && $component['default_name'] !== 'direction'): ?>
                                                        <?php
                                                        $ui_dropdown = $component['asperui'];  
                                                        $ui_dropdown_value = $component['asperui_values'];  
                                                        $dropdown_map = array_combine($ui_dropdown_value,$ui_dropdown);
                                                        
                                                        $value2 = $params[$component['default_name']] ?? '';
                                                        $value3 = $value2; 
                                                        $value = $dropdown_map[$value3] ?? ' ';
                                                        ?>
                                                        <div class="dropdown-container">
                                                            <div class="label-container">
                                                                <label class="control-title" for="<?= esc($component['default_name']); ?>">
                                                                    <?= esc($component['default_name']); ?>
                                                                </label>
                                                            </div>
                                                            <div class="mdc-select mdc-select--filled" id="select-<?= esc($component['default_name']); ?>">
                                                                <div class="mdc-select__anchor" role="button" aria-haspopup="listbox" aria-expanded="false">
                                                                    <span class="mdc-select__ripple"></span>
                                                                    <span class="mdc-select__selected-text"><?= esc($value); ?></span>
                                                                    <span class="mdc-select__dropdown-icon">
                                                                        <svg class="mdc-select__dropdown-icon-graphic" viewBox="7 10 10 5" focusable="false">
                                                                            <polygon class="mdc-select__dropdown-icon-inactive" stroke="none" fill-rule="evenodd" points="7 10 12 15 17 10"></polygon>
                                                                            <polygon class="mdc-select__dropdown-icon-active" stroke="none" fill-rule="evenodd" points="7 15 12 10 17 15"></polygon>
                                                                        </svg>
                                                                    </span>
                                                                </div>
                                                                <div class="mdc-select__menu mdc-menu mdc-menu-surface mdc-menu-surface--fullwidth">
                                                                    <ul class="mdc-list" role="listbox">
                                                                        <?php foreach ($dropdown_map as $option): ?>
                                                                            <?php $isSelected = ($option === $value); ?>
                                                                            <li class="mdc-list-item <?= $isSelected ? 'mdc-list-item--selected' : ''; ?>" 
                                                                                role="option" aria-selected="<?= $isSelected ? 'true' : 'false'; ?>" 
                                                                                data-value="<?= esc($option); ?>">
                                                                                <span class="mdc-list-item__ripple"></span>
                                                                                <span class="mdc-list-item__text"><?= esc($option); ?></span>
                                                                            </li>
                                                                        <?php endforeach; ?>
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    
                                                    <!-- Recipe Drop Down -->
                                                    <?php elseif ($ui_type === 'Drop Down' && $component['default_name'] === 'Recipe'): ?>
                                                        <?php
                                                        $ui_dropdown = $component['asperui'];  
                                                        $asperui_values = $component['asperui_values'];  
                                                        $third_bytes = [];
                                                        
                                                        foreach ($asperui_values as $val) {
                                                            $third_byte = substr($val, 4, 2);
                                                            $third_bytes[] = $third_byte;
                                                        }
                                                        
                                                        $ui_dropdown_value = $third_bytes;
                                                        $dropdown_map = array_combine($ui_dropdown_value,$ui_dropdown);
                                                        
                                                        $value2 = $params[$component['default_name']] ?? '';
                                                        
                                                        if (is_numeric($value2)) {
                                                            $value22 = substr($value2, 4, 2);
                                                            $value3 = $value22; 
                                                            $value = $dropdown_map[$value3] ?? ' ';
                                                        } else {
                                                            $value = $value2;
                                                        }
                                                        ?>
                                                        <div class="dropdown-container">
                                                            <div class="label-container">
                                                                <label class="control-title" for="<?= esc($component['default_name']); ?>">
                                                                    <?= esc($component['default_name']); ?>
                                                                </label>
                                                            </div>
                                                            <div class="mdc-select mdc-select--filled" id="select-<?= esc($component['default_name']); ?>">
                                                                <div class="mdc-select__anchor" role="button" aria-haspopup="listbox" aria-expanded="false">
                                                                    <span class="mdc-select__ripple"></span>
                                                                    <span class="mdc-select__selected-text"><?= esc($value); ?></span>
                                                                    <span class="mdc-select__dropdown-icon">
                                                                        <svg class="mdc-select__dropdown-icon-graphic" viewBox="7 10 10 5" focusable="false">
                                                                            <polygon class="mdc-select__dropdown-icon-inactive" stroke="none" fill-rule="evenodd" points="7 10 12 15 17 10"></polygon>
                                                                            <polygon class="mdc-select__dropdown-icon-active" stroke="none" fill-rule="evenodd" points="7 15 12 10 17 15"></polygon>
                                                                        </svg>
                                                                    </span>
                                                                </div>
                                                                <div class="mdc-select__menu mdc-menu mdc-menu-surface mdc-menu-surface--fullwidth">
                                                                    <ul class="mdc-list" role="listbox">
                                                                        <?php foreach ($dropdown_map as $option): ?>
                                                                            <?php $isSelected = ($option === $value); ?>
                                                                            <li class="mdc-list-item <?= $isSelected ? 'mdc-list-item--selected' : ''; ?>" 
                                                                                role="option" aria-selected="<?= $isSelected ? 'true' : 'false'; ?>" 
                                                                                data-value="<?= esc($option); ?>">
                                                                                <span class="mdc-list-item__ripple"></span>
                                                                                <span class="mdc-list-item__text"><?= esc($option); ?></span>
                                                                            </li>
                                                                        <?php endforeach; ?>
                                                                    </ul>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    
                                                    <!-- Hue Slider -->
                                                    <?php elseif ($ui_type === 'Hue Slider Custom' || $ui_type === 'Hue Slider'): ?>
                                                        <?php 
                                                        $ui_step_value = explode(',', $component['slider_step_value']);
                                                        $ui_range_min_value = explode(',', $component['display_value']['min']);
                                                        $ui_range_max_value = explode(',', $component['display_value']['max']);
                                                        
                                                        $ui_step = $ui_step_value[$position] ?? '';
                                                        $ui_range_min = $ui_range_min_value[$position] ?? '';
                                                        $ui_range_max = $ui_range_max_value[$position] ?? '';
                                                        $value = $params[$component['default_name']] ?? $ui_range_min;
                                                        $value = max($ui_range_min, min($ui_range_max, $value));
                                                        ?>
                                                        <div class="color-palette-container">
                                                            <label class="control-title" for="<?= esc($component['default_name']); ?>">
                                                                <?= esc($component['default_name']); ?>
                                                            </label>
                                                            <div class="colorPaletteBar" 
                                                                 data-min="<?= esc($ui_range_min); ?>" 
                                                                 data-max="<?= esc($ui_range_max); ?>" 
                                                                 data-value="<?= esc($value); ?>">
                                                                <div class="selector" data-slider-id="<?= esc($component['default_name']); ?>"></div>
                                                            </div>
                                                        </div>
                                                    
                                                    <!-- Display -->
                                                    <?php elseif ($ui_type === 'display'): ?>
                                                        <div class="text-input-container">
                                                            <label class="control-title" for="<?= esc($component['default_name']); ?>">
                                                                <?= esc($component['default_name']); ?>
                                                            </label>
                                                            <div class="mdc-text-field mdc-text-field--filled <?= $ui_permission == 'Read' ? 'mdc-text-field--disabled' : ''; ?>">
                                                                <span class="mdc-text-field__ripple"></span>
                                                                <input class="mdc-text-field__input display-input" 
                                                                       type="text" 
                                                                       id="<?= esc($component['default_name']); ?>" 
                                                                       aria-labelledby="<?= esc($component['default_name']); ?>-label" 
                                                                       <?= $ui_permission != 'Write' && $ui_permission != 'Read/Write' ? 'disabled' : ''; ?> 
                                                                       value="<?= esc($ui_cmd_value); ?>">
                                                            </div>
                                                        </div>
                                                    
                                                    <!-- Text -->
                                                    <?php elseif ($ui_type === 'Text'): ?>
                                                        <div class="text-input-container">
                                                            <label class="control-title" for="<?= esc($component['default_name']); ?>">
                                                                <?= esc($component['default_name']); ?>
                                                            </label>
                                                            <?php if(isset($params[$component['default_name']])): ?>
                                                                <?php if ($component['ui_description'] === 'Read/Write'): ?>
                                                                    <input type="text" class="text-input" 
                                                                           name="hex_value[]" 
                                                                           value="<?= esc($params[$component['default_name']]); ?>" />
                                                                <?php else: ?>
                                                                    <div class="text-display">
                                                                        <?= esc($params[$component['default_name']]); ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            <?php else: ?>
                                                                <?php if ($component['ui_description'] === 'Read/Write'): ?>
                                                                    <input type="text" class="text-input" 
                                                                           name="hex_value[]" 
                                                                           value="<?= esc($component['asperui_value']); ?>" />
                                                                <?php else: ?>
                                                                    <div class="text-display">
                                                                        <?= esc($component['asperui_value']); ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </div>
   

<!-- Enter Text -->  
                                      <?php elseif ($ui_type === 'Enter Text'): ?>
    <div class="text-input-container">
        <div class="mode-selection-wrapper">
            <div class="mdc-form-field">
                <div class="mdc-radio">
                    <input class="mdc-radio__native-control" type="radio" id="hexa-mode" name="input-mode" value="Hexa" checked>
                    <div class="mdc-radio__background">
                        <div class="mdc-radio__outer-circle"></div>
                        <div class="mdc-radio__inner-circle"></div>
                    </div>
                </div>
                <label for="hexa-mode" class="mode-label hexa">Hexa</label>

                <div class="mdc-radio">
                    <input class="mdc-radio__native-control" type="radio" id="text-mode" name="input-mode" value="Text">
                    <div class="mdc-radio__background">
                        <div class="mdc-radio__outer-circle"></div>
                        <div class="mdc-radio__inner-circle"></div>
                    </div>
                </div>
                <label for="text-mode" class="mode-label">Text</label>
            </div>
        </div>
        
        <div class="mdc-text-field mdc-text-field--outlined text-field-fullwidth">
            <input type="text" 
                   class="mdc-text-field__input" 
                   id="<?= esc($component['default_name']); ?>" 
                   value="<?= isset($params[$component['default_name']]) ? esc($params[$component['default_name']]) : '00'; ?>"
                   <?= $component['ui_description'] === 'Read' ? 'disabled' : ''; ?>>
            <div class="mdc-notched-outline">
                <div class="mdc-notched-outline__leading"></div>
                <div class="mdc-notched-outline__notch">
                    <label for="<?= esc($component['default_name']); ?>" class="mdc-floating-label">Input</label>
                </div>
                <div class="mdc-notched-outline__trailing"></div>
            </div>
        </div>

        <div class="button-container" style="margin-top: 15px; text-align: center;">
            <button type="button" class="mdc-button mdc-button--raised dynamic-action-button btn-send-data">
                <span class="mdc-button__label">SEND DATA</span>
            </button>
        </div>
    </div>


                                          <?php elseif ($ui_type === 'console'): ?>
    <div class="console-container">
        <label class="control-title" for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
        <div class="mdc-card console-window">
            <div class="console-header">
                <span class="console-title">Console Output</span>
                <button class="mdc-icon-button clear-console">
                    <i class="material-icons">clear</i>
                </button>
            </div>
            <div class="console-content" id="console-<?= esc($component['default_name']); ?>">
                <?php if (isset($deviceDataForConsole) && !empty($deviceDataForConsole)): ?>
                    <div style="color: #4CAF50; font-weight: bold; margin-bottom: 10px;">
                        Device Status: <?php echo isset($deviceDataForConsole['connected']) && $deviceDataForConsole['connected'] === 'true' ? 'ONLINE' : 'OFFLINE'; ?>
                    </div>
                    <?php 
                    // Find the device data in the response
                    $deviceData = null;
                    foreach ($deviceDataForConsole as $key => $value) {
                        if (strpos($key, 'fan_') === 0 || strpos($key, 'device_') === 0) {
                            $deviceData = $value;
                            break;
                        }
                    }
                    
                    if ($deviceData && isset($deviceData['Page1.Operation'])): 
                        $operationData = $deviceData['Page1.Operation'];
                    ?>
                        <div style="font-family: monospace; font-size: 12px;">
                            <?php foreach ($operationData as $key => $value): ?>
                                <div style="padding: 2px 0; border-bottom: 1px solid #333;">
                                    <span style="color: #80d8ff;"><?php echo htmlspecialchars($key); ?>:</span>
                                    <span style="color: #cfd8dc; margin-left: 10px;"><?php echo htmlspecialchars($value); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="color: #ff5252;">No device data available</div>
                    <?php endif; ?>
                <?php elseif (isset($params[$component['default_name']])): ?>
                    <div class="console-message"><?= esc($params[$component['default_name']]); ?></div>
                <?php else: ?>
                    <div class="console-message info">Click "STATUS" button to get device data</div>
                <?php endif; ?>
            </div>

            <?php if ($component['ui_description'] === 'Read/Write'): ?>
                <div class="console-input-container">
                    <div class="mdc-text-field mdc-text-field--outlined">
                        <input type="text" class="mdc-text-field__input console-input"
                               placeholder="Enter command..."
                               id="console-input-<?= esc($component['default_name']); ?>">
                        <div class="mdc-notched-outline">
                            <div class="mdc-notched-outline__leading"></div>
                            <div class="mdc-notched-outline__notch">
                                <label class="mdc-floating-label">Command</label>
                            </div>
                            <div class="mdc-notched-outline__trailing"></div>
                        </div>
                    </div>
                    <button class="mdc-button mdc-button--raised send-command">
                        <span class="mdc-button__label">Send</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

                                                                               
                                                    <!-- Trigger -->
                                   <?php elseif ($ui_type === 'Trigger'): ?>
    <?php if ($component['default_name'] === 'Direction'): ?>
        <style>
            /* The 'Active' state happens the millisecond you touch the button */
            .direction-btn:active .inner-dot-anim {
                transform: scale(0.2) !important; /* Shrinks deep */
                opacity: 0.2 !important; /* Blinks out */
                transition: none !important; /* No delay on the way down */
            }
            
            /* The 'Release' state happens immediately when you let go */
            .inner-dot-anim {
                transition: transform 0.08s ease-out, opacity 0.08s ease-out; /* Very fast pop back */
                pointer-events: none;
            }
        </style>

        <div style="display: flex; justify-content: space-between; align-items: center;  width: 100%; box-sizing: border-box;">
            
            <span style="color: #607d8b; font-size: 14px; font-weight: 500;">
                <?= esc($component['default_name']); ?>
            </span>
            
            <div class="trigger-button direction-btn" 
                 data-trigger-name="<?= esc($component['default_name']); ?>" 
                 data-switch-id="<?= esc($component['asperui_values'][0]); ?>"
                 style="width: 30px; height: 30px; border-radius: 50%; background-color: #2196F3; border: 2.5px solid #BBDEFB; cursor: pointer; display: flex; align-items: center; justify-content: center; -webkit-tap-highlight-color: transparent; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                
                <div class="inner-dot-anim" 
                     style="width: 18px; height: 18px; border-radius: 50%; background-color: white; transform: scale(1); opacity: 0.95;">
                </div>
            </div>
            
        </div>
    <?php else: ?>
        <div class="button-container" style="padding: 5px;">
            <button class="round-button trigger-button" 
                    data-trigger-name="<?= esc($component['default_name']); ?>" 
                    data-switch-id="08">
                <?= esc($component['default_name']); ?>
            </button>
        </div>
    <?php endif; ?>




        <!-- Button -->
               
                                                    <?php elseif ($ui_type === 'Button'): ?>
                                                        <div class="button-container">
                                        
                    <button class="mdc-button mdc-button--raised dynamic-action-button" 
                                                                    data-action="<?= esc($component['asperui_value']); ?>">
                                                                <span class="mdc-button__label"><?= esc($component['default_name']); ?></span>
                                                            </button>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>



                                        
                                        <!-- Trigger Components -->
                                                                                                                  <?php elseif ($component['Field_description'] === "Trigger"): ?>
                                            <?php
                                            $cmd_defaultvalue = explode(',', $component['default_name']);
                                            $cmd_uitype = explode(',', $component['ui_type']);
                                            
                                            foreach ($cmd_defaultvalue as $index => $default_value) {
                                                if (trim($default_value) === '') continue;
                                                
                                                $default_value = $cmd_defaultvalue[$index] ?? '';
                                                $uitype = $cmd_uitype[$index] ?? '';
                                                
                                                if ($uitype === 'Button') {
                                                    echo '<div class="mdc-layout-grid__cell mdc-layout-grid__cell--span-12">';
                                                    echo '<div class="mdc-card button-container">';
                                                    echo '<button type="button" class="mdc-button mdc-button--raised">' . htmlspecialchars(trim($default_value)) . '</button>';
                                                    echo '</div>';
                                                    echo '</div>';
                                                }
                                            }
                                            ?>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                
                <!-- Status Display Section - ONLY SHOWS ON STATUS PAGE -->
                <?php if ($pageNo === 'Status'): ?>
                <div class="mdc-layout-grid__cell mdc-layout-grid__cell--span-12">
                    <div class="mdc-card status-display-container" id="statusDisplayContainer">
                        <div class="status-display-title">
                            <i class="material-icons">device_hub</i>
                            Device Status Display
                        </div>
                        <div class="status-display-content" id="statusDisplayContent">
                            <?php if (!empty($statusDisplayData)): ?>
                                <div class="<?php echo $deviceStatus === 'ONLINE' ? 'status-online' : 'status-offline'; ?>">
                                    <?php echo $deviceStatus === 'ONLINE' ? '● ONLINE' : '● OFFLINE'; ?>
                                </div>
                                <div style="margin-top: 10px;">
                                    <?php echo nl2br(htmlspecialchars($statusDisplayData)); ?>
                                </div>
                            <?php else: ?>
                                <div class="status-offline">● OFFLINE</div>
                                <div style="margin-top: 10px; color: #757575;">
                                    Click "COMMAND GET STATUS" to retrieve device status information.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
</div>




















    <!-- JavaScript Libraries -->
    <script src="https://unpkg.com/@material/switch@latest/dist/mdc.switch.js"></script>
    <script src="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/material-components-web/11.0.0/material-components-web.min.js"></script>

<script>
const userId = <?php echo isset($userID) ? json_encode($userID) : 'null'; ?>;
const modelname = <?php echo isset($modelNumber) ? json_encode($modelNumber) : 'null'; ?>;
const nodeid = <?php echo isset($node_id) ? json_encode($node_id) : 'null'; ?>;
const currentPage = <?php echo isset($pageNo) ? json_encode($pageNo) : '"Page1.Operation"'; ?>;
const isStatusPage = <?php echo isset($pageNo) && $pageNo === 'Status' ? 'true' : 'false'; ?>;

console.log("Debug: userId =", userId);
console.log("Debug: modelname =", modelname);
console.log("Debug: nodeid =", nodeid);
console.log("Debug: currentPage =", currentPage);
console.log("Debug: isStatusPage =", isStatusPage);

</script>





    
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            initializeAllComponents();
        });

        function initializeAllComponents() {
            initializeTopAppBar();
            initializeSwitches();
            initializeSliders();
            initializeSelects();
            initializeTextFields();
            initializeTriggerButtons();
            initializeColorPaletteBar();
            initializeDynamicActionButtons();
            initializeTextInputs();
        }

        function initializeTopAppBar() {
            const topAppBarElement = document.querySelector('.mdc-top-app-bar');
            if (topAppBarElement) {
                mdc.topAppBar.MDCTopAppBar.attachTo(topAppBarElement);
            }
        }

        function initializeSwitches() {
            document.querySelectorAll('.mdc-switch').forEach((sw) => {
                if (!sw.classList.contains('mdc-switch--checked')) {
                    const switchControl = new mdc.switchControl.MDCSwitch(sw);
                }
                
                sw.querySelector('.mdc-switch__native-control').addEventListener('change', function() {
                    const switchId = sw.getAttribute('data-switch-id');
                    console.log(`${switchId}  :${this.checked ? 'ON' : 'OFF'}`);
                    
                    // Update status display
                    const statusDisplay = document.getElementById(`switchValueDisplay-${switchId}`);
                    if (statusDisplay) {
                        statusDisplay.textContent = this.checked ? 'ON' : 'OFF';
                        statusDisplay.className = this.checked ? 'status-indicator on' : 'status-indicator off';
                    }

                    // Send data to server
                    const data = {
                        node_id: nodeid,
                        device_id: nodeid,
                        page_name: currentPage,
                        payload: "01",
                        [switchId]: this.checked ? 1.0 : 0.0
                    };

                    console.log("Sending toggle data:", data);
                    
                    sendDataToServer(data);
                });
            });
        }

        function initializeTextInputs() {
            document.querySelectorAll('.mdc-text-field--outlined').forEach((textFieldEl) => {
                const textField = new mdc.textField.MDCTextField(textFieldEl);
                const container = textFieldEl.closest('.text-input-container') || textFieldEl.parentElement;
                
                // Find the "COMMAND GET STATUS" button
                const statusBtn = Array.from(container.querySelectorAll('button'))
                               .find(b => b.textContent.includes('STATUS'));

                if (statusBtn) {
                    statusBtn.onclick = function() {
                        // Send A1E70A for status request as specified
                        const data = {
                            node_id: nodeid,
                            device_id: nodeid,
                            page_name: "Status",
                            "Command Get Status": 1.0,
                            payload: "A1E70A"
                        };
                        
                        console.log("Sending Status Request:", data);
                        sendDataToServer(data, true);
                    };
                }
            });
        }

        function initializeSliders() {
            document.querySelectorAll('.mdc-slider').forEach((sliderElement) => {
                const slider = new mdc.slider.MDCSlider(sliderElement);
                const paramName = sliderElement.id.replace('slider-', '');
                
                // Set initial value
                const initialValue = parseFloat(document.getElementById(`sliderValueDisplay-${paramName}`).textContent.trim());
                slider.setValue(initialValue);

                slider.listen('MDCSlider:input', (event) => {
                    const value = slider.getValue();
                    const displayElement = document.getElementById(`sliderValueDisplay-${paramName}`);
                    
                    if (displayElement) {
                        displayElement.textContent = value;
                    }

                    const data = {
                        node_id: nodeid,
                        device_id: nodeid,
                        page_name: currentPage,
                        payload: value.toString(),
                        [paramName]: value
                    };
                    
                    console.log("Sending slider data:", data);
                    sendDataToServer(data);
                });
            });
        }

        function initializeSelects() {
            document.querySelectorAll('.mdc-select').forEach((selectElement) => {
                const select = mdc.select.MDCSelect.attachTo(selectElement);
                
                select.listen('MDCSelect:change', () => {
                    const paramName = selectElement.id.replace('select-', '');
                    const selectedValue = select.value;
                    
                    const data = {
                        node_id: nodeid,
                        device_id: nodeid,
                        page_name: currentPage,
                        payload: selectedValue,
                        [paramName]: selectedValue
                    };

                    console.log("Sending dropdown data:", data);
                    
                    sendDataToServer(data);
                });
            });
        }

        function initializeTextFields() {
            document.querySelectorAll('.mdc-text-field').forEach((textField) => {
                const mdcField = mdc.textField.MDCTextField.attachTo(textField);
                if (textField.querySelector('.mdc-text-field__input').value) {
                    mdcField.layout();
                }
            });
        }

        function initializeTriggerButtons() {
            document.querySelectorAll('.trigger-button').forEach((btn) => {
                btn.addEventListener('click', function() {
                    const param = btn.dataset.triggerName || "Command Get Status";
                    
                    const data = {
                        node_id: nodeid,
                        device_id: nodeid,
                        page_name: currentPage,
                        payload: "01",
                        [param]: 1.0
                    };

                    console.log("Sending trigger data:", data);
                    sendDataToServer(data);
                });
            });
        }

        function initializeColorPaletteBar() {
            document.querySelectorAll('.colorPaletteBar').forEach(function(bar) {
                const selector = bar.querySelector('.selector');
                const min = parseFloat(bar.getAttribute('data-min'));
                const max = parseFloat(bar.getAttribute('data-max'));
                const value = parseFloat(bar.getAttribute('data-value'));
                let isDragging = false;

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
                    if (!isDragging) {
                        const rect = bar.getBoundingClientRect();
                        const x = e.clientX - rect.left;
                        const newLeft = Math.max(0, Math.min(x, bar.offsetWidth - selector.offsetWidth));
                        updateSelectorPosition(newLeft);
                    }
                });

                bar.addEventListener('mousedown', function(e) {
                    isDragging = true;
                    const rect = bar.getBoundingClientRect();

                    function onMouseMove(e) {
                        const x = e.clientX - rect.left;
                        const newLeft = Math.max(0, Math.min(x, bar.offsetWidth - selector.offsetWidth));
                        updateSelectorPosition(newLeft);
                    }

                    function onMouseUp() {
                        isDragging = false;
                        document.removeEventListener('mousemove', onMouseMove);
                        document.removeEventListener('mouseup', onMouseUp);
                    }
                    
                    document.addEventListener('mousemove', onMouseMove);
                    document.addEventListener('mouseup', onMouseUp);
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
                node_id: nodeid,
                device_id: nodeid,
                page_name: currentPage,
                payload: color,
                [sliderid]: color
            };
            
            console.log("Sending color data:", data);
            sendDataToServer(data);
        }

        function initializeDynamicActionButtons() {
            document.querySelectorAll('.dynamic-action-button').forEach((button) => {
                button.addEventListener('click', function() {
                    const container = this.closest('.text-input-container');
                    const input = container ? container.querySelector('.mdc-text-field__input') : null;

                    if (input) {
                        const value = input.value.trim();
                        const parameterName = input.id;

                        const data = {
                            node_id: nodeid,
                            device_id: nodeid,
                            page_name: currentPage,
                            payload: value,
                            [parameterName]: value
                        };

                        console.log("Sending input data:", data);
                        sendDataToServer(data);
                    } else {
                        const action = this.dataset.action;
                        if (action && action.startsWith('http')) {
                            window.location.href = action;
                        } else if (action && typeof window[action] === 'function') {
                            window[action]();
                        } else {
                            const data = {
                                node_id: nodeid,
                                device_id: nodeid,
                                page_name: currentPage,
                                payload: action || "01",
                                [this.textContent.trim()]: 1.0
                            };
                            console.log("Sending button action:", data);
                            sendDataToServer(data);
                        }
                    }
                });
            });
        }

        function exampleFunction() {
            console.log('Example function called by dynamic button');
            const displayInputs = document.querySelectorAll('.display-input');
            
            displayInputs.forEach((input, index) => {
                console.log(`Value from ${input.id} (${index + 1}):`, input.value);
            });
        }

        // Function to fetch device status
        function fetchDeviceStatus() {
            if (!nodeid) return;
            
            console.log("Fetching device status for:", nodeid);
            
            fetch(`https://efactor.tech/v8/api.php?action=auto_get_nodes_params&node_id=${nodeid}&device_id=${nodeid}&_=${Date.now()}`)
                .then(res => res.json())
                .then(data => {
                    console.log("Device status received:", data);
                    updateConsoleWithDeviceData(data);
                    updateStatusDisplay(data); // NEW: Update status display
                })
                .catch(error => {
                    console.error('Error fetching device status:', error);
                    addConsoleMessage('error', 'Failed to fetch device status: ' + error.message);
                });
        }

        // NEW FUNCTION: Update status display with formatted data
        function updateStatusDisplay(data) {
            if (!isStatusPage) return; // Only update if we're on Status page
            
            const statusDisplay = document.getElementById('statusDisplayContent');
            if (!statusDisplay) return;
            
            if (!data || Object.keys(data).length === 0) {
                statusDisplay.innerHTML = '<div class="status-offline">● OFFLINE</div><div style="margin-top: 10px; color: #757575;">No data received from device</div>';
                return;
            }
            
            // Check if device is connected
            const isConnected = data.connected === 'true';
            
            // Find device data
            let deviceData = null;
            let statusData = null;
            
            for (const key in data) {
                if (strpos(key, 'fan_') === 0 || strpos(key, 'device_') === 0 || isArray(data[key])) {
                    deviceData = data[key];
                    if (deviceData && deviceData.Status) {
                        statusData = deviceData.Status;
                        break;
                    }
                }
            }
            
            let html = '';
            
            if (isConnected) {
                html += '<div class="status-online">● ONLINE</div>';
                
                if (statusData) {
                    html += '<div style="margin-top: 15px;">';
                    
                    // Format the status data nicely
                    for (const [param, value] of Object.entries(statusData)) {
                        if (param !== 'name' && value !== null && value !== undefined) {
                            const displayName = param.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                            html += `<div class="status-param">
                                        <span class="param-name">${displayName}:</span>
                                        <span class="param-value">${escapeHtml(value)}</span>
                                    </div>`;
                        }
                    }
                    
                    html += '</div>';
                } else {
                    html += '<div style="margin-top: 10px; color: #757575;">No status data available</div>';
                }
            } else {
                html += '<div class="status-offline">● OFFLINE</div>';
                html += '<div style="margin-top: 10px; color: #757575;">Device is not connected</div>';
            }
            
            statusDisplay.innerHTML = html;
            
            // Add timestamp
            const timestamp = new Date().toLocaleTimeString();
            const timestampElement = document.createElement('div');
            timestampElement.style.cssText = "font-size: 11px; color: #9e9e9e; margin-top: 10px; font-style: italic;";
            timestampElement.textContent = `Last updated: ${timestamp}`;
            statusDisplay.appendChild(timestampElement);
        }

        // Helper function to check if string contains substring
        function strpos(haystack, needle, offset) {
            var i = (haystack + '').indexOf(needle, (offset || 0));
            return i === -1 ? false : i;
        }

        // Helper function to check if variable is array
        function isArray(variable) {
            return Array.isArray(variable);
        }

        // Helper function to escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function updateConsoleWithDeviceData(data) {
            const consoleBox = document.querySelector('.console-content');
            if (!consoleBox) return;
            
            if (!data || Object.keys(data).length === 0) {
                consoleBox.innerHTML = `<div style="color:#ff5252;">No data received from device</div>`;
                return;
            }
            
            let html = '';
            
            // Check if device is connected
            const isConnected = data.connected === 'true';
            html += `<div style="color: ${isConnected ? '#4CAF50' : '#ff5252'}; font-weight: bold; margin-bottom: 10px;">
                        Device Status: ${isConnected ? 'ONLINE' : 'OFFLINE'}
                     </div>`;
            
            // Find device data in the response
            let deviceData = null;
            let deviceKey = null;
            
            for (const key in data) {
                if (key.startsWith('fan_') || key.startsWith('device_') || key.includes('Page1')) {
                    deviceKey = key;
                    deviceData = data[key];
                    break;
                }
            }
            
            if (deviceData) {
                // Handle different data structures
                let operationData = null;
                
                if (deviceData['Page1.Operation']) {
                    operationData = deviceData['Page1.Operation'];
                } else if (deviceData.Status) {
                    operationData = deviceData.Status;
                } else if (typeof deviceData === 'object') {
                    operationData = deviceData;
                }
                
                if (operationData) {
                    html += `<div style="font-family: monospace; font-size: 12px;">`;
                    for (const [key, value] of Object.entries(operationData)) {
                        if (key !== 'name' && typeof value !== 'object') {
                            html += `<div style="padding: 2px 0; border-bottom: 1px solid #333;">
                                        <span style="color: #80d8ff;">${key}:</span>
                                        <span style="color: #cfd8dc; margin-left: 10px;">${value}</span>
                                     </div>`;
                        }
                    }
                    html += `</div>`;
                } else {
                    html += `<div style="color:#ff5252;">No operation data available</div>`;
                }
            } else {
                html += `<div style="color:#ff5252;">No device data found in response</div>`;
            }
            
            consoleBox.innerHTML = html;
        }

        // Function to send data to server using the new API format
        function sendDataToServer(data, isStatusRequest = false) {
            // Use the new API endpoint
            const apiUrl = `https://efactor.tech/v8/api.php?action=user_update_nodes_params&node_id=${nodeid}`;
            
            console.log("Sending to API:", apiUrl);
            console.log("Data:", data);
            
            fetch(apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(result => {
                console.log("API Response:", result);
                
                if (isStatusRequest) {
                    // For status requests, fetch updated device data after 2 seconds
                    setTimeout(() => fetchDeviceStatus(), 2000);
                    addConsoleMessage('success', 'Status request sent successfully');
                } else {
                    // Show success toast for regular commands
                    showSuccessToast();
                    addConsoleMessage('success', 'Command sent successfully');
                }
            })
            .catch((error) => {
                console.error('Send data error:', error);
                addConsoleMessage('error', 'Failed to send command: ' + error.message);
            });
        }

        function addConsoleMessage(type, message) {
            const box = document.querySelector('.console-content');
            if (!box) return;

            const color = type === 'success' ? '#4CAF50' : (type === 'info' ? '#00bcd4' : '#ff5252');
            const msgDiv = document.createElement('div');
            
            msgDiv.style.cssText = "border-bottom: 1px solid #333; padding: 5px 10px; font-family: monospace; font-size: 13px; word-break: break-all; white-space: normal;";
            msgDiv.style.color = color;
            msgDiv.innerHTML = `[${new Date().toLocaleTimeString()}] > ${message}`;
            
            box.appendChild(msgDiv);
            box.scrollTop = box.scrollHeight;
        }

        function showSuccessToast() {
            const toast = document.createElement('div');
            toast.innerHTML = `<div style="display: flex; align-items: center; gap: 10px;">
                                <img src="https://efactor.tech/files/brand_logo/EFACTOR_IOE.png" style="width:20px; height:20px; filter: brightness(0) invert(1);">
                                <span style="font-weight: bold;">Success</span>
                              </div>`;
            
            toast.style.cssText = `
                position: fixed; bottom: 15%; left: 50%; transform: translateX(-50%);
                background: #03a9f4; 
                color: white; padding: 12px 24px; border-radius: 50px; 
                z-index: 10000; opacity: 0; transition: opacity 0.3s;
                box-shadow: 0 8px 25px rgba(3, 169, 244, 0.4); 
                border: 1px solid rgba(255,255,255,0.2);
            `;

            document.body.appendChild(toast);
            setTimeout(() => { toast.style.opacity = "1"; }, 10);
            setTimeout(() => {
                toast.style.opacity = "0";
                setTimeout(() => toast.remove(), 300);
            }, 2000);
        }

        // Handle button clicks for STATUS and LOG
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;
            const text = btn.innerText.toUpperCase().trim();

            if (text.includes("STATUS")) {
                e.preventDefault();
                
                // Send A1E70A for status request
                const data = {
                    node_id: nodeid,
                    device_id: nodeid,
                    page_name: "Status",
                    "Command Get Status": 1.0,
                    payload: "A1E70A"
                };
                
                console.log("Sending status request:", data);
                sendDataToServer(data, true);
            } 
            else if (text.includes("LOG")) { 
                e.preventDefault();
                // Send log request if needed
                const data = {
                    node_id: nodeid,
                    device_id: nodeid,
                    page_name: "Status",
                    payload: "00",
                    "DisplayLog": 1.0
                };
                console.log("Sending log request:", data);
                sendDataToServer(data);
            }
            else if (text.includes("SEND DATA")) {
                e.preventDefault();
                // Handle SEND DATA button - already handled in initializeDynamicActionButtons
            }
        });

        // Helper function to update slider value display
        function updateSliderValue(value, paramName) {
            const displayElement = document.getElementById(`sliderValueDisplay-${paramName}`);
            if (displayElement) {
                displayElement.textContent = value;
            }
        }
    </script>
</body>
</html>
