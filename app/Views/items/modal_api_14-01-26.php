<?php
date_default_timezone_set('Asia/Kolkata');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Multi-Step Form (Product + Command)</title>
    <style>
        /* Base Styles */
        body {
            background: linear-gradient(135deg, #e0f7fa, #ffffff);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            margin: 0;
            padding: 0;
        }

        .form-step { 
            display: none; 
        }
        
        .form-step.active { 
            display: block; 
        }
        
        .btn {
            padding: 12px 24px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            margin: 10px 5px;
        }
        
        .btn:hover {
            background-color: #0056b3;
        }
        
        .btn:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }
        
        .container {
            padding: 40px;
            max-width: 1200px;
            margin: 50px auto;
            background: #ffffff;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            border-radius: 16px;
        }
        
        h2 {
            text-align: center;
            color: #0056b3;
            font-size: 28px;
            margin-bottom: 30px;
        }
        
        /* Form Elements */
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            font-weight: 600;
            display: block;
            margin-bottom: 8px;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 14px;
            border-radius: 10px;
            border: 1px solid #ccc;
            background-color: #f9f9f9;
            font-size: 14px;
            transition: border-color 0.3s ease, background-color 0.3s ease;
            box-sizing: border-box;
        }
        
        input:focus, select:focus, textarea:focus {
            border-color: #007bff;
            background-color: #fff;
            outline: none;
        }
        
        input.error, select.error, textarea.error {
            border-color: #dc3545;
        }
        
        small {
            display: block;
            margin-top: 4px;
            color: #777;
        }
        
        small.error {
            color: #dc3545;
        }
        
        .required::after {
            content: " *";
            color: #dc3545;
        }

        /* Progress Indicator */
        .progress-bar {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
            max-width: 1200px;
            margin: 0 auto 50px;
            padding: 0 40px;
        }
        
        .progress-bar::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 2px;
            background-color: #e0e0e0;
            z-index: 1;
        }
        
        .progress-step {
            position: relative;
            z-index: 2;
            text-align: center;
            flex: 1;
        }
        
        .progress-step-circle {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background-color: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: #fff;
            font-weight: bold;
        }
        
        .progress-step.active .progress-step-circle {
            background-color: #007bff;
        }
        
        .progress-step.completed .progress-step-circle {
            background-color: #28a745;
        }
        
        /* Table Styles */
        .table-container {
            margin-top: 30px;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table-header {
            background: #f8f9fa;
            padding: 15px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-responsive {
            overflow-x: auto !important;
            overflow-y: auto;
            max-width: 100%;
            width: 100%;
            display: block;
        }

        .dynamic-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            min-width: 2000px;
        }
        
        .dynamic-table th {
            background: #e9ecef;
            padding: 10px 8px;
            text-align: center;
            border: 1px solid #dee2e6;
            font-weight: 600;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .dynamic-table td {
            padding: 8px;
            border: 1px solid #dee2e6;
            text-align: center;
            vertical-align: middle;
        }
        
        .dynamic-table input,
        .dynamic-table select {
            width: 100%;
            padding: 6px 8px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 11px;
            background: white;
            min-height: 32px;
            box-sizing: border-box;
        }
        
        .dynamic-table input:focus,
        .dynamic-table select:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
        }
        
        /* Move buttons styles */
        .sno-column {
            width: 100px;
            background: #f8f9fa;
            font-weight: bold;
            text-align: center;
            position: sticky;
            left: 0;
            z-index: 5;
        }
        
        .move-column {
            width: 80px;
            background: #f8f9fa;
            text-align: center;
            position: sticky;
            left: 100px;
            z-index: 5;
        }
        
        .action-column {
            width: 120px;
            position: sticky;
            right: 0;
            background: #f8f9fa;
            z-index: 5;
        }
        
        .move-buttons {
            display: flex;
            flex-direction: column;
            gap: 2px;
            align-items: center;
        }
        
        .move-buttons-horizontal {
            display: flex;
            gap: 4px;
            justify-content: center;
            align-items: center;
        }
        
        .remove-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 11px;
        }
        
        .remove-btn:hover {
            background: #c82333;
        }
        
        .add-row-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            margin: 15px 5px;
        }
        
        .add-row-btn:hover {
            background: #218838;
        }
        
        /* Navigation */
        .form-navigation {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }
        
        .note-text {
            color: green;
            font-size: small;
            margin-top: 5px;
        }
        
        /* Compact form controls for table */
        .compact-input {
            padding: 4px 6px !important;
            font-size: 11px !important;
            min-height: 28px !important;
        }
        
        .compact-select {
            padding: 4px 6px !important;
            font-size: 11px !important;
            min-height: 28px !important;
        }
        
        /* Form Layout */
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .form-col {
            flex: 1;
        }
        
        /* Validation Styles */
        .validation-summary {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            display: none;
        }
        
        .validation-summary ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .validation-summary li {
            color: #721c24;
            margin-bottom: 5px;
        }
        
        /* Move instruction */
        .move-instruction {
            padding: 8px 15px;
            background: #e7f3ff;
            border-bottom: 1px solid #b3d9ff;
            font-size: 12px;
            color: #0066cc;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .move-instruction-text {
            flex: 1;
        }
        
        .table-indicator {
            font-weight: bold;
            color: #0056b3;
        }

        /* Auto-calculated fields */
        .auto-calculated {
            background-color: #e8f5e8 !important;
            color: #155724;
            font-weight: bold;
        }

        .readonly-field {
            background-color: #f8f9fa !important;
            cursor: not-allowed;
        }

        /* Save button styling */
        .save-btn-container {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .save-btn {
            background-color: #28a745;
            color: white;
            padding: 15px 40px;
            font-size: 18px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .save-btn:hover {
            background-color: #218838;
        }

        /* Step validation error */
        .step-error {
            color: #dc3545;
            font-size: 14px;
            margin-top: 10px;
            display: none;
        }

        .error-border {
            border: 2px solid red !important;
        }

        .step-error {
            color: red;
            display: none;
            margin-bottom: 10px;
        }

        /* --- NEW PINK HIGHLIGHT CSS --- */
        .pink-highlight {
            background-color: #ffc0cb !important;
        }
        .pink-highlight input {
            background-color: #ffc0cb !important;
            border: 1px solid #ff8095 !important;
        }

     .error {
    border: 2px solid #ff4d4d !important;
    background-color: #fff2f2 !important;
}

.error-message {
    background-color: #fce4e4;
    border: 1px solid #fcc;
    padding: 10px;
    margin: 10px 0;
    color: #cc0000;
    display: none;
    border-radius: 5px;
}

.auto-calculated {
    background-color: #e8f5e8 !important; /* Soft green */
    color: #155724;
    font-weight: bold;
    border: 1px solid #c3e6cb !important;
}
    </style>
</head>
<body>

<!-- Progress Indicator -->
<div class="progress-bar">
    <div class="progress-step active" id="step-indicator-1">
        <div class="progress-step-circle">1</div>
        <span>Product Info</span>
    </div>
    <div class="progress-step" id="step-indicator-2">
        <div class="progress-step-circle">2</div>
        <span>Command Frame</span>
    </div>
    <div class="progress-step" id="step-indicator-3">
        <div class="progress-step-circle">3</div>
        <span>Response Frame</span>
    </div>
    <div class="progress-step" id="step-indicator-4">
        <div class="progress-step-circle">4</div>
        <span>Error Frame</span>
    </div>
</div>

<?php echo form_open(get_uri("items/saveapi"), array("id" => "file-form", "class" => "general-form")); ?>

<!-- Step 1: Product Information -->
<div id="step-1" class="form-step active">
    <div class="container">
        <h2>PRODUCT INFORMATION</h2>
        
        <div id="step1-error" class="step-error"></div>

        <div class="form-group">
            <label for="par_parametername" class="required">Parameter Names</label>
            <input type="text" name="parametername" id="par_parametername" 
                   placeholder="Enter parameter name" oninput="validateParamLive(); syncParameterNameToAll(this.value)" />
            <input type="hidden" id="default-param-list" value='<?= json_encode($paramNames ?? []); ?>'>
            <small id="duplicate-error" style="color:red; display:none;">
               ⚠️ Parameter already exists for this model!
            </small>
            <small id="char-error" style="color:red; display:none;">
                ❌ Special characters like ! @ # $ % ^ & * - + = / are not allowed (except _ and space)
            </small>
        </div>

        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="productname">Product Name</label>
                    <input type="text" class="form-control" value="<?php echo $category; ?>" id="productname" name="productname" readonly>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="brandname">Brand Name</label>
                    <input type="text" class="form-control" value="<?php echo $brand; ?>" id="brandname" name="brandname" readonly>
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="modelname">Model Name</label>
                    <input type="text" class="form-control" value="<?= esc($model_name) ?>" id="modelname" name="modelname" readonly>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="date">Date</label>
                    <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" />
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="numberofpages" class="required">Page Number</label>
                    <input type="text" name="numberofpages" id="numberofpages" placeholder="e.g., 1" />
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="Sequence" class="required">Sequence No</label>
                    <input type="text" name="Sequence" id="Sequence" placeholder="e.g., 1" />
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="pagenames" class="required">Page Names</label>
            <input type="text" name="pagenames" id="pagenames" placeholder="e.g., Fan Page" onblur="validatePageName()" />
        </div>

        <div class="form-group">
            <label for="productdescription">Product Description</label>
            <textarea name="productdescription" id="productdescription" rows="4" 
                      placeholder="Describe the product (max 300 words)..." oninput="checkWordCount(this)"></textarea>
            <small>Max 300 words</small>
        </div>

        <div class="form-navigation">
            <div></div>
            <button class="btn" type="button" onclick="goToNextStep(1)">Next</button>
        </div>
    </div>
</div>

<!-- Step 2: Command Frame -->
<div id="step-2" class="form-step">
    <div class="container">
        <input type="hidden" name="id" value="<?php echo $id; ?>" />
        <h2>COMMAND FRAME</h2>
        
        <div id="step2-error" class="step-error"></div>

        <!-- Parameter Name -->
        <div class="form-group">
            <label for="com_parametername">Parameter Name</label>
            <input type="text" name="cmd_parametername" id="com_parametername" readonly />
        </div>

        <!-- Data Flow Direction -->
        <div class="form-group">
            <label for="cmd_data_flow_direction" class="required">Data Flow Direction</label>
            <select name="cmd_data_flow_direction" id="cmd_data_flow_direction">
                <option value="">Select Direction</option>
                <option value="App/Server to Device">App/Server to Device</option>
                <option value="Device to App/Server">Device to App/Server</option>
            </select>
        </div>

        <!-- Frame Type -->
        <div class="form-group">
            <label for="cmd_frametype" class="required">Frame Type</label>
            <select name="cmd_frametype" id="cmd_frametype">
                <option value="COMMAND">COMMAND</option>
            </select>
        </div>

        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="cmd_framesizeinbytes" class="required">Frame size in bytes</label>
                    <input type="number" id="cmd_framesizeinbytes" name="cmd_framesizeinbytes" placeholder="Enter number" min="0" />
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="cmd_noofrows" class="required">No of rows</label>
                    <input type="number" id="cmd_noofrows" name="cmd_noofrows" readonly value="0" />
                </div>
            </div>
        </div>

        <!-- Frame Trigger -->
        <div class="form-group">
            <label for="cmd_frame_trigger_options" class="required">Frame Trigger</label>
            <select name="cmd_frame_trigger_options" id="cmd_frame_trigger_options">
                <option value="None">None</option>
                <option value="Text">Text</option>
                <option value="Toggle Switch">Toggle Switch</option>
                <option value="Notification">Notification</option>
                <option value="Console">Console</option>
                <option value="Enter Text">Enter Text</option>
                <option value="Slider">Slider</option>
                <option value="Brightness Slider">Brightness Slider</option>
                <option value="Airflow Slider">Airflow Slider</option>
                <option value="CCT Slider">CCT Slider</option>
                <option value="Saturation Slider">Saturation Slider</option>
                <option value="Hue Slider">Hue Slider</option>
                <option value="Hue Slider Custom">Hue Slider Custom</option>
                <option value="Hue Circle">Hue Circle</option>
                <option value="Push Button">Push Button (Big)</option>
                <option value="Drop Down">Drop Down</option>
                <option value="Trigger">Trigger</option>
                <option value="Display">Display</option>
                <option value="Button">Button (Big)</option>
                <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                <option value="Toast Display">Toast Display</option>
            </select>
        </div>

        <div class="form-group">
            <label for="cmd_multiple_ui" class="required">Multiple UI</label>
            <select name="cmd_multipleui" id="cmd_multipleui">
                <option value="false">False</option>
                <option value="true">True</option>     
            </select>
        </div>

        <div class="form-group">
            <label for="cmd_trigger_ui" class="required">Trigger UI</label>
            <select name="cmd_triggerui" id="cmd_triggerui">
                <option value="false">False</option>
                <option value="true">True</option> 
            </select>
        </div>

        <div class="form-group">
            <label for="cmd_voice_command">Voice Command(optional)</label>
            <input type="text" id="cmd_voice_command" name="cmd_voice_command" placeholder="Yes/No" />
        </div>

        <div class="form-group">
            <label for="cmd_voice_control_instruction">Voice Control Instruction Command(optional)</label>
            <input type="text" id="cmd_voice_control_instruction" name="cmd_voice_control_instruction" placeholder="ex: Turn on Fan" />
        </div>

        <div class="form-group">
            <label for="cmd_remarks">Remarks (Optional)</label>
            <textarea id="cmd_remarks" name="cmd_remarks" placeholder="Enter your remarks here..." rows="3"></textarea>
        </div>

        <!-- Command Frame Table -->
        <div class="table-container">
            <div class="table-header">
                <h3 style="margin: 0; color: #333;">Command Frame Configuration</h3>
                <div>
                    <button type="button" class="add-row-btn" onclick="addRow('cmd')">+ Add Row</button>
                    <button type="button" class="add-row-btn" onclick="clearTable('cmd')">Clear Table</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="dynamic-table" id="additionalTable">
                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Start Byte</th>
                            <th>End Byte</th>
                            <th>Field Description</th>
                            <th>No of Bytes</th>
                            <th>Bit Size</th>
                            <th>Data Type</th>
                            <th>Value Definition</th>
                            <th>Display Min</th>
                            <th>Display Max</th>
                            <th>Hex Min</th>
                            <th>Hex Max</th>
                            <th>UI Type</th>
                            <th>UI ID</th>
                            <th>AS PER UI</th>
                            <th>UI Serial No</th>
                            <th>UI Values</th>
                            <th>UI Page No</th>
                            <th>UI In/Out</th>
                            <th>Slider Step</th>
                            <th>Default Value</th>
                            <th>Dev Notes</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="additionalTableBody">
                        <!-- Rows will be dynamically inserted here -->
                    </tbody>
                </table>
            </div>
        </div>

        <div class="form-navigation">
            <button class="btn" type="button" onclick="goToPreviousStep(2)">Back</button>
            <button class="btn" type="button" onclick="goToNextStep(2)">Next</button>
        </div>
    </div>
</div>

<!-- Step 3: Response Frame -->
<div id="step-3" class="form-step">
    <div class="container">
        <h2>RESPONSE FRAME</h2>
        
        <div id="step3-error" class="step-error"></div>

        <div class="form-group">
            <label for="resp_parametername">Parameter Name</label>
            <input type="text" name="resp_parametername" id="resp_parametername" readonly />
        </div>

        <!-- Data Flow Direction -->
        <div class="form-group">
            <label for="resp_data_flow_direction" class="required">Data Flow Direction</label>
            <select name="resp_data_flow_direction" id="resp_data_flow_direction">
                <option value="">Select Direction</option>
                <option value="App/Server to Device">App/Server to Device</option>
                <option value="Device to App/Server">Device to App/Server</option>
            </select>
        </div>

        <!-- Frame Type -->
        <div class="form-group">
            <label for="resp_frametype" class="required">Frame Type</label>
            <select name="resp_frametype" id="resp_frametype">
                <option value="RESPONSE">RESPONSE</option>
            </select>
        </div>

        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="resp_framesizeinbytes" class="required">Frame size in bytes</label>
                    <input type="number" id="resp_framesizeinbytes" name="resp_framesizeinbytes" placeholder="Enter number" min="0" />
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="resp_noofrows" class="required">No of rows</label>
                    <input type="number" id="resp_noofrows" name="resp_noofrows" readonly value="0" />
                </div>
            </div>
        </div>

        <!-- Frame Trigger -->
        <div class="form-group">
            <label for="resp_frame_trigger" class="required">Frame Trigger</label>
            <select name="resp_frametrigger" id="resp_frametrigger">
                <option value="None">None</option>
                <option value="Text">Text</option>
                <option value="Toggle Switch">Toggle Switch</option>
                <option value="Notification">Notification</option>
                <option value="Console">Console</option>
                <option value="Enter Text">Enter Text</option>
                <option value="Slider">Slider</option>
                <option value="Brightness Slider">Brightness Slider</option>
                <option value="Airflow Slider">Airflow Slider</option>
                <option value="CCT Slider">CCT Slider</option>
                <option value="Saturation Slider">Saturation Slider</option>
                <option value="Hue Slider">Hue Slider</option>
                <option value="Hue Slider Custom">Hue Slider Custom</option>
                <option value="Hue Circle">Hue Circle</option>
                <option value="Push Button">Push Button (Big)</option>
                <option value="Drop Down">Drop Down</option>
                <option value="Trigger">Trigger</option>
                <option value="Display">Display</option>
                <option value="Button">Button (Big)</option>
                <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                <option value="Toast Display">Toast Display</option>
            </select>
        </div>

        <!-- Multiple UI -->
        <div class="form-group">
            <label for="resp_multiple_ui" class="required">Multiple UI</label>
            <select name="resp_multipleui" id="resp_multipleui">
                <option value="false">False</option>
                <option value="true">True</option> 
            </select>
        </div>

        <!-- Trigger UI -->
        <div class="form-group">
            <label for="resp_trigger_ui" class="required">Trigger UI</label>
            <select name="resp_triggerui" id="resp_triggerui">
                <option value="false">False</option>
                <option value="true">True</option> 
            </select>
        </div>

        <!-- Voice Command -->
        <div class="form-group">
            <label for="resp_voice_command">Voice Command(optional)</label>
            <input type="text" id="resp_voice_command" name="resp_voice_command" placeholder="Yes/No" />
        </div>

        <div class="form-group">
            <label for="resp_voice_control_instruction">Voice Control Instruction Command(optional)</label>
            <input type="text" id="resp_voice_control_instruction" name="resp_voice_control_instruction" placeholder="ex: Turn on Fan" />
        </div>

        <div class="form-group">
            <label for="resp_remarks">Remarks(optional)</label>
            <textarea id="resp_remarks" name="resp_remarks" placeholder="Enter your remarks here..." rows="3"></textarea>
        </div>

        <!-- Response Frame Table -->
        <div class="table-container">
            <div class="table-header">
                <h3 style="margin: 0; color: #333;">Response Frame Configuration</h3>
                <div>
                    <button type="button" class="add-row-btn" onclick="addRow('resp')">+ Add Row</button>
                    <button type="button" class="add-row-btn" onclick="clearTable('resp')">Clear Table</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="dynamic-table" id="responseTable">
                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Start Byte</th>
                            <th>End Byte</th>
                            <th>Field Description</th>
                            <th>No of Bytes</th>
                            <th>Bit Size</th>
                            <th>Data Type</th>
                            <th>Value Definition</th>
                            <th>Display Min</th>
                            <th>Display Max</th>
                            <th>Hex Min</th>
                            <th>Hex Max</th>
                            <th>UI Type</th>
                            <th>UI ID</th>
                            <th>AS PER UI</th>
                            <th>UI Serial No</th>
                            <th>UI Values</th>
                            <th>UI Page No</th>
                            <th>UI In/Out</th>
                            <th>Slider Step</th>
                            <th>Default Value</th>
                            <th>Dev Notes</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="responseTableBody">
                        <!-- Rows will be dynamically inserted here -->
                    </tbody>
                </table>
            </div>
        </div>

        <div class="form-navigation">
            <button class="btn" type="button" onclick="goToPreviousStep(3)">Back</button>
            <button class="btn" type="button" onclick="goToNextStep(3)">Next</button>
        </div>
    </div>
</div>

<!-- Step 4: Error Frame -->
<div id="step-4" class="form-step">
    <div class="container">
        <h2>ERROR FRAME</h2>
        
        <div id="step4-error" class="step-error"></div>

        <div class="form-group">
            <label for="error_parametername">Parameter Name</label>
            <input type="text" name="error_parametername" id="error_parametername" readonly />
        </div>

        <!-- Data Flow Direction -->
        <div class="form-group">
            <label for="error_data_flow_direction" class="required">Data Flow Direction</label>
            <select name="error_data_flow_direction" id="error_data_flow_direction">
                <option value="">Select Direction</option>
                <option value="App/Server to Device">App/Server to Device</option>
                <option value="Device to App/Server">Device to App/Server</option>
            </select>
        </div>

        <!-- Frame Type -->
        <div class="form-group">
            <label for="error_frametype" class="required">Frame Type</label>
            <select name="error_frametype" id="error_frametype">
                <option value="ERROR">ERROR</option>
            </select>
        </div>

        <div class="form-row">
            <div class="form-col">
                <div class="form-group">
                    <label for="error_framesizeinbytes" class="required">Frame size in bytes</label>
                    <input type="number" id="error_framesizeinbytes" name="error_framesizeinbytes" placeholder="Enter number" min="0" />
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="error_noofrows" class="required">No of rows</label>
                    <input type="number" id="error_noofrows" name="error_noofrows" readonly value="0" />
                </div>
            </div>
        </div>

        <!-- Frame Trigger -->
        <div class="form-group">
            <label for="error_frame_trigger" class="required">Frame Trigger</label>
            <select name="error_frametrigger" id="error_frametrigger">
                <option value="None">None</option>
                <option value="Text">Text</option>
                <option value="Toggle Switch">Toggle Switch</option>
                <option value="Notification">Notification</option>
                <option value="Console">Console</option>
                <option value="Enter Text">Enter Text</option>
                <option value="Slider">Slider</option>
                <option value="Brightness Slider">Brightness Slider</option>
                <option value="Airflow Slider">Airflow Slider</option>
                <option value="CCT Slider">CCT Slider</option>
                <option value="Saturation Slider">Saturation Slider</option>
                <option value="Hue Slider">Hue Slider</option>
                <option value="Hue Slider Custom">Hue Slider Custom</option>
                <option value="Hue Circle">Hue Circle</option>
                <option value="Push Button">Push Button (Big)</option>
                <option value="Drop Down">Drop Down</option>
                <option value="Trigger">Trigger</option>
                <option value="Display">Display</option>
                <option value="Button">Button (Big)</option>
                <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                <option value="Toast Display">Toast Display</option>
            </select>
        </div>

        <!-- Multiple UI -->
        <div class="form-group">
            <label for="error_multiple_ui" class="required">Multiple UI</label>
            <select name="error_multipleui" id="error_multipleui">
                <option value="false">False</option>
                <option value="true">True</option> 
            </select>
        </div>

        <!-- Trigger UI -->
        <div class="form-group">
            <label for="error_trigger_ui" class="required">Trigger UI</label>
            <select name="error_triggerui" id="error_triggerui">
                <option value="false">False</option>
                <option value="true">True</option> 
            </select>
        </div>

        <!-- Voice Command -->
        <div class="form-group">
            <label for="error_voice_command">Voice Command(optional)</label>
            <input type="text" id="error_voice_command" name="error_voice_command" placeholder="Yes/No" />
        </div>

        <div class="form-group">
            <label for="error_voice_control_instruction">Voice Control Instruction Command(optional)</label>
            <input type="text" id="error_voice_control_instruction" name="error_voice_control_instruction" placeholder="ex: Turn on Fan" />
        </div>

        <div class="form-group">
            <label for="error_remarks">Remarks(optional)</label>
            <textarea id="error_remarks" name="error_remarks" placeholder="Enter your remarks here..." rows="3"></textarea>
        </div>

        <!-- Error Frame Table -->
        <div class="table-container">
            <div class="table-header">
                <h3 style="margin: 0; color: #333;">Error Frame Configuration</h3>
                <div>
                    <button type="button" class="add-row-btn" onclick="addRow('error')">+ Add Row</button>
                    <button type="button" class="add-row-btn" onclick="clearTable('error')">Clear Table</button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="dynamic-table" id="errorTable">
                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Start Byte</th>
                            <th>End Byte</th>
                            <th>Field Description</th>
                            <th>No of Bytes</th>
                            <th>Bit Size</th>
                            <th>Data Type</th>
                            <th>Value Definition</th>
                            <th>Display Min</th>
                            <th>Display Max</th>
                            <th>Hex Min</th>
                            <th>Hex Max</th>
                            <th>UI Type</th>
                            <th>UI ID</th>
                            <th>AS PER UI</th>
                            <th>UI Serial No</th>
                            <th>UI Values</th>
                            <th>UI Page No</th>
                            <th>UI In/Out</th>
                            <th>Slider Step</th>
                            <th>Default Value</th>
                            <th>Dev Notes</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="errorTableBody">
                        <!-- Rows will be dynamically inserted here -->
                    </tbody>
                </table>
            </div>
        </div>

        <div class="save-btn-container">
          <button type="button" class="save-btn" onclick="saveErrorFrame()">Save Configuration</button>
        </div>

        <div class="form-navigation">
            <button class="btn" type="button" onclick="goToPreviousStep(4)">Back</button>
        </div>
    </div>
</div>

<?php echo form_close(); ?>

<script>
/* ===========================
   JavaScript - main script
   =========================== */

// Global variables
let currentStep = 1;
const totalSteps = 4;

// Initialize form
document.addEventListener("DOMContentLoaded", function() {
    console.log("DOM Loaded - Initializing form");
    
    // Sync parameter name listeners
    syncParameterNameToAllSteps();
    updateProgressIndicator();

    // Initialize tables (adds initial rows if none)
    initializeTables();

    // Attach handlers to any existing rows (if page was pre-populated)
    ['additionalTableBody','responseTableBody','errorTableBody'].forEach(id => {
        const tbody = document.getElementById(id);
        if (!tbody) return;
        const prefix = id === 'additionalTableBody' ? 'cmd' : (id === 'responseTableBody' ? 'resp' : 'error');
        console.log(`Setting up rows for ${prefix} table (${tbody.rows.length} rows)`);
        
        Array.from(tbody.rows).forEach((row, idx) => {
            attachUIChangeHandlerForRow(row, prefix, idx + 1);
            attachFieldDescriptionHandler(row, prefix, idx + 1);
            attachUIChangeValidationHandler(row, prefix, idx + 1);
            setupByteCalculation(row, prefix, idx + 1);
            attachFieldDescriptionChangeHandler(row, prefix, idx + 1); // NEW: Add field description change handler
        });
        // update frame size fields to reflect current rows
        updateFrameCountsForPrefix(prefix);
    });

    // Initialize cmd frame size based on existing rows
    updateFrameCountsForPrefix('cmd');
    updateFrameCountsForPrefix('resp');
    updateFrameCountsForPrefix('error');
    
    console.log("Initialization complete");
});

// Initialize all tables
function initializeTables() {
    console.log("Initializing tables");
    // If tables are empty, add two rows by default (only for fresh forms)
    const tables = [
        {id:'additionalTableBody', prefix:'cmd'}, 
        {id:'responseTableBody', prefix:'resp'}, 
        {id:'errorTableBody', prefix:'error'}
    ];
    
    tables.forEach(t => {
        const tbody = document.getElementById(t.id);
        if (!tbody) return;
        console.log(`${t.id}: ${tbody.rows.length} rows`);
        if (tbody.rows.length === 0) {
            console.log(`Adding 2 rows to ${t.id}`);
            for (let i = 0; i < 2; i++) {
                addRow(t.prefix);
            }
        } else {
            // ensure indices & handlers are correct
            updateSerialNumbers(t.id);
        }
    });
}

// ======================================================
// NEW FUNCTION: Update Default Value based on Field Description
// ======================================================
function updateDefaultValueBasedOnFieldDescription(selectElement, prefix, index) {
    if (!selectElement) return;
    
    const fieldDescription = selectElement.value;
    const row = selectElement.closest('tr');
    if (!row) return;
    
    const defaultValueInput = row.querySelector(`input[name="defaultValue_${prefix}_${index}"]`);
    const parameterName = document.getElementById('par_parametername').value;
    
    if (defaultValueInput) {
        if (fieldDescription === 'Data') {
            // Set Default Value to Parameter Name
            defaultValueInput.value = parameterName;
            defaultValueInput.classList.add('auto-calculated');
            defaultValueInput.readOnly = true;
        } else {
            // Clear Default Value
            defaultValueInput.value = '';
            defaultValueInput.classList.remove('auto-calculated');
            defaultValueInput.readOnly = false;
        }
    }
    
    // Also update the hidden field
    const hiddenField = row.querySelector(`input[name="${prefix}_defaultvalue_${index}"]`);
    if (hiddenField) {
        hiddenField.value = defaultValueInput ? defaultValueInput.value : '';
    }
}

// ======================================================
// NEW FUNCTION: Attach field description change handler
// ======================================================
function attachFieldDescriptionChangeHandler(row, prefix, index) {
    if (!row) return;
    
    const fieldDescSelect = row.querySelector(`select[name="fieldDescription_${prefix}_${index}"]`);
    if (fieldDescSelect) {
        // Remove existing event listener to avoid duplicates
        const newFieldDescSelect = fieldDescSelect.cloneNode(true);
        fieldDescSelect.parentNode.replaceChild(newFieldDescSelect, fieldDescSelect);
        
        // Add event listener for field description change
        newFieldDescSelect.addEventListener('change', function() {
            updateDefaultValueBasedOnFieldDescription(this, prefix, index);
        });
        
        // Also trigger on initial load if value is already "Data"
        if (newFieldDescSelect.value === 'Data') {
            updateDefaultValueBasedOnFieldDescription(newFieldDescSelect, prefix, index);
        }
    }
}

// ======================================================
// NAVIGATION FUNCTIONS
// ======================================================

function showStep(step) {
    // Hide all steps
    document.querySelectorAll('.form-step').forEach(div => {
        div.classList.remove('active');
    });
    
    // Show current step
    const el = document.getElementById('step-' + step);
    if (el) {
        el.classList.add('active');
    }
    
    currentStep = step;
    updateProgressIndicator();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goToNextStep(current) {
    // Validate current step
    if (validateStep(current)) {
        if (current < totalSteps) {
            showStep(current + 1);
        }
    }
}

function goToPreviousStep(current) {
    if (current > 1) {
        showStep(current - 1);
    }
}

// Progress indicator
function updateProgressIndicator() {
    for (let i = 1; i <= totalSteps; i++) {
        const stepIndicator = document.getElementById('step-indicator-' + i);
        if (!stepIndicator) continue;
        
        stepIndicator.classList.remove('active', 'completed');
        
        if (i < currentStep) {
            stepIndicator.classList.add('completed');
        } else if (i === currentStep) {
            stepIndicator.classList.add('active');
        }
    }
}

// Update frame size and number of rows for a given prefix (cmd/resp/error)
function updateFrameCountsForPrefix(prefix) {
    const tableId = prefix === 'cmd' ? 'additionalTableBody' : 
                   (prefix === 'resp' ? 'responseTableBody' : 'errorTableBody');
    const tableBody = document.getElementById(tableId);
    const count = tableBody ? tableBody.rows.length : 0;

    if (prefix === 'cmd') {
        const fs = document.getElementById('cmd_framesizeinbytes');
        const nr = document.getElementById('cmd_noofrows');
        if (fs) fs.value = count;
        if (nr) nr.value = count;
    } else if (prefix === 'resp') {
        const fs = document.getElementById('resp_framesizeinbytes');
        const nr = document.getElementById('resp_noofrows');
        if (fs) fs.value = count;
        if (nr) nr.value = count;
    } else if (prefix === 'error') {
        const fs = document.getElementById('error_framesizeinbytes');
        const nr = document.getElementById('error_noofrows');
        if (fs) fs.value = count;
        if (nr) nr.value = count;
    }
}

// Frame size and rows management (user input of frame size will add/remove rows for cmd)
const frameSizeInput = document.getElementById('cmd_framesizeinbytes');
const noOfRowsInput = document.getElementById('cmd_noofrows');

if (frameSizeInput && noOfRowsInput) {
    frameSizeInput.addEventListener('input', () => {
        const frameSize = parseInt(frameSizeInput.value) || 0;
        noOfRowsInput.value = frameSize; // update read-only no of rows

        const tableBody = document.getElementById('additionalTableBody');
        if (!tableBody) return;
        const currentRows = tableBody.rows.length;

        // Add rows if frameSize > currentRows
        for (let i = currentRows; i < frameSize; i++) {
            addRow('cmd');
        }

        // Remove rows if frameSize < currentRows
        for (let i = currentRows; i > frameSize; i--) {
            tableBody.deleteRow(i - 1);
        }

        updateSerialNumbers('additionalTableBody');
        updateMoveButtons('additionalTableBody');
        updateFrameCountsForPrefix('cmd');
    });
}

// Response frame size listener
const respFrameSizeInput = document.getElementById('resp_framesizeinbytes');
const respNoOfRowsInput = document.getElementById('resp_noofrows');

if (respFrameSizeInput && respNoOfRowsInput) {
    respFrameSizeInput.addEventListener('input', () => {
        const frameSize = parseInt(respFrameSizeInput.value) || 0;
        respNoOfRowsInput.value = frameSize;

        const tableBody = document.getElementById('responseTableBody');
        if (!tableBody) return;
        const currentRows = tableBody.rows.length;

        // Add rows if frameSize > currentRows
        for (let i = currentRows; i < frameSize; i++) {
            addRow('resp');
        }

        // Remove rows if frameSize < currentRows
        for (let i = currentRows; i > frameSize; i--) {
            tableBody.deleteRow(i - 1);
        }

        updateSerialNumbers('responseTableBody');
        updateMoveButtons('responseTableBody');
        updateFrameCountsForPrefix('resp');
    });
}

// Error frame size listener
const errorFrameSizeInput = document.getElementById('error_framesizeinbytes');
const errorNoOfRowsInput = document.getElementById('error_noofrows');

if (errorFrameSizeInput && errorNoOfRowsInput) {
    errorFrameSizeInput.addEventListener('input', () => {
        const frameSize = parseInt(errorFrameSizeInput.value) || 0;
        errorNoOfRowsInput.value = frameSize;

        const tableBody = document.getElementById('errorTableBody');
        if (!tableBody) return;
        const currentRows = tableBody.rows.length;

        // Add rows if frameSize > currentRows
        for (let i = currentRows; i < frameSize; i++) {
            addRow('error');
        }

        // Remove rows if frameSize < currentRows
        for (let i = currentRows; i > frameSize; i--) {
            tableBody.deleteRow(i - 1);
        }

        updateSerialNumbers('errorTableBody');
        updateMoveButtons('errorTableBody');
        updateFrameCountsForPrefix('error');
    });
}

// ======================================================
// MAIN AUTO-CALCULATION FUNCTION
// ======================================================
function calculateByteValues(row, startByteInput, endByteInput, prefix, index) {
    console.log(`[CALC] calculateByteValues called for ${prefix} row ${index}`);
    
    const startByte = parseInt(startByteInput.value) || 0;
    const endByte = parseInt(endByteInput.value) || 0;
    
    console.log(`[CALC] Start Byte: ${startByte}, End Byte: ${endByte}`);

    // Calculate number of bytes
    const numberOfBytes = (endByte >= startByte && startByte >= 0) ? (endByte - startByte) + 1 : 0;
    // Calculate bit size (8 bits per byte)
    const bitSize = numberOfBytes * 8;

    console.log(`[CALC] Calculated: numberOfBytes=${numberOfBytes}, bitSize=${bitSize}`);

    // Get data type
    const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}_${index}"]`);
    const dataType = dataTypeSelect ? dataTypeSelect.value : "UnsignedInt";
    console.log(`[CALC] Data Type: ${dataType}`);

    let displayMin = 0;
    let displayMax = 0;

    // Calculate display min/max based on data type
    switch (dataType) {
        case "UnsignedInt":
            displayMax = Math.pow(2, bitSize) - 1;
            break;
        case "SignedInt":
            const halfRange = Math.pow(2, bitSize - 1);
            displayMin = -halfRange;
            displayMax = halfRange - 1;
            break;
        case "Binary":
            displayMax = Math.pow(2, bitSize) - 1;
            break;
        case "ASCII":
            displayMin = 0;
            displayMax = Math.pow(2, bitSize) - 1;
            break;
        case "Float":
            displayMin = 0;
            displayMax = 100;
            break;
        case "String":
            displayMin = 0;
            displayMax = numberOfBytes;
            break;
        default:
            displayMax = Math.pow(2, bitSize) - 1;
    }

    console.log(`[CALC] Display Min/Max: ${displayMin}/${displayMax}`);

    // Get all the input fields from the row
    const numberOfBytesInput = row.querySelector(`input[name="noOfBytes_${prefix}_${index}"]`);
    const bitSizeInput = row.querySelector(`input[name="bitSize_${prefix}_${index}"]`);
    const displayMinInput = row.querySelector(`input[name="displayMin_${prefix}_${index}"]`);
    const displayMaxInput = row.querySelector(`input[name="displayMax_${prefix}_${index}"]`);
    const hexMinInput = row.querySelector(`input[name="hexMin_${prefix}_${index}"]`);
    const hexMaxInput = row.querySelector(`input[name="hexMax_${prefix}_${index}"]`);
    
    console.log(`[CALC] Found inputs:`, {
        numberOfBytesInput: !!numberOfBytesInput,
        bitSizeInput: !!bitSizeInput,
        displayMinInput: !!displayMinInput,
        displayMaxInput: !!displayMaxInput
    });
    
    // Update visible fields (readonly for display)
    if (numberOfBytesInput) {
        numberOfBytesInput.value = numberOfBytes;
        numberOfBytesInput.classList.add('auto-calculated');
        numberOfBytesInput.readOnly = true;
        console.log(`[CALC] Updated visible numberOfBytes: "${numberOfBytesInput.value}"`);
    } else {
        console.log(`[CALC] ERROR: numberOfBytes input not found!`);
    }
    
    if (bitSizeInput) {
        bitSizeInput.value = bitSize;
        bitSizeInput.classList.add('auto-calculated');
        bitSizeInput.readOnly = true;
        console.log(`[CALC] Updated visible bitSize: "${bitSizeInput.value}"`);
    } else {
        console.log(`[CALC] ERROR: bitSize input not found!`);
    }
    
    if (displayMinInput) {
        displayMinInput.value = displayMin;
        displayMinInput.classList.add('auto-calculated');
        displayMinInput.readOnly = true;
        console.log(`[CALC] Updated visible displayMin: "${displayMinInput.value}"`);
    }
    
    if (displayMaxInput) {
        displayMaxInput.value = displayMax;
        displayMaxInput.classList.add('auto-calculated');
        displayMaxInput.readOnly = true;
        console.log(`[CALC] Updated visible displayMax: "${displayMaxInput.value}"`);
    }

    // Calculate hex values
    let hexMinValue = "0x00";
    let hexMaxValue = "0x00";
    
   if (hexMinInput && numberOfBytes > 0) {

    // Hex MIN = 0x + (2 zeros per byte)
    const zeroCount = numberOfBytes * 2;
    const hexZeros = "0".repeat(zeroCount);

    hexMinValue = `0x${hexZeros}`;
    hexMinInput.value = hexMinValue;

    }
    
    if (hexMaxInput && numberOfBytes > 0) {

    // Max value = (256 ^ numberOfBytes) - 1
    const maxDecimal = Math.pow(256, numberOfBytes) - 1;

    let hexString = maxDecimal
        .toString(16)
        .toUpperCase()
        .padStart(numberOfBytes * 2, "0");

    hexMaxValue = `0x${hexString}`;
    hexMaxInput.value = hexMaxValue;
}

    // ======================================================
    // UPDATE HIDDEN FIELDS
    // ======================================================
    
    // Get other values from the row
    const fieldDescSelect = row.querySelector(`select[name="fieldDescription_${prefix}_${index}"]`);
    const fieldDescVal = fieldDescSelect ? fieldDescSelect.value : "None";
    
    const dataTypeVal = dataTypeSelect ? dataTypeSelect.value : "None";
    
    const valueDefSelect = row.querySelector(`select[name="valueDefinition_${prefix}_${index}"]`);
    const valueDefVal = valueDefSelect ? valueDefSelect.value : "None";
    
    const uiTypeSelect = row.querySelector(`select[name="uiType_${prefix}_${index}"]`);
    const uiTypeVal = uiTypeSelect ? uiTypeSelect.value : "None";
    
    const uiIdInput = row.querySelector(`input[name="uiId_${prefix}_${index}"]`);
    const uiIdVal = uiIdInput ? uiIdInput.value : "";
    
    const asperUiInput = row.querySelector(`input[name="asperui_${prefix}_${index}"]`);
    const asperUiVal = asperUiInput ? asperUiInput.value : "";
    
    const snoInput = row.querySelector(`input[name="sno_asperui_${prefix}_${index}"]`);
    const snoVal = snoInput ? snoInput.value : "";
    
    const asperValueInput = row.querySelector(`input[name="asperuivalue_${prefix}_${index}"]`);
    const asperValueVal = asperValueInput ? asperValueInput.value : "";
    
    const uiPageInput = row.querySelector(`input[name="uiPageNo_${prefix}_${index}"]`);
    const uiPageVal = uiPageInput ? uiPageInput.value : "";
    
    const uiInOutInput = row.querySelector(`input[name="uiInOut_${prefix}_${index}"]`);
    const uiInOutVal = uiInOutInput ? uiInOutInput.value : "";
    
    const sliderStepInput = row.querySelector(`input[name="sliderStep_${prefix}_${index}"]`);
    const sliderStepVal = sliderStepInput ? sliderStepInput.value : "";
    
    const defaultValueInput = row.querySelector(`input[name="defaultValue_${prefix}_${index}"]`);
    const defaultValueVal = defaultValueInput ? defaultValueInput.value : "";
    
    const devNotesInput = row.querySelector(`input[name="developerNotes_${prefix}_${index}"]`);
    const devNotesVal = devNotesInput ? devNotesInput.value : "";

    // Define ALL hidden fields that should exist
    const allHiddenFields = [
        {name: `${prefix}_startBytePosition_${index}`, value: startByte},
        {name: `${prefix}_endBytePosition_${index}`, value: endByte},
        {name: `${prefix}_numberOfBytes_${index}`, value: numberOfBytes},
        {name: `${prefix}_bitSize_${index}`, value: bitSize},
        {name: `${prefix}_displayValueMin_${index}`, value: displayMin},
        {name: `${prefix}_displayValueMax_${index}`, value: displayMax},
        {name: `${prefix}_valueInHexMin_${index}`, value: hexMinValue},
        {name: `${prefix}_valueInHexMax_${index}`, value: hexMaxValue},
        {name: `${prefix}_fieldDescription_${index}`, value: fieldDescVal},
        {name: `${prefix}_dataType_${index}`, value: dataTypeVal},
        {name: `${prefix}_valueDefinition_${index}`, value: valueDefVal},
        {name: `${prefix}_uiType_${index}`, value: uiTypeVal},
        {name: `${prefix}_uiId_${index}`, value: uiIdVal},
        {name: `${prefix}_asperui_${index}`, value: asperUiVal},
        {name: `${prefix}_sno_asperui_${index}`, value: snoVal},
        {name: `${prefix}_asperuivalue_${index}`, value: asperValueVal},
        {name: `${prefix}_uiPageNo_${index}`, value: uiPageVal},
        {name: `${prefix}_uiDescriptionInOut_${index}`, value: uiInOutVal},
        {name: `${prefix}_sliderStepValue_${index}`, value: sliderStepVal},
        {name: `${prefix}_defaultvalue_${index}`, value: defaultValueVal},
        {name: `${prefix}_developerNotes_${index}`, value: devNotesVal}
    ];

    console.log(`[CALC] Updating ${allHiddenFields.length} hidden fields`);

    // Create or update ALL hidden fields
    allHiddenFields.forEach(field => {
        let hiddenField = row.querySelector(`input[name="${field.name}"]`);
        
        if (!hiddenField) {
            // Create new hidden field
            hiddenField = document.createElement('input');
            hiddenField.type = 'hidden';
            hiddenField.name = field.name;
            hiddenField.value = field.value;
            row.appendChild(hiddenField);
            console.log(`[CALC] Created hidden field: ${field.name} = "${field.value}"`);
        } else {
            // Update existing field
            hiddenField.value = field.value;
            console.log(`[CALC] Updated hidden field: ${field.name} = "${field.value}"`);
        }
    });

    // Final verification
    const verifyFields = [
        `${prefix}_numberOfBytes`,
        `${prefix}_bitSize`
    ];
    
    console.log(`[CALC] Final verification:`);
    verifyFields.forEach(fieldName => {
        const field = row.querySelector(`input[name="${fieldName}"]`);
        console.log(`[CALC]   ${fieldName}: ${field ? `"${field.value}"` : 'MISSING!'}`);
    });
}

// Helper function to create or update hidden field
function createOrUpdateHiddenInput(row, name, value) {
    // Try to find existing hidden input
    let hiddenInput = row.querySelector(`input[name="${name}"]`);
    
    if (!hiddenInput) {
        // Create new hidden input
        hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = name;
        row.appendChild(hiddenInput);
        console.log(`[CREATE] Created hidden field: ${name}`);
    }
    
    // Set the value
    hiddenInput.value = value;
    return hiddenInput;
}

// ======================================================
// Setup auto-calculation for a row
// ======================================================
function setupByteCalculation(row, prefix, index) {
    if (!row) return;

    const startByteInput = row.querySelector(`input[name="startBytePosition_${prefix}_${index}"]`);
    const endByteInput = row.querySelector(`input[name="endBytePosition_${prefix}_${index}"]`);
    const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}_${index}"]`);

    if (!startByteInput || !endByteInput) {
        console.log(`[SETUP] Could not find start/end inputs for ${prefix} row ${index}`);
        return;
    }

    console.log(`[SETUP] Setting up byte calculation for ${prefix} row ${index}`);

    // Create a named function so we can remove it later
    const calculationHandler = () => {
        console.log(`[EVENT] Calculation triggered for ${prefix} row ${index}`);
        calculateByteValues(row, startByteInput, endByteInput, prefix, index);
    };

    // Remove existing listeners
    startByteInput.removeEventListener('input', calculationHandler);
    endByteInput.removeEventListener('input', calculationHandler);
    
    // Add new listeners
    startByteInput.addEventListener('input', calculationHandler);
    endByteInput.addEventListener('input', calculationHandler);
    
    if (dataTypeSelect) {
        dataTypeSelect.addEventListener('change', calculationHandler);
    }

    // Trigger initial calculation if values exist
    if (startByteInput.value || endByteInput.value) {
        console.log(`[SETUP] Triggering initial calculation for ${prefix} row ${index}`);
        calculateByteValues(row, startByteInput, endByteInput, prefix, index);
    }
}

// ======================================================
// AUTO-FILL BASED ON UI TYPE
// ======================================================
function applyUIAutoFill(selectElement, prefix, index) {
    if (!selectElement) return;
    const uiType = selectElement.value;
    console.log(`[UI] applyUIAutoFill for ${prefix} row ${index}: ${uiType}`);
    
    // Get the row containing this select element
    const row = selectElement.closest('tr');
    if (!row) return;

    // Find all relevant fields in this row
    const valueDefSelect = row.querySelector(`select[name="valueDefinition_${prefix}_${index}"]`);
    const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}_${index}"]`);
    const asperUiInput = row.querySelector(`input[name="asperui_${prefix}_${index}"]`);
    const uiValuesInput = row.querySelector(`input[name="asperuivalue_${prefix}_${index}"]`);
    const displayMinInput = row.querySelector(`input[name="displayMin_${prefix}_${index}"]`);
    const displayMaxInput = row.querySelector(`input[name="displayMax_${prefix}_${index}"]`);
    const hexMinInput = row.querySelector(`input[name="hexMin_${prefix}_${index}"]`);
    const hexMaxInput = row.querySelector(`input[name="hexMax_${prefix}_${index}"]`);
    const sliderStepInput = row.querySelector(`input[name="sliderStep_${prefix}_${index}"]`);
    const uiSerialInput = row.querySelector(`input[name="sno_asperui_${prefix}_${index}"]`);

    if (!valueDefSelect || !dataTypeSelect || !asperUiInput || !uiValuesInput || !uiSerialInput) return;

    // Normalize to help matching
    const normalized = (uiType || '').toString().trim().toLowerCase();

    // Toggle Switch
    if (normalized === 'toggle switch') {
        valueDefSelect.value = 'Fixed Value';
        dataTypeSelect.value = 'UnsignedInt';
        asperUiInput.value = '[false,true]';
        uiValuesInput.value = '[00,01]';
        
        if (displayMinInput) { 
            displayMinInput.value = 0; 
            displayMinInput.classList.add('auto-calculated'); 
        }
        if (displayMaxInput) { 
            displayMaxInput.value = 1; 
            displayMaxInput.classList.add('auto-calculated'); 
        }
        if (hexMinInput) hexMinInput.value = '0x00';
        if (hexMaxInput) hexMaxInput.value = '0x01';
        if (sliderStepInput) {
            sliderStepInput.required = false;
            sliderStepInput.classList.remove('auto-calculated');
        }
        
        // Update hidden fields
        createOrUpdateHiddenInput(row, `${prefix}_valueDefinition`, 'Fixed Value');
        createOrUpdateHiddenInput(row, `${prefix}_dataType`, 'UnsignedInt');
        createOrUpdateHiddenInput(row, `${prefix}_asperui`, '[false,true]');
        createOrUpdateHiddenInput(row, `${prefix}_asperuivalue`, '[00,01]');
    }
    // Slider-like UI
    else if (normalized.indexOf('slider') !== -1 || normalized === 'hue circle') {
        valueDefSelect.value = 'Range Value';
        dataTypeSelect.value = 'UnsignedInt';
        asperUiInput.value = '[0,0]';
        uiValuesInput.value = '';
        
        if (displayMinInput && !displayMinInput.value) displayMinInput.value = 0;
        if (displayMaxInput && !displayMaxInput.value) displayMaxInput.value = 0;
        if (hexMinInput && !hexMinInput.value) hexMinInput.value = '0x00';
        if (hexMaxInput && !hexMaxInput.value) hexMaxInput.value = '0x00';

        if (sliderStepInput) {
            sliderStepInput.required = true;
            sliderStepInput.classList.add('auto-calculated');
        }
        
        // Update hidden fields
        createOrUpdateHiddenInput(row, `${prefix}_valueDefinition`, 'Range Value');
        createOrUpdateHiddenInput(row, `${prefix}_dataType`, 'UnsignedInt');
        createOrUpdateHiddenInput(row, `${prefix}_asperui`, '[0,0]');
    }
    // Drop Down or Notification
    else if (normalized === 'drop down' || normalized === 'notification') {
        asperUiInput.required = true;
        uiValuesInput.required = true;
        uiSerialInput.required = true;
    }
    // Text types
    else if (normalized === 'text' || normalized === 'enter text') {
        valueDefSelect.value = 'Range Value';
        dataTypeSelect.value = 'UnsignedInt';
        asperUiInput.value = '';
        uiValuesInput.value = '';
        
        if (sliderStepInput) {
            sliderStepInput.required = false;
            sliderStepInput.classList.remove('auto-calculated');
        }
        
        // Update hidden fields
        createOrUpdateHiddenInput(row, `${prefix}_valueDefinition`, 'Range Value');
        createOrUpdateHiddenInput(row, `${prefix}_dataType`, 'UnsignedInt');
    }
    else {
        if (sliderStepInput) {
            sliderStepInput.required = false;
            sliderStepInput.classList.remove('auto-calculated');
        }
        asperUiInput.required = false;
        uiValuesInput.required = false;
        uiSerialInput.required = false;
    }

    // Add visual markers
    valueDefSelect.classList.add('auto-calculated');
    dataTypeSelect.classList.add('auto-calculated');
    asperUiInput.classList.add('auto-calculated');
    
    // Trigger byte calculation to update other fields
    const startByteInput = row.querySelector(`input[name="startBytePosition_${prefix}_${index}"]`);
    const endByteInput = row.querySelector(`input[name="endBytePosition_${prefix}_${index}"]`);
    if (startByteInput && endByteInput) {
        calculateByteValues(row, startByteInput, endByteInput, prefix, index);
    }
}

