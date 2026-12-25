<?php
$node_ids = ['FFFFFFFFFFFFFFFF7EC2000000005200'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Label Designer</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #e3f2fd, #ffffff);
            padding: 40px 20px;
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
            background-color: #f1f8ff;
        }

        #imagePreview {
            margin-top: 15px;
            display: none;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            max-width: 150px;
            transition: transform 0.4s ease;
        }

        .form-group {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
            justify-content: center;
        }

        select, button {
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 16px;
            width: 220px;
        }

        button {
            background-color: #2196F3;
            color: white;
            border: none;
            cursor: pointer;
            margin: 10px;
        }

        button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        #previewWrapper {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-top: 20px;
    margin-bottom: 20px;
}

#imagePreview {
    display: none;
    /* max-width: 250px; */
    max-height: 500px;
    border: 1px solid #ccc;
    border-radius: 6px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    transition: transform 0.4s ease;
}

    </style>
</head>
<body>

<div class="container">
    <h1>Label Designer</h1>
<br>
    <?php echo form_open_multipart(get_uri("items/label_controller"), ["id" => "label-form", "class" => "general-form", "role" => "form"]); ?>

    <div class="upload-area" id="uploadArea">
        <p>Select or drag image (Max 1500x1000px)</p>
        <input type="file" id="imageUpload" name="image" accept="image/*" required />
    </div>
    <!-- <div style="text-align:center;">
        <img id="imagePreview" src="#" alt="Preview" />
    </div> -->
    <div id="previewWrapper">
    <img id="imagePreview" src="#" alt="Preview" />
</div>
<br><br>

    <div class="form-group">
        <!-- <select id="frameType" name="frame_type" required> -->
          <select id="frameType" name="frame_type">

            <option value="">-- Select Frame Type --</option>
            <option value="Vertical">Vertical</option>
            <option value="Horizontal">Horizontal</option>
            <option value="Rotate">Rotate</option>
        </select>

        <select id="nodeSelect" name="node_id" required>
            <option value="">-- Select Node --</option>
            <?php foreach ($node_ids as $id): ?>
                <option value="<?= htmlspecialchars($id) ?>"><?= htmlspecialchars($id) ?></option>
            <?php endforeach; ?>
            <option value="FFFFFFFFFFFFFFFF7EC200000005E800">Default Node</option>
        </select>
    </div>

    <!-- <input type="file" id="imageUpload" name="image" accept="image/*" required />
<br> -->
<button type="button" id="validateBtn" onclick="validateImage()">Validate</button>
<button type="submit" id="saveBtn" disabled>Save</button>

<!-- <canvas id="previewCanvas" width="400" height="300" style="border: 1px solid #ccc; margin-top: 15px;"></canvas> -->

    </form>
</div>

<script>
const allowedColors = [
  [255, 255, 255], // white
  [0, 0, 0],       // black
  [255, 0, 0],     // red
  [255, 255, 0]    // yellow
];

