<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
            margin: 0;
        }

        h2 {
            font-size: 30px;
            margin-bottom: 20px;
            color: #333;
        }

        input[type="text"] {
            width: 80px;
            height: 30px;
            padding: 5px;
            border: 1.5px solid black;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .input-row {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 10px;
        }

        label {
            font-size: 16px;
            margin-top: 10px;
            cursor: pointer;
            display: inline-block;
        }

        .show-more-checkbox {
            margin-right: 10px;
        }

        .cmd-container, .resp-container {
            display: flex;
            flex-wrap: nowrap;  
            gap: 30px;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #ffffff;
            border-radius: 8px;
            /*box-shadow: 2px 5px rgba(0, 0, 0, 0.1);*/
            overflow-x: auto; 
            border: 1px solid black;   
        }

        .cmd-section, .resp-section {
            flex: 1;
            min-width: 200px;  
        }

        .cmd-section p, .resp-section p {
            font-size: 24px;
            margin-bottom: 10px;
            color: #333;
        }

        .cmd-section, .resp-section {
            margin-bottom: 20px;
        }

        input[type="checkbox"] {
            margin-right: 8px;
        }

        hr {
            border: 0;
            border-top: 4px solid #ccc;
            margin-top: 40px;
            margin-bottom: 40px;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: black;
            border: 2px solid black;
        }

        form {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .error-message {
            color: red;
            font-size: 14px;
            margin-top: 10px;
        }
        #rbyte {
            margin-top: 10px;
        }

        input[type="submit"] {
            background-color: green;
            color: white;
            font-size: 18px;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 20%;
        }

        input[type="submit"]:hover {
            background-color: #45a049;
        }

        .close-btn {
            font-size: 15px;
            color: black;
            padding:5px;
            cursor: pointer;  
            background: none; 
            border: 2px solid black; 
        }
        .close-btn:hover {
            font-size: 15px;
            color: red;
            padding:5px;
            cursor: pointer;  
            background: none; 
            border: 2px solid red; 
        }

        .hidden {
            display: none;
        }
        .disabled {
    opacity: 0.7;              
    pointer-events: none;      
}

.disabled .close-btn {
    opacity: 1;                
    pointer-events: all;      
}

.disabled .close-btn:hover {
            font-size: 15px;
            color: darkgreen;
            padding:5px;
            cursor: pointer;  
            background: none; 
            border: 2px solid darkgreen; 
        }

.disabled .cmd-section, .disabled .resp-section {
    pointer-events: none;      
}
.disabled {
    opacity: 0.4;
    pointer-events: none;  
}
 
.disabled input,
.disabled select,
.disabled textarea {
    background-color: #f4f4f4;
    cursor: not-allowed;
}
 
.toggle-disable {
    font-size: 15px;
            color: black;
            padding:5px;
            cursor: pointer;  
            background: none; 
            border: 2px solid black; 
}
 
button.toggle-disable:disabled {
    cursor: not-allowed;
    background-color: #ddd;
}
button.toggle-disable:disabled {
    cursor: not-allowed;
    background-color: #ddd;
}
    </style>
</head>
<body>
<!--?php print_r($parameters); ?-->
    <?php echo form_open_multipart(get_uri("items/specificationsapi"), array("id" => "file-form2", "class" => "general-form", "role" => "form")); ?>
    <input type="hidden" name="id" value="<?php echo $id; ?>" />
    <input type="hidden" name="modelno" id="modelno" value="<?php echo $modelno; ?>" />
    <?php 
    foreach ($parameters as $sectionName => $sectionData) {
        $cmd_defaults = $sectionData['cmd'];
        $resp_defaults = $sectionData['resp'];

        $displaySection = false; 
        foreach ($cmd_defaults as $cmd) {
            if (isset($cmd['cmd_uidescriptioninout']) && $cmd['cmd_uidescriptioninout'] === 'Read/Write') {
                $displaySection = true;
                break; 
            }
        } 
        if ($displaySection) {

    ?>
     <?php if($cmd['cmd_framesize']){
    // echo $sectionName." am not coming why?";
     }else{
      ?>
   <?php if($sectionName == "Name" || $sectionName == "name" || $sectionName == "NAME"): ?>

    <?php else: ?>
    <h2><?php echo htmlspecialchars($sectionName); ?></h2>
    <input type="hidden" name="parameters[<?php echo $sectionName; ?>]" value="<?php echo htmlspecialchars($sectionName); ?>">

    <button type="button" class="toggle-disable" data-section="<?php echo $sectionName; ?>">Disable</button>

    <h3><?php echo "Command"; ?></h3>

    <div class="cmd-container" id="cmd-container-<?php echo $sectionName; ?>">
    <?php  
      $timeInputDisplayed = false;
    foreach ($cmd_defaults as $index => $cmd) { 
        $cmd_datatype = $cmd['cmd_datatype'] ?? null;
        $cmd_numberOfbyte = $cmd['cmd_numberOfbyte'] ?? null;
        $cmd_startbytePosition = $cmd['cmd_startbyteposition'] ?? null;
        $cmd_min = $cmd['cmd_min'] ?? '';
        $cmd_max = $cmd['cmd_max'] ?? ''; 
        $cmd_uitype = $cmd['cmd_uitype'] ?? ''; 
        $cmd_uidescriptioninout = $cmd['cmd_uidescriptioninout'] ?? ''; 
                     
                    if ($cmd_uidescriptioninout !== 'Read/Write') {
                        continue;
                    }
    ?>
    <div class="cmd-section" id="cmd-section-<?php echo $sectionName; ?>-<?php echo $index; ?>"> 
    <button type="button" class="close-btn" onclick="toggleDisable('cmd-section-<?php echo $sectionName; ?>-<?php echo $index; ?>')">Disable</button>
       
        <h3><?php echo htmlspecialchars($cmd['cmd_default']); ?></h3>

        <div class="input-row">
            <div class="byte-position">Byte Position: <?php echo htmlspecialchars($cmd_startbytePosition); ?></div>
            <div class="min-max-values"> 
                <span>Min: <?php echo ($cmd_min !== '' || $cmd_min === 0) ? $cmd_min : ''; ?></span> 
                <span>Max: <?php echo ($cmd_max !== '' || $cmd_max === 0) ? $cmd_max : ''; ?></span>
            </div>
            <input hidden type="text" placeholder="Input 1" value="<?php echo htmlspecialchars($cmd_startbytePosition); ?>" readonly>
            
            <!-- Input field for value -->
            <input type="text" name="cmd_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                placeholder="Value" class="cmd-value-input" 
                data-min="<?php echo ($cmd_min !== '' || $cmd_min === 0) ? $cmd_min : ''; ?>" 
                data-max="<?php echo ($cmd_max !== '' || $cmd_max === 0) ? $cmd_max : ''; ?>"
                data-uitype="<?php echo htmlspecialchars($cmd_uitype); ?>" />

            
            <?php 
            if (!$timeInputDisplayed) { 
                echo '<input type="text" name="cmd_time[' . htmlspecialchars($sectionName) . ']" placeholder="Time(Sec)">';
                $timeInputDisplayed = true;  
            }
            ?>
        </div> 
        
        <input type="hidden" name="cmd_default[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($cmd['cmd_default']); ?>">
        <input type="hidden" name="cmd_startbyte[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($cmd_startbytePosition); ?>">
        <input type="hidden" name="cmd_min[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($cmd_min); ?>">
        <input type="hidden" name="cmd_max[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($cmd_max); ?>">
        <input type="hidden" name="cmd_param_names[<?php echo $sectionName; ?>]" value="<?php echo htmlspecialchars($sectionName); ?>">
        <input type="hidden" name="cmd_datatype[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($cmd_datatype); ?>">
        <input type="hidden" name="cmd_numberOfbyte[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($cmd_numberOfbyte); ?>">
    </div>
    <?php
    }
    ?>
    </div>

    <h3><?php echo "Response"; ?></h3>
    <div class="resp-container" id="resp-container-<?php echo $sectionName; ?>">
        <?php 
        if (!empty($resp_defaults)) {
            foreach ($resp_defaults as $index => $resp) { 
                $resp_dataType = $resp['resp_dataType'] ?? null;
                $resp_numberOfByte = $resp['resp_numberOfByte'] ?? null;
                $resp_startBytePosition = $resp['resp_startbyteposition'] ?? null;
                $resp_min = $resp['resp_min'] ?? '';
                $resp_max = $resp['resp_max'] ?? '';
                $resp_uiType = $resp['resp_uiType'] ?? '';
        ?>
            <div class="resp-section" id="resp-section-<?php echo $sectionName; ?>-<?php echo $index; ?>">
            <button type="button" class="close-btn" onclick="toggleDisable('resp-section-<?php echo $sectionName; ?>-<?php echo $index; ?>')">Disable</button>
                <h3><?php echo htmlspecialchars($resp['resp_default']); ?></h3>

                <div class="input-row">
                <div class="byte-position">Byte Position: <?php echo htmlspecialchars($resp_startBytePosition); ?></div>
                <input hidden type="text" placeholder="Input 1" value="<?php echo htmlspecialchars($resp_startBytePosition); ?>" readonly> 
                <div class="min-max-values">
                    <span>Min: <?php echo ($resp_min !== '' || $resp_min === 0) ? $resp_min : ''; ?></span>
                    <span>Max: <?php echo ($resp_max !== '' || $resp_max === 0) ? $resp_max : ''; ?></span> 
                </div>  

                <!-- Min Value Input -->
                <input type="text" name="resp_min_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                    placeholder="Min value" class="resp-min-value-input"
                    data-min="<?php echo ($resp_min !== '' || $resp_min === 0) ? $resp_min : ''; ?>"
                    data-max="<?php echo ($resp_max !== '' || $resp_max === 0) ? $resp_max : ''; ?>"
                    data-uitype="<?php echo htmlspecialchars($resp_uiType); ?>" />

                <!-- Max Value Input -->
                <input type="text" name="resp_max_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]" 
                    placeholder="Max value" class="resp-max-value-input"
                    data-min="<?php echo ($resp_min !== '' || $resp_min === 0) ? $resp_min : ''; ?>"
                    data-max="<?php echo ($resp_max !== '' || $resp_max === 0) ? $resp_max : ''; ?>"
                    data-uitype="<?php echo htmlspecialchars($resp_uiType); ?>" />

                    <input type="hidden" name="resp_default[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($resp['resp_default']); ?>">
                    <input type="hidden" name="resp_startbyte[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($resp_startBytePosition); ?>">
                    <input type="hidden" name="resp_param_names[<?php echo $sectionName; ?>]" value="<?php echo htmlspecialchars($sectionName); ?>">
                    <input type="hidden" name="resp_dataType[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($resp_dataType); ?>">
                    <input type="hidden" name="resp_numberOfByte[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($resp_numberOfByte); ?>">
                </div>

            </div>
        <?php
            }
        }
        ?>
    </div>

    <hr>
    <?php endif; ?> 
     <?php 
     } 
      ?>
    <?php
    }
}
    ?>

    <input type="submit" value="Submit" name="submit">
    
    <?php echo form_close(); ?>

    </form>  

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const inputs = document.querySelectorAll('.cmd-value-input');
        
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                const min = parseFloat(input.getAttribute('data-min'));
                const max = parseFloat(input.getAttribute('data-max'));
                const value = parseFloat(input.value);
                const uiType = input.getAttribute('data-uitype');
                 
                if (uiType === 'Toggle Switch') { 
                    if (value !== min && value !== max) {
                        input.style.borderColor = "red";
                        input.style.color = "red";
                    } else {
                        input.style.borderColor = "";
                        input.style.color = "";
                    }
                } else { 
                    if (!isNaN(value)) {
                        if (value < min || value > max) {
                            input.style.borderColor = "red";
                            input.style.color = "red";
                        } else {
                            input.style.borderColor = "";
                            input.style.color = "";
                        }
                    } else { 
                        input.style.borderColor = "red";
                        input.style.color = "red";
                    }
                }
            });
        });
    });
    </script>

