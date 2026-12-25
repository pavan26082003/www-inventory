<?php
date_default_timezone_set('Asia/Kolkata');
// Use different variable names for constants to avoid conflicts
$cmd_frametype_const ='COMMAND';
$resp_frametype_const ='RESPONSE';
$error_frametype_const ='ERROR';

// Initialize variables to prevent undefined variable errors
$productname = $productname ?? '';
$brandname = $brandname ?? '';
$modelname = $modelname ?? '';
$date = $date ?? date('Y-m-d');
$numberofpages = $numberofpages ?? '';
$Sequence = $Sequence ?? '';
$pagenames = $pagenames ?? '';
$product_description = $product_description ?? '';

$cmd_parametername = $cmd_parametername ?? '';
// Use the same parameter name for all frames for consistency
$resp_parametername = $resp_parametername ?? $cmd_parametername ?? '';
$error_parametername = $error_parametername ?? $cmd_parametername ?? '';

$cmd_dataflow = $cmd_dataflow ?? '';
$cmd_frametype = $cmd_frametype ?? $cmd_frametype_const;
$cmd_framesizeinbytes = $cmd_framesizeinbytes ?? '';
$cmd_noofrows = $cmd_noofrows ?? 0;
$cmd_frametrigger = $cmd_frametrigger ?? '';
$cmd_multipleui = $cmd_multipleui ?? '';
$cmd_triggerui = $cmd_triggerui ?? '';
$cmd_voicecommand = $cmd_voicecommand ?? '';
$cmd_appnotification = $cmd_appnotification ?? '';

// Arrays for command frame table
$startBytePosition_cmd = $startBytePosition_cmd ?? [];
$endBytePosition_cmd = $endBytePosition_cmd ?? [];
$fieldDescription_cmd = $fieldDescription_cmd ?? [];
$numberOfBytes_cmd = $numberOfBytes_cmd ?? [];
$bitSize_cmd = $bitSize_cmd ?? [];
$dataType_cmd = $dataType_cmd ?? [];
$valueDefinition_cmd = $valueDefinition_cmd ?? [];
$displayValueMin_cmd = $displayValueMin_cmd ?? [];
$displayValueMax_cmd = $displayValueMax_cmd ?? [];
$valueInHexMin_cmd = $valueInHexMin_cmd ?? [];
$valueInHexMax_cmd = $valueInHexMax_cmd ?? [];
$uiType_cmd = $uiType_cmd ?? [];
$uiId_cmd = $uiId_cmd ?? [];
$uiPageNo_cmd = $uiPageNo_cmd ?? [];
$cmd_asperui = $cmd_asperui ?? [];
$cmd_sno_asperui = $cmd_sno_asperui ?? [];
$cmd_asperuivalue = $cmd_asperuivalue ?? [];
$uiDescriptionInOut_cmd = $uiDescriptionInOut_cmd ?? [];
$sliderStepValue_cmd = $sliderStepValue_cmd ?? [];
$defaultvalue_cmd = $defaultvalue_cmd ?? [];
$developerNotes_cmd = $developerNotes_cmd ?? [];

$resp_dataflow = $resp_dataflow ?? '';
$resp_frametype = $resp_frametype ?? $resp_frametype_const;
$resp_framesizeinbytes = $resp_framesizeinbytes ?? '';
$resp_noofrows = $resp_noofrows ?? 0;
$resp_frametrigger = $resp_frametrigger ?? '';
$resp_multipleui = $resp_multipleui ?? '';
$resp_triggerui = $resp_triggerui ?? '';
$resp_voicecommand = $resp_voicecommand ?? '';
$resp_appnotification = $resp_appnotification ?? '';

// Arrays for response frame table
$startBytePosition_resp = $startBytePosition_resp ?? [];
$endBytePosition_resp = $endBytePosition_resp ?? [];
$fieldDescription_resp = $fieldDescription_resp ?? [];
$numberOfBytes_resp = $numberOfBytes_resp ?? [];
$bitSize_resp = $bitSize_resp ?? [];
$dataType_resp = $dataType_resp ?? [];
$valueDefinition_resp = $valueDefinition_resp ?? [];
$displayValueMin_resp = $displayValueMin_resp ?? [];
$displayValueMax_resp = $displayValueMax_resp ?? [];
$valueInHexMin_resp = $valueInHexMin_resp ?? [];
$valueInHexMax_resp = $valueInHexMax_resp ?? [];
$uiType_resp = $uiType_resp ?? [];
$uiId_resp = $uiId_resp ?? [];
$uiPageNo_resp = $uiPageNo_resp ?? [];
$resp_asperui = $resp_asperui ?? [];
$resp_sno_asperui = $resp_sno_asperui ?? [];
$resp_asperuivalue = $resp_asperuivalue ?? [];
$uiDescriptionInOut_resp = $uiDescriptionInOut_resp ?? [];
$sliderStepValue_resp = $sliderStepValue_resp ?? [];
$defaultvalue_resp = $defaultvalue_resp ?? [];
$developerNotes_resp = $developerNotes_resp ?? [];

$error_dataflow = $error_dataflow ?? '';
$error_frametype = $error_frametype ?? $error_frametype_const;
$error_framesizeinbytes = $error_framesizeinbytes ?? '';
$error_noofrows = $error_noofrows ?? 0;
$error_frametrigger = $error_frametrigger ?? '';
$error_multipleui = $error_multipleui ?? '';
$error_triggerui = $error_triggerui ?? '';
$error_voicecommand = $error_voicecommand ?? '';
$error_appnotification = $error_appnotification ?? '';

// Arrays for error frame table
$startBytePosition_error = $startBytePosition_error ?? [];
$endBytePosition_error = $endBytePosition_error ?? [];
$fieldDescription_error = $fieldDescription_error ?? [];
$numberOfBytes_error = $numberOfBytes_error ?? [];
$bitSize_error = $bitSize_error ?? [];
$dataType_error = $dataType_error ?? [];
$valueDefinition_error = $valueDefinition_error ?? [];
$displayValueMin_error = $displayValueMin_error ?? [];
$displayValueMax_error = $displayValueMax_error ?? [];
$valueInHexMin_error = $valueInHexMin_error ?? [];
$valueInHexMax_error = $valueInHexMax_error ?? [];
$uiType_error = $uiType_error ?? [];
$uiId_error = $uiId_error ?? [];
$uiPageNo_error = $uiPageNo_error ?? [];
$error_asperui = $error_asperui ?? [];
$error_sno_asperui = $error_sno_asperui ?? [];
$error_asperuivalue = $error_asperuivalue ?? [];
$uiDescriptionInOut_error = $uiDescriptionInOut_error ?? [];
$sliderStepValue_error = $sliderStepValue_error ?? [];
$defaultvalue_error = $defaultvalue_error ?? [];
$developerNotes_error = $developerNotes_error ?? [];

