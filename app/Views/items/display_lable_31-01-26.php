<?php 
//$node_ids = ['FFFFFFFFFFFFFFFF7EC2000000005200']; 
?>
<!DOCTYPE html>
<html>
<head>
<title>Label Designer</title>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
  font-family: 'Segoe UI', sans-serif;
  background: linear-gradient(135deg, #e3f2fd, #ffffff);
  margin: 0;
}


/* Rotates content 90 degrees for Vertical labels */
.rotate-content-sideways {
    transform: rotate(-90deg); /* Use 90deg or -90deg based on your preference */
    transform-origin: center;
    white-space: nowrap; /* Prevents text from wrapping during rotation */
    width: auto !important;
}




.container {
  display: flex;
  width: 100%;
  height: calc(100vh - 50px); /* Full screen minus navbar */
}

/* --- PREMIUM FROSTED SIDEBAR --- */
.left-panel {
    width: 100px;
    /* Frosted glass effect */
    background: rgba(255, 255, 255, 0.8) !important; 
    backdrop-filter: blur(12px); 
    
    padding-top: 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    border-right: 1px solid rgba(59, 130, 246, 0.2); /* Subtle blue tinted border */
    height: 100vh;
    position: fixed;
    left: 0;
    top: 60px;
    z-index: 1000;
}

.right-panel {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
   background-color: #f1f5f9 !important; /* Very light cool slate gray */
    background-image: radial-gradient(#cbd5e1 0.5px, transparent 0.5px); /* Subtle high-tech dots */
    background-size: 20px 20px;
    position: relative;
    overflow: hidden;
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

/* --- 1. SET SIZE FOR ALL DROPDOWNS --- */
#nodeSelect, #frameType, #inchSize { 
    width: 100px; 
    height: 30px; 
}

/* --- 2. POSITION THEM ON THE RIGHT SIDE WHEN CLICKED --- */
.icon-dropdown-wrapper select {
    position: fixed !important;
   left :105px;
    width: 350px !important; /* Increased width */
    height: 50px !important; /* Increased height */
    
    /* Make it visible and beautiful */
    opacity: 1 !important;   
    font-size: 18px !important; 
    font-weight: 800 !important;
    color: #1e293b !important;
    background: white !important;
    border: 2px solid #3b82f6 !important;
    border-radius: 12px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important;
    
    z-index: 9999 !important;
    cursor: pointer;
}

/* --- 3. INCREASE FONT OF OPTIONS --- */
#nodeSelect option, #frameType option, #inchSize option {
    font-size: 16px !important;
    font-weight: 600;
    padding: 10px;
}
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
    width: 500px !important;
    height: 500px !important;
    background-color: #ffffff;
    display: flex !important;
    align-items: center;
    justify-content: center;
    border-radius: 24px;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.1) !important;
    margin-bottom: 10px;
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
/* --- PREMIUM FROSTED NAVBAR --- */
.navbar {
    width: 100%;
    height: 60px;
    /* Soft white with a glass-like transparency */
    background: rgba(255, 255, 255, 0.9) !important; 
    backdrop-filter: blur(10px); /* This makes it look like expensive frosted glass */
    
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 25px;
    box-sizing: border-box;
    position: sticky;
    top: 0;
    z-index: 1100;
    
   
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03); 
}

