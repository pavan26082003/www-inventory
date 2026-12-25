




<?php
// Assuming these variables are defined in your PHP code
/*$modelname = isset($modelname) ? $modelname : '';
$modelno = isset($modelno) ? $modelno : '';
$id = isset($id) ? $id : '';*/


/*
print_r([
    'modelname' => $modelname,
    'category' => $category,
    'modelno' => $modelno,
    'id' => $id
    
]);
*/

?>



<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commander Label Designer</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
    <style>
      /* General Styles */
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

/* .label-preview {
    flex: 1 1 100%; /* Full width on smaller screens */
    max-width: 820px;
    padding: 20px;
    background-color: #fff;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
}

/* Responsive Labels Container */
/* .labels-container {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    justify-content: center;
} */ */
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
    flex: 1 1 calc(50% - 10px); /* Two per row on larger screens */
    max-width: calc(50% - 10px);
    height: auto;
    background: #fff;
    border: 1px solid #000;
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
        border: 1px solid #000 !important;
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

  /* body {
    margin: 0;
    padding: 0;
  } */

  .labels-container {
    display: flex !important;
    flex-wrap: wrap !important;
    flex-direction: row !important;
    justify-content: center !important;
    gap: 12px !important;
    padding: 10px !important;
  }

  .label-box {
    flex: 0 0 calc(50% - 12px) !important;
    max-width: calc(50% - 12px) !important;
    page-break-inside: avoid !important;
    border: 1px solid #000 !important;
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

/* Canvas box ko overflow se scroll hone se rok */
#previewCanvas {
  display: block !important;
  margin: 20px auto !important;
  border: 2px dashed #aaa !important;
  border-radius: 8px !important;
  background: #fff !important;
  max-width: 100% !important;
  overflow: hidden !important;
}

/* Agar parent container me scroll aa raha hai to ye laga */
.label-preview {
  overflow: visible !important; /* preview section scroll na ho */
}

        /* .label-preview {
  background: linear-gradient(135deg, #f0f4ff, #e2f7ff) !important;
  padding: 20px !important;
  border-radius: 12px !important;
  border: 1px solid #ccc !important;
  box-shadow: 0 2px 12px rgba(0,0,0,0.1) !important;
  max-width: 800px !important;
  margin: 20px auto !important;
  font-family: 'Poppins', sans-serif !important;
}

.label-preview h3 {
  margin-bottom: 20px !important;
  font-weight: 600 !important;
  color: #333 !important;
}

.label-preview .control-group {
  display: flex !important;
  flex-wrap: wrap !important;
  gap: 15px !important;
  align-items: center !important;
  margin-bottom: 15px !important;
}

.label-preview label {
  font-size: 14px !important;
  font-weight: 500 !important;
  color: #444 !important;
}

.label-preview select,
.label-preview input[type="color"] {
  margin-left: 8px !important;
  padding: 6px 8px !important;
  border: 1px solid #bbb !important;
  border-radius: 6px !important;
  font-size: 14px !important;
  cursor: pointer !important;
  transition: 0.3s ease !important;
}

.label-preview select:hover,
.label-preview input[type="color"]:hover {
  border-color: #007bff !important;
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

        /* .label-box canvas {
    width: 600px !important;
    height: 300px !important;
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
        /* .label-box {
            width: 300px;
            height: 200px;
            border: 2px solid #000;
            position: relative;
            background: white;
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
            margin-bottom: 5px;
        } */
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
    border: 1px solid #000;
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
/* body {
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  background-color: #eef1f5;
  margin: 0;
  padding: 20px;
  color: #333;
} */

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

/* .labels-container {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  padding: 10px;
} */

.labels-container.horizontal {
  flex-direction: row;
}

.labels-container.vertical {
  flex-direction: column;
}

/* .labels-container {
  display: flex;
  flex-wrap: wrap;
  justify-content: center; /* center align */
  align-items: flex-start;
  gap: 20px; /* distance between labels */
  padding: 20px;
} */

