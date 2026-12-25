<?php 
//$node_ids = ['FFFFFFFFFFFFFFFF7EC2000000005200']; 
?>
<!DOCTYPE html>
<html>
<head>
<title>Label Designer</title>

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
  font-family: 'Segoe UI', sans-serif;
  background: linear-gradient(135deg, #e3f2fd, #ffffff);
  margin: 0;
}

.container {
  display: flex;
  width: 100%;
  height: calc(100vh - 50px); /* Full screen minus navbar */
}

.left-panel {
  width: 90px;
  background: black;
  padding-top: 25px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 25px;
}

.right-panel {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
   
}

h3 { color: #0d47a1; text-align: center; }

button, select {
  margin-bottom: 15px;
  display: inline;
  border-radius: 5px;
  border: 1px solid #ccc;
  font-size: 10px;
  cursor: pointer;
}

#nodeSelect, #frameType, #inchSize { width: 100px; height: 30px; }

button {
  background-color: #2196F3;
  color: white;
  border: none;
  height: 30px;
}

button:disabled {
  background-color: #ccc;
  cursor: not-allowed;
}

/* Modal */
.modal {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0; top: 0;
  width: 100%; height: 100%;
  overflow: auto;
  background-color: rgba(0,0,0,0.5);
}

.modal-content {
  background-color: #f9f9f9;
  margin: 10% auto;
  padding: 20px;
  border-radius: 8px;
  border: 1px solid #ddd;
  width: 50%;
  position: relative;
  box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.close {
  position: absolute;
  top: 10px; right: 15px;
  font-size: 28px;
  font-weight: bold;
  cursor: pointer;
}
.close:hover { color: red; }

.preview-container-outer {
  width: 60%;
  max-width: 450px;
  aspect-ratio: 1 / 1;
  background-color: rgba(0,0,0,0.5);
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
}



.preview-container {
    position: relative;   /* 🔥 REQUIRED */
    width: 250px;
    height: 250px;
    border-radius: 6px;
}

#imagePreview {
 max-width: 100%;
  max-height: 100%;
  display: none;
  transition: transform 0.4s ease;
  margin-top: 0 !important;

}


.button-group {
  margin-top: 20px;
  display: flex;
  justify-content: center;
  gap: 15px;
}

/* Navbar */
.navbar {
  width: 100%;
  height: 50px;
  background-color: black;
  display: flex;
  align-items: center;
  justify-content: flex-start;
  padding-left: 20px;
  box-sizing: border-box;
  color: white;
  position: sticky;
  top: 0;
  z-index: 100;
  box-shadow: 0 4px 20px rgba(0, 123, 255, 0.8);
}

.icon-only-button {
  background: none;
  border: none;
  color: white;
  cursor: pointer;
  margin-left: -5px;
  font-size: 10px;
}

.icon-only-button i {
  font-size: 24px;
  margin-bottom: 5px;
}





.icon-upload-label {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  margin-left: -23px;
  background: none;
  border: none;
  color: white;
  font-size: 14px;
  width: 100px;
  height: 60px;
  margin-bottom: 15px;
}

.icon-upload-label i {
  font-size: 24px;
  margin-bottom: 6px;
}

.icon-upload-label span {
  margin-left: 12px;   /* TEXT shift right */
}







.icon-dropdown-wrapper {
  position: relative;
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  cursor: pointer;
  width: 60px;
  margin-bottom: 15px;
  margin-left: -15px;
  
}

.icon-dropdown-wrapper select {
 position: absolute;
  top: 0;
  left:0;
  width: 100%;
  height: 100%;
  opacity: 0;          /* 🔴 CHANGE ONLY THIS */
  cursor: pointer;
  

    }


.icon-dropdown-wrapper .dropdown-icon {
  font-size: 20px;
  color: white;
}


.icon-dropdown-wrapper .dropdown-text {
        background-color: black;
    color: white;
    text-align: left;
     padding:8px 12px;

      border-radius: 4px;
    line-height: 24px;
    white-space: nowrap;
    overflow: hidden;
    pointer-events: none;
   font-size:12px;
  pointer-events:none
 
    
}
#nodeSelect option {
  background-color: white; /* Your desired background color */
  color: black;           /* Your desired text color */
  padding: 10px;            /* Note: padding often won't show in many browsers */
 marging:20px;
}

/* Optional: Style the first placeholder option differently */
#nodeSelect option[value=""] {
  color: blue;
 
}
/* Size info display */
.size-info {
  background-color: #f0f8ff;
  padding: 5px 10px;
  border-radius: 5px;
  margin: 5px 0;
  font-size: 10px;
  color: #0d47a1;
  border-left: 3px solid #2196F3;
  display: none;
}

.size-info.show {
  display: block;
}

/* Dimension display */
.dimension-display {
  font-size: 11px;
  color: white;
  background: rgba(0, 0, 0, 0.6);
  padding: 3px 8px;
  border-radius: 4px;
  margin-top: 5px;
}

/* Clear image button styling */
#clearImageBtn {
  background-color: #ff4444;
  margin-top: 5px;
}

#clearImageBtn:hover {
  background-color: #cc0000;
}

/* Clear image button in left panel */
.clear-image-btn {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  margin-left: -20px;
  background: none;
  border: none;
  color: white;
  font-size: 10px;
  width: 100px;
  height: 60px;
  margin-bottom: 15px;
}

.clear-image-btn i {
  font-size: 24px;
  margin-bottom: 5px;
}
img, canvas {
    image-rendering: pixelated;
    image-rendering: crisp-edges;
}
canvas {
  width: 100%; /* This stretches the canvas */
  height: auto;
}
.img-container {
        width: 100%;
        max-height: 500px;
        margin-top: 20px;
    }
#rightSideOutput {
    word-break: break-all; /* Prevents long IDs from flowing off the screen */
    padding: 15px;
    background-color: #f8f9fa;
    border-radius: 5px;
    min-height: 50px;
   color:red;
margin:50px;
}
.selected-node-value {
  margin-left: 400px;
  font-weight: 600;
  color: red;
  max-width: 350px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
 position:absolute;
top:130px;
  
}
.selected-node-wrapper {
  margin-left: 200px;
  display: inline;
  flex-direction: column;
  position:absolute;
top:80px;
flex-direction: row; 
}