// Handle field description changes
function handleFieldDescriptionChange(selectElement, prefix, index) {
    if (!selectElement) return;
    const fieldDesc = selectElement.value;
    const row = selectElement.closest('tr');
    
    if (fieldDesc === 'Terminator') {
        const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}_${index}"]`);
        const valueDefSelect = row.querySelector(`select[name="valueDefinition_${prefix}_${index}"]`);
        
        if (dataTypeSelect) {
            dataTypeSelect.value = 'None';
            dataTypeSelect.classList.add('auto-calculated');
            createOrUpdateHiddenInput(row, `${prefix}_dataType`, 'None');
        }
        
        if (valueDefSelect) {
            valueDefSelect.value = 'None';
            valueDefSelect.classList.add('auto-calculated');
            createOrUpdateHiddenInput(row, `${prefix}_valueDefinition`, 'None');
        }
        
        // Trigger calculation to update hidden fields
        const startByteInput = row.querySelector(`input[name="startBytePosition_${prefix}_${index}"]`);
        const endByteInput = row.querySelector(`input[name="endBytePosition_${prefix}_${index}"]`);
        if (startByteInput && endByteInput) {
            calculateByteValues(row, startByteInput, endByteInput, prefix, index);
        }
    }
}

// Attach UI change handler to row
function attachUIChangeHandlerForRow(row, prefix, index) {
    if (!row) return;
    const uiSelect = row.querySelector(`select[name="uiType_${prefix}_${index}"]`);
    if (uiSelect) {
        uiSelect.setAttribute('onchange', `applyUIAutoFill(this, '${prefix}', ${index})`);
        if (uiSelect.value) {
            applyUIAutoFill(uiSelect, prefix, index);
        }
    }
}