.label-box {
  flex: 0 0 calc(50% - 20px); /* two per row */
  max-width: calc(50% - 20px);
  height: auto;
  background: #fff;
  border: 1px solid #000;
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
/* .labels-container {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: flex-start;
  gap: 8px; /* 🔽 Reduced spacing */
  padding: 10px;
} */

  .label-box {
    flex: 0 0 calc(50% - 20px) !important;
    max-width: calc(50% - 20px) !important;
    page-break-inside: avoid !important;
    border: 1px solid #000 !important;
  }
}

@media (max-width: 768px) {
  .app-container {
    flex-direction: column;
  }

  .controls {
    width: 100%;
  }

  /* .label-box {
    margin: 0 auto;
  } */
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

/* .canvas-container {
  width: 600px !important;
  height: 300px !important;
  border: 1px solid #000;
} */


/* #labelCanvas {
  width: 600px !important;
  height: 350px !important;
  transform: translateX(40px); /* 👈 Move right */
} */

#applyBox {
  transform: translateX(40px); /* 👈 Move right */
}
/* #labelCanvas {
  width: 600px !important;
  height: 350px !important;
  transform: scale(1.5);     /* 👈 Zoom preview */
  /* transform-origin: top left;
  border: 1px solid #ccc;
} */ */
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

    </style>
</head>
<body>
   <center><h1 class="no-print">Commander Label Designer</h1></center> 
    
    <div class="app-container">
        <div class="controls no-print">
            <h2>Company Information</h2>
            <div class="control-group">
                <label for="companyName">Company Name:</label>
                <input type="text" id="companyName" value="Factor Enovations Pvt LtC">
            </div>
            <div class="control-group">
                <label for="website">Website:</label>
                <input type="text" id="website" value="efactor.tech">
            </div>
            <div class="control-group">
                <label for="address">Address:</label>
                <input type="text" id="address" value="Hyderabad -62">
            </div>
            <div class="control-group">
                <label for="tagline">Tagline:</label>
                <input type="text" id="tagline" value="Will for Faster Provoitons Put Us!">
            </div>
            
            <h2>Product Specifications</h2>
            <!--div class="control-group">
                <label for="productName">Product Name:</label>
                <input type="text" id="productName" placeholder="Enter product name">
            </div-->
            <div class="control-group">
                <label for="modelInput">Product Name:</label>
                <input type="text" id="productName" value="<?php echo htmlspecialchars($category); ?>" placeholder="Enter Product name">
            </div>

            
            <div class="control-group">
                <label for="modelInput">Model:</label>
                <input type="text" id="modelInput" value="<?php echo htmlspecialchars($modelname); ?>" placeholder="Enter model name">
            </div>
            <div class="control-group">
                <label for="capacityInput">Capacity:</label>
                <!-- <input type="text" id="capacityInput" placeholder="Enter capacity"> -->
                 <input type="number" id="capacityInput" placeholder="Enter capacity">
                 

            </div>
            <div class="control-group">
                <label for="rangeInput">Working Range:</label>
                <input type="text" id="rangeInput" placeholder="Enter working range">
            </div>
            <div class="control-group">
                <label for="outputInput">Output:</label>
                <input type="text" id="outputInput" placeholder="Enter output">
            </div>
            <div class="control-group">
                <label for="domInput">DOM:</label>
                <input type="text" id="domInput" placeholder="Date of manufacture">
            </div>
            <div class="control-group">
                <label for="serialInput">SL.No:</label>
                <input type="text" id="serialInput" placeholder="Serial number">
                <button onclick="generateSerialNumber()">Generate</button>
            </div>
            <div class="control-group">
                <label for="mrpInput">MRP:</label>
                <input type="text" id="mrpInput" placeholder="Enter MRP">
            </div>
            <div class="control-group">
                <label for="qrImageUrl">QR Image URL:</label>
                <input type="text" id="qrImageUrl" placeholder="Enter URL for QR image">
            </div>
            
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
            </div>
            <div class="control-group">
                <label for="printLayout">Print Layout:</label>
                <select id="printLayout">
                    <option value="horizontal">Horizontal</option>
                    <option value="vertical">Vertical</option>
                </select>
            </div>
            <div class="control-group">
                <label for="logoUpload">Upload Logo:</label>
                <input type="file" id="logoUpload" accept="image/*">
            </div>
            <button onclick="updateAllLabels()">Update Labels</button>
            <button class="print-btn" onclick="printLabels()">Print Labels</button>
            <button class="lock-btn" onclick="toggleLockAll()">Lock/Unlock All</button>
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
    </select>
  </label>
  <label>Font Color:
    <input type="color" id="fontColorPicker" value="#000000">
  </label>
  <!-- <button onclick="toggleBold()">B</button>
  <button onclick="toggleItalic()">I</button>
  <button onclick="toggleUnderline()">U</button> -->
  <!-- <button onclick="applyPreviewToAll()">Apply to All</button> -->
  <div id="moveButtons">
    <button onclick="moveSelected('up')">⬆️</button>
    <button onclick="moveSelected('left')">⬅️</button>
    <button onclick="moveSelected('down')">⬇️</button>
    <button onclick="moveSelected('right')">➡️</button>
  </div>

 <button onclick="applyPreviewToAll()">Apply to All</button>
