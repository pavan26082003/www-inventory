<?php
$models = [];
foreach ($pageNames as $page) {
    if (!in_array($page['model_name'], $models)) {
        $models[] = $page['model_name'];
    }
}

foreach ($nodeIds as $node_id) {
    if (!in_array($node_id['model_number'], $models)) {
        $models[] = $node_id['model_number'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Config</title>
 
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>

    <style>
body {
    font-family: Arial, sans-serif;
    /*background-color: #343A40;*/
    background-color: #fff;
    color: #333;
    margin: 0;
    padding: 0;
    margin: 50px;
}

.container {
    width: 70%;
    margin: 0 auto;
    padding: 20px;
    background-color: #f0f1ff;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    margin-top: 30px;
}

h1 {
    text-align: center;
    font-size: 2em;
    color: #4b6bfb;
    margin-bottom: 20px;
}

label {
    font-size: 1.1em;
    font-weight: bold;
    color: #555;
    margin-bottom: 5px;
    display: inline-block;
}

select, input[type="text"] {
    width: 100%;  
    padding: 10px;
    margin-bottom: 20px;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 1em;
    color: #333;
    background-color: #f0f1ff;
}

select:focus, input[type="text"]:focus {
    border-color: #4b6bfb;
    outline: none;
}

option {
    padding: 10px;
}

 
.row {
    display: flex;
    flex-wrap: wrap;  
    gap: 20px;
}

.row div {
    flex: 1;
    min-width: calc(50% - 10px);  
    box-sizing: border-box; 
}
 
#nodeSelect {
    width: 100%;
}
 
.form-section {
    margin-bottom: 25px;
}

input[type="submit"] {
    background-color: #005f75;
    color: white;
    font-size: 18px;
    padding: 12px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    width: 20%;
    margin-top:4%;
}

input[type="submit"]:hover {
    background-color: green;
}

.choices__inner {
    display: inline-block;
    vertical-align: top;
    width: 100%;
    background-color: #f0f1ff;
    padding: 7.5px 7.5px 3.75px;
    border: 2px solid #ddd;
    border-radius: 10px;
    font-size: 14px;
    min-height: 50px;
    overflow: hidden;
}

.choices__list--multiple .choices__item {
    display: inline-block;
    vertical-align: middle;
    border-radius: 20px;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 500;
    margin-right: 3.75px;
    margin-bottom: 3.75px;
    background-color: #005f75;
    border: 1px solid #004a5c;
    color: #fff;
    word-break: break-all;
    box-sizing: border-box; 
}

.choices__input {
    background-color: #f0f1ff;
}
 
select, input[type="text"] {
    width: 100%;
    padding: 10px;
    margin-bottom: 25px;
    border: 2px solid #ddd;
    border-radius: 5px;
}
#paramSelect {
    border: 1px solid #ccc;
    padding: 10px;
    max-height: 150px;
    overflow-y: auto;
    font-family: Arial, sans-serif;
}

#paramSelect ul {
    list-style-type: none;
    padding: 0;
    margin: 0;
}

#paramSelect li {
    padding: 5px 0;
    font-size: 14px;
    color: #333;
    border-bottom: 1px solid #ddd;
}

