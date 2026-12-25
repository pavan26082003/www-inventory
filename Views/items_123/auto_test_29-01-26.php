<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto Test</title>
    <style>
       /* =========================
   GLOBAL
========================= */
body {
    font-family: "Segoe UI", Arial, sans-serif;
    background: #eef2f6;
    padding: 25px;
    margin: 0;
    color: #1f2937;
}

/* =========================
   FORM CONTAINER
========================= */
form {
    max-width: 1100px;
    margin: auto;
    padding: 30px;
    background: #EBE5E4;
    border-radius: 14px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
}

/* =========================
   SECTION HEADINGS
========================= */
h1 {
    font-size: 26px;
    margin: 45px 0 20px;
    color: #DB1818;
    border-left: 6px solid #2563eb;
    padding-left: 14px;
}

h3 {
    font-size: 24px;
    margin: 15px 0;
    color: #1f2937;
}

/* =========================
   COMMAND / RESPONSE CONTAINERS
========================= */
.cmd-container,
.resp-container {
    display: flex;
    gap: 20px;
    padding: 15px;
    background-color: #ffffff;
    border-radius: 10px;
    border: 1px solid #d1d5db;

    /* 🔽 MAIN FIX */
    max-width: 700px;      /* 👈 white box width control */
   margin: 0 auto 20px;       /* left aligned */
}

/* =========================
   CMD / RESP BOXES
========================= */
.cmd-section,
.resp-section {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
   padding: 15px;
    margin-bottom: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    width: 100%; /* Outer box ki thaggattu auto ga adjust avthundhi */
    box-sizing: border-box; /* Padding valla size peragakunda chusthundhi */
}

/* =========================
   INPUT GROUP
========================= */
.input-row {
    display: flex;
    flex-direction: column;
    gap: 8px;
   
    color:#494949;
    margin-top: 8px;
}

/* =========================
   INPUT FIELDS
========================= */
input[type="text"] {
    width: 130px;
    padding: 8px 10px;
    border-radius: 6px;
    border: 1.5px solid #cbd5e1;
    font-size: 14px;
    transition: 0.2s ease;
}

input[type="text"]:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37,99,235,0.15);
}

/* =========================
   CHECKBOX
========================= */
input[type="checkbox"] {
    margin-right: 8px;
}

/* =========================
   BUTTONS
========================= */
.close-btn,
.toggle-disable {
    font-size: 14px;
    padding: 6px 14px;
    border-radius: 6px;
    background: #ffffff;
    border: 1.5px solid #374151;
    cursor: pointer;
    transition: 0.2s ease;
}

.close-btn:hover,
.toggle-disable:hover {
    background: #2563eb;
    color: #ffffff;
    border-color: #2563eb;
}

/* =========================
   DISABLED STATE
========================= */
.disabled {
    opacity: 0.45;
    background: #f1f5f9;
}

.disabled input,
.disabled textarea,
.disabled select {
    background: #e5e7eb;
    cursor: not-allowed;
}

.disabled .close-btn {
    opacity: 1;
    pointer-events: all;
}



/* =========================
   ERROR TEXT
========================= */
.error-message {
    color: #dc2626;
    font-size: 14px;
    margin-top: 6px;
}

/* =========================
   SUBMIT BUTTON
========================= */
input[type="submit"] {
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: #ffffff;
    font-size: 18px;
    padding: 14px 30px;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    margin-top: 30px;
}

input[type="submit"]:hover {
    background: linear-gradient(135deg, #16a34a, #15803d);
}

/* =========================
   RESPONSIVE
========================= */
@media (max-width: 768px) {
    .cmd-container,
    .resp-container {
        flex-direction: column;
    }

    input[type="submit"] {
        width: 100%;
    }
}

/* =========================
   CARD DESIGN FOR SECTIONS
========================= */
.parameter-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #d1d5db;
}