</div>
<!-- <div id="moveButtons" style="display:none; gap:6px; margin-top:8px;">
  <button onclick="moveSelected('up')">⬆️</button>
  <button onclick="moveSelected('left')">⬅️</button>
  <button onclick="moveSelected('down')">⬇️</button>
  <button onclick="moveSelected('right')">➡️</button>
</div> -->

<!-- <div class="preview-box"> -->
 <canvas id="previewCanvas" width="610" height="400" style="border:1px solid #ccc;"></canvas>

<!-- </div> -->

        <!-- <canvas id="previewCanvas" width="600" height="200"></canvas> -->
   
   
</div>
</div>   
</div>

 <!-- <div id="editorToolbar" class="no-print" style="position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: #fff; border: 1px solid #ccc; padding: 10px 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); display: none; z-index: 999;"> -->
  
        <!-- <div class="labels-container horizontal" id="labelsContainer"> -->
         <div class="labels-container" id="labelsContainer"></div>

  <!-- All your label-box canvases will be here -->
</div>

            <!-- Labels will be generated here -->
        </div>
    </div>
    <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.0/fabric.min.js"></script> -->
    <script>
function moveSelected(direction) {
    const obj = window.previewCanvasInstance.getActiveObject();
    if (!obj) {
        alert("First Select Object!");
        return;
    }

    const step = 5; // har button press par 5px move karega

    // Pehle preview par move karo
    if (direction === 'up') obj.top -= step;
    if (direction === 'down') obj.top += step;
    if (direction === 'left') obj.left -= step;
    if (direction === 'right') obj.left += step;

    obj.setCoords();
    window.previewCanvasInstance.renderAll();

    // ✅ Baaki sabhi canvases par bhi same update apply karo
    const objName = obj.name; // object ka name property use karo
    if (objName) {
        canvases.forEach(c => {
            const match = c.getObjects().find(o => o.name === objName);
            if (match) {
                // same movement apply karo
                if (direction === 'up') match.top -= step;
                if (direction === 'down') match.top += step;
                if (direction === 'left') match.left -= step;
                if (direction === 'right') match.left += step;

                match.setCoords();
                c.renderAll();
            }
        });
    }
}

</script>

<script>
// Dummy preview canvas
const dummyCanvas = new fabric.Canvas('dummyPreview');

// Dummy background rect
const dummyBg = new fabric.Rect({
  width: 296,
  height: 196,
  left: 2,
  top: 2,
  fill: '#ffffff',
  stroke: '#000000',
  strokeWidth: 1.5,
  selectable: false,
  evented: false,
  name: 'backgroundDummy'
});
dummyCanvas.add(dummyBg);

// Dummy text (you can add anything you like)
const dummyText = new fabric.Text('DUMMY LABEL', {
  left: 50,
  top: 80,
  fontSize: 20,
  fontWeight: 'bold',
  fill: '#ff0000',
  selectable: false,
  evented: false
});
dummyCanvas.add(dummyText);

// Render
dummyCanvas.renderAll();