#paramSelect li:last-child {
    border-bottom: none;  
}
#configureSelect {
    padding: 10px;
    overflow-y: auto;
    width: 100%;
    background-color: #f1f0ff;
    max-height: 250px;
}
 #qrImage {
      width: 125px;
      height: 125px;
      display: none;  
    }
    #inputBox {
      display: none; 
    }
    #status, #operationsLog, #popupOverlay, h1 {
    display: none; /* Hide product config section initially */
     #operationsLog {
            margin-top: 20px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            max-height: 200px;
            overflow-y: auto;
        }
        .log-entry {
            padding: 5px;
            margin: 3px 0;
            font-family: monospace;
        }
        .success { color: #2ecc71; }
        .error { color: #e74c3c; }
}
    </style>
<!--?php print_r($params); ?-->
    <script>
    
    var selectedPage = "";   
var previousModel = "";

 function updatePageDropdown() {
    var modelSelect = document.getElementById("modelSelect");
    var pageSelect = document.getElementById("pageSelect");
    var nodeSelect = document.getElementById("nodeSelect");
    var paramSelect = document.getElementById("paramSelect");
    var configureSelect = document.getElementById("configureSelect");    
    var selectedModel = modelSelect.value; 
    var addedPages = [];
 
 
 if (selectedModel !== previousModel) {
       
        pageSelect.innerHTML = "<option value=''>Select Page</option>"; 
        
    <?php if (!empty($pageNames)): ?>
        <?php foreach ($pageNames as $page): ?> 
            if (selectedModel === "<?php echo $page['model_name']; ?>") { 
            <?php 
$pageNoExists = (strpos($page['page_names'], $pageNo) !== false);
?>
if (<?php echo $pageNoExists ? 'true' : 'false'; ?>) {
                if (addedPages.indexOf("<?php echo $page['page_names']; ?>") === -1) {
                    addedPages.push("<?php echo $page['page_names']; ?>");

                    var option = document.createElement("option");
                    option.value = "<?php echo $page['page_names']; ?>";
                    option.text = "<?php echo $page['page_names']; ?>";
                    pageSelect.appendChild(option);
                }
                }
            }
        <?php endforeach; ?>
    <?php else: ?>
        console.log('No page names found');
    <?php endif; ?>
    
      previousModel = selectedModel;
    }
 
    //pageSelect.addEventListener("change", function () {
     //   selectedPage = pageSelect.value;
     //   console.log("Selected Page Updated to:", selectedPage);  
   // });
    
    
      <?php if (!empty($router_Ids)): ?>
        <?php foreach ($router_Ids as $router): ?> 
            if (selectedModel === "<?php echo $router['model_number']; ?>") { 
                if (addedPages.indexOf("<?php echo $router['node_id']; ?>") === -1) {
                    addedPages.push("<?php echo $router['node_id']; ?>");

                    var option = document.createElement("option");
                    option.value = "<?php echo $router['node_id']; ?>";
                    option.text = "<?php echo $router['node_id']; ?>";
                    routerSelect.appendChild(option);
                }
            }
        <?php endforeach; ?>
    <?php else: ?>
        console.log('No page names found');
    <?php endif; ?>
    
  pageSelect.addEventListener("change", function () {
        selectedPage = pageSelect.value;
         console.log("Selected Page Updated to:", selectedPage);  
         
 
    paramSelect.innerHTML = ''; 
    
    <?php if (!empty($params)): ?>
        <?php foreach ($params as $param): ?> 
            if (selectedModel === "<?php echo $param['model_name']; ?>") { 
             if (selectedPage === "<?php echo $param['page_names']; ?>") { 
                var li = document.createElement("li");

                li.textContent = "<?php echo $param['parameter_name']; ?>";  
                
                paramSelect.appendChild(li);
            }
            }
        <?php endforeach; ?>
    <?php else: ?>
        paramSelect.innerHTML = '<li>No parameters available</li>';
    <?php endif; ?>
     });
}
        
    document.addEventListener('DOMContentLoaded', function() {
    var modeSelect = document.getElementById("ModeSelect");
    var levelSelect = document.getElementById("LevelSelect");
    var paramSelect = document.getElementById("paramSelect");
    var configureSelect = document.getElementById("configureSelect");

    function updateParameterVisibility() {
        var modeValue = modeSelect.value;
        var levelValue = levelSelect.value;
  
        if (modeValue === "Auto test" && levelValue === "Test 1") {
            paramSelect.style.display = "inline-block";   
        } else {
            paramSelect.style.display = "none";   
        }
 
        if (modeValue === "Configuration" && levelValue === "Test 1") {
            configureSelect.style.display = "inline-block";   
        } else {
            configureSelect.style.display = "none";   
        }
    }
 
    modeSelect.addEventListener('change', updateParameterVisibility);
    levelSelect.addEventListener('change', updateParameterVisibility);
 
    updateParameterVisibility();
});
    </script>
</head>
<body>
  
<div class="row">
    <div>
        <label for="modelSelect">Select Model:</label>
        <select id="modelSelect" name="modelSelect" onchange="updatePageDropdown()">
            <option value="">Select Model</option>
            <?php
            $selectedModelArray = array($selectedmodelNumber);
             if (!empty($selectedModelArray)): ?>
                <?php foreach ($selectedModelArray as $model): ?>
                    <option value="<?php echo $model; ?>"><?php echo $model; ?></option>
                <?php endforeach; ?>
            <?php else: ?>
                <option value="">No Models Available</option>
            <?php endif; ?>
        </select>
    </div>
    <div>
        <label for="pageSelect">Page Name:</label>
        <select id="pageSelect" name="pageSelect">
            <option value="">Select Page</option>
        </select>
    </div>
</div>
 
<div class="row">
    <div>
        <label for="routerSelect">Router ID:</label>
        <select id="routerSelect" name="routerSelect">
            <option value="">Select Router ID</option>
        </select>
    </div>
    <div>
        <label for="statusSelect">Status:</label>
        <select id="statusSelect" name="statusSelect">
            <option value="None">None</option>
            <option value="Online">Online</option>
            <option value="Peer to Peer">Peer to Peer</option>
        </select>
    </div>
</div>

<div class="row">
    <div>
        <label for="nodeSelect">Node ID:</label>
        <select id="nodeSelect" name="nodeSelect[]" multiple>
            <option value=""></option>
        </select>
    </div>
     <div>   
     
    </div>
    </div>
    <div class="row" style="width:49%">
   
  <div style="margin-top:20px;">
   <label for="remoteaddress">Remote Address:</label>
   <select id="remoteaddress" onchange="handleSelectionChange()">
    <option value="None">None</option>
    <option value="qr">QR Code</option>
    <option value="manual">Enter Manually</option>
    <option value="deviceApi">Device/API</option>
  </select>
  
  <div id="qrImageContainer">
    <img id="qrImage" src="http://192.168.0.130/files/home/QR.png" alt="QR Code">
  </div>

  <div id="inputBoxContainer">
    <input type="text" id="inputBox" name="inputBox" placeholder="Enter Here">
  </div>
  </div>
 
    </div>
</div>
 
 <div id="status" style="display: none;">Next popup in: <span id="countdown">30</span> seconds</div>
<div id="operationsLog" style="display: none;"></div>

<div id="popupOverlay" style="display: none;">
    <div id="popupContent">
        <div class="input-group">
            <input type="text" id="userInput" placeholder="Enter required value">
          <input type="submit" value="Submit" name="submit" onclick="submitInput(); return false;">
        </div>
    </div>
</div>
<input type="submit" value="Submit" name="submit">
 
  <script>
        let countdownInterval;
         var baseUrl = "http://192.168.0.130/v8/api.php?action=Product_paring_config&model_number="; 
        const API_URL = baseUrl + encodeURIComponent(modelNumber);
        const SAVE_CONFIG_URL = 'items/save_pairing_config'; 

        async function performOperations(input) {
            const timestamp = new Date().toLocaleTimeString();
            const operations = [
                { name: 'Popup Display', func: () => Promise.resolve('Popup shown') },
                { 
                    name: 'Save Config', 
                    func: () => fetch(SAVE_CONFIG_URL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ value: input })
                    })
                },
                { 
                    name: 'API Call', 
                    func: () => fetch(API_URL)
                }
            ];

            // Execute all operations in parallel
            const results = await Promise.allSettled(operations.map(op => op.func()));
            
            // Log results
            results.forEach((result, index) => {
                const status = result.status === 'fulfilled' ? 'Success' : 'Failed';
                const className = status === 'Success' ? 'success' : 'error';
                const details = result.reason || result.value;
                
                logOperation({
                    operation: operations[index].name,
                    status,
                    timestamp,
                    details,
                    className
                });
            });
        }

        function logOperation({ operation, status, timestamp, details, className }) {
            const logEntry = document.createElement('div');
            logEntry.className = `log-entry ${className}`;
            logEntry.innerHTML = `
                [${timestamp}] ${operation}: ${status}<br>
                <small>${typeof details === 'object' ? JSON.stringify(details) : details}</small>
            `;
            document.getElementById('operationsLog').prepend(logEntry);
        }

          // Function that shows the product configuration section when the submit button is clicked