// Dummy function for form_open_multipart and get_uri if not defined
if (!function_exists('form_open_multipart')) {
    function form_open_multipart($action, $attributes) {
        $attr_str = '';
        foreach ($attributes as $key => $value) {
            $attr_str .= " {$key}=\"{$value}\"";
        }
        return "<form action=\"{$action}\" method=\"post\" enctype=\"multipart/form-data\"{$attr_str}>";
    }
}
if (!function_exists('form_close')) {
    function form_close() {
        return "</form>";
    }
}
if (!function_exists('get_uri')) {
    function get_uri($path) {
        return "/{$path}";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Edit API Configuration</title>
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
    
    /* Action buttons styles */
    .sno-column {
      width: 100px;
      background: #f8f9fa;
      font-weight: bold;
      text-align: center;
      position: sticky;
      left: 0;
      z-index: 5;
    }
    
    .remove-btn {
      background: #dc3545;
      color: white;
      border: none;
      padding: 6px 12px;
      border-radius: 4px;
      cursor: pointer;
      font-size: 11px;
      width: 100%;
      margin-bottom: 4px;
    }
    
    .remove-btn:hover {
      background: #c82333;
    }
    
    .add-row-btn {
      background: #28a745;
      color: white;
      border: none;
      padding: 6px 12px;
      border-radius: 4px;
      cursor: pointer;
      font-size: 11px;
      width: 100%;
    }
    
    .add-row-btn:hover {
      background: #218838;
    }
    
    .table-header-btn {
      background: #28a745;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 6px;
      cursor: pointer;
      font-size: 14px;
      margin: 15px 5px;
    }
    
    .table-header-btn:hover {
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
    
    /* Modal specific styles */
    .modal-body {
      padding: 20px;
      max-height: 80vh;
      overflow-y: auto;
    }
    
    .modal-dialog {
      max-width: 95%;
      width: 95%;
    }
    
    .modal-content {
      border-radius: 16px;
      overflow: hidden;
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

<?php echo form_open_multipart(get_uri("items/saveapi_edit"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?>

<!-- Hidden fields for readonly inputs -->
<input type="hidden" name="modelname" value="<?php echo htmlspecialchars($modelname); ?>">
<input type="hidden" name="productname" value="<?php echo htmlspecialchars($productname); ?>">
<input type="hidden" name="brandname" value="<?php echo htmlspecialchars($brandname); ?>">

<!-- Step 1: Product Information -->
<div id="step-1" class="form-step active">
  <div class="container">
    <h2>PRODUCT INFORMATION</h2>
    
    <div id="step1-error" class="step-error"></div>

    <div class="form-group">
      <label for="par_parametername" class="required">Parameter Names</label>
      <input type="text" name="cmd_parametername" id="par_parametername" 
             value="<?php echo htmlspecialchars($cmd_parametername); ?>" 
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
          <input type="text" class="form-control" value="<?php echo htmlspecialchars($productname); ?>" id="productname" readonly>
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="brandname">Brand Name</label>
          <input type="text" class="form-control" value="<?php echo htmlspecialchars($brandname); ?>" id="brandname" readonly>
        </div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="modelname">Model Name</label>
          <input type="text" class="form-control" value="<?php echo htmlspecialchars($modelname); ?>" id="modelname" readonly>
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="date">Date</label>
          <input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>" />
        </div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="numberofpages" class="required">Page Number</label>
          <input type="text" name="numberofpages" id="numberofpages" 
                 value="<?php echo htmlspecialchars($numberofpages); ?>"
                 placeholder="e.g., 1" />
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="Sequence" class="required">Sequence No</label>
          <input type="text" name="Sequence" id="Sequence" 
                 value="<?php echo htmlspecialchars($Sequence); ?>"
                 placeholder="e.g., 1" />
        </div>
      </div>
    </div>

    <div class="form-group">
      <label for="pagenames" class="required">Page Names</label>
      <input type="text" name="pagenames" id="pagenames" 
             value="<?php echo htmlspecialchars($pagenames); ?>"
             placeholder="e.g., Fan Page" onblur="validatePageName()" />
    </div>

    <div class="form-group">
      <label for="product_description">Product Description</label>
      <textarea name="product_description" id="product_description" rows="4" 
                placeholder="Describe the product (max 300 words)..." 
                oninput="checkWordCount(this)"><?php echo htmlspecialchars($product_description); ?></textarea>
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
    <h2>COMMAND FRAME</h2>
    
    <div id="step2-error" class="step-error"></div>

    <!-- Parameter Name -->
    <div class="form-group">
      <label for="com_parametername">Parameter Name</label>
      <input type="text" name="cmd_parametername" id="com_parametername" 
             value="<?php echo htmlspecialchars($cmd_parametername); ?>" readonly />
    </div>

    <!-- Data Flow Direction -->
    <!--div class="form-group">
      <label for="cmd_data_flow_direction" class="required">Data Flow Direction</label>
      <input type="text" name="cmd_dataflow" id="cmd_data_flow_direction"
             value="<?php echo htmlspecialchars($cmd_dataflow); ?>" />
    </div-->

    <!-- Change from input to select for Data Flow Direction -->
<div class="form-group">
  <label for="cmd_data_flow_direction" class="required">Data Flow Direction</label>
  <select name="cmd_dataflow" id="cmd_data_flow_direction">
    <option value="App/Server to Device" <?php echo ($cmd_dataflow == 'App/Server to Device') ? 'selected' : ''; ?>>App/Server to Device</option>
    <option value="Device to App/Server" <?php echo ($cmd_dataflow == 'Device to App/Server') ? 'selected' : ''; ?>>Device to App/Server</option>
  </select>
</div>


    <!-- Frame Type -->
    <div class="form-group">
      <label for="cmd_frametype" class="required">Frame Type</label>
      <input type="text" name="cmd_frametype" id="cmd_frametype"
             value="<?php echo htmlspecialchars($cmd_frametype_const); ?>" />
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="cmd_framesizeinbytes" class="required">Frame size in bytes</label>
          <input type="number" id="cmd_framesizeinbytes" name="cmd_framesizeinbytes" 
                 value="<?php echo htmlspecialchars($cmd_framesizeinbytes); ?>"
                 placeholder="Enter number" min="0" oninput="updateRowsFromFrameSize('cmd')" />
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="cmd_noofrows" class="required">No of rows</label>
          <input type="number" id="cmd_noofrows" name="cmd_noofrows" 
                 value="<?php echo htmlspecialchars($cmd_noofrows); ?>"
                 readonly />
        </div>
      </div>
    </div>

   <!-- Frame Trigger -->
    <div class="form-group">
      <label for="frame_trigger">Frame Trigger</label>

        <select name="frame_trigger_options" id="frame_trigger_options">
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
      <label for="cmd_multipleui">Multiple UI</label>
      <input type="text" name="cmd_multipleui" id="cmd_multipleui"
             value="<?php echo htmlspecialchars($cmd_multipleui); ?>" />
    </div>

    <!-- Trigger UI -->
    <div class="form-group">
      <label for="cmd_triggerui">Trigger UI</label>
      <input type="text" name="cmd_triggerui" id="cmd_triggerui"
             value="<?php echo htmlspecialchars($cmd_triggerui); ?>" />
    </div>

    <!-- Voice Command -->
    <div class="form-group">
      <label for="cmd_voicecommand">Voice Command</label>
      <input type="text" id="cmd_voicecommand" name="cmd_voicecommand" 
             value="<?php echo htmlspecialchars($cmd_voicecommand); ?>"
             placeholder="Yes/No" />
    </div>

    <div class="form-group">
      <label for="cmd_voice_control_instruction_text">Voice Control Instruction Command</label>
      <input type="file" id="cmd_voice_control_instruction_text" name="cmd_voice_control_instruction_text" accept="image/*" />
      <small>Upload image for voice control instruction</small>
    </div>

    <div class="form-group">
      <label for="cmd_appnotification">Remarks/App Notification</label>
      <textarea id="cmd_appnotification" name="cmd_appnotification" 
                placeholder="Enter your remarks here..." rows="3"><?php echo htmlspecialchars($cmd_appnotification); ?></textarea>
    </div>

    <!-- Command Frame Table -->
    <div class="table-container">
      <div class="table-header">
        <h3 style="margin: 0; color: #333;">Command Frame Configuration</h3>
        <div>
          <button type="button" class="table-header-btn" onclick="addRow('cmd')">+ Add Row</button>
          <button type="button" class="table-header-btn" onclick="clearTable('cmd')">Clear Table</button>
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
              <th>UI Page No</th>
              <th>AS PER UI</th>
              <th>UI Serial No</th>
              <th>UI Values</th>
              <th>UI In/Out</th>
              <th>Slider Step</th>
              <th>Default Value</th>
              <th>Dev Notes</th>
              <th>Actions</th>
            </tr>
          </thead>


          <tbody id="additionalTableBody">
            <?php for ($i = 0; $i < $cmd_noofrows; $i++) { ?>
            <tr id="row_cmd_<?php echo $i + 1; ?>" data-row="<?php echo $i + 1; ?>">
              <td class="sno-column"><?php echo $i + 1; ?></td>
              <td><input type="number" name="startBytePosition_cmd[]" 
                         value="<?php echo htmlspecialchars($startBytePosition_cmd[$i] ?? ''); ?>"
                         class="compact-input" oninput="calculateByteValues(this, 'cmd', <?php echo $i + 1; ?>)"></td>
              <td><input type="number" name="endBytePosition_cmd[]" 
                         value="<?php echo htmlspecialchars($endBytePosition_cmd[$i] ?? ''); ?>"
                         class="compact-input" oninput="calculateByteValues(this, 'cmd', <?php echo $i + 1; ?>)"></td>
              <td>
                <select name="fieldDescription_cmd[]" class="compact-select">
                  <?php
                  $options = ["None", "CommandId", "Function Code", "Checksum", "Terminator", "ActionId", "Data", "DataSub Cmd", "Error Code", "Operation Code", "Trigger"];
                  foreach ($options as $option) {
                    $selected = (($fieldDescription_cmd[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="number" name="numberOfBytes_cmd[]" 
                         value="<?php echo htmlspecialchars($numberOfBytes_cmd[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="number" name="bitSize_cmd[]" 
                         value="<?php echo htmlspecialchars($bitSize_cmd[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td>
                <select name="dataType_cmd[]" class="compact-select" onchange="calculateByteValues(null, 'cmd', <?php echo $i + 1; ?>)">
                  <?php
                  $options = ["None", "ASCII", "Binary", "SignedInt", "Float", "UnsignedInt", "String"];
                  foreach ($options as $option) {
                    $selected = (($dataType_cmd[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td>
                <select name="valueDefinition_cmd[]" class="compact-select">
                  <?php
                  $options = ["None", "Fixed Value", "Range Value", "Mode Value", "ASCII Value"];
                  foreach ($options as $option) {
                    $selected = (($valueDefinition_cmd[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="displayValueMin_cmd[]" 
                         value="<?php echo htmlspecialchars($displayValueMin_cmd[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="text" name="displayValueMax_cmd[]" 
                         value="<?php echo htmlspecialchars($displayValueMax_cmd[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="text" name="valueInHexMin_cmd[]" 
                         value="<?php echo htmlspecialchars($valueInHexMin_cmd[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="valueInHexMax_cmd[]" 
                         value="<?php echo htmlspecialchars($valueInHexMax_cmd[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiType_cmd[]" class="compact-select" onchange="applyUIAutoFill(this, 'cmd', <?php echo $i + 1; ?>)">
                  <?php
                  $options = ["None", "Text", "Toggle Switch", "Notification", "console", "Enter Text", "Slider", "Brightness Slider", "Airflow Slider", "CCT Slider", "Saturation Slider", "Hue Slider", "Hue Slider Custom", "Hue Circle", "Push Button", "Drop Down", "Trigger", "Display", "Button", "Toast Display", "Auto Trigger with Timer"];
                  foreach ($options as $option) {
                    $selected = (($uiType_cmd[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="uiId_cmd[]" 
                         value="<?php echo htmlspecialchars($uiId_cmd[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiPageNo_cmd[]" class="compact-select">
                  <?php
                  $options = ["None", "1", "2", "3", "4", "5", "6", "7", "8", "9", "10"];
                  foreach ($options as $option) {
                    $selected = (($uiPageNo_cmd[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="cmd_asperui[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($cmd_asperui[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="cmd_sno_asperui[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($cmd_sno_asperui[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="cmd_asperuivalue[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($cmd_asperuivalue[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiDescriptionInOut_cmd[]" class="compact-select">
                  <?php
                  $options = ["None", "Read/Write", "Read", "Write"];
                  foreach ($options as $option) {
                    $selected = (($uiDescriptionInOut_cmd[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="number" name="sliderStepValue_cmd[]" 
                         value="<?php echo htmlspecialchars($sliderStepValue_cmd[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="defaultvalue_cmd[]" 
                         value="<?php echo htmlspecialchars($defaultvalue_cmd[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="developerNotes_cmd[]" 
                         value="<?php echo htmlspecialchars($developerNotes_cmd[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>

               <div style="display: flex; flex-direction: column; gap: 4px;">
                  <button type="button" class="remove-btn" onclick="removeRow(this, 'cmd')" style="background: #dc3545;">Remove</button>
                  <button type="button" class="add-row-btn" onclick="addRowAtPosition(this, 'cmd')" style="background: #28a745; padding: 6px 12px; font-size: 11px;">Add Row Here</button>
                </div>
              </td>
            </tr>
            <?php } ?>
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
      <input type="text" name="resp_parametername" id="resp_parametername" 
             value="<?php echo htmlspecialchars($resp_parametername); ?>" readonly />
    </div>

    <!-- Data Flow Direction -->
    <!--div class="form-group">
      <label for="resp_data_flow_direction" class="required">Data Flow Direction</label>
      <input type="text" name="resp_dataflow" id="resp_data_flow_direction"
             value="<?php echo htmlspecialchars($resp_dataflow); ?>" />
    </div-->


    <!-- Change from input to select for Data Flow Direction -->
<div class="form-group">
  <label for="resp_data_flow_direction" class="required">Data Flow Direction</label>
  <select name="resp_dataflow" id="resp_data_flow_direction">
    <option value="App/Server to Device" <?php echo ($resp_dataflow == 'App/Server to Device') ? 'selected' : ''; ?>>App/Server to Device</option>
    <option value="Device to App/Server" <?php echo ($resp_dataflow == 'Device to App/Server') ? 'selected' : ''; ?>>Device to App/Server</option>
  </select>
</div>




    <!-- Frame Type -->
    <div class="form-group">
      <label for="resp_frametype" class="required">Frame Type</label>
      <input type="text" name="resp_frametype" id="resp_frametype"
             value="<?php echo htmlspecialchars($resp_frametype_const); ?>" />
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="resp_framesizeinbytes" class="required">Frame size in bytes</label>
          <input type="number" id="resp_framesizeinbytes" name="resp_framesizeinbytes" 
                 value="<?php echo htmlspecialchars($resp_framesizeinbytes); ?>"
                 placeholder="Enter number" min="0" oninput="updateRowsFromFrameSize('resp')" />
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="resp_noofrows" class="required">No of rows</label>
          <input type="number" id="resp_noofrows" name="resp_noofrows" 
                 value="<?php echo htmlspecialchars($resp_noofrows); ?>"
                 readonly />
        </div>
      </div>
    </div>
    
 <!-- Frame Trigger -->
    <div class="form-group">
      <label for="frame_trigger">Frame Trigger</label>
      
      <select name="frame_trigger_options" id="frame_trigger_options">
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
      <label for="resp_multipleui">Multiple UI</label>
      <input type="text" name="resp_multipleui" id="resp_multipleui"
             value="<?php echo htmlspecialchars($resp_multipleui); ?>" />
    </div>

    <!-- Trigger UI -->
    <div class="form-group">
      <label for="resp_triggerui">Trigger UI</label>
      <input type="text" name="resp_triggerui" id="resp_triggerui"
             value="<?php echo htmlspecialchars($resp_triggerui); ?>" />
    </div>

    <!-- Voice Command -->
    <div class="form-group">
      <label for="resp_voicecommand">Voice Command</label>
      <input type="text" id="resp_voicecommand" name="resp_voicecommand" 
             value="<?php echo htmlspecialchars($resp_voicecommand); ?>"
             placeholder="Yes/No" />
    </div>

    <div class="form-group">
      <label for="resp_voice_control_instruction_text">Voice Control Instruction Command</label>
      <input type="file" id="resp_voice_control_instruction_text" name="resp_voice_control_instruction_text" accept="image/*" />
      <small>Upload image for voice control instruction</small>
    </div>

    <div class="form-group">
      <label for="resp_appnotification">Remarks/App Notification</label>
      <textarea id="resp_appnotification" name="resp_appnotification" 
                placeholder="Enter your remarks here..." rows="3"><?php echo htmlspecialchars($resp_appnotification); ?></textarea>
    </div>

    <!-- Response Frame Table -->
    <div class="table-container">
      <div class="table-header">
        <h3 style="margin: 0; color: #333;">Response Frame Configuration</h3>
        <div>
          <button type="button" class="table-header-btn" onclick="addRow('resp')">+ Add Row</button>
          <button type="button" class="table-header-btn" onclick="clearTable('resp')">Clear Table</button>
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
              <th>UI Page No</th>
              <th>AS PER UI</th>
              <th>UI Serial No</th>
              <th>UI Values</th>
              <th>UI In/Out</th>
              <th>Slider Step</th>
              <th>Default Value</th>
              <th>Dev Notes</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="responseTableBody">
            <?php for ($i = 0; $i < $resp_noofrows; $i++) { ?>
            <tr id="row_resp_<?php echo $i + 1; ?>" data-row="<?php echo $i + 1; ?>">
              <td class="sno-column"><?php echo $i + 1; ?></td>
              <td><input type="number" name="startBytePosition_resp[]" 
                         value="<?php echo htmlspecialchars($startBytePosition_resp[$i] ?? ''); ?>"
                         class="compact-input" oninput="calculateByteValues(this, 'resp', <?php echo $i + 1; ?>)"></td>
              <td><input type="number" name="endBytePosition_resp[]" 
                         value="<?php echo htmlspecialchars($endBytePosition_resp[$i] ?? ''); ?>"
                         class="compact-input" oninput="calculateByteValues(this, 'resp', <?php echo $i + 1; ?>)"></td>
              <td>
                <select name="fieldDescription_resp[]" class="compact-select">
                  <?php
                  $options = ["None", "CommandId", "Function Code", "Checksum", "Terminator", "ActionId", "Data", "DataSub Cmd", "Error Code", "Operation Code", "Trigger"];
                  foreach ($options as $option) {
                    $selected = (($fieldDescription_resp[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="number" name="numberOfBytes_resp[]" 
                         value="<?php echo htmlspecialchars($numberOfBytes_resp[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="number" name="bitSize_resp[]" 
                         value="<?php echo htmlspecialchars($bitSize_resp[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td>
                <select name="dataType_resp[]" class="compact-select" onchange="calculateByteValues(null, 'resp', <?php echo $i + 1; ?>)">
                  <?php
                  $options = ["None", "ASCII", "Binary", "SignedInt", "Float", "UnsignedInt", "String"];
                  foreach ($options as $option) {
                    $selected = (($dataType_resp[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td>
                <select name="valueDefinition_resp[]" class="compact-select">
                  <?php
                  $options = ["None", "Fixed Value", "Range Value", "Mode Value", "ASCII Value"];
                  foreach ($options as $option) {
                    $selected = (($valueDefinition_resp[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="displayValueMin_resp[]" 
                         value="<?php echo htmlspecialchars($displayValueMin_resp[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="text" name="displayValueMax_resp[]" 
                         value="<?php echo htmlspecialchars($displayValueMax_resp[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="text" name="valueInHexMin_resp[]" 
                         value="<?php echo htmlspecialchars($valueInHexMin_resp[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="valueInHexMax_resp[]" 
                         value="<?php echo htmlspecialchars($valueInHexMax_resp[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiType_resp[]" class="compact-select" onchange="applyUIAutoFill(this, 'resp', <?php echo $i + 1; ?>)">
                  <?php
                  $options = ["None", "Text", "Toggle Switch", "Notification", "console", "Enter Text", "Slider", "Brightness Slider", "Airflow Slider", "CCT Slider", "Saturation Slider", "Hue Slider", "Hue Circle", "Hue Slider Custom", "Push Button", "Drop Down", "Trigger", "Display", "Button", "Toast Display", "Auto Trigger with Timer"];
                  foreach ($options as $option) {
                    $selected = (($uiType_resp[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="uiId_resp[]" 
                         value="<?php echo htmlspecialchars($uiId_resp[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiPageNo_resp[]" class="compact-select">
                  <?php
                  $options = ["None", "1", "2", "3", "4", "5", "6", "7", "8", "9", "10"];
                  foreach ($options as $option) {
                    $selected = (($uiPageNo_resp[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="resp_asperui[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($resp_asperui[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="resp_sno_asperui[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($resp_sno_asperui[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="resp_asperuivalue[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($resp_asperuivalue[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiDescriptionInOut_resp[]" class="compact-select">
                  <?php
                  $options = ["None", "Read/Write", "Read", "Write"];
                  foreach ($options as $option) {
                    $selected = (($uiDescriptionInOut_resp[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="number" name="sliderStepValue_resp[]" 
                         value="<?php echo htmlspecialchars($sliderStepValue_resp[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="defaultvalue_resp[]" 
                         value="<?php echo htmlspecialchars($defaultvalue_resp[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="developerNotes_resp[]" 
                         value="<?php echo htmlspecialchars($developerNotes_resp[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>
                <div style="display: flex; flex-direction: column; gap: 4px;">
                  <button type="button" class="remove-btn" onclick="removeRow(this, 'resp')" style="background: #dc3545;">Remove</button>
                  <button type="button" class="add-row-btn" onclick="addRowAtPosition(this, 'resp')" style="background: #28a745; padding: 6px 12px; font-size: 11px;">Add Row Here</button>
                </div>
              </td>
            </tr>
            <?php } ?>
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
      <input type="text" name="error_parametername" id="error_parametername" 
             value="<?php echo htmlspecialchars($error_parametername); ?>" readonly />
    </div>

     <!-- Data Flow Direction -->
    <!--div class="form-group">
      <label for="error_data_flow_direction" class="required">Data Flow Direction</label>
      <input type="text" name="error_dataflow" id="error_data_flow_direction"
             value="<?php echo htmlspecialchars($error_dataflow); ?>" />
    </div-->

   <div class="form-group">
  <label for="error_data_flow_direction" class="required">Data Flow Direction</label>
  <select name="error_dataflow" id="error_data_flow_direction">
    <option value="App/Server to Device" <?php echo ($error_dataflow == 'App/Server to Device') ? 'selected' : ''; ?>>App/Server to Device</option>
    <option value="Device to App/Server" <?php echo ($error_dataflow == 'Device to App/Server') ? 'selected' : ''; ?>>Device to App/Server</option>
  </select>
</div>

    <!-- Frame Type -->
    <div class="form-group">
      <label for="error_frametype" class="required">Frame Type</label>
      <input type="text" name="error_frametype" id="error_frametype"
             value="<?php echo htmlspecialchars($error_frametype_const); ?>" />
    </div>

    <div class="form-row">
      <div class="form-col">
        <div class="form-group">
          <label for="error_framesizeinbytes" class="required">Frame size in bytes</label>
          <input type="number" id="error_framesizeinbytes" name="error_framesizeinbytes" 
                 value="<?php echo htmlspecialchars($error_framesizeinbytes); ?>"
                 placeholder="Enter number" min="0" oninput="updateRowsFromFrameSize('error')" />
        </div>
      </div>
      <div class="form-col">
        <div class="form-group">
          <label for="error_noofrows" class="required">No of rows</label>
          <input type="number" id="error_noofrows" name="error_noofrows" 
                 value="<?php echo htmlspecialchars($error_noofrows); ?>"
                 readonly />
        </div>
      </div>
    </div>

   <!-- Frame Trigger -->
    <div class="form-group">
      <label for="frame_trigger">Frame Trigger</label>
        <select name="frame_trigger_options" id="frame_trigger_options">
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
      <label for="error_multipleui">Multiple UI</label>
      <input type="text" name="error_multipleui" id="error_multipleui"
             value="<?php echo htmlspecialchars($error_multipleui); ?>" />
    </div>

    <!-- Trigger UI -->
    <div class="form-group">
      <label for="error_triggerui">Trigger UI</label>
      <input type="text" name="error_triggerui" id="error_triggerui"
             value="<?php echo htmlspecialchars($error_triggerui); ?>" />
    </div>

    <!-- Voice Command -->
    <div class="form-group">
      <label for="error_voicecommand">Voice Command</label>
      <input type="text" id="error_voicecommand" name="error_voicecommand" 
             value="<?php echo htmlspecialchars($error_voicecommand); ?>"
             placeholder="Yes/No" />
    </div>

    <div class="form-group">
      <label for="error_voice_control_instruction_text">Voice Control Instruction Command</label>
      <input type="file" id="error_voice_control_instruction_text" name="error_voice_control_instruction_text" accept="image/*" />
      <small>Upload image for voice control instruction</small>
    </div>

    <div class="form-group">
      <label for="error_appnotification">Remarks/App Notification</label>
      <textarea id="error_appnotification" name="error_appnotification" 
                placeholder="Enter your remarks here..." rows="3"><?php echo htmlspecialchars($error_appnotification); ?></textarea>
    </div>

    <!-- Error Frame Table -->
    <div class="table-container">
      <div class="table-header">
        <h3 style="margin: 0; color: #333;">Error Frame Configuration</h3>
        <div>
          <button type="button" class="table-header-btn" onclick="addRow('error')">+ Add Row</button>
          <button type="button" class="table-header-btn" onclick="clearTable('error')">Clear Table</button>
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
              <th>UI Page No</th>
              <th>AS PER UI</th>
              <th>UI Serial No</th>
              <th>UI Values</th>
              <th>UI In/Out</th>
              <th>Slider Step</th>
              <th>Default Value</th>
              <th>Dev Notes</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="errorTableBody">
            <?php for ($i = 0; $i < $error_noofrows; $i++) { ?>
            <tr id="row_error_<?php echo $i + 1; ?>" data-row="<?php echo $i + 1; ?>">
              <td class="sno-column"><?php echo $i + 1; ?></td>
              <td><input type="number" name="startBytePosition_error[]" 
                         value="<?php echo htmlspecialchars($startBytePosition_error[$i] ?? ''); ?>"
                         class="compact-input" oninput="calculateByteValues(this, 'error', <?php echo $i + 1; ?>)"></td>
              <td><input type="number" name="endBytePosition_error[]" 
                         value="<?php echo htmlspecialchars($endBytePosition_error[$i] ?? ''); ?>"
                         class="compact-input" oninput="calculateByteValues(this, 'error', <?php echo $i + 1; ?>)"></td>
              <td>
                <select name="fieldDescription_error[]" class="compact-select">
                  <?php
                  $options = ["None", "CommandId", "Function Code", "Checksum", "Terminator", "ActionId", "Data", "DataSub Cmd", "Error Code", "Operation Code", "Trigger"];
                  foreach ($options as $option) {
                    $selected = (($fieldDescription_error[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="number" name="numberOfBytes_error[]" 
                         value="<?php echo htmlspecialchars($numberOfBytes_error[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="number" name="bitSize_error[]" 
                         value="<?php echo htmlspecialchars($bitSize_error[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td>
                <select name="dataType_error[]" class="compact-select" onchange="calculateByteValues(null, 'error', <?php echo $i + 1; ?>)">
                  <?php
                  $options = ["None", "ASCII", "Binary", "SignedInt", "Float", "UnsignedInt", "String"];
                  foreach ($options as $option) {
                    $selected = (($dataType_error[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td>
                <select name="valueDefinition_error[]" class="compact-select">
                  <?php
                  $options = ["None", "Fixed Value", "Range Value", "Mode Value", "ASCII Value"];
                  foreach ($options as $option) {
                    $selected = (($valueDefinition_error[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="displayValueMin_error[]" 
                         value="<?php echo htmlspecialchars($displayValueMin_error[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="text" name="displayValueMax_error[]" 
                         value="<?php echo htmlspecialchars($displayValueMax_error[$i] ?? ''); ?>"
                         class="compact-input auto-calculated" readonly></td>
              <td><input type="text" name="valueInHexMin_error[]" 
                         value="<?php echo htmlspecialchars($valueInHexMin_error[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="valueInHexMax_error[]" 
                         value="<?php echo htmlspecialchars($valueInHexMax_error[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiType_error[]" class="compact-select" onchange="applyUIAutoFill(this, 'error', <?php echo $i + 1; ?>)">
                  <?php
                  $options = ["None", "Text", "Toggle Switch", "Notification", "console", "Enter Text", "Slider", "Brightness Slider", "Airflow Slider", "CCT Slider", "Saturation Slider", "Hue Slider Custom", "Hue Slider", "Hue Circle", "Push Button", "Drop Down", "Trigger", "Display", "Button", "Toast Display", "Auto Trigger with Timer"];
                  foreach ($options as $option) {
                    $selected = (($uiType_error[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="uiId_error[]" 
                         value="<?php echo htmlspecialchars($uiId_error[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiPageNo_error[]" class="compact-select">
                  <?php
                  $options = ["None", "1", "2", "3", "4", "5", "6", "7", "8", "9", "10"];
                  foreach ($options as $option) {
                    $selected = (($uiPageNo_error[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="text" name="error_asperui[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($error_asperui[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="error_sno_asperui[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($error_sno_asperui[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="error_asperuivalue[]" 
                         value="<?php echo htmlspecialchars(implode(',', explode('][', trim($error_asperuivalue[$i] ?? '', '[]')))); ?>"
                         class="compact-input"></td>
              <td>
                <select name="uiDescriptionInOut_error[]" class="compact-select">
                  <?php
                  $options = ["None", "Read/Write", "Read", "Write"];
                  foreach ($options as $option) {
                    $selected = (($uiDescriptionInOut_error[$i] ?? '') == $option) ? "selected" : "";
                    echo "<option value=\"{$option}\" {$selected}>{$option}</option>";
                  }
                  ?>
                </select>
              </td>
              <td><input type="number" name="sliderStepValue_error[]" 
                         value="<?php echo htmlspecialchars($sliderStepValue_error[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="defaultvalue_error[]" 
                         value="<?php echo htmlspecialchars($defaultvalue_error[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td><input type="text" name="developerNotes_error[]" 
                         value="<?php echo htmlspecialchars($developerNotes_error[$i] ?? ''); ?>"
                         class="compact-input"></td>
              <td>
                <div style="display: flex; flex-direction: column; gap: 4px;">
                  <button type="button" class="remove-btn" onclick="removeRow(this, 'error')" style="background: #dc3545;">Remove</button>
                  <button type="button" class="add-row-btn" onclick="addRowAtPosition(this, 'error')" style="background: #28a745; padding: 6px 12px; font-size: 11px;">Add Row Here</button>
                </div>
              </td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="save-btn-container">
      <button type="submit" class="save-btn">Save Configuration</button>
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
  // Sync parameter name listeners
  syncParameterNameToAllSteps();
  updateProgressIndicator();

  // Initialize auto-calculations for existing rows
  initializeAutoCalculations();
  
  // Attach UI auto-fill handlers
  attachUIAutoFillHandlers();
  
  // Attach field description handlers
  attachFieldDescriptionHandlers();
  
  // Set up frame size listeners
  setupFrameSizeListeners();
  
  // Initialize existing rows with UI auto-fill if needed
  initializeExistingRows();
});




// Initialize existing rows with UI auto-fill
function initializeExistingRows() {
  // For all frame types
  const frameTypes = ['cmd', 'resp', 'error'];
  
  frameTypes.forEach(type => {
    const rowCount = type === 'cmd' ? <?php echo $cmd_noofrows; ?> : 
                    (type === 'resp' ? <?php echo $resp_noofrows; ?> : <?php echo $error_noofrows; ?>);
    
    for (let i = 1; i <= rowCount; i++) {
      const row = document.querySelector(`#row_${type}_${i}`);
      if (row) {
        const uiSelect = row.querySelector(`select[name="uiType_${type}[]"]`);
        if (uiSelect && uiSelect.value && uiSelect.value !== 'None') {
          // Apply UI auto-fill immediately
          applyUIAutoFill(uiSelect, type, i);
        }
      }
    }
  });
}


// Initialize auto-calculations
function initializeAutoCalculations() {
  // Calculate for command rows
  for (let i = 1; i <= <?php echo $cmd_noofrows; ?>; i++) {
    calculateByteValues(null, 'cmd', i);
  }
  // Calculate for response rows
  for (let i = 1; i <= <?php echo $resp_noofrows; ?>; i++) {
    calculateByteValues(null, 'resp', i);
  }
  // Calculate for error rows
  for (let i = 1; i <= <?php echo $error_noofrows; ?>; i++) {
    calculateByteValues(null, 'error', i);
  }
}

// Attach UI auto-fill handlers
function attachUIAutoFillHandlers() {
  // For all frame types
  const frameTypes = ['cmd', 'resp', 'error'];
  
  frameTypes.forEach(type => {
    const rowCount = type === 'cmd' ? <?php echo $cmd_noofrows; ?> : 
                    (type === 'resp' ? <?php echo $resp_noofrows; ?> : <?php echo $error_noofrows; ?>);
    
    for (let i = 1; i <= rowCount; i++) {
      const rowId = `row_${type}_${i}`;
      const row = document.getElementById(rowId);
      if (row) {
        const uiSelect = row.querySelector(`select[name="uiType_${type}[]"]`);
        if (uiSelect) {
          uiSelect.addEventListener('change', function() {
            applyUIAutoFill(this, type, i);
          });
        }
      }
    }
  });
}

// Attach field description handlers
function attachFieldDescriptionHandlers() {
  // For all frame types
  const frameTypes = ['cmd', 'resp', 'error'];
  
  frameTypes.forEach(type => {
    const rowCount = type === 'cmd' ? <?php echo $cmd_noofrows; ?> : 
                    (type === 'resp' ? <?php echo $resp_noofrows; ?> : <?php echo $error_noofrows; ?>);
    
    for (let i = 1; i <= rowCount; i++) {
      const rowId = `row_${type}_${i}`;
      const row = document.getElementById(rowId);
      if (row) {
        const fieldDescSelect = row.querySelector(`select[name="fieldDescription_${type}[]"]`);
        if (fieldDescSelect) {
          fieldDescSelect.addEventListener('change', function() {
            handleFieldDescriptionChange(this, type, i);
          });
          // Apply immediately if Terminator is already selected
          if (fieldDescSelect.value === 'Terminator') {
            handleFieldDescriptionChange(fieldDescSelect, type, i);
          }
        }
      }
    }
  });
}

// Setup frame size listeners
function setupFrameSizeListeners() {
  const frameSizeInput = document.getElementById('cmd_framesizeinbytes');
  const noOfRowsInput = document.getElementById('cmd_noofrows');

  if (frameSizeInput && noOfRowsInput) {
    frameSizeInput.addEventListener('input', () => {
      updateRowsFromFrameSize('cmd');
    });
  }

  const respFrameSizeInput = document.getElementById('resp_framesizeinbytes');
  const respNoOfRowsInput = document.getElementById('resp_noofrows');

  if (respFrameSizeInput && respNoOfRowsInput) {
    respFrameSizeInput.addEventListener('input', () => {
      updateRowsFromFrameSize('resp');
    });
  }

  const errorFrameSizeInput = document.getElementById('error_framesizeinbytes');
  const errorNoOfRowsInput = document.getElementById('error_noofrows');

  if (errorFrameSizeInput && errorNoOfRowsInput) {
    errorFrameSizeInput.addEventListener('input', () => {
      updateRowsFromFrameSize('error');
    });
  }
}

// Update rows based on frame size input
function updateRowsFromFrameSize(type) {
  const frameSizeInput = document.getElementById(`${type}_framesizeinbytes`);
  const noOfRowsInput = document.getElementById(`${type}_noofrows`);
  
  if (!frameSizeInput || !noOfRowsInput) return;
  
  const frameSize = parseInt(frameSizeInput.value) || 0;
  
  // Update the "No of rows" field
  noOfRowsInput.value = frameSize;
  
  // Update table rows
  updateTableRows(type, frameSize);
}

// Update table rows based on frame size
function updateTableRows(type, frameSize) {
  const tableId = type === 'cmd' ? 'additionalTableBody' : 
                 (type === 'resp' ? 'responseTableBody' : 'errorTableBody');
  const tableBody = document.getElementById(tableId);
  if (!tableBody) return;
  
  const currentRows = tableBody.rows.length;

  // Add rows if frameSize > currentRows
  if (frameSize > currentRows) {
    for (let i = currentRows; i < frameSize; i++) {
      addRow(type); // Always add at the end
    }
  }
  // Remove rows if frameSize < currentRows
  else if (frameSize < currentRows) {
    if (confirm(`Reducing frame size will remove ${currentRows - frameSize} row(s). Continue?`)) {
      for (let i = currentRows; i > frameSize; i--) {
        tableBody.deleteRow(i - 1);
      }
    } else {
      // Reset the frame size to current rows
      const frameSizeInput = document.getElementById(`${type}_framesizeinbytes`);
      const noOfRowsInput = document.getElementById(`${type}_noofrows`);
      if (frameSizeInput) frameSizeInput.value = currentRows;
      if (noOfRowsInput) noOfRowsInput.value = currentRows;
      return;
    }
  }

  updateSerialNumbers(tableId);
}

// Navigation functions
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

// Auto-calculation functions
function calculateByteValues(inputElement, prefix, index) {
  const rowId = `row_${prefix}_${index}`;
  const row = document.getElementById(rowId);
  if (!row) return;
  
  const startByteInput = row.querySelector(`input[name="startBytePosition_${prefix}[]"]`);
  const endByteInput = row.querySelector(`input[name="endBytePosition_${prefix}[]"]`);
  
  if (!startByteInput || !endByteInput) return;
  
  const startByte = parseInt(startByteInput.value) || 0;
  const endByte = parseInt(endByteInput.value) || 0;
  
  if (startByte >= 0 && endByte >= 0 && endByte >= startByte) {
    // Calculate number of bytes
    const numberOfBytes = (endByte - startByte) + 1;
    
    // Calculate bit size (8 bits per byte)
    const bitSize = numberOfBytes * 8;
    
    // Calculate display min and max based on data type
    const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}[]"]`);
    const dataType = dataTypeSelect ? dataTypeSelect.value : 'UnsignedInt';
    
    let displayMin = 0;
    let displayMax = 0;
    
    switch(dataType) {
      case 'UnsignedInt':
        displayMax = Math.pow(2, bitSize) - 1;
        break;
      case 'SignedInt':
        const halfRange = Math.pow(2, bitSize - 1);
        displayMin = -halfRange;
        displayMax = halfRange - 1;
        break;
      case 'Binary':
        displayMax = Math.pow(2, bitSize) - 1;
        break;
      case 'ASCII':
        displayMin = 0;
        displayMax = Math.pow(2, bitSize) - 1;
        break;
      case 'Float':
        displayMin = 0;
        displayMax = 100;
        break;
      case 'String':
        displayMin = 0;
        displayMax = numberOfBytes;
        break;
      default:
        displayMax = Math.pow(2, bitSize) - 1;
    }
    
    // Update the calculated fields
    const numberOfBytesInput = row.querySelector(`input[name="numberOfBytes_${prefix}[]"]`);
    const bitSizeInput = row.querySelector(`input[name="bitSize_${prefix}[]"]`);
    const displayMinInput = row.querySelector(`input[name="displayValueMin_${prefix}[]"]`);
    const displayMaxInput = row.querySelector(`input[name="displayValueMax_${prefix}[]"]`);
    
    if (numberOfBytesInput) {
      numberOfBytesInput.value = numberOfBytes;
      numberOfBytesInput.classList.add('auto-calculated', 'readonly-field');
      numberOfBytesInput.readOnly = true;
    }
    
    if (bitSizeInput) {
      bitSizeInput.value = bitSize;
      bitSizeInput.classList.add('auto-calculated', 'readonly-field');
      bitSizeInput.readOnly = true;
    }
    
    if (displayMinInput) {
      displayMinInput.value = displayMin;
      displayMinInput.classList.add('auto-calculated', 'readonly-field');
      displayMinInput.readOnly = true;
    }
    
    if (displayMaxInput) {
      displayMaxInput.value = displayMax;
      displayMaxInput.classList.add('auto-calculated', 'readonly-field');
      displayMaxInput.readOnly = true;
    }
    
    // Also calculate hex values
    const hexMinInput = row.querySelector(`input[name="valueInHexMin_${prefix}[]"]`);
    const hexMaxInput = row.querySelector(`input[name="valueInHexMax_${prefix}[]"]`);
    
    if (hexMinInput && !hexMinInput.value) {
      hexMinInput.value = '0x00';
    }
    
    if (hexMaxInput) {
      const hexValue = Math.min(255, displayMax).toString(16).toUpperCase().padStart(2, '0');
      hexMaxInput.value = `0x${hexValue}`;
    }
  }
}

/* ========== Auto-fill based on UI Type ========== */
function applyUIAutoFill(selectElement, prefix, index) {
  if (!selectElement) return;
  const uiType = selectElement.value;
  
  // Get the row
  const rowId = `row_${prefix}_${index}`;
  const row = document.getElementById(rowId);
  
  if (!row) {
    console.error(`Row not found: ${rowId}`);
    return;
  }

  // Find the row and inputs - FIXED: Using exact field names
  const valueDefSelect = row.querySelector(`select[name="valueDefinition_${prefix}[]"]`);
  const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}[]"]`);
  const asperUiInput = row.querySelector(`input[name="${prefix}_asperui[]"]`);
  const uiValuesInput = row.querySelector(`input[name="${prefix}_asperuivalue[]"]`);
  const uiSerialInput = row.querySelector(`input[name="${prefix}_sno_asperui[]"]`);

  if (!asperUiInput || !uiValuesInput || !uiSerialInput) {
    console.log(`Missing inputs for prefix ${prefix}, index ${index}`);
    console.log('asperUiInput:', asperUiInput);
    console.log('uiValuesInput:', uiValuesInput);
    console.log('uiSerialInput:', uiSerialInput);
    return;
  }

  // Normalize to help matching (lowercase for comparisons)
  const normalized = (uiType || '').toString().trim().toLowerCase();

  // Toggle Switch -> set AS PER UI as [false,true] and AS PER UI VALUES as [00,01]
  if (normalized === 'toggle switch') {
    // set dropdown to "Fixed Value"
    if (valueDefSelect) {
      valueDefSelect.value = 'Fixed Value';
      valueDefSelect.classList.add('auto-calculated');
    }
    if (dataTypeSelect) {
      dataTypeSelect.value = 'UnsignedInt';
      dataTypeSelect.classList.add('auto-calculated');
    }
    asperUiInput.value = '[false,true]';
    uiValuesInput.value = '[00,01]';
  }
  // Slider-like UI
  else if (normalized.indexOf('slider') !== -1 || normalized === 'hue circle') {
    if (valueDefSelect) {
      valueDefSelect.value = 'Range Value';
      valueDefSelect.classList.add('auto-calculated');
    }
    if (dataTypeSelect) {
      dataTypeSelect.value = 'UnsignedInt';
      dataTypeSelect.classList.add('auto-calculated');
    }
    asperUiInput.value = '[0,0]'; // user can edit later for min/max
    uiValuesInput.value = '';
  }
  // Drop Down or Notification - mark fields as required
  else if (normalized === 'drop down' || normalized === 'notification') {
    asperUiInput.required = true;
    uiValuesInput.required = true;
    uiSerialInput.required = true;
    asperUiInput.placeholder = "Required";
    uiValuesInput.placeholder = "Required";
    uiSerialInput.placeholder = "Required";
  }
  // Text types
  else if (normalized === 'text' || normalized === 'enter text') {
    if (valueDefSelect) {
      valueDefSelect.value = 'Range Value';
      valueDefSelect.classList.add('auto-calculated');
    }
    if (dataTypeSelect) {
      dataTypeSelect.value = 'UnsignedInt';
      dataTypeSelect.classList.add('auto-calculated');
    }
    asperUiInput.value = '';
    uiValuesInput.value = '';
  }
  else {
    // For other UI types we do not force anything
    asperUiInput.placeholder = "";
    uiValuesInput.placeholder = "";
    uiSerialInput.placeholder = "";
  }

  // Add visual markers to show these fields are auto-updated
  if (valueDefSelect) valueDefSelect.classList.add('auto-calculated');
  if (dataTypeSelect) dataTypeSelect.classList.add('auto-calculated');
  asperUiInput.classList.add('auto-calculated');
}

// Handle field description changes (for Terminator -> set Data to None)
function handleFieldDescriptionChange(selectElement, prefix, index) {
  if (!selectElement) return;
  const fieldDesc = selectElement.value;
  const rowId = `row_${prefix}_${index}`;
  const row = document.getElementById(rowId);
  if (!row) return;
  
  if (fieldDesc === 'Terminator') {
    // Set Data field to "None"
    const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}[]"]`);
    if (dataTypeSelect) {
      dataTypeSelect.value = 'None';
      dataTypeSelect.classList.add('auto-calculated');
    }
    
    // Also set valueDefinition to "None"
    const valueDefSelect = row.querySelector(`select[name="valueDefinition_${prefix}[]"]`);
    if (valueDefSelect) {
      valueDefSelect.value = 'None';
      valueDefSelect.classList.add('auto-calculated');
    }
  }
}




// Table Management Functions
function addRow(type, position = null) {
  const tableConfigs = {
    'cmd': { tableId: 'additionalTableBody', prefix: 'cmd' },
    'resp': { tableId: 'responseTableBody', prefix: 'resp' },
    'error': { tableId: 'errorTableBody', prefix: 'error' }
  };
  
  const config = tableConfigs[type];
  if (!config) return;
  
  const tableBody = document.getElementById(config.tableId);
  if (!tableBody) return;
  
  let newRow, newIndex;
  const currentRows = tableBody.rows.length;
  
  if (position === null || position >= currentRows) {
    
    newRow = tableBody.insertRow();
    newIndex = currentRows;
  } else {
    // Insert at specific position
    newRow = tableBody.insertRow(position);
    newIndex = position;
  }
  
  const rowId = `row_${type}_${newIndex}`;
  newRow.id = rowId;
  newRow.setAttribute('data-row', newIndex);
  
  // Generate HTML for new row
  newRow.innerHTML = getTableRowHTML(newIndex, config.prefix, newIndex);
  
  // Attach event handlers for the new row
  attachEventHandlersForNewRow(newRow, config.prefix, newIndex);
  
  // Update frame counts
  updateFrameCountsForPrefix(config.prefix);
  
  // Update serial numbers for the entire table
  updateSerialNumbers(config.tableId);
}




// New function to add row at specific position
function addRowAtPosition(button, type) {
  const row = button.closest('tr');
  if (!row) return;
  
  const tableBody = row.parentNode;
  const position = row.rowIndex; // Get the index of current row (0-based)
  
  // Add new row AFTER the current row (position)
  addRow(type, position);
}


function getTableRowHTML(index, prefix, rowNum) {
  return `
    <td class="sno-column">${rowNum}</td>
    <td><input type="number" name="startBytePosition_${prefix}[]" class="compact-input" oninput="calculateByteValues(this, '${prefix}', ${index})"></td>
    <td><input type="number" name="endBytePosition_${prefix}[]" class="compact-input" oninput="calculateByteValues(this, '${prefix}', ${index})"></td>
    <td>
      <select name="fieldDescription_${prefix}[]" class="compact-select" onchange="handleFieldDescriptionChange(this, '${prefix}', ${index})">
        <option value="None">None</option>
        <option value="CommandId">CommandId</option>
        <option value="Function Code">Function Code</option>
        <option value="Checksum">Checksum</option>
        <option value="Terminator">Terminator</option>
        <option value="ActionId">ActionId</option>
        <option value="Data">Data</option>
        <option value="DataSub Cmd">DataSub Cmd</option>
        <option value="Error Code">Error Code</option>
        <option value="Operation Code">Operation Code</option>
        <option value="Trigger">Trigger</option>
      </select>
    </td>
    <td><input type="number" name="numberOfBytes_${prefix}[]" class="compact-input auto-calculated" readonly></td>
    <td><input type="number" name="bitSize_${prefix}[]" class="compact-input auto-calculated" readonly></td>
    <td>
      <select name="dataType_${prefix}[]" class="compact-select" onchange="calculateByteValues(null, '${prefix}', ${index})">
        <option value="None">None</option>
        <option value="ASCII">ASCII</option>
        <option value="Binary">Binary</option>
        <option value="SignedInt">Signed Int</option>
        <option value="Float">Float</option>
        <option value="UnsignedInt">Unsigned Int</option>
        <option value="String">String</option>
      </select>
    </td>
    <td>
      <select name="valueDefinition_${prefix}[]" class="compact-select">
        <option value="None">None</option>
        <option value="Fixed Value">Fixed Value</option>
        <option value="Range Value">Range Value</option>
        <option value="Mode Value">Mode Value</option>
        <option value="ASCII Value">ASCII Value</option>
      </select>
    </td>
    <td><input type="text" name="displayValueMin_${prefix}[]" class="compact-input auto-calculated" readonly></td>
    <td><input type="text" name="displayValueMax_${prefix}[]" class="compact-input auto-calculated" readonly></td>
    <td><input type="text" name="valueInHexMin_${prefix}[]" class="compact-input"></td>
    <td><input type="text" name="valueInHexMax_${prefix}[]" class="compact-input"></td>
    <td>
      <select name="uiType_${prefix}[]" class="compact-select" onchange="applyUIAutoFill(this, '${prefix}', ${index})">
        <option value="None">None</option>
        <option value="Text">Text</option>
        <option value="Toggle Switch">Toggle Switch</option>
        <option value="Notification">Notification</option>
        <option value="console">console</option>
        <option value="Enter Text">Enter Text</option>
        <option value="Slider">Slider</option>
        <option value="Brightness Slider">Brightness Slider</option>
        <option value="Airflow Slider">Airflow Slider</option>
        <option value="CCT Slider">CCT Slider</option>
        <option value="Saturation Slider">Saturation Slider</option>
        <option value="Hue Slider">Hue Slider</option>
        <option value="Hue Slider Custom">Hue Slider Custom</option>
        <option value="Hue Circle">Hue Circle</option>
        <option value="Push Button">Push Button</option>
        <option value="Drop Down">Drop Down</option>
        <option value="Trigger">Trigger</option>
        <option value="Display">Display</option>
        <option value="Button">Button</option>
        <option value="Toast Display">Toast Display</option>
        <option value="Auto Trigger with Timer">Auto Trigger with Timer</option>
      </select>
    </td>
    <td><input type="text" name="uiId_${prefix}[]" class="compact-input"></td>
    <td>
      <select name="uiPageNo_${prefix}[]" class="compact-select">
        <option value="None">None</option>
        <option value="1">1</option>
        <option value="2">2</option>
        <option value="3">3</option>
        <option value="4">4</option>
        <option value="5">5</option>
        <option value="6">6</option>
        <option value="7">7</option>
        <option value="8">8</option>
        <option value="9">9</option>
        <option value="10">10</option>
      </select>
    </td>
    <td><input type="text" name="${prefix}_asperui[]" class="compact-input"></td>
    <td><input type="text" name="${prefix}_sno_asperui[]" class="compact-input"></td>
    <td><input type="text" name="${prefix}_asperuivalue[]" class="compact-input"></td>
    <td>
      <select name="uiDescriptionInOut_${prefix}[]" class="compact-select">
        <option value="None">None</option>
        <option value="Read/Write">Read/Write</option>
        <option value="Read">Read</option>
        <option value="Write">Write</option>
      </select>
    </td>
    <td><input type="number" name="sliderStepValue_${prefix}[]" class="compact-input"></td>
    <td><input type="text" name="defaultvalue_${prefix}[]" class="compact-input"></td>
    <td><input type="text" name="developerNotes_${prefix}[]" class="compact-input"></td>
    <td>
      <div style="display: flex; flex-direction: column; gap: 4px;">
        <button type="button" class="remove-btn" onclick="removeRow(this, '${prefix}')" style="background: #dc3545;">Remove</button>
        <button type="button" class="add-row-btn" onclick="addRowAtPosition(this, '${prefix}')" style="background: #28a745; padding: 6px 12px; font-size: 11px;">Add Row Here</button>
      </div>
    </td>
  `;
}



// Attach event handlers for new row
function attachEventHandlersForNewRow(row, prefix, index) {
  if (!row) return;
  
  // Attach UI type change handler
  const uiSelect = row.querySelector(`select[name="uiType_${prefix}[]"]`);
  if (uiSelect) {
    uiSelect.addEventListener('change', function() {
      applyUIAutoFill(this, prefix, index);
    });
  }
  
  // Attach field description change handler
  const fieldDescSelect = row.querySelector(`select[name="fieldDescription_${prefix}[]"]`);
  if (fieldDescSelect) {
    fieldDescSelect.addEventListener('change', function() {
      handleFieldDescriptionChange(this, prefix, index);
    });
  }
  
  // Attach byte calculation handlers
  const startByteInput = row.querySelector(`input[name="startBytePosition_${prefix}[]"]`);
  const endByteInput = row.querySelector(`input[name="endBytePosition_${prefix}[]"]`);
  if (startByteInput && endByteInput) {
    startByteInput.addEventListener('input', function() {
      calculateByteValues(null, prefix, index);
    });
    endByteInput.addEventListener('input', function() {
      calculateByteValues(null, prefix, index);
    });
  }
  
  // Attach data type change handler for byte calculation
  const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}[]"]`);
  if (dataTypeSelect) {
    dataTypeSelect.addEventListener('change', function() {
      calculateByteValues(null, prefix, index);
    });
  }
}

function removeRow(button, type) {
  const row = button.closest('tr');
  if (!row) return;
  
  // Ask for confirmation before removing
  if (confirm('Are you sure you want to remove this row?')) {
    const tableBody = row.parentNode;
    const rowIndex = row.rowIndex;
    
    // Remove the row
    tableBody.removeChild(row);
    
    const tableId = tableBody ? tableBody.id : null;
    if (tableId) {
      // Update serial numbers
      updateSerialNumbers(tableId);
      
      // Update frame counts
      const prefix = tableId === 'additionalTableBody' ? 'cmd' : 
                    (tableId === 'responseTableBody' ? 'resp' : 'error');
      updateFrameCountsForPrefix(prefix);
    }
  }
}


function clearTable(type) {
  const tableConfigs = {
    'cmd': { tableId: 'additionalTableBody' },
    'resp': { tableId: 'responseTableBody' },
    'error': { tableId: 'errorTableBody' }
  };
  
  const config = tableConfigs[type];
  if (!config) return;
  
  // Ask for confirmation before clearing table
  if (confirm('Are you sure you want to clear the entire table? All data will be lost.')) {
    const tableBody = document.getElementById(config.tableId);
    if (!tableBody) return;
    tableBody.innerHTML = '';

    // Update frame size inputs to 0 for this prefix
    updateFrameCountsForPrefix(config.tableId === 'additionalTableBody' ? 'cmd' : 
                              (config.tableId === 'responseTableBody' ? 'resp' : 'error'));
  }
}




function updateSerialNumbers(tableBodyId) {
  const tableBody = document.getElementById(tableBodyId);
  if (!tableBody) return;
  
  const rows = tableBody.rows;
  
  // Determine prefix based on table ID
  let prefix = '';
  if (tableBodyId === 'additionalTableBody') prefix = 'cmd';
  else if (tableBodyId === 'responseTableBody') prefix = 'resp';
  else if (tableBodyId === 'errorTableBody') prefix = 'error';
  
  for (let i = 0; i < rows.length; i++) {
    const serialNumber = i + 1;
    rows[i].setAttribute('data-row', serialNumber);
    rows[i].id = `row_${prefix}_${serialNumber}`;
    
    // Update S.No cell
    if (rows[i].cells && rows[i].cells[0]) {
      rows[i].cells[0].innerHTML = serialNumber;
    }
    
    // Update oninput and onchange attributes for all inputs in this row
    updateRowAttributes(rows[i], prefix, serialNumber);
  }
}



function updateRowAttributes(row, prefix, index) {
  if (!row) return;
  
  // Update all inputs with oninput attributes
  const inputs = row.querySelectorAll('input');
  inputs.forEach(input => {
    if (input.name && input.name.includes('startBytePosition')) {
      input.setAttribute('oninput', `calculateByteValues(this, '${prefix}', ${index})`);
    }
    if (input.name && input.name.includes('endBytePosition')) {
      input.setAttribute('oninput', `calculateByteValues(this, '${prefix}', ${index})`);
    }
  });
  
  // Update all selects with onchange attributes
  const selects = row.querySelectorAll('select');
  selects.forEach(select => {
    if (select.name && select.name.includes('fieldDescription')) {
      select.setAttribute('onchange', `handleFieldDescriptionChange(this, '${prefix}', ${index})`);
    }
    if (select.name && select.name.includes('dataType')) {
      select.setAttribute('onchange', `calculateByteValues(null, '${prefix}', ${index})`);
    }
    if (select.name && select.name.includes('uiType')) {
      select.setAttribute('onchange', `applyUIAutoFill(this, '${prefix}', ${index})`);
    }
  });
  
  // Update remove button
  const removeBtn = row.querySelector('.remove-btn');
  if (removeBtn) {
    removeBtn.setAttribute('onclick', `removeRow(this, '${prefix}')`);
  }
  
  // Update add row button
  const addRowBtn = row.querySelector('.add-row-btn');
  if (addRowBtn) {
    addRowBtn.setAttribute('onclick', `addRowAtPosition(this, '${prefix}')`);
  }
}




function updateRowEventHandlers(row, prefix, index) {
  if (!row) return;
  
  // Update UI Type handler
  const uiSelect = row.querySelector(`select[name="uiType_${prefix}[]"]`);
  if (uiSelect) {
    uiSelect.setAttribute('onchange', `applyUIAutoFill(this, '${prefix}', ${index})`);
    // Remove existing event listeners and add new one
    const newUiSelect = uiSelect.cloneNode(true);
    uiSelect.parentNode.replaceChild(newUiSelect, uiSelect);
    newUiSelect.addEventListener('change', function() {
      applyUIAutoFill(this, prefix, index);
    });
  }
  
  // Update Field Description handler
  const fieldDescSelect = row.querySelector(`select[name="fieldDescription_${prefix}[]"]`);
  if (fieldDescSelect) {
    fieldDescSelect.setAttribute('onchange', `handleFieldDescriptionChange(this, '${prefix}', ${index})`);
    const newFieldDescSelect = fieldDescSelect.cloneNode(true);
    fieldDescSelect.parentNode.replaceChild(newFieldDescSelect, fieldDescSelect);
    newFieldDescSelect.addEventListener('change', function() {
      handleFieldDescriptionChange(this, prefix, index);
    });
  }
  
  // Update Byte calculation handlers
  const startByteInput = row.querySelector(`input[name="startBytePosition_${prefix}[]"]`);
  const endByteInput = row.querySelector(`input[name="endBytePosition_${prefix}[]"]`);
  
  if (startByteInput) {
    startByteInput.setAttribute('oninput', `calculateByteValues(this, '${prefix}', ${index})`);
    const newStartByteInput = startByteInput.cloneNode(true);
    startByteInput.parentNode.replaceChild(newStartByteInput, startByteInput);
    newStartByteInput.addEventListener('input', function() {
      calculateByteValues(null, prefix, index);
    });
  }
  
  if (endByteInput) {
    endByteInput.setAttribute('oninput', `calculateByteValues(this, '${prefix}', ${index})`);
    const newEndByteInput = endByteInput.cloneNode(true);
    endByteInput.parentNode.replaceChild(newEndByteInput, endByteInput);
    newEndByteInput.addEventListener('input', function() {
      calculateByteValues(null, prefix, index);
    });
  }
  
  // Update Data Type handler
  const dataTypeSelect = row.querySelector(`select[name="dataType_${prefix}[]"]`);
  if (dataTypeSelect) {
    dataTypeSelect.setAttribute('onchange', `calculateByteValues(null, '${prefix}', ${index})`);
    const newDataTypeSelect = dataTypeSelect.cloneNode(true);
    dataTypeSelect.parentNode.replaceChild(newDataTypeSelect, dataTypeSelect);
    newDataTypeSelect.addEventListener('change', function() {
      calculateByteValues(null, prefix, index);
    });
  }
  
  // Update Remove button
  const removeBtn = row.querySelector('.remove-btn');
  if (removeBtn) {
    removeBtn.setAttribute('onclick', `removeRow(this, '${prefix}')`);
  }
  
  // Update Add Row Here button
  const addRowBtn = row.querySelector('.add-row-btn');
  if (addRowBtn) {
    addRowBtn.setAttribute('onclick', `addRowAtPosition(this, '${prefix}')`);
  }
}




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

// Validation functions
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
  
  // Show error message if validation fails
  const errorElement = document.getElementById(`step${step}-error`);
  if (errorElement) {
    if (!isValid) {
      errorElement.textContent = 'Please fill all required fields correctly.';
      errorElement.style.display = 'block';
      // Scroll to error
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
  
  // Show all errors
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

function validateStep2() {
  let isValid = true;
  const errors = [];
  
  const requiredFields = [
    { id: 'cmd_data_flow_direction', name: 'Data Flow Direction' },
    { id: 'cmd_frametype', name: 'Frame Type' },
    { id: 'cmd_framesizeinbytes', name: 'Frame size in bytes' },
    { id: 'cmd_noofrows', name: 'No of rows' }
  ];
  
  for (let field of requiredFields) {
    const element = document.getElementById(field.id);
    if (!element.value.trim()) {
      errors.push(`${field.name} is required`);
      element.classList.add('error');
    } else {
      element.classList.remove('error');
    }
  }
  
  // Show all errors
  if (errors.length > 0) {
    const errorElement = document.getElementById('step2-error');
    if (errorElement) {
      errorElement.innerHTML = errors.map(err => `<div>• ${err}</div>`).join('');
      errorElement.style.display = 'block';
    }
    isValid = false;
  }
  
  return isValid;
}

function validateStep3() {
  let isValid = true;
  const errors = [];
  
  const requiredFields = [
    { id: 'resp_data_flow_direction', name: 'Data Flow Direction' },
    { id: 'resp_frametype', name: 'Frame Type' },
    { id: 'resp_framesizeinbytes', name: 'Frame size in bytes' },
    { id: 'resp_noofrows', name: 'No of rows' }
  ];
  
  for (let field of requiredFields) {
    const element = document.getElementById(field.id);
    if (!element.value.trim()) {
      errors.push(`${field.name} is required`);
      element.classList.add('error');
    } else {
      element.classList.remove('error');
    }
  }
  
  // Show all errors
  if (errors.length > 0) {
    const errorElement = document.getElementById('step3-error');
    if (errorElement) {
      errorElement.innerHTML = errors.map(err => `<div>• ${err}</div>`).join('');
      errorElement.style.display = 'block';
    }
    isValid = false;
  }
  
  return isValid;
}

function validateStep4() {
  let isValid = true;
  const errors = [];
  
  const requiredFields = [
    { id: 'error_data_flow_direction', name: 'Data Flow Direction' },
    { id: 'error_frametype', name: 'Frame Type' },
    { id: 'error_framesizeinbytes', name: 'Frame size in bytes' },
    { id: 'error_noofrows', name: 'No of rows' }
  ];
  
  for (let field of requiredFields) {
    const element = document.getElementById(field.id);
    if (!element.value.trim()) {
      errors.push(`${field.name} is required`);
      element.classList.add('error');
    } else {
      element.classList.remove('error');
    }
  }
  
  // Show all errors
  if (errors.length > 0) {
    const errorElement = document.getElementById('step4-error');
    if (errorElement) {
      errorElement.innerHTML = errors.map(err => `<div>• ${err}</div>`).join('');
      errorElement.style.display = 'block';
    }
    isValid = false;
  }
  
  return isValid;
}

// Parameter Name Synchronization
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
  });

  // Also sync on page load (if main input already has value)
  const initialValue = mainInput.value;
  if (initialValue) {
    targetIDs.forEach(id => {
      const input = document.getElementById(id);
      if (input) input.value = initialValue;
    });
  }
}

// Convenience function to allow direct call from oninput attribute
function syncParameterNameToAll(value) {
  const targetIDs = ["com_parametername", "resp_parametername", "error_parametername"];
  targetIDs.forEach(id => {
    const input = document.getElementById(id);
    if (input) input.value = value;
  });
}

// Existing functions from your code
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
</script>
</body>
</html>