let canvas = new fabric.Canvas('canvasPreview');
let labelText = new fabric.Text('Fan\nSPECIFICATIONS', {
  left: 10,
  top: 10,
  fontSize: 10,
  fill: '#000',
});
canvas.add(labelText);

// Font size change
document.getElementById('fontSizePicker').addEventListener('change', function () {
  const newSize = parseInt(this.value);
  labelText.set({ fontSize: newSize });
  canvas.renderAll();
});

// Font color change
document.getElementById('fontColorPicker').addEventListener('change', function () {
  const newColor = this.value;
  labelText.set({ fill: newColor });
  canvas.renderAll();
});

// Bold toggle
function toggleBold() {
  const currentWeight = labelText.fontWeight;
  labelText.set({ fontWeight: currentWeight === 'bold' ? 'normal' : 'bold' });
  canvas.renderAll();
}

// Italic toggle
function toggleItalic() {
  const currentStyle = labelText.fontStyle;
  labelText.set({ fontStyle: currentStyle === 'italic' ? 'normal' : 'italic' });
  canvas.renderAll();
}

// Underline toggle
function toggleUnderline() {
  const currentUnderline = labelText.underline;
  labelText.set({ underline: !currentUnderline });
  canvas.renderAll();
}

// Apply to all canvases if multiple
function applyPreviewToAll() {
  canvases.forEach((c) => {
    const txt = c.getObjects('text')[0];
    txt.set({
      fontSize: labelText.fontSize,
      fill: labelText.fill,
      fontWeight: labelText.fontWeight,
      fontStyle: labelText.fontStyle,
      underline: labelText.underline
    });
    c.renderAll();
  });
}


</script>

<script>
  let canvases = [];

  function initApp() {
    // Set default DOM date
    const today = new Date();
    const day = String(today.getDate()).padStart(2, '0');
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const year = String(today.getFullYear()).slice(-2);
    document.getElementById('domInput').value = `${day}.${month}.${year}`;

    const labelCount = parseInt(document.getElementById('labelCount').value);
    const printLayout = document.getElementById('printLayout').value;
    const container = document.getElementById('labelsContainer');

    // Set container class based on layout
    container.className = `labels-container ${printLayout}`;

    // Clear previous labels
    container.innerHTML = '';
    canvases = [];

    // Create label canvases
    for (let i = 0; i < labelCount; i++) {
      const labelBox = document.createElement('div');
      labelBox.className = 'label-box';
      labelBox.innerHTML = `<canvas id="label-canvas-${i}" width="400" height="200"></canvas>`;
      container.appendChild(labelBox);

      const c = new fabric.Canvas(`label-canvas-${i}`, {
        selection: true,
        preserveObjectStacking: true
      });

      canvases.push(c);
      initLabel(c, i);
    }

    // Initialize previewCanvas once
    if (!window.previewCanvasInstance) {
      window.previewCanvasInstance = new fabric.Canvas('previewCanvas', {
        selection: true,
        preserveObjectStacking: true
      });

      initLabel(window.previewCanvasInstance, -1);
      window.previewCanvasInstance.setZoom(2);
      window.previewCanvasInstance.setWidth(610);
      window.previewCanvasInstance.setHeight(400);
      window.previewCanvasInstance.renderAll();
    }

    // Add preview canvas at the start of canvases array
    canvases.unshift(window.previewCanvasInstance);

    // Listen for canvas selection events
    initSelectionListeners();
  }



// ✅ Dropdown change listener
function updateLayout() {
  const layout = document.getElementById('printLayout').value;
  const container = document.getElementById('labelsContainer');
  container.classList.remove('horizontal', 'vertical');
  container.classList.add(layout);
}

document.addEventListener("DOMContentLoaded", function() {
  document.getElementById('printLayout').addEventListener('change', updateLayout);
});

function initLabel(canvasInstance, index) {
    const bgRect = new fabric.Rect({
        width: 320,
        height: 196,
        left: 2,
        top: 2,
        fill: '#ffffff',
        stroke: '#000000',
        strokeWidth: 1.5,
        selectable: false,
        evented: false,
        name: 'background'
    });
    canvasInstance.add(bgRect);
    updateLabelContent(canvasInstance, index);
}

