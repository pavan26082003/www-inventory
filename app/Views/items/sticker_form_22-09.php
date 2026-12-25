 <?php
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
?>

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
<meta name="csrf-token" content="<?= csrf_hash() ?>">
<link rel="icon" href="data:,">


<title>Sticker Form with Keyword Type</title>
<head>
  
  <link rel="icon" href="data:,">

</head>
<style>
    /* 🌟 Global */
body { 
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; 
  padding: 30px; 
  background: linear-gradient(135deg, #f3f4f6, #e5e7eb); 
}
#stickerModal {
    display: none; 
    position: fixed;
    top: 0; 
    left: 0;
    width: 100%; 
    height: 100%;
    background: rgba(0,0,0,0.5);  /* dark overlay */
    justify-content: center; 
    align-items: center;
    z-index: 9999;
}

#stickerModal .modal-content {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    width: 650px;
    max-height: 90vh;
    overflow-y: auto;    /* scroll if content is large */
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

/* 🌟 Main Form Container */
.form-container { 
  width: 750px; 
  background: #fff; 
  border-radius: 12px; 
  padding: 25px 30px; 
  margin: auto; 
  box-shadow: 0 8px 20px rgba(0,0,0,0.1); 
  transition: transform 0.2s ease, box-shadow 0.3s ease;
}
.form-container:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 24px rgba(0,0,0,0.15);
}

h2 { 
  text-align: center; 
  margin-bottom: 25px; 
  font-size: 26px; 
  color: #333; 
  font-weight: 700;
  letter-spacing: 0.5px;
}

/* 🌟 Field Rows */
.field-row { 
  display: flex; 
  gap: 12px; 
  margin-bottom: 14px; 
  align-items: center; 
  padding:10px; 
  background: #fdfdfd; 
  border-radius: 8px; 
  box-shadow: 0 1px 3px rgba(0,0,0,0.08); 
  transition: background 0.3s;
}
.field-row:hover {
  background: #f3faff;
}

.field-name, .field-value, .input-method, .keyword-type { 
  flex: 1; 
}

/* 🌟 Inputs & Select */
select, input[type="text"] { 
  width: 100%; 
  padding: 10px; 
  box-sizing: border-box; 
  border:1px solid #ddd; 
  border-radius: 6px; 
  font-size: 14px; 
  transition: all 0.2s ease;
}
select:focus, input:focus {
  border-color: #2196F3;
  box-shadow: 0 0 6px rgba(33, 150, 243, 0.4);
  outline: none;
}

/* 🌟 Action Buttons */
.add-field, .submit-btn { 
  width: 100%; 
  padding:12px; 
  margin:12px 0; 
  cursor:pointer; 
  border:none; 
  border-radius:8px; 
  font-size: 15px; 
  font-weight:600; 
  letter-spacing: 0.5px;
  transition: all 0.3s ease; 
}

