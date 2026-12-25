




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

$node_ids = ['FFFFFFFFFFFFFFFF7EC2000000005200'];


?>


<!DOCTYPE html>
<html>
<head>
    <title>Label Designer with Node Selection</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .container {
            text-align: center;
        }
        .upload-area {
            border: 2px dashed #ccc;
            padding: 30px;
            margin: 20px 0;
            cursor: pointer;
        }
        .upload-area:hover {
            background-color: #f5f5f5;
        }
        #imagePreview {
            max-width: 100%;
            max-height: 400px;
            margin: 20px 0;
            display: none;
        }
        .validation-result {
            margin: 20px 0;
            padding: 15px;
            border-radius: 5px;
            display: none;
        }
        .valid {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .invalid {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        button, select {
            padding: 10px 20px;
            margin: 10px 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        button {
            background: #4CAF50;
            color: white;
        }
        button:hover {
            background: #45a049;
        }
        button:disabled {
            background: #cccccc;
            cursor: not-allowed;
        }
        #saveBtn {
            background: #2196F3;
        }
        #saveBtn:hover {
            background: #0b7dda;
        }
        select {
            width: 200px;
            background: #f8f8f8;
            border: 1px solid #ddd;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Label Designer with Node Selection</h1>
        
        <?php if (isset($success_message)): ?>
            <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <!--form method="post" action="items.php?action=label_controller" enctype="multipart/form-data"-->
         <?php echo form_open_multipart(get_uri("items/label_controller"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?>
  
            <div class="upload-area" id="uploadArea">
                <p>Click to upload or drag and drop your image here</p>
                <p>Required size: 250px × 500px</p>
                <input type="file" id="imageUpload" name="imageUpload" accept="image/*" style="display: none;">
            </div>
            
            <img id="imagePreview" alt="Preview of uploaded image">
            
            <div class="control-group">
                <label for="nodeSelect">Select Node ID:</label>
                <select id="nodeSelect" name="node_id" required>
                    <option value="">-- Select Node --</option>
                    <?php foreach ($node_ids as $id): ?>
                        <option value="<?php echo htmlspecialchars($id); ?>" <?php echo (isset($node_id) && $node_id === $id) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($id); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="FFFFFFFFFFFFFFFF7EC200000005E800">Default Node</option>
                </select>
            </div>
            
            <div id="validationResult" class="validation-result">
                <h3>Validation Results</h3>
                <div id="sizeResult"></div>
            </div>
            
            <button type="button" id="validateBtn" disabled>Validate Image</button>
            <button type="submit" id="saveBtn" name="save" disabled>Save to Database</button>
        </form>
    </div>

    <script>
        const uploadArea = document.getElementById('uploadArea');
        const imageUpload = document.getElementById('imageUpload');
        const imagePreview = document.getElementById('imagePreview');
        const validateBtn = document.getElementById('validateBtn');
        const saveBtn = document.getElementById('saveBtn');
        const validationResult = document.getElementById('validationResult');
        const sizeResult = document.getElementById('sizeResult');
        const nodeSelect = document.getElementById('nodeSelect');
        
        let uploadedImage = null;
        
        // Handle click on upload area
        uploadArea.addEventListener('click', () => {
            imageUpload.click();
        });
        
        // Handle drag and drop
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.backgroundColor = '#e9e9e9';
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.backgroundColor = '';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.backgroundColor = '';
            
            if (e.dataTransfer.files.length) {
                imageUpload.files = e.dataTransfer.files;
                handleImageUpload();
            }
        });
        
        // Handle file selection
        imageUpload.addEventListener('change', handleImageUpload);
        
        function handleImageUpload() {
            const file = imageUpload.files[0];
            if (!file) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
                uploadedImage = new Image();
                uploadedImage.onload = function() {
                    validateBtn.disabled = false;
                    // Clear previous validation results
                    validationResult.style.display = 'none';
                    validationResult.className = 'validation-result';
                    saveBtn.disabled = true;
                };
                uploadedImage.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
        
        // Validate button click
        validateBtn.addEventListener('click', validateImage);
        
        function validateImage() {
            if (!uploadedImage) return;
            
            // Check dimensions
            const width = uploadedImage.width;
            const height = uploadedImage.height;
            const correctWidth = 250;
            const correctHeight = 500;
            
            const sizeValid = width === correctWidth && height === correctHeight;
            
            // Display results
            validationResult.style.display = 'block';
            
            if (sizeValid) {
                validationResult.className = 'validation-result valid';
                sizeResult.innerHTML = `<p>✓ Correct size: ${width}px × ${height}px</p>`;
                
                // Enable save button only if node is selected
                saveBtn.disabled = nodeSelect.value === '';
            } else {
                validationResult.className = 'validation-result invalid';
                sizeResult.innerHTML = `<p>✗ Incorrect size: ${width}px × ${height}px (Required: ${correctWidth}px × ${correctHeight}px)</p>`;
                saveBtn.disabled = true;
            }
        }
        
        // Enable save button when node is selected
        nodeSelect.addEventListener('change', function() {
            if (this.value !== '' && validationResult.classList.contains('valid')) {
                saveBtn.disabled = false;
            } else {
                saveBtn.disabled = true;
            }
        });
    </script>
</body>
</html>