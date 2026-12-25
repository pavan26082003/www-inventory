<!-- <?php
// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON body
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        echo json_encode([
            'status' => 'error',
            'message' => 'No data received'
        ]);
        exit;
    }


    echo json_encode([
        'status' => 'success',
        'message' => 'Fields saved successfully!',
        'receivedData' => $data
    ]);
    exit;
}
?>-->

<?php

$predefinedFields = [
  "Product Name", "Company Name", "Model Name", "Batch No", "MRP", "Manufacture Date", "Expiry Date",
  "Serial No", "QRCode", "Barcode", "Capacity", "Output", "Working Range", "Category", "Discount",
  "Location", "Supplier", "Description", "Notes", "Status", "Customer Name", "Order No",
  "Invoice No", "Packing Type", "Delivery Date", "Address"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sticker Form with Keyword Type</title>

<style>
  body { font-family: Arial; padding: 20px; background: #f9f9f9; }
  .form-container { width: 700px; background: #fff; border: 1px solid #ccc; padding: 20px; margin: auto; box-shadow: 2px 2px 10px rgba(0,0,0,0.1); }
  h2 { text-align: center; margin-bottom: 20px; }
  .field-row { display: flex; gap: 10px; margin-bottom: 10px; align-items: center; padding:5px; }
  .field-name, .field-value, .input-method, .keyword-type { flex: 1; }
  select, input[type="text"] { width: 100%; padding: 6px; box-sizing: border-box; border:1px solid #ddd; }
  .add-field, .submit-btn { width: 100%; padding:10px; margin:10px 0; cursor:pointer; border:none; color:white; }
  .add-field { background:#4CAF50; }
  .submit-btn { background:#2196F3; }
  .remove-field { background:#f44336; color:white; border:none; padding:6px 10px; cursor:pointer; border-radius:5px; }
  .modal {
    position: fixed;
    top: 0; left:0; right:0; bottom:0;
    background: rgba(0,0,0,0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}
.modal-content {
    position: relative;
}
.modal-field-row input, .modal-field-row select {
    padding: 4px 6px;
}
.modal-field-row input,
.modal-field-row select {
    font-size: 14px;
}

.modal-field-row button:hover {
    background: #c0392b;
}

.modal-content h3 {
    margin-bottom: 15px;
    font-size: 18px;
    color: #333;
}

</style>
</head>
<body>

<div class="form-container">
  <h2>Sticker Form</h2>
  <form id="stickerForm">
    <div id="fieldsContainer"></div>
    <button type="button" class="add-field" onclick="addField()">+ Add Another Field</button>
    <button type="button" class="submit-btn" onclick="submitForm()">Submit Form</button>
  </form>
  <!-- Modal Structure -->
   <!-- <button onclick="openModal()">Edit Sticker Form</button> -->
    <button type="button" id="editButton" onclick="openModal()">Edit Sticker Form</button>


<div id="stickerModal" class="modal" style="display:none;">
    <div class="modal-content" style="width:650px; padding:20px; background:#fff; border-radius:8px;">
        <h3>Sticker Form: <?= esc($modelname ?? '') ?></h3>
        <div id="modalFieldsContainer"></div>
        <button type="button" onclick="addModalField()">+ Add Field</button>
        <hr>
        <button type="button" onclick="saveModalFields()">Save Sticker Form</button>
        <button type="button" onclick="closeModal()">Close</button>
    </div>
</div>
</div>


<script>
// ---------------- Global Variables ----------------
// Global stickerId from PHP (null if new)
const stickerId = <?= isset($stickerId) ? $stickerId : 'null' ?>;

// Predefined fields from PHP
const predefinedFields = <?= json_encode($predefinedFields) ?>;
const maxFields = 20;

// ---------------- Modal Variables ----------------
let stickerModal = document.getElementById('stickerModal');
let modalFieldsContainer = document.getElementById('modalFieldsContainer');
let currentModelName = "<?= $modelname ?? '' ?>";


// ---------------- Open / Close Modal ----------------
function openModal() {
    stickerModal.style.display = 'block';
    fetchStickerForm();
}

function closeModal() {
    stickerModal.style.display = 'none';
}

// ---------------- Add Modal Field ----------------
function addModalField(name='', value='', inputType='manual', keywordType='variable') {
    const row = document.createElement('div');
    row.className = 'modal-field-row';
    row.style.display = 'flex';
    row.style.alignItems = 'center';
    row.style.gap = '10px';
    row.style.marginBottom = '12px';
    row.style.background = '#f7f7f7';
    row.style.padding = '8px';
    row.style.borderRadius = '6px';
    row.style.boxShadow = '0 1px 3px rgba(0,0,0,0.1)';

    row.innerHTML = `
        <input type="text" class="modal-field-name" placeholder="Field Name" value="${name}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
        <input type="text" class="modal-field-value" placeholder="Value" value="${value}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
        <select class="modal-input-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="manual" ${inputType==='manual'?'selected':''}>Manual</option>
            <option value="qr" ${inputType==='qr'?'selected':''}>From QR</option>
            <option value="datetime" ${inputType==='datetime'?'selected':''}>Date/Time</option>
        </select>
        <select class="modal-keyword-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="constant" ${keywordType==='constant'?'selected':''}>Constant</option>
            <option value="variable" ${keywordType==='variable'?'selected':''}>Variable</option>
        </select>
        <button type="button" onclick="this.closest('.modal-field-row').remove()" style="background:#e74c3c; color:#fff; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;">×</button>
    `;

    modalFieldsContainer.appendChild(row);
}

// ---------------- Fetch Existing Sticker Form ----------------
function fetchStickerForm() {
    modalFieldsContainer.innerHTML = ''; // Clear old fields

    fetch("<?= site_url('items/getFields') ?>")
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success'){
                const forms = data.fields.filter(f => f.modelname === currentModelName);
                if(forms.length > 0){
                    const form = forms[0];
                    const names = form.field_name.split(',').map(s=>s.trim());
                    const values = form.field_value.split(',').map(s=>s.trim());
                    const inputTypes = form.input_type.split(',').map(s=>s.trim());
                    const keywordTypes = form.keyword_type.split(',').map(s=>s.trim());

                    for(let i=0; i<names.length; i++){
                        addModalField(names[i], values[i], inputTypes[i]||'manual', keywordTypes[i]||'variable');
                    }
                }
            }
        })
        .catch(err => console.error(err));
}

// ---------------- Save Modal Fields ----------------
/*function saveModalFields() {
    const fieldNames = Array.from(document.querySelectorAll('.modal-field-name')).map(f => f.value.trim()).join(',');
    const fieldValues = Array.from(document.querySelectorAll('.modal-field-value')).map(f => f.value.trim()).join(',');
    const inputTypes = Array.from(document.querySelectorAll('.modal-input-type')).map(f => f.value).join(',');
    const keywordTypes = Array.from(document.querySelectorAll('.modal-keyword-type')).map(f => f.value).join(',');

    fetch("<?= site_url('items/saveFields') ?>", {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
        },
        body: JSON.stringify({
            sticker_id: stickerId,       // use global stickerId
            modelname: currentModelName,
            field_name: fieldNames,
            field_value: fieldValues,
            input_type: inputTypes,
            keyword_type: keywordTypes,
            user_id: "<?= session()->get('user_id') ?>"
        })
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success'){
            alert(data.message);
            closeModal();
        } else {
            alert('Error: '+data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Something went wrong while saving!');
    });
}*/




function saveModalFields() {
    const fieldNames = Array.from(document.querySelectorAll('.modal-field-name')).map(f => f.value.trim()).join(',');
    const fieldValues = Array.from(document.querySelectorAll('.modal-field-value')).map(f => f.value.trim()).join(',');
    const inputTypes = Array.from(document.querySelectorAll('.modal-input-type')).map(f => f.value).join(',');
    const keywordTypes = Array.from(document.querySelectorAll('.modal-keyword-type')).map(f => f.value).join(',');

    fetch("<?= site_url('items/saveFields') ?>", {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
        },
        body: JSON.stringify({
            sticker_id: stickerId,       // global variable in your page
            modelname: currentModelName, // global variable in your page
            field_name: fieldNames,
            field_value: fieldValues,
            input_type: inputTypes,
            keyword_type: keywordTypes,
            user_id: "<?= session()->get('user_id') ?>"
        })
    })
    .then(async res => {
        let text = await res.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error("Invalid JSON response: " + text);
        }
    })
    .then(data => {
        if(data.status === 'success'){
            alert(data.message);
            closeModal();
        } else {
            alert('❌ Error: ' + data.message);
        }
    })
    .catch(err => {
        console.error("💥 saveFields fetch error:", err);
        alert("Something went wrong!\n\n" + err.message);
    });
}


















// ---------------- Page Load & Main Form ----------------
window.onload = () => {
    addField();
};

// ================= Add Field =================
function addField() {
    const container = document.getElementById('fieldsContainer');
    const totalFields = container.querySelectorAll('.field-row').length;

    if (totalFields >= maxFields) {
        alert(`⚠️ Maximum ${maxFields} fields allowed!`);
        return;
    }

    const newRow = document.createElement('div');
    newRow.className = 'field-row';

    const optionsHTML = predefinedFields.map(f => `<option value="${f}">${f}</option>`).join('');

    newRow.innerHTML = `
        <div class="field-name">
            <select class="field-name-select">
                <option value="">-- Select Field --</option>
                ${optionsHTML}
            </select>
        </div>

        <div class="input-method">
            <select class="input-type" onchange="toggleInputMethod(this)">
                <option value="manual">Manual Entry</option>
                <option value="qr">From QR</option>
                <option value="datetime">Date/Time</option>
            </select>
        </div>

        <div class="field-value">
            <input type="text" class="field-input" placeholder="Enter value">
        </div>

        <div class="keyword-type">
            <select class="keyword-type-select">
                <option value="constant">Constant</option>
                <option value="variable">Variable</option>
            </select>
        </div>

        <button type="button" class="remove-field" onclick="removeField(this)">×</button>
    `;

    container.appendChild(newRow);
    styleRows();
}

// ================= Remove Field =================
function removeField(button) {
    button.closest('.field-row').remove();
    styleRows();
}

// ================= Alternate Row Styling =================
function styleRows() {
    const rows = document.querySelectorAll('.field-row');
    rows.forEach((row, index) => {
        row.style.backgroundColor = index % 2 === 0 ? '#fff' : '#f9f9f9';
    });
}

// ================= Toggle Input Type =================
function toggleInputMethod(select) {
    const row = select.closest('.field-row');
    const input = row.querySelector('.field-input');

    if (select.value === 'datetime') {
        input.value = new Date().toLocaleString();
        input.disabled = true;
    } else if (select.value === 'qr') {
        input.value = '';
        input.placeholder = "Will be filled from QR";
        input.disabled = true;
    } else {
        input.disabled = false;
        input.placeholder = "Enter value";
    }
}

window.addEventListener("DOMContentLoaded", () => {
    const params = new URLSearchParams(window.location.search);
    if (params.get("open") === "edit") {
        // Button ko programmatically click karwao
        const btn = document.getElementById("editButton");
        if (btn) {
            btn.click();
        }
    }
});

// ================= Submit Form =================
function submitForm() {
    const rows = document.querySelectorAll('.field-row');
    const namesSet = new Set();

    for (let row of rows) {
        const name = row.querySelector('.field-name-select').value.trim();
        if (!name) { alert("⚠ Field name cannot be empty"); return; }
        if (namesSet.has(name)) { alert(`⚠ Duplicate field name: ${name}`); return; }
        namesSet.add(name);
    }

    const finalFieldNames = Array.from(document.querySelectorAll('.field-name-select'))
                                 .map(r => r.value.trim())
                                 .join(",");

    const finalFieldValues = Array.from(document.querySelectorAll('.field-input'))
                                  .map(r => r.value.trim())
                                  .join(",");

    const finalInputTypes = Array.from(document.querySelectorAll('.input-type'))
                                 .map(r => r.value)
                                 .join(",");

    const finalKeywordTypes = Array.from(document.querySelectorAll('.keyword-type-select'))
                                   .map(r => r.value)
                                   .join(",");

    fetch("<?= site_url('items/saveFields') ?>", {  
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
        },
        body: JSON.stringify({
            sticker_id: stickerId,        // use global variable
            field_name: finalFieldNames,
            field_value: finalFieldValues,
            input_type: finalInputTypes,
            keyword_type: finalKeywordTypes,
            user_id: "<?= session()->get('user_id') ?>",
            modelname: "<?= $modelname ?? '' ?>"
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            alert(data.message);
            console.log('Saved Data:', data);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Something went wrong while saving!');
    });

    
}

</script>

</body>
</html>