.selected-node-heading {
  font-weight: 200px;
  color:black;
flex-direction: row;
display:flex;
}

.status-online {
    color: green;
    font-weight: 600;
}

.status-offline {
    color: red;
    font-weight: 600;
}


.node-badge {
    position: absolute;
    top: 20px;
    left: 50%;
    transform: translateX(-50%);
    padding: 8px 14px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 14px;
    background: #f1f1f1;
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    display: flex;
    gap: 8px;
    align-items: center;
}

.node-badge .online {
    color: #0a9b1f;
}

.node-badge .offline {
    color: #d11a1a;
}

/* Selected Node Display */
.selected-node-display {
    position: fixed;
    top: 60px;
    right: 20px;
    background: #f8f9fa;
    padding: 12px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    font-size: 16px;
    z-index: 90;
    border: 2px solid #0d47a1;
    min-width: 300px;
    max-width: 500px;
    word-wrap: break-word;
    word-break: break-all;
    white-space: normal;
    font-family: 'Courier New', monospace;
}

.selected-node-display .label {
    color: #0d47a1;
    margin-right: 10px;
    font-weight: 600;
    font-size: 14px;
    display: block;
    margin-bottom: 5px;
}

.selected-node-display .value {
    color: #d11a1a;
    font-weight: 700;
    font-size: 18px;
    display: block;
    background: #fff;
    padding: 8px 12px;
    border-radius: 4px;
    border: 1px solid #e0e0e0;
    overflow-x: auto;
    white-space: nowrap;
    max-height: 100px;
    overflow-y: auto;
}

/* Status indicator */
.selected-node-display .status {
    font-size: 12px;
    margin-top: 5px;
    padding: 3px 8px;
    border-radius: 12px;
    display: inline-block;
    font-weight: 600;
}

.selected-node-display .status.online {
    background: rgba(76, 175, 80, 0.1);
    color: #0a9b1f;
    border: 1px solid rgba(76, 175, 80, 0.3);
}

.selected-node-display .status.offline {
    background: rgba(244, 67, 54, 0.1);
    color: #d11a1a;
    border: 1px solid rgba(244, 67, 54, 0.3);
}

/* Make it more prominent on hover */
.selected-node-display:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.2);
    transition: all 0.3s ease;
}

/* Button container */
.buttons-container {
    margin-top: 30px;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    max-width: 600px;
}

.action-button {
    padding: 10px 20px;
    font-size: 14px;
    font-weight: 600;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
    min-width: 140px;
}

.action-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

#saveBtn {
    background-color: #28a745;
    color: white;
    border: none;
}

#saveBtn:disabled {
    background-color: #6c757d;
    cursor: not-allowed;
}

#validateBtn {
    background-color: #17a2b8;
    color: white;
    border: none;
}

#resetBtn {
    background-color: #ffc107;
    color: #212529;
    border: none;
}

#applyBtn {
    background-color: #007bff;
    color: white;
    border: none;
}

#downloadBtn {
    background-color: #6f42c1;
    color: white;
    border: none;
}

#previewBtn {
    background-color: #20c997;
    color: white;
    border: none;
}

.color-buttons {
    display: flex;
    gap: 5px;
    margin-top: 10px;
}

.color-btn {
    padding: 5px 10px;
    font-size: 12px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    color: white;
    font-weight: 600;
}

#btnConvertWhite {
    background-color: #ffffff;
    color: #000;
    border: 1px solid #ccc;
}

#btnConvertRed {
    background-color: #dc3545;
}

#btnConvertYellow {
    background-color: #ffc107;
    color: #000;
}

#btnConvertBlack {
    background-color: #000000;
}

/* Status message */
.status-message {
    position: fixed;
    top: 140px;
    right: 20px;
    background: #fff3cd;
    padding: 10px 15px;
    border-radius: 6px;
    border: 1px solid #ffeaa7;
    font-size: 14px;
    color: #856404;
    z-index: 89;
    min-width: 300px;
    max-width: 500px;
    display: none;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.status-message.online {
    background: #d4edda;
    border-color: #c3e6cb;
    color: #155724;
}

.status-message.offline {
    background: #f8d7da;
    border-color: #f5c6cb;
    color: #721c24;
}

.status-message i {
    margin-right: 8px;
}

/* Refresh button in navbar */
.refresh-button {
    position: absolute;
    right: 20px;
    top: 10px;
    background: #6c757d;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    transition: all 0.3s ease;
}

.refresh-button:hover {
    background: #5a6268;
    transform: scale(1.05);
}

.refresh-button:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
}

.refresh-button i {
    font-size: 16px;
}

/* Optional: Add a light background so you can see the container boundaries */
        
</style>
</head>

<body>


<!-- ✅ Selected Node Badge -->
    <div id="nodeBadge" class="node-badge" style="display:none;">
        <span id="nodeIdText"></span>
        <span id="nodeStatusText"></span>
    </div>

<!-- Navbar -->
<nav class="navbar">
    <span style="font-weight:bold; margin-right:-20px;">Label Designer</span>
    <button id="refreshPageBtn" class="refresh-button" title="Refresh page to update node status">
        <i class="bi bi-arrow-clockwise"></i>
        Refresh Status
    </button>
</nav>

<div id="selectedNodeDisplay" class="selected-node-display">
    <span class="label">SELECTED NODE:</span>
    <span id="selectedNodeValue" class="value">No node selected</span>
    <span id="selectedNodeStatus" class="status"></span>
</div>

<!-- Status Message Display -->
<div id="statusMessage" class="status-message">
    <i class="bi bi-info-circle"></i>
    <span id="statusMessageText">Select a node to proceed</span>
</div>

   <div class="container">
  <!-- LEFT PANEL -->
  <div class="left-panel">
    <button id="openProductModal" class="icon-only-button" 
        style="display:flex; flex-direction:column; align-items:center; justify-content:center;">
      <i class="bi bi-box"></i>
      <span style="font-size:12px;">View Product Info</span>
    </button>

