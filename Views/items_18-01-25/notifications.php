<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification Form</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
        }

        h3 {
           
            padding: 10px;
            margin: 0;
            font-size: 1.2em;
            position: relative;
        }

        .general-form {
            max-width: 900px;
            margin: 30px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .general-form div {
            margin-bottom: 15px;
        }

        .general-form label {
            display: block;
            font-size: 1em;
            margin-bottom: 5px;
            color: #333;
        }

        .general-form input[type="text"], .general-form input[type="submit"], .general-form button {
            padding: 10px;
            font-size: 1em;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 100%;
            box-sizing: border-box;
        }
 
        .general-form input[type="text"] {
            background-color: transparent;
        }
 
        .general-form h3 button {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.8em;
            padding: 4px 8px;
            border-radius: 5px;
            /*background-color: #ff6347;*/
            background-color: #28a745;
            color: white;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s;
            width: auto;  
        }

        .general-form h3 button:hover {
            background-color: #e55347;
        }

        .general-form div.inline-inputs {
    display: flex; 
    gap: 40px;
}

.general-form div.inline-inputs input:nth-child(1),
.general-form div.inline-inputs input:nth-child(2) {
    flex: 1;  
}

.general-form div.inline-inputs input:nth-child(3) {
    flex: 2;  
}

        .general-form input[type="submit"] {
            background-color: #28a745;
            color: white;
            cursor: pointer;
            width: 300px;
            margin-top: 20px;
        }

        .general-form input[type="submit"]:hover {
            background-color: #218838;
        }

        button {
            background-color: #ff6347;
            color: white;
            font-size: 1em;
            border: none;
            padding: 6px 12px;
            cursor: pointer;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: #e55347;
        }

        .general-form h3 button {
            margin-left: 10px;
        }
        .disabled-opacity {
    opacity: 0.3; 
    pointer-events: none;  
}
    </style>

    <script>
       function toggleSection(sectionName, index, type, button) {
    var isDisabled = document.getElementById(type + '_min_' + sectionName + index).disabled;
     
    var minInput = document.getElementById(type + '_min_' + sectionName + index);
    var maxInput = document.getElementById(type + '_max_' + sectionName + index);
    var dataInput = document.getElementById(type + '_data_' + sectionName + index);
     
    minInput.disabled = !isDisabled;
    maxInput.disabled = !isDisabled;
    dataInput.disabled = !isDisabled;
 
    if (isDisabled) {
        minInput.classList.remove('disabled-opacity');
        maxInput.classList.remove('disabled-opacity');
        dataInput.classList.remove('disabled-opacity');
         
        minInput.value = '';
        maxInput.value = '';
        dataInput.value = '';
        button.textContent = 'Disable';
    } else {
        minInput.classList.add('disabled-opacity');
        maxInput.classList.add('disabled-opacity');
        dataInput.classList.add('disabled-opacity');
         
        minInput.value = '';
        maxInput.value = '';
        dataInput.value = '';
        button.textContent = 'Enable';
    }
     
    document.querySelector('input[name="' + type + '_default[' + sectionName + '][' + index + ']"]').value = '';
}
    </script>
</head>
<body>
    <?php echo form_open_multipart(get_uri("items/notificationsapi"), array("id" => "file-form2", "class" => "general-form", "role" => "form")); ?>
    <input type="hidden" name="id" value="<?php echo $id; ?>" />
    <input type="hidden" name="modelno" id="modelno" value="<?php echo $modelno; ?>" />

    <?php  
    $processedNames = array();

    foreach ($parameters as $sectionName => $sectionData) {
        $cmd_defaults = $sectionData['cmd'];
        $resp_defaults = $sectionData['resp'];
 
        foreach ($cmd_defaults as $index => $cmd) { 
            $cmd_name = strtolower($cmd['cmd_default']); 
            if (in_array($cmd_name, $processedNames)) {
                continue;
            } 
            $processedNames[] = $cmd_name;
        ?>
        <div>
            <h3>
                <?php echo htmlspecialchars($cmd['cmd_default']); ?> 
                <button type="button" onclick="toggleSection('<?php echo $sectionName; ?>', <?php echo $index; ?>, 'cmd', this)">Disable</button>
            </h3>
 
            <input type="hidden" name="cmd_default[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($cmd['cmd_default']); ?>" />
 
            <div class="inline-inputs">
                <div>
                    <label for="cmd_min_<?php echo $sectionName . $index; ?>"> </label>
                    <input type="text" id="cmd_min_<?php echo $sectionName . $index; ?>" name="cmd_min_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                        placeholder="Min value" maxlength="50" class="cmd-value-input" />
                </div>

                <div>
                    <label for="cmd_max_<?php echo $sectionName . $index; ?>"> </label>
                    <input type="text" id="cmd_max_<?php echo $sectionName . $index; ?>" name="cmd_max_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                        placeholder="Max value" maxlength="50" class="cmd-value-input" />
                </div>

                <div>
                    <label for="cmd_data_<?php echo $sectionName . $index; ?>"> </label>
                    <input type="text" id="cmd_data_<?php echo $sectionName . $index; ?>" name="cmd_data[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                        placeholder="Notification Message" maxlength="50" class="cmd-value-input" />
                </div>
            </div>
        </div>
        <?php 
        }
 
        if (!empty($resp_defaults)) {
            foreach ($resp_defaults as $index => $resp) { 
                $resp_name = strtolower($resp['resp_default']); 
                if (in_array($resp_name, $processedNames)) {
                    continue;
                } 
                $processedNames[] = $resp_name;
        ?>
        <div>
            <h3>
                <?php echo htmlspecialchars($resp['resp_default']); ?> 
                <button type="button" onclick="toggleSection('<?php echo $sectionName; ?>', <?php echo $index; ?>, 'resp', this)">Disable</button>
            </h3>
 
            <input type="hidden" name="resp_default[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($resp['resp_default']); ?>" />
 
            <div class="inline-inputs">
                <div>
                    <label for="resp_min_<?php echo $sectionName . $index; ?>"></label>
                    <input type="text" id="resp_min_<?php echo $sectionName . $index; ?>" name="resp_min_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                        placeholder="Min value" maxlength="50" class="resp-value-input" />
                </div>

                <div>
                    <label for="resp_max_<?php echo $sectionName . $index; ?>"></label>
                    <input type="text" id="resp_max_<?php echo $sectionName . $index; ?>" name="resp_max_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                        placeholder="Max value" maxlength="50" class="resp-value-input" />
                </div>

                <div>
                    <label for="resp_data_<?php echo $sectionName . $index; ?>"></label>
                    <input type="text" id="resp_data_<?php echo $sectionName . $index; ?>" name="resp_data[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                        placeholder="Notification Message" maxlength="50" class="resp-value-input" />
                </div>
            </div>
        </div>
        <?php 
            }
        }
    }
    ?>

    <input type="submit" value="Submit" />
    </form>
</body>
</html>
