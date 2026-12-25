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
           display:none; 
 }

        
        .form-step.active { 
            display: block; 
        }
        
        .btn {
            padding: 12px 24px;
            background-color:#0056b3 ;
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
            background-color:#007bff ;
           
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
            margin-top: 50px; 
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
.field-desc-inline {
    display: flex;
    align-items: center;
    gap: 6px;
}

.bit-byte-select {
    width: 180px;
}

.arrow-btn {
    cursor: pointer;
}


.modal-actions {
    margin-top: 12px;
    text-align: right;
}
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.4);
    display: none;   /* IMPORTANT */
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.config-table {
    width: 250%;
    border-collapse: collapse;
    font-size: 12px;
}

.config-table th,
.config-table td {
    border: 1px solid #ccc;
    padding: 4px;
    text-align: center;
    white-space: nowrap;
}

.modal-box {
    max-width: 95%;
    overflow-x: auto;
background: #fff;

}
.ui-inout-select:disabled {
    background-color: #f2f2f2;
    cursor: not-allowed;
}
.btn-save {
    background-color: red;
    color: white;
    padding: 8px 20px;
   
    border: none;
    border-radius: 4px;
    cursor: pointer;
gap:5px;

 }
.modal-actions {
    display: flex;            /* Enables flexbox */
    justify-content: flex-start; /* Aligns buttons to the LEFT */
    gap: 5px;                /* Space between Save and Cancel buttons */
    padding: 15px;            /* Padding inside the modal footer */
    width: 100%;              /* Ensures it spans the whole modal width */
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
        
        <h2 id="command-title-display">COMMAND FRAME (1)</h2>
        
        <div id="step2-error" class="step-error"></div>

        <div class="form-group">
            <label for="com_parametername">Parameter Name</label>
            <input type="text" name="cmd_parametername" id="com_parametername" readonly />
        </div>

        <div class="form-group">
            <label for="cmd_data_flow_direction" class="required">Data Flow Direction</label>
            <select name="cmd_data_flow_direction" id="cmd_data_flow_direction">
                <option value="">Select Direction</option>
                <option value="App/Server to Device">App/Server to Device</option>
                <option value="Device to App/Server">Device to App/Server</option>
            </select>
        </div>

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

        <div class="form-group">
            <label for="cmd_frame_trigger_options" class="required">Frame Trigger</label>
            <select name="cmd_frametrigger" id="cmd_frame_trigger_options">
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
                            <th>S.No</th><th>Start Byte</th><th>End Byte</th><th>Field Description</th>
                            <th>No of Bytes</th><th>Bit Size</th><th>Data Type</th><th>Value Definition</th>
                            <th>Display Min</th><th>Display Max</th><th>Hex Min</th><th>Hex Max</th>
                            <th>UI Type</th><th>UI ID</th><th>AS PER UI</th><th>UI Serial No</th>
                            <th>UI Values</th><th>UI Page No</th><th>UI In/Out</th><th>Slider Step</th>
                            <th>Default Value</th><th>Dev Notes</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="additionalTableBody"></tbody>
                </table>
            </div>
        </div>
             <div class="form-navigation">
    <button class="btn" type="button" onclick="goToPreviousStep(2)">Back </button>
    <div style="display: flex; gap: 10px;">
        <button id="back-command-btn" class="btn" type="button" 
                style="background-color: #f39c12"; 
                onclick="handleBackCommand()">
            ← Back to Previous Command
        </button>
            
        <button class="btn" type="button" style="background-color: #17a2b8;" onclick="handleNextCommand()">+ Add Another Command</button>
    </div>
    
    <button class="btn" type="button" onclick="goToNextStep(2)">Next (Response Frame)</button>
</div>
<div style="text-align: center; margin-bottom: 20px;">
   <button id="saveBtn" class="btn" type="button" 
        style="background-color: #EA580C; width: 200px; font-weight: bold;" 
        onclick="saveCommandData()">
    Save Data
</button>
    </div>
<div class="save-btn-container">
          <button type="button" class="save-btn" onclick="saveCommandConfiguration()">Save Configuration</button>
        </div>

     
</div>
</div>
<!-- Step 3: Response Frame -->
<div id="step-3" class="form-step">
    <div class="container">
   
        <h2 id="response-title-display">RESPONSE FRAME (1)</h2>
        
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
                    <label for="resp_framesizeinbytes" >Frame size in bytes</label>
                    <input type="number" id="resp_framesizeinbytes" name="resp_framesizeinbytes" placeholder="Enter number" min="0"  required/>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="resp_noofrows" >No of rows</label>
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
    <button class="btn" type="button" onclick="goToPreviousStep(3)">Back to Commands</button>
    
    <div style="display: flex; gap: 10px;">
        <button id="back-response-btn" class="btn" type="button" 
                style="background-color: #f39c12"; 
                onclick="handleBackResponse()">
            ← Back Response
        </button>
        
        <button class="btn" type="button" style="background-color: #17a2b8;" 
                onclick="handleNextResponse()">
            + Add Another Response
        </button>
    </div>
    
    <button class="btn" type="button" onclick="goToNextStep(3, event)">Next Error</button>


</div>  
<div style="text-align: center; margin-bottom: 20px;">
    <button id="saveResponseBtn" class="btn" type="button" 
            style="background-color: #EA580C; width: 200px; font-weight: bold;" 
            onclick="saveResponseData()">
        Save Data
    </button>
</div>
      <div class="save-btn-container">
          <button type="button" class="save-btn" onclick="saveResponseConfiguration()">Save Configuration</button>
        </div>
    </div>
</div>
<!-- Step 4: Error Frame -->
<div id="step-4" class="form-step">
    <div class="container">
        <h2 id="error-title-display">ERROR FRAME (1)</h2>
        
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
                    <label for="error_framesizeinbytes" >Frame size in bytes</label>
                    <input type="number" id="error_framesizeinbytes" name="error_framesizeinbytes" placeholder="Enter number" min="0" required/>
                </div>
            </div>
            <div class="form-col">
                <div class="form-group">
                    <label for="error_noofrows" >No of rows</label>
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

<div class="form-navigation">
    <button class="btn" type="button" onclick="goToPreviousStep(4)">Back to Response</button>
    
    <button id="back-error-page-btn" class="btn" type="button" onclick="handleBackErrorFrame()" style="display:none; background-color: #6c757d;">
        ← Previous Error Frame
    </button>

    <button class="btn" type="button" onclick="handleNextError()" style="background-color: #17a2b8;">
        + Add Another Error
    </button>
</div>
  
  <div style="text-align: center; margin-bottom: 20px;">
    <button id="saveErrorBtn" class="btn" type="button" 
            style="background-color: #EA580C; width: 200px; font-weight: bold;" 
            onclick="saveErrorData()">
        Save Data
    </button>
</div>      

        <div class="save-btn-container">
          <button type="button" class="save-btn" onclick="saveErrorFrame()">Save Configuration</button>
        </div>
                 
    </div>
</div>
<div id="bitwiseConfigModal" class="modal-overlay">
    <div class="modal-box">

        <h3>Bitwise Configuration</h3>

        <table class="config-table">
            <thead>
                <tr>
                    <th>S.No</th>
                    <th>Start Bit</th>
                    <th>End Bit</th>
                    <th>No. of Bits</th>
                    <th>Data Type</th>
                    <th>Value Definition</th>

                    <th>Display Min</th>
                    <th>Display Max</th>
                    <th>Hex Min</th>
                    <th>Hex Max</th>

                    <th>UI Type</th>
                    <th>UI ID</th>
                    <th>As Per UI</th>
                    <th>UI Serial No</th>
                    <th>UI Values</th>
                    <th>UI Page No</th>
                    <th>UI In/Out</th>

                    <th>Slider Step</th>
                    <th>Default Value</th>
                    <th>Dev Notes</th>
                </tr>
            </thead>
             <tbody id="bitwiseTableBody"></tbody>
        </table>

        <div class="modal-actions">
            <button class="btn-save" onclick=" saveBitwiseConfig(event)">Save</button>
            <button class="btn-save"onclick="closeBitwiseConfig(event)">Cancel</button>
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
let currentCommandSubStep = 1;
let totalCommandsToCreate = 2;
var isCommandSaved = false;
var isResponseSaved = false;
var isErrorSaved = false;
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

function goToNextStep(step) {
    // 1. If we are on Step 1, find out how many commands the user wants
    if (step === 1) {
        totalCommandsToCreate = parseInt(document.getElementById('commands').value) || 1;
        currentCommandSubStep = 1;
        prepareCommandFrame(currentCommandSubStep);
    }

    // 2. Logic for Step 2 (Command Frame)
    if (step === 2) {
        if (currentCommandSubStep < totalCommandsToCreate) {
            // Save current table data here if needed, then:
            currentCommandSubStep++;
            prepareCommandFrame(currentCommandSubStep);
            return; // EXIT HERE so we don't move to Step 3 yet
        }
    }

    // 3. Standard move to next main step (e.g. Step 2 to Step 3)
    document.getElementById(`step-${step}`).style.display = 'none';
    currentStep = step + 1;
    const nextStepEl = document.getElementById(`step-${currentStep}`);
    if (nextStepEl) nextStepEl.style.display = 'block';
    
    updateProgressIndicator();
}
function goToPreviousStep(step) {
    if (step === 2 && currentCommandSubStep > 1) {
        // Go to previous Command Frame
        currentCommandSubStep--;
        prepareCommandFramePage(currentCommandSubStep);
        return;
    }

    // Standard back transition
    document.getElementById(`step-${step}`).classList.remove('active');
    currentStep = step - 1;
    document.getElementById(`step-${currentStep}`).classList.add('active');
    updateProgressIndicator();
}


    function goToPreviousStep(step) {
    if (step === 2 && currentCommandSubStep > 1) {
        // Go to previous Command Frame
        currentCommandSubStep--;
        prepareCommandFramePage(currentCommandSubStep);
        return;
    }

    // Standard back transition
    document.getElementById(`step-${step}`).classList.remove('active');
    currentStep = step - 1;
    document.getElementById(`step-${currentStep}`).classList.add('active');
    updateProgressIndicator();
}

function prepareCommandFrame(index) {
    // Update the Title
    const title = document.querySelector('#step-2 h2');
    if (title) title.innerText = `COMMAND FRAME #${index}`;

    // Clear the table for the new command
    const tbody = document.getElementById('additionalTableBody');
    if (tbody) {
        tbody.innerHTML = '';
        // Add 2 fresh rows for the new command as per your init logic
        for (let i = 0; i < 2; i++) {
            addRow('cmd');
        }
    }

    // Reset frame size and row inputs for the new command
    document.getElementById('cmd_framesizeinbytes').value = '';
    document.getElementById('cmd_noofrows').value = '0';
    
    // Scroll to top so user sees the new header
    window.scrollTo(0, 0);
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

    // Helper to update both the .value and the HTML attribute
    const updateInput = (id) => {
        const el = document.getElementById(id);
        if (el) {
            el.value = count;
            el.setAttribute('value', count); // Mandatory for some form handlers
        }
    };

    if (prefix === 'cmd') {
        updateInput('cmd_framesizeinbytes');
        updateInput('cmd_noofrows');
    } else if (prefix === 'resp') {
        updateInput('resp_framesizeinbytes');
        updateInput('resp_noofrows');
    } else if (prefix === 'error') {
        updateInput('error_framesizeinbytes');
        updateInput('error_noofrows');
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
// Inside your existing DOMContentLoaded listener
const proceedBtn = document.getElementById('proceedBtn'); // Your Step 1 button
if(proceedBtn) {
    proceedBtn.addEventListener('click', function() {
        const cmdCount = document.getElementById('commands').value;
        console.log(`User requested ${cmdCount} command frames.`);
        currentCommandSubStep = 1; 
        prepareCommandFramePage(1);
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

// 1. Target the correct input (ensure name is lowercase)
// 1. Use lowercase 'uiinout' to match the HTML
// MUST use lowercase 'uiinout' to match your HTML
const uiInOutInput = row.querySelector(`input[name="uiinout_${prefix}_${index}"]`);
let uiInOutVal = (uiInOutInput && uiInOutInput.value.trim() !== "") ? uiInOutInput.value.trim() : "None";

// If the system thinks it's "1" or empty, don't let it save as "None" 
// if we already have data.
if (uiInOutVal === "1" || uiInOutVal === index.toString() || uiInOutVal === "") {
    uiInOutVal = "None";
}    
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

    const uiType = (selectElement.value || '').toLowerCase();
    const row = selectElement.closest('tr');
    if (!row) return;

    const asperUiInput = row.querySelector(
        `input[name="asperui_${prefix}_${index}"]`
    );
    const uiValuesInput = row.querySelector(
        `input[name="asperuivalue_${prefix}_${index}"]`
    );
    const uiSerialInput = row.querySelector(
        `input[name="sno_asperui_${prefix}_${index}"]`
    );

    const valueDefSelect = row.querySelector(
        `select[name="valueDefinition_${prefix}_${index}"]`
    );
    const dataTypeSelect = row.querySelector(
        `select[name="dataType_${prefix}_${index}"]`
    );

    if (!asperUiInput || !uiValuesInput || !uiSerialInput ||
        !valueDefSelect || !dataTypeSelect) return;

    const setVal = (el, val) => el && (el.value = val);

    if (uiType === 'toggle switch') {
        setVal(valueDefSelect, 'Fixed Value');
        setVal(dataTypeSelect, 'UnsignedInt');
        setVal(asperUiInput, 'false,true');
        setVal(uiValuesInput, '00,01');
        setVal(uiSerialInput, '1');
    }
    else if (uiType.includes('slider') || uiType === 'hue circle') {
        setVal(valueDefSelect, 'Range Value');
        setVal(dataTypeSelect, 'UnsignedInt');
        setVal(asperUiInput, '0,0');
        setVal(uiValuesInput, '1');
        setVal(uiSerialInput, '1');
    }
    else {
        setVal(asperUiInput, '1');
        setVal(uiValuesInput, '1');
        setVal(uiSerialInput, '1');
    }

    syncHiddenField(prefix, 'asperui', index, asperUiInput.value);
    syncHiddenField(prefix, 'asperuivalue', index, uiValuesInput.value);
    syncHiddenField(prefix, 'sno_asperui', index, uiSerialInput.value);
    syncHiddenField(prefix, 'valueDefinition', index, valueDefSelect.value);
    syncHiddenField(prefix, 'dataType', index, dataTypeSelect.value);
}




/**
 * UPDATED HELPER: Blocks the "1" from overwriting text
 */

function syncHiddenField(prefix, fieldKey, index, value) {
    const hiddenName = `${prefix}_${fieldKey}_${index}`;
    const hiddenInput = document.getElementsByName(hiddenName)[0];
    
    if (!hiddenInput) return;

    if (fieldKey === 'uiDescriptionInOut') {
        const newVal = String(value).trim();

        if (!['None', 'Read', 'Write', 'Read/Write'].includes(newVal)) {
            return;
        }
    }

    hiddenInput.value = value;
    hiddenInput.setAttribute('value', value);
}

/**
 * INSTANT SYNC: Captures typing immediately
 */

document.addEventListener('input', function (e) {
    if (e.target && e.target.name && e.target.name.startsWith('uiinout_')) {
        const parts = e.target.name.split('_'); 
        const prefix = parts[1];
        const index = parts[2];
        let val = e.target.value.trim();

        // Standardize the input
        if (val.toLowerCase() === 'read') val = 'Read';
        if (val.toLowerCase() === 'write') val = 'Write';
        if (val.toLowerCase() === 'read/write') val = 'Read/Write';

        // If it's empty or the index number, it's 'None'
        if (val === "" || val === "1" || val === index.toString()) {
            val = "None";
        }

        syncHiddenField(prefix, 'uiDescriptionInOut', index, val);
    }
});
// Handle field description changes
function handleFieldDescriptionChange(selectElement, prefix, index) {
    if (!selectElement) return;
    const fieldDesc = selectElement.value;
    const row = selectElement.closest('tr');
    
    // Always sync the Field Description itself first
    syncHiddenField(prefix, 'fieldDescription', index, fieldDesc);

    if (fieldDesc === 'Terminator') {
        const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}_${index}"]`);
        const valueDefSelect = row.querySelector(`select[name="valueDefinition_${prefix}_${index}"]`);
        
        if (dataTypeSelect) {
            dataTypeSelect.value = 'None';
            dataTypeSelect.classList.add('auto-calculated');
            // FIX: Pass the index so it finds "resp_dataType_1"
            syncHiddenField(prefix, 'dataType', index, 'None');
        }
        
        if (valueDefSelect) {
            valueDefSelect.value = 'None';
            valueDefSelect.classList.add('auto-calculated');
            // FIX: Pass the index so it finds "resp_valueDefinition_1"
            syncHiddenField(prefix, 'valueDefinition', index, 'None');
        }
        
        // Trigger calculation to update hidden fields for bytes
        const startInput = row.querySelector(`input[name="startBytePosition_${prefix}_${index}"]`);
        const endInput = row.querySelector(`input[name="endBytePosition_${prefix}_${index}"]`);
        if (startInput && endInput) {
            calculateByteValues(row, startInput, endInput, prefix, index);
        }
    }
}

// Optimized helper to ensure API fields are updated
function syncHiddenField(prefix, fieldKey, index, value) {
    const hiddenName = `${prefix}_${fieldKey}_${index}`;
    const hiddenInput = document.getElementsByName(hiddenName)[0];
    
    if (hiddenInput) {
        // --- MULTI-ROW PROTECTION GATE ---
        if (fieldKey === 'uiDescriptionInOut') {
            const currentVal = hiddenInput.value; // What is already saved
            const newVal = String(value).trim();  // What the script is trying to save

            // If the row already has "Read" or "Write", 
            // and an automated script tries to set it to "None", "1", or "", BLOCK IT.
            const hasRealData = ["Read", "Write", "Read/Write"].includes(currentVal);
            const incomingIsBlank = ["None", "1", "", index.toString()].includes(newVal);

            if (hasRealData && incomingIsBlank) {
                // Ignore the update to keep the user's data safe
                return; 
            }
        }

        hiddenInput.value = value;
        hiddenInput.setAttribute('value', value);
    }
}

// Attach UI change handler to row
function attachUIChangeHandlerForRow(row, prefix, index) {
    const uiSelect = row.querySelector(`select[name="uiType_${prefix}_${index}"]`);
    
    if (uiSelect) {
        uiSelect.addEventListener('change', function() {
            // 1. Get the current value from the hidden field IMMEDIATELY
            const hiddenInput = document.querySelector(`input[name="${prefix}_uiDescriptionInOut_${index}"]`);
            const currentValue = hiddenInput ? hiddenInput.value : "";

            // 2. Pass that value into the UI generator
            applyUIAutoFill(this, prefix, index, currentValue);
        });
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
        updateSerialNumbers(tableBodyId);
        updateFrameCountsForPrefix(prefix);
    }
}*/

function removeRow(button, type) {
    console.log(`[TABLE] Removing row from ${type} table`);
    
    const row = button.closest('tr');
    if (!row) return;
    
    const tableConfigs = {
        'cmd': { tableId: 'additionalTableBody', prefix: 'cmd', countId: 'cmd_framesizeinbytes' },
        'resp': { tableId: 'responseTableBody', prefix: 'resp', countId: 'resp_framesizeinbytes' },
        'error': { tableId: 'errorTableBody', prefix: 'error', countId: 'error_framesizeinbytes' }
    };
    
    const config = tableConfigs[type];
    
    // 1. Remove all hidden fields in this row
    const hiddenInputs = row.querySelectorAll('input[type="hidden"]');
    hiddenInputs.forEach(hidden => hidden.remove());
    
    // 2. Remove the row from DOM
    row.remove();
    
    if (config) {
        // 3. Re-index remaining rows so S.No and Names are correct
        updateSerialNumbers(config.tableId);
        
        // 4. Update the actual Input Value (Force decrease)
        const tableBody = document.getElementById(config.tableId);
        const currentCount = tableBody.rows.length;
        
        const countInput = document.getElementById(config.countId);
        const noOfRowsInput = document.getElementById(type + '_noofrows');

        if (countInput) countInput.value = currentCount;
        if (noOfRowsInput) noOfRowsInput.value = currentCount;

        // 5. Run your existing count update logic
        updateFrameCountsForPrefix(type);
    }
    
    console.log(`[TABLE] Row removed. New count for ${type}: ${document.getElementById(config.tableId).rows.length}`);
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
    
    // Determine Prefix based on Table ID
    const prefix = tableBodyId.includes('additional') ? 'cmd' : 
                   tableBodyId.includes('response') ? 'resp' : 'error';
    
    const rows = tableBody.rows;
    for (let i = 0; i < rows.length; i++) {
        const serialNumber = i + 1;
        
        // Update the S.No display
        if (rows[i].cells && rows[i].cells[0]) {
            rows[i].cells[0].innerHTML = serialNumber;
        }
        
        // Rename and Sync Data to Hidden Fields
        updateRowIndex(rows[i], prefix, serialNumber);
        
        // Re-bind logic handlers
        if (typeof setupByteCalculation === 'function') setupByteCalculation(rows[i], prefix, serialNumber);
        if (typeof attachUIChangeHandlerForRow === 'function') attachUIChangeHandlerForRow(rows[i], prefix, serialNumber);
        if (typeof attachFieldDescriptionHandler === 'function') attachFieldDescriptionHandler(rows[i], prefix, serialNumber);
    }

    // Update the row counts for the API
    if (typeof updateFrameCountsForPrefix === 'function') {
        updateFrameCountsForPrefix(prefix);
    }
}


function updateRowIndex(row, prefix, newIndex) {
    if (!row) return;

    const inputs = row.querySelectorAll('input, select, textarea');
    const visibleData = {};

    // 1. CAPTURE visible data (e.g., from uiId_resp_1)
    inputs.forEach(input => {
        const name = input.getAttribute('name');
        if (name && name.includes(`_${prefix}_`)) {
            const key = name.split('_')[0].toLowerCase(); 
            visibleData[key] = input.value;
        }
    });

    // 2. SYNC to Hidden Fields (e.g., resp_uiId_1)
    inputs.forEach(input => {
        const oldName = input.getAttribute('name');
        if (!oldName) return;

        const newName = oldName.replace(/_\d+$/, `_${newIndex}`);
        input.setAttribute('name', newName);
        input.id = newName;

        if (newName.startsWith(prefix)) {
            const fieldKey = newName.split('_')[1].toLowerCase();

            // Bridge naming differences
            if (fieldKey === "uiDescriptionInOut") {
            // Check all possible names used in the visible HTML
            input.value = visibleData["uidescriptioninout"] || 
                          visibleData["uiinout"] || 
                          visibleData["uidescription"] || "";
            } else if (fieldKey === "sliderstepvalue") {
                input.value = visibleData["sliderstepvalue"] || visibleData["sliderstep"] || "";
            } else if (fieldKey === "defaultvalue") {
                input.value = visibleData["defaultvalue"] || "";
            } else {
                input.value = visibleData[fieldKey] || "";
            }
            
            // Critical: Write to HTML so the API can see it
            input.setAttribute('value', input.value);
        } else {
            input.setAttribute('value', input.value);
        }
    });

    // 3. Re-bind the Add/Remove button attributes
    const removeBtn = row.querySelector('.remove-btn');
    const addBtn = row.querySelector('.add-btn');
    if (removeBtn) removeBtn.setAttribute('onclick', `removeRow(this, '${prefix}')`);
    if (addBtn) addBtn.setAttribute('onclick', `insertRowBelow(this, '${prefix}')`);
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
}

function removeRow(button, prefix) {
    const row = button.closest('tr');
    const tableBody = row.parentNode;
    const tableBodyId = tableBody.id;
    row.remove();
    updateSerialNumbers(tableBodyId);
}

// ======================================================
// TABLE ROW HTML GENERATOR
// ======================================================
function getTableRowHTML(index, prefix) {
    return `
        <tr>
            <td class="sno-column">${index}</td>

            <!-- Start Byte -->
            <td>
                <input type="number"
                       name="startBytePosition_${prefix}_${index}"
                       class="compact-input"
                       min="0"
                       oninput="calculateByteValues(this.closest('tr'), this,
                                this.closest('tr').querySelector('input[name=\\'endBytePosition_${prefix}_${index}\\']'),
                                '${prefix}', ${index})">
            </td>

            <!-- End Byte -->
            <td>
                <input type="number"
                       name="endBytePosition_${prefix}_${index}"
                       class="compact-input"
                       min="0"
                       oninput="calculateByteValues(this.closest('tr'),
                                this.closest('tr').querySelector('input[name=\\'startBytePosition_${prefix}_${index}\\']'),
                                this,
                                '${prefix}', ${index})">
            </td>

            <!-- Field Description + Bitwise -->
            <td>
                <div class="field-desc-inline">

                    <select name="fieldDescription_${prefix}_${index}"
                            class="compact-select field-description"
                            onchange="handleFieldDescriptionChange(this, '${prefix}', ${index})">
                        <option value="">Select</option>
                        <option value="Header">Header</option>
                        <option value="Data">Data</option>
                        <option value="Payload">Payload</option>
                        <option value="Checksum">Checksum</option>
                        <option value="Terminator">Terminator</option>
                        <option value="Command ID">Command ID</option>
                        <option value="Status">Status</option>
                        <option value="Error Code">Error Code</option>
                        <option value="Length">Length</option>
                        <option value="Version">Version</option>
                        <option value="Reserved">Reserved</option>
                        <option value="Timestamp">Timestamp</option>
                        <option value="Device ID">Device ID</option>
                    </select>

                    <select class="compact-select bit-byte-select"
                            name="bitByte_${prefix}_${index}"
                            style="display:none"
                            onchange="handleBitByteChange(this, '${prefix}', ${index})">
                        <option value="Bytewise">Bytewise</option>
                        <option value="Bitwise">Bitwise</option>
                    </select>

                    <button type="button"
                            class="arrow-btn"
                            style="display:none"
                            onclick="openBitwiseConfig(this.closest('tr'), '${prefix}', ${index})">
                        ▶
                    </button>
                </div>
            </td>

            <!-- No of Bytes -->
            <td>
                <input type="number"
                       name="noOfBytes_${prefix}_${index}"
                       class="compact-input auto-calculated"
                       readonly>
            </td>

            <!-- Bit Size -->
            <td>
                <input type="number"
                       name="bitSize_${prefix}_${index}"
                       class="compact-input auto-calculated"
                       readonly>
            </td>
        </tr>

    

    

    



    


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
        <option value="NONE">NONE</option>
        <option value="Read">Read</option>
        <option value="Write">Write</option>
        <option value="Read/Write">Read/Write</option>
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
    const errorDiv = document.getElementById(`step${step}-error`);
    if (errorDiv) errorDiv.style.display = "none";

    // --- STEP 1: General Info ---
    if (step === 1) return validateStep1();

    // --- STEPS 2, 3, & 4: Frame Logic ---
    const prefix = (step === 2) ? 'cmd' : (step === 3 ? 'resp' : 'error');
    
    // IDs updated to match your HTML exactly
    const direction = document.getElementById(prefix + '_data_flow_direction'); 
    const type = document.getElementById(prefix + '_frametype');
    const trigger = document.getElementById(prefix + '_frametrigger');

    let essentialValid = true;

    // Check dropdowns
    [direction, type, trigger].forEach(el => {
        if (el) {
            // Check if value is empty or the default "Select" option
            if (!el.value || el.value.trim() === "" || el.value.toLowerCase().includes("select")) {
                el.style.border = "2px solid red"; 
                essentialValid = false;
            } else {
                el.style.border = "1px solid #ccc";
            }
        }
    });

    if (!essentialValid) {
        if (errorDiv) {
            errorDiv.innerText = "❌ Please select Data Flow Direction, Frame Type, and Frame Trigger.";
            errorDiv.style.display = "block";
        }
        return false; // STOP navigation
    }

    // --- Specific Step Logic ---
    switch(step) {
        case 2:
            isValid = validateStep2(); 
            break;
        case 3:
            isValid = validateStep3(); 
            break;
        case 4:
            isValid = validateStep4(); 
            break;
        default:
            isValid = true;
    }
    
    return isValid;
}
// Supporting Table Validator
function validateTableStep(tableBodyId, errorId, isMandatory) {
    const rows = document.querySelectorAll(`#${tableBodyId} tr`);
    const errorElement = document.getElementById(errorId);

    if (rows.length === 0) return isMandatory ? false : true;

    let tableValid = true;
    rows.forEach(row => {
        const fields = row.querySelectorAll('input:not([name*="developerNotes"]), select');
        fields.forEach(field => {
            if (!field.value || !field.value.trim()) {
                field.style.border = "2px solid red";
                tableValid = false;
            } else {
                field.style.border = "1px solid #ccc";
            }
        });
    });

    if (!tableValid && errorElement) {
        errorElement.innerText = "❌ Please fill all rows in the table.";
        errorElement.style.display = "block";
    }
    return tableValid;
}

function validateStep2() { return validateTableStep("additionalTableBody", "step2-error", true); }
function validateStep3() { return validateTableStep("responseTableBody", "step3-error", false); }
function validateStep4() { return validateTableStep("errorTableBody", "step4-error", false); }
// --- Supporting Validation Functions ---

function validateStep1() {
    let isValid = true;
    const errors = [];
    
    const fields = [
        { id: 'par_parametername', name: 'Parameter Name' },
        { id: 'pagenames', name: 'Page Names' },
        { id: 'numberofpages', name: 'Page Number' },
        { id: 'Sequence', name: 'Sequence Number' }
    ];

    fields.forEach(field => {
        const el = document.getElementById(field.id);
        if (el) {
            if (!el.value.trim()) {
                errors.push(`${field.name} is required`);
                el.classList.add('error');
                isValid = false;
            } else if (field.id === 'pagenames' && el.value === "Page0") {
                errors.push('Page0 as Page name is invalid');
                el.classList.add('error');
                isValid = false;
            } else {
                el.classList.remove('error');
            }
        }
    });
    
    if (errors.length > 0) {
        const errorElement = document.getElementById('step1-error');
        if (errorElement) {
            errorElement.innerHTML = errors.map(err => `<div>• ${err}</div>`).join('');
        }
    }
    return isValid;
}

function validateTableStep(tableBodyId, errorId, isMandatory) {
    let isValid = true;
    const errorElement = document.getElementById(errorId);
    const rows = document.querySelectorAll(`#${tableBodyId} tr`);

    // Row Count Check
    if (rows.length === 0) {
        if (isMandatory) {
            if (errorElement) errorElement.innerText = "⚠️ Please add at least one row for the Command Frame.";
            return false;
        }
        return true; // Optional steps (Response/Error) can have 0 rows
    }

    // Cell Validation Check
    rows.forEach(row => {
        row.classList.remove("pink-highlight");
        const requiredSelectors = [
            'input[name*="startBytePosition"]', 'input[name*="endBytePosition"]',
            'select[name*="dataType"]', 'select[name*="fieldDescription"]',
            'select[name*="valueDefinition"]', 'select[name*="uiType"]',
            'input[name*="uiId"]', 'input[name*="asperui"]',
            'input[name*="sno_asperui"]', 'input[name*="asperuivalue"]',
            'input[name*="uiPageNo"]', 'input[name*="uiInOut"]',
            'input[name*="sliderStep"]', 'input[name*="defaultValue"]'
        ];

        requiredSelectors.forEach(selector => {
            const field = row.querySelector(selector);
            if (field) {
                if (field.readOnly && field.type === "hidden") return;
                field.classList.remove("error");
                if (!field.value || !field.value.trim()) {
                    field.classList.add("error");
                    row.classList.add("pink-highlight");
                    isValid = false;
                }
            }
        });
    });

    if (!isValid && errorElement) {
        errorElement.innerText = "❌ Please fill all required fields highlighted in red.";
    }
    return isValid;
}

function validateStep2() {
    const frameSize = document.getElementById('cmd_framesizeinbytes');
    if (frameSize) {
        if (!frameSize.value || parseInt(frameSize.value) <= 0) {
            const err = document.getElementById('step2-error');
            if (err) err.innerText = "❌ Frame Size in Bytes is mandatory for the Command Frame.";
            frameSize.classList.add('error');
            return false;
        }
        frameSize.classList.remove('error');
    }
    return validateTableStep("additionalTableBody", "step2-error", true);
}

function validateStep3() {
    return validateTableStep("responseTableBody", "step3-error", false);
}

function validateStep4() {
    return validateTableStep("errorTableBody", "step4-error", false);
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
            <option value="NONE">NONE</option>
            <option value="Read">Read</option>
            <option value="Write">Write</option>
            <option value="Read/Write" selected>Read/Write</option>
        `;
    } else {
        // Reset to default for other UI types
        uiInOutSelect.innerHTML = `
            <option value="NONE">NONE</option>
            <option value="Read">Read</option>
            <option value="Write">Write</option>
           <option value="Read/Write">Read/Write</option>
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
// 1. These MUST be at the top of your file
function saveErrorFrame() {

    // 🔴 Stop save if validation fails

    if (!validateStep(4)) {

        return;

    }



    // ✅ Only submit if validation passes

    document.querySelector("form").submit();

}
//
//
/* ======================================================
   NAVIGATIONAL LOGIC (Step Switching)
   ====================================================== */
function goToNextStep(step) {
    // 1. RUN VALIDATION
    const isStepValid = validateStep(step);

    // 2. ONLY MOVE IF VALID
    // If validateStep returns false, this code won't run, and the page won't change.
    if (isStepValid === true) {
        const currentElem = document.getElementById('step-' + step);
        const nextElem = document.getElementById('step-' + (step + 1));

        if (currentElem && nextElem) {
            currentElem.style.display = 'none';
            nextElem.style.display = 'block';
            window.scrollTo(0, 0);
        }
    } else {
        console.log("Validation failed. Staying on step " + step);
    }
}
function goToPreviousStep(step) {
    if (step === 2 && currentCommandSubStep > 1) {
        currentCommandSubStep--;
        prepareCommandFrame(currentCommandSubStep);
        return; // Stay on Step 2
    }

    // Standard move back
    document.getElementById(`step-${step}`).style.display = 'none';
    currentStep = step - 1;
    document.getElementById(`step-${currentStep}`).style.display = 'block';
    updateProgressIndicator();
}


   /* ======================================================
   SAVE LOGIC (Generates the API Form View)
   ====================================================== */

function saveErrorFrame() {
    const frameSizeInput = document.getElementById('error_framesizeinbytes');
    const errorDiv = document.getElementById('step4-error');
    const form = document.getElementById('file-form'); 
    
    const frameSize = parseInt(frameSizeInput.value) || 0;

    // 1. Visual Warning for Error Frame
    if (frameSize <= 0) {
        if (errorDiv) {
            errorDiv.innerText = "Warning: Error Frame size is 0. Saving empty configuration.";
            errorDiv.style.color = "orange";
            errorDiv.style.display = "block";
        }
        if (frameSizeInput) frameSizeInput.style.border = "2px solid orange";
    } else {
        if (errorDiv) errorDiv.style.display = "none";
        if (frameSizeInput) frameSizeInput.style.border = "1px solid #ccc";
    }

    // 2. Form Submission
    // This is the part that makes it display like the "API Form" array
    if (form) {
        console.log("Submitting form to backend...");
        form.submit(); 
    } else {
        alert("Error: Form with ID 'file-form' not found. Check your HTML.");
    }
}

// Add this at the bottom of your script
['input', 'change'].forEach(evt => {
    document.addEventListener(evt, function (e) {
        const el = e.target;
        const name = el?.getAttribute('name');
        if (!name) return;

        // ==============================
        // UI IN / OUT FIELD (SPECIAL)
        // ==============================
        if (name.toLowerCase().startsWith('uiinout_')) {
            const remainder = name.replace(/uiinout_/i, '');
            const lastUnderscore = remainder.lastIndexOf('_');
            if (lastUnderscore === -1) return;

            const prefix = remainder.substring(0, lastUnderscore);
            const index = remainder.substring(lastUnderscore + 1);

            syncHiddenField(prefix, 'uiDescriptionInOut', index, el.value.trim());
            return; // 🚨 stop here, don't fall through
        }

        // ==============================
        // ALL OTHER FIELDS
        // ==============================
        if (name.includes('_cmd_') || name.includes('_resp_') || name.includes('_error_')) {
            const parts = name.split('_');
            const fieldName = parts[0];
            const prefix = parts[1];
            const index = parts[2];

            let hiddenName = `${prefix}_${fieldName}_${index}`;

            if (fieldName.toLowerCase() === "sliderstep") {
                hiddenName = `${prefix}_sliderStepValue_${index}`;
            }

            if (fieldName.toLowerCase() === "defaultvalue") {
                hiddenName = `${prefix}_defaultvalue_${index}`;
            }

            const hiddenInput = document.querySelector(`input[name="${hiddenName}"]`);
            if (hiddenInput) {
                hiddenInput.value = el.value;
                hiddenInput.setAttribute('value', el.value);
            }
        }
    });
});

function syncFrameTrigger(prefix, index) {
    // 1. Get the value from the visible UI Type dropdown
    const uiTypeSelect = document.querySelector(`select[name="uiType_${prefix}_${index}"]`);
    
    // 2. Find the hidden frame-level trigger input (e.g., cmd_frametrigger)
    const hiddenTrigger = document.getElementById(`${prefix}_frametrigger`);

    if (uiTypeSelect && hiddenTrigger) {
        hiddenTrigger.value = uiTypeSelect.value;
        hiddenTrigger.setAttribute('value', uiTypeSelect.value);
    }
}

//commond frame
let commandCount = 1;
let storedCommands = [];
function handleNextCommand() {
    // 1. Capture CLEAN data (This stops the "Logic" from being saved)
    // We call the function that loops through values, NOT innerHTML
    saveCurrentCommandFrame(); 

    // 2. Map the top form fields (WITHOUT tableData innerHTML)
    const currentMeta = {
        parameterName: document.getElementById('com_parametername').value,
        direction: document.getElementById('cmd_data_flow_direction').value,
        size: document.getElementById('cmd_framesizeinbytes').value,
        trigger: document.getElementById('cmd_frame_trigger_options').value,
        // REMOVED: tableData: ...innerHTML (This was the bug!)
    };

    // Save the meta data to a separate global if needed, 
    // or just rely on the storedCommands array we updated in step 1.
    
    // 3. INCREMENT Page Count
    commandCount++;
    document.getElementById('command-title-display').innerText = `COMMAND FRAME (${commandCount})`;

    // 4. CLEAR the table body
    const tbody = document.getElementById('additionalTableBody');
    tbody.innerHTML = ''; 

    // 5. LOAD OR RESET
    if (storedCommands[commandCount - 1]) {
        // If moving back/forward to existing data, we rebuild the rows from the ARRAY
        const nextSavedRows = storedCommands[commandCount - 1];
        
        // Use your row-building logic here to recreate rows from data
        // instead of just dumping innerHTML back in.
        rebuildTableFromData(nextSavedRows); 
    } else {
        // NEW page: Reset fields and add fresh row
        document.getElementById('cmd_data_flow_direction').value = "";
        document.getElementById('cmd_framesizeinbytes').value = "";
        document.getElementById('cmd_frame_trigger_options').value = "None";
        addRow('cmd'); 
    }

    document.getElementById('back-command-btn').style.display = 'inline-block';
    window.scrollTo(0, 0);
}
//Commond frame
function updateBackButtonVisibility() {
    const backBtn = document.getElementById('back-command-btn');
    if (commandCount > 1) {
        backBtn.style.display = 'inline-block';
    } else {
        backBtn.style.display = 'none';
    }
}

// YOUR ORIGINAL BACK COMMAND CODE
// Note: Using .pop() is fine here AS LONG AS the handleNextCommand updates correctly
function saveCurrentState() {
    // Capture the name globally
    const nameInput = document.getElementById('com_parametername');
    if (nameInput) {
        globalCommandName = nameInput.value;
    }

    const currentData = {
        parameterName: globalCommandName || "", 
        direction: document.getElementById('cmd_data_flow_direction')?.value || "",
        size: document.getElementById('cmd_framesizeinbytes')?.value || "",
        trigger: document.getElementById('cmd_frame_trigger_options')?.value || "",
        tableData: document.getElementById('additionalTableBody')?.innerHTML || ""
    };

    storedCommands[commandCount - 1] = currentData;
}

// --- 3. THE BACK BUTTON ---
function handleBackCommand() {
    if (commandCount > 1) {
        saveCurrentState(); // Save Frame 2 before going to Frame 1

        commandCount--;
        
        const prevSaved = storedCommands[commandCount - 1];

        if (prevSaved) {
            // FIX: Use the global name first, then the saved name as a backup
            const nameToDisplay = globalCommandName || prevSaved.parameterName || "";
            
            document.getElementById('com_parametername').value = nameToDisplay;
            document.getElementById('cmd_data_flow_direction').value = prevSaved.direction || "";
            document.getElementById('cmd_framesizeinbytes').value = prevSaved.size || "";
            document.getElementById('cmd_frame_trigger_options').value = prevSaved.trigger || "";
            document.getElementById('additionalTableBody').innerHTML = prevSaved.tableData || "";
        }

        // Update Title
        document.getElementById('command-title-display').innerText = `COMMAND FRAME (${commandCount})`;
        updateBackButtonVisibility();
        window.scrollTo(0, 0);
    }
}
//Response Frame
//Response Frame
// 1. Global Variables
let responseCount = 1;
let storedResponses = [];

// 2. Helper to manage Back Button visibility
function updateResponseBackButtonVisibility() {
    const backBtn = document.getElementById('back-response-btn');
    if (backBtn) {
        // Show back button only if we are on Frame 2 or higher
        backBtn.style.display = (responseCount > 1) ? 'inline-block' : 'none';
    }
}

// 3. Handle NEXT Response
function handleNextResponse() {
    // 1. SAVE Clean Data (No more innerHTML logic)
    saveCurrentResponseFrame();

    // 2. SAVE the Meta Data (Header fields)
    const currentMeta = {
        parameterName: document.getElementById('resp_parametername').value,
        direction: document.getElementById('resp_data_flow_direction').value,
        frameType: document.getElementById('resp_frametype').value,
        size: document.getElementById('resp_framesizeinbytes').value,
        trigger: document.getElementById('resp_frametrigger').value,
        multipleUi: document.getElementById('resp_multipleui').value,
        triggerUi: document.getElementById('resp_triggerui').value,
        voiceCmd: document.getElementById('resp_voice_command').value,
        voiceInstr: document.getElementById('resp_voice_control_instruction').value,
        remarks: document.getElementById('resp_remarks').value,
        // tableData: ...innerHTML is DELETED to stop the code display
    };
    
    // Store meta separately if you need to keep track of the header for each page
    if (!window.responseMeta) window.responseMeta = [];
    window.responseMeta[responseCount - 1] = currentMeta;

    // 3. INCREMENT Page Count
    responseCount++;
    document.getElementById('response-title-display').innerText = `RESPONSE FRAME (${responseCount})`;

    // 4. CLEAR table
    const tbody = document.getElementById('responseTableBody');
    tbody.innerHTML = ''; 

    // 5. LOAD OR RESET
    if (storedResponses[responseCount - 1]) {
        // If moving back/forward, you'll need a function to rebuild rows from the Array
        // Or keep a temporary HTML cache ONLY for the UI, not for the Console Log.
        const nextSaved = window.responseMeta[responseCount - 1];
        document.getElementById('resp_parametername').value = nextSaved.parameterName || "";
        // ... Load other meta fields ...
        
        // Re-add rows from data
        rebuildResponseTable(storedResponses[responseCount - 1]);
    } else {
        // Truly NEW page
        document.getElementById('resp_framesizeinbytes').value = "";
        addRow('resp'); 
    }

    updateResponseBackButtonVisibility();
    window.scrollTo(0, 0);
}
// 4. Handle BACK Response
function saveCurrentResponseData() {
    // Capture the name globally so it "sticks"
    sharedResponseParameterName = document.getElementById('resp_parametername').value || "";

    const currentData = {
        parameterName: sharedResponseParameterName, 
        direction: document.getElementById('resp_data_flow_direction').value,
        frameType: document.getElementById('resp_frametype').value,
        size: document.getElementById('resp_framesizeinbytes').value,
        trigger: document.getElementById('resp_frametrigger').value,
        multipleUi: document.getElementById('resp_multipleui').value,
        triggerUi: document.getElementById('resp_triggerui').value,
        voiceCmd: document.getElementById('resp_voice_command').value,
        voiceInstr: document.getElementById('resp_voice_control_instruction').value,
        remarks: document.getElementById('resp_remarks').value,
        tableData: document.getElementById('responseTableBody').innerHTML 
    };

    // Save into the array index
    storedResponses[responseCount - 1] = currentData;
}

// --- 2. THE BACK BUTTON ---
function handleBackResponse() {
    if (responseCount > 1) {
        // Save current frame before moving back
        saveCurrentResponseData();

        responseCount--;
        
        const prevSaved = storedResponses[responseCount - 1];

        if (prevSaved) {
            // Force the name to stay the same
            document.getElementById('resp_parametername').value = sharedResponseParameterName;
            
            // Load the rest of the unique data
            document.getElementById('resp_data_flow_direction').value = prevSaved.direction || "";
            document.getElementById('resp_frametype').value = prevSaved.frameType || "";
            document.getElementById('resp_framesizeinbytes').value = prevSaved.size || "";
            document.getElementById('resp_frametrigger').value = prevSaved.trigger || "";
            document.getElementById('resp_multipleui').value = prevSaved.multipleUi || "";
            document.getElementById('resp_triggerui').value = prevSaved.triggerUi || "";
            document.getElementById('resp_voice_command').value = prevSaved.voiceCmd || "";
            document.getElementById('resp_voice_control_instruction').value = prevSaved.voiceInstr || "";
            document.getElementById('resp_remarks').value = prevSaved.remarks || "";
            document.getElementById('responseTableBody').innerHTML = prevSaved.tableData || "";
        }

        updateResponseUI();
    }
}

//ERROR FRAME
let errorCount = 1;
let storedErrors = [];
let globalStoredErrors = []; 

let sharedErrorParameterName = "";


function updateErrorBackVisibility() {
    const backBtn = document.getElementById('back-error-page-btn');
    if (backBtn) {
        backBtn.style.display = (errorCount > 1) ? 'inline-block' : 'none';
    }
}
function handleNextError() {
    // A. Capture the CLEAN data for the console (Fixes the ReferenceError)
    if (typeof saveCurrentErrorFrameData === "function") {
        saveCurrentErrorFrameData();
    }

    // B. LOCK typed values into HTML attributes (so UI stays consistent)
    const inputs = document.querySelectorAll('#errorTableBody input, #errorTableBody select');
    inputs.forEach(el => {
        if (el.tagName === 'SELECT') {
            Array.from(el.options).forEach(opt => {
                if (opt.value === el.value) opt.setAttribute('selected', 'selected');
                else opt.removeAttribute('selected');
            });
        } else {
            el.setAttribute('value', el.value);
        }
    });

    // C. SAVE metadata AND table code for the UI
    const currentData = {
        parameterName: document.getElementById('error_parametername').value,
        direction: document.getElementById('error_data_flow_direction').value,
        size: document.getElementById('error_framesizeinbytes').value,
        trigger: document.getElementById('error_frametrigger').value,
        multipleUi: document.getElementById('error_multipleui').value,
        triggerUi: document.getElementById('error_triggerui').value,
        tableDataHTML: document.getElementById('errorTableBody').innerHTML 
    };
    
    // Store UI state separately from the clean data array
    if(!window.errorUIMetadata) window.errorUIMetadata = [];
    window.errorUIMetadata[errorCount - 1] = currentData;

    // D. INCREMENT Count
    errorCount++;
    document.getElementById('error-title-display').innerText = `ERROR FRAME (${errorCount})`;

    // E. CLEAR and LOAD
    const tbody = document.getElementById('errorTableBody');
    tbody.innerHTML = ''; 

    if (window.errorUIMetadata[errorCount - 1]) {
        // Load existing UI from cache (Moving forward after clicking 'Back')
        const nextSaved = window.errorUIMetadata[errorCount - 1];
        document.getElementById('error_data_flow_direction').value = nextSaved.direction || "";
        document.getElementById('error_framesizeinbytes').value = nextSaved.size || "";
        document.getElementById('error_frametrigger').value = nextSaved.trigger || "None";
        tbody.innerHTML = nextSaved.tableDataHTML;
    } else {
        // Truly NEW page: Reset fields and add one fresh row
        document.getElementById('error_framesizeinbytes').value = "";
        addRow('error'); 
    }

    updateErrorBackVisibility();
    window.scrollTo(0, 0);
}
//
function saveCurrentErrorState() {
    // Capture the name globally so it stays the same on all pages
    const nameInput = document.getElementById('error_parametername');
    if (nameInput) {
        sharedErrorParameterName = nameInput.value || "";
    }

    const currentData = {
        parameterName: sharedErrorParameterName, 
        direction: document.getElementById('error_data_flow_direction')?.value || "",
        size: document.getElementById('error_framesizeinbytes')?.value || "",
        trigger: document.getElementById('error_frametrigger')?.value || "",
        multipleUi: document.getElementById('error_multipleui')?.value || "",
        triggerUi: document.getElementById('error_triggerui')?.value || "",
        tableData: document.getElementById('errorTableBody')?.innerHTML || ""
    };

    // Frame 1 goes to index [0], Frame 2 to index [1]
    storedErrors[errorCount - 1] = currentData;
}

// --- 3. THE BACK BUTTON ---
function handleBackErrorFrame() {
    if (errorCount > 1) {
        // Save current frame before moving back
        saveCurrentErrorState();

        // Move index back
        errorCount--;

        // Load previous data
        const prevSaved = storedErrors[errorCount - 1];
        if (prevSaved) {
            // FIX: Always use shared name to avoid 'undefined'
            document.getElementById('error_parametername').value = sharedErrorParameterName;
            
            document.getElementById('error_data_flow_direction').value = prevSaved.direction || "";
            document.getElementById('error_framesizeinbytes').value = prevSaved.size || "";
            document.getElementById('error_frametrigger').value = prevSaved.trigger || "";
            document.getElementById('error_multipleui').value = prevSaved.multipleUi || "";
            document.getElementById('error_triggerui').value = prevSaved.triggerUi || "";
            document.getElementById('errorTableBody').innerHTML = prevSaved.tableData || "";
        }

        // UI Updates
        document.getElementById('error-title-display').innerText = `ERROR FRAME (${errorCount})`;
        updateErrorBackVisibility();
        window.scrollTo(0, 0);
    }
}
//


//savebutton
/**
 * SAVE BUTTON FUNCTION FOR COMMAND FRAME ONLY
 */
function saveCommandData() {
    // 1. Sync the current table rows from the Command table
    saveCurrentCommandFrame();

    // 2. Map the "Item Data" (Pulling IDs from your specific HTML)
    const itemData = {
        // Common Fields (Assuming these IDs exist in Step 1)
        brandname: document.getElementById('brandname')?.value || "efactor",
        productname: document.getElementById('productname')?.value || "COOKER",
        modelname: document.getElementById('modelname')?.value || "V1",
        productdescription: document.getElementById('productdescription')?.value || "des",
        
        // Command Specific Meta (From your Step 2 HTML)
        id: document.getElementsByName('id')[0]?.value || "",
        cmd_parametername: document.getElementById('com_parametername')?.value || "",
        cmd_data_flow_direction: document.getElementById('cmd_data_flow_direction')?.value || "",
        cmd_frametype: document.getElementById('cmd_frametype')?.value || "",
        cmd_framesizeinbytes: document.getElementById('cmd_framesizeinbytes')?.value || "",
        cmd_noofrows: document.getElementById('cmd_noofrows')?.value || "0",
        cmd_frametrigger: document.getElementById('cmd_frame_trigger_options')?.value || "",
        cmd_multipleui: document.getElementById('cmd_multipleui')?.value || "",
        cmd_triggerui: document.getElementById('cmd_triggerui')?.value || "",
        cmd_voice_command: document.getElementById('cmd_voice_command')?.value || "",
        cmd_voice_control_instruction: document.getElementById('cmd_voice_control_instruction')?.value || "",
        cmd_remarks: document.getElementById('cmd_remarks')?.value || "",
        
        // System Data
        numberofpages: (typeof commandCount !== 'undefined') ? commandCount : 1,
        date: new Date().toISOString().split('T')[0],
        itemid: 153
    };

    // 3. Print to console in PHP Array Format
    console.log("--- COMMAND FRAME SAVE ---");
    console.log("Item Data: " + formatAsPHPArray(itemData));
    
    if (typeof storedCommands !== 'undefined') {
        console.log("Command Table Data: " + formatAsPHPArray(storedCommands));
    }

 
        alert("✅ Command Frame data logged to console!");
}


     
function finalSubmitToApi() {
    // 1. Get total pages from your UI
    const totalPages = document.getElementById('numberofpages').value;
    
    let payload = {
        item_id: 153, // Your ID
        frames: {}    // This will hold the dimensional data
    };

    // 2. Loop through each Page/Frame
    for (let p = 1; p <= totalPages; p++) {
        
        // We create a UNIQUE KEY for every page: cmd_[1,1], cmd_[2,1], etc.
        let key = `cmd_[${p},1]`; 

        payload.frames[key] = {
            fieldDescription: document.getElementById(`cmd_fieldDescription_${p}`).value,
            dataType: document.getElementById(`cmd_dataType_${p}`).value,
            uiType: document.getElementById(`cmd_uiType_${p}`).value,
            startByte: document.getElementById(`cmd_startBytePosition_${p}`).value,
            bitSize: document.getElementById(`cmd_bitSize_${p}`).value,
            // Add any other fields you need here...
           dataType: document.getElementById(`cmd_dataType_${p}_${r}`).value,
                valueDefinition: document.getElementById(`cmd_valueDefinition_${p}_${r}`).value,
                displayMin: document.getElementById(`cmd_displayValueMin_${p}_${r}`).value,
                displayMax: document.getElementById(`cmd_displayValueMax_${p}_${r}`).value,
                hexMin: document.getElementById(`cmd_valueInHexMin_${p}_${r}`).value,
                hexMax: document.getElementById(`cmd_valueInHexMax_${p}_${r}`).value,
                uiType: document.getElementById(`cmd_uiType_${p}_${r}`).value,
                uiId: document.getElementById(`cmd_uiId_${p}_${r}`).value,
                defaultValue: document.getElementById(`cmd_defaultvalue_${p}_${r}`).value,
                developerNotes: document.getElementById(`cmd_developerNotes_${p}_${r}`).value
        };
    }

    // 3. THE ACTUAL POST
    fetch('savecommandapi', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(organizedData => {
        console.log("Success! Dimensional Array:", organizedData);
        alert("Saved " + totalPages + " Pages successfully!");
    });
}

   //
/**
 * Function specifically for the Step 3 Save Button
 */
function saveResponseData() {
    try {
        // 1. Sync the current Response Table rows to your array
        if (typeof saveCurrentResponseFrame === "function") {
            saveCurrentResponseFrame();
        }

        // 2. Map ONLY Response-related metadata
        const itemData = {
            // Global Meta (Step 1)
            brandname: document.getElementById('brandname')?.value || "efactor",
            productname: document.getElementById('productname')?.value || "COOKER",
            modelname: document.getElementById('modelname')?.value || "V1",
            
            // Response Meta (Step 3) - Note the IDs match your Step 3 HTML
            resp_parametername: document.getElementById('resp_parametername')?.value || "",
            resp_data_flow_direction: document.getElementById('resp_data_flow_direction')?.value || "",
            resp_frametype: document.getElementById('resp_frametype')?.value || "",
            resp_framesizeinbytes: document.getElementById('resp_framesizeinbytes')?.value || "",
            resp_noofrows: document.getElementById('resp_noofrows')?.value || "0",
            resp_frametrigger: document.getElementById('resp_frametrigger')?.value || "",
            resp_multipleui: document.getElementById('resp_multipleui')?.value || "",
            resp_triggerui: document.getElementById('resp_triggerui')?.value || "",
            resp_voice_command: document.getElementById('resp_voice_command')?.value || "",
            resp_voice_control_instruction: document.getElementById('resp_voice_control_instruction')?.value || "",
            resp_remarks: document.getElementById('resp_remarks')?.value || "",
            
            // System fields
            date: new Date().toISOString().split('T')[0],
            response_sequence: (typeof responseCount !== 'undefined') ? responseCount : 1
        };

        // 3. Print to console in PHP-style format
        console.log("%c --- RESPONSE FRAME DATA SAVED --- ", "background: #28a745; color: #ffffff;");
        console.log("Item Meta: " + formatAsPHPArray(itemData));
        
        if (typeof storedResponses !== 'undefined') {
            console.log("Response Table Rows: " + formatAsPHPArray(storedResponses));
        }

        alert("✅ Response Frame Data logged to console.");

    } catch (err) {
        console.error("Critical Error in saveResponseData:", err);
    }
}

//ERROR
// ==========================================
// 2. THE SAVE FUNCTION
// ==========================================
function saveErrorData() {
    const rows = [];
    // Get the current row count from your input field
    const rowCountInput = document.getElementById('error_noofrows');
    const rowCount = rowCountInput ? parseInt(rowCountInput.value) : 0;

    // --- CAPTURE ALL ROWS ---
    for (let i = 1; i <= rowCount; i++) {
        let rowObj = {
            [`error_error_fieldDescription_${i}`]: document.getElementById(`error_fieldDescription_${i}`)?.value || "",
            [`error_error_dataType_${i}`]: document.getElementById(`error_dataType_${i}`)?.value || "",
            [`error_error_startBytePosition_${i}`]: document.getElementById(`error_startBytePosition_${i}`)?.value || "",
            [`error_error_endBytePosition_${i}`]: document.getElementById(`error_endBytePosition_${i}`)?.value || "",
            [`error_error_bitSize_${i}`]: document.getElementById(`error_bitSize_${i}`)?.value || "",
            [`error_error_valueInHexMin_${i}`]: document.getElementById(`error_valueInHexMin_${i}`)?.value || "",
            [`error_error_valueInHexMax_${i}`]: document.getElementById(`error_valueInHexMax_${i}`)?.value || "",
            [`error_error_uiType_${i}`]: document.getElementById(`error_uiType_${i}`)?.value || "None",
            [`error_error_uiId_${i}`]: document.getElementById(`error_uiId_${i}`)?.value || i,
            [`error_error_valueDefinition_${i}`]: document.getElementById(`error_valueDefinition_${i}`)?.value || "Range Value",
            [`error_error_asperui_${i}`]: document.getElementById(`error_asperui_${i}`)?.value || "0,0",
            [`error_error_uiPageNo_${i}`]: document.getElementById(`error_uiPageNo_${i}`)?.value || "1",
            [`error_error_uiDescriptionInOut_${i}`]: document.getElementById(`error_uiDescriptionInOut_${i}`)?.value || "Read",
            [`error_error_sliderStepValue_${i}`]: document.getElementById(`error_sliderStepValue_${i}`)?.value || "",
            [`error_error_defaultvalue_${i}`]: document.getElementById(`error_defaultvalue_${i}`)?.value || "",
            [`error_error_developerNotes_${i}`]: document.getElementById(`error_developerNotes_${i}`)?.value || ""
        };
        rows.push(rowObj);
    }

    // --- FIX: Store in Global Array at the correct Index ---
    // If errorCount is 1, saves to [0]. If errorCount is 2, saves to [1].
    globalStoredErrors[errorCount - 1] = rows;

    // Preserve the parameter name across all pages
    sharedErrorParameterName = document.getElementById('error_parametername')?.value || "";

    const itemData = {
        brandname: document.getElementById('brandname')?.value || "efactor",
        productname: document.getElementById('productname')?.value || "COOKER",
        modelname: document.getElementById('modelname')?.value || "V1",
        productdescription: document.getElementById('productdescription')?.value || "des",
        id: document.getElementsByName('id')[0]?.value || "",
        error_parametername: sharedErrorParameterName,
        error_data_flow_direction: document.getElementById('error_data_flow_direction')?.value || "App/Server to Device",
        error_frametype: document.getElementById('error_frametype')?.value || "ERROR",
        error_framesizeinbytes: document.getElementById('error_framesizeinbytes')?.value || "1",
        error_noofrows: rowCount,
        error_frametrigger: document.getElementById('error_frametrigger')?.value || "Toggle Switch",
        error_multipleui: document.getElementById('error_multipleui')?.value || "false",
        error_triggerui: document.getElementById('error_triggerui')?.value || "false",
        error_voice_command: document.getElementById('error_voice_command')?.value || "yes",
        error_voice_control_instruction: document.getElementById('error_voice_control_instruction')?.value || "on",
        error_remarks: document.getElementById('error_remarks')?.value || "",
        numberofpages: errorCount, 
        date: new Date().toISOString().split('T')[0],
        itemid: 153 
    };

    // --- LOGGING ---
    console.log("--- ERROR FRAME SAVE ---");
    console.log("Item Data: ", formatAsPHPArray(itemData));
    console.log("Error Table Data: ", formatAsPHPArray(globalStoredErrors));

    alert(`✅ Success: Saved Page ${errorCount} (Index [${errorCount - 1}])`);
}

// ==========================================
// 3. THE "ADD ANOTHER" BUTTON LOGIC
// ==========================================
function handleAddAnotherError() {
    // 1. Save current page data to globalStoredErrors[0] (or current index)
    saveErrorData();

    // 2. Increment the global counter
    errorCount++;

    // 3. Clear UI for next page
    const tableBody = document.getElementById('errorTableBody');
    if (tableBody) tableBody.innerHTML = "";
    
    // Reset row count input for new page
    const rowCountInput = document.getElementById('error_noofrows');
    if (rowCountInput) rowCountInput.value = 0;

    // Keep the name consistent
    document.getElementById('error_parametername').value = sharedErrorParameterName;

    // Update the UI Title
    const title = document.getElementById('error-title-display');
    if (title) title.innerText = `ERROR FRAME (${errorCount})`;
    
    console.log(`Ready for Frame ${errorCount} at Index [${errorCount - 1}]`);
}

/**
 * Helper to sync the visible table rows into the storedErrors array.
 * This function should be called by your 'Add Another Error' button 
 * or a specific 'Save Table' button within the table area.
 */
function saveCurrentErrorFrame() {
    const rows = [];
    document.querySelectorAll('#errorTableBody tr').forEach(tr => {
        const rowData = {};
        tr.querySelectorAll('input, select').forEach(input => {
            const identifier = input.className.split(' ')[0] || input.name || "input";
            const key = "error_" + identifier;
            rowData[key] = input.value;
        });
        rows.push(rowData);
    });
    
    const idx = (typeof errorCount !== 'undefined') ? errorCount - 1 : 0;
    
    if (typeof storedErrors !== 'undefined') {
        storedErrors[idx] = rows;
    }
}


 // Capture Command Table rows into the array

// 1. THIS IS THE MISSING FUNCTION CAUSING YOUR ERROR
  
function saveCurrentCommandFrame() {
    const rows = [];
    document.querySelectorAll('#additionalTableBody tr').forEach(tr => {
        const rowData = {};
        // Find every input in this row and map to a 'cmd_' key
        tr.querySelectorAll('input, select').forEach(input => {
            // Use the class name or name attribute to determine the key
            const key = "cmd_" + (input.className.split(' ')[0] || input.name);
            rowData[key] = input.value;
        });
        rows.push(rowData);
    });
    
    const idx = (typeof commandCount !== 'undefined') ? commandCount - 1 : 0;
    if (typeof storedCommands !== 'undefined') storedCommands[idx] = rows;
}
/**
 * Capture Response Table rows into the array
 */
function saveCurrentResponseFrame() {
    const rows = [];
    document.querySelectorAll('#responseTableBody tr').forEach(tr => {
        const rowData = {};
        tr.querySelectorAll('input, select').forEach(input => {
            const key = "resp_" + (input.className.split(' ')[0] || input.name);
            rowData[key] = input.value;
        });
        rows.push(rowData);
    });
    
    const idx = (typeof responseCount !== 'undefined') ? responseCount - 1 : 0;
    if (typeof storedResponses !== 'undefined') storedResponses[idx] = rows;
}

/**
 * Formatter to mimic PHP print_r / Array() structure
 */
function formatAsPHPArray(obj, indent = "    ") {
    if (obj === null || obj === undefined) return "NULL";
    let output = "Array\n" + indent.substring(4) + "(\n";
    for (const key in obj) {
        if (obj.hasOwnProperty(key)) {
            const value = obj[key];
            output += `${indent}[${key}] => `;
            if (Array.isArray(value) || (typeof value === 'object' && value !== null)) {
                output += formatAsPHPArray(value, indent + "    ");
            } else {
                output += value;
            }
            output += "\n";
        }
    }
    output += indent.substring(4) + ")";
    return output;
}

// Dummy function to prevent the "ReferenceError" from your logs
function updateMoveButtons() { return true; }
//BITWISE
function toggleBitwiseFields(select, prefix, index) {
    const container = document.getElementById(`bitwiseContainer_${prefix}_${index}`);
    if (container) {
        if (select.value === "Data") {
            container.style.display = "block";
        } else {
            container.style.display = "none";
            // Clear values when hidden so validation doesn't get confused
            container.querySelectorAll('input').forEach(input => input.value = "");
        }
    }
}
//
function validateTableStep(tableBodyId, errorId, isMandatory) {
    let isValid = true;
    const rows = document.querySelectorAll(`#${tableBodyId} tr`);

    rows.forEach(row => {
        const inputs = row.querySelectorAll('input, select');
        
        inputs.forEach(field => {
            // Check if the field is hidden inside a 'display: none' div
            const isHidden = field.offsetParent === null;

            if (!isHidden) { // ONLY validate if the box is visible
                field.classList.remove("error");
                if (!field.value || !field.value.trim()) {
                    field.classList.add("error");
                    isValid = false;
                }
            }
        });
    });

    if (!isValid) {
        document.getElementById(errorId).innerText = "❌ Please fill all visible fields.";
    }
    return isValid;
}
//
function handleFieldDescriptionChange(selectEl) {
    const container = selectEl.closest('.field-desc-inline');
    const bitByte = container.querySelector('.bit-byte-select');
    const arrow = container.querySelector('.arrow-btn');

    if (selectEl.value === 'Data') {
        bitByte.style.display = 'inline-block';
    } else {
        bitByte.style.display = 'none';
        arrow.style.display = 'none';
        bitByte.value = '';
    }
}
//
function handleBitByteChange(selectEl) {
    const container = selectEl.closest('.field-desc-inline');
    const arrow = container.querySelector('.arrow-btn');

    // SHOW arrow ONLY for Bitwise
    if (selectEl.value === 'Bitwise') {
        arrow.style.display = 'inline-block';
    } else {
        arrow.style.display = 'none';
    }
}

//
let activeMainRow = null;

/**
 * 1. OPEN & LOAD
 */
function openBitwiseConfig() {
    // Identify the row in the main table
    activeMainRow = document.activeElement ? document.activeElement.closest('tr') : activeMainRow;
    
   if (activeMainRow) {
    const columns = activeMainRow.cells;
    for (let i = 0; i < columns.length; i++) {
        if (i > 2 && !columns[i].querySelector('button')) {

            columns[i].style.visibility = 'visible'; // keep the space but cell is visible
            columns[i].innerHTML = ''; // remove any default text like "Parameter Name"

            // Check if there is saved value
            let valueToShow = '';
            const hiddenInput = columns[i].querySelector('input[type="hidden"]');
            if (hiddenInput) {
                try {
                    const arr = JSON.parse(hiddenInput.value);
                    if (arr && arr.length > 0) valueToShow = arr[0]; // first element for display
                } catch (e) {
                    valueToShow = '';
                }
            }

            // Create small readonly box
            const box = document.createElement('input');
            box.type = 'text';
            box.readOnly = true;       // cannot enter any value
            box.value = valueToShow;   // show saved value if exists
            box.style.width = '50px';
            box.style.height = '25px';
            box.style.backgroundColor = '#ddd';
            box.style.border = '1px solid #aaa';
            box.style.textAlign = 'center';
            box.style.color = '#555';
            columns[i].appendChild(box);
        }
    }
}

    const tbody = document.getElementById('bitwiseTableBody');
    tbody.innerHTML = ''; 

    // Create 8 fresh rows
    for (let i = 0; i < 8; i++) {
        addBitwiseRow();
    }

    // LOAD SAVED DATA: Check the 'data-bitwise-storage' attribute
    const savedData = activeMainRow ? activeMainRow.getAttribute('data-bitwise-storage') : null;
    
    if (savedData) {
        const parsedData = JSON.parse(savedData);
        const currentModalRows = tbody.querySelectorAll('tr');

        currentModalRows.forEach((row, rowIndex) => {
            const dataRow = parsedData[rowIndex];
            if (dataRow) {
                const elements = row.querySelectorAll('input, select');
                elements.forEach((el, elIndex) => {
                    if (dataRow[elIndex] !== undefined) {
                        el.value = dataRow[elIndex];
                    }
                });
            }
        });
    }

    document.getElementById('bitwiseConfigModal').style.display = 'flex';
}
//

function saveBitwiseConfig(event) {
    if (event) { 
        event.preventDefault(); 
        event.stopPropagation(); 
    }
    
    if (!activeMainRow) {
        alert("Error: No row detected.");
        return;
    }

    const tbody = document.getElementById('bitwiseTableBody');
    const rows = tbody.querySelectorAll('tr');
    const storageArray = [];

    let filledCount = 0; // Count how many rows have at least one value

    // Capture every value from the modal
    rows.forEach(row => {
        const rowValues = [];
        const elements = row.querySelectorAll('input, select');

        let rowFilled = false;
        elements.forEach(el => {
            rowValues.push(el.value); 
            if (el.value && el.value !== "") rowFilled = true;
        });

        if (rowFilled) filledCount++;
        storageArray.push(rowValues);
    });

    // Show popup if not all rows are filled
    if (filledCount < 8) {
        const emptyRows = 8 - filledCount;
        alert(`You have filled only ${filledCount} rows, ${emptyRows} rows are empty.`);
    }

    // Save **all 8 rows** anyway
    activeMainRow.setAttribute('data-bitwise-storage', JSON.stringify(storageArray));

    alert('Bitwise configuration saved'); 
    closeBitwiseConfig();
}

/**
 * 3. CLOSE
 */
function closeBitwiseConfig(event) {
    if (event) { 
        event.preventDefault(); 
        event.stopPropagation(); 
    }
    document.getElementById('bitwiseConfigModal').style.display = 'none';
}
//
function handleUiTypeChange(uiTypeSelect) {
    // Find the current table row
    const row = uiTypeSelect.closest('tr');

    // Find the UI In/Out select in the same row
    const uiInOutSelect = row.querySelector('.ui-inout-select');

    if (!uiInOutSelect) return; // safety check

    // If Status LED or Network Icon, auto set Read and disable
    if (uiTypeSelect.value === 'Status LED' || uiTypeSelect.value === 'Network Icon') {
        uiInOutSelect.value = 'Read';   // Set value
        uiInOutSelect.disabled = true;  // Make read-only
    } else {
        uiInOutSelect.disabled = false; // Enable editing for other UI Types
        uiInOutSelect.value = '';        // Optional: reset value
    }
}
//save bitwise
//
function addBitwiseRow(btn = null) {
    const tbody = document.getElementById('bitwiseTableBody');
    const rowCount = tbody.querySelectorAll('tr').length;

    if (rowCount >= 8) {
        alert("Maximum 8 rows allowed."); // <-- Short popup instruction
        return; 
    }
     
      
    const i = rowCount + 1;
    const row = document.createElement('tr');
    
    // Using the exact HTML structure you provided
    row.innerHTML = `
        <td>${i}</td>
        <td><input type="number"></td>
        <td><input type="number"></td>
        <td><input type="number" readonly></td>
        <td>
            <select>
                <option value="">Select</option>
                <option value="UnsignedInteger">Unsigned Integer</option>
                <option value="SignedInteger">Signed Integer</option>
                <option value="Boolean">Boolean</option>
                <option value="Float">Float</option>
                <option value="Double">Double</option>
                <option value="Binary">Binary</option>
                <option value="ASCII">ASCII</option>
                <option value="String">String</option>
                <option value="Hex">Hex</option>
                <option value="Enum">Enum</option>
                <option value="Timestamp">Timestamp</option>
                <option value="None">None</option>
            </select>
        </td>
        <td>
            <select>
                <option value="">Select</option>
                <option value="Fixed">Fixed Value</option>
                <option value="Range">Range Value</option>
                <option value="Dynamic Value">Dynamic Value</option>
                <option value="Enum Value">Enum Value</option>
                <option value="Calculated Value">Calculated Value</option>
                <option value="None">None</option>
            </select>
        </td>
        <td><input type="number"></td>
        <td><input type="number"></td>
        <td><input type="text"></td>
        <td><input type="text"></td>
        <td>
            <select name="uiType_${i}">
                <option value="">Select</option>
                <option value="Toggle Switch">Toggle Switch</option>
                <option value="Checkbox">Checkbox</option>
                <option value="Power Button">Power Button</option>
                <option value="Text Trigger">Text Trigger</option>
                <option value="Status LED">Status LED</option>
                <option value="Lock Icon">LOCK Icon</option>
                <option value="Alaram Icon">Alaram Icon</option>
                <option value="Eye Icon">Eye Icon</option>
                <option value="Network Icon">Network Icon</option>
            </select>
        </td>
        <td><input type="number"></td> <td><input type="text"></td>   <td><input type="number"></td> <td><input type="text"></td>   <td><input type="number"></td> <td>
            <select class="ui-inout-select">
                <option value="">Select</option>
                <option value="Read">Read</option>
                <option value="Write">Write</option>
                <option value="Read/Write">Read/Write</option>
            </select>
        </td>
        <td><input type="number"></td>
        <td><input type="text"></td>
        <td><input type="text"></td>
        <td style="text-align:center;">
            <button type="button" onclick="addBitwiseRow(this)">➕</button>
            <button type="button" onclick="removeBitwiseRow(this)">❌</button>
        </td>
    `;

   
    if (btn && btn.tagName === 'BUTTON') {
        // Find the row where the button was clicked
        const currentRow = btn.closest('tr');
        // Insert the NEW row immediately after the CURRENT row
        currentRow.insertAdjacentElement('afterend', row);
    } else {
        // If called from openBitwiseConfig() loop, just append to bottom
        tbody.appendChild(row);
    }
    // --- ATTACH LISTENER IMMEDIATELY AFTER ADDING ROW ---
    const uiSelect = row.querySelector(`select[name^="uiType_"]`);
    
    uiSelect.addEventListener('change', function() {
        const type = this.value || '';
        const typeLower = type.toLowerCase();

        // Map elements by column index (1-based)
        const noOfBitsInput   = row.querySelector('td:nth-child(4) input');
        const dataTypeSelect  = row.querySelector('td:nth-child(5) select');   
        const valueDefSelect  = row.querySelector('td:nth-child(6) select');   
        const displayMinInput = row.querySelector('td:nth-child(7) input');  
        const displayMaxInput = row.querySelector('td:nth-child(8) input');  
        const hexMinInput     = row.querySelector('td:nth-child(9) input');      
        const hexMaxInput     = row.querySelector('td:nth-child(10) input');     
        const asperUiInput    = row.querySelector('td:nth-child(12) input');    
        const uiSerialInput   = row.querySelector('td:nth-child(13) input');   
        const uiValuesInput   = row.querySelector('td:nth-child(14) input');   
        const uiInOutSelect   = row.querySelector('.ui-inout-select');

        const autoFillList = ['toggle switch','checkbox','power button','text trigger','lock icon','alaram icon','eye icon','network icon','status led'];

        if (autoFillList.includes(typeLower)) {
            if (dataTypeSelect) dataTypeSelect.value = 'UnsignedInteger';
            if (valueDefSelect) valueDefSelect.value = 'Fixed'; // Fixed Value
            if (displayMinInput) displayMinInput.value = 0;
            if (displayMaxInput) displayMaxInput.value = 1;
            if (hexMinInput) hexMinInput.value = '0';
            if (hexMaxInput) hexMaxInput.value = '1';
            if (noOfBitsInput) noOfBitsInput.value = 1;
            
            // Logic for strings/values
            if (asperUiInput) asperUiInput.value = "false,true";
            if (uiSerialInput) uiSerialInput.value = "1";
            if (uiValuesInput) uiValuesInput.value = "0,1";

            // Set Read-Only for status types
            if (type === 'Status LED' || type === 'Network Icon') {
                if (uiInOutSelect) uiInOutSelect.value = 'Read';
            } else {
                if (uiInOutSelect) uiInOutSelect.value = 'Read/Write';
            }
        }
    });

    
    updateBitwiseRowNumbers();

 }   
//
function removeBitwiseRow(btn) {
    const tbody = document.getElementById('bitwiseTableBody');

    if (tbody.querySelectorAll('tr').length === 1) {
        alert("At least one row is required");
        return;
    }

    btn.closest('tr').remove();
    updateBitwiseRowNumbers();
}
//
function updateBitwiseRowNumbers() {
    const rows = document.querySelectorAll('#bitwiseTableBody tr');

    rows.forEach((row, index) => {
        row.cells[0].innerText = index + 1;

        const uiSelect = row.querySelector('select[name^="uiType_"]');
        if (uiSelect) {
            uiSelect.name = `uiType_${index + 1}`;
        }
    });
}
//
 
// --- MUST GO AT THE VERY TOP OF YOUR FILE ---

// 🔄 RESET STORAGE ON PAGE LOAD (FIXES YOUR ISSUE)
window.addEventListener("load", () => {
    sessionStorage.removeItem('frame_command');
    sessionStorage.removeItem('frame_response');
    sessionStorage.removeItem('frame_error');
    console.log("System: Frame session reset");
});

// ✅ CHECK WHAT IS SAVED
function getRemainingFrames() {
    const isCommandDone = sessionStorage.getItem('frame_command') === 'true';
    const isResponseDone = sessionStorage.getItem('frame_response') === 'true';
    const isErrorDone = sessionStorage.getItem('frame_error') === 'true';

    let missing = [];
    if (!isCommandDone) missing.push("Command Frame");
    if (!isResponseDone) missing.push("Response Frame");
    if (!isErrorDone) missing.push("Error Frame");

    return missing;
}

// 🟦 COMMAND FRAME BUTTON
function saveCommandConfiguration() {
    console.log("System: Saving Command Frame...");
    sessionStorage.setItem('frame_command', 'true');

    const balance = getRemainingFrames();
    if (balance.length > 0) {
        alert("✅ Command Frame saved!\n\n⚠️ STILL MISSING:\n• " + balance.join("\n• "));
    } else {
        alert("🎉 All frames are completed!");
    }
}

// 🟩 RESPONSE FRAME BUTTON
function saveResponseConfiguration() {
    console.log("System: Saving Response Frame...");
    sessionStorage.setItem('frame_response', 'true');

    const balance = getRemainingFrames();
    if (balance.length > 0) {
        alert("✅ Response Frame saved!\n\n⚠️ STILL MISSING:\n• " + balance.join("\n• "));
    } else {
        alert("🎉 All frames are completed!");
    }
}

// 🟥 ERROR FRAME BUTTON (FINAL STEP)
function saveErrorFrame() {
    console.log("System: Saving Error Frame...");
    sessionStorage.setItem('frame_error', 'true');

    const balance = getRemainingFrames();
    if (balance.length > 0) {
        alert("✅ Error Frame saved!\n\n⚠️ STILL MISSING:\n• " + balance.join("\n• "));
    } else {
        alert("🎉 All frames are completed!");
    }

    // 🚀 SUBMIT FORM ONLY AT FINAL STEP
    const form = document.getElementById('file-form');
    if (form) {
        form.submit();
        sessionStorage.clear(); // reset after completion
    }
}
//

</script>

</body>
</html>                                                                                                                                                                                                                                                                                                                                                                                                                                                             