// function isAllowedColor(r, g, b) {
//   return allowedColors.some(([ar, ag, ab]) => r === ar && g === ag && b === ab);
// }
// function isAllowedColor(r, g, b) {
//   const tolerance = 60; // <- yaha adjust kar sakte ho (20-60)
//   return allowedColors.some(([ar, ag, ab]) => {
//     return (
//       Math.abs(r - ar) <= tolerance &&
//       Math.abs(g - ag) <= tolerance &&
//       Math.abs(b - ab) <= tolerance
//     );
//   });
// }
function isAllowedColor(r, g, b) {
  const tolerance = 60; // tolerance for colors
  const allowedColors = [
    [255, 255, 255], // White
    [0, 0, 0],       // Black
    [255, 0, 0],     // Red
    [255, 255, 0],   // Yellow
    [255, 200, 180]  // Orange-ish
  ];

  // ✅ First check standard allowed colors
  const basicMatch = allowedColors.some(([ar, ag, ab]) =>
    Math.abs(r - ar) <= tolerance &&
    Math.abs(g - ag) <= tolerance &&
    Math.abs(b - ab) <= tolerance
  );
  if (basicMatch) return true;

  // ✅ Extra: allow greyscale (r≈g≈b)
  if (Math.abs(r - g) < 20 && Math.abs(g - b) < 20) {
    // it's a grey shade, allow it
    return true;
  }

  // ❌ Otherwise not allowed
  return false;
}
function validateImage() {
  const fileInput = document.getElementById('imageUpload');
  const file = fileInput.files[0];
  const saveBtn = document.getElementById('saveBtn');

  if (!file) {
    alert("❗ Please select an image first.");
    return;
  }

  const reader = new FileReader();
  const img = new Image();

  reader.onload = function (e) {
    img.onload = function () {
      const width = img.width;
      const height = img.height;

      // ✅ 1. Dimension Check
      if (width > 1500 || height > 1000) {
        alert(`❌ Image too large.\nAllowed max size: 1500x1000px\nYour image: ${width}x${height}px`);
        saveBtn.disabled = true;
        return; // 👈 imagePreview untouched
      }

      // ✅ 2. Color Check
      const canvas = document.createElement('canvas');
      canvas.width = width;
      canvas.height = height;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0);
      const imageData = ctx.getImageData(0, 0, width, height).data;

      let invalidFound = false;
      let badColor = "";

      for (let i = 0; i < imageData.length; i += 4) {
        const r = imageData[i];
        const g = imageData[i + 1];
        const b = imageData[i + 2];

        if (!isAllowedColor(r, g, b)) {
          invalidFound = true;
          badColor = `(${r}, ${g}, ${b})`;
          break;
        }
      }

      if (invalidFound) {
        alert(`❌ Invalid color found: ${badColor}\nOnly Red, Yellow, White, and Black are allowed.`);
        saveBtn.disabled = true;
        // ❌❌ DON'T clear preview anymore
        // imagePreview.src = "#";  <-- remove this line
      } else {
        alert("✅ Image is valid!");
        saveBtn.disabled = false;
        // imagePreview.src already set during upload, so no change
      }
    };

    img.src = e.target.result;
  };

  reader.readAsDataURL(file);
}

</script>

<!-- 
<script>
    const imageUpload = document.getElementById('imageUpload');
    const imagePreview = document.getElementById('imagePreview');
    const frameType = document.getElementById('frameType');
    const validateBtn = document.getElementById('validateBtn');
    const saveBtn = document.getElementById('saveBtn');
    const nodeSelect = document.getElementById('nodeSelect');
    const uploadArea = document.getElementById('uploadArea');

    let uploadedImage = null;
    let currentRotation = 0;
    let isImageValid = false;

    imageUpload.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (event) {
                uploadedImage = new Image();
                uploadedImage.onload = () => {
                    currentRotation = 0;
                    isImageValid = false;
                    saveBtn.disabled = true;
                    updateImagePreview(event.target.result);
                };
                uploadedImage.src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    });

    function updateImagePreview(src) {
        imagePreview.src = src;
        imagePreview.style.display = 'block';
        imagePreview.style.transform = 'rotate(0deg)';
        imagePreview.style.width = 'auto';
        imagePreview.style.maxWidth = '250px';
        imagePreview.style.maxHeight = '500px';
        uploadArea.style.display = 'none';
    }

    frameType.addEventListener('change', function () {
        if (!uploadedImage) return;
        const selected = frameType.value;

        if (selected === 'Vertical') {
            currentRotation = 0;
        } else if (selected === 'Horizontal') {
            currentRotation = 90;
        } else if (selected === 'Rotate') {
            currentRotation = (currentRotation + 90) % 360;
        }

        imagePreview.style.transform = `rotate(${currentRotation}deg)`;

        setTimeout(() => {
            frameType.value = "";
        }, 200);
    });

    validateBtn.addEventListener('click', function () {
        if (!uploadedImage) {
            alert('Please upload an image first.');
            return;
        }

        const width = uploadedImage.width;
        const height = uploadedImage.height;

        if (width <= 1500 && height <= 1000) {
            isImageValid = true;
            alert('✅ Image is valid.');
        } else {
            isImageValid = false;
            alert(`❌ Image too large: ${width}x${height}px. Max allowed: 1500x1000px.`);
        }

        // Check both image validity and node selection
        saveBtn.disabled = !(isImageValid && nodeSelect.value);
    });

    nodeSelect.addEventListener('change', function () {
        if (isImageValid && this.value) {
            saveBtn.disabled = false;
        } else {
            saveBtn.disabled = true;
        }
    });