/* Headings inside cards */
.parameter-card h2 {
    margin-top: 0;
    font-size: 24px;
    border-left: 6px solid #2563eb;
    padding-left: 15px;
}
/* Card Layout side-by-side kosam */
.sections-flex-wrapper {
    display: flex;
    flex-wrap: nowrap;
    gap: 15px;
    align-items: stretch;
    margin-top: 15px;
    width: 100%;
}

/* Prathi container ki samanaina width */
.cmd-container, .resp-container, .error-container {
    flex: 1;
    min-width: 300px;
    background: #f9fafb;
    border: 1px dashed #cbd5e1;
    border-radius: 10px;
    padding: 15px;
    display: flex;
    flex-direction: column;
    margin: 0 !important; /* Overriding previous margins */
}

/* Titles inside boxes */
.box-header {
    background: #374151;
    color: #ffffff;
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 16px;
    margin-bottom: 15px;
    text-align: center;
}

.cmd-section, .resp-section, .error-section {
    width: 100% !important;
    margin-bottom: 10px;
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
        if(!isset($cmd['cmd_framesize']) || !$cmd['cmd_framesize']){
            if(!($sectionName == "Name" || $sectionName == "name" || $sectionName == "NAME")){
    ?>
    
    <div class="parameter-card">
        <h1><?php echo htmlspecialchars($sectionName); ?></h1>
        <input type="hidden" name="parameters[<?php echo $sectionName; ?>]" value="<?php echo htmlspecialchars($sectionName); ?>">
        <button type="button" class="toggle-disable" data-section="<?php echo $sectionName; ?>">Disable</button>

        <div class="sections-flex-wrapper">

            <div class="cmd-container" id="cmd-container-<?php echo $sectionName; ?>">
                <div class="box-header">Command</div>
                <?php  
                $timeInputDisplayed = false;
                foreach ($cmd_defaults as $index => $cmd) { 
                    if (($cmd['cmd_uidescriptioninout'] ?? '') !== 'Read/Write') continue;
                ?>
                    <div class="cmd-section" id="cmd-section-<?php echo $sectionName; ?>-<?php echo $index; ?>"> 
                        <button type="button" class="close-btn" onclick="toggleDisable('cmd-section-<?php echo $sectionName; ?>-<?php echo $index; ?>')">Disable</button>
                        <h3><?php echo htmlspecialchars($cmd['cmd_default']); ?></h3>
                       <div class="input-row">
    <div class="byte-position">
        Byte Position: <?php echo htmlspecialchars($cmd['cmd_startbyteposition'] ?? ''); ?><br>
        Min: <?php echo htmlspecialchars($cmd['cmd_min'] ?? ''); ?> Max: <?php echo htmlspecialchars($cmd['cmd_max'] ?? ''); ?>
    </div>
    
    <input type="text" name="cmd_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]" placeholder="Value" class="cmd-value-input" data-min="<?php echo $cmd['cmd_min'] ?? ''; ?>" data-max="<?php echo $cmd['cmd_max'] ?? ''; ?>" data-uitype="<?php echo $cmd['cmd_uitype'] ?? ''; ?>" />
    
    <?php if (!$timeInputDisplayed) { 
        echo '<input type="text" name="cmd_time[' . htmlspecialchars($sectionName) . ']" placeholder="Time(Sec)">';
        $timeInputDisplayed = true;
    } ?>
</div>
                        <input type="hidden" name="cmd_default[<?php echo $sectionName; ?>][<?php echo $index; ?>]" value="<?php echo htmlspecialchars($cmd['cmd_default']); ?>">
                    </div>
                <?php } ?>
            </div>

          <div class="resp-container" id="resp-container-<?php echo $sectionName; ?>">
  <div class="box-header">Response</div>

<?php 
if (!empty($resp_defaults)) {
  foreach ($resp_defaults as $index => $resp) {

    $resp_dataType          = $resp['resp_dataType'] ?? '';
    $resp_numberOfByte      = $resp['resp_numberOfByte'] ?? '';
    $resp_startBytePosition = $resp['resp_startbyteposition'] ?? '';
    $resp_min               = $resp['resp_min'] ?? '';
    $resp_max               = $resp['resp_max'] ?? '';
    $resp_uiType            = $resp['resp_uiType'] ?? '';
?>
  <div class="resp-section" id="resp-section-<?php echo $sectionName; ?>-<?php echo $index; ?>">

    <button type="button" class="close-btn"
      onclick="toggleDisable('resp-section-<?php echo $sectionName; ?>-<?php echo $index; ?>')">
      Disable
    </button>

    <!-- Response Name -->
    <h3><?php echo htmlspecialchars($resp['resp_default']); ?></h3>

    <div class="input-row">

      <!-- Byte Position (display only – styling same) -->
      <div class="byte-position">
        Byte Position: <?php echo htmlspecialchars($resp_startBytePosition); ?>
      </div>

      <!-- Min / Max display -->
      <div class="min-max-values">
        <span>Min: <?php echo ($resp_min !== '' || $resp_min === 0) ? $resp_min : ''; ?></span>
        <span>Max: <?php echo ($resp_max !== '' || $resp_max === 0) ? $resp_max : ''; ?></span>
      </div>

      <!-- User Min Input -->
      <input
        type="text"
        name="resp_min_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]"
        placeholder="Min"
        class="resp-min-value-input"
        data-min="<?php echo $resp_min; ?>"
        data-max="<?php echo $resp_max; ?>"
        data-uitype="<?php echo htmlspecialchars($resp_uiType); ?>"
      />

      <!-- User Max Input -->
      <input
        type="text"
        name="resp_max_value[<?php echo $sectionName; ?>][<?php echo $index; ?>]"
        placeholder="Max"
        class="resp-max-value-input"
        data-min="<?php echo $resp_min; ?>"
        data-max="<?php echo $resp_max; ?>"
        data-uitype="<?php echo htmlspecialchars($resp_uiType); ?>"
      />

      <!-- 🔒 Hidden Fields (logic purpose only) -->
      <input type="hidden"
        name="resp_default[<?php echo $sectionName; ?>][<?php echo $index; ?>]"
        value="<?php echo htmlspecialchars($resp['resp_default']); ?>">

      <input type="hidden"
        name="resp_startbyte[<?php echo $sectionName; ?>][<?php echo $index; ?>]"
        value="<?php echo htmlspecialchars($resp_startBytePosition); ?>">

      <input type="hidden"
        name="resp_param_names[<?php echo $sectionName; ?>]"
        value="<?php echo htmlspecialchars($sectionName); ?>">

      <input type="hidden"
        name="resp_dataType[<?php echo $sectionName; ?>][<?php echo $index; ?>]"
        value="<?php echo htmlspecialchars($resp_dataType); ?>">

      <input type="hidden"
        name="resp_numberOfByte[<?php echo $sectionName; ?>][<?php echo $index; ?>]"
        value="<?php echo htmlspecialchars($resp_numberOfByte); ?>">

    </div>
  </div>
<?php 
  }
}
?>
</div>

            <div class="error-container" id="error-container-<?php echo $sectionName; ?>">
                <div class="box-header">Error</div>
                <div class="error-section">
                    
                </div>
            </div>

        </div> </div>

    <?php 
            }
        }
    }
}
?>
<input type="submit" value="Submit" name="submit">
<?php echo form_close(); ?>

    </form>  


    <script>
    // 🔹 STEP 2: PHP → JS conversion
    const serverParameters = <?php echo json_encode($parameters, JSON_PRETTY_PRINT); ?>;
