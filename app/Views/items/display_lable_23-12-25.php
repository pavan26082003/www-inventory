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

/* Conversion Modal */
.conversion-modal-content {
  background-color: #f9f9f9;
  margin: 10% auto;
  padding: 20px;
  border-radius: 8px;
  border: 1px solid #ddd;
  width: 60%;
  max-width: 500px;
  position: relative;
  box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.conversion-options {
  display: flex;
  gap: 20px;
  margin: 20px 0;
  justify-content: center;
}

.conversion-mode {
  background: white;
  border: 2px solid #ddd;
  border-radius: 8px;
  padding: 15px;
  width: 200px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
}

.conversion-mode:hover {
  border-color: #2196F3;
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.conversion-mode.selected {
  border-color: #2196F3;
  background-color: #f0f8ff;
}

.conversion-mode h4 {
  margin-top: 0;
  color: #0d47a1;
}

.color-samples {
  display: flex;
  justify-content: center;
  gap: 8px;
  margin: 10px 0;
}

.color-sample {
  width: 20px;
  height: 20px;
  border-radius: 50%;
  border: 1px solid #ccc;
}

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

<!-- Conversion Modal -->
<div id="conversionModal" class="modal">
  <div class="conversion-modal-content">
    <span class="close-conversion">&times;</span>
    <h3 style="text-align:center; color:#0d47a1;">Convert to Valid Image</h3>
    <p style="text-align:center; margin-bottom:20px;">Invalid colors detected. Choose a conversion mode:</p>
    
    <div class="conversion-options">
      <div class="conversion-mode" data-mode="1">
        <h4>Mode 1</h4>
        <div class="color-samples">
          <div class="color-sample" style="background-color:#FFFFFF;" title="White"></div>
          <div class="color-sample" style="background-color:#000000;" title="Black"></div>
          <div class="color-sample" style="background-color:#FFFF00;" title="Yellow"></div>
          <div class="color-sample" style="background-color:#FF0000;" title="Red"></div>
        </div>
        <p style="font-size:12px;">Converts to: White, Black, Yellow, Red</p>
        <button class="apply-mode-btn" data-mode="1" style="margin-top:10px;">Apply Mode 1</button>
      </div>
      
      <div class="conversion-mode" data-mode="2">
        <h4>Mode 2</h4>
        <div class="color-samples">
          <div class="color-sample" style="background-color:#FFFFFF;" title="White"></div>
          <div class="color-sample" style="background-color:#000000;" title="Black"></div>
          <div class="color-sample" style="background-color:#FFA500;" title="Orange"></div>
          <div class="color-sample" style="background-color:#FFD700;" title="Gold"></div>
        </div>
        <p style="font-size:12px;">Converts to: White, Black, Orange, Gold</p>
        <button class="apply-mode-btn" data-mode="2" style="margin-top:10px;">Apply Mode 2</button>
      </div>
    </div>
    
    <div style="text-align:center; margin-top:20px;">
      <button id="cancelConversion" style="background-color:#ccc; color:#333;">Cancel</button>
    </div>
  </div>
</div>

<script>
let uploadedImage = null;
let isImageValid = false;
let selectedInchSize = null;
let invalidColors = [];

// Allowed Colors (editable)
let allowedColors = [
    [255, 255, 255],  // White
    [0, 0, 0],        // Black
    [255, 0, 0],      // Red
    [255, 255, 0]     // Yellow
];

// Dimension requirements
const sizeRequirements = {
    "2.1": { width: 250, height: 500, text: "250 × 500 px" },
    "2.9": { width: 250, height: 592, text: "250 × 592 px" },
    "4.2": { width: 800, height: 600, text: "800 × 600 px" }
};

// DOM
const imageUpload = document.getElementById('imageUpload');
const imagePreview = document.getElementById('imagePreview');
const frameType = document.getElementById('frameType');
const inchSize = document.getElementById('inchSize');
const validateBtn = document.getElementById('validateBtn');
const saveBtn = document.getElementById('saveBtn');
const clearImageBtn = document.getElementById('clearImageBtn');

// Modal for color mismatch
function showColorPopup() {
    const uniqueColors = [...new Set(invalidColors.map(c => JSON.stringify(c)))].map(c => JSON.parse(c));

    let html = `
        <h3>Mismatched Colors Found</h3>
        <p>The image contains colors not matching your 4 allowed colors.<br>
           Select replacement for each mismatched color:</p>
        <div style='max-height:250px; overflow:auto;'>`;

    uniqueColors.forEach((c, index) => {
        html += `
            <div style="display:flex; justify-content:space-between; padding:6px; border-bottom:1px solid #ddd;">
                <span>RGB(${c[0]}, ${c[1]}, ${c[2]})</span>
                <select onchange="setReplaceColor('${c}', this.value)">
                    ${allowedColors.map((ac, i) =>
                        `<option value="${ac.join(',')}">RGB(${ac[0]},${ac[1]},${ac[2]})</option>`
                    ).join('')}
                </select>
            </div>
        `;
    });

    html += `</div>
        <br>
        <button onclick="applyReplacements()" style="padding:8px 20px; background:#007bff; color:white; border:none; border-radius:5px;">Apply</button>
        <button onclick="closePopup()" style="padding:8px 20px; margin-left:10px;">Close</button>
    `;

    const box = document.createElement("div");
    box.id = "colorPopup";
    box.style.position = "fixed";
    box.style.top = "15%";
    box.style.left = "30%";
    box.style.width = "40%";
    box.style.background = "#fff";
    box.style.padding = "20px";
    box.style.borderRadius = "10px";
    box.style.boxShadow = "0 0 20px rgba(0,0,0,0.4)";
    box.innerHTML = html;

    document.body.appendChild(box);

    // Map to store replacements
    window.colorReplacementMap = {};
}




function setReplaceColor(original, replacement) {
    window.colorReplacementMap[original] = replacement;
}

function applyReplacements() {
    // Check if user selected for all mismatches
    const uniqueColors = [...new Set(invalidColors.map(c => JSON.stringify(c)))];

    for (let c of uniqueColors) {
        if (!window.colorReplacementMap[c]) {
            alert("Please choose replacement for all mismatched colors.");
            return;
        }
    }

    alert("Replacements saved! Validate again to proceed.");
    closePopup();
}






function closePopup() {
    let box = document.getElementById("colorPopup");
    if (box) box.remove();
}

function rgbToHex(arr) {
    return "#" + arr.map(v => v.toString(16).padStart(2, '0')).join('');
}

function hexToRGB(hex) {
    const bigint = parseInt(hex.substring(1), 16);
    return [
        (bigint >> 16) & 255,
        (bigint >> 8) & 255,
        bigint & 255
    ];
}

function updateAllowedColor(index, hex) {
    allowedColors[index] = hexToRGB(hex);
}

// Inch Size Change
inchSize.addEventListener("change", () => {
    selectedInchSize = inchSize.value;
    isImageValid = false;
    saveBtn.disabled = true;
});

// Load Image in Preview (Original Size)
imageUpload.addEventListener('change', e => {
    const file = e.target.files[0];
    if (!file || !file.type.startsWith('image/')) return;

    const reader = new FileReader();
    reader.onload = function(event) {
        uploadedImage = new Image();
        uploadedImage.onload = function() {
            
            imagePreview.src = uploadedImage.src;
            imagePreview.style.display = "block";

            imagePreview.style.width = uploadedImage.width + "px";
            imagePreview.style.height = uploadedImage.height + "px";

            document.getElementById("imageWidth").textContent = uploadedImage.width;
            document.getElementById("imageHeight").textContent = uploadedImage.height;

            clearImageBtn.style.display = "flex";
            isImageValid = false;
            saveBtn.disabled = true;
        };
        uploadedImage.src = event.target.result;
    };
    reader.readAsDataURL(file);
});

// Validate Image Colors + Size
validateBtn.addEventListener("click", () => {
    if (!uploadedImage) return alert("Upload an image first!");

    const canvas = document.createElement("canvas");
    canvas.width = uploadedImage.width;
    canvas.height = uploadedImage.height;
    const ctx = canvas.getContext("2d");
    ctx.drawImage(uploadedImage, 0, 0);

    const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
    invalidColors = [];

    for (let i = 0; i < imgData.length; i += 4) {
        const pixel = [imgData[i], imgData[i + 1], imgData[i + 2]];

        const match = allowedColors.some(c =>
            c[0] === pixel[0] && c[1] === pixel[1] && c[2] === pixel[2]
        );

        if (!match) invalidColors.push(pixel);
    }

    if (invalidColors.length > 0) {
        showColorPopup();
        saveBtn.disabled = true;
        isImageValid = false;
        return;
    }

    // Check size requirement
    if (selectedInchSize) {
        const req = sizeRequirements[selectedInchSize];
        if (uploadedImage.width !== req.width || uploadedImage.height !== req.height) {
            alert(`Image size mismatch! Required ${req.text}`);
            saveBtn.disabled = true;
            isImageValid = false;
            return;
        }
    }

    alert("Image is valid!");
    saveBtn.disabled = false;
    isImageValid = true;
});

// Clear Image
clearImageBtn.addEventListener("click", () => {
    imagePreview.src = "";
    imagePreview.style.display = "none";
    clearImageBtn.style.display = "none";
    uploadedImage = null;
    saveBtn.disabled = true;
    isImageValid = false;
});
</script>
</body>
</html>