.brand-text {
    font-size: 22px;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 2px;
    
    /* Deep Indigo-Navy text for a premium look */
    color: #1e293b !important;
    
    /* Subtle blue gradient effect on the text itself */
    background: linear-gradient(to right, #1e293b, #3b82f6);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}



/* --- MODERNIZED SIDEBAR (LARGER FONT & COMPACT SPACING) --- */
.icon-only-button, 
.icon-upload-label, 
.icon-dropdown-wrapper {
    position: relative;
    background: transparent;
    border: none;
   color: #334155;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 95px !important; /* Slightly wider to accommodate larger font */
    height: 85px !important; /* Slightly shorter to prevent sidebar scrolling */
    border-radius: 12px;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    margin-bottom: 4px; /* Reduced margin for a tighter professional look */
}

/* Icons */
.icon-only-button i, 
.icon-upload-label i, 
.dropdown-icon {
    font-size: 24px !important; 
    margin-bottom: 6px; /* Tightened gap to icon */
    color: inherit;
}

/* INCREASED FONT SIZE & BOLDNESS */
.icon-only-button span, 
.icon-upload-label span, 
.dropdown-text {
    font-size: 12px !important; /* BOOSTED from 10px */
    font-weight: 800 !important; /* Maintains the 'Fabulous' thickness */
    text-transform: uppercase;
    letter-spacing: 0.6px;
    text-align: center;
    line-height: 1.1; /* Tighter line height for better multi-line stacking */
    width: 100%;
    padding: 0 6px;
    box-sizing: border-box;
    display: block;
    color: inherit;
}

/* Select Box Overlay */
.icon-dropdown-wrapper select {
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 100% !important;
    opacity: 0 !important;
    z-index: 9999 !important;
    cursor: pointer;
}




/* Hover Effect with Navy/Blue Theme */
.icon-only-button:hover, 
.icon-upload-label:hover, 
.icon-dropdown-wrapper:hover {
 background: rgba(59, 130, 246, 0.1) !important;
    color: #3b82f6 !important;
   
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

.selected-node-display {
    position: fixed;
    top: 80px; /* Slightly lower to breathe away from the navbar */
    right: 30px;
    /* Soft white with a glass blur effect */
    background: rgba(255, 255, 255, 0.9) !important;
    backdrop-filter: blur(8px); 
    
    padding: 20px;
    border-radius: 16px; /* Modern rounded corners */
    
    /* Professional Navy/Blue border accent */
    border: 1px solid #e2e8f0 !important;
    border-left: 6px solid #3b82f6 !important; 
    
    /* Subtle deep shadow for a "floating" look */
    box-shadow: 0 15px 35px rgba(15, 23, 42, 0.1) !important;
    
    min-width: 320px;
    max-width: 450px;
    z-index: 2000; /* Ensure it stays above everything */
    
    /* Typography */
    font-family: 'Inter', -apple-system, sans-serif;
    color: #1e293b;
    line-height: 1.5;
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
/* --- COMPACT ACTION AREA --- */
.buttons-container {
    display: grid;
    grid-template-columns: repeat(3, 160px); 
    gap: 8px; /* Tighter gap to save height */
    padding: 15px 28px; /* Reduced vertical padding */
    background: #ffffff;
    border-radius: 18px; 
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    border: 1px solid #e2e8f0;
    margin-top: 10px; /* Pulls the box closer to the image */
}

.action-button {
    height: 34px !important; /* Slimmer buttons to save vertical space */
    font-size: 12px !important; 
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* --- THE COMPACT API ROW --- */
.api-row {
    grid-column: span 3;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px; /* Puts checkbox next to button */
    border-top: 1px solid #f1f5f9;
}

#generateApiBtn {
    background: #6366f1 !important; /* Professional Indigo */
    color: white !important;
    width: 140px; /* Slightly narrower */
    height: 32px !important;
}

.api-checkbox-label {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 10px;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    cursor: pointer;
}
/* --- PROFESSIONAL COLOR PALETTE --- */
#validateBtn { background: #0891b2; color: white; }
#resetBtn   { background: #64748b; color: white; }
#applyBtn   { background: #2563eb; color: white; }
#downloadBtn { background: #7c3aed; color: white; }
#previewBtn  { background: #0f172a; color: white; } /* Dark navy for high contrast */
#saveBtn     { background: #059669; color: white; }

/* Disabled state */
#saveBtn:disabled {
    background: #e2e8f0;
    color: #94a3b8;
    cursor: not-allowed;
    box-shadow: none;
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
    background: #3b82f6 !important; 
    color: white !important;
    border: none !important;
    border-radius: 10px !important; /* Slightly more rounded for the larger size */
    
    /* --- INCREASED SIZE --- */
    padding: 12px 28px !important;   /* Increased from 8px 16px */
    min-width: 180px;               /* Ensures a consistent, prominent width */
    height: 50px;                   /* Defined height for a bold look */
    
    font-weight: 900 !important;    /* Thicker text */
    text-transform: uppercase;
    font-size: 13px !important;     /* Increased from 11px */
    
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    cursor: pointer;
    transition: all 0.2s ease;
    box-shadow: 0 5px 0 #2563eb;    /* Slightly deeper 3D effect */
}

.refresh-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 0 #2563eb;
}

.refresh-button:active {
    transform: translateY(2px);     /* Pushes down when clicked */
    box-shadow: 0 2px 0 #2563eb;
}

.refresh-button i {
    font-size: 20px;                /* Larger icon to match the bigger button */
}




/* --- RESPONSIVENESS FIX --- */
@media (max-width: 768px) {
    /* 1. Move sidebar to the bottom for mobile */
    .left-panel {
        width: 100% !important;
        height: 70px !important;
        bottom: 0 !important;
        top: auto !important;
        flex-direction: row !important;
        justify-content: space-around;
        padding: 0;
        border-right: none;
        border-top: 1px solid rgba(59, 130, 246, 0.2);
    }

    /* 2. Make the preview container fit the screen width */
    .preview-container-outer {
        width: 90vw !important;
        height: 90vw !important;
    }

    /* 3. Stack the action buttons vertically or in 2 columns */
    .buttons-container {
        grid-template-columns: repeat(2, 1fr);
        width: 90%;
        margin-bottom: 80px; /* Space for the bottom sidebar */
    }

    /* 4. Hide or reposition the fixed "Selected Node" box so it doesn't block the image */
    .selected-node-display {
        position: relative !important;
        top: 0 !important;
        right: 0 !important;
        width: 90% !important;
        margin-bottom: 20px;
    }
    
    /* 5. Move the pop-out menus to appear above the icons */
    .icon-dropdown-wrapper select {
        left: 50% !important;
        transform: translateX(-50%);
        bottom: 80px !important;
        top: auto !important;
        width: 80% !important;
    }
}

        
</style>
</head>

<body>


<!-- ✅ Selected Node Badge -->
    <div id="nodeBadge" class="node-badge" style="display:none;">
        <span id="nodeIdText"></span>
        <span id="nodeStatusText"></span>
    </div>

<!-- Navbar -->
<nav class="navbar" style="display: flex; justify-content: space-between; align-items: center; padding: 0 20px;">
    <div class="brand-container">
        <i class="bi bi-layers-half" style="font-size: 20px; color: #3b82f6;"></i>
        <span class="brand-text">Label Designer</span>
    </div>

    <img src="https://efactor.tech/files/brand_logo/karat_infinity.jpeg" 
         alt="Karat Infinity" 
         style="height: 65px; width: auto; image-rendering: high-quality; transform: translateZ(0); object-fit: contain;">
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



<div id="customTemplateBtn" class="icon-only-button">
    <i class="bi bi-file-earmark-richtext"></i>
    <span>Template</span>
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
<div class="api-row">
        <button id="generateApiBtn" class="action-button">
            Generate API
        </button>
        <label class="api-checkbox-label">
            <input type="checkbox" id="apiStatusCheck">
            Auto-Sync
        </label>
    </div>
</div>

<div style="position: absolute; bottom: 70px; right: 70px; z-index: 100;">
        <button id="refreshPageBtn" class="refresh-button" title="Refresh page">
            <i class="bi bi-arrow-clockwise"></i>
            <span>Refresh Status</span>
        </button>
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






<div id="templateModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:2000; justify-content:center; align-items:center; backdrop-filter: blur(15px);">
    <div style="background:#ffffff; border-radius:28px; width:98%; max-width:1500px; display:flex; flex-direction:column; height:92vh; overflow:hidden; box-shadow: 0 40px 100px rgba(0,0,0,0.5);">
        
   <div style="padding:25px 40px; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
    <div>
        <h2 style="color:#2c3e50; margin:0; font-size:22px; font-weight:800;">CUSTOM LABEL DESIGN</h2>
        <p style="margin:5px 0 0 0; color:#95a5a6; font-size:13px;">Choose from 4 professional layout templates</p>
    </div>

    <div style="display:flex; align-items:center; gap:15px;">
        <div id="dimensionBadge" style="background:#3498db; color:white; padding:8px 15px; border-radius:50px; font-weight:bold; font-family:monospace; font-size:12px;">500 x 250 PX</div>
        
        <img src="https://efactor.tech/files/brand_logo/karat_infinity.jpeg" alt="Logo" style="height: 50px; width: auto; object-fit: contain;">
        
        <button onclick="showApiEditor()" style="background:#27ae60; color:white; padding:10px 15px; border-radius:10px; border:none; font-weight:bold; cursor:pointer; font-size:12px; white-space:nowrap;">
            GENERATE API
        </button>
    </div>
</div>

<div id="apiModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:9999; justify-content:center; align-items:center; backdrop-filter: blur(5px);">
    <div style="background:white; width:90%; max-width:700px; border-radius:24px; padding:25px; display:flex; flex-direction:column; max-height: 90vh; box-shadow: 0 25px 50px rgba(0,0,0,0.3);">
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h3 style="margin:0; color:#2c3e50; font-size:20px;">API Payload Editor</h3>
            <span style="font-size:12px; color:#95a5a6; font-family:monospace;">JSON FORMAT</span>
        </div>

        <textarea id="apiTextarea" spellcheck="false" style="width:100%; flex:1; min-height:350px; font-family: 'Courier New', monospace; padding:15px; border:2px solid #f1f2f6; border-radius:12px; font-size:13px; outline:none; resize:none; box-sizing:border-box; background:#f8f9fa; color:#2f3542;"></textarea>
        
        <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:20px;">
            <button onclick="closeApiEditor()" style="padding:12px 25px; border-radius:10px; border:1px solid #dcdde1; background:#f1f2f6; color:#57606f; cursor:pointer; font-weight:700; transition:all 0.2s;">CANCEL</button>
            <button onclick="applyApiChanges()" style="padding:12px 35px; border-radius:10px; border:none; background:#27ae60; color:white; font-weight:800; cursor:pointer; box-shadow:0 4px 10px rgba(39, 174, 96, 0.2);">APPLY CHANGES</button>
        </div>
    </div>
</div>


<div style="display:flex; flex:1; overflow:hidden;">
    <div style="width:320px; background:#f8f9fa; border-right:1px solid #eee; padding:25px; display:flex; flex-direction:column; gap:20px; overflow-y:auto;">
                
    <label style="font-size:11px; font-weight:bold; color:#7f8c8d; text-transform:uppercase;">Select Layout Style:</label>
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-top:10px;">
    
  <button id="layout-style1" onclick="loadTemplate('style1', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:#ff0000 !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
    
    <div style="width: 100%; height: 100%; position: relative; overflow: hidden; background: #ff0000; pointer-events:none; font-family: 'Arial Black', sans-serif;">
        
        <div style="position: absolute; top: 20px; left: 10px; text-align: left;">
            <div style="color: #000; font-size: 7px; font-weight: 900; text-transform: uppercase; line-height: 1;">
               <br> NATIONAL <span style="color: #ffff00;">BRANDS</span> WEEK
            </div>
            <div style="color: #ffffff; font-size: 4.5px; font-weight: 900;  text-transform: uppercase; letter-spacing: 0.2px;">
               <br> ANYTHING & EVERYTHING
            </div>
        </div>

        <div style="position: absolute; top: 8px; right: 8px; background: #ffffff; padding: 2px 4px; border: 0.5px solid #000; text-align: right;">
            <div style="color: #000; font-size: 3px; font-weight: 900; line-height: 1;"><br>FASHION FACTORY</div>
            <div style="color: #ff0000; font-size: 2.5px; font-weight: 700;"><br>BRANDS FOR SALE</div>
        </div>

        <div style="position: absolute; left: 10px; bottom: 32px; display: flex; align-items: baseline;">
            <div style="color: #ffffff; font-size: 32px; font-weight: 900; line-height: 0.8;"><br>50</div>
            <div style="color: #ffffff; font-size: 14px; font-weight: 900; margin-left: 1px;"><br>%</div>
            
            <div style="margin-left: 6px; border-left: 1.5px solid #ffffff; padding-left: 4px; display: flex; flex-direction: column; justify-content: center;">
                <div style="color: red; font-size: 5px; font-weight: 900; background: white; padding: 1px 2px; margin-bottom: 1px;"><br>@FLAT</div>
                <div style="color: #ffffff; font-size: 6px; font-weight: 900; line-height: 1;"><br>OFF</div>
            </div>
        </div>

        <div style="position: absolute; bottom: 10px; right: 10px; width: 22px; height: 22px; background: #000; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2px; box-sizing: border-box;">
            <div style="width: 100%; height: 100%; border: 1px solid #fff; position: relative;">
                <div style="position: absolute; top: 2px; left: 2px; width: 4px; height: 4px; background: #fff;"></div>
                <div style="position: absolute; bottom: 2px; right: 2px; width: 4px; height: 4px; background: #fff;"></div>
            </div>
        </div>
    </div>
</button>
   <button id="layout-style2" onclick="loadTemplate('style2', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:#000000 !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
    
    <div style="width: 100%; height: 100%; position: relative; overflow: hidden; background: #000000; pointer-events:none; font-family: 'Arial Black', sans-serif;">
        
        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 20px; background: #ff0000; display: flex; align-items: center; justify-content: center; z-index: 10;">
            <div style="color: #ffffff; font-size: 5px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.5px;">
              <br>  ★ ICE COLD REFRESHMENT ★
            </div>
        </div>

        <div style="position: absolute; left: 10px; top: 20px; text-align: left; z-index: 5;">
            <div style="color: #ffffff; font-size: 10px; font-weight: 900; line-height: 1;">
              <br>  CLASSIC
            </div>
            <div style="color: #ff0000; font-size: 7px; font-weight: 900; font-style: italic; line-height: 1; ">
               <br> CANDY COKE
            </div>
            
            <div style="color: #ffff00; font-size: 5px; font-weight: 900;  line-height: 1;">
               <br> ONLY
            </div>
            <div style="color: #ffffff; font-size: 18px; font-weight: 900; line-height: 1; ">
               <br> $2.49
            </div>
        </div>

        <div style="position: absolute; right: 8px; top: 30px;">
            <div style="width: 48px; height: 58px; background: #ffffff; border: 1.5px solid #3498db; border-radius: 4px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative;">
                <div style="font-size: 6px; margin-bottom: 2px;">📁</div>
                <div style="font-size: 4px; color: #ccc; font-weight: bold;">PHOTO</div>
                <div style="position: absolute; bottom: 0; right: 0; width: 4px; height: 4px; background: #3498db;"></div>
            </div>
        </div>

        <div style="position: absolute; bottom: 6px; width: 100%; text-align: center;">
            <div style="color: #ffffff; font-size: 3.5px; font-weight: 700; letter-spacing: 0.5px;">
             <br>   500ML | SERVE CHILLED | RECYCLE ME
            </div>
        </div>

    </div>
</button>

 <button id="layout-style3" onclick="loadTemplate('style3', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:#ffffff !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
    
    <div style="width: 100%; height: 100%; position: relative; overflow: hidden; background: #ffffff; pointer-events:none; font-family: sans-serif;">
        
        <div style="width: 100%; padding-top: 6px; text-align: center; display: flex; justify-content: center; align-items: center;">
            <div style="font-size: 6px; font-weight: 400; color: #444; letter-spacing: 0.5px; text-transform: uppercase;">
               <br> PREMIUM <span style="font-weight: 900; color: #000;">SERIES</span>
            </div>
            <div style="width: 10px; height: 1.5px; background: #ff0000; margin-left: 4px;"></div>
        </div>

        <div style="position: absolute; left: 10px; top: 25px; width: 45%; text-align: left;">
            <div style="background: #ffff00; border: 1px solid #000; color: #000; font-size: 4px; font-weight: 900; padding: 1px 3px; width: fit-content; margin-bottom: 2px;">
                <br>LIMITED PROMO
            </div>
            
            <div style="font-size: 4px; color: #888; text-decoration: line-through; margin-bottom: 0;">
               <br> WAS $499
            </div>
            
            <div style="color: #ff0000; font-size: 15px; font-weight: 900; line-height: 1;">
               <br> $199.99
            </div>
        </div>

        <div style="position: absolute; right: 8px; top: 28px;">
            <div style="width: 50px; height: 60px; border: 1.5px solid #3498db; border-radius: 4px; background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative;">
                <div style="font-size: 6px; margin-bottom: 2px;">📁</div>
                <div style="font-size: 5px; color: #3498db; font-weight: bold;">PHOTO</div>
                
                <div style="position: absolute; bottom: 0; right: 0; width: 4px; height: 4px; background: #3498db;"></div>
            </div>
        </div>

        <div style="position: absolute; bottom: 8px; width: 100%; text-align: center;">
            <div style="font-size: 3.5px; color: #444; font-weight: 900; text-transform: uppercase;">
               <br> DHRIQ TECHNOLOGY • 2026
            </div>
        </div>
    </div>
</button>

   <button id="layout-style4" onclick="loadTemplate('style4', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:#ffffff !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
    
    <div style="width: 100%; height: 100%; position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events:none; font-family: 'Arial Black', sans-serif; background: #ffffff;">
        
        <div style="position: relative; display: flex; align-items: flex-start;">
            <div style="color: #ff0000; font-size: 22px; font-weight: 900; letter-spacing: -1px; line-height: 1;">
                <br>DHRIO
            </div>
            <div style="color: #ff0000; font-size: 5px; font-weight: 900; margin-left: 1px; margin-top: 2px;">
               <br> TM
            </div>
        </div>

        <div style="display: flex; align-items: center; margin-top: 6px;">
            <div style="width: 8px; height: 2px; background: #ff0000; margin-right: 5px;"></div>
            
            <div style="color: #000000; font-size: 5.5px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.5px;">
              <br>  CONNECT - CONTROL - COMFORT
            </div>
        </div>

    </div>
</button>

  <button id="layout-style5" onclick="loadTemplate('style5', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:none !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
    
    <div style="width: 100%; height: 100%; position: absolute; top:0; left:0; background-image: url('https://images.unsplash.com/photo-1441974231531-c6227db76b6e?q=80&w=400'); background-size: cover; background-position: center; filter: brightness(0.8);"></div>

    <div style="width: 100%; height: 100%; position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events:none; font-family: 'Arial', sans-serif; z-index: 2;">
        
        <div style="width: 80%; height: 1px; background: rgba(52, 152, 219, 0.8); margin-bottom: 4px;"></div>

        <div style="color:#ffffff; font-size: 8px; font-weight: 900; letter-spacing: 1px; text-transform: uppercase; text-shadow: 0 2px 4px rgba(0,0,0,0.5);">
           <br> NATURE PRESERVE
        </div>

        <div style="color:#ffffff; font-size: 3.5px; font-weight: 500; margin-top: 4px; text-align: center; width: 70%; line-height: 1.2;">
            Protecting our forests for future generations.<br>
            <span style="font-weight: 800; font-size: 3px;"><br>ESTABLISHED 2026</span>
        </div>

        <div style="width: 80%; height: 1px; background: rgba(52, 152, 219, 0.8); margin-top: 6px;"></div>
    </div>
</button>



<button id="layout-style6" onclick="loadTemplate('style6', this)" style="padding:0; cursor:pointer; border:1px solid #333; border-radius:12px; background:#000000 !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
    
    <div style="width: 100%; height: 100%; position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events:none; font-family: 'Arial', sans-serif; background: #000000;">
        
        <div style="color:#ffffff; font-size: 10px; font-weight: 900; letter-spacing: 0.5px; margin-bottom: 5px; text-transform: uppercase;">
            <span style="color:#ff0000;"><br>IOT</span> <span style="color:#ffff00;">CORE</span> PRO
        </div>

        <div style="background:#ff0000; color:#ffffff; padding: 3px 10px; font-size: 14px; font-weight: 900; border-radius: 3px; line-height: 1;">
           <br> $129.99
        </div>

        <div style="display: flex; align-items: center; margin-top: 10px; width: 80%; justify-content: center;">
            <div style="width: 15px; height: 1px; background: #ffff00;"></div>
            <div style="color:#ffffff; font-size: 4px; font-weight: 600; text-transform: uppercase; margin: 0 6px; white-space: nowrap; letter-spacing: 0.3px;">
              <br>  SECURE • CONNECT • AUTOMATE
            </div>
            <div style="width: 15px; height: 1px; background: #ffff00;"></div>
        </div>

        <div style="position: absolute; top: 10px; right: 10px; width: 3px; height: 3px; background: #ff0000; border-radius: 50%;"></div>
    </div>
</button>


</div>



                <hr style="border:0; border-top:1px solid #eee; margin:10px 0;">

                <div style="display:flex; flex-direction:column; gap:8px;">
                <label style="font-size:11px; font-weight:bold; color:#7f8c8d; text-transform:uppercase;">Frame Type:</label>
<select id="frameType" onchange="applyOrientation(this.value)" style="padding: 5px; border-radius: 4px; border: 1px solid #ccc; font-size: 11px;">
    <option value="horizontal">Horizontal</option>
    <option value="vertical">Vertical</option>
</select>
               

<div style="margin-top: 20px; padding: 15px; background: #fff; border-radius: 12px; border: 1px solid #eee;">
    <label style="font-size: 11px; font-weight: bold; color: #7f8c8d; text-transform: uppercase; display: block; margin-bottom: 8px;">
        Custom Style 5 Background:
    </label>
    
    <input type="file" id="bgUpload" accept="image/*" onchange="handleBackgroundUpload(event)" 
           style="width: 100%; font-size: 12px; color: #34495e;">
    
    <p style="font-size: 10px; color: #95a5a6; margin-top: 5px;">
        *Upload an image to replace the forest in Style 5.
    </p>
</div>

 </div>




<div style="margin-top: 20px;">
    <button onclick="addLiveField()" style="width:100%; padding:12px; background:#3498db; color:white; border:none; border-radius:10px; font-weight:bold; cursor:pointer;">
        + Add Text to Label
    </button>
</div>


                <div>
                    <label style="font-size:11px; font-weight:bold; color:#7f8c8d; text-transform:uppercase;">Text Size:</label>
                    <input type="range" id="fontSizeSlider" min="8" max="150" value="40" style="width:100%; margin-top:10px;" oninput="adjustFontSize(this.value)">
                </div>

                <div style="padding:15px; background:#fff; border-radius:15px; border:1px solid #eee; display:flex; flex-direction:column; gap:12px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:11px; font-weight:bold; color:#7f8c8d;">BG COLOR</span>
                        <input type="color" id="bgColorPicker" value="#ffffff" oninput="applyCustomColor(this.value)" style="width:40px; height:30px; border:none; border-radius:4px; cursor:pointer;">
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:11px; font-weight:bold; color:#7f8c8d;">TEXT COLOR</span>
                        <input type="color" id="textColorPicker" value="#000000" oninput="applyTextColor(this.value)" style="width:40px; height:30px; border:none; border-radius:4px; cursor:pointer;">
                    </div>
                </div>


<div style="margin-top: 15px;">
    <label style="font-size:11px; font-weight:bold; color:#7f8c8d; text-transform:uppercase;">QR Code Data:</label>
    <input type="text" id="qrInput" oninput="updateQRCode(this.value)" placeholder="Enter URL or Serial No." 
           style="width:100%; padding:12px; border:1px solid #dcdde1; border-radius:10px; font-weight:600; outline:none;">
</div>

                <button onclick="resetElements()" style="padding:12px; background:white; color:#e74c3c; border:1px solid #fab1a0; border-radius:10px; cursor:pointer; font-weight:700;">Reset Design</button>
            </div>

            <div id="workspaceArea" style="flex:1; background:#f0f2f5; display:flex; justify-content:center; align-items:flex-start; overflow:auto; padding:60px;">
                <div id="canvas21" style="background:#ffffff; position:relative; border: 1px solid #bdc3c7; box-shadow: 0 30px 70px rgba(0,0,0,0.2); overflow: hidden; user-select:none;">
                    
                    <div id="field1" class="draggable text-element" contenteditable="true" style="position:absolute; top:40px; left:40px; font-size:28px; font-weight:800; color:#2c3e50; outline:none; white-space:nowrap; z-index:10;">BUSINESS NAME</div>
                    
                    <div id="field2" class="draggable text-element" contenteditable="true" style="position:absolute; top:80px; left:40px; font-size:18px; font-weight:500; color:#7f8c8d; outline:none; width:300px; line-height:1.4; z-index:10;">Enter description here...</div>

                    <div id="addressField" class="draggable text-element" contenteditable="true" style="position:absolute; bottom:40px; left:40px; font-size:14px; color:#34495e; font-weight:600; display:none; outline:none; background:rgba(255,255,255,0.5); padding:5px; border-radius:4px; z-index:10;">123 Industrial Ave, City</div>

<div id="priceTag" class="draggable" contenteditable="true" style="position:absolute; display:none; z-index:40; cursor:pointer; outline:none; text-align:center; display:flex; align-items:center; justify-content:center;">$0.00</div>


<div id="imageGroup" class="draggable" 
     style="position:absolute; top:40px; left:600px; width:150px; height:150px; border:2px dashed #dcdde1; background:#fcfcfc; display:none; border-radius:12px; overflow:hidden; cursor:move; z-index:5;" 
     onmousedown="startDragging(event)">
    
    <div id="imgPlaceholder" style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:#bdc3c7; font-size:10px; pointer-events:none;">PHOTO</div>
    
    <img id="userImage" style="width:100%; height:100%; object-fit:cover; display:none; pointer-events:none;" />
    
    <div id="resizer" style="width:14px; height:14px; background:#3498db; position:absolute; bottom:0; right:0; cursor:nwse-resize; z-index:20; border:1px solid white;" onmousedown="startResizing(event)"></div>

    <input type="file" id="galleryInput" style="display:none;" accept="image/*" onchange="handleGalleryUpload(event)">
    
    <div id="uploadBtn" style="position:absolute; top:10px; left:10px; background:white; border-radius:4px; padding:4px; cursor:pointer; font-size:14px; border:1px solid #ddd; z-index:30; line-height:1;" onclick="document.getElementById('galleryInput').click()">📁</div>
</div>

<div id="qrGroup" class="draggable" style="position:absolute; bottom:40px; right:40px; width:100px; height:100px; background:#000; padding:10px; border-radius:12px; display:block;">

    <div style="width:100%; height:100%; background:white; display:flex; align-items:center; justify-content:center;">

        <i class="bi bi-qr-code" style="color: black; font-size: 85px;"></i>

    </div>

</div>
                </div>
            </div>
        </div>

        <div style="padding:25px 40px; background:#ffffff; border-top:1px solid #eee; display:flex; justify-content:center; gap:25px;">
            <button onclick="document.getElementById('templateModal').style.display='none'" style="padding:16px 60px; border-radius:15px; border:1px solid #dcdde1; background:white; cursor:pointer; font-weight:700; color:#57606f;">DISCARD</button>
            <button id="confirmTemplateBtn" style="padding:18px 100px; border-radius:15px; background:#2c3e50; color:white; border:none; cursor:pointer; font-weight:800;">SAVE DESIGN</button>
        </div>
    </div>
</div>


<input type="hidden" id="hiddenFrameType" name="hiddenFrameType" value="">
 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// =========================================================================
// 1. GLOBAL VARIABLE DECLARATIONS
// =========================================================================
let currentActiveStyle = 'style1'; // Add this at the very top of your script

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


let labelPayload = {
   "style1": {
    "template_id": "style1",
    "config": { "selectedSize": "2.1", "orientation": "horizontal" },
    "canvas": { "background": "#ff0000" },
    "elements": {
        "title": { "x": 20, "y": 20, "fontSize": 22, "fontWeight": "900", "color": "#000000" },
        "subtitle": { "x": 20, "y": 80, "fontSize": 14, "fontWeight": "800", "color": "#ffffff" },
        "offer": { "x": 20, "y": 100, "fontSize": 100, "fontWeight": "900", "color": "#ffffff" },
        "offer_type": { "x": 270, "y": 145, "fontSize": 24, "fontWeight": "900", "color": "#ffffff" },
        "logo_box": { "x": 340, "y": 20, "width": 130, "fontSize": 12 },
        "date_box": { "x": 20, "y": 200, "fontSize": 18, "fontWeight": "900", "color": "#ffffff" } // Added here
    },
    "data": {
        "title": "NATIONAL BRANDS WEEK",
        "subtitle": "ANYTHING & EVERYTHING",
        "offer": "50",
        "offer_type": "@FLAT OFF",
        "date": "22 - 28 JAN", 
        "logo_main": "FASHION FACTORY",
        "logo_sub": "BRANDS FOR SALE",
        "qr_data": "https://fashionfactory.com/offer"
    }
},
    "style4": {
        "template_id": "style4",
        "config": { "selectedSize": "2.1", "orientation": "horizontal" },
        "canvas": { "background": "#ffffff" },
        "elements": {
            "brand": { "fontSize": 80, "fontWeight": "900", "color": "#ff0000" },
            "tagline": { "fontSize": 18, "fontWeight": "700", "color": "#000000" },
            "accent_line": { "width": 25, "height": 4, "color": "#ff0000" }
        },
        "data": {
            "brand_name": "DHRIO",
            "brand_suffix": "TM",
            "tagline_text": "CONNECT - CONTROL - COMFORT"
        }
    }, 

"style6": {
    "template_id": "style6",
    "config": { "selectedSize": "2.1", "orientation": "horizontal" },
    "canvas": { "background": "#000000" },
    "elements": {
        "title": { "fontSize": 35, "fontWeight": "900", "primaryColor": "#ff0000", "secondaryColor": "#ffff00", "textColor": "#ffffff" },
        "price_tag": { "fontSize": 24, "background": "#ff0000", "color": "#ffffff" },
        "footer": { "fontSize": 14, "accentColor": "#ffff00", "textColor": "#ffffff" }
    },
    "data": {
        "brand_prefix": "IOT",
        "brand_middle": "CORE",
        "brand_suffix": "PRO",
        "price": "$129.99",
        "tagline": "Secure • Connect • Automate"
    }
}

};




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
        
        // 1. DIMENSION MAPPING (Internal resolution only)
        const sizeMap = {
            "2.1": { w: 250, h: 500 }, // Corrected for your 2.1 vertical requirements
            "2.9": { w: 250, h: 592 },
            "4.2": { width: 800, height: 600 },
            "4.8": { width: 800, height: 600 }
        };

        const req = sizeRequirements[selectedInchSize];
        const canvas = document.getElementById('canvas21'); 

        if (req && sizeMap[selectedInchSize]) {
            const dim = sizeMap[selectedInchSize];
            
            // --- THE FIX: We no longer touch 'outer.style' here ---
            // This keeps your grey box at the default 450x450 size
            
            if (canvas) {
                // Set the internal resolution for the hardware payload
                canvas.width = dim.w;
                canvas.height = dim.h; // Fixed typo (was dim.height)

                // Visual CSS to make sure the label scales to fit inside the 450px box
                canvas.style.maxWidth = "100%";
                canvas.style.maxHeight = "100%";
                canvas.style.width = "auto";
                canvas.style.height = "auto";
                canvas.style.display = "block";
            }
            
            if (requiredDimensions) requiredDimensions.style.display = 'block';
            if (requiredSizeText) requiredSizeText.textContent = req.text;
            if (imagePreview.src) checkSizeAgainstRequirement();
            
        } else {
            if (requiredDimensions) requiredDimensions.style.display = 'none';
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
        if (currentSelectedNodeStatus !== 'online') {
            alert("❌ Cannot send: Selected node is offline. Please select an online node.");
            return;
        }
        
        const nodeEl = document.getElementById('nodeSelect');
        const nodeVal = nodeEl ? nodeEl.value : "";
        const sizeVal = (typeof selectedInchSize !== 'undefined') ? selectedInchSize : "";
        const frameVal = persistentFrameSelection; 
        const fileInput = document.getElementById('imageUpload');
        const imgPreview = document.getElementById('imagePreview');

        // --- CHANGE 1: Update Validation Logic ---
        // Now it's valid if there is a manual file OR a template payload
        const hasFile = (fileInput && fileInput.files.length > 0) || window.myTemplateBlob;

        let missing = [];
        if (!nodeVal) missing.push("Node Selection");
        if (!sizeVal) missing.push("Size Selection");
        if (!hasFile) missing.push("Image Upload (or Template)");
        if (!frameVal) missing.push("Frame Type");

        if (missing.length > 0) {
            alert("⚠️ Please complete the following:\n• " + missing.join("\n• "));
            return; 
        }

        isSendingImage = true;
        if (refreshPageBtn) refreshPageBtn.disabled = true;

        saveBtn.disabled = true;
        saveBtn.textContent = "Sending...";

        const overlay = document.createElement('div');
        overlay.id = "imageLoadingOverlay";
        overlay.style = `position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(0, 0, 0, 0.6); padding: 20px; border-radius: 8px; display: flex; flex-direction: column; align-items: center; z-index: 100;`;
        overlay.innerHTML = `<span id="overlayText" style="color: white; margin-bottom: 10px; font-family: sans-serif;">Sending Image...</span><div style="width: 150px; height: 4px; background: rgba(255,255,255,0.2); position: relative; overflow: hidden; border-radius: 2px;"><div style="width: 60px; height: 100%; background: #ffffff; position: absolute; left: -60px; animation: imageLineMove 1.2s infinite linear;"></div></div><style>@keyframes imageLineMove { 0% { left: -60px; } 100% { left: 150px; } } #imagePreviewContainer { position: relative; } </style>`;
        imgPreview.parentElement.appendChild(overlay);

        // --- CHANGE 2: Updated AJAX Payload (The "Virtual File" Bridge) ---
        const formData = new FormData();
        
        if (window.myTemplateBlob) {
            // If template was used, send the binary data we captured
            formData.append('imageUpload', window.myTemplateBlob, 'template.png');
        } else {
            // Otherwise, send the manually uploaded file
            formData.append('imageUpload', fileInput.files[0]);
        }

        formData.append('node_id', nodeVal);
        formData.append('frame', frameVal);

        // --- CHANGE 3: Dimensions Bridge ---
        // Templates don't always have 'naturalWidth', so we check the UI text instead
        const finalW = imgPreview.naturalWidth || parseInt(document.getElementById('imageWidth').textContent);
        const finalH = imgPreview.naturalHeight || parseInt(document.getElementById('imageHeight').textContent);
        
        formData.append('width', finalW);
        formData.append('height', finalH);

        // --- REST OF CODE (Unchanged - Keeps your Timer and Logs) ---
        let maxTime = 80; 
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
                clearInterval(consoleTimer);
                console.log(`📥 Response received in ${elapsed}s`);
                console.log("Full Response:", res);

                let otaResponse = null;
                try {
                    otaResponse = JSON.parse(res.ota_body);
                } catch (e) {
                    console.error("❌ Image Upload response parse failed", e);
                    alert("❌ Invalid Image Upload response");
                    isSendingImage = false;
                    if (refreshPageBtn) refreshPageBtn.disabled = false;
                    resetUI();
                    return;
                }

                if (otaResponse.success === true && otaResponse.status === "SUCCEEDED") {
                    console.log("✅ Image Upload SUCCESS");
                    alert("✅ Image Upload completed successfully!");
                    overlay.remove(); 
                    saveBtn.disabled = false; 
                    saveBtn.textContent = "Send Image";
                } else {
                    console.error("❌ Image Upload FAILED");
                    alert("❌ Image Upload Failed: " + (otaResponse.details || "Unknown error"));
                    overlay.remove();
                    saveBtn.disabled = false;
                    saveBtn.textContent = "Send Image";
                }
                isSendingImage = false;
                if (refreshPageBtn) refreshPageBtn.disabled = false;
                resetUI();
            },
            error: function (xhr, status, error) {
                clearInterval(consoleTimer);
                console.error(`❌ AJAX error after ${elapsed}s`);
                alert("❌ Server error occurred");
                isSendingImage = false;
                if (refreshPageBtn) refreshPageBtn.disabled = false;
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



let activeElement = null;
let lastSelectedTextElement = null;
let initialX, initialY;
const canvas = document.getElementById("canvas21");

// 1. OPEN MODAL & SET INITIAL DIMENSIONS
// 1. OPEN MODAL & SET INITIAL DIMENSIONS
document.getElementById('customTemplateBtn').addEventListener('click', function() {
    const size = document.getElementById('inchSize').value;
    if (!size) { alert("Please select a size first!"); return; }
    
    // Defaulting all to HORIZONTAL (Large number first)
    const sizes = { 
        "2.1": {w: 500, h: 250},
        "2.9": {w: 592, h: 250},
        "4.2": {w: 800, h: 600}  
    };
    
    const selected = sizes[size];
    const canvas = document.getElementById("canvas21");

    canvas.dataset.origW = selected.w;
    canvas.dataset.origH = selected.h;

    // Apply Horizontal as the starting state
    canvas.width = selected.w;
    canvas.height = selected.h;

    canvas.style.width = selected.w + "px";
    canvas.style.height = selected.h + "px";
    canvas.style.minWidth = selected.w + "px";
    canvas.style.minHeight = selected.h + "px";

    // Ensure the orientation radio/dropdown is set to "horizontal" visually
    const orientationToggle = document.getElementById('orientationSelector'); 
    if(orientationToggle) orientationToggle.value = "horizontal";

    document.getElementById('dimensionBadge').textContent = selected.w + " x " + selected.h + " PX";
    document.getElementById('templateModal').style.display = 'flex';

    // --- ADDED THIS TO LOAD STYLE 1 AUTOMATICALLY ---
    const defaultStyleBtn = document.getElementById('layout-style1');
    loadTemplate('style1', defaultStyleBtn);

    // --- ADDED THIS TO SYNC THE UI PREVIEW AUTOMATICALLY ---
    const preview = document.getElementById('imagePreview');
    if (preview) {
        preview.src = canvas.toDataURL('image/png');
        preview.style.display = 'block';
        
        // Update dashboard dimension text
        document.getElementById('imageWidth').textContent = canvas.width;
        document.getElementById('imageHeight').textContent = canvas.height;
        
        // Enable Save button logic
        isImageValid = true;
        updateSaveButtonStatus(currentSelectedNodeStatus);
    }
});

function applyOrientation(val) {
    // 1. Get the baseline dimensions stored on the canvas
    const origW = parseInt(canvas.dataset.origW);
    const origH = parseInt(canvas.dataset.origH);

    if (!origW || !origH) return;

    // 2. Assign dimensions based on selection
    if (val === "vertical") {
        // Vertical: Always make the smaller number the Width
        canvas.width = Math.min(origW, origH);
        canvas.height = Math.max(origW, origH);
    } else {
        // Horizontal: Always make the larger number the Width
        canvas.width = Math.max(origW, origH);
        canvas.height = Math.min(origW, origH);
    }
    
    // 3. Update CSS Styles to match internal resolution
    canvas.style.width = canvas.width + "px";
    canvas.style.height = canvas.height + "px";
    canvas.style.minWidth = canvas.width + "px";
    canvas.style.minHeight = canvas.height + "px";
    
    // 4. Update the Badge Text
    const badge = document.getElementById('dimensionBadge');
    if (badge) badge.textContent = canvas.width + " x " + canvas.height + " PX";

    // 5. Redraw the Template
    // We find which style button is currently active (blue border)
    const allStyleButtons = document.querySelectorAll('[id^="layout-style"]');
    let activeBtn = null;
    let currentStyleId = 'style1'; 

    allStyleButtons.forEach(btn => {
        if (btn.style.borderColor === "rgb(52, 152, 219)" || btn.style.borderColor === "#3498db") {
            activeBtn = btn;
            currentStyleId = btn.id.replace('layout-', '');
        }
    });

    // Re-run the template logic so text/images reposition for the new shape
    loadTemplate(currentStyleId, activeBtn);
}
// 3. COLOR & FONT CONTROLS
function applyTextColor(color) {
    if (lastSelectedTextElement) {
        lastSelectedTextElement.style.color = color;
    } else {
        document.querySelectorAll('.text-element').forEach(el => el.style.color = color);
    }
}

function applyCustomColor(color) {
    canvas.style.backgroundColor = color;
}

function adjustFontSize(size) {
    if (lastSelectedTextElement) lastSelectedTextElement.style.fontSize = size + "px";
}

// 4. TEMPLATE SWITCHER (STRICT CLEANUP FOR STYLE 1 & 4)
// 4. TEMPLATE SWITCHER (FULL BEAUTIFIED VERSION)
function loadTemplate(style, element) {
    // --- 1. SET CURRENT STYLE (ADD THIS LINE) ---
    currentActiveStyle = style; 

    // --- 2. ELEMENT DECLARATIONS ---
    const priceTag = document.getElementById('priceTag');
    if (priceTag) priceTag.style.display = 'none'; // Hide by default

    const canvas = document.getElementById('canvas21');
    const qr = document.getElementById('qrGroup');
    const img = document.getElementById('imageGroup');
    const addr = document.getElementById('addressField');
    const h1 = document.getElementById('field1');
    const h2 = document.getElementById('field2');
    const userImg = document.getElementById('userImage');
    const placeholder = document.getElementById('imgPlaceholder');
    const uploadBtn = document.getElementById('uploadBtn');

    const currentW = parseInt(canvas.style.width) || 800;
    const scale = currentW / 800;
    // --- 2. IMAGE CLEANUP LOGIC (The Fix) ---
    // This ensures the chocolate image ONLY appears in Style 4
    if (style === 'style4') {
        if (userImg) {
            userImg.src = "https://images.unsplash.com/photo-1548907040-4baa42d10919?w=600&auto=format&fit=crop";
            userImg.style.display = "block";
            userImg.style.width = "100%";
            userImg.style.height = "100%";
            userImg.style.objectFit = "cover";
        }
        if (placeholder) placeholder.style.display = "none";
    } else {
        // If switching AWAY from Style 4, remove the chocolate image
        // but keep the img group visible if the style requires it (Style 2/3)
        if (userImg && userImg.src.includes("unsplash.com")) {
            userImg.src = ""; 
            userImg.style.display = "none";
            if (placeholder) placeholder.style.display = "block";
        }
    }

    // --- 3. THE STRICT GLOBAL RESET ---
    canvas.style.backgroundImage = 'none';
    canvas.style.backgroundColor = '#ffffff';
    canvas.style.borderTop = "none";

    // Reset Buttons UI
    document.querySelectorAll('[id^="layout-style"]').forEach(btn => {
        btn.style.borderColor = "#ddd"; 
        btn.style.backgroundColor = "white"; 
        btn.style.color = "#7f8c8d";
    });
    if(element) {
        element.style.borderColor = "#3498db"; 
        element.style.backgroundColor = "#ebf5fb"; 
        element.style.color = "#3498db";
    }

    [h1, h2].forEach(h => {
        h.style.textAlign = "left";
        h.style.color = "#2c3e50";
        h.style.textShadow = "none";
        h.style.width = "auto";
        h.style.letterSpacing = "normal";
        h.style.background = "none";
        h.style.padding = "0";
        h.style.borderRadius = "0";
        h.style.boxShadow = "none";
        h.style.border = "none";
        h.style.lineHeight = "1.2";
        h.style.fontWeight = "700";
    });

    [qr, img, addr].forEach(el => {
        if(el) {
            el.style.display = 'none';
            el.style.left = "auto"; el.style.right = "auto";
            el.style.top = "auto"; el.style.bottom = "auto";
            el.style.borderRadius = "0"; 
            el.style.border = "none";
            el.style.boxShadow = "none";
            el.style.backgroundColor = "transparent";
            el.style.padding = "0";
        }
    });

    // --- 4. THE STYLES ---
if (style === 'style1') {
    const p = labelPayload.style1; 
    const d = p.data;
    const e = p.elements;

    const isVert = canvas.height > canvas.width;
    
    // --- FIX: SWAP DIMENSIONS FOR RATIO IF VERTICAL ---
    // This ensures the 2.9-inch wide layout works even when rotated
    const logicWidth = isVert ? canvas.height : canvas.width;
    const logicHeight = isVert ? canvas.width : canvas.height;

    const baseWidth = 500;
    const baseHeight = 250;

    const rx = logicWidth / baseWidth;
    const ry = logicHeight / baseHeight;
    
    // Use the smaller ratio for fonts to ensure they don't bleed out of the box
    const scale = Math.min(rx, ry);

    // Layout Reset & Rotation Fix
    h1.style.display = "block";
    h1.style.position = "absolute";
    h1.style.left = "0px";
    h1.style.top = "0px";
    
    // Set container size
    h1.style.width = isVert ? canvas.height + "px" : "100%";
    h1.style.height = isVert ? canvas.width + "px" : "100%";
    
    h1.style.transformOrigin = "top left";
    h1.style.transform = isVert ? `rotate(90deg) translateY(-${canvas.width}px)` : "none";

    canvas.style.backgroundColor = p.canvas.background;
    h2.style.display = "none";
    qr.style.display = "none";

    h1.innerHTML = `
        <div style="width:100%; height:100%; position:relative; font-family: 'Arial Black', sans-serif; overflow: hidden; background:${p.canvas.background};">
            
            <div style="position:absolute; left:${e.title.x * rx}px; top:${e.title.y * ry}px; font-size:${e.title.fontSize * scale}px; font-weight:900; color:${e.title.color}; white-space: nowrap;">
                NATIONAL <span style="color:#ffff00;">BRANDS</span> WEEK
            </div>
            
            <div style="position:absolute; left:${e.logo_box.x * rx}px; top:${e.logo_box.y * ry}px; background:#fff; padding:${4 * scale}px; border:${2 * scale}px solid #000; text-align:center; width:${e.logo_box.width * rx}px;">
                <div style="font-size:${e.logo_box.fontSize * scale}px; font-weight:900; color:#000; line-height:1;">${d.logo_main}</div>
                <div style="font-size:${(e.logo_box.fontSize - 3) * scale}px; font-weight:900; color:#ff0000; line-height:1;">${d.logo_sub}</div>
            </div>

            <div style="position:absolute; left:${e.subtitle.x * rx}px; top:${e.subtitle.y * ry}px; font-size:${e.subtitle.fontSize * scale}px; font-weight:800; color:#fff; text-transform:uppercase;">
                ${d.subtitle}
            </div>
            
            <div style="position:absolute; left:${e.offer.x * rx}px; top:${e.offer.y * ry}px; font-size:${e.offer.fontSize * scale}px; font-weight:900; color:#fff; line-height:0.8; display:flex; align-items:flex-start;">
                ${d.offer}<span style="font-size:${(e.offer.fontSize/2) * scale}px; margin-top:${10 * scale}px;">%</span>
                <div style="margin-left:${15 * rx}px; margin-top:${25 * ry}px;">
                    <div style="background:#fff; color:#ff0000; padding:${2 * scale}px ${5 * rx}px; font-size:${18 * scale}px; font-weight:900; display:inline-block; line-height:1;">@FLAT</div>
                    <div style="font-size:${24 * scale}px; font-weight:900; color:#fff; line-height:1; margin-top:${2 * scale}px;">OFF</div>
                </div>
            </div>

            <div style="position:absolute; left:${e.date_box.x * rx}px; top:${e.date_box.y * ry}px; background:#000; color:${e.date_box.color}; padding:${5 * ry}px ${15 * rx}px; font-size:${e.date_box.fontSize * scale}px; font-weight:900; border:${2 * scale}px solid #000; white-space: nowrap;">
                ${d.date}
            </div>

            <div style="position:absolute; bottom:${20 * ry}px; right:${20 * rx}px; background:#fff; padding:${5 * scale}px; width:${65 * scale}px; height:${65 * scale}px; border:${1 * scale}px solid #000;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?data=${d.qr_data}" style="width:100%; height:100%; object-fit:contain;">
            </div>
        </div>`;
}
else if (style === 'style2') { // COCA-COLA BRAND TEMPLATE
    currentActiveStyle = 'style2';

    // 1. MASTER RESET
    canvas.style.backgroundImage = "none";
    canvas.style.backgroundColor = "#000000"; 
    h1.innerHTML = ""; h2.innerHTML = "";
    qr.style.display = "none"; 
    if (img) img.style.display = "none"; 
    if (priceTag) priceTag.style.display = "none";
    if (addr) addr.style.display = "none";

    // 2. SCALE & ORIENTATION
    const isVert = canvas.height > canvas.width; 
    const ratio = isVert ? (canvas.height / 500) : (canvas.width / 500);

    // 3. MAIN CONTAINER (The Alignment Fix)
    h1.style.display = "block";
    h1.style.position = "absolute";
    h1.style.left = "0px";
    h1.style.top = "0px";
    h1.style.width = isVert ? canvas.height + "px" : "100%"; 
    h1.style.height = isVert ? canvas.width + "px" : "100%";
    h1.style.pointerEvents = "auto"; 

    // 4. ROTATION (The Fix: Using top-left origin to prevent jumping)
    h1.style.transformOrigin = "top left";
    if (isVert) {
        h1.style.transform = `rotate(90deg) translateY(-${canvas.width}px)`;
    } else {
        h1.style.transform = "none";
    }

    // 5. GET IMAGE
    const style2Img = (window.templateImages && window.templateImages['style2']) 
                      ? window.templateImages['style2'] 
                      : "";

    // 6. RENDER HTML
    h1.innerHTML = `
        <div style="width:100%; height:100%; position:relative; overflow:hidden; font-family: sans-serif;">
           <div style="
                background: #ff0000; 
                color: #ffffff; 
                padding: ${10 * ratio}px 0; 
                font-size: ${16 * ratio}px; 
                font-weight: 900; 
                width: 100%; 
                letter-spacing: 1px; 
                text-transform: uppercase; 
                position: absolute; 
                top: 0; 
                left: 0; 
                text-align: center;
                display: flex; 
                align-items: center; 
                justify-content: center;
            ">
                ★ Ice Cold Refreshment ★
            </div>

            <div style="position:absolute; top:${60 * ratio}px; left:${30 * ratio}px; text-align:left; color:#ffffff; font-size:${34 * ratio}px; font-weight:900; line-height:0.9;">
                CLASSIC<br>
                <span style="color:#ff0000; font-style:italic; font-size:${24 * ratio}px;">CANDY COKE</span>
            </div>

            <div id="uploadZoneStyle2" 
                 style="position:absolute; top:${45 * ratio}px; right:${30 * ratio}px; cursor:pointer; z-index:9999; pointer-events:auto !important;" 
                 onclick="document.getElementById('galleryInput').click();">
                
                <div style="width:${160 * ratio}px; height:${160 * ratio}px; border:${2 * ratio}px dashed #ff0000; border-radius:${12 * ratio}px; background:#ffffff; display:flex; flex-direction:column; align-items:center; justify-content:center; overflow:hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.4);">
                    ${style2Img === "" ? 
                        `<div style="color:#ff0000; font-size:${11 * ratio}px; font-weight:800; text-align:center; pointer-events:none;">
                            <div style="font-size:${35 * ratio}px; margin-bottom:2px;">+</div>
                            CHOOSE COKE IMAGE
                         </div>` : 
                        `<img src="${style2Img}" style="width:100%; height:100%; object-fit:contain; pointer-events:none;">`
                    }
                </div>
            </div>

            <div style="position:absolute; top:${125 * ratio}px; left:${30 * ratio}px; text-align:left;">
                <div style="color:#ffff00; font-size:${14 * ratio}px; font-weight:900; margin-bottom:-${4*ratio}px;">ONLY</div>
                <div style="color:#ffffff; font-size:${60 * ratio}px; font-weight:900; line-height:1;">$2.49</div>
            </div>

            <div style="position:absolute; bottom:${15 * ratio}px; left:0; width:100%; color:#ffffff; font-size:${10 * ratio}px; font-weight:700; opacity:0.8; letter-spacing:1px; text-align:center;">
                500ML | SERVE CHILLED | RECYCLE ME
            </div>
        </div>
    `;
}

else if (style === 'style3') { // PREMIUM TECH RETAIL
    currentActiveStyle = 'style3'; 
    
    // 1. MASTER RESET
    canvas.style.backgroundImage = "none";
    canvas.style.backgroundColor = "#ffffff"; 
    h1.innerHTML = ""; h2.innerHTML = "";
    qr.style.display = "none"; 
    if (typeof img !== 'undefined' && img) img.style.display = "none"; 
    if (typeof priceTag !== 'undefined' && priceTag) priceTag.style.display = "none";
    if (typeof addr !== 'undefined' && addr) addr.style.display = "none";

    // 2. SCALE & ORIENTATION
    const isVert = canvas.height > canvas.width; 
    const ratio = isVert ? (canvas.height / 500) : (canvas.width / 500) || 1;

    // 3. MAIN CONTAINER
    h1.style.display = "block"; // Changed back to block to match original behavior
    h1.style.position = "absolute";
    h1.style.left = "0px";
    h1.style.top = "0px";
    h1.style.width = isVert ? canvas.height + "px" : "100%"; 
    h1.style.height = isVert ? canvas.width + "px" : "100%";
    h1.style.pointerEvents = "auto"; 

    // 4. ROTATION (The Fix)
    h1.style.transformOrigin = "top left";
    if (isVert) {
        h1.style.transform = `rotate(90deg) translateY(-${canvas.width}px)`;
    } else {
        h1.style.transform = "none";
    }

    // 5. GET IMAGE
    const style3Img = (window.templateImages && window.templateImages['style3']) ? window.templateImages['style3'] : "";

    // 6. RENDER (Restoring your original inner layout structure)
    h1.innerHTML = `
        <div style="width:100%; height:100%; display:flex; flex-direction:column; justify-content:center; align-items:center;">
            <div style="width:100%; position:relative; height:${250 * ratio}px; display:flex; flex-direction:column; justify-content:center; align-items:center; font-family: sans-serif;">
                
                <div style="color:#000; font-size:${20 * ratio}px; font-weight:300; letter-spacing:${3 * ratio}px; margin-bottom:${4 * ratio}px; text-align:center;">
                    PREMIUM <span style="font-weight:900;">SERIES</span>
                </div>
                <div style="width:${35 * ratio}px; height:${2 * ratio}px; background:#ff0000; margin-bottom:${15 * ratio}px;"></div>

                <div style="display:flex; align-items:center; justify-content:center; width:100%; gap:${20 * ratio}px;">
                    
                    <div style="text-align:left;">
                         <div style="background:#ffff00; color:#000; padding:${4 * ratio}px ${12 * ratio}px; font-size:${12 * ratio}px; font-weight:900; border: 1px solid #000; margin-bottom:${10 * ratio}px; display:inline-block;">
                            LIMITED PROMO
                        </div>
                        <div style="color:#999; font-size:${11 * ratio}px; font-weight:600; text-decoration:line-through;">WAS $499</div>
                        <div style="color:#ff0000; font-size:${50 * ratio}px; font-weight:900; line-height:1;">
                            <span style="font-size:${18 * ratio}px; vertical-align:top;">$</span>199.99
                        </div>
                    </div>

                    <div id="uploadZoneStyle3" 
                         style="position:relative; cursor:pointer; pointer-events:auto !important; z-index:9999;" 
                         onclick="document.getElementById('galleryInput').click();">
                        
                        <div style="width:${180 * ratio}px; height:${180 * ratio}px; border:${1.5 * ratio}px dashed #ccc; background:#ffffff; border-radius:${8 * ratio}px; display:flex; flex-direction:column; align-items:center; justify-content:center; overflow:hidden;">
                            ${style3Img === "" ? 
                                `<div style="color:#999; font-size:${10 * ratio}px; font-weight:700; text-align:center;">
                                    <div style="font-size:${30 * ratio}px; margin-bottom:5px;">+</div>
                                    SELECT TECH IMAGE
                                 </div>` : 
                                `<img src="${style3Img}" style="width:100%; height:100%; object-fit:contain; pointer-events:none;">`
                            }
                        </div>
                    </div>
                </div>

                <div style="color:#000; font-size:${10 * ratio}px; font-weight:800; opacity:0.4; letter-spacing:1px; margin-top:${15 * ratio}px; text-align:center;">
                    DHRIQ TECHNOLOGY &bull; 2026
                </div>
            </div>
        </div>
    `;
}


else if (style === 'style4') {
    const p = labelPayload.style4;
    const isVert = canvas.height > canvas.width;
    const ratio = isVert ? (canvas.height / 500) : (canvas.width / 500) || 1;
    const d = p.data;
    const e = p.elements;

    // --- RESET & FLEX SECTION ---
    h1.style.display = "flex";
    h1.style.flexDirection = "column";
    h1.style.alignItems = "center";
    h1.style.justifyContent = "center";
    h1.style.position = "absolute";
    h1.style.left = "0px";
    h1.style.top = "0px";
    h1.style.width = isVert ? canvas.height + "px" : "100%";
    h1.style.height = isVert ? canvas.width + "px" : "100%";
    
    // Vertical Rotation Correction
    h1.style.transformOrigin = "top left";
    h1.style.transform = isVert ? `rotate(90deg) translateY(-${canvas.width}px)` : "none";

    canvas.style.backgroundColor = p.canvas.background;
    h1.innerHTML = `
        <div style="text-align:center; font-family: sans-serif; width: 100%;">
            <div style="color:${e.brand.color}; font-size:${e.brand.fontSize * ratio}px; font-weight:900; line-height:1;">
                ${d.brand_name}<span style="font-size:${(e.brand.fontSize/6) * ratio}px; vertical-align:top;">${d.brand_suffix}</span>
            </div>
            <div style="display: flex; align-items: center; justify-content: center; margin-top: ${10 * ratio}px;">
                <div style="width: ${e.accent_line.width * ratio}px; height: ${e.accent_line.height * ratio}px; background: ${e.accent_line.color}; margin-right: ${10 * ratio}px;"></div>
                <div style="color:${e.tagline.color}; font-size:${e.tagline.fontSize * ratio}px; font-weight:700; text-transform:uppercase; white-space: nowrap;">
                    ${d.tagline_text}
                </div>
                <div style="width: ${e.accent_line.width * ratio}px; height: ${e.accent_line.height * ratio}px; background: ${e.accent_line.color}; margin-left: ${10 * ratio}px;"></div>
            </div>
        </div>`;
}


  else if (style === 'style5') { // BEAUTIFIED ENVIRONMENT
    // 1. MASTER RESET & BACKGROUND
    canvas.style.backgroundImage = "url('https://images.unsplash.com/photo-1441974231531-c6227db76b6e?q=80&w=1200&auto=format&fit=crop')";
    canvas.style.backgroundSize = "cover";
    canvas.style.backgroundPosition = "center";

    // Clear all existing elements
    h1.innerHTML = ""; 
    h2.innerHTML = ""; 
    qr.style.display = "none"; 
    if (typeof img !== 'undefined' && img) img.style.display = "none";
    if (typeof priceTag !== 'undefined' && priceTag) priceTag.style.display = "none";
    if (typeof addr !== 'undefined' && addr) addr.style.display = "none";

    // 2. SCALE & ORIENTATION CHECK
    const isVert = canvas.height > canvas.width; 
    const ratio = isVert ? (canvas.height / 500) : (canvas.width / 500) || 1;

    // 3. CONTAINER POSITIONING (The Vertical Fix)
    h1.style.display = "flex";
    h1.style.flexDirection = "column";
    h1.style.alignItems = "center";
    h1.style.justifyContent = "center";
    h1.style.position = "absolute";
    h1.style.left = "0px";
    h1.style.top = "0px";
    h1.style.width = isVert ? canvas.height + "px" : "100%"; 
    h1.style.height = isVert ? canvas.width + "px" : "100%";
    h1.style.textAlign = "center";

    // 4. ROTATION (Top Left Pivot)
    h1.style.transformOrigin = "top left";
    if (isVert) {
        h1.style.transform = `rotate(90deg) translateY(-${canvas.width}px)`;
    } else {
        h1.style.transform = "none";
    }

    // 5. CONTENT RENDERING
    h1.innerHTML = `
        <div style="padding: 0 ${10 * ratio}px; box-sizing: border-box; font-family: sans-serif; width: 100%;">
            <div style="color:#ffffff; font-size:${50 * ratio}px; font-weight:700; line-height:1.1; margin-bottom:${10 * ratio}px; text-shadow: 0 0 15px rgba(0,0,0,0.8);">
                NATURE PRESERVE
            </div>
            
            <div style="display: flex; align-items: center; justify-content: center; margin-top: ${10 * ratio}px;">
                <div style="width: ${30 * ratio}px; height: ${2 * ratio}px; background: #ffffff; margin-right: ${10 * ratio}px;"></div>
                
                <div style="color:#f8f9fa; font-size:${18 * ratio}px; font-weight:600; text-transform:uppercase; letter-spacing:1px; text-shadow: 0 2px 10px rgba(0,0,0,0.7); line-height: 1.3; white-space: nowrap;">
                    Protecting our forests<br>for future generations
                </div>
                
                <div style="width: ${30 * ratio}px; height: ${2 * ratio}px; background: #ffffff; margin-left: ${10 * ratio}px;"></div>
            </div>

            <div style="color:#ffffff; font-size:${14 * ratio}px; font-weight:800; margin-top:${12 * ratio}px; letter-spacing: 2px; opacity: 0.8;">
                ESTABLISHED 2026
            </div>
        </div>
    `;
}



else if (style === 'style6') {
    const p = labelPayload.style6;
    const isVert = canvas.height > canvas.width;
    const ratio = isVert ? (canvas.height / 500) : (canvas.width / 500) || 1;
    const d = p.data;
    const e = p.elements;

    // --- RESET & FLEX SECTION ---
    h1.style.display = "flex";
    h1.style.flexDirection = "column";
    h1.style.alignItems = "center";
    h1.style.justifyContent = "center";
    h1.style.position = "absolute";
    h1.style.left = "0px";
    h1.style.top = "0px";
    h1.style.width = isVert ? canvas.height + "px" : "100%";
    h1.style.height = isVert ? canvas.width + "px" : "100%";
    
    h1.style.transformOrigin = "top left";
    h1.style.transform = isVert ? `rotate(90deg) translateY(-${canvas.width}px)` : "none";

    canvas.style.backgroundColor = p.canvas.background;
    h1.innerHTML = `
        <div style="font-family: sans-serif; text-align:center; width: 100%;">
            <div style="color:${e.title.textColor}; font-size:${e.title.fontSize * ratio}px; font-weight:900; letter-spacing:${1 * ratio}px; line-height:1; margin-bottom:${10 * ratio}px;">
                <span style="color:${e.title.primaryColor};">${d.brand_prefix}</span> 
                <span style="color:${e.title.secondaryColor};">${d.brand_middle}</span> 
                ${d.brand_suffix}
            </div>
            <div style="background:${e.price_tag.background}; color:${e.price_tag.color}; display:inline-block; padding:${5 * ratio}px ${15 * ratio}px; font-size:${e.price_tag.fontSize * ratio}px; font-weight:900; border-radius:${4 * ratio}px; margin-bottom:${5 * ratio}px;">
                ${d.price}
            </div>
            <div style="display: flex; align-items: center; justify-content: center; margin-top: ${10 * ratio}px;">
                <div style="width: 30px; height: 2px; background: ${e.footer.accentColor}; margin-right: 10px;"></div>
                <div style="color:${e.footer.textColor}; font-size:${e.footer.fontSize * ratio}px; font-weight:600; text-transform:uppercase; white-space: nowrap;">
                    ${d.tagline}
                </div>
                <div style="width: 30px; height: 2px; background: ${e.footer.accentColor}; margin-left: 10px;"></div>
            </div>
        </div>`;
}



}
// 5. DRAG & DROP + IMAGE UPLOAD
function handleGalleryUpload(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = (e) => { 
            // Save the image data to a unique global variable based on the style
            if (!window.templateImages) window.templateImages = {};
            window.templateImages[currentActiveStyle] = e.target.result;

            // Refresh ONLY the current active style
            loadTemplate(currentActiveStyle, null); 
        };
        reader.readAsDataURL(file);
    }
}

document.querySelectorAll('.draggable').forEach(el => {
    el.addEventListener('mousedown', (e) => {
        activeElement = el;
        initialX = e.clientX - activeElement.offsetLeft;
        initialY = e.clientY - activeElement.offsetTop;
        if (el.classList.contains('text-element')) lastSelectedTextElement = el;
        document.querySelectorAll('.draggable').forEach(d => d.style.outline = "none");
        activeElement.style.outline = "2px solid #3498db";
    });
});
document.addEventListener('mousemove', (e) => {
    if (activeElement) {
        activeElement.style.left = (e.clientX - initialX) + "px";
        activeElement.style.top = (e.clientY - initialY) + "px";
    }
});
document.addEventListener('mouseup', () => activeElement = null);



function addLiveField() {
    // 1. Create the element
    const field = document.createElement('div');
    
    // 2. Set classes for your existing drag logic
    field.className = 'draggable text-element';
    
    // 3. Make it editable directly on the screen
    field.contentEditable = "true";
    field.innerText = "Click to type...";
    
    // 4. Style it so the user can see it
    field.style.cssText = `
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        padding: 5px;
        min-width: 100px;
        border: 1px dashed #3498db;
        color: #000;
        font-weight: bold;
        font-size: 20px;
        cursor: move;
        z-index: 999;
        background: rgba(255,255,255,0.5);
    `;

    // 5. Attach your drag logic
    field.addEventListener('mousedown', (e) => {
        // If they are typing, don't drag
        if (document.activeElement === field) return;
        
        activeElement = field;
        initialX = e.clientX - activeElement.offsetLeft;
        initialY = e.clientY - activeElement.offsetTop;
        lastSelectedTextElement = field;
        
        // Remove outlines from others and highlight this one
        document.querySelectorAll('.draggable').forEach(d => d.style.outline = "none");
        field.style.outline = "2px solid #3498db";
    });

    // Remove the dashed border when they click away (makes it look clean)
    field.addEventListener('blur', () => {
        field.style.border = "none";
        field.style.background = "transparent";
    });

    // Bring back the dashed border if they click to edit
    field.addEventListener('focus', () => {
        field.style.border = "1px dashed #3498db";
    });

    // 6. Add it to your canvas
    document.getElementById('canvas21').appendChild(field);
}


let qrGenerator = null;

function updateQRCode(text) {
    const qrContainer = document.getElementById("qrGroup");
    
    // Clear the placeholder image if it exists
    qrContainer.innerHTML = ""; 

    // Create the QR Code inside the container
    qrGenerator = new QRCode(qrContainer, {
        text: text || "https://google.com", // Default text if empty
        width: 150,
        height: 150,
        colorDark : "#000000",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });

    // Ensure the generated canvas/image inside QR group stays draggable
    const qrImg = qrContainer.querySelector('img') || qrContainer.querySelector('canvas');
    if(qrImg) qrImg.style.width = "100%"; 
}


// ==========================================
// STYLE 5 DYNAMIC VALIDATION & POPUP
// ==========================================

let userUploadedBG = null; 

function handleBackgroundUpload(event) {
    const file = event.target.files[0];
    const canvas = document.getElementById("canvas21");
    
    // 1. Define the size mapping
    const sizes = { 
        "2.1": {w: 500, h: 250}, 
        "2.9": {w: 592, h: 250}, 
        "4.2": {w: 800, h: 600} 
    };

    // 2. Identify the active template based on canvas width
    const currentW = canvas.offsetWidth;
    const currentH = canvas.offsetHeight;
    let sizeLabel = "Unknown";
    let targetData = {w: currentW, h: currentH};

    for (let key in sizes) {
        if (Math.abs(sizes[key].w - currentW) < 10) {
            sizeLabel = key;
            targetData = sizes[key];
            break;
        }
    }

    if (file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.src = e.target.result;

            img.onload = function() {
                const imgW = img.width;
                const imgH = img.height;
                
                const isCanvasVertical = targetData.h > targetData.w;
                const isImageVertical = imgH > imgW;
                const frameType = isCanvasVertical ? "Vertical" : "Horizontal";
                const imgType = isImageVertical ? "Vertical" : "Horizontal";

                // --- VALIDATION: ORIENTATION & SIZE ---
                const targetRatio = targetData.w / targetData.h;
                const imageRatio = imgW / imgH;

                // Check if Orientation or Proportion is wrong (10% tolerance)
                if (isCanvasVertical !== isImageVertical || Math.abs(targetRatio - imageRatio) > 0.1) {
                    
                    // The specific message format you requested
                    const errorMessage = `
                        <div style="font-size:18px; margin-bottom:10px;">⚠️ <b>Invalid Image Dimensions</b></div>
                        <div style="background:rgba(0,0,0,0.2); padding:10px; border-radius:8px;">
                            ℹ️ Size must be <b>${targetData.w} × ${targetData.h} px</b> (${frameType})<br>
                            Got <b>${imgW} × ${imgH} px</b> (${imgType})
                        </div>
                        <div style="margin-top:10px; font-size:12px; opacity:0.9;">
                            Please crop your image to match the <b>${sizeLabel}"</b> template requirements.
                        </div>
                    `;
                    
                    showTopWarning(errorMessage);
                    event.target.value = ""; 
                    return;
                }

                // --- SUCCESS: APPLY IMAGE ---
                userUploadedBG = e.target.result;
                canvas.style.backgroundImage = `url('${userUploadedBG}')`;
                canvas.style.backgroundSize = "cover";
                canvas.style.backgroundPosition = "center";
                event.target.value = ""; 
            };
        };
        reader.readAsDataURL(file);
    }
}

/**
 * Renders the error popup at the top of the UI
 */
function showTopWarning(message) {
    let warningDiv = document.getElementById("style5-warning");
    
    if (!warningDiv) {
        warningDiv = document.createElement("div");
        warningDiv.id = "style5-warning";
        // Modern "Glassmorphism" Style: Dark blur, rounded, subtle border
        warningDiv.style = `
            position: fixed; 
            top: -100px; 
            left: 50%; 
            transform: translateX(-50%); 
            background: rgba(44, 62, 80, 0.95); 
            backdrop-filter: blur(10px);
            color: white; 
            padding: 16px 24px; 
            border-radius: 16px; 
            z-index: 10000; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.3); 
            transition: all 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55); 
            font-family: 'Segoe UI', Roboto, sans-serif; 
            border: 1px solid rgba(255,255,255,0.1);
            min-width: 380px;
        `;
        document.body.appendChild(warningDiv);
    }

    warningDiv.innerHTML = message;
    warningDiv.style.top = "30px"; // Slides down to a floating position
    warningDiv.style.opacity = "1";

    // Smooth exit
    setTimeout(() => {
        warningDiv.style.top = "-150px";
        warningDiv.style.opacity = "0";
    }, 6000);
}




document.getElementById('confirmTemplateBtn').addEventListener('click', function() {
    const canvasElement = document.getElementById("canvas21");
    const imagePreview = document.getElementById('imagePreview'); 
    const templateModal = document.getElementById('templateModal'); 
    
    // 1. DATASET CAPTURE - Get the exact locked dimensions we set at start
    const finalW = parseInt(canvasElement.width);
    const finalH = parseInt(canvasElement.height);

    // 2. HIDE UI HANDLES
    const uiElements = document.querySelectorAll('#resizer, #uploadBtn, .draggable');
    uiElements.forEach(el => {
        el.dataset.oldDisplay = el.style.display;
        el.style.outline = "none"; 
        if (el.id === 'resizer' || el.id === 'uploadBtn') el.style.display = 'none';
    });

    // 3. PRECISION CAPTURE (Fixes the 802x601 error)
    html2canvas(canvasElement, {
        useCORS: true,
        scale: 1, 
        width: finalW,   // Forces exact pixel width
        height: finalH,  // Forces exact pixel height
        logging: false,
        backgroundColor: "#ffffff" 
    }).then(canvasImage => {
        
        // 4. RESTORE UI FOR NEXT TIME
        uiElements.forEach(el => {
            if (el.id === 'resizer' || el.id === 'uploadBtn') {
                el.style.display = el.dataset.oldDisplay || 'block';
            }
        });

        // 5. THE FIX: Transfer to Main Container
        const finalDataURL = canvasImage.toDataURL("image/png");
        
        if (imagePreview) {
            imagePreview.src = finalDataURL;
            imagePreview.style.display = 'block'


        // This turns the template into a "Virtual File" (The Payload)
            canvasImage.toBlob((blob) => {
                window.myTemplateBlob = blob; 
                console.log("📦 Payload captured from Template Designer");
            }, 'image/png');
            // ---------------------------- 


   
            // Sync main UI text displays
            const wDisplay = document.getElementById('imageWidth');
            const hDisplay = document.getElementById('imageHeight');
            if (wDisplay) wDisplay.textContent = finalW;
            if (hDisplay) hDisplay.textContent = finalH;
        }

        // 6. AUTO-CLOSE MODAL
        if (templateModal) templateModal.style.display = 'none';

        showTopWarning("✅ Template applied! Ready for upload.");

        // 7. AUTO-UPDATE UI (Payload is ready)
        // This triggers your validation logic so the "Send" buttons light up
        if (typeof checkSizeAgainstRequirement === "function") {
            checkSizeAgainstRequirement();
        }
    });
});


// --- DRAG, RESIZE & STOP LOGIC ---
let dragging = false;
let resizing = false;
let startX, startY, startW, startH, offsetX, offsetY;

function startDragging(e) {
    // 1. Prevent "stickiness" by stopping default browser drag behavior
    if (e.target.id === 'resizer' || e.target.id === 'uploadBtn') return;
    
    const imgEl = document.getElementById('imageGroup');
    dragging = true;
    
    // Calculate offset so the image doesn't "jump" to the cursor corner
    offsetX = e.clientX - imgEl.offsetLeft;
    offsetY = e.clientY - imgEl.offsetTop;

    e.preventDefault(); 
}

function startResizing(e) {
    e.preventDefault();
    e.stopPropagation(); 
    resizing = true;
    
    startX = e.clientX;
    startY = e.clientY;
    
    const imgEl = document.getElementById('imageGroup');
    startW = imgEl.offsetWidth;
    startH = imgEl.offsetHeight;
}

// Global Mouse Move
window.onmousemove = (e) => {
    const imgEl = document.getElementById('imageGroup');
    if (!imgEl) return;

    if (dragging) {
        imgEl.style.right = 'auto'; 
        imgEl.style.bottom = 'auto';
        imgEl.style.left = (e.clientX - offsetX) + 'px';
        imgEl.style.top = (e.clientY - offsetY) + 'px';
    }

    if (resizing) {
        imgEl.style.right = 'auto';
        imgEl.style.bottom = 'auto';

        let newWidth = startW + (e.clientX - startX);
        let newHeight = startH + (e.clientY - startY);

        // Style 3 Circle Constraint
        if (imgEl.style.borderRadius === "50%") {
            let size = Math.max(newWidth, 50); 
            imgEl.style.width = size + 'px';
            imgEl.style.height = size + 'px';
        } else {
            if (newWidth > 50) imgEl.style.width = newWidth + 'px';
            if (newHeight > 50) imgEl.style.height = newHeight + 'px';
        }
    }
};

// --- THE CRITICAL FIX FOR THE STICKY CURSOR ---
window.onmouseup = () => {
    dragging = false;
    resizing = false;
};

// Also stop if mouse leaves the browser window
window.onmouseleave = () => {
    dragging = false;
    resizing = false;
};






// Function to show the editor with the current payload
function showApiEditor() {
    const editor = document.getElementById('apiModal');
    const textarea = document.getElementById('apiTextarea');
    
    // Fill textarea with the current labelPayload object formatted as JSON
    textarea.value = JSON.stringify(labelPayload, null, 4);
    editor.style.display = 'flex';
}

function closeApiEditor() {
    document.getElementById('apiModal').style.display = 'none';
}

// Function to take edited JSON and update the global payload and UI
function applyApiChanges() {
    const textarea = document.getElementById('apiTextarea');
    try {
        const newData = JSON.parse(textarea.value);
        labelPayload = newData; 

        // Close the modal
        closeApiEditor();

        // RE-RENDER THE CURRENT STYLE
        // Because we updated loadTemplate in Step 1, 
        // currentActiveStyle will now correctly be 'style4' if you are on style 4.
        loadTemplate(currentActiveStyle); 
        
    } catch (e) {
        alert("JSON Error: " + e.message);
    }
}


</script>



     </body>
</html> 