.add-field { 
  background: linear-gradient(135deg, #43a047, #388e3c); 
  color:white; 
}
.add-field:hover { 
  background: linear-gradient(135deg, #66bb6a, #43a047); 
  box-shadow: 0 4px 10px rgba(67, 160, 71, 0.3); 
}

.submit-btn { 
  background: linear-gradient(135deg, #2196F3, #1976D2); 
  color:white; 
}
.submit-btn:hover { 
  background: linear-gradient(135deg, #42a5f5, #1e88e5); 
  box-shadow: 0 4px 12px rgba(33, 150, 243, 0.4); 
}

/* 🌟 Remove Button */
.remove-field { 
  background:#e74c3c; 
  color:white; 
  border:none; 
  padding:8px 12px; 
  cursor:pointer; 
  border-radius:6px; 
  font-size: 14px;
  transition: all 0.2s ease; 
}
.remove-field:hover {
  background:#c0392b;
}

/* 🌟 Modal Overlay */
/* .modal {
  position: fixed;
  top: 0; 
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 9999;
  animation: fadeIn 0.3s ease;
} */
.modal {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.5);
  display: none; /* default hidden */
  justify-content: center;
  align-items: center;
  z-index: 9999;
}
.modal.show {
  display: flex; /* jab show karo */
}

/* 🌟 Modal Box */
.modal-content {
  width: 650px;
  background: #fff;
  border-radius: 12px;
  padding: 25px;
  position: relative;
  box-shadow: 0 10px 25px rgba(0,0,0,0.2);
  animation: slideIn 0.3s ease;
}

/* 🌟 Modal Header */
.modal-content h3 {
  margin: 0 0 20px 0;
  font-size: 20px;
  font-weight: 600;
  color: #fff;
  padding: 12px 18px;
  background: linear-gradient(135deg, #2196F3, #1976D2);
  border-radius: 8px;
  text-align: center;
  letter-spacing: 0.5px;
}

/* 🌟 Modal Buttons */
.modal-content button {
  padding: 10px 16px;
  margin: 8px 6px 0 0;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.modal-content button:hover {
  transform: translateY(-2px);
}

.modal-content button:first-of-type {
  background: linear-gradient(135deg, #4CAF50, #388E3C);
  color: #fff;
}
.modal-content button:first-of-type:hover {
  background: linear-gradient(135deg, #66BB6A, #43A047);
}

.modal-content button:nth-of-type(2) {
  background: linear-gradient(135deg, #2196F3, #1976D2);
  color: #fff;
}
.modal-content button:nth-of-type(2):hover {
  background: linear-gradient(135deg, #42A5F5, #1E88E5);
}

.modal-content button:last-of-type {
  background: #e74c3c;
  color: #fff;
}
.modal-content button:last-of-type:hover {
  background: #c0392b;
}

/* 🌟 Animations */
@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideIn {
  from { transform: translateY(-30px); opacity: 0; }
  to { transform: translateY(0); opacity: 1; }
}

/* 🌟 Edit Button */
#editButton {
  background: linear-gradient(135deg, #2196F3, #1976D2);
  color: #fff;
  padding: 12px 20px;
  border: none;
  border-radius: 6px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  box-shadow: 0 4px 8px rgba(33, 150, 243, 0.3);
  transition: all 0.3s ease;
  display: block;
  margin: 15px auto; /* Center button */
}

#editButton:hover {
  background: linear-gradient(135deg, #42a5f5, #1e88e5);
  box-shadow: 0 6px 12px rgba(33, 150, 243, 0.4);
  transform: translateY(-2px);
}

#editButton:active {
  transform: translateY(1px);
  box-shadow: 0 3px 6px rgba(33, 150, 243, 0.4);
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

  <!-- Edit Button -->
  <button type="button" id="editButton" onclick="openModal()">Edit Sticker Form</button>
</div>

<!-- Modal -->
<div id="stickerModal" class="modal">
    <div class="modal-content">
        <h3>Sticker Form: <?= esc($modelname ?? '') ?></h3>
        <div id="modalFieldsContainer"></div>
        <button type="button" onclick="addModalField()">+ Add Field</button>
        <hr>
        <button type="button" onclick="saveModalFields()">Save Sticker Form</button>
        <button type="button" onclick="closeModal()">Close</button>
    </div>
</div>
<script>
// ---------------- Global Variables ----------------
const stickerId = <?= isset($stickerId) ? $stickerId : 'null' ?>;
const predefinedFields = <?= json_encode($predefinedFields) ?>;
const maxFields = 20;

let stickerModal = document.getElementById('stickerModal');
let modalFieldsContainer = document.getElementById('modalFieldsContainer');
let currentModelName = "<?= $modelname ?? '' ?>";

// ---------------- Open / Close Modal ----------------
function openModal() {
    stickerModal.style.display = 'flex';
    document.body.style.overflow = "hidden"; // scroll lock
    fetchStickerForm();
}

function closeModal() {
    stickerModal.style.display = 'none';
    document.body.style.overflow = ""; // scroll unlock
}

// Close modal if clicked outside content
stickerModal.addEventListener("click", (e) => {
    if (e.target === stickerModal) closeModal();
});

// Prevent modal-content click from closing modal
document.querySelector(".modal-content").addEventListener("click", (e) => e.stopPropagation());

// ---------------- Add Modal Field ----------------
function addModalField(name='', value='', inputType='manual', keywordType='variable') {
    const row = document.createElement('div');
    row.className = 'modal-field-row';
    row.style.cssText = `
        display:flex; align-items:center; gap:10px; margin-bottom:12px;
        background:#f7f7f7; padding:8px; border-radius:6px;
        box-shadow:0 1px 3px rgba(0,0,0,0.1)
    `;

    row.innerHTML = `
        <input type="text" class="modal-field-name" placeholder="Field Name" 
               value="${name}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
        <input type="text" class="modal-field-value" placeholder="Value" 
               value="${value}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
        <select class="modal-input-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="manual" ${inputType==='manual'?'selected':''}>Manual</option>
            <option value="qr" ${inputType==='qr'?'selected':''}>From QR</option>
            <option value="datetime" ${inputType==='datetime'?'selected':''}>Date/Time</option>
        </select>
        <select class="modal-keyword-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="constant" ${keywordType==='constant'?'selected':''}>Constant</option>
            <option value="variable" ${keywordType==='variable'?'selected':''}>Variable</option>
        </select>
        <button type="button" onclick="this.closest('.modal-field-row').remove()" 
                style="background:#e74c3c; color:#fff; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;">×</button>
    `;
    modalFieldsContainer.appendChild(row);
}

// ---------------- Fetch Existing Sticker Form ----------------
async function fetchStickerForm() {
    modalFieldsContainer.innerHTML = '<p style="text-align:center;color:#555;">⏳ Loading...</p>';
    try {
        const res = await fetch("<?= site_url('items/getFields') ?>", {
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });

        if (!res.ok) {
            console.error("Server error:", res.status, await res.text());
            modalFieldsContainer.innerHTML = `<p style="color:red;text-align:center;">⚠ Server returned ${res.status}</p>`;
            return;
        }

        let data;
        try { data = await res.json(); }
        catch (e) {
            console.error("Invalid JSON:", await res.text());
            modalFieldsContainer.innerHTML = `<p style="color:red;text-align:center;">⚠ Invalid JSON received</p>`;
            return;
        }

        modalFieldsContainer.innerHTML = '';
        if (data.status === 'success' && Array.isArray(data.fields) && data.fields.length > 0) {
            const forms = data.fields.filter(f => f.modelname === currentModelName);
            if (forms.length > 0) {
                const form = forms[0];
                const names = (form.field_name || '').split(',').map(s => s.trim());
                const values = (form.field_value || '').split(',').map(s => s.trim());
                const inputTypes = (form.input_type || '').split(',').map(s => s.trim());
                const keywordTypes = (form.keyword_type || '').split(',').map(s => s.trim());
                for (let i = 0; i < names.length; i++) {
                    addModalField(names[i]||'', values[i]||'', inputTypes[i]||'manual', keywordTypes[i]||'variable');
                }
            } else {
                modalFieldsContainer.innerHTML = '<p style="text-align:center;color:#555;">No fields yet for this model.</p>';
            }
        } else {
            modalFieldsContainer.innerHTML = '<p style="text-align:center;color:#555;">No fields available.</p>';
        }
    } catch (err) {
        console.error("Fetch failed:", err);
        modalFieldsContainer.innerHTML = '<p style="color:red;text-align:center;">⚠ Failed to load fields</p>';
    }
}


async function saveModalFields() {
    const fieldNames   = Array.from(document.querySelectorAll('.modal-field-name')).map(f => f.value.trim()).join(',');
    const fieldValues  = Array.from(document.querySelectorAll('.modal-field-value')).map(f => f.value.trim()).join(',');
    const inputTypes   = Array.from(document.querySelectorAll('.modal-input-type')).map(f => f.value).join(',');
    const keywordTypes = Array.from(document.querySelectorAll('.modal-keyword-type')).map(f => f.value).join(',');

    // 🛑 Validation
    if (!fieldNames) {
        alert("⚠ Please add at least one field before saving.");
        return;
    }

    try {
        const res = await fetch("<?= site_url('items/saveFields') ?>", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token')?.content || ""
            },
            body: JSON.stringify({
                sticker_id: stickerId,
                modelname: currentModelName,
                field_name: fieldNames,
                field_value: fieldValues,
                input_type: inputTypes,
                keyword_type: keywordTypes,
                user_id: "<?= session()->get('user_id') ?>"
            })
        });

        if (!res.ok) {
            const text = await res.text();
            console.error("❌ Server error:", text);
            alert("Server returned error: " + res.status);
            return;
        }

        let data;
        try {
            data = await res.json();
        } catch (e) {
            console.error("❌ Invalid JSON from server:", await res.text());
            alert("Server returned invalid response.");
            return;
        }

        if (data.status === "success") {
            alert(data.message);
            closeModal();
        } else {
            alert("Error: " + data.message);
        }
    } catch (err) {
        console.error("🔥 Fetch failed:", err);
        alert("Something went wrong while saving!");
    }
}

// ---------------- Main Form Field Management ----------------
window.onload = () => addField();


function addField() {
    const container = document.getElementById('fieldsContainer');
    const totalFields = container.querySelectorAll('.field-row').length;

    if (totalFields >= maxFields) {
        alert(`⚠️ Maximum ${maxFields} fields allowed!`);
        return;
    }

    const newRow = document.createElement('div');
    newRow.className = 'field-row';

    // ✅ Other ko first option banaya
    const optionsHTML = `<option value="other">Other</option>` + 
        predefinedFields.map(f => `<option value="${f}">${f}</option>`).join('');

    newRow.innerHTML = `
        <div class="field-name">
            <select class="field-name-select" onchange="handleOtherField(this)">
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
function handleOtherField(select) {
    if (select.value === "other") {
        // Replace dropdown with input box
        const input = document.createElement("input");
        input.type = "text";
        input.className = "field-name-select"; // 👈 same class so submitForm works
        input.placeholder = "Enter custom field name";
        input.style.cssText = "padding:6px; border:1px solid #ccc; border-radius:4px; width:100%;";

        select.replaceWith(input); // 👈 dropdown hata ke input aa gaya
        input.focus();
    }
}

function styleRows() {
    document.querySelectorAll('.field-row').forEach((row,index)=>{
        row.style.backgroundColor = index%2===0 ? '#fff' : '#f9f9f9';
    });
}

function toggleInputMethod(select) {
    const row = select.closest('.field-row');
    const input = row.querySelector('.field-input');
    if(select.value==='datetime'){ input.value = new Date().toLocaleString(); input.disabled=true; }
    else if(select.value==='qr'){ input.value=''; input.placeholder="Will be filled from QR"; input.disabled=true; }
    else { input.disabled=false; input.placeholder="Enter value"; }
}

// ---------------- Auto Open Modal via URL ----------------
window.addEventListener("DOMContentLoaded", () => {
    if(new URLSearchParams(window.location.search).get("open")==="edit") document.getElementById("editButton")?.click();
});

let stickerId = "<?= $sticker_id ?? '' ?>";
// ---------------- Submit Main Form ----------------
async function submitForm() {
    const rows = document.querySelectorAll('.field-row');
    const namesSet = new Set();

    for(let row of rows){
        const name = row.querySelector('.field-name-select').value.trim();
        if(!name){ alert("⚠ Field name cannot be empty"); return; }
        if(namesSet.has(name)){ alert(`⚠ Duplicate field name: ${name}`); return; }
        namesSet.add(name);
    }

    const payload = {
        sticker_id: stickerId,
        field_name: Array.from(document.querySelectorAll('.field-name-select')).map(r=>r.value.trim()).join(","),
        field_value: Array.from(document.querySelectorAll('.field-input')).map(r=>r.value.trim()).join(","),
        input_type: Array.from(document.querySelectorAll('.input-type')).map(r=>r.value).join(","),
        keyword_type: Array.from(document.querySelectorAll('.keyword-type-select')).map(r=>r.value).join(","),
        user_id: "<?= session()->get('user_id') ?>",
        modelname: "<?= $modelname ?? '' ?>"
    };

    console.log("🚀 Sending JSON payload:", payload);

    try {
        const res = await fetch("<?= site_url('items/saveFields') ?>", {  
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(payload)
        });

        if(!res.ok){ alert("Server error: "+res.status); return; }

        const data = await res.json();
        console.log("✅ Response:", data);
        if(data.status==="success") alert(data.message);
        else alert("Error: "+data.message);

    } catch(err){ console.error("🔥 Fetch failed:", err); alert("Something went wrong while saving!"); }
}
</script>

<script>
// ---------------- Global Variables ----------------
const stickerId = <?= isset($stickerId) ? $stickerId : 'null' ?>;
const predefinedFields = <?= json_encode($predefinedFields) ?>;
const maxFields = 20;

let stickerModal = document.getElementById('stickerModal');
let modalFieldsContainer = document.getElementById('modalFieldsContainer');
let currentModelName = "<?= $modelname ?? '' ?>";

// ---------------- Open / Close Modal ----------------
function openModal() {
    stickerModal.style.display = 'flex';
    document.body.style.overflow = "hidden"; // scroll lock
    fetchStickerForm();
}

function closeModal() {
    stickerModal.style.display = 'none';
    document.body.style.overflow = ""; // scroll unlock
}
// Close modal if clicked outside content
stickerModal.addEventListener("click", function(e) {
    if (e.target === stickerModal) {  
        closeModal();
    }
});

// Prevent modal-content click from closing modal
document.querySelector(".modal-content").addEventListener("click", function(e) {
    e.stopPropagation();  
});

// ---------------- Add Modal Field ----------------
function addModalField(name='', value='', inputType='manual', keywordType='variable') {
    const row = document.createElement('div');
    row.className = 'modal-field-row';
    row.style.cssText = `
        display:flex; align-items:center; gap:10px; margin-bottom:12px;
        background:#f7f7f7; padding:8px; border-radius:6px;
        box-shadow:0 1px 3px rgba(0,0,0,0.1)
    `;

    row.innerHTML = `
        <input type="text" class="modal-field-name" placeholder="Field Name" 
               value="${name}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
        <input type="text" class="modal-field-value" placeholder="Value" 
               value="${value}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
        <select class="modal-input-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="manual" ${inputType==='manual'?'selected':''}>Manual</option>
            <option value="qr" ${inputType==='qr'?'selected':''}>From QR</option>
            <option value="datetime" ${inputType==='datetime'?'selected':''}>Date/Time</option>
        </select>
        <select class="modal-keyword-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="constant" ${keywordType==='constant'?'selected':''}>Constant</option>
            <option value="variable" ${keywordType==='variable'?'selected':''}>Variable</option>
        </select>
        <button type="button" onclick="this.closest('.modal-field-row').remove()" 
                style="background:#e74c3c; color:#fff; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;">×</button>
    `;

    modalFieldsContainer.appendChild(row);
}

// ---------------- Fetch Existing Sticker Form ----------------
// async function fetchStickerForm() {
//     modalFieldsContainer.innerHTML = '<p style="text-align:center;color:#555;">⏳ Loading...</p>';
//     try {
//         const res = await fetch("<?= site_url('items/getFields') ?>");
//         const data = await res.json();

//         modalFieldsContainer.innerHTML = '';

//         if (data.status === 'success') {
//             const forms = data.fields.filter(f => f.modelname === currentModelName);
//             if (forms.length > 0) {
//                 const form = forms[0];
//                 const names = form.field_name.split(',').map(s => s.trim());
//                 const values = form.field_value.split(',').map(s => s.trim());
//                 const inputTypes = form.input_type.split(',').map(s => s.trim());
//                 const keywordTypes = form.keyword_type.split(',').map(s => s.trim());

//                 for (let i=0; i<names.length; i++) {
//                     addModalField(names[i], values[i], inputTypes[i]||'manual', keywordTypes[i]||'variable');
//                 }
//             }
//         }
//     } catch (err) {
//         console.error(err);
//         modalFieldsContainer.innerHTML = '<p style="color:red;text-align:center;">⚠ Failed to load fields</p>';
//     }
// }
async function fetchStickerForm() {
    // 🔹 Show loading placeholder
    modalFieldsContainer.innerHTML = '<p style="text-align:center;color:#555;">⏳ Loading...</p>';

    try {
        const res = await fetch("<?= site_url('items/getFields') ?>", {
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            }
        });

        // 🔹 Handle non-200 response
        if (!res.ok) {
            console.error("Server error:", res.status, await res.text());
            modalFieldsContainer.innerHTML = `<p style="color:red;text-align:center;">⚠ Server returned ${res.status}</p>`;
            return;
        }

        // 🔹 Safe JSON parse
        let data;
        try {
            data = await res.json();
        } catch (e) {
            console.error("Invalid JSON from server:", await res.text());
            modalFieldsContainer.innerHTML = `<p style="color:red;text-align:center;">⚠ Invalid JSON received</p>`;
            return;
        }

        // 🔹 Clear previous fields
        modalFieldsContainer.innerHTML = '';

        // 🔹 Check data status
        if (data.status === 'success' && Array.isArray(data.fields) && data.fields.length > 0) {
            const forms = data.fields.filter(f => f.modelname === currentModelName);

            if (forms.length > 0) {
                const form = forms[0];
                const names = (form.field_name || '').split(',').map(s => s.trim());
                const values = (form.field_value || '').split(',').map(s => s.trim());
                const inputTypes = (form.input_type || '').split(',').map(s => s.trim());
                const keywordTypes = (form.keyword_type || '').split(',').map(s => s.trim());

                for (let i = 0; i < names.length; i++) {
                    addModalField(
                        names[i] || '',
                        values[i] || '',
                        inputTypes[i] || 'manual',
                        keywordTypes[i] || 'variable'
                    );
                }
            } else {
                modalFieldsContainer.innerHTML = '<p style="text-align:center;color:#555;">No fields yet for this model.</p>';
            }
        } else {
            modalFieldsContainer.innerHTML = '<p style="text-align:center;color:#555;">No fields available.</p>';
        }
    } catch (err) {
        console.error("Fetch failed:", err);
        modalFieldsContainer.innerHTML = '<p style="color:red;text-align:center;">⚠ Failed to load fields</p>';
    }
}

// ---------------- Save Modal Fields ----------------
async function saveModalFields() {
    //const fieldNames = Array.from(document.querySelectorAll('.modal-field-name')).map(f => f.value.trim()).join(',')if(select.value !== 'manual'){

const fieldNames = Array.from(document.querySelectorAll('.modal-field-name'))
    .map(f => f.value.trim())
    .join(',');
    const fieldValues = Array.from(document.querySelectorAll('.modal-field-value')).map(f => f.value.trim()).join(',');
    const inputTypes = Array.from(document.querySelectorAll('.modal-input-type')).map(f => f.value).join(',');
    const keywordTypes = Array.from(document.querySelectorAll('.modal-keyword-type')).map(f => f.value).join(',');

    try {
        const res = await fetch("<?= site_url('items/saveFields') ?>", {
            method: 'POST',
            // headers: { 
            //     'Content-Type': 'application/json',
            //     'X-Requested-With': 'XMLHttpRequest',
            //     'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
            // },
            headers: {
    "Content-Type": "application/json",
    "X-Requested-With": "XMLHttpRequest",
    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
},

            body: JSON.stringify({
                sticker_id: stickerId,
                modelname: currentModelName,
                field_name: fieldNames,
                field_value: fieldValues,
                input_type: inputTypes,
                keyword_type: keywordTypes,
                user_id: "<?= session()->get('user_id') ?>"
            })
        });

        const data = await res.json();
        if (data.status === 'success') {
            alert(data.message);
            closeModal();
        } else {
            alert('Error: ' + data.message);
        }
    } catch (err) {
        console.error(err);
        alert('Something went wrong while saving!');
    }
}

// ---------------- Page Load & Main Form ----------------
window.onload = () => {
    addField();
};

// ================= Add Field (Main Form) =================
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

// ---------------- Auto Open Modal (via ?open=edit) ----------------
window.addEventListener("DOMContentLoaded", () => {
    const params = new URLSearchParams(window.location.search);
    if (params.get("open") === "edit") {
        document.getElementById("editButton")?.click();
    }
});
</script>


</body>
</html>