function showProductConfig() {
    // Show Product Config section
    document.querySelector('h1').style.display = 'block'; // Show the heading
    document.getElementById('status').style.display = 'block'; // Show countdown status
    document.getElementById('operationsLog').style.display = 'block'; // Show operations log
    document.getElementById('popupOverlay').style.display = 'flex'; // Show the popup overlay
    document.getElementById('submitButton').style.display = 'none'; // Hide the Submit button after it's clicked

    // Start countdown
    startCountdown();
}

async function submitInput() {
    const modelSelect = document.getElementById('modelSelect');
    const pageSelect = document.getElementById('pageSelect');
    const routerSelect = document.getElementById('routerSelect');
    const nodeSelect = document.getElementById('nodeSelect');
    const statusSelect = document.getElementById('statusSelect');
    const remoteAddressSelect = document.getElementById('remoteaddress');
    
    // Collect form data
    const model = modelSelect.value;
    const page = pageSelect.value;
    const router = routerSelect.value;
    const nodeIds = Array.from(nodeSelect.selectedOptions).map(option => option.value);
    const status = statusSelect.value;
    const remoteAddress = remoteAddressSelect.value;

    // Prepare data to send in the request
    const formData = {
        model,
        page,
        router,
        nodeIds,
        status,
        remoteAddress
    };

    // Send the data to the server via a POST request
    try {
        const response = await fetch(SAVE_CONFIG_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(formData), // Convert form data to JSON
        });

        const result = await response.json(); // Assuming the server returns a JSON response

        if (response.ok) {
            // If successful, log the result and perform any necessary actions
            console.log('Config saved successfully:', result);
            // Optionally, show a success message or redirect to another page
        } else {
            // If an error occurred, log the error
            console.error('Error saving config:', result);
        }
    } catch (error) {
        console.error('Network error:', error);
    }
}