<div id="productModal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h4 style="margin-bottom:10px; font-weight:bold;">Product Information</h4>
    <p><strong>Model Name:</strong> <?= htmlspecialchars($modelname ?? '') ?></p>
    <p><strong>Model No:</strong> <?= htmlspecialchars($modelno ?? '') ?></p>
    <p><strong>Product Name:</strong> <?= htmlspecialchars($category ?? '') ?></p>
  </div>
</div>

<div class="icon-dropdown-wrapper">
    <i class="bi bi-menu-up dropdown-icon"></i>
    <div class="dropdown-text">Select Node</div>

    <select id="nodeSelect" required>
        <option value="">Select Node</option>

        <?php foreach ($displayNodes as $node): ?>
            <option 
                value="<?= htmlspecialchars($node['node_id']) ?>"
                data-status="<?= strtolower($node['status']) ?>"
            >
                <?= htmlspecialchars($node['name']) ?> (<?= strtoupper($node['status']) ?>)
         </option>
        <?php endforeach; ?>
    </select>
</div>




    
    <!-- Size Requirements Info -->
    <div id="sizeInfo" class="size-info">
      <div><strong>Required Size:</strong></div>
      <div id="sizeText">-</div>
    </div>








    <!-- Inch Size Selection -->
    <div class="icon-dropdown-wrapper">
      <i class="bi bi-rulers dropdown-icon"></i>
      <div class="dropdown-text">Select Size</div>
          <select id="inchSize">
        <option value="">Select Size</option>
        <option value="2.1">2.1 inch</option>
        <option value="2.9">2.9 inch</option>
        <option value="4.2">4.2 inch</option>
      </select>

    </div>


    <label for="imageUpload" class="icon-upload-label">
      <i class="bi bi-image"></i>
      <span style="font-size:12px"> Upload Image</span>
    </label>
    <input type="file" id="imageUpload" accept="image/*" style="display:none;">

    <!-- Clear Image Button -->
    <button type="button" id="clearImageBtn" class="clear-image-btn" style="display:none;">
      <i class="bi bi-trash"></i>
      <span style="font-size:10px">Clear Image</span>
    </button>

    <div class="icon-dropdown-wrapper">
      <i class="bi bi-menu-up dropdown-icon"></i>
      <div class="dropdown-text">Frame Type</div>
      <select id="frameType">
        <option value="">Frame Type</option>
        <option value="Vertical">Vertical</option>
        <option value="Horizontal">Horizontal</option>
        <option value="Rotate">Rotate</option>
      </select>
    </div>
   
      </div>



  <!-- RIGHT PANEL -->
  <div class="right-panel">
  

    <div class="preview-container-outer">

    <div class="preview-container">
        <img id="imagePreview" style="border:2px solid black; margin-left:-250px;" src="#" alt="Preview">
    </div>

    <!-- dimension info -->
    <div style="margin-right:-570px; margin-bottom:350px;">
        <div style="font-size:10px; color:white;">
            Width: <span id="imageWidth">0</span> px
        </div>
        <div style="font-size:10px; color:white;">
            Height: <span id="imageHeight">0</span> px
        </div>
        <div id="requiredDimensions" class="dimension-display" style="display:none;">
            Required: <span id="requiredSizeText">-</span>
        </div>
    </div>

</div>

<!-- ADDED MISSING BUTTONS HERE -->
<div class="buttons-container">
    <!-- Color Conversion Buttons -->
    <!--div class="color-buttons">
        <button id="btnConvertWhite" class="color-btn">Convert to White</button>
        <button id="btnConvertRed" class="color-btn">Convert to Red</button>
        <button id="btnConvertYellow" class="color-btn">Convert to Yellow</button>
        <button id="btnConvertBlack" class="color-btn">Convert to Black</button>
    </div-->
    
    <!-- Main Action Buttons -->
    <button id="validateBtn" class="action-button">Validate Colors</button>
    <button id="resetBtn" class="action-button">Reset Image</button>
    <button id="applyBtn" class="action-button">Apply Changes</button>
    <button id="downloadBtn" class="action-button">Download Image</button>
    <button id="previewBtn" class="action-button">Preview Original</button>
    <button id="saveBtn" class="action-button" disabled>Send Image</button>
</div>

</div>




<div id="colorMismatchModal" 
     style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000;">
    
    <div id="modalContent" 
         style="background:white; 
                margin: 5% auto; 
                padding:25px; 
                border-radius:8px; 
                width:400px; 
                max-height:80vh;
                overflow-y:auto;
                box-shadow:0 4px 12px rgba(0,0,0,0.15);">
        
        <h3>❌ Invalid Colors Found</h3>
        <p>Map each illegal color found to an allowed color:</p>
        
        <div id="mismatchedColorContainer" 
             style="margin-top:15px; padding-top:10px; border-top:1px solid #eee;">
            </div>
        
        <div style="margin-top:25px; display:flex; justify-content:space-between;">
            <button onclick="document.getElementById('colorMismatchModal').style.display='none'" 
                    style="padding:10px 15px; background:#ccc; color:#333; border:none; border-radius:4px; cursor:pointer;">
                Cancel
            </button>
            <button id="proceedColorMappingBtn" disabled
                    style="padding:10px 15px; background:#28a745; color:white; border:none; border-radius:4px; cursor:pointer;">
                Proceed with Mapping
            </button>
        </div>
    </div>
</div>
<div id="saveSummary" style="display:none; margin-top: 15px; padding: 10px; border: 1px solid #ccc; background: #f9f9f9; color: #333;">
    <h4 style="margin-top:0">Saved Data Details:</h4>
    <div id="summaryContent"></div>
</div>

<input type="hidden" id="hiddenFrameType" name="hiddenFrameType" value="">
 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// =========================================================================
// 1. GLOBAL VARIABLE DECLARATIONS
// =========================================================================
let uploadedImage = null; 
let originalImageData = null;
let lastDetectedColorRGBs = {};
let isImageValid = false;
let selectedInchSize = null;
let lastValidatedSrc = "";
let originalImageSource = null;
let originalCanvas = null;
let uploadedImageObject = null; 
let currentRotation = 0;
let isVertical = false;
let isHorizontal = false;
let cropper = null;
let uploadedFileName = "cropped_image.png";
let finalFrameSelection = "";
let persistentFrameSelection = "";
let currentSelectedNodeStatus = ""; // Track current node status
let isSendingImage = false; // Track if image is being sent

