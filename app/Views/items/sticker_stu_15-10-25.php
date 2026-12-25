 <?php
// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON body
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        echo json_encode([
            'status' => 'error',
            'message' => 'No data received'
        ]);
        exit;
    }

    // Example: Save data into DB (here just printing)
    // In real project, insert into your database
    // foreach ($data as $field) { ... insert into DB ... }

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

  <!-- <meta name="viewport" content="width=device-width, initial-scale=1.0">  -->
    <title>Commander Label Designer</title>
   
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/bwip-js/dist/bwip-js-min.js"></script>



    <style>
      /* General Styles */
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
    gap: 0.3cm !important;          /* thoda kam gap for alignment */
    margin-bottom: 20px !important;
    box-sizing: border-box !important;
}

.labels-container.horizontal {
    flex-direction: row !important;
}

.labels-container.vertical {
    flex-direction: column !important;
}

.label-box {
    width: 4.6cm !important;        /* thoda chhota (safe zone for border) */
    height: 4.6cm !important;
    margin: 0.1cm !important;       /* safe margin around label */
    padding: 0 !important;
    border: 2px solid #000 !important; /* ✅ 2px solid border, full visible */
    box-sizing: border-box !important;
    background: #fff !important;    /* safe white background */
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    overflow: hidden !important;    /* avoid cut */
}

.label-box canvas {
    width: calc(100% - 4px) !important; /* andar content border se chipke na */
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
}

@media print {
  #labelsContainer {
    display: none !important;  /* preview container hide only on print */
  }
}
/* Wrapper for form + canvas */
.designer-wrapper {
  display: flex !important;
  flex-direction: row !important;
  align-items: flex-start !important;
  justify-content: space-between !important;
  gap: 20px !important;
  width: 100% !important;
  box-sizing: border-box !important;
}

/* Left Form */
.designer-form {
  flex: 1 !important;
  min-width: 400px !important;   /* itna chhota hoke bhi collapse nahi hoga */
  max-width: 50% !important;     /* half screen tak */
  overflow-y: auto !important;
  box-sizing: border-box !important;
}

/* Right Canvas */
.designer-canvas {
  flex: 1 !important;
  min-width: 400px !important;
  max-width: 50% !important;
  text-align: center !important;
  box-sizing: border-box !important;
}

/* Canvas itself responsive */
.designer-canvas canvas {
  max-width: 100% !important;
  height: auto !important;
}

/* ✅ Mobile view (stack) */
@media (max-width: 768px) {
  .designer-wrapper {
    flex-direction: column !important;
  }
  .designer-form, .designer-canvas {
    max-width: 100% !important;
    min-width: auto !important;
  }
}


  #editorToolbar {
  width: 100%;
  background: #f8f9fa;
  padding: 6px 10px;
  border-radius: 6px;
  margin-bottom: 8px;
  box-sizing: border-box;
  display: flex;
  flex-direction: column; /* 2 rows */
  gap: 6px;
}

/* Each row styling */
.toolbar-row {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

/* Dropdowns compact */
#fontSizePicker { width: 55px; font-size: 12px; padding: 2px; }
#fontFamilyPicker { width: 110px; font-size: 12px; padding: 2px; }
#fontStylePicker { width: 90px; font-size: 12px; padding: 2px; }
#fontColorPicker { width: 35px; height: 28px; padding: 0; }

/* Buttons */
#editorToolbar button {
  padding: 4px 6px;
  font-size: 13px;
  border-radius: 6px;
  border: 1px solid #ddd;
  background: white;
  cursor: pointer;
  transition: all 0.2s;
}
#editorToolbar button:hover { background: #e9ecef; }

.delete-btn { background: #f55 !important; color: #fff !important; }
.apply-btn { background: #28a745 !important; color: #fff !important; }


.app-container {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.controls {
    flex: 1 1 300px; /* Allow controls to grow and shrink */
    background: #fff;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
}



  @media (max-width: 768px) {
      .label-preview-container {
          width: 100%;
          padding: 10px; /* Adjust padding as needed */
          overflow: auto; /* Prevent overflow */
      }
      .label-preview {
          width: auto; /* or 100% */
          height: auto;
      }
      /* Adjust font size, buttons, etc. */
      .btn {
          width: 100%; /* Full-width buttons */
      }
  }
  
.label-box {
    flex: 1 1 calc(50% - 14px); /* Two per row on larger screens */
    max-width: calc(50% - 14px);
    height: auto;
    background: #fff;
    border: 1px solid #000000;
    box-sizing: border-box;
}

/* Control Group Styles */
.control-group {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 15px;
}

.control-group label {
    font-weight: 600;
    margin-right: 10px;
}

/* Button Styles */
button {
    padding: 10px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background-color 0.3s;
}

button.print-btn {
    background-color: #2196F3;
    color: #fff;
}

button.lock-btn {
    background-color: #ff9800;
    color: #fff;
}

/* Media Queries for Responsiveness */
@media (max-width: 768px) {
    .app-container {
        flex-direction: column; /* Stack controls and preview */
    }

    .controls {
        width: 100%; /* Full width for controls */
    }

    .label-box {
        flex: 1 1 100%; /* Full width for label boxes */
        max-width: 100%;
    }

    .label-preview {
        width: 100%; /* Full width for label preview */
    }
}

@media print {
    .no-print {
        display: none;
    }

    body {
        margin: 0;
        padding: 0;
    }

    .labels-container {
        display: flex !important;
        flex-wrap: wrap !important;
        justify-content: center !important;
        gap: 20px !important;
        padding: 0 !important;
    }

    .label-box {
        flex: 0 0 calc(50% - 20px) !important;
        max-width: calc(50% - 20px) !important;
        page-break-inside: avoid !important;
        border: 1px solid #000000 !important;
    }
}

      /* Main layout logic */
.labels-container.horizontal {
  flex-direction: row !important;
  flex-wrap: wrap !important;
}

.labels-container.vertical {
  flex-direction: column !important;
}

/* Print ke liye bhi same apply kar */
@media print {
  .labels-container.horizontal {
    flex-direction: row !important;
    flex-wrap: wrap !important;
  }

  .labels-container.vertical {
    flex-direction: column !important;
  }
}

      @media print {
  .no-print {
    display: none !important;
  }

  

  .labels-container {
    display: flex !important;
    flex-wrap: wrap !important;
    flex-direction: row !important;
    justify-content: center !important;
    gap: 12px !important;
    padding: 10px !important;
  }

  .label-box {
    flex: 0 0 calc(50% - 14px) !important;
    max-width: calc(50% - 14px) !important;
    page-break-inside: avoid !important;
    border: 1px solid #000000 !important;
    height: auto !important;
  }

  canvas {
    max-width: 100% !important;
    height: auto !important;
  }
}
        
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .app-container {
            display: flex;
            gap: 20px;
        }
        .controls {
            width: 300px;
            background: #f5f5f5;
            padding: 20px;
            border-radius: 5px;
            height: fit-content;
        }


/* Individual label box */
.label-box {
  padding: 0 !important;
  margin: 0 !important;
  background: transparent !important;
  border: none !important;
  box-shadow: none !important;
  overflow: hidden !important;
}




        /* 🔥 Toolbar-like layout for control-group */
.control-group {
  display: flex !important;
  align-items: center !important;
  justify-content: flex-start !important;
  gap: 16px !important;
  flex-wrap: nowrap !important;
  padding: 10px 15px !important;
  background: #ffffff !important;
  border: 1px solid #ddd !important;
  border-radius: 8px !important;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1) !important;
}

/* ✅ Font size & color labels inline */
.control-group label {
  display: flex !important;
  align-items: center !important;
  gap: 6px !important;
  font-weight: 600 !important;
  font-size: 14px !important;
  color: #333 !important;
  margin: 0 !important;
}

/* ✅ Select and color input compact */
.control-group select,
.control-group input[type="color"] {
  padding: 6px 8px !important;
  font-size: 14px !important;
  border: 1px solid #ccc !important;
  border-radius: 6px !important;
  cursor: pointer !important;
  background: #f9f9f9 !important;
}

/* ✅ Move buttons inline */
#moveButtons {
  display: flex !important;
  align-items: center !important;
  gap: 8px !important;
  margin-left: auto !important; /* push them to right side */
}

#moveButtons button {
  background: #e0e0e0 !important;
  border: 1px solid #ccc !important;
  border-radius: 6px !important;
  width: 36px !important;
  height: 36px !important;
  font-size: 18px !important;
  cursor: pointer !important;
  transition: background-color 0.3s !important;
}

#moveButtons button:hover {
  background: #d5d5d5 !important;
}

/* ✅ Apply to All button aligned to right side like navbar action */
.control-group + button {
  margin-left: 16px !important;
  padding: 8px 14px !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  border-radius: 6px !important;
  background: #007bff !important;
  color: #fff !important;
  border: none !important;
  cursor: pointer !important;
  transition: background-color 0.3s !important;
}

.control-group + button:hover {
  background: #0056b3 !important;
}

        /* Toolbar ko ek hi line me lane ke liye */
.label-preview .control-group {
  display: flex !important;
  flex-wrap: nowrap !important; /* ek hi line me rakhe */
  align-items: center !important;
  justify-content: center !important;
  gap: 10px !important;
  background: #ffffff !important;
  padding: 8px 15px !important;
  border-radius: 8px !important;
  border: 1px solid #ddd !important;
  margin-bottom: 15px !important;
}

/* Buttons ko ek jaisa look dene ke liye */
.label-preview .control-group button {
  min-width: 40px !important;
  min-height: 40px !important;
  font-size: 16px !important;
  border-radius: 8px !important;
}

/* Move buttons ko bhi same line me la */
#moveButtons {
  display: flex !important;
  flex-wrap: nowrap !important;
  gap: 8px !important;
  margin-top: 0 !important;
}

/* Move buttons bhi toolbar me chipka do */
.control-group #moveButtons {
  display: flex !important;
  flex-wrap: nowrap !important;
  gap: 8px !important;
  margin: 0 0 0 10px !important;
}


#previewCanvas {
  display: block !important;
  margin: 20px auto !important;
  border: 2px dashed #222 !important;   /* 🔥 dark grey */
  border-radius: 8px !important;
  background: #fff !important;
  max-width: 100% !important;
  overflow: hidden !important;
}

#hiddenLabels canvas {
  border: none;  /* hidden labels pe koi border nahi */
}


/* Agar parent container me scroll aa raha hai to ye laga */
.label-preview {
  overflow: visible !important; /* preview section scroll na ho */
}

      