function updateLabelContent(canvasInstance, index) {
    // Remove existing dynamic content
    canvasInstance.getObjects().forEach(obj => {
        if (obj.name !== 'background' && obj.name !== 'logo' && obj.name !== 'qrCode') {
            canvasInstance.remove(obj);
        }
    });
    
    // Add header text
    const productName = document.getElementById('productName').value;
    const nameLines = splitTextIntoLines(productName, 30);
    
    let topPosition = 10;
    
    // Product name lines
    nameLines.forEach((line, index) => {
        const text = new fabric.Text(line, {
            left: 20,
            top: topPosition,
            fontSize: index === 0 ? 14 : 10,
            fontWeight: index === 0 ? 'bold' : 'normal',
            fill: '#000000',
            fontFamily: 'Arial',
            selectable: true,
            evented: true,
            hasControls: true,
            name: 'productName_' + index
        });
        canvasInstance.add(text);
        topPosition += index === 0 ? 16 : 12;
    });
    
    // Add "SPECIFICATIONS" text
    const specsText = new fabric.Text('SPECIFICATIONS', {
        left: 20,
        top: topPosition,
        fontSize: 12,
        fontWeight: 'bold',
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'specsTitle'
    });
    canvasInstance.add(specsText);
    topPosition += 20;
    
    // Add dynamic content
    const modelObj = new fabric.Text(`Model: ${document.getElementById('modelInput').value}`, {
        left: 20,
        top: topPosition,
        fontSize: 10,
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'model'
    });
    topPosition += 15;
    
    // const capacityObj = new fabric.Text(`Capacity: ${document.getElementById('capacityInput').value}`, {
    //     left: 20,
    //     top: topPosition,
    //     fontSize: 10,
    //     fill: '#000000',
    //     fontFamily: 'Arial',
    //     selectable: true,
    //     evented: true,
    //     hasControls: true,
    //     name: 'capacity'
    // });
    // topPosition += 15;
//     const capacityValue = document.getElementById('capacityInput').value;
// const capacityObj = new fabric.Text(`Capacity: ${capacityValue}`, {
let capacityValue = document.getElementById('capacityInput').value;
capacityValue = capacityValue.split('?')[0].trim(); // Remove extra URL/query if any

const capacityObj = new fabric.Text(`Capacity: ${capacityValue}`, {
    left: 20,
    top: topPosition,
    fontSize: 10,
    fill: '#000000',
    fontFamily: 'Arial',
    selectable: true,
    evented: true,
    hasControls: true,
    name: 'capacity'
});

console.log("Adding capacity:", capacityObj.text); // debug log
canvasInstance.add(capacityObj);
topPosition += 18;

    
    const rangeObj = new fabric.Text(`Working Range: ${document.getElementById('rangeInput').value}`, {
        left: 20,
        top: topPosition,
        fontSize: 10,
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'range'
    });
    topPosition += 15;
    
    const outputObj = new fabric.Text(`Output: ${document.getElementById('outputInput').value}`, {
        left: 20,
        top: topPosition,
        fontSize: 10,
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'output'
    });
    topPosition += 15;
    
    const domObj = new fabric.Text(`DOM: ${document.getElementById('domInput').value}`, {
        left: 20,
        top: topPosition,
        fontSize: 10,
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'dom'
    });
    topPosition += 15;
    
    const serialNumber = generateUniqueSerialNumber(index);
    const serialObj = new fabric.Text(`SL.No: ${serialNumber}`, {
        left: 20,
        top: topPosition,
        fontSize: 10,
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'serial'
    });
    topPosition += 15;
    
    const mrpObj = new fabric.Text(`MRP: ${document.getElementById('mrpInput').value}`, {
        left: 20,
        top: topPosition,
        fontSize: 10,
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'mrp'
    });
    topPosition += 15;
    
    // Add manufacturer info
    const companyName = document.getElementById('companyName').value;
    const address = document.getElementById('address').value;
    const website = document.getElementById('website').value;
    const tagline = document.getElementById('tagline').value;
    
    const manufacturerText1 = new fabric.Text(`Mfd By: ${companyName}`, {
        left: 20,
        top: topPosition,
        fontSize: 8,
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'manufacturer'
    });
    topPosition += 12;
    
    const manufacturerText2 = new fabric.Text(`${address}, ${website}`, {
        left: 20,
        top: topPosition,
        fontSize: 8,
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'address'
    });
    topPosition += 12;
    
    const taglineText = new fabric.Text(tagline, {
        left: 20,
        top: topPosition,
        fontSize: 8,
        fontWeight: 'bold',
        fill: '#000000',
        fontFamily: 'Arial',
        selectable: true,
        evented: true,
        hasControls: true,
        name: 'tagline'
    });
   
    // Add all elements to canvas
    // canvasInstance.add(
    //     modelObj, capacityObj, rangeObj, outputObj, 
    //     domObj, serialObj, mrpObj, manufacturerText1, 
    //     manufacturerText2, taglineText, specsText
    // );
    canvasInstance.add(
    specsText,
    modelObj,
    capacityObj,
    rangeObj,
    outputObj,
    domObj,
    serialObj,
    mrpObj,
    manufacturerText1,
    manufacturerText2,
    taglineText
);

    // Update QR code (either from URL or generated)
    updateQRCode(canvasInstance);
    
    canvasInstance.renderAll();
}