</script>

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
        const errorContainer = document.getElementById('error-container-' + sectionName); // Fixed name
        const toggleButton = document.querySelector('.toggle-disable[data-section="' + sectionName + '"]');

        const inputs = cmdContainer.querySelectorAll('input, select, textarea');
        const respInputs = respContainer.querySelectorAll('input, select, textarea');
        const errorInputs = errorContainer.querySelectorAll('input, select, textarea'); // Added for error
 
        let isDisabled = toggleButton.textContent === 'Enable';
        toggleButton.textContent = isDisabled ? 'Disable' : 'Enable';
 
        if (isDisabled) {
            cmdContainer.classList.remove('disabled');
            respContainer.classList.remove('disabled');
            errorContainer.classList.remove('disabled');
        } else {
            cmdContainer.classList.add('disabled');
            respContainer.classList.add('disabled');
            errorContainer.classList.add('disabled');
        } 

        // Apply to Command inputs
        inputs.forEach(input => {
            input.disabled = !isDisabled;
            if (!isDisabled) input.value = '';  
        });

        // Apply to Response inputs
        respInputs.forEach(input => {
            input.disabled = !isDisabled;
            if (!isDisabled) input.value = '';  
        });

        // Apply to Error inputs (if any)
        errorInputs.forEach(input => {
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

<script>
    // 🔥 STEP 3: Print BOTH values in console

    console.log("✅ FULL SERVER PARAMETERS:", serverParameters);

    // Loop through sections
    Object.keys(serverParameters).forEach(sectionName => {

        console.log("🔹 SECTION NAME:", sectionName);

        // 1️⃣ Command values
        console.log(
            "👉 COMMAND VALUES:",
            serverParameters[sectionName].cmd
        );

        // 2️⃣ Response values
        console.log(
            "👉 RESPONSE VALUES:",
            serverParameters[sectionName].resp
        );

    });


</script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    console.log("✅ FULL SERVER PARAMETERS:", serverParameters);

    Object.keys(serverParameters).forEach(sectionName => {

        const sectionData = serverParameters[sectionName];

        const hasCommand  = Array.isArray(sectionData.cmd)  && sectionData.cmd.length > 0;
        const hasResponse = Array.isArray(sectionData.resp) && sectionData.resp.length > 0;
        const hasError    = Array.isArray(sectionData.error) && sectionData.error.length > 0;

        console.log("🔹 SECTION:", sectionName, {
            hasCommand,
            hasResponse,
            hasError
        });

        const cmdId   = `cmd-container-${sectionName}`;
        const respId  = `resp-container-${sectionName}`;
        const errorId = `error-container-${sectionName}`;

        setBoxState(cmdId, hasCommand);
        setBoxState(respId, hasResponse);
        setBoxState(errorId, hasError);
    });

});
</script>
<script>
function setBoxState(containerId, hasData) {
    const box = document.getElementById(containerId);
    if (!box) return;

    const inputs = box.querySelectorAll('input, select, textarea, button');

    if (hasData) {
        // ✅ Server nunchi values UNNAYI → ENABLE
        box.style.display = 'flex';
        box.classList.remove('disabled');
        inputs.forEach(el => el.disabled = false);

    } else {
        // ❌ Server nunchi values LEVU → DISABLE
        box.style.display = 'flex';
        box.classList.add('disabled');
        inputs.forEach(el => el.disabled = true);
    }
}
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("file-form2");

    form.addEventListener("submit", function (e) {

        console.clear();
        console.log("🚀 FORM SUBMITTED — SENT DATA BELOW 👇");

        const formData = new FormData(form);

        const submittedData = {};

        for (let [key, value] of formData.entries()) {

            // Same name multiple times handle
            if (submittedData[key]) {
                if (Array.isArray(submittedData[key])) {
                    submittedData[key].push(value);
                } else {
                    submittedData[key] = [submittedData[key], value];
                }
            } else {
                submittedData[key] = value;
            }
        }

        console.log("✅ FINAL SUBMITTED DATA:", submittedData);

        // OPTIONAL (line by line view)
        console.log("📌 KEY → VALUE LIST");
        for (let [key, value] of formData.entries()) {
            console.log(key, "=>", value);
        }

        // ❗IMPORTANT
        // form normally submit avvali kabatti preventDefault vadatledu
        // e.preventDefault(); ❌
    });

});
</script>


</body>
</html>  