const COLOR_TOLERANCE = 100;

const TARGET_COLORS = {
    "White": [255, 255, 255],
    "Yellow": [255, 255, 0],
    "Black": [0, 0, 0],
    "Red": [255, 0, 0],
};

const LIGHT_INVALID_COLORS = {
    "Light Gray": [230, 240, 240], "Pale Pink": [255, 223, 230],
    "Light Cyan": [224, 255, 255], "Light Orange": [255, 220, 190],
    "Light Teal": [150, 200, 200], "blue":[135,206,235],
};

const DARK_INVALID_COLORS = {
    "Dark Gray": [105, 105, 105], "Dark Purple": [150, 0, 199],
    "Dark Teal": [48, 117, 117], "Dark Blue": [0, 0, 139],
    "Brown": [165, 42, 42],"orange":[255,165,0],
};

const ALL_NAMED_COLORS = {
    ...TARGET_COLORS, ...LIGHT_INVALID_COLORS, ...DARK_INVALID_COLORS,
    "Unknown Color": [0,0,0]
};

const sizeRequirements = {
    "2.1": { width: 250, height: 500, text: "250 × 500 px" },
    "2.9": { width: 250, height: 592, text: "250 × 592 px" },
    "4.2": { width: 800, height: 600, text: "800 × 600 px" }
};

//
// Modal
$("#openProductModal").click(() => $("#productModal").fadeIn());
$(".close").click(() => $("#productModal").fadeOut());
$(window).click(e => { if($(e.target).is("#productModal")) $("#productModal").fadeOut(); });
// =========================================================================
// 2. CORE HELPER FUNCTIONS (HSV ENGINE)
// =========================================================================

// NEW: RGB to HSV helper
function rgbToHsv(r, g, b) {
    r /= 255; g /= 255; b /= 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b);
    const delta = max - min;
    let h = 0;
    if (delta !== 0) {
        if (max === r) h = 60 * (((g - b) / delta) % 6);
        else if (max === g) h = 60 * (((b - r) / delta) + 2);
        else h = 60 * (((r - g) / delta) + 4);
    }
    if (h < 0) h += 360;
    const s = (max === 0) ? 0 : (delta / max);
    const v = max;
    return [h, s, v];
}

// Updated to use HSV logic for better accuracy
function getClosestColorInfo(r, g, b) {
    const [h, s, v] = rgbToHsv(r, g, b);
    let name = "Unknown Color";

    // Black/White Detection
    if (v < 0.15) name = "Black";
    else if (s < 0.15 && v > 0.85) name = "White";
    // Yellow Detection (Hue 45-65)
    else if (h >= 45 && h <= 65 && s > 0.4) name = "Yellow";
    // Red Detection (Hue 0-10 or 350-360)
    else if (h <= 10 || h >= 350) name = "Red";
    // Brown/Orange Detection (Hue 11-44)
    else if (h > 10 && h < 45) {
        name = (v < 0.7) ? "Brown" : "orange";
    }
    // Blue Detection
    else if (h >= 180 && h <= 240) name = "blue";
    // Fallback for others
    else if (s < 0.2) name = "Light Gray";

    return { [name]: [r, g, b] };
}

function colorDistance(r1, g1, b1, r2, g2, b2) {
    return Math.sqrt((r1 - r2)**2 + (g1 - g2)**2 + (b1 - b2)**2);
}

function isAllowedColor(r, g, b) {
    // Check if the HSV-identified color is in our target list
    const info = getClosestColorInfo(r, g, b);
    const name = Object.keys(info)[0];
    return TARGET_COLORS.hasOwnProperty(name);
}

function checkSizeAgainstRequirement() {
    const preview = document.getElementById('imagePreview');
    if (!selectedInchSize || !preview.src) return false;
    const req = sizeRequirements[selectedInchSize];
    if (preview.naturalWidth !== req.width || preview.naturalHeight !== req.height) {
        
        alert(`ℹ️ Size must be ${req.text}. Got ${preview.naturalWidth}x${preview.naturalHeight}`);

        return false;
    }
    return true;
}

// Function to update save button based on node status
function updateSaveButtonStatus(status) {
    const saveBtn = document.getElementById('saveBtn');
    const statusMessage = document.getElementById('statusMessage');
    const statusMessageText = document.getElementById('statusMessageText');
    
    if (saveBtn && statusMessage && statusMessageText) {
        if (status === 'online') {
            // Node is online - enable save button
            saveBtn.disabled = false;
            saveBtn.style.backgroundColor = '#28a745';
            saveBtn.title = "Send Image (Node is Online)";
            
            // Show success message
            statusMessage.className = 'status-message online';
            statusMessage.style.display = 'block';
            statusMessageText.innerHTML = '<i class="bi bi-check-circle"></i> Node is ONLINE. You can send the image.';
            
            // Hide message after 5 seconds
            setTimeout(() => {
                statusMessage.style.display = 'none';
            }, 5000);
            
        } else if (status === 'offline') {
            // Node is offline - disable save button
            saveBtn.disabled = true;
            saveBtn.style.backgroundColor = '#6c757d';
            saveBtn.title = "Cannot send: Node is offline";
            
            // Show error message
            //statusMessage.className = 'status-message offline';
           // statusMessage.style.display = 'block';
           // statusMessageText.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Node is OFFLINE. Cannot send image. Please select an online node.';
            
        } else {
            // No node selected or invalid status
            saveBtn.disabled = true;
            saveBtn.style.backgroundColor = '#6c757d';
            saveBtn.title = "Please select a node first";
            
            statusMessage.className = 'status-message';
            statusMessage.style.display = 'block';
            statusMessageText.innerHTML = '<i class="bi bi-info-circle"></i> Please select a node to proceed';
        }
    }
}

// =========================================================================
// 3. MANUAL REFRESH FUNCTIONS
// =========================================================================