// Attach field description handler
function attachFieldDescriptionHandler(row, prefix, index) {
    if (!row) return;
    const fieldDescSelect = row.querySelector(`select[name="fieldDescription_${prefix}_${index}"]`);
    if (fieldDescSelect) {
        fieldDescSelect.setAttribute('onchange', `handleFieldDescriptionChange(this, '${prefix}', ${index})`);
        if (fieldDescSelect.value === 'Terminator') {
            handleFieldDescriptionChange(fieldDescSelect, prefix, index);
        }
    }
}

// Attach UI change validation handler
function attachUIChangeValidationHandler(row, prefix, index) {
    if (!row) return;
    const uiSelect = row.querySelector(`select[name="uiType_${prefix}_${index}"]`);
    const asperUiInput = row.querySelector(`input[name="asperui_${prefix}_${index}"]`);
    const uiValuesInput = row.querySelector(`input[name="asperuivalue_${prefix}_${index}"]`);
    const uiSerialInput = row.querySelector(`input[name="sno_asperui_${prefix}_${index}"]`);
    
    if (uiSelect && asperUiInput && uiValuesInput && uiSerialInput) {
        uiSelect.addEventListener('change', function() {
            const normalized = (this.value || '').toString().trim().toLowerCase();
            if (normalized === 'drop down' || normalized === 'notification') {
                asperUiInput.required = true;
                uiValuesInput.required = true;
                uiSerialInput.required = true;
            } else {
                asperUiInput.required = false;
                uiValuesInput.required = false;
                uiSerialInput.required = false;
            }
        });
    }
}