/* Button base style */
.label-preview button {
  padding: 8px 12px !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  border: none !important;
  border-radius: 6px !important;
  cursor: pointer !important;
  transition: background 0.3s ease, transform 0.2s ease !important;
  color: #fff !important;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1) !important;
}

/* Specific button colors */
.label-preview button:nth-of-type(1) { background: #007bff !important; } /* B */
.label-preview button:nth-of-type(2) { background: #28a745 !important; } /* I */
.label-preview button:nth-of-type(3) { background: #e83e8c !important; } /* U */
.label-preview button:nth-of-type(4) { background: #17a2b8 !important; } /* Apply */

/* Hover effects */
.label-preview button:hover {
  opacity: 0.9 !important;
  transform: translateY(-2px) !important;
}

/* Move buttons */
#moveButtons {
  display: flex !important;
  justify-content: center !important;
  gap: 10px !important;
  margin-top: 15px !important;
}

#moveButtons button {
  background: #ffc107 !important;
  color: #333 !important;
  font-size: 16px !important;
  border-radius: 50% !important;
  width: 40px !important;
  height: 40px !important;
  line-height: 40px !important;
  padding: 0 !important;
  box-shadow: 0 2px 6px rgba(0,0,0,0.1) !important;
}

#moveButtons button:hover {
  background: #e0a800 !important;
  transform: scale(1.1) !important;
}

/* Canvas styling */
#previewCanvas {
  display: block !important;
  margin: 20px auto !important;
  border: 2px dashed #aaa !important;
  border-radius: 8px !important;
  background: #fff !important;
} */

    
.label-box {
    width: 500px;
    height: 300px;
}

        .labels-container {
            display: flex;
            gap: 5px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .labels-container.horizontal {
            flex-direction: row;
        }
        .labels-container.vertical {
            flex-direction: column;
        }
   
        .control-group {
            margin-bottom: 15px;
        }
        label {
            display: inline-block;
            width: 120px;
            font-weight: bold;
        }
        input, select, textarea {
            padding: 5px;
            width: 150px;
        }
        textarea {
            height: 60px;
            resize: vertical;
        }
        button {
            padding: 8px 15px;
            margin: 5px 0;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background: #45a049;
        }
        button.print-btn {
            background: #2196F3;
        }
        button.print-btn:hover {
            background: #0b7dda;
        }
        button.lock-btn {
            background: #ff9800;
        }
        button.lock-btn:hover {
            background: #e68a00;
        }
        @media print {
  .no-print {
    display: none;
  }

  body {
    margin: 0;
    padding: 0;
  }

  .print-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0 auto;
  }

  .print-table td {
    padding: 6px 4px; /* Less spacing for more labels */
    vertical-align: top;
  }

  .sticker-label {
    width: 300px;
    height: auto;
    border: 1px solid #000000;
    padding: 8px;
    font-size: 12px;
    box-sizing: border-box;
    display: inline-block;
    page-break-inside: avoid;
  }
}

    
  body {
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

.app-container {
  display: flex;
  gap: 20px;
  flex-wrap: wrap;
}

.controls {
  width: 320px;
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
input[type="email"],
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

button.print-btn {
  background-color: #2196F3;
}

button.print-btn:hover {
  background-color: #0b7dda;
}

button.lock-btn {
  background-color: #ff9800;
}

button.lock-btn:hover {
  background-color: #e68a00;
}



.labels-container.horizontal {
  flex-direction: row;
}

.labels-container.vertical {
  flex-direction: column;
}


.label-box {
  flex: 0 0 calc(50% - 20px); /* two per row */
  max-width: calc(50% - 20px);
  height: auto;
  background: #fff;
  border: 1px solid #000000;
  box-sizing: border-box;
}

@media print {
  .labels-container {
    display: flex !important;
    flex-wrap: wrap !important;
    justify-content: center !important;
    gap: 20px !important;
    padding: 0 !important;
  }

  .label-box {
    flex: 0 0 calc(50% - 20px) !important;
    max-width: calc(50% - 20px) !important;
    page-break-inside: avoid !important;
    border: 1px solid #000000 !important;
  }
}

@media (max-width: 768px) {
  .app-container {
    flex-direction: column;
  }

  .controls {
    width: 100%;
  }


  h1, h2, h3 {
    color: #222;
    margin-bottom: 16px;
  }

  .container {
    max-width: 800px;
    margin: 20px auto;
    background-color: #fff;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
  }

  form {
    display: flex;
    flex-direction: column;
    gap: 16px;
  }

  label {
    font-weight: 600;
    margin-bottom: 4px;
  }

  input[type="text"],
  input[type="number"],
  input[type="email"],
  select,
  textarea {
    padding: 10px 14px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s;
    width: 100%;
    box-sizing: border-box;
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
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 16px;
    transition: background-color 0.3s;
  }

  button:hover {
    background-color: #0056b3;
  }

  .qr-display {
    text-align: center;
    margin-top: 30px;
    padding: 20px;
    border: 1px dashed #ccc;
    border-radius: 12px;
    background-color: #fafafa;
  }

  .qr-display img {
    max-width: 100%;
    height: auto;
  }

  .success-message, .error-message {
    padding: 12px 16px;
    border-radius: 8px;
    margin-top: 16px;
    font-weight: 500;
  }

  .success-message {
    background-color: #d4edda;
    color: #155724;
  }

  .error-message {
    background-color: #f8d7da;
    color: #721c24;
  }



#applyBox {
  transform: translateX(40px); /* 👈 Move right */
}

#canvasPreview {
  width: 600px !important;
  height: 400px !important;
  border: 1px solid #000 !important;
  margin-bottom: 20px !important;
}
.label-preview {
  width: 100%;
  max-width: 820px;
  padding: 20px;
  background-color: #fff;
  border-radius: 12px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
}

.preview-box {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 320px; /* slightly taller than canvas */
  border: 1px dashed #ccc;
  background-color: #fafafa;
  border-radius: 10px;
  margin-bottom: 20px;
}
.control-group {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 40px;
  margin-bottom: 15px;
}

/* Left side controls */
.font-controls {
  display: flex;
  align-items: center;
  gap: 12x;
}

/* Right side buttons */
.button-controls {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-left: auto;
}

.control-group label {
  font-size: 14px;
  font-weight: 500;
  color: #333;
}

.control-group select,
.control-group input[type="color"] {
  padding: 4px 8px;
  font-size: 14px;
  border: 1px solid #ccc;
  border-radius: 4px;
  background: #f9f9f9;
  outline: none;
}

.control-group button {
  background-color: #e0e0e0;
  color: #333;
  border: 1px solid #ccc;
  padding: 6px 12px;
  border-radius: 4px;
  font-size: 14px;
  font-weight: bold;
  cursor: pointer;
  transition: background-color 0.2s ease;
}

.control-group button:hover {
  background-color: #d5d5d5;
}
#moveButtons button {
  background-color: #e0e0e0;
  border: 1px solid #ccc;
  border-radius: 4px;
  padding: 6px 10px;
  font-size: 16px;
  cursor: pointer;
}
#moveButtons button:hover {
  background-color: #d5d5d5;
}


 .delete-btn {
       margin-left: 8px;
       background: red;
       color: white;
       border: none;
       border-radius: 4px;
       cursor: pointer;
       padding: 2px 6px;
     }