function refreshPage() {
    // Don't refresh if we're in the middle of sending an image
    if (isSendingImage) {
        alert("⚠️ Cannot refresh while sending image. Please wait for the operation to complete.");
        return;
    }
    
    // Don't refresh if modal is open
    if (document.getElementById('colorMismatchModal').style.display === 'block' ||
        document.getElementById('productModal').style.display === 'block') {
        alert("⚠️ Cannot refresh while modal is open. Please close the modal first.");
        return;
    }
    
    // Don't refresh if image is being uploaded/processed
    if (document.getElementById('imageUpload').files.length > 0 && !isImageValid) {
        if (!confirm("⚠️ Image processing is in progress. Refreshing will lose unsaved changes. Continue?")) {
            return;
        }
    }
    
    // Save current selections to localStorage to restore after refresh
    const currentState = {
        nodeSelect: document.getElementById('nodeSelect').value,
        inchSize: selectedInchSize,
        frameType: document.getElementById('frameType').value
    };
    
    localStorage.setItem('labelDesignerState', JSON.stringify(currentState));
    
    // Show loading state on refresh button
    const refreshBtn = document.getElementById('refreshPageBtn');
    if (refreshBtn) {
        refreshBtn.disabled = true;
        refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refreshing...';
    }
    
    // Refresh the page after a short delay to show the loading state
    setTimeout(() => {
        window.location.reload();
    }, 500);
}

function restoreStateAfterRefresh() {
    const savedState = localStorage.getItem('labelDesignerState');
    if (savedState) {
        try {
            const state = JSON.parse(savedState);
            
            // Restore node selection
            if (state.nodeSelect) {
                const nodeSelect = document.getElementById('nodeSelect');
                nodeSelect.value = state.nodeSelect;
                if (state.nodeSelect) {
                    // Trigger change event to update UI
                    const event = new Event('change');
                    nodeSelect.dispatchEvent(event);
                }
            }
            
            // Restore inch size
            if (state.inchSize) {
                const inchSize = document.getElementById('inchSize');
                inchSize.value = state.inchSize;
                selectedInchSize = state.inchSize;
                if (state.inchSize) {
                    const event = new Event('change');
                    inchSize.dispatchEvent(event);
                }
            }
            
            // Restore frame type
            if (state.frameType) {
                document.getElementById('frameType').value = state.frameType;
                persistentFrameSelection = state.frameType;
            }
            
            // Clear the saved state
            localStorage.removeItem('labelDesignerState');
            
        } catch (e) {
            console.error("Error restoring state:", e);
        }
    }
}

// =========================================================================
// 4. IMAGE PROCESSING FUNCTIONS
// =========================================================================

function applyColorMapping(mappings, colorDefinitions) {
    const preview = document.getElementById('imagePreview');
    if (!preview || !preview.src) return;

    const canvas = document.createElement('canvas');
    canvas.width = preview.naturalWidth;
    canvas.height = preview.naturalHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(preview, 0, 0);

    let imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    let data = imageData.data;

    for (let i = 0; i < data.length; i += 4) {
        if (data[i + 3] < 50) continue; 

        const r = data[i];
        const g = data[i + 1];
        const b = data[i + 2];

        // Identify the pixel's color name using the new HSV engine
        const info = getClosestColorInfo(r, g, b);
        const detectedColorName = Object.keys(info)[0];

        if (detectedColorName && mappings[detectedColorName]) {
            const targetColorKey = mappings[detectedColorName];
            const targetRGB = TARGET_COLORS[targetColorKey];

            if (targetRGB) {
                data[i]     = targetRGB[0];
                data[i + 1] = targetRGB[1];
                data[i + 2] = targetRGB[2];
                data[i + 3] = 255;
            }
        }
    }

    ctx.putImageData(imageData, 0, 0);
    preview.src = canvas.toDataURL('image/png');
    isImageValid = true;
    lastValidatedSrc = preview.src;
    
    // Only enable save button if node is online
    updateSaveButtonStatus(currentSelectedNodeStatus);
}

function convertImageToSingleColor(colorName) {
    const preview = document.getElementById('imagePreview');
    if (!preview.src) return;
    const target = TARGET_COLORS[colorName];
    const canvas = document.createElement('canvas');
    canvas.width = preview.naturalWidth; canvas.height = preview.naturalHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(preview, 0, 0);
    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const data = imageData.data;
    for (let i = 0; i < data.length; i += 4) {
        if (data[i+3] > 0) {
            data[i] = target[0]; data[i+1] = target[1]; data[i+2] = target[2]; data[i+3] = 255;
        }
    }
    ctx.putImageData(imageData, 0, 0);
    preview.src = canvas.toDataURL();
    isImageValid = true;
    
    // Only enable save button if node is online
    updateSaveButtonStatus(currentSelectedNodeStatus);
}



function showMappingModal(colorList, container, modal, proceedBtn) {
    container.innerHTML = '';
    let dropdowns = [];
    colorList.forEach(name => {
        const div = document.createElement('div');
        div.style.marginBottom = "10px";
        div.innerHTML = `Map <b>${name}</b>: <select data-name="${name}">
            <option value="">-- No Change --</option>
            ${Object.keys(TARGET_COLORS).map(c => `<option value="${c}">${c}</option>`).join('')}
        </select>`;
        container.appendChild(div);
        dropdowns.push(div.querySelector('select'));
    });

    const checkStatus = () => { 
        if(proceedBtn) proceedBtn.disabled = !dropdowns.some(s => s.value !== ""); 
    };
    dropdowns.forEach(s => s.addEventListener('change', checkStatus));
    checkStatus();

    if(proceedBtn) {
        proceedBtn.onclick = () => {
            const mappings = {};
            dropdowns.forEach(s => { if(s.value) mappings[s.dataset.name] = s.value; });
            applyColorMapping(mappings, lastDetectedColorRGBs);
            isImageValid = true; // Ensure this is true
            updateSaveButtonStatus(currentSelectedNodeStatus);
            modal.style.display = 'none';
        };
    }
    modal.style.display = 'block';
}