// function generateUniqueSerialNumber() {
//     const today = new Date();
//     const month = String(today.getMonth() + 1).padStart(2, '0');
//     const year = String(today.getFullYear()).slice(-2);
//     const randomPart = Math.floor(10000000 + Math.random() * 90000000);
//     return `${month}${year}${randomPart}`;
// }
function generateUniqueSerialNumber() {
    const today = new Date();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const year = String(today.getFullYear()).slice(-2);
    const randomPart = Math.floor(10000000 + Math.random() * 90000000);
    return `${month}${year}${randomPart}`;
}

// function generateSerialNumber() {
//     const serial = generateUniqueSerialNumber();
//     document.getElementById("serialInput").value = serial;
// }
// function generateSerialNumber() {
//     const newSerial = generateUniqueSerialNumber();
//     document.getElementById("serialInput").value = newSerial;

//     // Update serial number on all canvases
//     canvases.forEach(canvas => {
//         const serialObj = canvas.getObjects().find(obj => obj.name === 'serial');
//         if (serialObj) {
//             serialObj.text = `SL.No: ${newSerial}`;
//             serialObj.setCoords();
//             canvas.renderAll();
//         }

//         // Also update QR code with new serial
//         updateQRCode(canvas);
//     });
// }
function generateSerialNumber() {
    canvases.forEach(canvas => {
        const newSerial = generateUniqueSerialNumber();

        // Update SL.No text
        const serialObj = canvas.getObjects().find(obj => obj.name === 'serial');
        if (serialObj) {
            serialObj.text = `SL.No: ${newSerial}`;
            serialObj.setCoords();
        }

        // Update QR if needed
        updateQRCode(canvas, newSerial);
        
        // Render changes
        canvas.renderAll();
    });

    // Optional: input field can show last generated serial
    const lastSerial = generateUniqueSerialNumber();
    document.getElementById("serialInput").value = lastSerial;
}



function splitTextIntoLines(text, maxLength) {
    const words = text.split(' ');
    const lines = [];
    let currentLine = words[0];
    
    for (let i = 1; i < words.length; i++) {
        if (currentLine.length + words[i].length + 1 <= maxLength) {
            currentLine += ' ' + words[i];
        } else {
            lines.push(currentLine);
            currentLine = words[i];
        }
    }
    lines.push(currentLine);
    return lines;
}

