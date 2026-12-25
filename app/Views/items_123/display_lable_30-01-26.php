<?php 
//$node_ids = ['FFFFFFFFFFFFFFFF7EC2000000005200']; 
?>
<!DOCTYPE html>
<html>
<head>
    <title>Label Designer</title>
    
    <!-- External Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    
    <style>
        /* ===============================
           CSS VARIABLES & GLOBAL STYLES
           =============================== */
        :root {
            --primary-blue: #2196F3;
            --primary-navy: #0d47a1;
            --success-green: #28a745;
            --warning-yellow: #ffc107;
            --danger-red: #dc3545;
            --dark-indigo: #1e293b;
            --light-gray: #f1f5f9;
            --text-dark: #2c3e50;
            --text-light: #64748b;
        }

        body {
            font-family: 'Segoe UI', 'Inter', sans-serif;
            background: linear-gradient(135deg, #e3f2fd, #ffffff);
            margin: 0;
            overflow-x: hidden;
        }

        /* ===============================
           NAVBAR STYLES
           =============================== */
        .navbar {
            width: 100%;
            height: 60px;
            background: rgba(255, 255, 255, 0.9) !important;
            backdrop-filter: blur(10px);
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
            background: linear-gradient(to right, #1e293b, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* ===============================
           CONTAINER & LAYOUT
           =============================== */
        .container {
            display: flex;
            width: 100%;
            height: calc(100vh - 50px);
        }

        .left-panel {
            width: 100px;
            background: rgba(255, 255, 255, 0.8) !important;
            backdrop-filter: blur(12px);
            padding-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            border-right: 1px solid rgba(59, 130, 246, 0.2);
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
            background-color: #f1f5f9 !important;
            background-image: radial-gradient(#cbd5e1 0.5px, transparent 0.5px);
            background-size: 20px 20px;
            position: relative;
            overflow: hidden;
        }

        /* ===============================
           PREVIEW AREA
           =============================== */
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
            position: relative;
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

        /* ===============================
           BUTTONS & CONTROLS
           =============================== */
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
            width: 95px !important;
            height: 85px !important;
            border-radius: 12px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 4px;
        }

        .icon-only-button:hover,
        .icon-upload-label:hover,
        .icon-dropdown-wrapper:hover {
            background: rgba(59, 130, 246, 0.1) !important;
            color: #3b82f6 !important;
        }

        .action-button {
            height: 34px !important;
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

        .buttons-container {
            display: grid;
            grid-template-columns: repeat(3, 160px);
            gap: 8px;
            padding: 15px 28px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            margin-top: 10px;
        }

        /* ===============================
           NODE STATUS & DISPLAY
           =============================== */
        .selected-node-display {
            position: fixed;
            top: 80px;
            right: 30px;
            background: rgba(255, 255, 255, 0.9) !important;
            backdrop-filter: blur(8px);
            padding: 20px;
            border-radius: 16px;
            border: 1px solid #e2e8f0 !important;
            border-left: 6px solid #3b82f6 !important;
            box-shadow: 0 15px 35px rgba(15, 23, 42, 0.1) !important;
            min-width: 320px;
            max-width: 450px;
            z-index: 2000;
            font-family: 'Inter', -apple-system, sans-serif;
            color: #1e293b;
            line-height: 1.5;
        }

        .status-online {
            color: #0a9b1f;
            font-weight: 600;
        }

        .status-offline {
            color: #d11a1a;
            font-weight: 600;
        }

        /* ===============================
           MODALS & POPUPS
           =============================== */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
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

        /* ===============================
           TEMPLATE MODAL
           =============================== */
        #templateModal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(15px);
        }

        /* ===============================
           RESPONSIVE & UTILITY
           =============================== */
        .rotate-content-sideways {
            transform: rotate(-90deg);
            transform-origin: center;
            white-space: nowrap;
            width: auto !important;
        }

        .dimension-display {
            font-size: 11px;
            color: white;
            background: rgba(0, 0, 0, 0.6);
            padding: 3px 8px;
            border-radius: 4px;
            margin-top: 5px;
        }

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

        .refresh-button {
            background: #3b82f6 !important;
            color: white !important;
            border: none !important;
            border-radius: 10px !important;
            padding: 12px 28px !important;
            min-width: 180px;
            height: 50px;
            font-weight: 900 !important;
            text-transform: uppercase;
            font-size: 13px !important;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 5px 0 #2563eb;
        }

        /* ===============================
           BUTTON COLOR SCHEME
           =============================== */
        #validateBtn { background: #0891b2; color: white; }
        #resetBtn   { background: #64748b; color: white; }
        #applyBtn   { background: #2563eb; color: white; }
        #downloadBtn { background: #7c3aed; color: white; }
        #previewBtn  { background: #0f172a; color: white; }
        #saveBtn     { background: #059669; color: white; }
        #generateApiBtn { background: #6366f1 !important; color: white !important; }

        #saveBtn:disabled {
            background: #e2e8f0;
            color: #94a3b8;
            cursor: not-allowed;
            box-shadow: none;
        }
    </style>
</head>

<body>
    <!-- ===============================
         NAVIGATION BAR
         =============================== -->
    <nav class="navbar">
        <div class="brand-container">
            <i class="bi bi-layers-half" style="font-size: 20px; color: #3b82f6;"></i>
            <span class="brand-text">Label Designer</span>
        </div>
        <img src="https://efactor.tech/files/brand_logo/karat_infinity.jpeg" 
             alt="Karat Infinity" 
             style="height: 65px; width: auto; image-rendering: high-quality; object-fit: contain;">
    </nav>

    <!-- ===============================
         NODE STATUS DISPLAY
         =============================== -->
    <div id="selectedNodeDisplay" class="selected-node-display">
        <span class="label">SELECTED NODE:</span>
        <span id="selectedNodeValue" class="value">No node selected</span>
        <span id="selectedNodeStatus" class="status"></span>
    </div>

    <!-- ===============================
         STATUS MESSAGE
         =============================== -->
    <div id="statusMessage" class="status-message">
        <i class="bi bi-info-circle"></i>
        <span id="statusMessageText">Select a node to proceed</span>
    </div>

    <!-- ===============================
         NODE BADGE (Hidden by default)
         =============================== -->
    <div id="nodeBadge" class="node-badge" style="display:none;">
        <span id="nodeIdText"></span>
        <span id="nodeStatusText"></span>
    </div>

    <!-- ===============================
         MAIN CONTAINER
         =============================== -->
    <div class="container">
        <!-- ===============================
             LEFT CONTROL PANEL
             =============================== -->
        <div class="left-panel">
            <!-- Product Info Modal Trigger -->
            <button id="openProductModal" class="icon-only-button">
                <i class="bi bi-box"></i>
                <span style="font-size:12px;">View Product Info</span>
            </button>

            <!-- Node Selection -->
            <div class="icon-dropdown-wrapper">
                <i class="bi bi-menu-up dropdown-icon"></i>
                <div class="dropdown-text">Select Node</div>
                <select id="nodeSelect" required>
                    <option value="">Select Node</option>
                    <?php foreach ($displayNodes as $node): ?>
                        <option value="<?= htmlspecialchars($node['node_id']) ?>"
                                data-status="<?= strtolower($node['status']) ?>">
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

            <!-- Image Upload -->
            <label for="imageUpload" class="icon-upload-label">
                <i class="bi bi-image"></i>
                <span style="font-size:12px">Upload Image</span>
            </label>
            <input type="file" id="imageUpload" accept="image/*" style="display:none;">

            <!-- Clear Image Button -->
            <button type="button" id="clearImageBtn" class="clear-image-btn" style="display:none;">
                <i class="bi bi-trash"></i>
                <span style="font-size:10px">Clear Image</span>
            </button>

            <!-- Frame Type Selection -->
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

            <!-- Template Designer -->
            <div id="customTemplateBtn" class="icon-only-button">
                <i class="bi bi-file-earmark-richtext"></i>
                <span>Template</span>
            </div>
        </div>

        <!-- ===============================
             RIGHT PREVIEW PANEL
             =============================== -->
        <div class="right-panel">
            <!-- Preview Container -->
            <div class="preview-container-outer">
                <div class="preview-container">
                    <img id="imagePreview" style="border:2px solid black; margin-left:-250px;" src="#" alt="Preview">
                </div>

                <!-- Dimension Info -->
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

            <!-- Action Buttons -->
            <div class="buttons-container">
                <button id="validateBtn" class="action-button">Validate Colors</button>
                <button id="resetBtn" class="action-button">Reset Image</button>
                <button id="applyBtn" class="action-button">Apply Changes</button>
                <button id="downloadBtn" class="action-button">Download Image</button>
                <button id="previewBtn" class="action-button">Preview Original</button>
                <button id="saveBtn" class="action-button" disabled>Send Image</button>
                
                <!-- API Row -->
                <div class="api-row">
                    <button id="generateApiBtn" class="action-button">Generate API</button>
                    <label class="api-checkbox-label">
                        <input type="checkbox" id="apiStatusCheck">
                        Auto-Sync
                    </label>
                </div>
            </div>

            <!-- Refresh Button -->
            <div style="position: absolute; bottom: 70px; right: 70px; z-index: 100;">
                <button id="refreshPageBtn" class="refresh-button" title="Refresh page">
                    <i class="bi bi-arrow-clockwise"></i>
                    <span>Refresh Status</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ===============================
         MODALS & POPUPS
         =============================== -->
    
    <!-- Product Information Modal -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h4 style="margin-bottom:10px; font-weight:bold;">Product Information</h4>
            <p><strong>Model Name:</strong> <?= htmlspecialchars($modelname ?? '') ?></p>
            <p><strong>Model No:</strong> <?= htmlspecialchars($modelno ?? '') ?></p>
            <p><strong>Product Name:</strong> <?= htmlspecialchars($category ?? '') ?></p>
        </div>
    </div>

    <!-- Color Mismatch Modal -->
    <div id="colorMismatchModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000;">
        <div id="modalContent" style="background:white; margin: 5% auto; padding:25px; border-radius:8px; width:400px; max-height:80vh; overflow-y:auto; box-shadow:0 4px 12px rgba(0,0,0,0.15);">
            <h3>❌ Invalid Colors Found</h3>
            <p>Map each illegal color found to an allowed color:</p>
            <div id="mismatchedColorContainer" style="margin-top:15px; padding-top:10px; border-top:1px solid #eee;"></div>
            <div style="margin-top:25px; display:flex; justify-content:space-between;">
                <button onclick="document.getElementById('colorMismatchModal').style.display='none'" style="padding:10px 15px; background:#ccc; color:#333; border:none; border-radius:4px; cursor:pointer;">Cancel</button>
                <button id="proceedColorMappingBtn" disabled style="padding:10px 15px; background:#28a745; color:white; border:none; border-radius:4px; cursor:pointer;">Proceed with Mapping</button>
            </div>
        </div>
    </div>

    <!-- Save Summary -->
    <div id="saveSummary" style="display:none; margin-top: 15px; padding: 10px; border: 1px solid #ccc; background: #f9f9f9; color: #333;">
        <h4 style="margin-top:0">Saved Data Details:</h4>
        <div id="summaryContent"></div>
    </div>

    <!-- Template Designer Modal -->
    <div id="templateModal">
        <div style="background:#ffffff; border-radius:28px; width:98%; max-width:1500px; display:flex; flex-direction:column; height:92vh; overflow:hidden; box-shadow: 0 40px 100px rgba(0,0,0,0.5);">
            <!-- Modal Header -->
            <div style="padding:25px 40px; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <h2 style="color:#2c3e50; margin:0; font-size:22px; font-weight:800;">CUSTOM LABEL DESIGN</h2>
                    <p style="margin:5px 0 0 0; color:#95a5a6; font-size:13px;">Choose from 6 professional layout templates</p>
                </div>
                <div id="dimensionBadge" style="background:#3498db; color:white; padding:8px 20px; border-radius:50px; font-weight:bold; font-family:monospace; font-size:14px;">0 x 0 PX</div>
            </div>

            <!-- Modal Body -->
            <div style="display:flex; flex:1; overflow:hidden;">
                <!-- Left Sidebar -->
                <div style="width:320px; background:#f8f9fa; border-right:1px solid #eee; padding:25px; display:flex; flex-direction:column; gap:20px; overflow-y:auto;">
                    <!-- Template Selection -->
                    <label style="font-size:11px; font-weight:bold; color:#7f8c8d; text-transform:uppercase;">Select Layout Style:</label>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-top:10px;">
                        <!-- Template Buttons (6 styles) -->
                        <button id="layout-style1" onclick="loadTemplate('style1', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:#ff0000 !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
                            <!-- Style 1 content -->
                        </button>
                        <button id="layout-style2" onclick="loadTemplate('style2', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:#000000 !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
                            <!-- Style 2 content -->
                        </button>
                        <button id="layout-style3" onclick="loadTemplate('style3', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:#ffffff !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
                            <!-- Style 3 content -->
                        </button>
                        <button id="layout-style4" onclick="loadTemplate('style4', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:#ffffff !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
                            <!-- Style 4 content -->
                        </button>
                        <button id="layout-style5" onclick="loadTemplate('style5', this)" style="padding:0; cursor:pointer; border:1px solid #ddd; border-radius:12px; background:none !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
                            <!-- Style 5 content -->
                        </button>
                        <button id="layout-style6" onclick="loadTemplate('style6', this)" style="padding:0; cursor:pointer; border:1px solid #333; border-radius:12px; background:#000000 !important; height:120px; overflow:hidden; width:100%; display:block; outline:none; position:relative;">
                            <!-- Style 6 content -->
                        </button>
                    </div>

                    <hr style="border:0; border-top:1px solid #eee; margin:10px 0;">

                    <!-- Controls -->
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <label style="font-size:11px; font-weight:bold; color:#7f8c8d; text-transform:uppercase;">Frame Type:</label>
                        <select id="frameType" onchange="applyOrientation(this.value)" style="padding: 5px; border-radius: 4px; border: 1px solid #ccc; font-size: 11px;">
                            <option value="horizontal">Horizontal</option>
                            <option value="vertical">Vertical</option>
                        </select>

                        <!-- Background Upload -->
                        <div style="margin-top: 20px; padding: 15px; background: #fff; border-radius: 12px; border: 1px solid #eee;">
                            <label style="font-size: 11px; font-weight: bold; color: #7f8c8d; text-transform: uppercase; display: block; margin-bottom: 8px;">
                                Custom Style 5 Background:
                            </label>
                            <input type="file" id="bgUpload" accept="image/*" onchange="handleBackgroundUpload(event)" style="width: 100%; font-size: 12px; color: #34495e;">
                            <p style="font-size: 10px; color: #95a5a6; margin-top: 5px;">*Upload an image to replace the forest in Style 5.</p>
                        </div>
                    </div>

                    <!-- Add Text Button -->
                    <div style="margin-top: 20px;">
                        <button onclick="addLiveField()" style="width:100%; padding:12px; background:#3498db; color:white; border:none; border-radius:10px; font-weight:bold; cursor:pointer;">+ Add Text to Label</button>
                    </div>

                    <!-- Font Size Slider -->
                    <div>
                        <label style="font-size:11px; font-weight:bold; color:#7f8c8d; text-transform:uppercase;">Text Size:</label>
                        <input type="range" id="fontSizeSlider" min="8" max="150" value="40" style="width:100%; margin-top:10px;" oninput="adjustFontSize(this.value)">
                    </div>

                    <!-- Color Pickers -->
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

                    <!-- QR Code Input -->
                    <div style="margin-top: 15px;">
                        <label style="font-size:11px; font-weight:bold; color:#7f8c8d; text-transform:uppercase;">QR Code Data:</label>
                        <input type="text" id="qrInput" oninput="updateQRCode(this.value)" placeholder="Enter URL or Serial No." style="width:100%; padding:12px; border:1px solid #dcdde1; border-radius:10px; font-weight:600; outline:none;">
                    </div>

                    <!-- Reset Button -->
                    <button onclick="resetElements()" style="padding:12px; background:white; color:#e74c3c; border:1px solid #fab1a0; border-radius:10px; cursor:pointer; font-weight:700;">Reset Design</button>
                </div>

                <!-- Workspace Area -->
                <div id="workspaceArea" style="flex:1; background:#f0f2f5; display:flex; justify-content:center; align-items:flex-start; overflow:auto; padding:60px;">
                    <div id="canvas21" style="background:#ffffff; position:relative; border: 1px solid #bdc3c7; box-shadow: 0 30px 70px rgba(0,0,0,0.2); overflow: hidden; user-select:none;">
                        <!-- Editable Elements -->
                        <div id="field1" class="draggable text-element" contenteditable="true" style="position:absolute; top:40px; left:40px; font-size:28px; font-weight:800; color:#2c3e50; outline:none; white-space:nowrap; z-index:10;">BUSINESS NAME</div>
                        <div id="field2" class="draggable text-element" contenteditable="true" style="position:absolute; top:80px; left:40px; font-size:18px; font-weight:500; color:#7f8c8d; outline:none; width:300px; line-height:1.4; z-index:10;">Enter description here...</div>
                        <div id="addressField" class="draggable text-element" contenteditable="true" style="position:absolute; bottom:40px; left:40px; font-size:14px; color:#34495e; font-weight:600; display:none; outline:none; background:rgba(255,255,255,0.5); padding:5px; border-radius:4px; z-index:10;">123 Industrial Ave, City</div>
                        <div id="priceTag" class="draggable" contenteditable="true" style="position:absolute; display:none; z-index:40; cursor:pointer; outline:none; text-align:center; display:flex; align-items:center; justify-content:center;">$0.00</div>
                        
                        <!-- Image Group -->
                        <div id="imageGroup" class="draggable" style="position:absolute; top:40px; left:600px; width:150px; height:150px; border:2px dashed #dcdde1; background:#fcfcfc; display:none; border-radius:12px; overflow:hidden; cursor:move; z-index:5;" onmousedown="startDragging(event)">
                            <div id="imgPlaceholder" style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:#bdc3c7; font-size:10px; pointer-events:none;">PHOTO</div>
                            <img id="userImage" style="width:100%; height:100%; object-fit:cover; display:none; pointer-events:none;" />
                            <div id="resizer" style="width:14px; height:14px; background:#3498db; position:absolute; bottom:0; right:0; cursor:nwse-resize; z-index:20; border:1px solid white;" onmousedown="startResizing(event)"></div>
                            <input type="file" id="galleryInput" style="display:none;" accept="image/*" onchange="handleGalleryUpload(event)">
                            <div id="uploadBtn" style="position:absolute; top:10px; left:10px; background:white; border-radius:4px; padding:4px; cursor:pointer; font-size:14px; border:1px solid #ddd; z-index:30; line-height:1;" onclick="document.getElementById('galleryInput').click()">📁</div>
                        </div>
                        
                        <!-- QR Code Group -->
                        <div id="qrGroup" class="draggable" style="position:absolute; bottom:40px; right:40px; width:100px; height:100px; background:#000; padding:10px; border-radius:12px; display:block;">
                            <div style="width:100%; height:100%; background:white; display:flex; align-items:center; justify-content:center;">
                                <i class="bi bi-qr-code" style="color: black; font-size: 85px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div style="padding:25px 40px; background:#ffffff; border-top:1px solid #eee; display:flex; justify-content:center; gap:25px;">
                <button onclick="document.getElementById('templateModal').style.display='none'" style="padding:16px 60px; border-radius:15px; border:1px solid #dcdde1; background:white; cursor:pointer; font-weight:700; color:#57606f;">DISCARD</button>
                <button id="confirmTemplateBtn" style="padding:18px 100px; border-radius:15px; background:#2c3e50; color:white; border:none; cursor:pointer; font-weight:800;">SAVE DESIGN</button>
            </div>
        </div>
    </div>

    <!-- Hidden Frame Type -->
    <input type="hidden" id="hiddenFrameType" name="hiddenFrameType" value="">

    <!-- ===============================
         JAVASCRIPT SECTION
         =============================== -->
    <script>
    // =========================================================================
    // 1. GLOBAL VARIABLES & CONSTANTS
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
    let currentSelectedNodeStatus = "";
    let isSendingImage = false;
    let currentActiveStyle = 'style1';
    let userUploadedBG = null;
    let dragging = false;
    let resizing = false;
    let startX, startY, startW, startH, offsetX, offsetY;
    let activeElement = null;
    let lastSelectedTextElement = null;
    let initialX, initialY;
    let qrGenerator = null;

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
        "Light Teal": [150, 200, 200], "blue": [135, 206, 235],
    };

    const DARK_INVALID_COLORS = {
        "Dark Gray": [105, 105, 105], "Dark Purple": [150, 0, 199],
        "Dark Teal": [48, 117, 117], "Dark Blue": [0, 0, 139],
        "Brown": [165, 42, 42], "orange": [255, 165, 0],
    };

    const ALL_NAMED_COLORS = {
        ...TARGET_COLORS, ...LIGHT_INVALID_COLORS, ...DARK_INVALID_COLORS,
        "Unknown Color": [0, 0, 0]
    };

    const sizeRequirements = {
        "2.1": { width: 250, height: 500, text: "250 × 500 px" },
        "2.9": { width: 250, height: 592, text: "250 × 592 px" },
        "4.2": { width: 800, height: 600, text: "800 × 600 px" }
    };

    // Global template images storage
    window.templateImages = {};
    window.myTemplateBlob = null;

    // =========================================================================
    // 2. CORE HELPER FUNCTIONS
    // =========================================================================

    // Color conversion helpers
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

    function getClosestColorInfo(r, g, b) {
        const [h, s, v] = rgbToHsv(r, g, b);
        let name = "Unknown Color";

        if (v < 0.15) name = "Black";
        else if (s < 0.15 && v > 0.85) name = "White";
        else if (h >= 45 && h <= 65 && s > 0.4) name = "Yellow";
        else if (h <= 10 || h >= 350) name = "Red";
        else if (h > 10 && h < 45) {
            name = (v < 0.7) ? "Brown" : "orange";
        }
        else if (h >= 180 && h <= 240) name = "blue";
        else if (s < 0.2) name = "Light Gray";

        return { [name]: [r, g, b] };
    }

    function colorDistance(r1, g1, b1, r2, g2, b2) {
        return Math.sqrt((r1 - r2) ** 2 + (g1 - g2) ** 2 + (b1 - b2) ** 2);
    }

    function isAllowedColor(r, g, b) {
        const info = getClosestColorInfo(r, g, b);
        const name = Object.keys(info)[0];
        return TARGET_COLORS.hasOwnProperty(name);
    }

    // =========================================================================
    // 3. IMAGE VALIDATION & PROCESSING
    // =========================================================================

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
            const info = getClosestColorInfo(r, g, b);
            const detectedColorName = Object.keys(info)[0];

            if (detectedColorName && mappings[detectedColorName]) {
                const targetColorKey = mappings[detectedColorName];
                const targetRGB = TARGET_COLORS[targetColorKey];

                if (targetRGB) {
                    data[i] = targetRGB[0];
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
        updateSaveButtonStatus(currentSelectedNodeStatus);
    }

    function convertImageToSingleColor(colorName) {
        const preview = document.getElementById('imagePreview');
        if (!preview.src) return;
        const target = TARGET_COLORS[colorName];
        const canvas = document.createElement('canvas');
        canvas.width = preview.naturalWidth;
        canvas.height = preview.naturalHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(preview, 0, 0);
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const data = imageData.data;
        for (let i = 0; i < data.length; i += 4) {
            if (data[i + 3] > 0) {
                data[i] = target[0];
                data[i + 1] = target[1];
                data[i + 2] = target[2];
                data[i + 3] = 255;
            }
        }
        ctx.putImageData(imageData, 0, 0);
        preview.src = canvas.toDataURL();
        isImageValid = true;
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
            if (proceedBtn) proceedBtn.disabled = !dropdowns.some(s => s.value !== "");
        };
        dropdowns.forEach(s => s.addEventListener('change', checkStatus));
        checkStatus();

        if (proceedBtn) {
            proceedBtn.onclick = () => {
                const mappings = {};
                dropdowns.forEach(s => { if (s.value) mappings[s.dataset.name] = s.value; });
                applyColorMapping(mappings, lastDetectedColorRGBs);
                isImageValid = true;
                updateSaveButtonStatus(currentSelectedNodeStatus);
                modal.style.display = 'none';
            };
        }
        modal.style.display = 'block';
    }

    // =========================================================================
    // 4. NODE STATUS MANAGEMENT
    // =========================================================================

    function updateSaveButtonStatus(status) {
        const saveBtn = document.getElementById('saveBtn');
        const statusMessage = document.getElementById('statusMessage');
        const statusMessageText = document.getElementById('statusMessageText');

        if (saveBtn && statusMessage && statusMessageText) {
            if (status === 'online') {
                saveBtn.disabled = false;
                saveBtn.style.backgroundColor = '#28a745';
                saveBtn.title = "Send Image (Node is Online)";
                
                statusMessage.className = 'status-message online';
                statusMessage.style.display = 'block';
                statusMessageText.innerHTML = '<i class="bi bi-check-circle"></i> Node is ONLINE. You can send the image.';
                
                setTimeout(() => {
                    statusMessage.style.display = 'none';
                }, 5000);
            } else if (status === 'offline') {
                saveBtn.disabled = true;
                saveBtn.style.backgroundColor = '#6c757d';
                saveBtn.title = "Cannot send: Node is offline";
            } else {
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
    // 5. PAGE REFRESH FUNCTIONS
    // =========================================================================

    function refreshPage() {
        if (isSendingImage) {
            alert("⚠️ Cannot refresh while sending image. Please wait for the operation to complete.");
            return;
        }

        if (document.getElementById('colorMismatchModal').style.display === 'block' ||
            document.getElementById('productModal').style.display === 'block') {
            alert("⚠️ Cannot refresh while modal is open. Please close the modal first.");
            return;
        }

        if (document.getElementById('imageUpload').files.length > 0 && !isImageValid) {
            if (!confirm("⚠️ Image processing is in progress. Refreshing will lose unsaved changes. Continue?")) {
                return;
            }
        }

        const currentState = {
            nodeSelect: document.getElementById('nodeSelect').value,
            inchSize: selectedInchSize,
            frameType: document.getElementById('frameType').value
        };

        localStorage.setItem('labelDesignerState', JSON.stringify(currentState));

        const refreshBtn = document.getElementById('refreshPageBtn');
        if (refreshBtn) {
            refreshBtn.disabled = true;
            refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refreshing...';
        }

        setTimeout(() => {
            window.location.reload();
        }, 500);
    }

    function restoreStateAfterRefresh() {
        const savedState = localStorage.getItem('labelDesignerState');
        if (savedState) {
            try {
                const state = JSON.parse(savedState);

                if (state.nodeSelect) {
                    const nodeSelect = document.getElementById('nodeSelect');
                    nodeSelect.value = state.nodeSelect;
                    if (state.nodeSelect) {
                        const event = new Event('change');
                        nodeSelect.dispatchEvent(event);
                    }
                }

                if (state.inchSize) {
                    const inchSize = document.getElementById('inchSize');
                    inchSize.value = state.inchSize;
                    selectedInchSize = state.inchSize;
                    if (state.inchSize) {
                        const event = new Event('change');
                        inchSize.dispatchEvent(event);
                    }
                }

                if (state.frameType) {
                    document.getElementById('frameType').value = state.frameType;
                    persistentFrameSelection = state.frameType;
                }

                localStorage.removeItem('labelDesignerState');
            } catch (e) {
                console.error("Error restoring state:", e);
            }
        }
    }

    // =========================================================================
    // 6. TEMPLATE DESIGNER FUNCTIONS
    // =========================================================================

    function loadTemplate(style, element) {
        const priceTag = document.getElementById('priceTag');
        if (priceTag) priceTag.style.display = 'none';

        const canvas = document.getElementById('canvas21');
        const qr = document.getElementById('qrGroup');
        const img = document.getElementById('imageGroup');
        const addr = document.getElementById('addressField');
        const h1 = document.getElementById('field1');
        const h2 = document.getElementById('field2');
        const userImg = document.getElementById('userImage');
        const placeholder = document.getElementById('imgPlaceholder');

        currentActiveStyle = style;

        const currentW = parseInt(canvas.style.width) || 800;
        const scale = currentW / 800;

        // Style-specific image handling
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
            if (userImg && userImg.src.includes("unsplash.com")) {
                userImg.src = "";
                userImg.style.display = "none";
                if (placeholder) placeholder.style.display = "block";
            }
        }

        // Global reset
        canvas.style.backgroundImage = 'none';
        canvas.style.backgroundColor = '#ffffff';
        canvas.style.borderTop = "none";

        // Reset buttons UI
        document.querySelectorAll('[id^="layout-style"]').forEach(btn => {
            btn.style.borderColor = "#ddd";
            btn.style.backgroundColor = "white";
            btn.style.color = "#7f8c8d";
        });
        if (element) {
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
            if (el) {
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

        // Apply specific template styles
        applyTemplateStyle(style, canvas, h1, scale);
    }

    function applyTemplateStyle(style, canvas, h1, scale) {
        const isVert = canvas.height > canvas.width;
        const ratio = isVert ? (canvas.height / 500) : (canvas.width / 500);

        h1.style.width = isVert ? canvas.height + "px" : "100%";
        h1.style.left = "50%";
        h1.style.top = "50%";
        h1.style.textAlign = "center";

        if (isVert) {
            h1.style.transform = "translate(-50%, -50%) rotate(90deg)";
        } else {
            h1.style.transform = "translate(-50%, -50%)";
        }

        // Template-specific content (simplified for brevity)
        switch (style) {
            case 'style1':
                h1.innerHTML = `<div style="width:100%; height:${250 * ratio}px; position:relative; overflow:hidden; text-align:left;">...</div>`;
                canvas.style.backgroundColor = "#ff0000";
                break;
            case 'style2':
                h1.innerHTML = `<div style="width:100%; height:${250 * ratio}px; position:relative; overflow:hidden;">...</div>`;
                canvas.style.backgroundColor = "#000000";
                break;
            case 'style3':
                h1.innerHTML = `<div style="width:100%; position:relative; height:${250 * ratio}px; display:flex; flex-direction:column; justify-content:center; align-items:center;">...</div>`;
                canvas.style.backgroundColor = "#ffffff";
                break;
            case 'style4':
                h1.innerHTML = `
                    <div style="color:#ff0000; font-size:${80 * ratio}px; font-weight:900; letter-spacing:-${2 * ratio}px; line-height:1;">
                        DHRIO<span style="font-size:${12 * ratio}px; vertical-align:top; font-weight:700;">TM</span>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: center; margin-top: ${5 * ratio}px;">
                        <div style="width: ${25 * ratio}px; height: ${4 * ratio}px; background: #ff0000; margin-right: ${10 * ratio}px;"></div>
                        <div style="color:#000000; font-size:${18 * ratio}px; font-weight:700; text-transform:uppercase; letter-spacing:${1 * ratio}px;">
                            CONNECT - CONTROL - COMFORT
                        </div>
                    </div>`;
                canvas.style.backgroundColor = "#ffffff";
                break;
            case 'style5':
                canvas.style.backgroundImage = "url('https://images.unsplash.com/photo-1441974231531-c6227db76b6e?q=80&w=1200&auto=format&fit=crop')";
                canvas.style.backgroundSize = "cover";
                canvas.style.backgroundPosition = "center";
                h1.innerHTML = `<div style="padding: 0 ${30 * ratio}px; box-sizing: border-box;">...</div>`;
                break;
            case 'style6':
                h1.innerHTML = `<div style="color:#ffffff; font-size:${35 * ratio}px; font-weight:900; letter-spacing:${1 * ratio}px; line-height:1; margin-bottom:${10 * ratio}px;">...</div>`;
                canvas.style.backgroundColor = "#000000";
                break;
        }
    }

    function applyOrientation(val) {
        const canvas = document.getElementById('canvas21');
        const origW = parseInt(canvas.dataset.origW);
        const origH = parseInt(canvas.dataset.origH);

        if (!origW || !origH) return;

        if (val === "vertical") {
            canvas.width = Math.min(origW, origH);
            canvas.height = Math.max(origW, origH);
        } else {
            canvas.width = Math.max(origW, origH);
            canvas.height = Math.min(origW, origH);
        }

        canvas.style.width = canvas.width + "px";
        canvas.style.height = canvas.height + "px";
        canvas.style.minWidth = canvas.width + "px";
        canvas.style.minHeight = canvas.height + "px";

        const badge = document.getElementById('dimensionBadge');
        if (badge) badge.textContent = canvas.width + " x " + canvas.height + " PX";

        const allStyleButtons = document.querySelectorAll('[id^="layout-style"]');
        let activeBtn = null;
        let currentStyleId = 'style1';

        allStyleButtons.forEach(btn => {
            if (btn.style.borderColor === "rgb(52, 152, 219)" || btn.style.borderColor === "#3498db") {
                activeBtn = btn;
                currentStyleId = btn.id.replace('layout-', '');
            }
        });

        loadTemplate(currentStyleId, activeBtn);
    }

    // =========================================================================
    // 7. TEMPLATE CONTROLS
    // =========================================================================

    function applyTextColor(color) {
        if (lastSelectedTextElement) {
            lastSelectedTextElement.style.color = color;
        } else {
            document.querySelectorAll('.text-element').forEach(el => el.style.color = color);
        }
    }

    function applyCustomColor(color) {
        const canvas = document.getElementById('canvas21');
        canvas.style.backgroundColor = color;
    }

    function adjustFontSize(size) {
        if (lastSelectedTextElement) lastSelectedTextElement.style.fontSize = size + "px";
    }

    function handleGalleryUpload(event) {
        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (e) => {
                if (!window.templateImages) window.templateImages = {};
                window.templateImages[currentActiveStyle] = e.target.result;
                loadTemplate(currentActiveStyle, null);
            };
            reader.readAsDataURL(file);
        }
    }

    function addLiveField() {
        const field = document.createElement('div');
        field.className = 'draggable text-element';
        field.contentEditable = "true";
        field.innerText = "Click to type...";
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

        field.addEventListener('mousedown', (e) => {
            if (document.activeElement === field) return;
            activeElement = field;
            initialX = e.clientX - activeElement.offsetLeft;
            initialY = e.clientY - activeElement.offsetTop;
            lastSelectedTextElement = field;
            document.querySelectorAll('.draggable').forEach(d => d.style.outline = "none");
            field.style.outline = "2px solid #3498db";
        });

        field.addEventListener('blur', () => {
            field.style.border = "none";
            field.style.background = "transparent";
        });

        field.addEventListener('focus', () => {
            field.style.border = "1px dashed #3498db";
        });

        document.getElementById('canvas21').appendChild(field);
    }

    function updateQRCode(text) {
        const qrContainer = document.getElementById("qrGroup");
        qrContainer.innerHTML = "";

        qrGenerator = new QRCode(qrContainer, {
            text: text || "https://google.com",
            width: 150,
            height: 150,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });

        const qrImg = qrContainer.querySelector('img') || qrContainer.querySelector('canvas');
        if (qrImg) qrImg.style.width = "100%";
    }

    function resetElements() {
        const canvas = document.getElementById('canvas21');
        canvas.style.backgroundImage = 'none';
        canvas.style.backgroundColor = '#ffffff';
        document.querySelectorAll('.draggable').forEach(el => {
            if (el.id !== 'qrGroup') el.style.display = 'none';
        });
        document.getElementById('field1').innerHTML = "BUSINESS NAME";
        document.getElementById('field2').innerHTML = "Enter description here...";
    }

    // =========================================================================
    // 8. BACKGROUND UPLOAD VALIDATION
    // =========================================================================

    function handleBackgroundUpload(event) {
        const file = event.target.files[0];
        const canvas = document.getElementById("canvas21");

        const sizes = {
            "2.1": { w: 500, h: 250 },
            "2.9": { w: 592, h: 250 },
            "4.2": { w: 800, h: 600 }
        };

        const currentW = canvas.offsetWidth;
        const currentH = canvas.offsetHeight;
        let sizeLabel = "Unknown";
        let targetData = { w: currentW, h: currentH };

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

                img.onload = function () {
                    const imgW = img.width;
                    const imgH = img.height;

                    const isCanvasVertical = targetData.h > targetData.w;
                    const isImageVertical = imgH > imgW;
                    const frameType = isCanvasVertical ? "Vertical" : "Horizontal";
                    const imgType = isImageVertical ? "Vertical" : "Horizontal";

                    const targetRatio = targetData.w / targetData.h;
                    const imageRatio = imgW / imgH;

                    if (isCanvasVertical !== isImageVertical || Math.abs(targetRatio - imageRatio) > 0.1) {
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

    function showTopWarning(message) {
        let warningDiv = document.getElementById("style5-warning");

        if (!warningDiv) {
            warningDiv = document.createElement("div");
            warningDiv.id = "style5-warning";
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
        warningDiv.style.top = "30px";
        warningDiv.style.opacity = "1";

        setTimeout(() => {
            warningDiv.style.top = "-150px";
            warningDiv.style.opacity = "0";
        }, 6000);
    }

    // =========================================================================
    // 9. DRAG & RESIZE FUNCTIONS
    // =========================================================================

    function startDragging(e) {
        if (e.target.id === 'resizer' || e.target.id === 'uploadBtn') return;
        const imgEl = document.getElementById('imageGroup');
        dragging = true;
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

    window.onmouseup = () => {
        dragging = false;
        resizing = false;
    };

    window.onmouseleave = () => {
        dragging = false;
        resizing = false;
    };

    // =========================================================================
    // 10. EVENT LISTENERS INITIALIZATION
    // =========================================================================

    document.addEventListener('DOMContentLoaded', function () {
        // DOM Elements
        const imageUpload = document.getElementById('imageUpload');
        const imagePreview = document.getElementById('imagePreview');
        const resetBtn = document.getElementById('resetBtn');
        const applyBtn = document.getElementById('applyBtn');
        const inchSize = document.getElementById('inchSize');
        const validateBtn = document.getElementById('validateBtn');
        const saveBtn = document.getElementById('saveBtn');
        const downloadBtn = document.getElementById('downloadBtn');
        const previewBtn = document.getElementById('previewBtn');
        const clearImageBtn = document.getElementById('clearImageBtn');
        const frameType = document.getElementById('frameType');
        const nodeSelect = document.getElementById('nodeSelect');
        const refreshPageBtn = document.getElementById('refreshPageBtn');
        const selectedNodeValue = document.getElementById('selectedNodeValue');
        const selectedNodeStatus = document.getElementById('selectedNodeStatus');

        // Restore state
        restoreStateAfterRefresh();

        // Refresh button
        if (refreshPageBtn) {
            refreshPageBtn.addEventListener('click', refreshPage);
        }

        // Inch size change
        if (inchSize) {
            inchSize.addEventListener('change', (e) => {
                selectedInchSize = e.target.value;
                const sizeMap = {
                    "2.1": { w: 250, h: 500 },
                    "2.9": { w: 250, h: 592 },
                    "4.2": { width: 800, height: 600 },
                    "4.8": { width: 800, height: 600 }
                };

                const req = sizeRequirements[selectedInchSize];
                const canvas = document.getElementById('canvas21');

                if (req && sizeMap[selectedInchSize]) {
                    const dim = sizeMap[selectedInchSize];
                    if (canvas) {
                        canvas.width = dim.w;
                        canvas.height = dim.h;
                        canvas.style.maxWidth = "100%";
                        canvas.style.maxHeight = "100%";
                        canvas.style.width = "auto";
                        canvas.style.height = "auto";
                        canvas.style.display = "block";
                    }

                    const requiredDimensions = document.getElementById('requiredDimensions');
                    const requiredSizeText = document.getElementById('requiredSizeText');
                    if (requiredDimensions) requiredDimensions.style.display = 'block';
                    if (requiredSizeText) requiredSizeText.textContent = req.text;
                    if (imagePreview.src) checkSizeAgainstRequirement();
                }
            });
        }

        // Image upload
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
                        isImageValid = false;
                        updateSaveButtonStatus(currentSelectedNodeStatus);
                    };
                    img.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            });
        }

        // Validation
        if (validateBtn) {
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
                    if (data[i + 3] < 128) continue;
                    const info = getClosestColorInfo(data[i], data[i + 1], data[i + 2]);
                    const name = Object.keys(info)[0];
                    originalRGBs[name] = info[name];

                    if (!isAllowedColor(data[i], data[i + 1], data[i + 2])) {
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

        // Reset button
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                if (originalImageData) {
                    imagePreview.src = originalImageData;
                    isImageValid = false;
                    updateSaveButtonStatus(currentSelectedNodeStatus);
                } else {
                    alert("No original image found to reset to.");
                }
            });
        }

        // Download button
        if (downloadBtn) {
            downloadBtn.addEventListener('click', function () {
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

        // Preview button
        if (previewBtn) {
            previewBtn.addEventListener('mousedown', () => { if (originalImageData) imagePreview.src = originalImageData; });
            previewBtn.addEventListener('mouseup', () => { if (lastValidatedSrc) imagePreview.src = lastValidatedSrc; });
            previewBtn.addEventListener('touchstart', () => { if (originalImageData) imagePreview.src = originalImageData; });
            previewBtn.addEventListener('touchend', () => { if (lastValidatedSrc) imagePreview.src = lastValidatedSrc; });
        }

        // Apply button
        if (applyBtn) {
            applyBtn.addEventListener('click', function () {
                alert("Changes Applied to Workspace!");
                const preview = document.getElementById('imagePreview');
                if (preview) {
                    lastValidatedSrc = preview.src;
                }
                applyBtn.disabled = true;
            });
        }

        // Save button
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

                const formData = new FormData();

                if (window.myTemplateBlob) {
                    formData.append('imageUpload', window.myTemplateBlob, 'template.png');
                } else {
                    formData.append('imageUpload', fileInput.files[0]);
                }

                formData.append('node_id', nodeVal);
                formData.append('frame', frameVal);

                const finalW = imgPreview.naturalWidth || parseInt(document.getElementById('imageWidth').textContent);
                const finalH = imgPreview.naturalHeight || parseInt(document.getElementById('imageHeight').textContent);

                formData.append('width', finalW);
                formData.append('height', finalH);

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

        // Clear image
        function clearImage() {
            const fileInput = document.getElementById('imageUpload');
            const preview = document.getElementById('imagePreview');
            const clearBtn = document.getElementById('clearImageBtn');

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

        if (clearImageBtn) {
            clearImageBtn.onclick = clearImage;
        }

        // Frame type change
        const frameSelector = document.getElementById('frameType');
        const preview = document.getElementById('imagePreview');

        frameSelector.addEventListener('change', function () {
            const selected = this.value;
            if (!selected || !preview.src) return;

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
                persistentFrameSelection = (currentRotation % 180 === 0) ? "Vertical" : "Horizontal";
            }
        });

        // Node selection change
        document.getElementById("nodeSelect").addEventListener("change", function () {
            const selectedOption = this.options[this.selectedIndex];
            const nodeId = selectedOption.value;
            const status = selectedOption.getAttribute("data-status");

            currentSelectedNodeStatus = status;

            const badge = document.getElementById("nodeBadge");
            const nodeIdText = document.getElementById("nodeIdText");
            const statusText = document.getElementById("nodeStatusText");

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

        // Apply button for cropping
        if (applyBtn) {
            applyBtn.addEventListener('click', function () {
                const previewImg = document.getElementById('imagePreview');
                const fileInput = document.getElementById('imageUpload');

                if (cropper && previewImg) {
                    const req = sizeRequirements[selectedInchSize];
                    const canvas = cropper.getCroppedCanvas({
                        width: req.width,
                        height: req.height
                    });

                    if (!canvas) {
                        alert("Could not crop image. Please try again.");
                        return;
                    }

                    applyBtn.disabled = true;
                    if (typeof saveBtn !== 'undefined') saveBtn.disabled = true;

                    canvas.toBlob((blob) => {
                        const fileName = (typeof uploadedFileName !== 'undefined' && uploadedFileName) ? uploadedFileName : "image.png";
                        const croppedFile = new File([blob], fileName, { type: "image/png" });

                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(croppedFile);
                        fileInput.files = dataTransfer.files;

                        const croppedDataUrl = canvas.toDataURL('image/png');
                        cropper.destroy();
                        cropper = null;

                        previewImg.src = croppedDataUrl;
                        previewImg.style.display = 'block';

                        applyBtn.disabled = false;
                        if (typeof saveBtn !== 'undefined') saveBtn.disabled = false;

                        alert("✅ Applied! Image is now fixed at " + req.width + "x" + req.height);
                    }, 'image/png');
                } else {
                    alert("No active selection found. Please upload an image and select a size.");
                }
            });
        }

        // Template designer button
        document.getElementById('customTemplateBtn').addEventListener('click', function () {
            const size = document.getElementById('inchSize').value;
            if (!size) { alert("Please select a size first!"); return; }

            const sizes = {
                "2.1": { w: 500, h: 250 },
                "2.9": { w: 592, h: 250 },
                "4.2": { w: 800, h: 600 }
            };

            const selected = sizes[size];
            const canvas = document.getElementById("canvas21");

            canvas.dataset.origW = selected.w;
            canvas.dataset.origH = selected.h;

            canvas.width = selected.w;
            canvas.height = selected.h;

            canvas.style.width = selected.w + "px";
            canvas.style.height = selected.h + "px";
            canvas.style.minWidth = selected.w + "px";
            canvas.style.minHeight = selected.h + "px";

            document.getElementById('dimensionBadge').textContent = selected.w + " x " + selected.h + " PX";
            document.getElementById('templateModal').style.display = 'flex';

            const defaultStyleBtn = document.getElementById('layout-style1');
            loadTemplate('style1', defaultStyleBtn);

            const preview = document.getElementById('imagePreview');
            if (preview) {
                preview.src = canvas.toDataURL('image/png');
                preview.style.display = 'block';
                document.getElementById('imageWidth').textContent = canvas.width;
                document.getElementById('imageHeight').textContent = canvas.height;
                isImageValid = true;
                updateSaveButtonStatus(currentSelectedNodeStatus);
            }
        });

        // Confirm template button
        document.getElementById('confirmTemplateBtn').addEventListener('click', function () {
            const canvasElement = document.getElementById("canvas21");
            const imagePreview = document.getElementById('imagePreview');
            const templateModal = document.getElementById('templateModal');

            const finalW = parseInt(canvasElement.width);
            const finalH = parseInt(canvasElement.height);

            const uiElements = document.querySelectorAll('#resizer, #uploadBtn, .draggable');
            uiElements.forEach(el => {
                el.dataset.oldDisplay = el.style.display;
                el.style.outline = "none";
                if (el.id === 'resizer' || el.id === 'uploadBtn') el.style.display = 'none';
            });

            html2canvas(canvasElement, {
                useCORS: true,
                scale: 1,
                width: finalW,
                height: finalH,
                logging: false,
                backgroundColor: "#ffffff"
            }).then(canvasImage => {
                uiElements.forEach(el => {
                    if (el.id === 'resizer' || el.id === 'uploadBtn') {
                        el.style.display = el.dataset.oldDisplay || 'block';
                    }
                });

                const finalDataURL = canvasImage.toDataURL("image/png");

                if (imagePreview) {
                    imagePreview.src = finalDataURL;
                    imagePreview.style.display = 'block';

                    canvasImage.toBlob((blob) => {
                        window.myTemplateBlob = blob;
                        console.log("📦 Payload captured from Template Designer");
                    }, 'image/png');

                    const wDisplay = document.getElementById('imageWidth');
                    const hDisplay = document.getElementById('imageHeight');
                    if (wDisplay) wDisplay.textContent = finalW;
                    if (hDisplay) hDisplay.textContent = finalH;
                }

                if (templateModal) templateModal.style.display = 'none';
                showTopWarning("✅ Template applied! Ready for upload.");

                if (typeof checkSizeAgainstRequirement === "function") {
                    checkSizeAgainstRequirement();
                }
            });
        });

        // Modal controls
        $("#openProductModal").click(() => $("#productModal").fadeIn());
        $(".close").click(() => $("#productModal").fadeOut());
        $(window).click(e => { if ($(e.target).is("#productModal")) $("#productModal").fadeOut(); });

        // Color conversion buttons
        ['White', 'Red', 'Yellow', 'Black'].forEach(c => {
            const btn = document.getElementById(`btnConvert${c}`);
            if (btn) btn.onclick = () => convertImageToSingleColor(c);
        });
    });

    function resetUI() {
        const saveBtn = document.getElementById('saveBtn');
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.textContent = "Send Image";
            updateSaveButtonStatus(currentSelectedNodeStatus);
        }

        const overlay = document.getElementById("imageLoadingOverlay");
        if (overlay) overlay.remove();
    }

    // Drag functionality for template elements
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
    </script>
</body>
</html>
