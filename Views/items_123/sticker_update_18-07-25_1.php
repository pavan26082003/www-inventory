<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sticker Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to right, #e9f0ff, #ffffff);
            color: #333;
        }

        .main-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 1000px;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: #4b6bfb;
            padding: 30px;
            color: white;
            text-align: center;
            border-radius: 20px 20px 0 0;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
        }

        .content {
            padding: 30px;
        }

        .info-panel {
            background-color: #f7f9fc;
            border-left: 6px solid #4b6bfb;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }

        .info-panel h3 {
            margin-top: 0;
            font-size: 20px;
            color: #34495e;
        }

        .info-panel p {
            margin: 8px 0;
            font-size: 15px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 10px;
            display: block;
        }

        .form-group select {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 8px;
            background-color: #f9fcff;
        }

        .button-container {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .action-button {
            flex: 1 1 30%;
            text-align: center;
            text-decoration: none;
            padding: 15px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 12px;
            color: #fff;
            transition: 0.3s ease-in-out;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .action-button:hover {
            transform: scale(1.05);
        }

        .action-button.qr-button {
            background-color: #467bfb;
        }

        .action-button.print-button {
            background-color: #ff9800;
        }

        .action-button:not(.qr-button):not(.print-button) {
            background-color: #28a745;
        }

        @media (max-width: 768px) {
            .button-container {
                flex-direction: column;
            }

            .action-button {
                flex: 1 1 100%;
            }
        }
    </style>
</head>
<body>
<div class="main-wrapper">
    <div class="container">
        <div class="header">
            <h1>Sticker Management</h1>
        </div>
        <div class="content">
            <div class="info-panel">
                <h3>Product Information</h3>
                <p><strong>Model Name:</strong> <?= htmlspecialchars($modelname) ?></p>
                <p><strong>Model No:</strong> <?= htmlspecialchars($modelno) ?></p>
                <p><strong>Product Name:</strong> <?= htmlspecialchars($category) ?></p>
            </div>

            <div class="form-group">
                <label for="sticker_type">Sticker Type:</label>
                <select id="sticker_type" name="sticker_type">
                    <option value="Sticker">Sticker</option>
                    <option value="Display Label">Display Label</option>
                </select>
            </div>

            <div class="button-container">
                <a href="<?= site_url("items/sticker_form/{$id}?modelno=" . urlencode($modelno) . "&modelname=" . urlencode($modelname) . "&category=" . urlencode($category)) ?>" class="action-button">
                    Sticker Form
                </a>

                <a href="<?= site_url("items/qr_form/{$id}?modelno=" . urlencode($modelno) . "&modelname=" . urlencode($modelname) . "&category=" . urlencode($category)) ?>" class="action-button qr-button">
                    QR Form
                </a>

                <a href="#" class="action-button print-button" id="stickerPrintBtn">
                    Sticker Print
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const stickerTypeSelect = document.getElementById('sticker_type');
        const stickerPrintBtn = document.getElementById('stickerPrintBtn');

        function updatePrintButtonUrl() {
            const baseUrl = "<?= site_url() ?>";
            const id = "<?= $id ?>";
            const modelno = "<?= urlencode($modelno) ?>";
            const modelname = "<?= urlencode($modelname) ?>";
            const category = "<?= urlencode($category) ?>";

            stickerPrintBtn.href = stickerTypeSelect.value === "Display Label"
                ? `${baseUrl}/items/sticker_display/${id}?modelno=${modelno}&modelname=${modelname}&category=${category}`
                : `${baseUrl}/items/sticker_print/${id}?modelno=${modelno}&modelname=${modelname}&category=${category}`;
        }

        stickerTypeSelect.addEventListener('change', updatePrintButtonUrl);
        updatePrintButtonUrl();
    });
</script>
</body>
</html>