.modal {
    position: fixed;
    top: 0; left:0; right:0; bottom:0;
    background: rgba(0,0,0,0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}
.modal-content {
    position: relative;
}
.modal-field-row input, .modal-field-row select {
    padding: 4px 6px;
}
.modal-field-row input,
.modal-field-row select {
    font-size: 14px;
}

.modal-field-row button:hover {
    background: #c0392b;
}

.modal-content h3 {
    margin-bottom: 15px;
    font-size: 18px;
    color: #333;
}
/* Canvas ke parent ko sticky banado */
.preview-canvas-wrapper {
  position: sticky;
  top: 10px;   /* jitna gap chahiye upar se */
  align-self: flex-start;
}

    </style>
</head>
<body>
  <BR><BR>

      <button type="button" onclick="addModalField()">+ Add Field</button>
        <!-- <hr> -->
        <button type="button" onclick="saveModalFields()">Save Sticker Form</button>

        <button id="showQRDataBtn">Show QR Data</button>

<div id="modalOverlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:999;"></div>
<div id="qrDataModal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%);
     background:#fff; padding:20px; border-radius:8px; width:400px; max-width:90%; z-index:1000;">
    <h2>QR Data</h2>
    <div id="qrDataContent" style="margin-top:10px;"></div>
    <button id="closeQRDataModal" style="margin-top:15px;">Close</button>
</div>



<a href="<?= site_url('items/sticker_form?id='.$id.'&modelno='.$modelno.'&modelname='.$modelname.'&category='.$category.'&open=edit') ?>">
    <button type="button">Edit Field</button>
</a>


 
   <center><h1 class="no-print">Commander Label Designer</h1></center> 

   
    
    <div class="app-container">
        <div class="controls no-print">
              <h2>Product Specifications</h2>
           
<input type="hidden" id="companyName" value="Factor Enovations Pvt Ltd">
<input type="hidden" id="website" value="efactor.tech">
<input type="hidden" id="address" value="Hyderabad -62">
<input type="hidden" id="tagline" value="">
        <div class="control-group">

            
    <label for="productName">Product Name:</label>
    <input type="text" id="productName" value="<?php echo htmlspecialchars($category); ?>" placeholder="Enter Product name" readonly>
 <!-- <button class="delete-btn" onclick="deleteField(this)">❌DELETE</button> -->
  </div>

<div class="control-group">
    <label for="modelInput">Model:</label>
    <input type="text" id="modelInput" value="<?php echo htmlspecialchars($modelname); ?>" placeholder="Enter model name" readonly>
 <!-- <button class="delete-btn" onclick="deleteField(this)">❌DELETE</button> -->
  </div>

            <div class="form-container">

<div id="stickerModal" class="modal" style="display:none;">
    <div class="modal-content" style="width:320px; padding:20px; background:#fff; border-radius:8px;">
        <!-- <h3>Sticker Form: <?= esc($modelname ?? '') ?></h3> -->
        <div id="modalFieldsContainer"></div>
        
    </div>
</div>
</div>
       

            <input type="hidden" id="capacityInput" placeholder="Enter capacity">
<input type="hidden" id="rangeInput" placeholder="Enter working range">
<input type="hidden" id="outputInput" placeholder="Enter output">
<input type="hidden" id="domInput" placeholder="Date of manufacture">
<input type="hidden" id="mrpInput" placeholder="Enter MRP">
<input type="hidden" id="serialInput" placeholder="Serial number">

            <label for="borderOption">Border</label>

<select id="borderOption">
  <option value="no">No</option>
  <option value="yes">Yes</option>
  
</select>



 <BR><BR>
<div class="control-group">
  <label for="includeBarcode">Include Barcode:</label>
  <select id="includeBarcode">
    <option value="">-- Select Type --</option>
    <!-- <option value="yes" selected>Yes</option> -->
       <option value="yes">Yes</option>
    <option value="no">No</option>
  </select>
   <!-- <button class="delete-btn" onclick="deleteField(this)">❌DELETE</button> -->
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
 <!-- <button class="delete-btn" onclick="deleteField(this)">❌DELETE</button> -->

<br><br>


<label for="barcodeValue">Barcode Value:</label>
<div style="display: flex; align-items: center; gap: 5px; max-width: 250px;">
  <input type="text" id="barcodeValue" placeholder="Enter value" style="flex: 1; padding: 5px;">
  <button type="button" onclick="generateBarcode()" style="padding: 5px 10px; cursor: pointer;">
    ➡️
  </button>
   <!-- <button class="delete-btn" onclick="deleteField(this)">❌DELETE</button> -->
</div>




<label for="nodeDropdown">Select Node ID:</label>
<select id="nodeDropdown" onchange="document.getElementById('Nodeinput').value=this.value">
    <option value="">--Select Node ID--</option>
    <?php if (!empty($nodeIds)): ?>
        <?php foreach ($nodeIds as $node): ?>
            <option value="<?= $node; ?>"><?= $node; ?></option>
        <?php endforeach; ?>
    <?php endif; ?>
</select>

 <label for="labelWidth">Label Width:</label>
<input type="number" id="labelWidth" placeholder="Width (cm)" value="4.6"><br>
<label for="labelHeight">Label Height:</label>
<input type="number" id="labelHeight" placeholder="Height (cm)" value="4.6">
<br><br>

<label for="qrSizeInput">QR Size (mm):</label>
<select id="qrSizeInput">
   <option value="12"selected>12 mm</option>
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


            <h2>Print Settings</h2>
            <div class="control-group">
                <label for="labelCount">Number of Labels:</label>
                <select id="labelCount">
                    <option value="1">1</option>
                    <option value="2" selected>2</option>
                    <option value="4">4</option>
                    <option value="6">6</option>
                     <option value="8">8</option>
                      <!-- <option value="10">10</option> if needed -->
                </select>
                 <!-- <button class="delete-btn" onclick="deleteField(this)">❌DELETE</button> -->
            </div>
            <div class="control-group">
                <label for="printLayout">Print Layout:</label>
                <select id="printLayout">
                    <option value="horizontal">Horizontal</option>
                    <option value="vertical">Vertical</option>
                </select>
                 <!-- <button class="delete-btn" onclick="deleteField(this)">❌DELETE</button> -->
            </div>
            <div class="control-group">
                <label for="logoUpload">Upload Logo:</label>
                <input type="file" id="logoUpload" accept="image/*">
                 <!-- <button class="delete-btn" onclick="deleteField(this)">❌DELETE</button> -->
            </div>
            <button onclick="updateAllLabels()">Update Labels</button>
            <button class="print-btn" onclick="printLabels()">Print Labels</button>
            <button class="lock-btn" onclick="toggleLockAll()">Lock/Unlock All</button><br>
    
        </div>
<!-- Preview Editor Box -->
<div class="label-preview no-print">
  <center><h3>Label Preview Editor</h3></center>

  <div class="control-group">
    
     <label>Font Size: 
    <select id="fontSizePicker">
      <option value="8">8</option>
      <option value="10" selected>10</option>
      <option value="12">12</option>
      <option value="14">14</option>
      <option value="16">16</option>
      <option value="18">18</option>
      <option value="20">20</option>
      <option value="22">22</option>
      <option value="24">24</option>
      <option value="26">26</option>
        <option value="28">28</option>
          <option value="30">30</option>
            <option value="32">32</option>
    </select>
  </label><br>
  <label>Font Color:
    <input type="color" id="fontColorPicker" value="#000000">
  </label>

  <button onclick="toggleBold()">B</button>
  <button onclick="toggleItalic()">I</button>
  <button onclick="toggleUnderline()">U</button>

  <!-- 🔥 New Font Style dropdown -->
  <select id="fontFamilyPicker">
    <option value="Arial" style="font-family: Arial;">Arial</option>
    <option value="Verdana" style="font-family: Verdana;">Verdana</option>
    <option value="Tahoma" style="font-family: Tahoma;">Tahoma</option>
    <option value="Times New Roman" style="font-family: 'Times New Roman';">Times New Roman</option>
    <option value="Georgia" style="font-family: Georgia;">Georgia</option>
    <option value="Courier New" style="font-family: 'Courier New';">Courier New</option>
    <option value="Impact" style="font-family: Impact;">Impact</option>
  </select>

  <div id="moveButtons">
    <button onclick="moveSelected('up')">⬆️</button>
    <button onclick="moveSelected('left')">⬅️</button>
    <button onclick="moveSelected('down')">⬇️</button>
    <button onclick="moveSelected('right')">➡️</button>
  </div>

  <button onclick="deleteSelected()">🗑 Delete Selected</button>
  <button onclick="undoDelete()">↩ Undo</button>

 <!-- <button onclick="applyPreviewToAll()">Apply to All</button> -->
  <button onclick="syncPreviewToAll()">Apply to All</button>


  
</div>

<div class="preview-canvas-wrapper">
 <canvas id="previewCanvas" width="400" height="400" style="border:1px solid #ccc;"></canvas>
</div>

   
</div>
</div>   
</div>

         <div class="labels-container" id="labelsContainer"> </div>
</div>

        </div>
        
        <br><br><br><br><br>
    </div>
    <script>
    let stickerModal = document.getElementById('stickerModal');
let modalFieldsContainer = document.getElementById('modalFieldsContainer');
let currentModelName = "<?= $modelname ?? '' ?>";
let showAdvancedFields = false; // default me sirf name & value

// ---------------- Open / Close Modal ----------------
function openModal() {
    stickerModal.style.display = 'block';
    fetchStickerForm();
}

function closeModal() {
    stickerModal.style.display = 'none';
}

// function addModalField(name = '', value = '', inputType = 'manual', keywordType = 'variable') {
//     if (!document.querySelector('#qr-fields-heading')) {
//         const heading = document.createElement('h5');
//         heading.id = 'qr-fields-heading';
//         heading.innerText = 'Show in QR';
//         heading.style.margin = '15px 0';
//         heading.style.fontWeight = '600';
//         heading.style.color = '#333';
//         heading.style.textAlign = 'right';
//         modalFieldsContainer.prepend(heading);
//     }

//     const row = document.createElement('div');
//     row.className = 'form-group';
//     row.style.marginBottom = '10px';

//     const readonlyAttr = (keywordType === 'constant') ? 'readonly' : '';
//     const bgColor = (keywordType === 'constant') ? '#e0e0e0' : '#fff';

//     row.innerHTML = `
//         <div style="display:flex; align-items:center; gap:8px;">
            
//             <!-- Field Name -->
//             <input type="text" class="modal-field-name form-control" placeholder="Field Name" 
//                 value="${name}" ${readonlyAttr}
//                 style="flex:0.6; min-width:120px; max-width:160px; padding:7px 10px; border:1px solid #ccc; border-radius:4px; background:${bgColor};">
                
//             <!-- Field Value -->
//             <input type="text" class="modal-field-value form-control" placeholder="Field Value" 
//                 value="${value}" ${readonlyAttr}
//                 style="flex:1.2; min-width:100px; max-width:150px; padding:7px 10px; border:1px solid #ccc; border-radius:4px; background:${bgColor};">

//             <!-- Keyword Checkbox -->
//             <input type="checkbox" class="qr-keyword-checkbox" title="Include Field Name in QR"
//                 style="transform:scale(1.2); cursor:pointer;">

//             <!-- Value Checkbox -->
//             <input type="checkbox" class="qr-include-checkbox" title="Include Value in QR"
//                 style="transform:scale(1.2); cursor:pointer;">
//         </div>
//     `;

//     modalFieldsContainer.appendChild(row);

//     // 🔥 Live update on typing
//     row.querySelectorAll('input').forEach(input => {
//         input.addEventListener('input', () => updateLabelContent(previewCanvas));
//     });

//     // ✅ QR update on checkbox toggle
//     row.querySelectorAll('.qr-include-checkbox, .qr-keyword-checkbox').forEach(cb => {
//         cb.addEventListener('change', () => {
//             handleNodeOrBarcodeChange();
//         });
//     });

//     updateLabelContent(previewCanvas);
// }
function addModalField(name = '', value = '', inputType = 'manual', keywordType = 'variable') {
    if (!document.querySelector('#qr-fields-heading')) {
        const heading = document.createElement('h5');
        heading.id = 'qr-fields-heading';
        heading.innerText = 'Show in QR';
        heading.style.margin = '15px 0';
        heading.style.fontWeight = '600';
        heading.style.color = '#333';
        heading.style.textAlign = 'right';
        modalFieldsContainer.prepend(heading);
    }

    const row = document.createElement('div');
    row.className = 'form-group';
    row.style.marginBottom = '10px';

    const readonlyAttr = (keywordType === 'constant') ? 'readonly' : '';
    const bgColor = (keywordType === 'constant') ? '#e0e0e0' : '#fff';

    row.innerHTML = `
        <div style="display:flex; align-items:center; gap:8px;">
            <input type="text" class="modal-field-name form-control" placeholder="Field Name" 
                value="${name}" ${readonlyAttr}
                style="flex:0.6; min-width:120px; max-width:160px; padding:7px 10px; border:1px solid #ccc; border-radius:4px; background:${bgColor};">
            <input type="text" class="modal-field-value form-control" placeholder="Field Value" 
                value="${value}" ${readonlyAttr}
                style="flex:1.2; min-width:100px; max-width:150px; padding:7px 10px; border:1px solid #ccc; border-radius:4px; background:${bgColor};">
            <input type="checkbox" class="qr-keyword-checkbox" title="Include Field Name in QR"
                style="transform:scale(1.2); cursor:pointer;">
            <input type="checkbox" class="qr-include-checkbox" title="Include Value in QR"
                style="transform:scale(1.2); cursor:pointer;">
        </div>
    `;

    modalFieldsContainer.appendChild(row);

    // 🔥 Live update on typing
    row.querySelectorAll('input').forEach(input => {
        input.addEventListener('input', () => updateLabelContent(previewCanvas));
    });

    // ✅ QR update on checkbox toggle + validation
    row.querySelectorAll('.qr-include-checkbox, .qr-keyword-checkbox').forEach(cb => {
        cb.addEventListener('click', function(e) {
            const nodeDropdown = document.getElementById("nodeDropdown");
            const nodeId = nodeDropdown?.value || '';
            if (!nodeId) return;

            const model = document.getElementById("modelInput")?.value || "";
            const dom   = document.getElementById("domInput")?.value || "";

            let qrContent = `EF/${model}/${dom}/${nodeId}`;

            // Extra fields
            const fieldRows = document.querySelectorAll("#modalFieldsContainer .form-group");
            fieldRows.forEach(r => {
                const keywordCb = r.querySelector(".qr-keyword-checkbox");
                const valueCb   = r.querySelector(".qr-include-checkbox");
                const fieldName  = r.querySelector(".modal-field-name")?.value || "";
                const fieldValue = r.querySelector(".modal-field-value")?.value || "";

                let fieldContent = "";
                if (keywordCb?.checked) fieldContent += fieldName;
                if (valueCb?.checked) fieldContent += (fieldContent ? ":" : "") + fieldValue;
                if (fieldContent) qrContent += `/${fieldContent}`;
            });

            const qrSizeMm = getQrSizeMm();
            const maxChars = qrSizeMm * 5;

            if (qrContent.length > maxChars) {
                alert(`⚠️ Data too long (${qrContent.length} chars) for ${qrSizeMm} mm.\n` +
                      `Max allowed: ${maxChars} chars.\nPlease shorten data or increase QR size.`);
                e.preventDefault();  // ✅ stop checkbox toggle
                return false;
            }

            // ✅ valid → generate QR
            handleNodeOrBarcodeChange();
        });
    });

    updateLabelContent(previewCanvas);
}


function fetchStickerForm() {
    modalFieldsContainer.innerHTML = ''; // Clear old fields

    // fetch("<?= site_url('items/getFields') ?>")
    fetch("<?= site_url('items/getFields') ?>?modelname=" + encodeURIComponent(currentModelName))

        .then(res => res.json())
        .then(data => {
            if(data.status === 'success'){
                // Filter by modelname
                const forms = data.fields.filter(f => f.modelname === currentModelName);
                if(forms.length > 0){
                    const form = forms[0]; // Single row per modelname
                    const names = form.field_name.split(',').map(s=>s.trim());
                    const values = form.field_value.split(',').map(s=>s.trim());
                    const keywordTypes = form.keyword_type.split(',').map(s=>s.trim());

                    for(let i=0; i<names.length; i++){
                        addModalField(names[i], values[i], 'manual', keywordTypes[i] || 'variable');
                    }

                    // ✅ Canvas update after backend fields are loaded
                    updateLabelContent(previewCanvas); // ya jo bhi tera fabric.Canvas ka instance hai
                }
            }
        })
        .catch(err => console.error(err));
}


function saveModalFields() {
    const fieldNames = Array.from(document.querySelectorAll('.modal-field-name'))
        .map(f => f.value.trim())
        .join(',');

    const fieldValues = Array.from(document.querySelectorAll('.modal-field-value'))
        .map(f => f.value.trim())
        .join(',');

    // ✅ Agar select box nahi hai, default "manual" & "variable" set karenge
    const totalFields = document.querySelectorAll('.modal-field-name').length;

    let inputTypes = Array.from(document.querySelectorAll('.modal-input-type'))
        .map(f => f ? f.value : 'manual');

    let keywordTypes = Array.from(document.querySelectorAll('.modal-keyword-type'))
        .map(f => f ? f.value : 'variable');

    // ✅ Agar select boxes hi nahi mile (new wala case), har field ke liye defaults generate karo
    if (inputTypes.length === 0) {
        inputTypes = Array(totalFields).fill('manual');
    }
    if (keywordTypes.length === 0) {
        keywordTypes = Array(totalFields).fill('variable');
    }

    fetch("<?= site_url('items/saveFields') ?>", {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
        },
        body: JSON.stringify({
            modelname: currentModelName,
            field_name: fieldNames,
            field_value: fieldValues,
            input_type: inputTypes.join(','),     // ✅ Always defaulted if missing
            keyword_type: keywordTypes.join(','), // ✅ Always defaulted if missing
            user_id: "<?= session()->get('user_id') ?>"
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            alert(data.message);
            // closeModal();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Something went wrong while saving!');
    });
}

// 🔥 Page load par hi auto fetch
window.onload = () => {
    openModal(); // 🔥 Modal bhi auto open ho jayega
};

// };

</script>
<!-- <STOP><STOP></STOP> -->
<script>
/* ============ Globals ============ */
let canvases = [];            // [0] = preview (dummy), others = print labels
let previewCanvas = null;     // Fabric canvas for preview
let isLocked = false;
let selectedObject = null;
let keywordCount = 0;
const maxKeywords = 10;
let keywordsEnabled = false; // toggle state
let deletedObjects = [];


// Safe DOM getters (avoid null early)
const $ = (id) => document.getElementById(id);


async function fetchNodeIds(modelname) {
    try {
        // Fetch Node IDs from server
        let response = await fetch(`/index.php/items/getNodeId?modelname=${encodeURIComponent(modelname)}`);
        let data = await response.json();
        console.log("Node IDs fetched:", data);

        let dropdown = document.getElementById("nodeDropdown");

        // Agar dropdown already populated hai (ignore first option) → overwrite na karo
        if (dropdown.options.length > 1) return;

        // Clear existing options except the placeholder
        dropdown.innerHTML = '<option value="">--Select Node ID--</option>';

        // Populate dropdown
        if (data.status === "success" && data.node_ids.length > 0) {
            data.node_ids.forEach(id => {
                let opt = document.createElement("option");
                opt.value = id;
                opt.textContent = id;
                dropdown.appendChild(opt);
            });
        } else {
            console.warn("No Node IDs found for this model!");
        }
    } catch (err) {
        console.error("Error fetching Node IDs:", err);
    }
}

// Call fetch only after DOM is ready
document.addEventListener("DOMContentLoaded", function() {
    fetchNodeIds("<?= $modelname ?>");
});


// Optional: update Nodeinput when dropdown changes
document.getElementById("nodeDropdown").addEventListener("change", function() {
    document.getElementById("Nodeinput").value = this.value;
});

document.getElementById("showQRDataBtn").addEventListener("click", () => {
    if (!window.currentQRData || Object.keys(window.currentQRData).length === 0) {
        alert("No QR data available!");
        return;
    }

    let html = "<ul style='padding-left:20px;'>";
    for (let key in window.currentQRData) {
        html += `<li><strong>${key}:</strong> ${window.currentQRData[key]}</li>`;
    }
    html += "</ul>";

    document.getElementById("qrDataContent").innerHTML = html;
    document.getElementById("qrDataModal").style.display = "block";
    document.getElementById("modalOverlay").style.display = "block";
});

document.getElementById("closeQRDataModal").addEventListener("click", () => {
    document.getElementById("qrDataModal").style.display = "none";
    document.getElementById("modalOverlay").style.display = "none";
});

document.getElementById("modalOverlay").addEventListener("click", () => {
    document.getElementById("qrDataModal").style.display = "none";
    document.getElementById("modalOverlay").style.display = "none";
});


function toggleBarcodeInputs() {
  const includeBarcode = document.getElementById('includeBarcode');
  const barcodeType = document.getElementById('barcodeType');
  const barcodeTypeLabel = document.querySelector('label[for="barcodeType"]');
  const barcodeValue = document.getElementById('barcodeValue');
  const barcodeValueContainer = barcodeValue.parentElement;
  const barcodeValueLabel = document.querySelector('label[for="barcodeValue"]');

  if (!barcodeType || !barcodeTypeLabel || !barcodeValue || !barcodeValueContainer || !barcodeValueLabel) return;

  if (includeBarcode.value === 'yes') {
    barcodeType.style.display = 'inline-block';
    barcodeTypeLabel.style.display = 'inline-block';
    barcodeValueContainer.style.display = 'flex';
    barcodeValueLabel.style.display = 'inline-block';
  } else {
    barcodeType.style.display = 'none';
    barcodeTypeLabel.style.display = 'none';
    barcodeValueContainer.style.display = 'none';
    barcodeValueLabel.style.display = 'none';
  }
}

document.getElementById('includeBarcode').addEventListener('change', toggleBarcodeInputs);
toggleBarcodeInputs(); // initialize on page load

/* ============ Helpers: QR + Barcode ============ */
function makeQRDataURL(value, size = 100, color = '#111111') {
  const qr = new QRious({ value, size, foreground: color });
  return qr.toDataURL();
}

function addOrReplaceImage(canvasInstance, dataURL, props, nameKey = 'qrCode') {
  const existing = canvasInstance.getObjects().find(o => o.name === nameKey);
  if (existing) canvasInstance.remove(existing);

  fabric.Image.fromURL(dataURL, img => {
    img.set({
      ...props,
      selectable: !isLocked,
      evented: !isLocked,
      hasControls: !isLocked,
      name: nameKey
    });
    canvasInstance.add(img);
    canvasInstance.renderAll();
  });
}


function initLabel(canvasInstance, index) {
  const isPreview = canvasInstance === previewCanvas;

  const bgRect = new fabric.Rect({
    width: 600,
    height: 348,
    left: 1,
    top: 1,
    fill: '#ffffff',
    stroke: isPreview ? '#aaa' : null, // ✅ only preview
    strokeWidth: isPreview ? 1.5 : 0,
    selectable: false,
    evented: false,
    name: 'background'
  });

  canvasInstance.add(bgRect);
  updateLabelContent(canvasInstance, index);
}

/* ============ Text utils ============ */
function splitTextIntoLines(text, maxLength) {
  const words = (text || '').split(' ');
  const lines = [];
  let current = words[0] || '';
  for (let i = 1; i < words.length; i++) {
    if ((current + ' ' + words[i]).length <= maxLength) current += ' ' + words[i];
    else { lines.push(current); current = words[i]; }
  }
  if (current) lines.push(current);
  return lines;
}

/* ============ Serial ============ */
function generateUniqueSerialNumber() {
  const today = new Date();
  const month = String(today.getMonth() + 1).padStart(2, '0');
  const year  = String(today.getFullYear()).slice(-2);
  const rand  = Math.floor(10000000 + Math.random() * 90000000);
  return `${month}${year}${rand}`;
}

function generateSerialNumber() {
  const lastSerial = generateUniqueSerialNumber();

  // Only update preview
  if (previewCanvas) {
    const serialObj = previewCanvas.getObjects().find(o => o.name === 'serial');
    if (serialObj) {
      serialObj.text = `SL.No: ${lastSerial}`;
      serialObj.setCoords();
      previewCanvas.renderAll();
    }
  }

  // update input box
  $("serialInput").value = lastSerial;
}

function updateLabelContent(canvasInstance, index = 0) {
    // remove dynamic objects except bg/logo/qr/bar
    canvasInstance.getObjects().forEach(obj => {
        if (!['background','logo','qrCode','barCode'].includes(obj.name)) {
            canvasInstance.remove(obj);
        }
    });

    let topPosition = 10;
    const productName = document.getElementById("productName").value || '';
    const nameLines = splitTextIntoLines(productName, 30);
    nameLines.forEach((line, i) => {
        const t = new fabric.Text(line, {
            left: 10,
            top: topPosition,
            // fontSize: i === 0 ? 20 : 14,
             fontSize: 30,
            fontWeight: i === 0 ? 'bold' : 'normal',
            fill: '#000000',
            fontFamily: 'Verdana',
            selectable: !isLocked,
            evented: !isLocked,
            hasControls: !isLocked,
            name: `productName_${i}`
        });
        t.scaleX = 0.6;
        t.scaleY = 0.8;
        canvasInstance.add(t);
        topPosition += i === 0 ? 28 : 18;
    });

    const modelVal = document.getElementById("modelInput").value || '';
    const modelObj = new fabric.Text(`Model: ${modelVal}`, {
        left: 10,
        top: topPosition,
        fill: '#000000',
        fontWeight: 'bold',
          fontSize: 30,
        fontFamily: 'Verdana',
        selectable: !isLocked,
        evented: !isLocked,
        hasControls: !isLocked,
        name: 'model'
    });
    modelObj.scaleX = 0.5;
    modelObj.scaleY = 0.8;
    canvasInstance.add(modelObj);
    topPosition += 30;

    // ✅ Add modal fields dynamically
    const fieldNames = Array.from(document.querySelectorAll('.modal-field-name')).map(f => f.value);
    const fieldValues = Array.from(document.querySelectorAll('.modal-field-value')).map(f => f.value);

    for (let i = 0; i < fieldNames.length; i++) {
        if(fieldNames[i] && fieldValues[i]){
            const fieldObj = new fabric.Text(`${fieldNames[i]}: ${fieldValues[i]}`, {
                left: 10,
                top: topPosition,
                fill: '#000',
                fontSize: 30,
                fontWeight: 'bold',
                fontFamily: 'Verdana',
                selectable: !isLocked,
                evented: !isLocked,
                hasControls: !isLocked,
                name: `field_${i}`
            });
            fieldObj.scaleX = 0.5;
            fieldObj.scaleY = 0.8;
            canvasInstance.add(fieldObj);
            topPosition += 30;
        }
    }

    canvasInstance.renderAll();
}

/* ============ Move selected (preview only) ============ */
function moveSelected(direction) {
  if (!previewCanvas) return;
  const obj = previewCanvas.getActiveObject();
  if (!obj) { alert("First Select Object!"); return; }

  const step = 5;
  if (direction === 'up')    obj.top  -= step;
  if (direction === 'down')  obj.top  += step;
  if (direction === 'left')  obj.left -= step;
  if (direction === 'right') obj.left += step;

  obj.setCoords();
  previewCanvas.renderAll();
}

let scaleFactor = 1; // default = no correction

function calibrateScreenMm() {
  const refMm = 100; // reference div 100mm
  const div = document.createElement("div");
  div.style.width = refMm + "mm";
  div.style.position = "absolute";
  div.style.visibility = "hidden";
  document.body.appendChild(div);

  const cssPixels = div.offsetWidth; // browser ke pixels
  document.body.removeChild(div);

  const measuredMm = 50; // ⚠️ isko apne ruler se actual value se badalna
  scaleFactor = refMm / measuredMm;
}
function getQrSizeMm() {
  const qrSizeInput = document.getElementById("qrSizeInput");
  return qrSizeInput ? parseFloat(qrSizeInput.value) || 12 : 12;
}
// px conversion jo calibration respect kare
function mmToPx(mm) {
  const div = document.createElement("div");
  div.style.width = "10mm"; // small ref
  div.style.position = "absolute";
  div.style.visibility = "hidden";
  document.body.appendChild(div);

  const pxPerCssMm = div.offsetWidth / 10;
  document.body.removeChild(div);

  return Math.round(mm * pxPerCssMm * scaleFactor);
}

// Page load pe ek baar calibrate karo
document.addEventListener("DOMContentLoaded", calibrateScreenMm);

//77777777777777777777777777777777777777777777777777777777777777777777777777777
function regenerateQR(qrContent) {
  if (!previewCanvas || !qrContent) return;

  const qrSizeMm = getQrSizeMm();      // user-selected QR size in mm
  const qrSizePx = mmToPx(qrSizeMm);   // convert mm → px

  // ✅ Validation: 1 mm = 5 characters
  const maxChars = qrSizeMm * 5;
  if (qrContent.length > maxChars) {
    alert(`⚠️ Data too long (${qrContent.length} chars) for ${qrSizeMm} mm.\n` +
          `Max allowed: ${maxChars} chars.\nPlease shorten data or increase QR size.`);
    return; // stop QR generation
  }

  // Generate QR at higher resolution
  const baseQr = new QRious({
    value: qrContent,
    size: qrSizePx * 4,   // 4x bigger for quality
    foreground: '#000000'
  });

  const qrURL = baseQr.toDataURL();
  window.currentQRDataURL = qrURL;
  window.lastQRContent = qrContent;

  // Remove old QR if exists
  const exQR = previewCanvas.getObjects().find(o => o.name === 'qrCode');
  if (exQR) previewCanvas.remove(exQR);

  fabric.Image.fromURL(qrURL, img => {
    // ✅ Force fixed size
    const scale = qrSizePx / img.width;
    img.set({
      originX: 'center',
      originY: 'center',
      scaleX: scale,
      scaleY: scale
    });

    // EF Text
    const efFont = Math.max(4, Math.round(qrSizePx * 0.12));
    const efText = new fabric.Text('EF', {
      fontSize: efFont,
      fontWeight: 'bold',
      fill: '#000000',
      originX: 'center',
      originY: 'center'
    });

    const efBg = new fabric.Rect({
      width: efText.width + 4,
      height: efText.height + 2,
      fill: '#ffffff',
      originX: 'center',
      originY: 'center',
      rx: 1, ry: 1
    });

    // DOWNLOAD text
    const underFont = Math.max(4, Math.round(qrSizePx * 0.10));
    const underText = new fabric.Text('DOWNLOAD', {
      fontSize: underFont,
      fill: '#000000',
      fontFamily: 'Verdana',
      fontWeight: 'bold',
      originX: 'center',
      originY: 'top',
      top: (qrSizePx / 2) + (underFont * 0.6)
    });

    // Group QR + EF + DOWNLOAD
    const qrGroup = new fabric.Group([img, efBg, efText, underText], {
      left: previewCanvas.width - (qrSizePx / 2) - 20,
      top: (qrSizePx / 2) + 20,
      originX: 'center',
      originY: 'center',
      selectable: !isLocked,
      evented: !isLocked,
      name: 'qrCode'
    });

    previewCanvas.add(qrGroup);
    previewCanvas.renderAll();
  });
}
//7777777777777777777777777777777777777777777777777777777777

window.currentQRData = {}; // Global

function handleNodeOrBarcodeChange() {
    const nodeDropdown = document.getElementById("nodeDropdown");
    const nodeInput    = document.getElementById("Nodeinput");
    const nodeId = nodeDropdown?.value || '';
    if (!nodeId) return;

    if (nodeInput) nodeInput.value = nodeId;

    const model = document.getElementById("modelInput")?.value || "";
    const dom   = document.getElementById("domInput")?.value || "";

    let qrContent = `EF/${model}/${dom}/${nodeId}`;

    // Extra fields
    const fieldRows = document.querySelectorAll("#modalFieldsContainer .form-group");
    let extraData = {};
    fieldRows.forEach((row, idx) => {
        const keywordCb = row.querySelector(".qr-keyword-checkbox");
        const valueCb   = row.querySelector(".qr-include-checkbox");
        const fieldName  = row.querySelector(".modal-field-name")?.value || "";
        const fieldValue = row.querySelector(".modal-field-value")?.value || "";

        let fieldContent = "";
        if (keywordCb?.checked && fieldName) fieldContent += fieldName;
        if (valueCb?.checked && fieldValue) fieldContent += (fieldContent ? ":" : "") + fieldValue;
        if (fieldContent) {
            qrContent += `/${fieldContent}`;
            extraData[`Field ${idx+1}`] = fieldContent;
        }
    });

    // ✅ Save structured data for modal
    window.currentQRData = {
        NodeID: nodeId,
        Model: model,
        DOM: dom,
        ...extraData
    };

    regenerateQR(qrContent);
}

function addQRCodeWithCenterEF(nodeId) {
    if (!previewCanvas || !nodeId) return;

    const model = document.getElementById("modelInput")?.value || "";
    const dom   = document.getElementById("domInput")?.value || "";

    const qrContent = `EF/${model}/${dom}/${nodeId}`;

    regenerateQR(qrContent);
}

document.addEventListener("DOMContentLoaded", function() {
    const qrSizeInput = document.getElementById("qrSizeInput");
    if (!qrSizeInput) return;

    qrSizeInput.addEventListener("change", function() {
        const nodeDropdown = document.getElementById("nodeDropdown");
        if (nodeDropdown && nodeDropdown.value?.trim()) {
            handleNodeOrBarcodeChange();
            return;
        }

        if (window.lastQRContent) {
            regenerateQR(window.lastQRContent);
        }
    });
});

/* ============ Preview selection UI ============ */
function attachSelectionEvents(cv) {
  cv.on('selection:created', e => {
    selectedObject = e.selected?.[0] || null;
    const isText = selectedObject && selectedObject.type === 'text';
    const toolbar = $("editorToolbar");
    if (toolbar) toolbar.style.display = isText ? 'block' : 'none';
    if (isText) {
      $("fontSizePicker").value  = selectedObject.fontSize || 10;
      $("fontColorPicker").value = selectedObject.fill || '#000000';
       $("fontFamilyPicker").value = selectedObject.fontFamily || 'Verdana'; // 🔥 new
    }
  });
  cv.on('selection:updated', e => {
    selectedObject = e.selected?.[0] || null;
    const isText = selectedObject && selectedObject.type === 'text';
    const toolbar = $("editorToolbar");
    if (toolbar) toolbar.style.display = isText ? 'block' : 'none';
    if (isText) {
      $("fontSizePicker").value  = selectedObject.fontSize || 10;
      $("fontColorPicker").value = selectedObject.fill || '#000000';
       $("fontFamilyPicker").value = selectedObject.fontFamily || 'Verdana'; // 🔥 new
    }
  });
  cv.on('selection:cleared', () => {
    selectedObject = null;
    const toolbar = $("editorToolbar");
    if (toolbar) toolbar.style.display = 'none';
  });
}

/* ============ Text toolbar (preview only) ============ */
$("fontSizePicker").addEventListener('change', function () {
  if (selectedObject && selectedObject.type === 'text') {
    selectedObject.set('fontSize', parseInt(this.value, 10));
    selectedObject.setCoords();
    selectedObject.canvas.renderAll();
  }
});

$("fontColorPicker").addEventListener('input', function () {
  if (selectedObject && selectedObject.type === 'text') {
    selectedObject.set('fill', this.value);
    selectedObject.setCoords();
    selectedObject.canvas.renderAll();
  }
});

// 🔥 Font Family change
document.getElementById("fontFamilyPicker").addEventListener("change", function () {
  if (selectedObject && selectedObject.type === "text") {
    selectedObject.set("fontFamily", this.value);
    selectedObject.setCoords();
    selectedObject.canvas.renderAll();
  }
});


function toggleBold() {
  if (selectedObject && selectedObject.type === 'text') {
    const newWeight = selectedObject.fontWeight === 'bold' ? 'normal' : 'bold';
    selectedObject.set('fontWeight', newWeight);
    selectedObject.setCoords();
    selectedObject.canvas.renderAll();
  }
}
function toggleItalic() {
  if (selectedObject && selectedObject.type === 'text') {
    const newStyle = selectedObject.fontStyle === 'italic' ? 'normal' : 'italic';
    selectedObject.set('fontStyle', newStyle);
    selectedObject.setCoords();
    selectedObject.canvas.renderAll();
  }
}
function toggleUnderline() {
  if (selectedObject && selectedObject.type === 'text') {
    selectedObject.set('underline', !selectedObject.underline);
    selectedObject.setCoords();
    selectedObject.canvas.renderAll();
  }
}

/* ============ Inputs live update (preview only) ============ */
['capacityInput','rangeInput','outputInput','mrpInput','domInput','companyName','address','website','tagline']
  .forEach(id => {
    const el = $(id);
    if (el) el.addEventListener('input', () => {
      if (previewCanvas) updateLabelContent(previewCanvas, 0);
    });
  });


function applyLogoToPreview() { 
  if (!window.currentLogoURL || !previewCanvas) return;

  // Remove old logo if exists
  const existing = previewCanvas.getObjects().find(o => o.name === 'logo');
  if (existing) {
    previewCanvas.remove(existing);
  }

  // Add new logo
  fabric.Image.fromURL(window.currentLogoURL, imgObj => {
    const padding = 20;
    const maxW = (previewCanvas.width - 2 * padding) * 0.5;
    const maxH = (previewCanvas.height / 5) * 0.5;
    let scale = 1;

    if (imgObj.width > maxW || imgObj.height > maxH) {
      scale = Math.min(maxW / imgObj.width, maxH / imgObj.height);
    }

    imgObj.set({
      left: (previewCanvas.width - imgObj.width * scale) / 2,
      top: padding,
      scaleX: scale,
      scaleY: scale,
      selectable: true,
      evented: true,
      hasControls: true,
      lockUniScaling: false,
      name: 'logo'
    });

    previewCanvas.add(imgObj);
    previewCanvas.bringToFront(imgObj);
    previewCanvas.setActiveObject(imgObj);
    previewCanvas.renderAll();
  });
}

// Correct selector
document.getElementById("logoUpload").addEventListener('change', function(e) {
  const file = e.target.files[0];
  if (!file) return;
  this.value = '';

  const reader = new FileReader();
  reader.onload = function(event) {
    const img = new Image();
    img.onload = function() {
      const tmp = document.createElement('canvas');
      tmp.width = img.width; tmp.height = img.height;
      const ctx = tmp.getContext('2d');
      ctx.drawImage(img, 0, 0);

      // Monochrome
      const imageData = ctx.getImageData(0, 0, tmp.width, tmp.height);
      const d = imageData.data;
      for (let i = 0; i < d.length; i += 4) {
        const avg = (d[i] + d[i+1] + d[i+2]) / 3;
        const v = avg > 128 ? 255 : 0;
        d[i] = d[i+1] = d[i+2] = v;
      }
      ctx.putImageData(imageData, 0, 0);

      window.currentLogoURL = tmp.toDataURL();
      applyLogoToPreview();
      syncLogoToAllCanvases();
    };
    img.src = event.target.result;
  };
  reader.readAsDataURL(file);
});

async function syncLogoToAllCanvases() {
  if (!window.currentLogoURL) return;

  for (let i = 1; i < canvases.length; i++) {  // 0 index = previewCanvas
    const cv = canvases[i];
    // Remove old logo if exists
    const existing = cv.getObjects().find(o => o.name === 'logo');
    if (existing) {
      cv.remove(existing);
    }

    // Add new logo
    await new Promise(resolve => {
      fabric.Image.fromURL(window.currentLogoURL, imgObj => {
        const padding = 20;
        const maxW = (cv.width - 2 * padding) * 0.5;
        const maxH = (cv.height / 5) * 0.5;
        let scale = 1;

        if (imgObj.width > maxW || imgObj.height > maxH) {
          scale = Math.min(maxW / imgObj.width, maxH / imgObj.height);
        }

        imgObj.set({
          left: (cv.width - imgObj.width * scale) / 2,
          top: padding,
          scaleX: scale,
          scaleY: scale,
          selectable: false,
          evented: false,
          name: 'logo'
        });

        cv.add(imgObj);
        cv.renderAll();
        resolve();
      });
    });
  }
}


function validateBarcode(value, type) {
  const onlyNumbers = /^[0-9]+$/;
  const code39Chars = /^[0-9A-Z\-\.\ \$\/\+\%]+$/;

  switch(type) {
    case 'code128':   return value ? true : "Code128 requires a value (any ASCII).";
    case 'code39':    return code39Chars.test(value) ? true : "Code39 allows only A–Z, 0–9, and - . $ / + % SPACE.";
    case 'ean13':
      if (!onlyNumbers.test(value)) return "EAN13 must be numeric only.";
      if (value.length !== 12) return "EAN13 requires exactly 12 digits (13th is checksum).";
      return true;
    case 'upc':
      if (!onlyNumbers.test(value)) return "UPC-A must be numeric only.";
      if (value.length !== 11) return "UPC-A requires exactly 11 digits (12th is checksum).";
      return true;
    case 'itf':
      if (!onlyNumbers.test(value)) return "ITF requires numeric only.";
      if (value.length % 2 !== 0) return "ITF requires an even number of digits.";
      return true;
    case 'gs1databar':
      if (!onlyNumbers.test(value)) return "GS1 DataBar requires numeric only.";
      if (value.length !== 14) return "GS1 DataBar requires exactly 14 digits (GTIN).";
      return true;
    default:
      return "Please select a barcode type.";
  }
}

function generateBarcode() {
  const value = $("barcodeValue").value.trim();
  const type  = $("barcodeType").value;
  if (!type || !value) return;

  const validation = validateBarcode(value, type);
  if (validation !== true) {
    alert("⚠ " + validation);
    $("barcodeType").value = "";
    return;
  }

  try {
    const hiddenCanvas = document.createElement("canvas");

    if (type === 'gs1databar') {
      BwipJS.toCanvas(hiddenCanvas, {
        bcid: 'databaromni',
        text: value,
        scale: 3,
        height: 10,
        includetext: true,
        barcolor: '999999',        // light grey bars (hex without #)
  backgroundcolor: 'FFFFFF', // white bg
        textxalign: 'center'
      });
    } else {
      
JsBarcode(hiddenCanvas, value, {
  format: type.toUpperCase(),
  displayValue: false,
  lineColor: "#080808ff"  // light grey bars
});

    }

    window.currentBarcodeDataURL = hiddenCanvas.toDataURL("image/png");

    if (previewCanvas) {
      addOrReplaceImage(previewCanvas, window.currentBarcodeDataURL, {
        left: 100, top: 230, scaleX: 0.5, scaleY: 0.3
      }, 'barCode');
      previewCanvas.renderAll();
    }
  } catch (err) {
    alert("⚠ Error generating " + type + " barcode!\n\n" + err.message);
    $("barcodeType").value = "";
  }
}

$("barcodeType").addEventListener('change', generateBarcode);
$("barcodeValue").addEventListener('blur', generateBarcode);



async function syncPreviewToAllAsync(batchDelay = 10) {
  if (!previewCanvas) return;
  const previewObjects = previewCanvas.getObjects();

  // 🔑 Serial info from preview
  let baseSerial = 1001;
  let serialPrefix = "";
  const serialObj = previewObjects.find(o => o.name === "serial");
  if (serialObj) {
    const match = serialObj.text.match(/(\D*)(\d+)/);
    if (match) {
      serialPrefix = match[1] || "";
      baseSerial = parseInt(match[2], 10);
    }
  }

  for (let i = 1; i < canvases.length; i++) { // skip preview at index 0
    const cv = canvases[i];

    // 🗑 Step 1: Remove objects in cv that are not in preview (except serial)
    cv.getObjects().forEach(obj => {
      if (!obj.name || obj.name === 'background') return;
      const stillExists = previewObjects.some(previewObj => previewObj.name === obj.name);
      if (!stillExists) cv.remove(obj);
    });

    // 🔄 Step 2: Update or add objects from preview
    previewObjects.forEach(previewObj => {
      if (!previewObj.name || previewObj.name === 'background') return;

      const peer = cv.getObjects().find(o => o.name === previewObj.name);

      // ✅ Handle serial separately (auto increment)
      let newText = previewObj.text;
      if (previewObj.name === 'serial') {
        newText = serialPrefix + String(baseSerial + (i - 1));
      }

      if (peer) {
        peer.set({
          left: previewObj.left,
          top: previewObj.top,
          scaleX: previewObj.scaleX,
          scaleY: previewObj.scaleY,
          angle: previewObj.angle,
          text: newText,
          fill: previewObj.fill,
          fontSize: previewObj.fontSize,
          fontWeight: previewObj.fontWeight,
          underline: !!previewObj.underline,
          fontStyle: previewObj.fontStyle || 'normal',
          fontFamily: previewObj.fontFamily || 'Verdana'
        });
        peer.setCoords();
      } else {
        const clone = fabric.util.object.clone(previewObj);
        clone.text = newText;
        clone.set({ selectable: !isLocked, evented: !isLocked, hasControls: !isLocked,
          fontFamily: previewObj.fontFamily || 'Verdana'
        });
        cv.add(clone);
      }
    });

    cv.renderAll();

    // 🔹 Give browser some breathing room (non-blocking)
    await new Promise(resolve => setTimeout(resolve, batchDelay));
  }
}


// Public handler for the HTML button "Update Labels"
function applyPreviewToAll() { syncPreviewToAll(); }
function updateAllLabels() { syncPreviewToAll(); } // alias for your existing button




async function printLabels() {
  const nodeDropdown = $("nodeDropdown");
  if (!nodeDropdown || !nodeDropdown.value.trim()) {
    alert("⚠ Please select Node ID for QR Code before printing!");
    return;
  }

  // 🔑 Sync preview -> all canvases
  await syncPreviewToAllAsync();

  // Export SVGs (skip preview at index 0)
  const svgs = canvases.slice(1).map(cv => cv.toSVG());

  // ✅ User choice for border
  const borderChoice = $("borderOption") ? $("borderOption").value : "no";

  const printWindow = window.open('', '', 'width=1000,height=800');
  printWindow.document.write('<html><head><title>Print Labels</title>');
  printWindow.document.write('<style>');
  printWindow.document.write(`
    @page {
      size: 10cm 5cm;
      margin: 0;
    }
    body {
      margin: 0;
      padding: 0;
      background: #fff;
    }
    .page-row {
      width: 10cm;
      height: 5cm;
      display: flex;
      justify-content: space-around;
      align-items: center;
      page-break-after: always;
    }
    .label-svg {
      width: 4.6cm;
      height: 4.6cm;
      margin: 0.1cm;
      ${borderChoice === "yes" ? "border: 2px solid #000;" : ""}
      background: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }
    .label-svg svg {
      width: calc(100% - 4px);
      height: calc(100% - 4px);
      display: block;
      background: #fff;
    }
  `);
  printWindow.document.write('</style></head><body>');

  for (let i = 0; i < svgs.length; i += 2) {
    printWindow.document.write('<div class="page-row">');
    printWindow.document.write(`<div class="label-svg">${svgs[i]}</div>`);
    printWindow.document.write(`<div class="label-svg">${svgs[i + 1] || ''}</div>`);
    printWindow.document.write('</div>');
  }

  printWindow.document.write('</body></html>');
  printWindow.document.close();

  printWindow.onload = () => {
    printWindow.focus();
    printWindow.print();
  };
}

/* ============ Print Labels (High-Res / Vector safe) ============ */
async function printLabelsHighRes() {
  const nodeDropdown = $("nodeDropdown");
  if (!nodeDropdown || !nodeDropdown.value.trim()) {
    alert("⚠ Please select Node ID for QR Code before printing!");
    return;
  }

  // 🔑 Async sync preview -> all
  await syncPreviewToAllAsync();

  const svgs = canvases.slice(1).map(cv => cv.toSVG());

  const printWindow = window.open('', '', 'width=1000,height=800');
  printWindow.document.write('<html><head><title>Print Labels</title>');

  printWindow.document.write(`
    <style>
      @page { size: 10cm 5cm; margin: 0; }
      body { margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
      @font-face { font-family: 'Segoe UI'; src: local('Segoe UI'), local('Arial'); }
      .page-row { width: 10cm; height: 5cm; display: flex; justify-content: space-between; align-items: center; page-break-after: always; box-sizing: border-box; }
      .label-svg { width: 4.8cm; height: 4.8cm; border: 2px solid #000; box-sizing: border-box; background: #fff; display: flex; align-items: center; justify-content: center; }
      .label-svg svg { width: 100%; height: 100%; }
      text { shape-rendering: geometricPrecision; text-rendering: geometricPrecision; }
    </style>
  `);

  printWindow.document.write('</head><body>');

  for (let i = 0; i < svgs.length; i += 2) {
    printWindow.document.write('<div class="page-row">');
    printWindow.document.write(`<div class="label-svg">${svgs[i]}</div>`);
    printWindow.document.write(`<div class="label-svg">${svgs[i + 1] || ''}</div>`);
    printWindow.document.write('</div>');
  }

  printWindow.document.write('</body></html>');
  printWindow.document.close();

  printWindow.onload = () => {
    printWindow.focus();
    printWindow.print();
  };
}

function toggleLockAll() {
  isLocked = !isLocked;
  canvases.slice(1).forEach(cv => {
    cv.getObjects().forEach(o => {
      if (o.name !== 'background') {
        o.selectable = !isLocked;
        o.evented    = !isLocked;
      }
    });
    cv.renderAll();
  });

  const lockBtn = document.querySelector('.lock-btn');
  if (lockBtn) lockBtn.textContent = isLocked ? 'Unlock All' : 'Lock All';
}

/* ============ App Init ============ */
function updateLayout() {
  const layout = $("printLayout").value;
  const container = $("labelsContainer");
  container.classList.remove('horizontal', 'vertical');
  container.classList.add(layout);
}


function initPreviewCanvasOnce() {
  if (!previewCanvas) {
    previewCanvas = new fabric.Canvas('previewCanvas', { 
      selection: true, 
      preserveObjectStacking: true 
    });

    resizeAllLabels(); // 🔥 input values ke hisaab se size set karega

    // Build default content on preview
    initLabel(previewCanvas, -1);
    previewCanvas.renderAll();
    attachSelectionEvents(previewCanvas);
  }
}


async function initApp() {
  // default DOM date
  const today = new Date();
  // $("domInput").value = `${String(today.getDate()).padStart(2,'0')}.${String(today.getMonth()+1).padStart(2,'0')}`;
  $("domInput").value = `${String(today.getDate()).padStart(2,'0')}.${String(today.getMonth()+1).padStart(2,'0')}.${String(today.getFullYear()).slice(-2)}`;


  const labelCount  = parseInt($("labelCount").value,10) || 1;
  canvases = [];

  // Hidden container for print labels
  let hiddenContainer = document.getElementById("hiddenLabels");
  if (!hiddenContainer) {
    hiddenContainer = document.createElement("div");
    hiddenContainer.id = "hiddenLabels";
    hiddenContainer.style.display = "none";   // invisible
    document.body.appendChild(hiddenContainer);
  }
  hiddenContainer.innerHTML = "";

  // Create canvases
  for (let i = 0; i < labelCount; i++) {
    const c = document.createElement("canvas");
    c.width  = 350;
    c.height = 350;
    hiddenContainer.appendChild(c);

    const cv = new fabric.Canvas(c, { selection: true, preserveObjectStacking: true });
    canvases.push(cv);
    initLabel(cv, i);
  }

  // Ensure previewCanvas exists
  if (!previewCanvas) initPreviewCanvasOnce();

  // Keep previewCanvas at index 0
  canvases.unshift(previewCanvas);

  // Restore assets on preview
  if (window.currentLogoURL) applyLogoToPreview();
  if (window.currentQRDataURL) {
    const existing = previewCanvas.getObjects().find(o => o.name === "qrCode");
    if (!existing) addOrReplaceImage(previewCanvas, window.currentQRDataURL, { left: 150, top: 80, scaleX: 1, scaleY: 1 }, "qrCode");
  }
  if (window.currentBarcodeDataURL) {
    const existing = previewCanvas.getObjects().find(o => o.name === "barCode");
    if (!existing) addOrReplaceImage(previewCanvas, window.currentBarcodeDataURL, { left: 180, top: 290, scaleX: 0.5, scaleY: 0.5 }, "barCode");
  }

  updateLabelContent(previewCanvas, 0);
  await syncPreviewToAllAsync(); // ✅ async call to avoid ReferenceError
}


document.addEventListener("DOMContentLoaded", async function() {
  $("printLayout").addEventListener('change', async () => { 
    updateLayout(); 
    await initApp();

    const nodeDropdown = $("nodeDropdown");
    if (nodeDropdown && nodeDropdown.value?.trim()) 
      nodeDropdown.dispatchEvent(new Event('change'));
  });

  $("labelCount").addEventListener('change', async () => { 
    await initApp();
    const nodeDropdown = $("nodeDropdown");
    if (nodeDropdown && nodeDropdown.value?.trim()) 
      nodeDropdown.dispatchEvent(new Event('change'));
  });

  document.querySelectorAll('input[type="text"], input[type="number"]').forEach(el => {
    if (el.id !== "productName" && el.id !== "modelInput") {
      el.addEventListener('input', () => {
        if (previewCanvas) updateLabelContent(previewCanvas, 0);
      });
    }
  });

  $("nodeDropdown").addEventListener("change", handleNodeOrBarcodeChange);

  // Default model fetch
  // const modelname = "EFGATEW V1.0";
  // fetchNodeIds(modelname);
const modelname = "<?= $modelname ?>"; // ✅ Dynamic (DB → PHP → JS)
if (modelname) fetchNodeIds(modelname);


  await initApp();
});

document.getElementById('includeBarcode').addEventListener('change', async function () {
  const choice = this.value;
  for (const cv of canvases) {
    const existing = cv.getObjects().find(o => o.name === 'barCode');
    if (choice === "no" && existing) {
      cv.remove(existing);
      cv.renderAll();
    }
    if (choice === "yes" && window.currentBarcodeDataURL && !existing) {
      addOrReplaceImage(cv, window.currentBarcodeDataURL, { left: 150, top: 290, scaleX: 0.5, scaleY: 0.3 }, 'barCode');
    }
  }
});


function deleteSelected() {
  if (previewCanvas) {
    const active = previewCanvas.getActiveObject();
    if (active) {
      // agar delete karne wala object logo hai
      if (active.name === 'logo') {
        window.currentLogoURL = null; // purana logo clear
      }

      // store deleted object
      deletedObjects.push(active);

      previewCanvas.remove(active);
      previewCanvas.discardActiveObject();
      previewCanvas.renderAll();
    }
  }
}


function undoDelete() {
  if (previewCanvas && deletedObjects.length > 0) {
    const obj = deletedObjects.pop();
    previewCanvas.add(obj); // re-add to canvas
    previewCanvas.setActiveObject(obj); // select it back
    previewCanvas.renderAll();
  }
}
function addQRCodeWithCenterEF(nodeId) {
  if (!previewCanvas || !nodeId) return;

  const qrURL = makeQRDataURL(nodeId, 115, '#111111');

  fabric.Image.fromURL(qrURL, qrImg => {
    const maxW = 110;
    const maxH = 110;
    let scale = Math.min(maxW / qrImg.width, maxH / qrImg.height);

    qrImg.set({ scaleX: scale, scaleY: scale });

    // Center EF text
    const efText = new fabric.Text('EF', {
      fontSize: 18,
      fontWeight: 'bold',
      fill: '#ff0000',  // red color, ya white black jo bhi suit kare
      originX: 'center',
      originY: 'center'
    });

    // Group QR + EF
    const qrGroup = new fabric.Group([qrImg, efText], {
      left: 245,  // original QR left
      top: 60,
      selectable: !isLocked,
      evented: !isLocked,
      name: 'qrCode'
    });

    // Remove existing QR if any
    const existing = previewCanvas.getObjects().find(o => o.name === 'qrCode');
    if (existing) previewCanvas.remove(existing);

    previewCanvas.add(qrGroup);
    previewCanvas.renderAll();
  });
}

document.addEventListener("DOMContentLoaded", () => {
    const toggleBtn = document.getElementById("toggleKeywordsBtn");
    const addBtn = document.getElementById("addKeywordBtn");

    if (!toggleBtn || !addBtn) return; // safety check

    // Toggle Keywords button
    toggleBtn.addEventListener("click", () => {
        keywordsEnabled = !keywordsEnabled;
        toggleBtn.textContent = keywordsEnabled ? "Close Keywords" : "Enable Keywords";
        addBtn.style.display = keywordsEnabled ? "inline-block" : "none";

        document.querySelectorAll(".keyword-field button").forEach(btn => {
            btn.style.display = keywordsEnabled ? "inline-block" : "none";
        });
    });

    // Add Keyword button
    addBtn.addEventListener("click", () => {
        if (keywordCount >= maxKeywords) {
            alert("⚠ Maximum 10 keywords!");
            return;
        }
        addKeywordField();
    });

    // Initially hide all delete buttons
    document.querySelectorAll(".keyword-field button").forEach(btn => {
        btn.style.display = "none";
    });
});


document.addEventListener("DOMContentLoaded", () => {
    const customFormBtn = document.getElementById("customFormBtn");
    const addKeywordBtn = document.getElementById("addKeywordBtn");

    // Initially Add Keyword button hidden
    addKeywordBtn.style.display = "none";

    // Initially hide all delete buttons
    document.querySelectorAll(".keyword-field button").forEach(btn => {
        btn.style.display = "none";
    });

    // Custom Form Button Click -> toggle keywords
    customFormBtn.addEventListener("click", () => {
        keywordsEnabled = !keywordsEnabled;

        // Show/hide Add Keyword button
        addKeywordBtn.style.display = keywordsEnabled ? "inline-block" : "none";

        // Show/hide all delete buttons
        document.querySelectorAll(".keyword-field button").forEach(btn => {
            btn.style.display = keywordsEnabled ? "inline-block" : "none";
        });
    });

    // Add Keyword button click
    addKeywordBtn.addEventListener("click", () => {
        if (keywordCount >= maxKeywords) {
            alert("⚠ Maximum 10 keywords!");
            return;
        }
        addKeywordField();
    });
});

// Add Keyword Field function
function addKeywordField(value = "") {
    keywordCount++;

    const container = document.getElementById("keywordsContainer");
    const div = document.createElement("div");
    div.className = "keyword-field";

    const input = document.createElement("input");
    input.type = "text";
    input.value = value;
    input.placeholder = "Enter keyword";

    const delBtn = document.createElement("button");
    delBtn.textContent = "❌";
    delBtn.style.display = keywordsEnabled ? "inline-block" : "none";

    delBtn.onclick = () => {
        container.removeChild(div);
        keywordCount--;
        updatePreviewKeywords();
    };

    input.addEventListener("input", updatePreviewKeywords);

    div.appendChild(input);
    div.appendChild(delBtn);
    container.appendChild(div);

    updatePreviewKeywords();
}

// Update preview
function updatePreviewKeywords() {
    const keywords = Array.from(document.querySelectorAll("#keywordsContainer input"))
                          .map(inp => inp.value.trim())
                          .filter(Boolean);

    document.getElementById("previewKeywords").textContent = keywords.join(" / ");
}
function deleteField(btn) {
       btn.parentElement.remove();
     }

     // ✅ Initially delete buttons hidden rahenge
     document.querySelectorAll(".delete-btn").forEach(btn => {
       btn.style.display = "none";
     });

     // ✅ Custom Form button pe click hote hi show/hide honge
     document.getElementById("customFormBtn").addEventListener("click", function() {
       document.querySelectorAll(".delete-btn").forEach(btn => {
         btn.style.display = (btn.style.display === "none") ? "inline-block" : "none";
       });
     });



function cmToPx(cm) {
  // 96 px per inch and 1 inch = 2.54 cm -> px per cm = 96 / 2.54 ≈ 37.795
  const PX_PER_CM = 192 / 2.54;
  return Math.round(Number(cm) * PX_PER_CM);
}

function ensureBasePropsForCanvas(cv) {
  if (!cv) return;
  cv.getObjects().forEach(obj => {
    if (obj._baseSet) return; // already stored
    // store "original" values only once
    obj._baseScaleX = (obj.scaleX == null ? 1 : obj.scaleX);
    obj._baseScaleY = (obj.scaleY == null ? 1 : obj.scaleY);
    obj._baseLeft   = (obj.left   == null ? 0 : obj.left);
    obj._baseTop    = (obj.top    == null ? 0 : obj.top);
    // for rect background store width/height if present
    if (obj.width != null) obj._baseWidth  = obj.width;
    if (obj.height != null) obj._baseHeight = obj.height;
    obj._baseSet = true;
  });
}

// ---------- Robust resizeAllLabels ----------
function resizeAllLabels() {
  const lwEl = document.getElementById("labelWidth");
  const lhEl = document.getElementById("labelHeight");
  if (!lwEl || !lhEl) {
    console.warn("resizeAllLabels: labelWidth/labelHeight inputs not found");
    return;
  }

  // read cm values
  const wCm = parseFloat(lwEl.value) || 4.6;
  const hCm = parseFloat(lhEl.value) || 4.6;

  // convert to px
  const newW = cmToPx(wCm);
  const newH = cmToPx(hCm);

  // base design size (px) - set this to your original design canvas size
  const baseW = 300;
  const baseH = 300;
  const scaleX = newW / baseW;
  const scaleY = newH / baseH;

  if (!window.previewCanvas) {
    console.warn("resizeAllLabels: previewCanvas not initialized yet");
    return;
  }

  // ensure base props stored once for preview
  ensureBasePropsForCanvas(previewCanvas);

  // Resize preview canvas
  previewCanvas.setWidth(newW);
  previewCanvas.setHeight(newH);

  previewCanvas.getObjects().forEach(obj => {
    // background rect: resize to canvas area (if it's a rect used as bg)
    if (obj.name === 'background' && obj._baseSet) {
      // prefer baseWidth/baseHeight if present, otherwise stretch to canvas
      const w = (obj._baseWidth) ? Math.round(obj._baseWidth * scaleX) : newW - 2;
      const h = (obj._baseHeight) ? Math.round(obj._baseHeight * scaleY) : newH - 2;
      obj.set({ width: w, height: h });
      obj.setCoords();
      return;
    }

    // other objects: use stored base values to compute new transforms
    if (obj._baseSet) {
      obj.set({
        scaleX: obj._baseScaleX * scaleX,
        scaleY: obj._baseScaleY * scaleY,
        left:   obj._baseLeft   * scaleX,
        top:    obj._baseTop    * scaleY
      });
      obj.setCoords();
    }
  });

  previewCanvas.renderAll();

  // Resize hidden/print canvases (if using canvases[] where index 0 may be preview)
  if (Array.isArray(window.canvases)) {
    // assume preview kept separately; only resize canvases that are actual label canvases
    const hiddenCanvases = (window.canvases[0] === previewCanvas) ? window.canvases.slice(1) : window.canvases;
    hiddenCanvases.forEach(cv => {
      if (!cv) return;
      ensureBasePropsForCanvas(cv);
      cv.setWidth(newW);
      cv.setHeight(newH);
      cv.getObjects().forEach(obj => {
        if (obj.name === 'background') {
          const w = (obj._baseWidth) ? Math.round(obj._baseWidth * scaleX) : newW - 2;
          const h = (obj._baseHeight) ? Math.round(obj._baseHeight * scaleY) : newH - 2;
          obj.set({ width: w, height: h });
          obj.setCoords();
          return;
        }
        if (obj._baseSet) {
          obj.set({
            scaleX: obj._baseScaleX * scaleX,
            scaleY: obj._baseScaleY * scaleY,
            left:   obj._baseLeft   * scaleX,
            top:    obj._baseTop    * scaleY
          });
          obj.setCoords();
        }
      });
      cv.renderAll();
    });
  }
}

// ---------- Safe nodeDropdown listener (no null errors) ----------
document.addEventListener("DOMContentLoaded", function () {
  const nodeDropdown = document.getElementById("nodeDropdown");
  const nodeInput    = document.getElementById("Nodeinput");
  if (nodeDropdown && nodeInput) {
    nodeDropdown.addEventListener("change", function () {
      nodeInput.value = this.value || '';
    });
  } else {
    // safe fallback: if they aren't present now, maybe created later; try tolerant attach
    console.warn("nodeDropdown or Nodeinput not present at DOMContentLoaded. If they are created dynamically, attach listener after creation.");
  }

  // optional: call resize once on load to sync sizes
  try { resizeAllLabels(); } catch (e) { /* ignore */ }
});

// ---------- Helpful: listen to width/height input changes ----------
(function attachSizeInputs() {
  const lw = document.getElementById("labelWidth");
  const lh = document.getElementById("labelHeight");
  if (lw) lw.addEventListener('input', debounce(resizeAllLabels, 120));
  if (lh) lh.addEventListener('input', debounce(resizeAllLabels, 120));
})();

// small debounce helper
function debounce(fn, wait=100) {
  let t;
  return function(...args) { clearTimeout(t); t = setTimeout(()=>fn.apply(this,args), wait); };
}

</script>


   
</body>
</html>
<!-- stop -->

<!-- stop -->
     <!-- STOP -->

     <!-- STOP -->