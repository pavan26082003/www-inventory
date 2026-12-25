<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Specifications</title>
    <style>
        /* Global reset and body styling */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        /* Center the form in the middle of the page */
        .form-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 400px;
        }

        /* Make the form elements larger */
        .form-group {
            margin-bottom: 20px;
        }

        .form-check {
            font-size: 18px;
        }

        .form-check-label {
            font-size: 18px;
        }

        label {
            font-size: 20px;
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
        }

        input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-right: 10px;
        }

        .form-control {
            font-size: 18px;
            padding: 10px;
            width: 100%;
            border: 2px solid #ccc;
            border-radius: 4px;
        }

        .form-control:focus {
            border-color: #4caf50;
            outline: none;
        }

        /* Error message styling */
        span {
            color: red;
            font-size: 16px;
        }

        /* Submit button styling */
        input[type="submit"] {
            background-color: green;
            color: white;
            font-size: 18px;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
        }

        input[type="submit"]:hover {
            background-color: #45a049;
        }

        /* Optional: For smoother transitions on hover */
        input[type="submit"], .form-control {
            transition: all 0.3s ease;
        }

        /* Responsive Design */
        @media (max-width: 600px) {
            .form-container {
                width: 100%;
                padding: 20px;
            }

            label, .form-check-label {
                font-size: 16px;
            }

            input[type="submit"] {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="form-container">
        <?php echo form_open_multipart(get_uri("items/specificationsapi"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>" />
        <input type="hidden" name="modelno" id="modelno" value="<?php echo $modelno; ?>" />
        
        <!-- Guarantee Card Section -->
        <div class="form-group">
            <span id="guarantee_carderror"></span>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="guarantee_card" name="guarantee_card" value="enable">
                <label class="form-check-label" for="guarantee_card">Guarantee Card</label>
            </div>
            <div id="file_upload_container" style="display: none;">
                <label for="guarantee_card_file">Upload Guarantee Card Documentation:</label>
                <input type="file" class="form-control" id="guarantee_card_file" name="guarantee_card_file">
            </div>
        </div>

        <!-- Video Upload Section -->
        <div class="form-group">
            <span id="specific_viderror"></span>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="specific_vid" name="specific_vid" value="enable">
                <label class="form-check-label" for="specific_vid">Video</label>
            </div>
            <div id="vid_upload_container" style="display: none;">
                <label for="specific_vid_file">Upload Video:</label>
                <input type="file" class="form-control" id="specific_vid_file" name="specific_vid_file">
            </div>
        </div>

        <!-- Auto Test Section -->
        <div class="form-group">
            <span id="producterror"></span>
            <input type="hidden" name="auto_test" value="disable">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="auto_test" name="auto_test" value="enable">
                <label class="form-check-label" for="auto_test">Auto Test</label>
            </div>
        </div>

        <!-- Submit Button -->
        <input type="submit" value="Upload" name="submit">
        <?php echo form_close(); ?>
    </div>

    <!-- JavaScript for toggling file inputs based on checkbox state -->
    <script>
        const guaranteeCardCheckbox = document.getElementById('guarantee_card');
        const fileUploadContainer = document.getElementById('file_upload_container');
        guaranteeCardCheckbox.addEventListener('change', function() {
            if (guaranteeCardCheckbox.checked) {
                fileUploadContainer.style.display = 'block';
            } else {
                fileUploadContainer.style.display = 'none';
            }
        });

        const specificVidCheckbox = document.getElementById('specific_vid');
        const vidUploadContainer = document.getElementById('vid_upload_container');
        specificVidCheckbox.addEventListener('change', function() {
            if (specificVidCheckbox.checked) {
                vidUploadContainer.style.display = 'block';
            } else {
                vidUploadContainer.style.display = 'none';
            }
        });
    </script>
</body>
</html>