</script> -->
<!-- <script>
    const imageUpload = document.getElementById('imageUpload');
    const imagePreview = document.getElementById('imagePreview');
    const frameType = document.getElementById('frameType');
    const validateBtn = document.getElementById('validateBtn');
    const saveBtn = document.getElementById('saveBtn');
    const nodeSelect = document.getElementById('nodeSelect');
    const uploadArea = document.getElementById('uploadArea');

    let uploadedImage = null;
    let currentRotation = 0;
    let imageDataURL = '';
    let isImageValid = false;

    // Image upload handler
    imageUpload.addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (event) {
                uploadedImage = new Image();
                imageDataURL = event.target.result;
                uploadedImage.onload = () => {
                    currentRotation = 0;
                    isImageValid = false;
                    saveBtn.disabled = true;
                    updateImagePreview(imageDataURL);
                };
                uploadedImage.src = imageDataURL;
            };
            reader.readAsDataURL(file);
        }
    });

    // Update image preview
    function updateImagePreview(src) {
        imagePreview.src = src;
        imagePreview.style.display = 'block';
        imagePreview.style.transform = 'rotate(0deg)';
        imagePreview.style.width = 'auto';
        imagePreview.style.maxWidth = '250px';
        imagePreview.style.maxHeight = '500px';
        uploadArea.style.display = 'none';
    }

    // Frame type rotation
    frameType.addEventListener('change', function () {
        if (!uploadedImage) return;
        const selected = frameType.value;

        if (selected === 'Vertical') {
            currentRotation = 0;
        } else if (selected === 'Horizontal') {
            currentRotation = 90;
        } else if (selected === 'Rotate') {
            currentRotation = (currentRotation + 90) % 360;
        }

        imagePreview.style.transform = `rotate(${currentRotation}deg)`;

        // Reset dropdown after selection
        // setTimeout(() => {
        //     frameType.value = "";
        // }, 200);
    });

    // Validate image dimensions
    validateBtn.addEventListener('click', function () {
        if (!uploadedImage) {
            alert('⚠ Please upload an image first.');
            return;
        }

        const width = uploadedImage.width;
        const height = uploadedImage.height;

        if (width <= 1500 && height <= 1000) {
            isImageValid = true;
            alert('✅ Size is valid.');
        } else {
            isImageValid = false;
            alert(`❌ Image too large: ${width}x${height}px. Max allowed: 1500x1000px.`);
        }

        // Enable or disable save button
        saveBtn.disabled = !(isImageValid && nodeSelect.value);
    });

    // Node selection logic
    nodeSelect.addEventListener('change', function () {
        if (uploadedImage && isImageValid) {
            saveBtn.disabled = !this.value;
        }
    });
