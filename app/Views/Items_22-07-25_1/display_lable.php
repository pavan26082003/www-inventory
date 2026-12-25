<!DOCTYPE html>
<html>
<head>
    <title>Label Designer with Node Selection</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            background: linear-gradient(135deg, #e3f2fd, #ffffff);
            padding: 40px 20px;
        }
.upload-area.hidden {
    display: none !important;
}

        .container {
            max-width: 850px;
            margin: auto;
            background: #fff;
            padding: 30px 40px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        h1 {
            text-align: center;
            color: #0d47a1;
            margin-bottom: 30px;
        }

        .upload-area {
            border: 2px dashed #90caf9;
            padding: 30px;
            text-align: center;
            border-radius: 12px;
            cursor: pointer;
            transition: background 0.3s;
            background-color: #f1f8ff;
            position: relative;
        }

        .upload-area:hover {
            background-color: #e3f2fd;
        }

        .upload-area input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            top: 0;
            left: 0;
        }

        #imagePreview {
            margin: 20px auto;
            display: none;
            border: 1px solid #ddd;
            border-radius: 8px;
            transition: all 0.5s ease;
        }

        .preview-vertical {
    width: 300px;
    height: 250px;
    object-fit: contain;
    transform: rotate(90deg);
}

.preview-horizontal {
    width: 500px;
    height: 250px;
    object-fit: contain;
    transform: rotate(0deg);
}


        .form-group {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
            justify-content: center;
        }

        select {
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 16px;
            width: 200px;
        }

        button {
            padding: 12px 25px;
            font-size: 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            margin: 10px;
        }

        #validateBtn {
            background-color: #4CAF50;
            color: white;
        }

        #saveBtn {
            background-color: #2196F3;
            color: white;
        }

        button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }

        .message {
            padding: 10px;
            margin: 15px 0;
            border-radius: 6px;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }
        #imagePreview {
    transition: transform 0.3s ease;
    transform-origin: center center;
}

    </style>
</head>
<body>
    <div class="container">
        <h1>Label Designer with Node Selection</h1>

        <?php echo form_open_multipart(get_uri("items/label_controller"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?>

        <div class="upload-area" id="uploadArea">
            <p>Click or drag & drop image here</p>
            <p><strong>Size:</strong> 250px × 500px or 500px × 250px</p>
            <input type="file" id="imageUpload" name="imageUpload" accept="image/*">
        </div>

        <img id="imagePreview" alt="Preview of uploaded image" class="preview-vertical">

        <div class="form-group">
            <select id="nodeSelect" name="node_id" required>
                <option value="">-- Select Node --</option>
                <option value="FFFFFFFFFFFFFFFF7EC2000000005200">Node 1</option>
                <option value="FFFFFFFFFFFFFFFF7EC200000005E800">Default Node</option>
            </select>

            <select id="frameType" name="frame_type" required>
                <option value="">-- Select Frame Type --</option>
                <option value="Vertical">Vertical</option>
                <option value="Horizontal">Horizontal</option>
                <option value="rotate">Rotate</option> <!-- New option -->

            </select>
        </div>

        <div class="form-group">
            <button type="button" id="validateBtn" disabled>Validate Image</button>
            <button type="submit" id="saveBtn" disabled>Save to Database</button>
        </div>

        </form>
    </div>

    <script>
        const imageUpload = document.getElementById('imageUpload');
        const imagePreview = document.getElementById('imagePreview');
        const validateBtn = document.getElementById('validateBtn');
        const saveBtn = document.getElementById('saveBtn');
        const frameType = document.getElementById('frameType');
        const nodeSelect = document.getElementById('nodeSelect');

        imageUpload.addEventListener('change', function () {
            const file = imageUpload.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
                validateBtn.disabled = false;
                   frameType.value = 'horizontal';
    imagePreview.className = 'preview-horizontal';
                applyFrameStyle(); // Apply after load
                document.getElementById('uploadArea').classList.add('hidden');

            };
            reader.readAsDataURL(file);
        });

        frameType.addEventListener('change', applyFrameStyle);

let currentRotation = 0;

const img = document.getElementById('imagePreview');
const frameType = document.getElementById('frameType');

// On dropdown selection
frameType.addEventListener('change', function () {
    const type = this.value;

    if (type === 'vertical') {
        currentRotation = 0;
        img.style.transform = 'scaleX(1) scaleY(-1) rotate(0deg)';
    } else if (type === 'horizontal') {
        currentRotation = 0;
        img.style.transform = 'scaleX(-1) scaleY(1) rotate(0deg)';
    } else if (type === 'rotate') {
        // Each time Rotate is selected, apply next 90° rotation
        currentRotation = (currentRotation + 90) % 360;
        img.style.transform = `rotate(${currentRotation}deg)`;
        // Revert dropdown to "Select" so you can click rotate again
        setTimeout(() => frameType.value = 'none', 100);
    } else {
        // Reset all
        currentRotation = 0;
        img.style.transform = 'scaleX(1) scaleY(1) rotate(0deg)';
    }
});


        function applyFrameStyle() {
            if (!imagePreview.src) return;
            if (frameType.value === 'Horizontal') {
                imagePreview.className = 'preview-horizontal';
            } else if (frameType.value === 'Vertical') {
                imagePreview.className = 'preview-vertical';
            }


        validateBtn.addEventListener('click', () => {
            if (nodeSelect.value && frameType.value && imageUpload.files.length) {
                saveBtn.disabled = false;
                alert("Image validated successfully!");
            } else {
                alert("Please fill all fields and upload an image.");
            }
        });

        nodeSelect.addEventListener('change', () => {
            if (frameType.value && imageUpload.files.length) {
                saveBtn.disabled = false;
            }
        });
    </script>
</body>
</html>