function updateQRCode(canvasInstance) {
    const qrImageUrl = document.getElementById('qrImageUrl').value;
    
    // Remove existing QR code
    canvasInstance.getObjects().forEach(obj => {
        if (obj.name === 'qrCode') {
            canvasInstance.remove(obj);
        }
    });
    
    if (qrImageUrl) {
        // Load QR code from URL
        fabric.Image.fromURL(qrImageUrl, function(img) {
            img.set({
                left: 210,
                top: 70,
                width: 60,
                height: 60,
                selectable: true,
                evented: true,
                hasControls: true,
                name: 'qrCode'
            });
            canvasInstance.add(img);
            canvasInstance.renderAll();
        }, {
            crossOrigin: 'anonymous'
        });
    } else {
        // Generate QR code dynamically
        const model = document.getElementById('modelInput').value;
        const serial = document.getElementById('serialInput').value;
        const qrContent = `Model: ${model}\nSL.No: ${serial}\nDOM: ${document.getElementById('domInput').value}`;
        
        const qr = new QRious({
            value: qrContent,
            size: 60,
            foreground: '#000000'
        });
        
        fabric.Image.fromURL(qr.toDataURL(), function(img) {
            img.set({
                left: 210,
                top: 70,
                selectable: true,
                evented: true,
                hasControls: true,
                name: 'qrCode'
            });
            canvasInstance.add(img);
            canvasInstance.renderAll();
        });
    }
}

function updateAllLabels() {
    canvases.forEach(canvas => {
        updateLabelContent(canvas);
    });
}

function printLabels() {
    // Lock all elements before printing
    canvases.forEach(canvas => {
        canvas.getObjects().forEach(obj => {
            if (obj.name !== 'background') {
                obj.selectable = false;
                obj.evented = false;
            }
        });
        canvas.renderAll();
    });
    
    // Update layout for printing
    const printLayout = document.getElementById('printLayout').value;
    const container = document.getElementById('labelsContainer');
    container.className = `labels-container ${printLayout}`;
    
    window.print();
}

function toggleLockAll() {
    isLocked = !isLocked;
    canvases.forEach(canvas => {
        canvas.getObjects().forEach(obj => {
            if (obj.name !== 'background') {
                obj.selectable = !isLocked;
                obj.evented = !isLocked;
            }
        });
        canvas.renderAll();
    });
    
    const lockBtn = document.querySelector('.lock-btn');
    lockBtn.textContent = isLocked ? 'Unlock All' : 'Lock All';
}
let selectedObject = null;

// Har ek canvas ke liye selection events attach karne wala helper
function attachSelectionEvents(canvas) {
    canvas.on('selection:created', e => {
        selectedObject = e.selected[0];
        if (selectedObject && selectedObject.type === 'text') {
            document.getElementById('fontSizePicker').value = selectedObject.fontSize || 10;
            document.getElementById('fontColorPicker').value = selectedObject.fill || '#000000';
            document.getElementById('editorToolbar').style.display = 'block';
        } else {
            document.getElementById('editorToolbar').style.display = 'none';
        }
    });

    canvas.on('selection:updated', e => {
        selectedObject = e.selected[0];
        if (selectedObject && selectedObject.type === 'text') {
            document.getElementById('fontSizePicker').value = selectedObject.fontSize || 10;
            document.getElementById('fontColorPicker').value = selectedObject.fill || '#000000';
            document.getElementById('editorToolbar').style.display = 'block';
        } else {
            document.getElementById('editorToolbar').style.display = 'none';
        }
    });

    canvas.on('selection:cleared', () => {
        selectedObject = null;
        document.getElementById('editorToolbar').style.display = 'none';
    });
}

// Saare canvases ke liye events attach karo
function initSelectionListeners() {
    canvases.forEach(c => attachSelectionEvents(c));
    if (window.previewCanvasInstance) {
        attachSelectionEvents(window.previewCanvasInstance);
    }
}
document.getElementById('fontSizePicker').addEventListener('change', function () {
    if (selectedObject) {
        selectedObject.set('fontSize', parseInt(this.value));
        selectedObject.canvas.renderAll();
    }
    const preview = window.previewCanvasInstance;

preview.on('object:modified', (e) => {
  const modified = e.target;
  if (!modified || modified.name !== 'qrCode') return;

  const qrLeft = modified.left;
  const qrTop = modified.top;
  const qrScaleX = modified.scaleX;
  const qrScaleY = modified.scaleY;

  canvases.forEach((canvas, index) => {
    if (index === 0) return; // skip preview

    const qr = canvas.getObjects().find(obj => obj.name === 'qrCode');
    if (qr) {
      qr.left = qrLeft;
      qr.top = qrTop;
      qr.scaleX = qrScaleX;
      qr.scaleY = qrScaleY;
      qr.setCoords();
      canvas.renderAll();
    }
  });
});

});