// Function to start the countdown
function startCountdown() {
    let seconds = 30;
    const countdownElement = document.getElementById('countdown');
    countdownElement.textContent = seconds;
    
    let countdownInterval = setInterval(() => {
        seconds--;
        countdownElement.textContent = seconds;
        
        if(seconds <= 0) {
            clearInterval(countdownInterval);
            showPopup(); // Show the popup once the countdown reaches 0
        }
    }, 1000);
}

// Function to show the popup when the countdown reaches 0
function showPopup() {
    const overlay = document.getElementById('popupOverlay');
    document.getElementById('userInput').value = ''; // Clear the input field
    overlay.style.display = 'flex'; // Show the popup
}

// Function to close the popup
function closePopup() {
    document.getElementById('popupOverlay').style.display = 'none';
}

         

        document.getElementById('userInput').addEventListener('keypress', (e) => {
            if(e.key === 'Enter') submitInput();
        });

        document.addEventListener('DOMContentLoaded', startCountdown);
    </script>
<script>
    function handleSelectionChange() {
      const selectedValue = document.getElementById('remoteaddress').value;
      const qrImage = document.getElementById('qrImage');
      const inputBox = document.getElementById('inputBox');
 
      qrImage.style.display = 'none';
      inputBox.style.display = 'none';
 
      if (selectedValue === 'qr') {
        qrImage.style.display = 'block';
      }
 
      if (selectedValue === 'manual' || selectedValue === 'deviceApi') {
        inputBox.style.display = 'block';
      }
    }
 
    handleSelectionChange();
  </script>
  
 
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var nodeSelect = document.getElementById('nodeSelect');
        var choices = new Choices(nodeSelect, {
            removeItemButton: true,  
            searchEnabled: false,      
            itemSelectText: '',     
            placeholder: true,     
            placeholderValue: 'Search Node IDs',  
        });
        
        function updateNodeDropdown() {
            var modelSelect = document.getElementById("modelSelect");
            var selectedModel = modelSelect.value;
             
            choices.clearChoices();

            <?php if (!empty($nodeIds)): ?>
                <?php foreach ($nodeIds as $node): ?>
                    if (selectedModel === "<?php echo $node['model_number']; ?>") {
                        choices.setChoices([
                            { value: "<?php echo $node['node_id']; ?>", label: "<?php echo $node['node_id']; ?>" }
                        ], 'value', 'label', false);
                    }
                <?php endforeach; ?>
            <?php else: ?>
                console.log('No node IDs found');
            <?php endif; ?>
        }
 
        var modelSelect = document.getElementById("modelSelect");
        modelSelect.addEventListener('change', updateNodeDropdown);
    });
</script>

</body>
</html>

