<?php
// Debug output (can be removed in production)
/*print_r([
    'modelname' => $modelname,
    'category' => $category,
    'modelno' => $modelno,
    'id' => $id
]);*/
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sticker Management</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .button-container {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 30px;
        }
        .action-button {
            padding: 15px 25px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            text-align: center;
            text-decoration: none;
            min-width: 200px;
            transition: background-color 0.3s;
        }
        .action-button:hover {
            background-color: #45a049;
        }
        .qr-button {
            background-color: #2196F3;
        }
        .qr-button:hover {
            background-color: #0b7dda;
        }
        .print-button {
            background-color: #ff9800;
        }
        .print-button:hover {
            background-color: #e68a00;
        }
        .info-panel {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .info-panel p {
            margin: 5px 0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Sticker Management</h1>
        
        <div class="info-panel">
            <h3>Product Information</h3>
            <p><strong>Model Name:</strong> <?= htmlspecialchars($modelname) ?></p>
            <p><strong>Model No:</strong> <?= htmlspecialchars($modelno) ?></p>
            <p><strong>Product Name:</strong> <?= htmlspecialchars($category) ?></p>
            <!--p><strong>ID:</strong> <?= htmlspecialchars($id) ?></p-->
        </div>
        
        <!-- Add the Sticker Type dropdown -->
        <div class="form-group">
            <label for="sticker_type">Sticker Type:</label>
            <select id="sticker_type" name="sticker_type">
                <option value="Sticker">Sticker</option>
                <option value="Display Label">Display Label</option>
            </select>
        </div>
        
        <div class="button-container">
            <!-- Sticker Form Button -->
            <!--a href="<?= site_url("items/sticker_form/{$id}?modelno=" . urlencode($modelno) . "&modelname=" . urlencode($modelname) . "&category=" . urlencode($category)) ?>" 
               class="action-button">
                Sticker Form
            </a-->
            
            <!-- QR Form Button -->
            <!--a href="<?= site_url("items/qr_form/{$id}?modelno=" . urlencode($modelno) . "&modelname=" . urlencode($modelname) . "&category=" . urlencode($category)) ?>" 
               class="action-button qr-button">
                QR Form
            </a-->
            
            <!-- Sticker Print Button - Will be modified by JavaScript -->
            <a href="#" class="action-button print-button" id="stickerPrintBtn">
                Sticker Print
            </a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const stickerTypeSelect = document.getElementById('sticker_type');
            const stickerPrintBtn = document.getElementById('stickerPrintBtn');
            
            // Function to update the Sticker Print button URL based on selection
            function updatePrintButtonUrl() {
                const baseUrl = "<?= site_url() ?>";
                const id = "<?= $id ?>";
                const modelno = "<?= urlencode($modelno) ?>";
                const modelname = "<?= urlencode($modelname) ?>";
                const category = "<?= urlencode($category) ?>";
                
                if (stickerTypeSelect.value === "Display Label") {
                    stickerPrintBtn.href = `${baseUrl}/items/sticker_display/${id}?modelno=${modelno}&modelname=${modelname}&category=${category}`;
                } else {
                    stickerPrintBtn.href = `${baseUrl}/items/sticker_print/${id}?modelno=${modelno}&modelname=${modelname}&category=${category}`;
                }
            }
            
            // Update URL when dropdown changes
            stickerTypeSelect.addEventListener('change', updatePrintButtonUrl);
            
            // Initialize the button URL
            updatePrintButtonUrl();
        });
    </script>
</body>
</html>