// ======================================================
// TABLE MANAGEMENT FUNCTIONS
// ======================================================
function addRow(type) {
    console.log(`[TABLE] Adding row to ${type} table`);
    
    const tableConfigs = {
        'cmd': { tableId: 'additionalTableBody', prefix: 'cmd' },
        'resp': { tableId: 'responseTableBody', prefix: 'resp' },
        'error': { tableId: 'errorTableBody', prefix: 'error' }
    };
    
    const config = tableConfigs[type];
    if (!config) return;
    
    const tableBody = document.getElementById(config.tableId);
    if (!tableBody) return;
    const rowCount = tableBody.rows.length;
    const newRow = tableBody.insertRow();
    
    newRow.innerHTML = getTableRowHTML(rowCount + 1, config.prefix);
    
    // Setup auto-calculation for the new row
    setupByteCalculation(newRow, config.prefix, rowCount + 1);
    
    // Attach UI onchange handler and run initial fill if needed
    attachUIChangeHandlerForRow(newRow, config.prefix, rowCount + 1);
    attachFieldDescriptionHandler(newRow, config.prefix, rowCount + 1);
    attachUIChangeValidationHandler(newRow, config.prefix, rowCount + 1);
    attachFieldDescriptionChangeHandler(newRow, config.prefix, rowCount + 1); // NEW: Add field description change handler
    
    updateSerialNumbers(config.tableId);
    updateMoveButtons(config.tableId);

    // Update frame counts
    updateFrameCountsForPrefix(config.prefix);
    
    console.log(`[TABLE] Added row ${rowCount + 1} to ${type} table`);
}