// =========================================================================
// 5. EVENT INITIALIZATION
// =========================================================================
document.addEventListener('DOMContentLoaded', function() {
    const imageUpload = document.getElementById('imageUpload');
    const imagePreview = document.getElementById('imagePreview');
    const resetBtn = document.getElementById('resetBtn');
    const applyBtn = document.getElementById('applyBtn');
    const inchSize = document.getElementById('inchSize');
    const validateBtn = document.getElementById('validateBtn');
    const saveBtn = document.getElementById('saveBtn');
    const downloadBtn = document.getElementById('downloadBtn');
    const previewBtn = document.getElementById('previewBtn');
    const requiredDimensions = document.getElementById('requiredDimensions');
    const requiredSizeText = document.getElementById('requiredSizeText');
    const clearImageBtn = document.getElementById('clearImageBtn');
    const frameType = document.getElementById('frameType');
    const nodeSelect = document.getElementById('nodeSelect');
    const dropdownText = document.querySelector('.dropdown-text');
    const uploadArea = document.getElementById('uploadArea');
    const selectedNodeDisplay = document.getElementById('selectedNodeDisplay');
    const selectedNodeValue = document.getElementById('selectedNodeValue');
    const selectedNodeStatus = document.getElementById('selectedNodeStatus');
    const refreshPageBtn = document.getElementById('refreshPageBtn');
    
    // Use the variable that "remembered" the choice
    const frameVal = finalFrameSelection;
    const frameText = document.getElementById('frameText');

    // Initialize selected node display
    if (selectedNodeDisplay) {
        selectedNodeDisplay.style.display = 'block';
    }

    // Restore state after page refresh
    restoreStateAfterRefresh();

    // Setup refresh button
    if (refreshPageBtn) {
        refreshPageBtn.addEventListener('click', refreshPage);
    }

    if (inchSize) {
        inchSize.addEventListener('change', (e) => {
            selectedInchSize = e.target.value;
            const req = sizeRequirements[selectedInchSize];
            if (req) {
                if (requiredDimensions) requiredDimensions.style.display = 'block';
                if (requiredSizeText) requiredSizeText.textContent = req.text;
                if (imagePreview.src) checkSizeAgainstRequirement();
            } else {
                if (requiredDimensions) requiredDimensions.style.display = 'none';
                selectedInchSize = null;
            }
        });
    }


   
    if (imageUpload) {
    imageUpload.addEventListener('change', (e) => {
        if (!selectedInchSize) {
            alert("Select size first!");
            e.target.value = "";
            return;
        }

        const file = e.target.files[0];
        if (!file) return;

        if (clearImageBtn) clearImageBtn.style.display = 'inline-block';
        uploadedFileName = file.name;

        const reader = new FileReader();
        reader.onload = (ev) => {
            const img = new Image();
            img.onload = () => {
                originalImageSource = img;
                originalImageData = ev.target.result;
                imagePreview.src = originalImageData;
                imagePreview.style.display = 'block';

                const wEl = document.getElementById('imageWidth');
                const hEl = document.getElementById('imageHeight');
                if (wEl) wEl.textContent = img.naturalWidth;
                if (hEl) hEl.textContent = img.naturalHeight;

                checkSizeAgainstRequirement();
                
                // Final UI Updates
                isImageValid = false; // Reset validity check
                updateSaveButtonStatus(currentSelectedNodeStatus);
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
}


 // 6. Validation Logic (Handles "Save Without Changes")
    // 6. Validation Logic
if(validateBtn) {
        validateBtn.addEventListener('click', () => {
            if (!imagePreview.src) return;
            if (!checkSizeAgainstRequirement()) return;

            const canvas = document.createElement('canvas');
            canvas.width = imagePreview.naturalWidth; 
            canvas.height = imagePreview.naturalHeight;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(imagePreview, 0, 0);
            const data = ctx.getImageData(0, 0, canvas.width, canvas.height).data;

            const invalidNames = new Set();
            const originalRGBs = {};
            
            for (let i = 0; i < data.length; i += 4) {
                if (data[i+3] < 128) continue;
                const info = getClosestColorInfo(data[i], data[i+1], data[i+2]);
                const name = Object.keys(info)[0];
                originalRGBs[name] = info[name];
                
                if (!isAllowedColor(data[i], data[i+1], data[i+2])) {
                    if (!TARGET_COLORS[name]) invalidNames.add(name);
                }
            }

            lastDetectedColorRGBs = originalRGBs;
            const modal = document.getElementById('colorMismatchModal');
            const container = document.getElementById('mismatchedColorContainer');
            const proceedBtn = document.getElementById('proceedColorMappingBtn');

            if (invalidNames.size === 0) {
                if (confirm("✅ All colors are valid! Do you still want to change/map any existing colors?")) {
                    showMappingModal(Object.keys(originalRGBs), container, modal, proceedBtn);
                } else {
                    isImageValid = true;
                    updateSaveButtonStatus(currentSelectedNodeStatus);
                }
            } else {
                showMappingModal(Array.from(invalidNames), container, modal, proceedBtn);
            }
        });
    }

    // Convert Buttons
    ['White', 'Red', 'Yellow', 'Black'].forEach(c => {
        const btn = document.getElementById(`btnConvert${c}`);
        if (btn) btn.onclick = () => convertImageToSingleColor(c);
    });


 
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            if (originalImageData) {
                imagePreview.src = originalImageData;
                isImageValid = false;
                updateSaveButtonStatus(currentSelectedNodeStatus);
            } else {
                alert("No original image found to reset to.");
            }
        });
    }

    if (downloadBtn) {
        downloadBtn.addEventListener('click', function() {
            const preview = document.getElementById('imagePreview');
            if (!preview.src || preview.src === "" || preview.src.includes(window.location.host)) {
                alert("Please upload and validate an image first!");
                return;
            }
            const link = document.createElement('a');
            link.download = 'processed_eink_image.png';
            link.href = preview.src;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    }

    if (previewBtn) {
        previewBtn.addEventListener('mousedown', () => { if (originalImageData) imagePreview.src = originalImageData; });
        previewBtn.addEventListener('mouseup', () => { if (lastValidatedSrc) imagePreview.src = lastValidatedSrc; });
        previewBtn.addEventListener('touchstart', () => { if (originalImageData) imagePreview.src = originalImageData; });
        previewBtn.addEventListener('touchend', () => { if (lastValidatedSrc) imagePreview.src = lastValidatedSrc; });
    }

    if (applyBtn) {
        applyBtn.addEventListener('click', function() {
            alert("Changes Applied to Workspace!");
            const preview = document.getElementById('imagePreview');
            if (preview) {
                lastValidatedSrc = preview.src; 
            }
            applyBtn.disabled = true;
        });
    }

    // 7. Save Button Logic
  if (saveBtn) {
    saveBtn.addEventListener('click', function () {
        // Check if node is online before proceeding
        if (currentSelectedNodeStatus !== 'online') {
            alert("❌ Cannot send: Selected node is offline. Please select an online node.");
            return;
        }
        
        // --- 1. DEFINE ALL VALUES (Preserved) ---
        const nodeEl = document.getElementById('nodeSelect');
        const nodeVal = nodeEl ? nodeEl.value : "";
        const sizeVal = (typeof selectedInchSize !== 'undefined') ? selectedInchSize : "";
        const frameVal = persistentFrameSelection; 
        const fileInput = document.getElementById('imageUpload');
        const hasFile = fileInput && fileInput.files.length > 0;
        const imgPreview = document.getElementById('imagePreview');

        // --- 2. VALIDATION CHECK (Preserved) ---
        let missing = [];
        if (!nodeVal) missing.push("Node Selection");
        if (!sizeVal) missing.push("Size Selection");
        if (!hasFile) missing.push("Image Upload");
        if (!frameVal) missing.push("Frame Type");

        if (missing.length > 0) {
            alert("⚠️ Please complete the following:\n• " + missing.join("\n• "));
            return; 
        }

        // Set sending flag to true to prevent refresh during sending
        isSendingImage = true;
        
        // Disable refresh button while sending
        if (refreshPageBtn) {
            refreshPageBtn.disabled = true;
        }

  // --- 3. UI LOADING STATE (Line in Middle of Image) ---
        saveBtn.disabled = true;
        saveBtn.textContent = "Sending...";

        // Create the loading overlay on top of the image
        const overlay = document.createElement('div');
        overlay.id = "imageLoadingOverlay";
        // Styling to center it over the image
        overlay.style = `
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 0, 0, 0.6);
            padding: 20px;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 100;
        `;
        
        overlay.innerHTML = `
            <span id="overlayText" style="color: white; margin-bottom: 10px; font-family: sans-serif;">Sending Image...</span>
            <div style="width: 150px; height: 4px; background: rgba(255,255,255,0.2); position: relative; overflow: hidden; border-radius: 2px;">
                <div style="width: 60px; height: 100%; background: #ffffff; position: absolute; left: -60px; animation: imageLineMove 1.2s infinite linear;"></div>
            </div>
            <style>
                @keyframes imageLineMove {
                    0% { left: -60px; }
                    100% { left: 150px; }
                }
                #imagePreviewContainer { position: relative; } 
            </style>
        `;
        
        // Append to the image's parent container
        imgPreview.parentElement.appendChild(overlay);

        // --- 4. AJAX SAVE ---
        const formData = new FormData();
        formData.append('imageUpload', fileInput.files[0]);
        formData.append('node_id', nodeVal);
        formData.append('frame', frameVal);
        formData.append('width', imgPreview.naturalWidth);
        formData.append('height', imgPreview.naturalHeight);

       let maxTime = 80; // seconds (1 minute)
let elapsed = 0;

console.log("⏳ Image Upload started. Max wait: 5 minutes");

const consoleTimer = setInterval(() => {
    elapsed++;
    console.log(`⏱ Waiting... ${elapsed}s / ${maxTime}s`);

    if (elapsed >= maxTime) {
        console.warn("⚠️ Max wait reached. Still waiting for server...");
        clearInterval(consoleTimer);
    }
}, 1000);




$.ajax({
    url: "<?php echo get_uri('items/label_controller'); ?>",
    type: "POST",
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",

    success: function (res) {
        clearInterval(consoleTimer); // ✅ stop timer immediately

        console.log(`📥 Response received in ${elapsed}s`);
        console.log("Full Response:", res);

        // 🧠 Image Upload is JSON string → parse it
        let otaResponse = null;

        try {
            otaResponse = JSON.parse(res.ota_body);
        } catch (e) {
            console.error("❌ Image Upload response parse failed", e);
            alert("❌ Invalid Image Upload response");
            
            // Reset sending flag and enable refresh button
            isSendingImage = false;
            if (refreshPageBtn) {
                refreshPageBtn.disabled = false;
            }
            resetUI();
            return;
        }

        // ✅ SUCCESS CASE
        if (otaResponse.success === true && otaResponse.status === "SUCCEEDED") {
            console.log("✅ Image Upload SUCCESS");
            alert("✅ Image Upload completed successfully!");


     clearInterval(consoleTimer); 
     overlay.remove(); 
     saveBtn.disabled = false; 
     saveBtn.textContent = "Send Image";



        } 
        // ❌ FAILURE CASE
        else {

            console.error("❌ Image Upload FAILED");
            alert("❌ Image Upload Failed: " + (otaResponse.details || "Unknown error"));

          clearInterval(consoleTimer); 
       overlay.remove();
      saveBtn.disabled = false;
      saveBtn.textContent = "Send Image";
        }

        // Reset sending flag and enable refresh button
        isSendingImage = false;
        if (refreshPageBtn) {
            refreshPageBtn.disabled = false;
        }
        resetUI();
    },

    error: function (xhr, status, error) {
        clearInterval(consoleTimer);

        console.error(`❌ AJAX error after ${elapsed}s`);
        console.error(error);

        alert("❌ Server error occurred");
        
        // Reset sending flag and enable refresh button
        isSendingImage = false;
        if (refreshPageBtn) {
            refreshPageBtn.disabled = false;
        }
        resetUI();
    }
});



    });
}


// Node Select logic (Now safely outside the saveBtn block)

    // Clear Image Function
    function clearImage() {
        const fileInput = document.getElementById('imageUpload');
        const preview = document.getElementById('imagePreview');
        const clearBtn = document.getElementById('clearImageBtn');
        const saveBtn = document.getElementById('saveBtn');

        if (fileInput) fileInput.value = "";
        if (preview) {
            preview.src = ""; 
            preview.style.display = 'none';
        }
        const wEl = document.getElementById('imageWidth');
        const hEl = document.getElementById('imageHeight');
        if (wEl) wEl.textContent = "0";
        if (hEl) hEl.textContent = "0";

        isImageValid = false;
        lastValidatedSrc = "";

        if (clearBtn) clearBtn.style.display = 'none';
        updateSaveButtonStatus(currentSelectedNodeStatus);
        alert("✨ Cleared successfully.");
    }

    const clearBtnEl = document.getElementById('clearImageBtn');
    if (clearBtnEl) {
        clearBtnEl.onclick = clearImage;
    }
 });
 

// NOTE: Ensure your DOMContentLoaded closing symbols (});) are only at the VERY bottom of the file.
// 2. The Transformation Listener
// --- 1. GLOBAL MEMORY ---
// This variable connects your dropdown to your Save button
 

const frameSelector = document.getElementById('frameType');
const preview = document.getElementById('imagePreview');

// --- 2. DROPDOWN LOGIC ---
frameSelector.addEventListener('change', function () {
    const selected = this.value;
    if (!selected || !preview.src) return;

    // Save selection to our global variable so the Save button can see it
    persistentFrameSelection = selected;

    if (selected === 'Vertical') {
        if (currentRotation % 360 !== 0) {
            currentRotation = 0;
            preview.style.transform = `rotate(${currentRotation}deg)`;
        }
    } else if (selected === 'Horizontal') {
        if (currentRotation % 360 !== 90) {
            currentRotation = 90;
            preview.style.transform = `rotate(${currentRotation}deg)`;
        }
    } else if (selected === 'Rotate') {
        currentRotation = (currentRotation + 90) % 360;
        preview.style.transform = `rotate(${currentRotation}deg)`;
        
        // Update memory based on new rotation
        persistentFrameSelection = (currentRotation % 180 === 0) ? "Vertical" : "Horizontal";
    }

    // --- POPUP FIX: DO NOT RESET this.value here ---
    // If you clear the dropdown, the user might get confused.
    // Keeping the value here ensures everything stays in sync.
});

// Node Select Event Handler
document.getElementById("nodeSelect").addEventListener("change", function () {
    const selectedOption = this.options[this.selectedIndex];
    const nodeId = selectedOption.value;
    const status = selectedOption.getAttribute("data-status");
    
    // Store current node status globally
    currentSelectedNodeStatus = status;

    const badge = document.getElementById("nodeBadge");
    const nodeIdText = document.getElementById("nodeIdText");
    const statusText = document.getElementById("nodeStatusText");

    // Update the selected node display in top right corner
    const selectedNodeValue = document.getElementById('selectedNodeValue');
    const selectedNodeStatus = document.getElementById('selectedNodeStatus');
    
    if (selectedNodeValue) {
        if (nodeId) {
            selectedNodeValue.textContent = nodeId;
            selectedNodeValue.style.color = status === 'online' ? '#0a9b1f' : '#d11a1a';
        } else {
            selectedNodeValue.textContent = 'No node selected';
            selectedNodeValue.style.color = '#666';
        }
    }

    if (selectedNodeStatus) {
        if (status) {
            selectedNodeStatus.textContent = status.toUpperCase();
            selectedNodeStatus.className = `status ${status}`;
            selectedNodeStatus.style.display = 'inline-block';
        } else {
            selectedNodeStatus.textContent = '';
            selectedNodeStatus.style.display = 'none';
        }
    }

    // Update save button status based on node status
    updateSaveButtonStatus(status);

    if (!nodeId) {
        if (badge) badge.style.display = "none";
        return;
    }

    if (nodeIdText) nodeIdText.textContent = nodeId;
    if (statusText) {
        statusText.textContent = `(${status.toUpperCase()})`;
        statusText.className = status === "online" ? "online" : "offline";
    }
    if (badge) badge.style.display = "flex";
});


    //
//
const applyBtn = document.getElementById('applyBtn');
if (applyBtn) {
    applyBtn.addEventListener('click', function() {
        const previewImg = document.getElementById('imagePreview');
        const fileInput = document.getElementById('imageUpload');

        if (cropper && previewImg) {
            const req = sizeRequirements[selectedInchSize];
            
            // 1. Get the cropped pixels at the required size
            const canvas = cropper.getCroppedCanvas({
                width: req.width,
                height: req.height
            });

            if (!canvas) {
                alert("Could not crop image. Please try again.");
                return;
            }

            // 2. Disable buttons during processing to prevent errors
            applyBtn.disabled = true;
            if (typeof saveBtn !== 'undefined') saveBtn.disabled = true;

            // 3. Convert to Blob (This is the critical part for your Save Button)
            canvas.toBlob((blob) => {
                const fileName = (typeof uploadedFileName !== 'undefined' && uploadedFileName) ? uploadedFileName : "image.png";
                const croppedFile = new File([blob], fileName, { type: "image/png" });

                // Update the file input
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(croppedFile);
                fileInput.files = dataTransfer.files;

                // 4. Update the visual display ONLY after blob is ready
                const croppedDataUrl = canvas.toDataURL('image/png');
                
                // Destroy the cropper UI
                cropper.destroy();
                cropper = null;

                previewImg.src = croppedDataUrl;
                previewImg.style.display = 'block';
                
                // Re-enable buttons
                applyBtn.disabled = false;
                if (typeof saveBtn !== 'undefined') saveBtn.disabled = false;

                alert("✅ Applied! Image is now fixed at " + req.width + "x" + req.height);
            }, 'image/png');

        } else {
            alert("No active selection found. Please upload an image and select a size.");
        }
    });
}
//



function resetUI() {
    const saveBtn = document.getElementById('saveBtn');
    if (saveBtn) {
        saveBtn.disabled = false;
        saveBtn.textContent = "Send Image";
        // Re-apply the correct status-based styling
        updateSaveButtonStatus(currentSelectedNodeStatus);
    }

    const overlay = document.getElementById("imageLoadingOverlay");
    if (overlay) overlay.remove();
}


</script>



     </body>
</html> 
