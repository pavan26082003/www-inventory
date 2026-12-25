<?php 
$node_ids = ['FFFFFFFFFFFFFFFF7EC2000000005200']; 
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
  width: 300px;
  height: 300px;
  border-radius: 6px;
  position: relative;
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
  margin-left: -35px;
  background: none;
  border: none;
  color: white;
  font-size: 10px;
  width: 100px;
  height: 60px;
  margin-bottom: 15px;
}

.icon-upload-label i {
  font-size: 24px;
  margin-bottom: 5px;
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
  top: 0; left: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
}

.icon-dropdown-wrapper .dropdown-icon {
  font-size: 24px;
  color: white;
}

.icon-dropdown-wrapper .dropdown-text {
  margin-top: 5px;
  font-size: 9px;
  text-align: center;
  color: white;
  pointer-events: none;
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
  margin-left: -35px;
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
</style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar"><span style="font-weight:bold; margin-right:-20px;">Label Designer</span></nav>

<div class="container">
  <!-- LEFT PANEL -->
  <div class="left-panel">
    <button id="openProductModal" class="icon-only-button" 
        style="display:flex; flex-direction:column; align-items:center; justify-content:center;">
      <i class="bi bi-box"></i>
      <span style="font-size:8px;">View Product Info</span>
    </button>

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
      <span style="font-size:8px">Upload Image</span>
    </label>
    <input type="file" id="imageUpload" accept="image/*" style="display:none;">

    <!-- Clear Image Button -->
    <button type="button" id="clearImageBtn" class="clear-image-btn" style="display:none;">
      <i class="bi bi-trash"></i>
      <span style="font-size:8px">Clear Image</span>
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

    <div class="icon-dropdown-wrapper">
      <i class="bi bi-menu-up dropdown-icon"></i>
      <div class="dropdown-text">Select Node</div>
      <select id="nodeSelect" required>
        <option value="">Select Node</option>
        <?php foreach ($node_ids as $id): ?>
          <option value="<?= htmlspecialchars($id) ?>"><?= htmlspecialchars($id) ?></option>
        <?php endforeach; ?>
        <option value="FFFFFFFFFFFFFFFF7EC200000005E800">Default Node</option>
      </select>
    </div>
    
    <!-- Size Requirements Info -->
    <div id="sizeInfo" class="size-info">
      <div><strong>Required Size:</strong></div>
      <div id="sizeText">-</div>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="right-panel">
    <div class="preview-container-outer">
      <div class="preview-container">
        <img id="imagePreview" style="border: 2px solid black; margin-left:-250px;" src="#" alt="Preview">
      </div>
      
      <div style="margin-right:-570px; margin-bottom:350px;">
        <div style="font-size:10px; color:white;">Width: <span id="imageWidth">0</span> px</div>
        <div style="font-size:10px; color:white;">Height: <span id="imageHeight">0</span> px</div>
        <div id="requiredDimensions" class="dimension-display" style="display:none;">
          Required: <span id="requiredSizeText">-</span>
        </div>
      </div>
    </div>
 
    <div class="button-group">  
      <button type="button" id="validateBtn"><i class="bi bi-check-circle"></i> Validate</button>
      <button type="button" id="saveBtn" disabled><i class="bi bi-save"></i> Save</button>
    </div>
  </div>
</div>

<!-- Product Modal -->
<div id="productModal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h4 style="margin-bottom:10px; font-weight:bold;">Product Information</h4>
    <p><strong>Model Name:</strong> <?= htmlspecialchars($modelname ?? '') ?></p>
    <p><strong>Model No:</strong> <?= htmlspecialchars($modelno ?? '') ?></p>
    <p><strong>Product Name:</strong> <?= htmlspecialchars($category ?? '') ?></p>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
let uploadedImage = null;
let currentRotation = 0;
let isImageValid = false;
let selectedInchSize = null;

// Dimension requirements for each inch size
const sizeRequirements = {
    "2.1": { width: 200, height: 500, text: "200 × 500 px" },
    "2.9": { width: 250, height: 592, text: "250 × 592 px" },
    "4.2": { width: 800, height: 600, text: "800 × 600 px" }
};

// DOM Elements
const imageUpload = document.getElementById('imageUpload');
const imagePreview = document.getElementById('imagePreview');
const frameType = document.getElementById('frameType');
const inchSize = document.getElementById('inchSize');
const validateBtn = document.getElementById('validateBtn');
const saveBtn = document.getElementById('saveBtn');
const nodeSelect = document.getElementById('nodeSelect');
const clearImageBtn = document.getElementById('clearImageBtn');
const sizeInfo = document.getElementById('sizeInfo');
const sizeText = document.getElementById('sizeText');
const requiredDimensions = document.getElementById('requiredDimensions');
const requiredSizeText = document.getElementById('requiredSizeText');

// Modal
$("#openProductModal").click(() => $("#productModal").fadeIn());
$(".close").click(() => $("#productModal").fadeOut());
$(window).click(e => { if($(e.target).is("#productModal")) $("#productModal").fadeOut(); });

// Inch Size Selection
inchSize.addEventListener('change', () => {
    selectedInchSize = inchSize.value;
    
    if (selectedInchSize && sizeRequirements[selectedInchSize]) {
        const req = sizeRequirements[selectedInchSize];
        sizeText.textContent = req.text;
        sizeInfo.classList.add('show');
        requiredSizeText.textContent = req.text;
        requiredDimensions.style.display = 'block';
        
        // If image is already uploaded, check if it matches the selected size
        if (uploadedImage) {
            checkSizeAgainstRequirement();
        }
    } else {
        sizeInfo.classList.remove('show');
        requiredDimensions.style.display = 'none';
    }
    
    // Reset validation
    isImageValid = false;
    saveBtn.disabled = true;
});

// Image Upload
imageUpload.addEventListener('change', e => {
    const file = e.target.files[0];
    if (!file || !file.type.startsWith('image/')) return;

    // Check if size is selected first
    if (!selectedInchSize) {
        alert("⚠️ Please select a label size first!");
        imageUpload.value = "";
        return;
    }

    const reader = new FileReader();
    reader.onload = event => {
        uploadedImage = new Image();
        uploadedImage.onload = () => {
            // Set width & height dynamically
            document.getElementById('imageWidth').textContent = uploadedImage.width;
            document.getElementById('imageHeight').textContent = uploadedImage.height;

            // Size validation against selected inch size
            if (!checkSizeAgainstRequirement()) {
                return;
            }

            imagePreview.src = event.target.result;
            imagePreview.style.display = 'block';
            currentRotation = 0;
            imagePreview.style.transform = 'rotate(0deg)';
            isImageValid = false;
            saveBtn.disabled = true;
            
            // Show clear image button
            clearImageBtn.style.display = 'flex';
        };
        uploadedImage.src = event.target.result;
    };
    reader.readAsDataURL(file);
});

// Clear Image Function
clearImageBtn.addEventListener('click', () => {
    // Reset all image-related elements
    imageUpload.value = "";
    uploadedImage = null;
    imagePreview.src = "#";
    imagePreview.style.display = 'none';
    
    // Reset dimensions display
    document.getElementById('imageWidth').textContent = 0;
    document.getElementById('imageHeight').textContent = 0;
    
    // Reset rotation
    currentRotation = 0;
    imagePreview.style.transform = 'rotate(0deg)';
    
    // Reset validation state
    isImageValid = false;
    saveBtn.disabled = true;
    
    // Hide clear button
    clearImageBtn.style.display = 'none';
    
    // Show confirmation message
    alert("🗑️ Image cleared successfully!");
});

// Function to check image size against requirement
function checkSizeAgainstRequirement() {
    if (!selectedInchSize || !uploadedImage || !sizeRequirements[selectedInchSize]) return false;
    
    const req = sizeRequirements[selectedInchSize];
    if (uploadedImage.width !== req.width || uploadedImage.height !== req.height) {
        alert(`❌ Image size must be exactly ${req.text} for ${selectedInchSize} inch label.\nYour image: ${uploadedImage.width}x${uploadedImage.height}px`);
        imageUpload.value = "";
        uploadedImage = null;
        imagePreview.style.display = 'none';
        document.getElementById('imageWidth').textContent = 0;
        document.getElementById('imageHeight').textContent = 0;
        clearImageBtn.style.display = 'none';
        isImageValid = false;
        saveBtn.disabled = true;
        return false;
    } else {
        alert(`✅ Size is valid for ${selectedInchSize} inch label! Click Validate to check colors.`);
        return true;
    }
}

// Frame Type change
frameType.addEventListener('change', () => {
    if (!uploadedImage) return;
    const selected = frameType.value;
    if (selected === 'Vertical') currentRotation = 0;
    else if (selected === 'Horizontal') currentRotation = 90;
    else if (selected === 'Rotate') currentRotation = (currentRotation + 90) % 360;
    imagePreview.style.transform = `rotate(${currentRotation}deg)`;
});

// Color Validation
function isAllowedColor(r,g,b){
    const tolerance = 60;
    const allowedColors = [
        [255,255,255],[0,0,0],[255,0,0],[255,255,0],[255,200,180],
        [255,165,0],[175,89,85],[201,159,110],[255,204,0],[51,51,51],
        [204,0,0],[102,102,102],[255,51,51],[153,0,0],[255,102,0],
        [255,128,0],[255,51,0],[204,51,0],[255,204,102],[255,153,51],
        [255,178,102],[153,51,0],[255,119,0],[255,191,128],[166,25,21],
        [213,43,30],[244,195,0],[255,235,136],[217,217,217],[255,191,0],
        [218,165,32],[183,65,14]
    ];
    return allowedColors.some(([ar,ag,ab]) =>
        Math.abs(r-ar)<=tolerance && Math.abs(g-ag)<=tolerance && Math.abs(b-ab)<=tolerance
    );
}

// Validate button click
validateBtn.addEventListener('click', () => {
    if (!selectedInchSize) {
        alert("⚠️ Please select a label size first!");
        return;
    }
    
    if (!uploadedImage) {
        alert("⚠️ Upload an image first.");
        return;
    }

    // First check size again
    if (!checkSizeAgainstRequirement()) {
        return;
    }

    // Then check colors
    const canvas = document.createElement('canvas');
    canvas.width = uploadedImage.width;
    canvas.height = uploadedImage.height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(uploadedImage, 0, 0);
    const data = ctx.getImageData(0, 0, canvas.width, canvas.height).data;

    for (let i = 0; i < data.length; i += 4) {
        const [r,g,b] = [data[i], data[i+1], data[i+2]];
        if (!isAllowedColor(r,g,b)) {
            alert(`❌ Invalid color found: (${r}, ${g}, ${b})`);
            saveBtn.disabled = true;
            return;
        }
    }
    alert("✅ Colors are valid!");
    isImageValid = true;
    saveBtn.disabled = !nodeSelect.value;
});

// Node selection change
nodeSelect.addEventListener('change', () => {
    if (isImageValid && uploadedImage && selectedInchSize) {
        saveBtn.disabled = false;
    } else {
        saveBtn.disabled = true;
    }
});

// Save button click
saveBtn.addEventListener('click', () => {
    if (!selectedInchSize) {
        alert("⚠️ Please select a label size!");
        return;
    }
    
    if (!uploadedImage) {
        alert("⚠️ Upload an image first!");
        return;
    }
    
    if (!isImageValid) {
        alert("⚠️ Please validate the image first!");
        return;
    }
    
    if (!nodeSelect.value) {
        alert("⚠️ Please select a node!");
        return;
    }
    
    alert(`💾 Save clicked for ${selectedInchSize} inch label! Implement AJAX here.`);
    // Here you would typically send data via AJAX:
    // const formData = new FormData();
    // formData.append('inch_size', selectedInchSize);
    // formData.append('frame_type', frameType.value);
    // formData.append('node_id', nodeSelect.value);
    // formData.append('image', imageUpload.files[0]);
    // ... AJAX call ...
});
</script>
</body>
</html>