/*function removeRow(button, type) {
    const row = button.closest('tr');
    if (!row) return;
    const tableBody = row.parentNode;
    row.remove();
    
    const tableId = tableBody ? tableBody.id : null;
    if (tableId) {
        updateSerialNumbers(tableId);
        updateMoveButtons(tableId);

        const prefix = tableId === 'additionalTableBody' ? 'cmd' : 
                      (tableId === 'responseTableBody' ? 'resp' : 'error');
        updateFrameCountsForPrefix(prefix);
    }
}*/


function removeRow(button, type) {
    console.log(`[TABLE] Removing row from ${type} table`);
    
    const row = button.closest('tr');
    if (!row) return;
    
    // Get all hidden inputs in this row
    const hiddenInputs = row.querySelectorAll('input[type="hidden"]');
    console.log(`[TABLE] Found ${hiddenInputs.length} hidden fields to remove`);
    
    // Remove all hidden fields FIRST
    hiddenInputs.forEach(hidden => {
        const name = hidden.getAttribute('name');
        console.log(`[TABLE] Removing hidden field: ${name}`);
        hidden.remove();
    });
    
    // Remove the row from DOM
    row.remove();
    
    const tableConfigs = {
        'cmd': { tableId: 'additionalTableBody', prefix: 'cmd' },
        'resp': { tableId: 'responseTableBody', prefix: 'resp' },
        'error': { tableId: 'errorTableBody', prefix: 'error' }
    };
    
    const config = tableConfigs[type];
    if (!config) return;
    
    const tableBody = document.getElementById(config.tableId);
    if (tableBody) {
        // Re-index all remaining rows
        updateSerialNumbers(config.tableId);
        updateMoveButtons(config.tableId);
        
        // Clean up any orphaned hidden fields
        cleanupOrphanedHiddenFields();
        
        // Update frame counts
        updateFrameCountsForPrefix(type);
    }
    
    console.log(`[TABLE] Row removed successfully from ${type} table`);
}