<script>
document.addEventListener("DOMContentLoaded", function() { 
    const minInputs = document.querySelectorAll('.resp-min-value-input');
    const maxInputs = document.querySelectorAll('.resp-max-value-input');

    function validateInput(input) {
        const min = parseFloat(input.getAttribute('data-min'));
        const max = parseFloat(input.getAttribute('data-max'));
        const value = parseFloat(input.value);
        const uiType = input.getAttribute('data-uitype');
         
        if (uiType === 'Toggle Switch') {
            if (input.classList.contains('resp-min-value-input')) { 
                if (value !== min) {
                    input.style.borderColor = "red";
                    input.style.color = "red";
                } else {
                    input.style.borderColor = "";
                    input.style.color = "";
                }
            } else if (input.classList.contains('resp-max-value-input')) { 
                if (value !== max) {
                    input.style.borderColor = "red";
                    input.style.color = "red";
                } else {
                    input.style.borderColor = "";
                    input.style.color = "";
                }
            }
        } else { 
            if (!isNaN(value)) {
                if (value < min || value > max) {
                    input.style.borderColor = "red";
                    input.style.color = "red";
                } else {
                    input.style.borderColor = "";
                    input.style.color = "";
                }
            } else { 
                input.style.borderColor = "red";
                input.style.color = "red";
            }
        }
    }

    minInputs.forEach(input => {
        input.addEventListener('input', function() {
            validateInput(input);
        });
    });

    maxInputs.forEach(input => {
        input.addEventListener('input', function() {
            validateInput(input);
        });
    });
});
</script>
    <script>
     document.addEventListener('DOMContentLoaded', function() { 
    function toggleDisable(sectionName) {
        const cmdContainer = document.getElementById('cmd-container-' + sectionName);
        const respContainer = document.getElementById('resp-container-' + sectionName);
        const toggleButton = document.querySelector('.toggle-disable[data-section="' + sectionName + '"]');

        const inputs = cmdContainer.querySelectorAll('input, select, textarea');
        const respInputs = respContainer.querySelectorAll('input, select, textarea');
 
        let isDisabled = toggleButton.textContent === 'Enable';
        toggleButton.textContent = isDisabled ? 'Disable' : 'Enable';
 
        if (isDisabled) {
            cmdContainer.classList.remove('disabled');
            respContainer.classList.remove('disabled');
        } else {
            cmdContainer.classList.add('disabled');
            respContainer.classList.add('disabled');
        } 
        inputs.forEach(input => {
            input.disabled = !isDisabled;
            if (!isDisabled) input.value = '';  
        });

        respInputs.forEach(input => {
            input.disabled = !isDisabled;
            if (!isDisabled) input.value = '';  
        });
    } 
    const toggleButtons = document.querySelectorAll('.toggle-disable');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const sectionName = button.getAttribute('data-section');
            toggleDisable(sectionName);
        });
    });
});
    </script>
<script>
    function toggleDisable(sectionId) {
        var section = document.getElementById(sectionId);
        var button = section.querySelector('.close-btn');
        var inputs = section.querySelectorAll('input');
        
        if (section.classList.contains('disabled')) {
            section.classList.remove('disabled');
            button.innerHTML = 'Disable';

            inputs.forEach(function(input) {
                if (input.hasAttribute('readonly')) {
                    return;
                }
                input.disabled = false; 
            });

            section.querySelectorAll('.empty-input').forEach(function(emptyInput) {
                emptyInput.remove();
            });

        } else {
            section.classList.add('disabled');
            button.innerHTML = 'Enable';

            inputs.forEach(function(input) {
                input.value = ''; 
                input.disabled = true;
            });

            inputs.forEach(function(input) {
                if (input.name) {
                    var emptyInput = document.createElement('input');
                    emptyInput.type = 'hidden';
                    emptyInput.name = input.name;
                    emptyInput.value = ''; 
                    emptyInput.classList.add('empty-input'); 
                    section.appendChild(emptyInput); 
                } 
            }); 
        }    
    }    
</script>  

</body>
</html>  
