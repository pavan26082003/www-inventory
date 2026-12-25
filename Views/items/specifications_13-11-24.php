<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Specifications</title>
    <style> 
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
 
        .form-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 800px;
        }
 
        .form-group {
            margin-bottom: 20px;
        }

        .form-check {
    font-size: 18px;
    display: flex;
    align-items: center; 
}

.form-check-input {
    margin-right: 10px; 
    width: 20px;
    height: 20px;
}

.form-check-label {
    font-size: 18px;
    margin: 0;
}

#auto_test_params_list .form-check-label {
    font-size: 14px;  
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
 
        span {
            color: red;
            font-size: 16px;
        }
 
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
 
        input[type="submit"], .form-control {
            transition: all 0.3s ease;
        }
 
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
 
        <div class="form-group">
            <span id="producterror"></span>
            <input type="hidden" name="auto_test" value="disable">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="auto_test" name="auto_test" value="enable">
                <label class="form-check-label" for="auto_test">Auto Test</label>
            </div>
            <div id="auto_test_params_container" style="display: none;">
                <h5>Select Parameters for Auto Test:</h5>
                <div id="auto_test_params_list" style="max-height: 300px; overflow-y: auto; padding: 10px; border: 1px solid #ccc;"></div>
            </div>
        </div>
 
        <input type="hidden" id="auto_test_params" name="auto_test_params" value="">
 
        <input type="submit" value="Upload" name="submit">
        <?php echo form_close(); ?>
    </div>
 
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
 
        const params = <?php echo json_encode($params); ?>;

        const autoTestCheckbox = document.getElementById('auto_test');
        const autoTestParamsContainer = document.getElementById('auto_test_params_container');
        const autoTestParamsList = document.getElementById('auto_test_params_list');
        const autoTestParamsInput = document.getElementById('auto_test_params');  

        autoTestCheckbox.addEventListener('change', function() { 
            if (autoTestCheckbox.checked) {
                autoTestParamsContainer.style.display = 'block';
                autoTestParamsList.innerHTML = ''; 
                params.forEach(function(param, index) {
                    const container = document.createElement('div');
                    container.classList.add('form-check');

                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.classList.add('form-check-input');
                    checkbox.id = 'param_' + index;  
                    checkbox.name = 'auto_test_params[]';  
                    checkbox.value = param;  

                    const label = document.createElement('label');
                    label.classList.add('form-check-label');
                    label.setAttribute('for', checkbox.id);
                    label.textContent = param;  

                    container.appendChild(checkbox);
                    container.appendChild(label);

                    autoTestParamsList.appendChild(container);  
                });
            } else { 
                autoTestParamsContainer.style.display = 'none';
            }
        }); 
        document.getElementById('file-form').addEventListener('submit', function(event) {
            const selectedParams = [];
            document.querySelectorAll('#auto_test_params_list input:checked').forEach(function(checkbox) {
                selectedParams.push(checkbox.nextElementSibling.textContent.trim()); 
            }); 
            autoTestParamsInput.value = selectedParams.join(', ');
        });
    </script>
</body>
</html>