function clearTable(type) {
    const tableConfigs = {
        'cmd': { tableId: 'additionalTableBody' },
        'resp': { tableId: 'responseTableBody' },
        'error': { tableId: 'errorTableBody' }
    };
    
    const config = tableConfigs[type];
    if (!config) return;
    
    const tableBody = document.getElementById(config.tableId);
    if (!tableBody) return;
    tableBody.innerHTML = '';

    updateFrameCountsForPrefix(config.tableId === 'additionalTableBody' ? 'cmd' : 
                              (config.tableId === 'responseTableBody' ? 'resp' : 'error'));
}

function updateSerialNumbers(tableBodyId) {
    const tableBody = document.getElementById(tableBodyId);
    if (!tableBody) return;
    const rows = tableBody.rows;
    for (let i = 0; i < rows.length; i++) {
        const serialNumber = i + 1;
        if (rows[i].cells && rows[i].cells[0]) rows[i].cells[0].innerHTML = serialNumber;
        
        const prefix = tableBodyId.includes('additional') ? 'cmd' : 
                       tableBodyId.includes('response') ? 'resp' : 'error';
        
        updateRowIndex(rows[i], prefix, i + 1);
        setupByteCalculation(rows[i], prefix, i + 1);
        attachUIChangeHandlerForRow(rows[i], prefix, i + 1);
        attachFieldDescriptionHandler(rows[i], prefix, i + 1);
        attachUIChangeValidationHandler(rows[i], prefix, i + 1);
        attachFieldDescriptionChangeHandler(rows[i], prefix, i + 1); // NEW: Update field description handler
    }
}

function updateRowIndex(row, newPrefix, newIndex) {
    if (!row) return;
    const inputs = row.querySelectorAll('input, select');
    inputs.forEach(input => {
        const name = input.getAttribute('name');
        if (name && /_\d+$/.test(name)) {
            const newName = name.replace(/_(\d+)$/, `_${newIndex}`);
            input.setAttribute('name', newName);
        }
    });
    
    const removeBtn = row.querySelector('.remove-btn');
    const addBtn = row.querySelector('.add-btn');
    
    if (removeBtn) removeBtn.setAttribute('onclick', `removeRow(this, '${newPrefix}')`);
    if (addBtn) addBtn.setAttribute('onclick', `insertRowBelow(this, '${newPrefix}')`);
}

function updateMoveButtons(tableBodyId) {
    // placeholder for future move-button logic
}

function insertRowBelow(button, prefix) {
    const row = button.closest("tr");
    if (!row) return;
    const tableBody = row.parentNode;
    const rows = Array.from(tableBody.rows);
    const rowIndex = rows.indexOf(row);

    const newRow = tableBody.insertRow(rowIndex + 1);
    const nextIndex = rowIndex + 2;
    newRow.innerHTML = getTableRowHTML(nextIndex, prefix);

    updateSerialNumbers(tableBody.id);
    updateFrameCountsForPrefix(prefix);
}

