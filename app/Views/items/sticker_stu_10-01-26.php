<?php
// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        echo json_encode([
            'status' => 'error',
            'message' => 'No data received'
        ]);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Fields saved successfully!',
        'receivedData' => $data
    ]);
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=0.8">
    <title>Commander Label Designer</title>
    
    <!-- External Libraries -->
    <script defer src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bwip-js/dist/bwip-js-min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.0/fabric.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>

    <style>
        /* ========== PRINTER SETTINGS STYLES ========== */
        .printer-settings-container {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
            margin-bottom: 20px;
        }

        .printer-settings-container h3 {
            margin-top: 0;
            color: #333;
            border-bottom: 1px solid #ccc;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }

        .margin-controls-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 10px;
        }

        .margin-control {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .margin-control input {
            width: 70px;
            padding: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .printer-presets {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 10px;
            margin: 10px 0;
        }

        .printer-preset-btn {
            padding: 8px 12px;
            background: #e9ecef;
            border: 1px solid #ced4da;
            border-radius: 4px;
            cursor: pointer;
            text-align: left;
            transition: all 0.2s;
        }

        .printer-preset-btn:hover {
            background: #dee2e6;
        }

        .printer-preset-btn.active {
            background: #007bff;
            color: white;
            border-color: #0056b3;
        }

        .printer-status {
            padding: 10px;
            margin-top: 10px;
            border-radius: 4px;
            font-size: 14px;
            display: none;
        }

        .printer-status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }

        .printer-status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }

        .printer-status.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
            display: block;
        }

        .dpi-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
        }

        .dpi-controls input[type="range"] {
            flex: 1;
        }

        .dpi-value {
            font-weight: bold;
            color: #007bff;
            min-width: 40px;
        }

        .print-preview-container {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.8);
            z-index: 10000;
            display: none;
            justify-content: center;
            align-items: center;
        }

        .print-preview-content {
            background: white;
            border-radius: 8px;
            width: 90%;
            height: 90%;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }

        .print-preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ccc;
        }

        .print-preview-body {
            flex: 1;
            overflow: auto;
            border: 1px dashed #ccc;
            padding: 20px;
            background: #f9f9f9;
        }

        .print-controls {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .secondary-btn {
            background-color: #6c757d;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }

        .secondary-btn:hover {
            background-color: #5a6268;
        }

        .printer-test-btn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .printer-test-btn:hover {
            background-color: #218838;
        }

        /* ========== REST OF YOUR EXISTING STYLES ========== */
        body {
            zoom: 80%;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            margin: 0;
            padding: 20px;
            color: #333;
        }

        h1, h2 {
            color: #222;
            margin-bottom: 16px;
        }

        .labels-container {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 0.3cm !important;
            margin-bottom: 20px !important;
            box-sizing: border-box !important;
        }

        .label-box {
            width: 4.6cm !important;
            height: 4.6cm !important;
            margin: 0.1cm !important;
            padding: 0 !important;
            border: 2px solid #000 !important;
            box-sizing: border-box !important;
            background: #fff !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            overflow: hidden !important;
        }

        .label-box canvas {
            width: calc(100% - 4px) !important;
            height: calc(100% - 4px) !important;
            display: block !important;
            background: #fff !important;
            box-sizing: border-box !important;
        }

        #labelsContainer {
            display: none;
        }

        @media print {
            #labelsContainer {
                display: block;
            }
            .labelsContainer {
                display: none !important;
            }
        }

        .responsive-shell {
            display: flex;
            width: 100%;
            gap: 16px;
            box-sizing: border-box;
        }

        .responsive-shell .app-container {
            flex: 1;
            min-width: 380px;
            max-width: 50%;
        }

        .responsive-shell .label-preview {
            flex: 1;
            min-width: 380px;
            max-width: 50%;
        }

        @media (max-width: 992px) {
            .responsive-shell {
                flex-direction: column;
            }
            .responsive-shell .app-container,
            .responsive-shell .label-preview {
                max-width: 100%;
                width: 100%;
            }
        }

        .controls {
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
        }

        .control-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
        }

        input[type="text"],
        input[type="number"],
        select,
        textarea {
            padding: 10px 14px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
            width: 100%;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #007bff;
            outline: none;
        }

        button {
            background-color: #007bff;
            color: #fff;
            padding: 10px 16px;
            margin-top: 6px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #0056b3;
        }

        .label-preview-box {
            width: 1150px;
            height: 950px;
            margin: 30px auto;
            border: 2px solid #000;
            background: #E6E6FA;
            position: relative;
            overflow: auto;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        #workspace {
            position: relative;
            width: 2000px;
            height: 2000px;
        }

        #editorToolbar {
            width: 100%;
            background: #f8f9fa;
            padding: 6px 10px;
            border-radius: 6px;
            margin-bottom: 8px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .toolbar-row {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .status-box {
            width: 20px;
            height: 20px;
            border: 2px solid #bbb;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            font-size: 14px;
            font-weight: bold;
            line-height: 1;
        }

        .status-box.active {
            background-color: #28a745;
            border-color: #28a745;
            color: #fff;
        }

        .modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .modal-content {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            width: 320px;
            max-width: 90%;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <!-- QR Data Modal -->
    <div id="modalOverlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:999;"></div>
    <div id="qrDataModal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; padding:20px; border-radius:8px; width:400px; max-width:90%; z-index:1000;">
        <h2>QR Data</h2>
        <div id="qrDataContent" style="margin-top:10px;"></div>
        <button id="closeQRDataModal" style="margin-top:15px;">Close</button>
    </div>

    <!-- Print Preview Modal -->
    <div id="printPreviewModal" class="print-preview-container">
        <div class="print-preview-content">
            <div class="print-preview-header">
                <h3>Print Preview</h3>
                <button onclick="closePrintPreview()" class="secondary-btn">Close</button>
            </div>
            <div class="print-preview-body" id="printPreviewBody">
                <!-- Print preview will be inserted here -->
            </div>
            <div class="print-controls">
                <button onclick="printNow()" class="primary-btn">🖨️ Print Now</button>
                <button onclick="savePrintSettings()" class="secondary-btn">💾 Save Print Settings</button>
                <button onclick="testPrint()" class="printer-test-btn">🧪 Test Print</button>
            </div>
        </div>
    </div>

    <div class="responsive-shell">
        <div class="app-container">
            <div class="controls no-print">
                <h1 class="no-print">Commander Label Designer</h1>
                <button type="button" onclick="saveModalFields()">Save Sticker Form</button>
                <button id="showQRDataBtn">Show QR Data</button>
                <a href="<?= site_url('items/sticker_form?id='.$id.'&modelno='.$modelno.'&modelname='.$modelname.'&category='.$category.'&open=edit') ?>">
                    <button type="button">Edit Field</button>
                </a>

                <!-- Sticker Modal -->
                <div id="stickerModal" class="modal" style="display:none;">
                    <div class="modal-content" style="width:320px; padding:20px; background:#fff; border-radius:8px;">
                        <div id="modalFieldsContainer"></div>
                    </div>
                </div>

                <!-- Hidden Inputs -->
                <input type="hidden" id="capacityInput" placeholder="Enter capacity">
                <input type="hidden" id="rangeInput" placeholder="Enter working range">
                <input type="hidden" id="outputInput" placeholder="Enter output">
                <input type="hidden" id="domInput" placeholder="Date of manufacture">
                <input type="hidden" id="mrpInput" placeholder="Enter MRP">
                <input type="hidden" id="serialInput" placeholder="Serial number">
                <input type="hidden" id="companyName" value="Factor Enovations Pvt Ltd">
                <input type="hidden" id="website" value="efactor.tech">
                <input type="hidden" id="address" value="Hyderabad -62">
                <input type="hidden" id="tagline" value="">

                <!-- Product Specifications -->
                <h2>Product Specifications</h2>
                <div class="control-group">
                    <label for="productName">Product Name:</label>
                    <input type="text" id="productName" value="<?php echo htmlspecialchars($category); ?>" placeholder="Enter Product name" readonly>
                </div>
                <div class="control-group">
                    <label for="modelInput">Model:</label>
                    <input type="text" id="modelInput" value="<?php echo htmlspecialchars($modelname); ?>" placeholder="Enter model name" readonly>
                </div>

                <!-- Barcode Settings -->
                <div class="control-group">
                    <label for="includeBarcode">Include Barcode:</label>
                    <select id="includeBarcode">
                        <option value="">-- Select Type --</option>
                        <option value="yes">Yes</option>
                        <option value="no">No</option>
                    </select>
                </div>
                <label for="barcodeType">Barcode Type:</label>
                <select id="barcodeType">
                    <option value="">-- Select Type --</option>
                    <option value="code128">Code128</option>
                    <option value="code39">Code39</option>
                    <option value="ean13">EAN13</option>
                    <option value="upc">UPC-A</option>
                    <option value="itf">ITF</option>
                    <option value="gs1databar">GS1 DataBar</option>
                </select>
                <br><br>
                <label for="barcodeValue">Barcode Value:</label>
                <div style="display: flex; align-items: center; gap: 5px; max-width: 250px;">
                    <input type="text" id="barcodeValue" placeholder="Enter value" style="flex: 1; padding: 5px;">
                    <button type="button" onclick="generateBarcode()" style="padding: 5px 10px; cursor: pointer;">➡️</button>
                </div>

                <!-- QR Settings -->
                <label for="nodeDropdown">Select Node ID:</label>
                <select id="nodeDropdown" onchange="document.getElementById('Nodeinput').value=this.value">
                    <option value="">--Select Node ID--</option>
                    <?php if (!empty($nodeIds)): ?>
                        <?php foreach ($nodeIds as $node): ?>
                            <option value="<?= $node; ?>"><?= $node; ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select><br>

                <label for="qrSizeInput">QR Size (mm):</label>
                <select id="qrSizeInput">
                    <option value="12" selected>12 mm</option>
                    <option value="14">14 mm</option>
                    <option value="16">16 mm</option>
                    <option value="18">18 mm</option>
                    <option value="20">20 mm</option>
                    <option value="22">22 mm</option>
                    <option value="24">24 mm</option>
                    <option value="26">26 mm</option>
                    <option value="28">28 mm</option>
                    <option value="30">30 mm</option>
                    <option value="32">32 mm</option>
                    <option value="34">34 mm</option>
                    <option value="36">36 mm</option>
                    <option value="38">38 mm</option>
                    <option value="40">40 mm</option>
                    <option value="42">42 mm</option>
                    <option value="44">44 mm</option>
                    <option value="46">46 mm</option>
                    <option value="48">48 mm</option>
                    <option value="50">50 mm</option>
                </select>

                <!-- ========== PRINTER SETTINGS ========== -->
                <div class="printer-settings-container">
                    <h3>🖨 Printer Settings</h3>
                    
                    <!-- Printer Type Selection -->
                    <div class="control-group">
                        <label for="printerType">Printer Type:</label>
                        <select id="printerType" onchange="changePrinterType()">
                            <option value="a4">A4 Laser Printer</option>
                            <option value="zebra">Zebra Label Printer</option>
                            <option value="thermal">Thermal Printer</option>
                            <option value="custom">Custom Printer</option>
                        </select>
                    </div>

                    <!-- Printer Presets -->
                    <div class="printer-presets">
                        <button class="printer-preset-btn" onclick="loadPrinterPreset('a4_standard')">A4 Standard</button>
                        <button class="printer-preset-btn" onclick="loadPrinterPreset('a4_high_quality')">A4 High Quality</button>
                        <button class="printer-preset-btn" onclick="loadPrinterPreset('zebra_gc420t')">Zebra GC420t</button>
                        <button class="printer-preset-btn" onclick="loadPrinterPreset('zebra_zt410')">Zebra ZT410</button>
                        <button class="printer-preset-btn" onclick="loadPrinterPreset('brother_ql800')">Brother QL-800</button>
                        <button class="printer-preset-btn" onclick="loadPrinterPreset('custom')">Custom Settings</button>
                    </div>

                    <!-- Page Size -->
                    <div class="control-group">
                        <label for="pageWidth">Page Width (mm):</label>
                        <input type="number" id="pageWidth" value="210" min="10" step="1" onchange="updatePageSize()">
                        
                        <label for="pageHeight">Page Height (mm):</label>
                        <input type="number" id="pageHeight" value="297" min="10" step="1" onchange="updatePageSize()">
                    </div>

                    <!-- DPI Settings -->
                    <div class="control-group">
                        <label for="printerDPI">Printer DPI:</label>
                        <div class="dpi-controls">
                            <input type="range" id="dpiSlider" min="72" max="1200" value="300" step="1" oninput="updateDPIValue()">
                            <span class="dpi-value" id="dpiValue">300</span>
                            <span>DPI</span>
                        </div>
                    </div>

                    <!-- Margins -->
                    <div class="control-group">
                        <label>Margins (mm):</label>
                        <div class="margin-controls-grid">
                            <div class="margin-control">
                                <label for="marginTop">Top:</label>
                                <input type="number" id="marginTop" value="10" min="0" step="0.5" onchange="updatePrintSettings()">
                            </div>
                            <div class="margin-control">
                                <label for="marginBottom">Bottom:</label>
                                <input type="number" id="marginBottom" value="10" min="0" step="0.5" onchange="updatePrintSettings()">
                            </div>
                            <div class="margin-control">
                                <label for="marginLeft">Left:</label>
                                <input type="number" id="marginLeft" value="10" min="0" step="0.5" onchange="updatePrintSettings()">
                            </div>
                            <div class="margin-control">
                                <label for="marginRight">Right:</label>
                                <input type="number" id="marginRight" value="10" min="0" step="0.5" onchange="updatePrintSettings()">
                            </div>
                        </div>
                    </div>

                    <!-- Orientation -->
                    <div class="control-group">
                        <label for="pageOrientation">Orientation:</label>
                        <select id="pageOrientation" onchange="updatePageOrientation()">
                            <option value="portrait">Portrait</option>
                            <option value="landscape">Landscape</option>
                        </select>
                    </div>

                    <!-- Labels Per Page -->
                    <div class="control-group">
                        <label for="labelsPerPage">Labels Per Page:</label>
                        <select id="labelsPerPage" onchange="updatePrintSettings()">
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="4">4</option>
                            <option value="6">6</option>
                            <option value="8">8</option>
                            <option value="10">10</option>
                            <option value="12">12</option>
                            <option value="16">16</option>
                            <option value="20">20</option>
                            <option value="24">24</option>
                            <option value="30">30</option>
                        </select>
                    </div>

                    <!-- Print Quality -->
                    <div class="control-group">
                        <label for="printQuality">Print Quality:</label>
                        <select id="printQuality" onchange="updatePrintSettings()">
                            <option value="draft">Draft</option>
                            <option value="normal" selected>Normal</option>
                            <option value="high">High Quality</option>
                            <option value="photo">Photo Quality</option>
                        </select>
                    </div>

                    <!-- Printer Status -->
                    <div id="printerStatus" class="printer-status"></div>

                    <!-- Printer Action Buttons -->
                    <div style="display: flex; gap: 10px; margin-top: 15px;">
                        <button onclick="savePrinterSettings()" class="secondary-btn">💾 Save Settings</button>
                        <button onclick="loadPrinterSettings()" class="secondary-btn">📂 Load Settings</button>
                        <button onclick="showPrintPreview()" class="primary-btn">👁️ Preview Print</button>
                    </div>
                </div>

                <!-- Logo Upload -->
                <div class="control-group">
                    <label for="logoUpload">Upload Logo:</label>
                    <input type="file" id="logoUpload" accept="image/*">
                </div>
            </div>
        </div>

        <!-- Preview Editor Box -->
        <div class="label-preview no-print">
            <center><h3>Label Preview Editor</h3></center>

            <!-- Toolbar -->
            <div id="editorToolbar">
                <div class="toolbar-row">
                    <label>Font Size: 
                        <select id="fontSizePicker">
                            <option value="6">6</option><option value="7">7</option><option value="8">8</option>
                            <option value="9">9</option><option value="10" selected>10</option><option value="11">11</option>
                            <option value="12">12</option><option value="14">14</option><option value="16">16</option>
                            <option value="18">18</option><option value="20">20</option><option value="22">22</option>
                            <option value="24">24</option><option value="26">26</option><option value="28">28</option>
                            <option value="30">30</option><option value="32">32</option>
                        </select>
                    </label>
                    <label>Font Color:
                        <input type="color" id="fontColorPicker" value="#000000">
                    </label>
                    <button onclick="toggleBold()">B</button>
                    <button onclick="toggleItalic()">I</button>
                    <button onclick="toggleUnderline()">U</button>
                    <select id="fontFamilyPicker">
                        <option value="Arial" style="font-family: Arial;">Arial</option>
                        <option value="Verdana" style="font-family: Verdana;">Verdana</option>
                        <option value="Tahoma" style="font-family: Tahoma;">Tahoma</option>
                        <option value="Times New Roman" style="font-family: 'Times New Roman';">Times New Roman</option>
                        <option value="Georgia" style="font-family: Georgia;">Georgia</option>
                        <option value="Courier New" style="font-family: 'Courier New';">Courier New</option>
                        <option value="Impact" style="font-family: Impact;">Impact</option>
                    </select>
                </div>
                <div class="toolbar-row">
                    <div id="moveButtons">
                        <button onclick="moveSelected('up')">⬆️</button>
                        <button onclick="moveSelected('left')">⬅️</button>
                        <button onclick="moveSelected('down')">⬇️</button>
                        <button onclick="moveSelected('right')">➡️</button>
                    </div>
                    <button onclick="deleteSelected()">🗑 Delete Selected</button>
                    <button onclick="undoDelete()">↩ Undo</button>
                    <button onclick="syncPreviewToAll()">Apply to All</button>
                    <button onclick="fitTextToLabel()">Fit to Label</button>
                </div>
            </div>

            <!-- Status Display -->
            <div id="fitStatus" style="margin: 10px 0; padding: 8px; border-radius: 4px; background: #f8f9fa; font-size: 12px; display: none;">
                <span id="fitText">Checking text fit...</span>
                <button onclick="fitTextToLabel()" style="margin-left: 10px; padding: 2px 8px;">Fix Now</button>
            </div>

            <!-- Action Buttons -->
            <div class="main-controls">
                <button id="printPageBtn" style="margin-left:10px;">Create Print Page</button>
                <span class="status-box" id="chk-create">⬜</span>
                <button id="previewLabelBtn" style="margin-left:10px;">Preview Label (New)</button>
                <span class="status-box" id="chk-preview">⬜</span>
                <button id="copyLabelBtn" style="margin:10px; padding:6px 12px;">Copy Label</button>
                <span class="status-box" id="chk-copy">⬜</span>
                <button onclick="showPrintPreview()" style="margin-left:10px;">🖨️ Print Preview</button>
                <button onclick="printFinalPage()">🖨️ Print Now</button>
                <span class="status-box" id="chk-print">⬜</span>
                <button id="deleteCanvasBtn">Delete Selected Label</button>
                <button id="undoDeleteBtn">Undo Delete</button>
                <button id="btn-delete-page" class="btn btn-danger">Delete Print Page</button>
            </div>

            <!-- Label Preview Box -->
            <div class="label-preview-box" style="width:1150px; height:950px; margin:30px auto; border:2px solid #000; background:#E6E6FA; position:relative; overflow:auto; box-shadow:0 5px 15px rgba(0,0,0,0.2);">
                <div id="workspace" style="position:relative; width:2000px; height:2000px;">
                    <canvas id="rulerX" width="2000" height="20" style="position: sticky; top:0; left:0; z-index:10; background:#fff;"></canvas>
                    <canvas id="rulerY" width="20" height="2000" style="position:absolute; top:0; left:0; z-index:1; background:#fff;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <div id="sizeModalNew" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:9999;">
        <div style="background:#fff; padding:20px 30px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.3); width:320px; text-align:center;">
            <h3 style="margin-bottom:15px;">Set Label Size (MM)</h3>
            <label>Width:</label><br>
            <input type="number" id="labelWidthNew" style="width:100%; padding:6px; margin:6px 0;"><br>
            <label>Height:</label><br>
            <input type="number" id="labelHeightNew" style="width:100%; padding:6px; margin:6px 0;"><br>
            <div style="margin-top:15px;">
                <button id="confirmSizeNew" style="padding:6px 12px; margin-right:10px;">Confirm</button>
                <button id="cancelSizeNew" style="padding:6px 12px;">Cancel</button>
            </div>
        </div>
    </div>

    <div id="copyLabelModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:10000;">
        <div style="background:#fff; padding:20px 30px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.3); width:320px; text-align:center;">
            <h3 style="margin-bottom:15px;">Set Copy Label Size (MM)</h3>
            <label>Width:</label><br>
            <input type="number" id="copyLabelWidth" style="width:100%; padding:6px; margin:6px 0;"><br>
            <label>Height:</label><br>
            <input type="number" id="copyLabelHeight" style="width:100%; padding:6px; margin:6px 0;"><br>
            <div style="margin-top:15px;">
                <button id="confirmCopyLabel" style="padding:6px 12px; margin-right:10px;">Confirm</button>
                <button id="cancelCopyLabel" style="padding:6px 12px;">Cancel</button>
            </div>
        </div>
    </div>

    <div id="printPageModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:10000;">
        <div style="background:#fff; padding:20px 30px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.3); width:320px; text-align:center;">
            <h3 style="margin-bottom:15px;">Set Print Page Size (MM)</h3>
            <label>Width:</label><br>
            <input type="number" id="printPageWidth" style="width:100%; padding:6px; margin:6px 0;"><br>
            <label>Height:</label><br>
            <input type="number" id="printPageHeight" style="width:100%; padding:6px; margin:6px 0;"><br>
            <div style="margin-top:15px;">
                <button id="confirmPrintPage" style="padding:6px 12px; margin-right:10px;">Confirm</button>
                <button id="cancelPrintPage" style="padding:6px 12px;">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        // ========== GLOBAL VARIABLES ==========
        let labelFieldState = {}; 
        let stickerModal = document.getElementById('stickerModal');
        let modalFieldsContainer = document.getElementById('modalFieldsContainer');
        let currentModelName = "<?= $modelname ?? '' ?>";
        let previewCanvas = null;
        let isLocked = false;
        let selectedObject = null;
        let selectedNodeId = "";
        let deletedObjects = [];
        let printPageBox = null;
        let canvases = [];
        let selectedCanvasWrapper = null;
        const labelPreviewBox = document.querySelector('.label-preview-box');
        let currentDPI = 300;
        let currentPrinterSettings = {
            type: 'a4',
            width_mm: 210,
            height_mm: 297,
            dpi: 300,
            margins: { top: 10, bottom: 10, left: 10, right: 10 },
            orientation: 'portrait',
            labelsPerPage: 1,
            quality: 'normal'
        };

        // Printer Presets Database
        const printerPresets = {
            'a4_standard': {
                name: 'A4 Standard',
                type: 'a4',
                width_mm: 210,
                height_mm: 297,
                dpi: 300,
                margins: { top: 10, bottom: 10, left: 10, right: 10 },
                orientation: 'portrait',
                labelsPerPage: 1,
                quality: 'normal'
            },
            'a4_high_quality': {
                name: 'A4 High Quality',
                type: 'a4',
                width_mm: 210,
                height_mm: 297,
                dpi: 600,
                margins: { top: 5, bottom: 5, left: 5, right: 5 },
                orientation: 'portrait',
                labelsPerPage: 1,
                quality: 'high'
            },
            'zebra_gc420t': {
                name: 'Zebra GC420t',
                type: 'zebra',
                width_mm: 104,
                height_mm: 152,
                dpi: 203,
                margins: { top: 3, bottom: 3, left: 3, right: 3 },
                orientation: 'portrait',
                labelsPerPage: 1,
                quality: 'normal'
            },
            'zebra_zt410': {
                name: 'Zebra ZT410',
                type: 'zebra',
                width_mm: 104,
                height_mm: 152,
                dpi: 300,
                margins: { top: 3, bottom: 3, left: 3, right: 3 },
                orientation: 'portrait',
                labelsPerPage: 1,
                quality: 'high'
            },
            'brother_ql800': {
                name: 'Brother QL-800',
                type: 'thermal',
                width_mm: 62,
                height_mm: 100,
                dpi: 300,
                margins: { top: 2, bottom: 2, left: 2, right: 2 },
                orientation: 'portrait',
                labelsPerPage: 1,
                quality: 'normal'
            },
            'custom': {
                name: 'Custom Settings',
                type: 'custom',
                width_mm: 210,
                height_mm: 297,
                dpi: 300,
                margins: { top: 10, bottom: 10, left: 10, right: 10 },
                orientation: 'portrait',
                labelsPerPage: 1,
                quality: 'normal'
            }
        };

        // ========== PRINTER SETTINGS FUNCTIONS ==========
        function loadPrinterPreset(presetId) {
            const preset = printerPresets[presetId];
            if (!preset) return;
            
            // Update UI
            document.getElementById('printerType').value = preset.type;
            document.getElementById('pageWidth').value = preset.width_mm;
            document.getElementById('pageHeight').value = preset.height_mm;
            document.getElementById('dpiSlider').value = preset.dpi;
            document.getElementById('dpiValue').textContent = preset.dpi;
            document.getElementById('marginTop').value = preset.margins.top;
            document.getElementById('marginBottom').value = preset.margins.bottom;
            document.getElementById('marginLeft').value = preset.margins.left;
            document.getElementById('marginRight').value = preset.margins.right;
            document.getElementById('pageOrientation').value = preset.orientation;
            document.getElementById('printQuality').value = preset.quality;
            
            // Update active button
            document.querySelectorAll('.printer-preset-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Update global settings
            currentPrinterSettings = { ...preset };
            currentDPI = preset.dpi;
            
            showPrinterStatus(`Loaded ${preset.name} preset`, 'success');
            
            // Update print page if exists
            if (printPageBox) {
                updatePrintPageForPrinter();
            }
        }

        function changePrinterType() {
            const type = document.getElementById('printerType').value;
            const pageWidth = document.getElementById('pageWidth');
            const pageHeight = document.getElementById('pageHeight');
            
            switch(type) {
                case 'a4':
                    pageWidth.value = 210;
                    pageHeight.value = 297;
                    document.getElementById('dpiSlider').value = 300;
                    updateDPIValue();
                    break;
                case 'zebra':
                    pageWidth.value = 104;
                    pageHeight.value = 152;
                    document.getElementById('dpiSlider').value = 203;
                    updateDPIValue();
                    break;
                case 'thermal':
                    pageWidth.value = 62;
                    pageHeight.value = 100;
                    document.getElementById('dpiSlider').value = 300;
                    updateDPIValue();
                    break;
            }
            
            updatePrintSettings();
        }

        function updateDPIValue() {
            const dpi = document.getElementById('dpiSlider').value;
            document.getElementById('dpiValue').textContent = dpi;
            currentDPI = parseInt(dpi);
            updatePrintSettings();
        }

        function updatePageSize() {
            const width = parseFloat(document.getElementById('pageWidth').value) || 210;
            const height = parseFloat(document.getElementById('pageHeight').value) || 297;
            
            currentPrinterSettings.width_mm = width;
            currentPrinterSettings.height_mm = height;
            
            updatePrintSettings();
        }

        function updatePageOrientation() {
            const orientation = document.getElementById('pageOrientation').value;
            currentPrinterSettings.orientation = orientation;
            
            if (orientation === 'landscape') {
                // Swap width and height
                const temp = currentPrinterSettings.width_mm;
                currentPrinterSettings.width_mm = currentPrinterSettings.height_mm;
                currentPrinterSettings.height_mm = temp;
                
                document.getElementById('pageWidth').value = currentPrinterSettings.width_mm;
                document.getElementById('pageHeight').value = currentPrinterSettings.height_mm;
            }
            
            updatePrintSettings();
        }

        function updatePrintSettings() {
            // Get all current settings
            currentPrinterSettings = {
                type: document.getElementById('printerType').value,
                width_mm: parseFloat(document.getElementById('pageWidth').value) || 210,
                height_mm: parseFloat(document.getElementById('pageHeight').value) || 297,
                dpi: parseInt(document.getElementById('dpiSlider').value) || 300,
                margins: {
                    top: parseFloat(document.getElementById('marginTop').value) || 10,
                    bottom: parseFloat(document.getElementById('marginBottom').value) || 10,
                    left: parseFloat(document.getElementById('marginLeft').value) || 10,
                    right: parseFloat(document.getElementById('marginRight').value) || 10
                },
                orientation: document.getElementById('pageOrientation').value,
                labelsPerPage: parseInt(document.getElementById('labelsPerPage').value) || 1,
                quality: document.getElementById('printQuality').value
            };
            
            showPrinterStatus('Print settings updated', 'info');
        }

        function updatePrintPageForPrinter() {
            if (!printPageBox) return;
            
            const pxPerMM = currentDPI / 25.4;
            const widthPX = Math.round(currentPrinterSettings.width_mm * pxPerMM);
            const heightPX = Math.round(currentPrinterSettings.height_mm * pxPerMM);
            
            printPageBox.style.width = widthPX + 'px';
            printPageBox.style.height = heightPX + 'px';
            
            // Update ruler scale if exists
            if (typeof setupRulers === 'function') {
                setupRulers(currentPrinterSettings.width_mm, currentPrinterSettings.height_mm);
            }
        }

        function showPrinterStatus(message, type = 'info') {
            const statusDiv = document.getElementById('printerStatus');
            statusDiv.textContent = message;
            statusDiv.className = `printer-status ${type}`;
            
            setTimeout(() => {
                statusDiv.textContent = '';
                statusDiv.className = 'printer-status';
            }, 3000);
        }

        function savePrinterSettings() {
            updatePrintSettings();
            
            // Save to localStorage
            localStorage.setItem('printerSettings_' + currentModelName, JSON.stringify(currentPrinterSettings));
            
            // Save to server
            savePrinterSettingsToServer();
            
            showPrinterStatus('Printer settings saved successfully!', 'success');
        }

        async function savePrinterSettingsToServer() {
            try {
                const response = await fetch('<?= site_url("items/savePrinterSettings") ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
                    },
                    body: JSON.stringify({
                        modelname: currentModelName,
                        printer_settings: currentPrinterSettings,
                        user_id: "<?= session()->get('user_id') ?>"
                    })
                });
                
                const data = await response.json();
                if (data.status === 'success') {
                    console.log('Printer settings saved to server');
                }
            } catch (error) {
                console.error('Error saving printer settings:', error);
                showPrinterStatus('Error saving settings to server', 'error');
            }
        }

        function loadPrinterSettings() {
            // Try localStorage first
            const savedSettings = localStorage.getItem('printerSettings_' + currentModelName);
            if (savedSettings) {
                currentPrinterSettings = JSON.parse(savedSettings);
                applyPrinterSettings(currentPrinterSettings);
                showPrinterStatus('Loaded saved printer settings', 'success');
                return;
            }
            
            // Try server
            loadPrinterSettingsFromServer();
        }

        async function loadPrinterSettingsFromServer() {
            try {
                const response = await fetch(`<?= site_url("items/getPrinterSettings") ?>?modelname=${currentModelName}`);
                const data = await response.json();
                
                if (data.status === 'success' && data.settings) {
                    currentPrinterSettings = data.settings;
                    applyPrinterSettings(currentPrinterSettings);
                    showPrinterStatus('Loaded printer settings from server', 'success');
                }
            } catch (error) {
                console.error('Error loading printer settings:', error);
            }
        }

        function applyPrinterSettings(settings) {
            // Update UI
            document.getElementById('printerType').value = settings.type;
            document.getElementById('pageWidth').value = settings.width_mm;
            document.getElementById('pageHeight').value = settings.height_mm;
            document.getElementById('dpiSlider').value = settings.dpi;
            document.getElementById('dpiValue').textContent = settings.dpi;
            document.getElementById('marginTop').value = settings.margins.top;
            document.getElementById('marginBottom').value = settings.margins.bottom;
            document.getElementById('marginLeft').value = settings.margins.left;
            document.getElementById('marginRight').value = settings.margins.right;
            document.getElementById('pageOrientation').value = settings.orientation;
            document.getElementById('labelsPerPage').value = settings.labelsPerPage;
            document.getElementById('printQuality').value = settings.quality;
            
            currentDPI = settings.dpi;
            
            // Update print page if exists
            if (printPageBox) {
                updatePrintPageForPrinter();
            }
        }

        function showPrintPreview() {
            if (!printPageBox || !previewCanvas) {
                alert('Please create a print page and label first!');
                return;
            }
            
            const previewModal = document.getElementById('printPreviewModal');
            const previewBody = document.getElementById('printPreviewBody');
            
            // Calculate print layout
            const labelsPerPage = currentPrinterSettings.labelsPerPage;
            const pageWidthMM = currentPrinterSettings.width_mm;
            const pageHeightMM = currentPrinterSettings.height_mm;
            const marginTop = currentPrinterSettings.margins.top;
            const marginLeft = currentPrinterSettings.margins.left;
            
            const pxPerMM = currentDPI / 25.4;
            const pageWidthPX = Math.round(pageWidthMM * pxPerMM);
            const pageHeightPX = Math.round(pageHeightMM * pxPerMM);
            
            // Create preview HTML
            let previewHTML = `
                <div style="
                    width: ${pageWidthPX}px;
                    height: ${pageHeightPX}px;
                    background: white;
                    border: 1px solid #ccc;
                    position: relative;
                    margin: 0 auto;
                ">
                    <div style="
                        position: absolute;
                        top: ${marginTop * pxPerMM}px;
                        left: ${marginLeft * pxPerMM}px;
                        width: ${printPageBox.offsetWidth}px;
                        height: ${printPageBox.offsetHeight}px;
                        background: #f0f0f0;
                        border: 1px dashed #999;
                    ">
                        <div style="
                            position: absolute;
                            width: 100%;
                            height: 100%;
                            background-image: url(${getCanvasImageData()});
                            background-repeat: no-repeat;
                            background-size: contain;
                        "></div>
                    </div>
                </div>
                <div style="margin-top: 20px; text-align: center;">
                    <strong>Print Preview Settings:</strong><br>
                    Page: ${pageWidthMM}mm × ${pageHeightMM}mm | 
                    DPI: ${currentDPI} | 
                    Labels per page: ${labelsPerPage} | 
                    Quality: ${currentPrinterSettings.quality}
                </div>
            `;
            
            previewBody.innerHTML = previewHTML;
            previewModal.style.display = 'flex';
        }

        function closePrintPreview() {
            document.getElementById('printPreviewModal').style.display = 'none';
        }

        function printNow() {
            // Get print HTML
            const printHTML = generatePrintHTML();
            
            // Open print window
            const printWindow = window.open('', '_blank');
            printWindow.document.write(printHTML);
            printWindow.document.close();
            
            // Print after content loads
            printWindow.onload = function() {
                printWindow.print();
                printWindow.close();
            };
            
            closePrintPreview();
            showPrinterStatus('Print job sent to printer', 'success');
            markDone("chk-print");
        }

        function generatePrintHTML() {
            const labelsPerPage = currentPrinterSettings.labelsPerPage;
            const pageWidthMM = currentPrinterSettings.width_mm;
            const pageHeightMM = currentPrinterSettings.height_mm;
            const orientation = currentPrinterSettings.orientation;
            const margins = currentPrinterSettings.margins;
            
            // Calculate grid layout
            const cols = Math.ceil(Math.sqrt(labelsPerPage));
            const rows = Math.ceil(labelsPerPage / cols);
            
            const labelWidthMM = (pageWidthMM - margins.left - margins.right) / cols;
            const labelHeightMM = (pageHeightMM - margins.top - margins.bottom) / rows;
            
            const imageData = getCanvasImageData();
            
            return `
<!DOCTYPE html>
<html>
<head>
    <title>Print Labels</title>
    <style>
        @page {
            size: ${pageWidthMM}mm ${pageHeightMM}mm;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(${cols}, 1fr);
            grid-template-rows: repeat(${rows}, 1fr);
            width: ${pageWidthMM}mm;
            height: ${pageHeightMM}mm;
            gap: 2mm;
            padding: ${margins.top}mm ${margins.right}mm ${margins.bottom}mm ${margins.left}mm;
        }
        .label {
            width: ${labelWidthMM}mm;
            height: ${labelHeightMM}mm;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px dashed #ccc;
            box-sizing: border-box;
        }
        .label img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        @media print {
            .label {
                border: none;
            }
        }
    </style>
</head>
<body>
    ${Array(labelsPerPage).fill().map(() => `
        <div class="label">
            <img src="${imageData}" alt="Label">
        </div>
    `).join('')}
</body>
</html>`;
        }

        function getCanvasImageData() {
            if (!previewCanvas) return '';
            
            // Create a temporary canvas with correct DPI
            const tempCanvas = document.createElement('canvas');
            const pxPerMM = currentDPI / 25.4;
            
            tempCanvas.width = printPageBox.offsetWidth;
            tempCanvas.height = printPageBox.offsetHeight;
            
            const ctx = tempCanvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, tempCanvas.width, tempCanvas.height);
            
            // Get canvas data
            const canvasData = previewCanvas.toDataURL('image/png');
            
            // Return data URL
            return canvasData;
        }

        function testPrint() {
            // Create a test label
            const testHTML = `
<!DOCTYPE html>
<html>
<head>
    <title>Test Print</title>
    <style>
        @page { size: ${currentPrinterSettings.width_mm}mm ${currentPrinterSettings.height_mm}mm; margin: 0; }
        body { margin: 0; padding: 20px; font-family: Arial, sans-serif; }
        .test-label {
            border: 2px solid #000;
            padding: 20px;
            text-align: center;
        }
        h1 { color: #007bff; }
    </style>
</head>
<body>
    <div class="test-label">
        <h1>✅ Test Print Successful</h1>
        <p>Printer: ${currentPrinterSettings.type.toUpperCase()}</p>
        <p>Page Size: ${currentPrinterSettings.width_mm}mm × ${currentPrinterSettings.height_mm}mm</p>
        <p>DPI: ${currentDPI}</p>
        <p>Date: ${new Date().toLocaleString()}</p>
    </div>
</body>
</html>`;
            
            const testWindow = window.open('', '_blank');
            testWindow.document.write(testHTML);
            testWindow.document.close();
            
            setTimeout(() => {
                testWindow.print();
                testWindow.close();
            }, 500);
            
            showPrinterStatus('Test print generated', 'success');
        }

        // ========== MODIFIED PRINT FINAL PAGE FUNCTION ==========
        async function printFinalPage() {
            if (!previewCanvas) { 
                alert("⚠️ Please create a Preview Label first!"); 
                return; 
            }

            // Use printer settings
            showPrintPreview();
        }

        // ========== INITIALIZATION ==========
        window.addEventListener('load', function() {
            // Initialize rulers
            const rulerX = document.getElementById('rulerX').getContext('2d');
            const rulerY = document.getElementById('rulerY').getContext('2d');
            const workspace = document.getElementById('workspace');

            const DPI = 203;
            const pxPerMm = DPI / 25.4;

            function setupLabelPreviewBox(widthMm = 200, heightMm = 200) {
                workspace.width = widthMm * pxPerMm;
                workspace.height = heightMm * pxPerMm;

                rulerX.clearRect(0, 0, workspace.width, 20);
                rulerY.clearRect(0, 0, 20, workspace.height);

                rulerX.strokeStyle = "#000";
                rulerY.strokeStyle = "#000";
                rulerX.fillStyle = "#000";
                rulerY.fillStyle = "#000";
                rulerX.font = "12px Arial";
                rulerY.font = "12px Arial";

                // X Ruler
                for (let i = 0; i <= widthMm; i++) {
                    const x = i * pxPerMm;
                    rulerX.beginPath();
                    const displayNumber = (i - 10)/10;

                    if (i % 10 === 0) {
                        rulerX.lineWidth = 2;
                        rulerX.moveTo(x, 20); rulerX.lineTo(x, 0);
                        rulerX.stroke();
                        rulerX.fillText(displayNumber + "cm", x + 2, 10);
                    } else if (i % 5 === 0) {
                        rulerX.lineWidth = 1.5;
                        rulerX.moveTo(x, 20); rulerX.lineTo(x, 12);
                        rulerX.stroke();
                    } else {
                        rulerX.lineWidth = 1;
                        rulerX.moveTo(x, 20); rulerX.lineTo(x, 16);
                        rulerX.stroke();
                    }
                }

                // Y Ruler
                for (let i = 0; i <= heightMm; i++) {
                    const y = i * pxPerMm;
                    rulerY.beginPath();
                    const displayNumber = (i - 10)/10;

                    if (i % 10 === 0) {
                        rulerY.lineWidth = 2;
                        rulerY.moveTo(20, y); rulerY.lineTo(0, y);
                        rulerY.stroke();
                        rulerY.fillText(displayNumber + "cm", 2, y + 10);
                    } else if (i % 5 === 0) {
                        rulerY.lineWidth = 1.5;
                        rulerY.moveTo(20, y); rulerY.lineTo(12, y);
                        rulerY.stroke();
                    } else {
                        rulerY.lineWidth = 1;
                        rulerY.moveTo(20, y); rulerY.lineTo(16, y);
                        rulerY.stroke();
                    }
                }
            }

            setupLabelPreviewBox(200, 200);
            
            // Auto-open modal
            openModal();
            
            // Load saved printer settings
            loadPrinterSettings();
            
            // Initialize DPI display
            updateDPIValue();
        });

        // ========== EXISTING FUNCTIONS (keep your original code here) ==========
        // [All your existing functions remain the same - just add the printer functions above]
        // Example: openModal, closeModal, addModalField, renderModalFieldsToCanvas, etc.
        // ...
        
        // [Include all your existing JavaScript functions here]
        // They should remain exactly as they are in your original code

    </script>
</body>
</html>