document.getElementById('fontColorPicker').addEventListener('input', function () {
    if (selectedObject) {
        selectedObject.set('fill', this.value);
        selectedObject.canvas.renderAll();
    }
});

function toggleBold() {
    if (selectedObject) {
        const isBold = selectedObject.fontWeight === 'bold';
        selectedObject.set('fontWeight', isBold ? 'normal' : 'bold');
        selectedObject.canvas.renderAll();
    }
}

function toggleItalic() {
    if (selectedObject) {
        const isItalic = selectedObject.fontStyle === 'italic';
        selectedObject.set('fontStyle', isItalic ? 'normal' : 'italic');
        selectedObject.canvas.renderAll();
    }
}

function toggleUnderline() {
    if (selectedObject) {
        const isUnderline = selectedObject.underline === true;
        selectedObject.set('underline', !isUnderline);
        selectedObject.canvas.renderAll();
    }
}

// function updateLayout() {
//   const layout = document.getElementById('printLayout').value;
//   const container = document.querySelector('.labels-container');

//   // Purani classes hatao
//   container.classList.remove('horizontal', 'vertical');
//   // Naya layout add karo
//   container.classList.add(layout);
// }
document.getElementById('capacityInput').addEventListener('input', () => {
    canvases.forEach((canvasInstance, index) => {
        updateLabelContent(canvasInstance, index);
    });
});


// Set up logo upload handler
document.getElementById('logoUpload').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = function(event) {
        // Create a temporary image to process
        const img = new Image();
        img.onload = function() {
            // Create canvas to process the image
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = img.width;
            canvas.height = img.height;
            
            // Draw the image
            ctx.drawImage(img, 0, 0);
            
            // Convert to monochrome (black and white)
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const data = imageData.data;
            
            for (let i = 0; i < data.length; i += 4) {
                // Convert to grayscale
                const avg = (data[i] + data[i + 1] + data[i + 2]) / 3;
                // Apply threshold to make it pure black and white
                const threshold = 128;
                const val = avg > threshold ? 255 : 0;
                data[i] = val;     // red
                data[i + 1] = val;   // green
                data[i + 2] = val;   // blue
                // alpha channel remains unchanged
            }
            
            ctx.putImageData(imageData, 0, 0);
            
            // Get the monochrome image as data URL
            const monochromeDataUrl = canvas.toDataURL();
            
            // Create fabric image from the monochrome version
            fabric.Image.fromURL(monochromeDataUrl, function(fabricImg) {
                canvases.forEach(canvas => {
                    // Remove existing logo if any
                    const existingLogo = canvas.getObjects().find(obj => obj.name === 'logo');
                    if (existingLogo) canvas.remove(existingLogo);
                    
                    // Calculate scale to fit within reasonable dimensions
                    const maxWidth = 80;
                    const maxHeight = 30;
                    let scale = 1;
                    
                    if (fabricImg.width > maxWidth || fabricImg.height > maxHeight) {
                        scale = Math.min(maxWidth / fabricImg.width, maxHeight / fabricImg.height);
                    }
                    
                    // Set image properties
                    fabricImg.set({
                        left: 20,
                        top: 10,
                        scaleX: scale,
                        scaleY: scale,
                        selectable: true,
                        evented: true,
                        hasControls: true,
                        name: 'logo'
                    });
                    
                    // Add to canvas and bring to front
                    canvas.add(fabricImg);
                    canvas.bringToFront(fabricImg);
                    canvas.renderAll();
                });
            });
        };
        img.src = event.target.result;
    };
    reader.readAsDataURL(file);
});

// Initialize label count selector
document.getElementById('labelCount').addEventListener('change', initApp);

// Initialize print layout selector
document.getElementById('printLayout').addEventListener('change', initApp);

// Initialize the app
initApp();

</script>
    
</body>
</html>
<!-- stop -->

<!-- stop -->