// ======================================================
// TABLE ROW HTML GENERATOR
// ======================================================
function getTableRowHTML(index, prefix) {
    return `
        <td class="sno-column">${index}</td>

        <td><input type="number" name="startBytePosition_${prefix}_${index}" class="compact-input" min="0"></td>
        <td><input type="number" name="endBytePosition_${prefix}_${index}" class="compact-input" min="0"></td>
        
        <!-- Field Description -->
        <td>
            <select name="fieldDescription_${prefix}_${index}" class="compact-select">
                <option value="">Select</option>
                <option value="Header">Header</option>
                <option value="Payload">Payload</option>
                <option value="Checksum">Checksum</option>
                <option value="Terminator">Terminator</option> 
                <option value="Command ID">Command ID</option>
                <option value="Status">Status</option>
                <option value="Data">Data</option>
                <option value="Error Code">Error Code</option>
                <option value="Length">Length</option>
                <option value="Version">Version</option>
                <option value="Reserved">Reserved</option>
                <option value="Timestamp">Timestamp</option>
                <option value="Device ID">Device ID</option>
            </select>
        </td>

        <!-- No of Bytes (auto-calculated) -->
        <td><input type="number" name="noOfBytes_${prefix}_${index}" class="compact-input auto-calculated" readonly></td>
        
        <!-- Bit Size (auto-calculated) -->
        <td><input type="number" name="bitSize_${prefix}_${index}" class="compact-input auto-calculated" readonly></td>

        <!-- Data Type -->
        <td>
            <select name="dataType_${prefix}_${index}" class="compact-select">
                <option value="">Select</option>
                <option value="UnsignedInt">Unsigned Integer</option>
                <option value="SignedInt">Signed Integer</option>
                <option value="Float">Float</option>
                <option value="Double">Double</option>
                <option value="Binary">Binary</option>
                <option value="ASCII">ASCII</option>
                <option value="String">String</option>
                <option value="Boolean">Boolean</option>
                <option value="Hex">Hex</option>
                <option value="Enum">Enum</option>
                <option value="Timestamp">Timestamp</option>
                <option value="None">None</option>
            </select>
        </td>

        <!-- Value Definition -->
        <td>
            <select name="valueDefinition_${prefix}_${index}" class="compact-select">
                <option value="">Select</option>
                <option value="Fixed Value">Fixed Value</option>
                <option value="Range Value">Range Value</option>
                <option value="Dynamic Value">Dynamic Value</option>
                <option value="Enum Value">Enum Value</option>
                <option value="Calculated Value">Calculated Value</option>
                <option value="None">None</option>
            </select>
        </td>

        <!-- Display Min (auto-calculated) -->
        <td><input type="number" name="displayMin_${prefix}_${index}" class="compact-input auto-calculated" readonly></td>
        
        <!-- Display Max (auto-calculated) -->
        <td><input type="number" name="displayMax_${prefix}_${index}" class="compact-input auto-calculated" readonly></td>

        <!-- Hex Min -->
        <td><input type="text" name="hexMin_${prefix}_${index}" class="compact-input"></td>
        
        <!-- Hex Max -->
        <td><input type="text" name="hexMax_${prefix}_${index}" id="hexMax_${prefix}_${index}" class="compact-input" readonly></td>

        <!-- UI Type -->
        <td>
            <select name="uiType_${prefix}_${index}" class="compact-select" onchange="handleUITypeChange(this, '${prefix}', ${index})">
                <option value="">Select</option>
                <option value="None">None</option>
                <option value="Text">Text</option>
                <option value="Toggle Switch">Toggle Switch</option>
                <option value="Notification">Notification</option>
                <option value="Console">Console</option>
                <option value="Enter Text">Enter Text</option>
                <option value="Slider">Slider</option>
                <option value="Brightness Slider">Brightness Slider</option>
                <option value="Airflow Slider">Airflow Slider</option>
                <option value="CCT Slider">CCT Slider</option>
                <option value="Saturation Slider">Saturation Slider</option>
                <option value="Hue Slider">Hue Slider</option>
                <option value="Hue Slider Custom">Hue Slider Custom</option>
                <option value="Hue Circle">Hue Circle</option>
                <option value="Push Button">Push Button (Big)</option>
                <option value="Drop Down">Drop Down</option>
                <option value="Trigger">Trigger</option>
                <option value="Display">Display</option>
                <option value="Button">Button (Big)</option>
                <option value="Auto Trigger With Timer">Auto Trigger With Timer</option>
                <option value="Toast Display">Toast Display</option>
            </select>
        </td>

        <!-- UI ID -->
        <td><input type="text" name="uiId_${prefix}_${index}" class="compact-input"></td>
        
        <!-- AS PER UI -->
        <td><input type="text" name="asperui_${prefix}_${index}" class="compact-input"></td>
        
        <!-- UI Serial No -->
        <td><input type="text" name="sno_asperui_${prefix}_${index}" class="compact-input"></td>
        
        <!-- UI Values -->
        <td><input type="text" name="asperuivalue_${prefix}_${index}" class="compact-input"></td>

        <!-- UI Page No -->
        <td><input type="text" name="uiPageNo_${prefix}_${index}" class="compact-input"></td>
        
        <!-- UI In/Out -->
        <td>
<select name="uiInOut_${prefix}_${index}" id="uiInOut_${prefix}_${index}" class="compact-input">
        <option value="In">Read</option>
        <option value="Out">Write</option>
        <option value="In/Out">Read/Write</option>
    </select>
</td>

        <!-- Slider Step -->
        <td><input type="number" name="sliderStep_${prefix}_${index}" class="compact-input" min="1"></td>
        
        <!-- Default Value -->
        <td><input type="text" name="defaultValue_${prefix}_${index}" class="compact-input"></td>

        <!-- Developer Notes -->
        <td><input type="text" name="developerNotes_${prefix}_${index}" class="compact-input"></td>

        <!-- Action Buttons -->
        <td class="action-buttons">
            <button type="button" class="remove-btn" onclick="removeRow(this, '${prefix}')">Remove</button>
            <button type="button" class="add-btn" onclick="insertRowBelow(this, '${prefix}')">ADD+</button>
        </td>
        
        <!-- Hidden fields for server submission -->
        <input type="hidden" name="${prefix}_startBytePosition_${index}" value="">
        <input type="hidden" name="${prefix}_endBytePosition_${index}" value="">
        <input type="hidden" name="${prefix}_numberOfBytes_${index}" value="">
        <input type="hidden" name="${prefix}_bitSize_${index}" value="">
        <input type="hidden" name="${prefix}_displayValueMin_${index}" value="">
        <input type="hidden" name="${prefix}_displayValueMax_${index}" value="">
        <input type="hidden" name="${prefix}_valueInHexMin_${index}" value="">
        <input type="hidden" name="${prefix}_valueInHexMax_${index}" value="">
        <input type="hidden" name="${prefix}_fieldDescription_${index}" value="">
        <input type="hidden" name="${prefix}_dataType_${index}" value="">
        <input type="hidden" name="${prefix}_valueDefinition_${index}" value="">
        <input type="hidden" name="${prefix}_uiType_${index}" value="">
        <input type="hidden" name="${prefix}_uiId_${index}" value="">
        <input type="hidden" name="${prefix}_asperui_${index}" value="">
        <input type="hidden" name="${prefix}_sno_asperui_${index}" value="">
        <input type="hidden" name="${prefix}_asperuivalue_${index}" value="">
        <input type="hidden" name="${prefix}_uiPageNo_${index}" value="">
        <input type="hidden" name="${prefix}_uiDescriptionInOut_${index}" value="">
        <input type="hidden" name="${prefix}_sliderStepValue_${index}" value="">
        <input type="hidden" name="${prefix}_defaultvalue_${index}" value="">
        <input type="hidden" name="${prefix}_developerNotes_${index}" value="">
    `;
}

// ======================================================
// VALIDATION FUNCTIONS
// ======================================================
function validateStep(step) {
    let isValid = false;
    
    switch(step) {
        case 1:
            isValid = validateStep1();
            break;
        case 2:
            isValid = validateStep2();
            break;
        case 3:
            isValid = validateStep3();
            break;
        case 4:
            isValid = validateStep4();
            break;
    }
    
    const errorElement = document.getElementById(`step${step}-error`);
    if (errorElement) {
        if (!isValid) {
            errorElement.textContent = 'Please fill all required fields correctly.';
            errorElement.style.display = 'block';
            errorElement.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            errorElement.style.display = 'none';
        }
    }
    
    return isValid;
}

function validateStep1() {
    let isValid = true;
    const errors = [];
    
    const paramName = document.getElementById('par_parametername');
    if (!paramName.value.trim()) {
        errors.push('Parameter Name is required');
        paramName.classList.add('error');
    } else {
        paramName.classList.remove('error');
    }
    
    const pageNames = document.getElementById('pagenames');
    if (!pageNames.value.trim()) {
        errors.push('Page Names is required');
        pageNames.classList.add('error');
    } else if (pageNames.value === "Page0") {
        errors.push('Page0 as Page name is invalid');
        pageNames.classList.add('error');
    } else {
        pageNames.classList.remove('error');
    }

    const numberOfPages = document.getElementById('numberofpages');
    if (!numberOfPages.value.trim()) {
        errors.push('Page Number is required');
        numberOfPages.classList.add('error');
    } else {
        numberOfPages.classList.remove('error');
    }

    const sequence = document.getElementById('Sequence');
    if (!sequence.value.trim()) {
        errors.push('Sequence Number is required');
        sequence.classList.add('error');
    } else {
        sequence.classList.remove('error');
    }
    
    if (errors.length > 0) {
        const errorElement = document.getElementById('step1-error');
        if (errorElement) {
            errorElement.innerHTML = errors.map(err => `<div>• ${err}</div>`).join('');
            errorElement.style.display = 'block';
        }
        isValid = false;
    }
    
    return isValid;
}

function validateTableStep(tableBodyId, errorId) {
    let isValid = true;
    const errorElement = document.getElementById(errorId);
    const rows = document.querySelectorAll(`#${tableBodyId} tr`);

    // At least one row must exist
    if (rows.length === 0) {
        errorElement.innerText = "⚠️ Please add at least one row.";
        errorElement.style.display = "block";
        return false;
    }

    rows.forEach(row => {
        row.classList.remove("pink-highlight");

        const requiredSelectors = [
            'input[name*="startBytePosition"]',
            'input[name*="endBytePosition"]',
            'select[name*="dataType"]',
            'select[name*="fieldDescription"]',
            'select[name*="valueDefinition"]',
            'select[name*="uiType"]',
            'input[name*="uiId"]',
            'input[name*="asperui"]',
            'input[name*="sno_asperui"]',
            'input[name*="asperuivalue"]',
            'input[name*="uiPageNo"]',
            'input[name*="uiInOut"]',
            'input[name*="sliderStep"]',
            'input[name*="defaultValue"]'
            // Dev Notes intentionally NOT included
        ];

        requiredSelectors.forEach(selector => {
            const field = row.querySelector(selector);
            if (field) {
                field.classList.remove("error");

                if (!field.value || !field.value.trim()) {
                    field.classList.add("error");
                    row.classList.add("pink-highlight");
                    isValid = false;
                }
            }
        });
    });

    if (!isValid) {
        errorElement.innerText = "❌ Please fill all required fields highlighted in red.";
        errorElement.style.display = "block";
    } else {
        errorElement.style.display = "none";
    }

    return isValid;
}

