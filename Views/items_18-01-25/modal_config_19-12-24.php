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
    <title>Model and Page Selection</title>
       <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #ffffff;
            color: #333;
            margin: 0;
            padding: 0;
            margin:50px;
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
            width: 98%;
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
            justify-content: space-between;
            gap: 15px;
        }

        .row div {
            flex: 1;
        }

        .row div:last-child {
            margin-right: 0;
        }

        button {
            background-color: #4b6bfb;
            color: white;
            padding: 10px 20px;
            font-size: 1.2em;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #3a58c4;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group:last-child {
            margin-bottom: 0;
        }

        .status-container {
            display: flex;
            justify-content: space-between;
        }

        .status-container select {
            width: 48%;
        }

        .status-container input[type="text"] {
            width: 48%;
        }

        .status-container label {
            margin-bottom: 0;
        }

        .form-section {
            margin-bottom: 25px;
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
    </style>
    <script> 
   function updatePageDropdown() {
    var modelSelect = document.getElementById("modelSelect");
    var pageSelect = document.getElementById("pageSelect");
    var nodeSelect = document.getElementById("nodeSelect");
    var selectedModel = modelSelect.value;
 
    pageSelect.innerHTML = '<option value="">Select Page</option>';
    nodeSelect.innerHTML = '<option value="">Select Node ID</option>';
 
    var addedPages = [];

    <?php if (!empty($pageNames)): ?>
        <?php foreach ($pageNames as $page): ?> 
            if (selectedModel === "<?php echo $page['model_name']; ?>") { 
                if (addedPages.indexOf("<?php echo $page['page_names']; ?>") === -1) {
                    addedPages.push("<?php echo $page['page_names']; ?>");

                    var option = document.createElement("option");
                    option.value = "<?php echo $page['page_names']; ?>";
                    option.text = "<?php echo $page['page_names']; ?>";
                    pageSelect.appendChild(option);
                }
            }
        <?php endforeach; ?>
    <?php else: ?>
        console.log('No page names found');
    <?php endif; ?>

    <?php if (!empty($nodeIds)): ?>
        <?php foreach ($nodeIds as $node): ?>
            if (selectedModel === "<?php echo $node['model_number']; ?>") {
                var option = document.createElement("option");
                option.value = "<?php echo $node['node_id']; ?>";
                option.text = "<?php echo $node['node_id']; ?>";
                nodeSelect.appendChild(option);
            }
        <?php endforeach; ?>
    <?php else: ?>
        console.log('No node ids found');
    <?php endif; ?>
}

        function updateThirdDropdown() {
            var pageSelect = document.getElementById("pageSelect"); 
            var selectedPage = pageSelect.value;
  
            <?php if (!empty($pageNames)): ?>
                <?php foreach ($pageNames as $page): ?>
                    if (selectedPage === "<?php echo $page['page_names']; ?>") {
                        var option = document.createElement("option");
                        option.value = "<?php echo $page['page_names']; ?>";
                        option.text = "<?php echo $page['page_names']; ?>"; 
                    }
                <?php endforeach; ?>
            <?php else: ?>
                console.log('No page names found');
            <?php endif; ?>
        }
        
         function updatenodeDropdown() {
            var nodeSelect = document.getElementById("nodeSelect"); 
            var selectednode = nodeSelect.value;
  
            <?php if (!empty($nodeIds)): ?>
                <?php foreach ($nodeIds as $node): ?>
                    if (selectednode === "<?php echo $node['node_id']; ?>") {
                        var option = document.createElement("option");
                        option.value = "<?php echo $node['node_id']; ?>";
                        option.text = "<?php echo $node['node_id']; ?>"; 
                    }
                <?php endforeach; ?>
            <?php else: ?>
                console.log('No node id found');
            <?php endif; ?>
        }
    </script>
</head>
<body> 
<?php echo form_open_multipart(get_uri("items/saveconfig"), array("id" => "file-form", "class" => "general-form", "role" => "form")); ?>
    
<label for="modelSelect">Select Model:</label>
<select id="modelSelect" name="modelSelect" onchange="updatePageDropdown()">
    <option value="">Select Model</option>
    <?php if (!empty($models)): ?>
        <?php foreach ($models as $model): ?>
            <option value="<?php echo $model; ?>"><?php echo $model; ?></option>
        <?php endforeach; ?>
    <?php else: ?>
        <option value="">No Models Available</option>
    <?php endif; ?>
</select>

<br><br>

<label for="pageSelect">Page Name:</label>
<select id="pageSelect" name="pageSelect">
    <option value="">Select Page</option>
</select>

<br><br>

<label for="nodeSelect">Node ID:</label>
<select id="nodeSelect" name="nodeSelect">
    <option value="">Select Node ID</option>
</select>

<br><br>

<label for="textInput">Router ID:</label>
<input type="text" id="textInput" name="textInput" placeholder="Enter your Router ID">
<br><br>

<label for="statusSelect">Status:</label>
<select id="statusSelect" name="statusSelect">
    <option value="None">None</option>
    <option value="Online">Online</option>
    <option value="Peer to Peer">Peer to Peer</option>
</select>

<br><br>
<input type="submit" value="Submit" name="submit">
<?php echo form_close(); ?>
</body>
</html>