</script> -->
<script>
  const imageUpload = document.getElementById('imageUpload');
  const imagePreview = document.getElementById('imagePreview');
  const frameType = document.getElementById('frameType');
  const validateBtn = document.getElementById('validateBtn');
  const saveBtn = document.getElementById('saveBtn');
  const nodeSelect = document.getElementById('nodeSelect');
  const uploadArea = document.getElementById('uploadArea');

  let uploadedImage = null;
  let currentRotation = 0;
  let isImageValid = false;

  imageUpload.addEventListener('change', function (e) {
    const file = e.target.files[0];
    if (!file || !file.type.startsWith('image/')) return;

    const reader = new FileReader();
    reader.onload = function (event) {
      uploadedImage = new Image();
      uploadedImage.onload = () => {
        currentRotation = 0;
        imagePreview.src = event.target.result;
        imagePreview.style.display = 'block';
        imagePreview.style.transform = 'rotate(0deg)';
        uploadArea.style.display = 'none';
        saveBtn.disabled = true;
        isImageValid = false;
      };
      uploadedImage.src = event.target.result;
    };
    reader.readAsDataURL(file);
  });

  // Rotate + frame logic
  frameType.addEventListener('change', function () {
    if (!uploadedImage) return;
    const selected = frameType.value;

    if (selected === 'Vertical') {
      currentRotation = 0;
    } else if (selected === 'Horizontal') {
      currentRotation = 90;
    } else if (selected === 'Rotate') {
      currentRotation = (currentRotation + 90) % 360;
    }

    imagePreview.style.transform = `rotate(${currentRotation}deg)`;

    setTimeout(() => {
      frameType.value = "";
    }, 200);
  });

  // Color check function
  // function isAllowedColor(r, g, b) {
  //   const tolerance = 60;
  //   const allowedColors = [
  //     [255, 255, 255], [0, 0, 0], [255, 0, 0], [255, 255, 0], [255, 200, 180]
  //   ];
  //   const basic = allowedColors.some(([ar, ag, ab]) =>
  //     Math.abs(r - ar) <= tolerance &&
  //     Math.abs(g - ag) <= tolerance &&
  //     Math.abs(b - ab) <= tolerance
  //   );
  //   if (basic) return true;
  //   return Math.abs(r - g) < 20 && Math.abs(g - b) < 20;
  // }
 
    
  function isAllowedColor(r, g, b) {
  const tolerance = 60;
  const allowedColors = [
    [255, 255, 255],
    [0, 0, 0],
    [255, 0, 0],
    [255, 255, 0],
    [255, 200, 180],
    [255, 165, 0],     // Orange
    [175, 89, 85],
    [201, 159, 110],
    [255, 255, 255],  // ← White (background)
      [0, 0, 0],        //← Black (text/barcode)
     [255, 0, 0],      // ← Bright Red (Super Sale tag)
    [255, 165, 0],    // ← Orange (Y-MART text)
   [255, 204, 0],    // ← Yellowish Orange
    [51, 51, 51],     // ← Dark Gray
   [204, 0, 0],       //← Dark Red
    [102, 102, 102],  // ← Medium Gray
    [255, 51, 51],    // ← Light Red
   [153, 0, 0],    //  ← Deep Red
    [255, 102, 0],  //  ← Lighter Orange
   [255, 128, 0],  //  ← Mid-tone Orange
   [255, 51, 0],    // ← Red-Orange
    [204, 51, 0],   //  ← Brownish Red
   [255, 204, 102], // ← Light Creamy Orange
   [255, 153, 51],  // ← Soft Orange
   [255, 178, 102],  //← Peach Orange
   [153, 51, 0],    // ← Rust/Burnt Orange
    [255, 119, 0],    //← Vivid Orange
    [255, 191, 128],
    [166, 25, 21],
    [213, 43, 30],
    [255, 255, 255],
    [0, 0, 0],
    [244, 195, 0],
    [255, 235, 136],
    [217, 217, 217],
    [255, 191, 0],
    [218, 165, 32],
    [255, 165, 0],
    [183, 65, 14]
     //← Soft Peach    // Light brown / tan
  ];
  const basic = allowedColors.some(([ar, ag, ab]) =>
    Math.abs(r - ar) <= tolerance &&
    Math.abs(g - ag) <= tolerance &&
    Math.abs(b - ab) <= tolerance
  );
  if (basic) return true;
  return Math.abs(r - g) < 20 && Math.abs(g - b) < 20;
}


  // Validation button
  validateBtn.addEventListener('click', function () {
    if (!uploadedImage) {
      alert("❗ Please upload an image first.");
      return;
    }

    const width = uploadedImage.width;
    const height = uploadedImage.height;

    if (width > 1500 || height > 1000) {
      alert(`❌ Image too large: ${width}x${height}px`);
      saveBtn.disabled = true;
      return;
    }

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(uploadedImage, 0, 0);
    const data = ctx.getImageData(0, 0, width, height).data;

    for (let i = 0; i < data.length; i += 4) {
      const r = data[i], g = data[i + 1], b = data[i + 2];
      if (!isAllowedColor(r, g, b)) {
        alert(`❌ Invalid color found: (${r}, ${g}, ${b})`);
        saveBtn.disabled = true;
        return;
      }
    }

    alert("✅ Image is valid!");
    isImageValid = true;
    saveBtn.disabled = !nodeSelect.value;
  });

  nodeSelect.addEventListener('change', function () {
    if (isImageValid && uploadedImage) {
      saveBtn.disabled = false;
    }
  });
  //  saveBtn.addEventListener('click', function () {
  //   alert('Saved!');
  //   location.reload(); // ✅ this will refresh the page
  // });
</script>

</body>
</html>