function validateStep2() {
    return validateTableStep(
        "additionalTableBody", // Command Frame table <tbody>
        "step2-error"
    );
}

function validateStep3() {
    return validateTableStep(
        "responseTableBody",   // Response Frame table <tbody>
        "step3-error"
    );
}

function validateStep4() {
    return validateTableStep(
        "errorTableBody",      // Error Frame table <tbody>
        "step4-error"
    );
}



// ======================================================
// OTHER FUNCTIONS
// ======================================================
function syncParameterNameToAllSteps() {
    const mainInput = document.getElementById("par_parametername");
    const targetIDs = ["com_parametername", "resp_parametername", "error_parametername"];

    if (!mainInput) return;

    mainInput.addEventListener("input", function() {
        const value = mainInput.value;
        targetIDs.forEach(id => {
            const input = document.getElementById(id);
            if (input) input.value = value;
        });
        
        // NEW: Also update Default Value in all rows where Field Description is "Data"
        updateDefaultValueForAllDataRows(value);
    });

    const initialValue = mainInput.value;
    if (initialValue) {
        targetIDs.forEach(id => {
            const input = document.getElementById(id);
            if (input) input.value = initialValue;
        });
        
        // NEW: Update Default Value in all rows where Field Description is "Data"
        updateDefaultValueForAllDataRows(initialValue);
    }
}

// NEW: Update Default Value in all rows where Field Description is "Data"
function updateDefaultValueForAllDataRows(parameterName) {
    const tables = [
        {id:'additionalTableBody', prefix:'cmd'}, 
        {id:'responseTableBody', prefix:'resp'}, 
        {id:'errorTableBody', prefix:'error'}
    ];
    
    tables.forEach(t => {
        const tbody = document.getElementById(t.id);
        if (!tbody) return;
        
        Array.from(tbody.rows).forEach((row, idx) => {
            const fieldDescSelect = row.querySelector(`select[name="fieldDescription_${t.prefix}_${idx + 1}"]`);
            if (fieldDescSelect && fieldDescSelect.value === 'Data') {
                const defaultValueInput = row.querySelector(`input[name="defaultValue_${t.prefix}_${idx + 1}"]`);
                if (defaultValueInput) {
                    defaultValueInput.value = parameterName;
                    defaultValueInput.classList.add('auto-calculated');
                    defaultValueInput.readOnly = true;
                    
                    // Also update hidden field
                    const hiddenField = row.querySelector(`input[name="${t.prefix}_defaultvalue_${idx + 1}"]`);
                    if (hiddenField) {
                        hiddenField.value = parameterName;
                    }
                }
            }
        });
    });
}

function syncParameterNameToAll(value) {
    const targetIDs = ["com_parametername", "resp_parametername", "error_parametername"];
    targetIDs.forEach(id => {
        const input = document.getElementById(id);
        if (input) input.value = value;
    });
    
    // NEW: Also update Default Value in all rows where Field Description is "Data"
    updateDefaultValueForAllDataRows(value);
}

function validateParamLive() {
    const input = document.getElementById("par_parametername");
    const hidden = document.getElementById("default-param-list");
    const dupError = document.getElementById("duplicate-error");
    const charError = document.getElementById("char-error");

    if (!input || !hidden || !dupError || !charError) return;

    let paramList = [];
    try {
        paramList = JSON.parse(hidden.value || "[]");
    } catch (e) {
        console.error("JSON Parse Error:", e);
    }

    const entered = input.value.trim();
    const enteredLower = entered.toLowerCase();
    const exists = paramList.some(p => p.toLowerCase() === enteredLower);

    const invalidChar = /[^a-zA-Z0-9_ ]/.test(entered);

    if (entered && exists) {
        dupError.style.display = "block";
        input.style.border = "1px solid red";
    } else {
        dupError.style.display = "none";
    }

    if (entered && invalidChar) {
        charError.style.display = "block";
        input.style.border = "1px solid red";
    } else {
        charError.style.display = "none";
    }

    if (!exists && !invalidChar) {
        input.style.border = "";
    }
}

function validatePageName() {
    const input = document.getElementById("pagenames");
    if (input.value === "Page0") {
        alert("Page0 as Page name is invalid");
        return false;
    }
    return true;
}

function checkWordCount(textarea) {
    const maxWords = 300;
    const wordCount = textarea.value.trim().split(/\s+/).length;

    if (wordCount > maxWords) {
        const words = textarea.value.trim().split(/\s+/);
        textarea.value = words.slice(0, maxWords).join(' ');
        alert('Maximum word limit exceeded. Content has been truncated.');
    }
}

// ======================================================
// FORM SUBMISSION VALIDATION
// ======================================================
const formEl = document.getElementById('file-form');
if (formEl) {
    formEl.addEventListener('submit', function(e) {
        console.log("=== FORM SUBMISSION STARTED ===");
        
        // Validate model name
        const modelNameEl = document.getElementById('modelname');
        const modelName = modelNameEl ? modelNameEl.value : '';
        if (modelName.trim() === '') {
            e.preventDefault();
            alert('Please enter the Model Name.');
            return;
        }

        let validationErrors = [];

        // Validate slider steps for slider UI types
        const uiSelects = document.querySelectorAll('select[name^="uiType_"]');
        for (let sel of uiSelects) {
            const uiValue = (sel.value || '').toLowerCase();
            
            // Slider validation
            if (uiValue.indexOf('slider') !== -1) {
                const name = sel.getAttribute('name');
                const parts = name.split('_');
                const prefix = parts[1];
                const index = parts[2];
                const sliderInput = document.querySelector(`input[name="sliderStep_${prefix}_${index}"]`);
                if (!sliderInput || !String(sliderInput.value).trim()) {
                    validationErrors.push(`Please enter Slider Step for row ${index} in ${prefix.toUpperCase()} table`);
                    if (sliderInput) sliderInput.style.border = '2px solid red';
                }
            }
            
            // Drop Down and Notification validation
            if (uiValue === 'drop down' || uiValue === 'notification') {
                const name = sel.getAttribute('name');
                const parts = name.split('_');
                const prefix = parts[1];
                const index = parts[2];
                
                const asperUiInput = document.querySelector(`input[name="asperui_${prefix}_${index}"]`);
                const uiValuesInput = document.querySelector(`input[name="asperuivalue_${prefix}_${index}"]`);
                const uiSerialInput = document.querySelector(`input[name="sno_asperui_${prefix}_${index}"]`);
                
                if (!asperUiInput || !String(asperUiInput.value).trim()) {
                    validationErrors.push(`Please enter AS PER UI for row ${index} in ${prefix.toUpperCase()} table (required for ${uiValue})`);
                    if (asperUiInput) asperUiInput.style.border = '2px solid red';
                }
                
                if (!uiValuesInput || !String(uiValuesInput.value).trim()) {
                    validationErrors.push(`Please enter UI VALUES for row ${index} in ${prefix.toUpperCase()} table (required for ${uiValue})`);
                    if (uiValuesInput) uiValuesInput.style.border = '2px solid red';
                }
                
                if (!uiSerialInput || !String(uiSerialInput.value).trim()) {
                    validationErrors.push(`Please enter UI SERIAL NO for row ${index} in ${prefix.toUpperCase()} table (required for ${uiValue})`);
                    if (uiSerialInput) uiSerialInput.style.border = '2px solid red';
                }
            }
        }

        if (validationErrors.length > 0) {
            e.preventDefault();
            alert('Please fix the following errors:\n\n' + validationErrors.join('\n'));
            return;
        }

        console.log("=== FORM SUBMITTED SUCCESSFULLY ===");
    });
}
function handleUITypeChange(selectElement, prefix, index) {
    const uiInOutSelect = document.getElementById(`uiInOut_${prefix}_${index}`);
    if (!uiInOutSelect) return;

    if (selectElement.value === "Toggle Switch") {
        // Change to the 3 options you requested
        uiInOutSelect.innerHTML = `
            <option value="read">read</option>
            <option value="write">write</option>
            <option value="read/write" selected>read/write</option>
        `;
    } else {
        // Reset to default for other UI types
        uiInOutSelect.innerHTML = `
            <option value="In">In</option>
            <option value="Out">Out</option>
            <option value="In/Out">In/Out</option>
        `;
    }
}
function calculateHexMax(prefix, index) {
    // Get the elements
    const startIn = document.querySelector(`input[name="startBytePosition_${prefix}_${index}"]`);
    const endIn = document.querySelector(`input[name="endBytePosition_${prefix}_${index}"]`);
    const hexMaxOut = document.getElementById(`hexMax_${prefix}_${index}`);

    if (startIn && endIn && hexMaxOut) {
        const start = parseInt(startIn.value);
        const end = parseInt(endIn.value);

        // Logic: Only calculate if numbers are valid and End is >= Start
        if (!isNaN(start) && !isNaN(end) && end >= start) {
            // 1. Calculate Byte Count (e.g., 0 to 2 is 3 bytes)
            const byteCount = end - start + 1;
            
            // 2. Calculate Max Decimal: (256 ^ byteCount) - 1
            // 3 bytes = (256^3) - 1 = 16,777,215
            const maxDec = Math.pow(256, byteCount) - 1;
            
            // 3. Convert to Hex String (ffffff)
            let hexRes = maxDec.toString(16).toUpperCase();
            
            // 4. Pad with '0' if the hex is too short (e.g., 0x01FFFF)
            while (hexRes.length < byteCount * 2) {
                hexRes = "0" + hexRes;
            }

            // 5. Set the value to 0xFFFFFF format
            hexMaxOut.value = "0x" + hexRes;
        } else {
            hexMaxOut.value = ""; // Clear if inputs are bad
        }
    }
}
function saveErrorFrame() {
    // 🔴 Stop save if validation fails
    if (!validateStep(4)) {
        return;
    }

    // ✅ Only submit if validation passes
    document.querySelector("form").submit();
}


</script>

</body>
</html>                                                                                                                                                                                                                                                                                                                                                                                                                                                             