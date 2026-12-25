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
 "Title","Serial No","SL.No", "Product Name", "Company Name", "Model Name", "Batch No", "MRP", "Manufacture Date", "Expiry Date","QRCode", "Barcode", "Capacity", "Output", "Working Range", "Category", "Discount",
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
   <!-- <small <p>Note Add Serial Number from dropdown </p> -->
   <b> <p><small style="color:red; font-size:12px;">(Note: Add Serial Number from dropdown)</small></p></b>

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

const currentUserId = <?= json_encode(session()->get('user_id') ?? '') ?>;
const currentModelName = <?= json_encode($modelname ?? '') ?>;

const predefinedFields = <?= json_encode($predefinedFields) ?>;
const maxFields = 20;

let stickerModal = document.getElementById('stickerModal');
let modalFieldsContainer = document.getElementById('modalFieldsContainer');

let serialStart = 0; // global variable for Serial No


function handleFieldNameChange(select) {
    const row = select.closest('.field-row');
    const input = row.querySelector('.field-input');

    if(select.value === 'Serial No') {
        input.addEventListener('input', () => {
            const val = parseInt(input.value, 10);
            if(!isNaN(val)) serialStart = val; // capture starting serial number
        });
    }

    if(select.value === 'other') {
        const inputField = document.createElement('input');
        inputField.type = 'text';
        inputField.className = "field-name-select";
        inputField.placeholder = "Enter custom field name";
        inputField.style.cssText = "padding:6px; border:1px solid #ccc; border-radius:4px; width:100%;";
        select.replaceWith(inputField);
        inputField.focus();
    }
}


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
// function addModalField(name = '', value = '', inputType = 'manual', keywordType = 'variable', keywordValueType = 'variable', counting = '') {
//     const row = document.createElement('div');
//     row.className = 'modal-field-row';
//     row.style.cssText = `
//         display:flex; align-items:center; gap:10px; margin-bottom:12px;
//         background:#f7f7f7; padding:8px; border-radius:6px;
//         box-shadow:0 1px 3px rgba(0,0,0,0.1)
//     `;

//     // Agar DB me blank aaya to "Title" treat karo
//     let displayName = name === "" ? "Title" : name;

//     // 🔑 Already selected fields in modal (ignore Title)
//     const selectedFields = Array.from(modalFieldsContainer.querySelectorAll('.modal-field-name'))
//         .map(sel => sel.value)
//         .filter(f => f !== "Title"); // ✅ ignore Title

//     // Options generate
//     const optionsHTML = `<option value="">-- Select Field --</option><option value="other">Other</option>` +
//         predefinedFields.map(f => {
//             // Serial No & SL.No mutually exclusive
//             if ((f === 'Serial No' && selectedFields.includes('SL.No')) ||
//                 (f === 'SL.No' && selectedFields.includes('Serial No'))) {
//                 return `<option value="${f}" disabled>${f}</option>`;
//             }
//             // Already selected fields disable (Title ignored)
//             if (selectedFields.includes(f)) {
//                 return `<option value="${f}" disabled>${f}</option>`;
//             }
//             return `<option value="${f}" ${displayName === f ? 'selected' : ''}>${f}</option>`;
//         }).join('');

//     row.innerHTML = `
//         <select class="modal-field-name" onchange="handleModalOtherField(this)" 
//                 style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
//             ${optionsHTML}
//         </select>

//         <select class="modal-keyvalue-type" onchange="handleModalKeywordValueType(this)" 
//                 style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
//             <option value="constant" ${keywordValueType==='constant'?'selected':''}>Constant</option>
//             <option value="variable" ${keywordValueType==='variable'?'selected':''}>Variable Sticker</option>
//             <option value="variable" ${keywordValueType==='variable'?'selected':''}>Variable Batch</option>
//         </select>

//         <input type="text" class="modal-field-value" placeholder="Value" value="${value}" 
//                style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">

//         <select class="modal-keyword-type" onchange="handleModalKeywordType(this)" 
//                 style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
//             <option value="constant" ${keywordType==='constant'?'selected':''}>Constant</option>
//             <option value="variable" ${keywordType==='variable'?'selected':''}>Variable Sticker</option>
//             <option value="variable" ${keywordType==='variable'?'selected':''}>Variable Batch</option>
//         </select>

//         <div class="field-value">
//             <input type="text" class="modal-field-counting" placeholder="Enter Counting" value="${counting}">
//         </div>

//         <select class="modal-input-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
//             <option value="manual" ${inputType==='manual'?'selected':''}>Manual</option>
//             <option value="qr" ${inputType==='qr'?'selected':''}>From QR</option>
//             <option value="datetime" ${inputType==='datetime'?'selected':''}>Date/Time</option>
//         </select>

//         <button type="button" onclick="removeModalField(this)" 
//                 style="background:#e74c3c; color:#fff; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;">×</button>
//     `;

//     modalFieldsContainer.appendChild(row);

//     const fieldNameSelect = row.querySelector('.modal-field-name');
//     const keywordTypeSelect = row.querySelector('.modal-keyword-type');
//     const keywordValueTypeSelect = row.querySelector('.modal-keyvalue-type');

//     handleModalKeywordType(keywordTypeSelect);
//     handleModalKeywordValueType(keywordValueTypeSelect);

//     // Agar field blank ya Title ho to select karo
//     if (displayName === "Title") {
//         fieldNameSelect.value = "Title";
//     } else if (!predefinedFields.includes(displayName)) {
//         handleModalOtherField(fieldNameSelect, displayName);
//     }

//     // Remove button
//     row.querySelector('button').onclick = () => {
//     //     row.remove();
//     //     refreshModalFieldOptions();
//     // };row.querySelector('button').onclick = async () => {
//     const fieldName = row.querySelector('.modal-field-name').value;
//     const modelName = currentModelName; // ensure ye variable global ya defined hai

//     // 1️⃣ Pehle UI se remove karo
//     row.remove();
//     refreshModalFieldOptions();

//     // 2️⃣ Backend se bhi position delete karo (agar fieldName valid hai)
//     if (fieldName && modelName) {
//         try {
//             const res = await fetch("<?= site_url('items/deleteFieldPosition') ?>", {
//                 method: "POST",
//                 headers: { "Content-Type": "application/json" },
//                 body: JSON.stringify({
//                     modelname: modelName,
//                     fieldname: fieldName
//                 })
//             });

//             const data = await res.json();
//             if (data.status === "success") {
//                 console.log(`🗑️ Deleted ${fieldName} from DB positions for ${modelName}`);
//             } else {
//                 console.warn(`⚠️ ${data.message || 'Failed to delete field position'}`);
//             }
//         } catch (err) {
//             console.error("❌ Error deleting field position:", err);
//         }
//     }
// };



//     // Refresh all options after adding
//     refreshModalFieldOptions();
// }
function addModalField(
    name = '',
    value = '',
    inputType = 'manual',
    keywordType = 'variable',
    keywordValueType = 'variable',
    counting = ''
) {
    const row = document.createElement('div');
    row.className = 'modal-field-row';
    row.style.cssText = `
        display:flex; align-items:center; gap:10px; margin-bottom:12px;
        background:#f7f7f7; padding:8px; border-radius:6px;
        box-shadow:0 1px 3px rgba(0,0,0,0.1)
    `;

    const displayName = name.trim() === '' ? 'Title' : name.trim();

    const selectedFields = Array.from(modalFieldsContainer.querySelectorAll('.modal-field-name'))
        .map(sel => sel.value)
        .filter(f => f !== 'Title');

    const optionsHTML = `<option value="">-- Select Field --</option><option value="other">Other</option>` +
        predefinedFields.map(f => {
            if ((f === 'Serial No' && selectedFields.includes('SL.No')) ||
                (f === 'SL.No' && selectedFields.includes('Serial No'))) return `<option value="${f}" disabled>${f}</option>`;
            if (selectedFields.includes(f)) return `<option value="${f}" disabled>${f}</option>`;
            return `<option value="${f}" ${displayName === f ? 'selected' : ''}>${f}</option>`;
        }).join('');

    row.innerHTML = `
        <select class="modal-field-name" onchange="handleModalOtherField(this)" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            ${optionsHTML}
        </select>

        <select class="modal-keyvalue-type" onchange="handleModalKeywordValueType(this)" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="constant" ${keywordValueType==='constant'?'selected':''}>Constant</option>
            <option value="variable" ${keywordValueType==='variable'?'selected':''}>Variable Sticker</option>
            <option value="variable" ${keywordValueType==='variable'?'selected':''}>Variable Batch</option>
        </select>

        <input type="text" class="modal-field-value" placeholder="Value" value="${value}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">

        <select class="modal-keyword-type" onchange="handleModalKeywordType(this)" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="constant" ${keywordType==='constant'?'selected':''}>Constant</option>
            <option value="variable" ${keywordType==='variable'?'selected':''}>Variable Sticker</option>
            <option value="variable" ${keywordType==='variable'?'selected':''}>Variable Batch</option>
        </select>

        <div class="field-value">
            <input type="text" class="modal-field-counting" placeholder="Enter Counting" value="${counting}">
        </div>

        <select class="modal-input-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
            <option value="manual" ${inputType==='manual'?'selected':''}>Manual</option>
            <option value="qr" ${inputType==='qr'?'selected':''}>From QR</option>
            <option value="datetime" ${inputType==='datetime'?'selected':''}>Date/Time</option>
        </select>

        <button type="button" style="background:#e74c3c; color:#fff; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;">×</button>
    `;

    modalFieldsContainer.appendChild(row);

    const fieldNameSelect = row.querySelector('.modal-field-name');
    const keywordTypeSelect = row.querySelector('.modal-keyword-type');
    const keywordValueTypeSelect = row.querySelector('.modal-keyvalue-type');

    handleModalKeywordType(keywordTypeSelect);
    handleModalKeywordValueType(keywordValueTypeSelect);

    if (displayName === 'Title') {
        fieldNameSelect.value = 'Title';
    } else if (!predefinedFields.includes(displayName)) {
        handleModalOtherField(fieldNameSelect, displayName);
    }

    // Remove button functionality
    const removeBtn = row.querySelector('button');
    removeBtn.onclick = async () => {
        const fieldName = fieldNameSelect.value.trim();
        const modelName = currentModelName;

        // Remove from UI
        row.remove();
        refreshModalFieldOptions();

        // Delete from backend
        if (fieldName && modelName) {
            try {
                const res = await fetch("<?= site_url('items/deleteFieldPosition') ?>", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ modelname: modelName, fieldname: fieldName })
                });
                const data = await res.json();
                if (data.status === "success") {
                    console.log(`🗑️ Deleted ${fieldName} positions for ${modelName}`);
                } else {
                    console.warn(`⚠️ ${data.message || 'Failed to delete field position'}`);
                }
            } catch (err) {
                console.error("❌ Error deleting field position:", err);
            }
        }
    };

    refreshModalFieldOptions();
}


// ---------------- Refresh Modal Field Options ----------------
function refreshModalFieldOptions() {
    const rows = modalFieldsContainer.querySelectorAll('.modal-field-row');
    const selectedFields = Array.from(rows)
        .map(r => r.querySelector('.modal-field-name').value)
        .filter(f => f !== "Title"); // ✅ ignore Title for disable logic

    rows.forEach(row => {
        const select = row.querySelector('.modal-field-name');
        const currentValue = select.value;

        Array.from(select.options).forEach(opt => {
            if (opt.value === "" || opt.value === "other") return;

            // ✅ Title can be selected multiple times
            if (opt.value === "Title") {
                opt.disabled = false;
                return;
            }

            // Serial No & SL.No mutually exclusive
            if ((opt.value === 'Serial No' && selectedFields.includes('SL.No') && currentValue !== 'Serial No') ||
                (opt.value === 'SL.No' && selectedFields.includes('Serial No') && currentValue !== 'SL.No')) {
                opt.disabled = true;
            } else if (selectedFields.includes(opt.value) && currentValue !== opt.value) {
                opt.disabled = true;
            } else {
                opt.disabled = false;
            }
        });
    });
}

// ---------------- Remove Modal Field ----------------
function removeModalField(btn) {
    btn.closest('.modal-field-row').remove();
    refreshModalFieldOptions();
}

// function addModalField(name = '', value = '', inputType = 'manual', keywordType = 'variable', keywordValueType = 'variable')
// function addModalField(name = '', value = '', inputType = 'manual', keywordType = 'variable', keywordValueType = 'variable', counting = '')

// {
//     const row = document.createElement('div');
//     row.className = 'modal-field-row';
//     row.style.cssText = `
//         display:flex; align-items:center; gap:10px; margin-bottom:12px;
//         background:#f7f7f7; padding:8px; border-radius:6px;
//         box-shadow:0 1px 3px rgba(0,0,0,0.1)
//     `;

//     // ✅ Show Title in dropdown even if DB has blank
//     let displayName = name === "" ? "Title" : name;

//     // 🔑 Already selected fields in modal
//     const selectedFields = Array.from(modalFieldsContainer.querySelectorAll('.modal-field-name'))
//         .map(sel => sel.value);

//     const optionsHTML = `<option value="">-- Select Field --</option><option value="other">Other</option>` +
//         predefinedFields.map(f => {
//             // Serial No and SL.No mutually exclusive
//             if ((f === 'Serial No' && selectedFields.includes('SL.No')) ||
//                 (f === 'SL.No' && selectedFields.includes('Serial No'))) {
//                 return `<option value="${f}" disabled>${f}</option>`;
//             }
//             // Already selected fields disable
//             if (selectedFields.includes(f)) {
//                 return `<option value="${f}" disabled>${f}</option>`;
//             }
//             return `<option value="${f}" ${displayName === f ? 'selected' : ''}>${f}</option>`;
//         }).join('');

//     row.innerHTML = `
//         <select class="modal-field-name" onchange="handleModalOtherField(this)" 
//                 style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
//             ${optionsHTML}
//         </select>

//         <select class="modal-keyvalue-type" onchange="handleModalKeywordValueType(this)" 
//                 style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
//             <option value="constant" ${keywordValueType==='constant'?'selected':''}>Constant</option>
//             <option value="variable" ${keywordValueType==='variable'?'selected':''}>Variable Sticker</option>
//             <option value="variable" ${keywordValueType==='variable'?'selected':''}>Variable Batch</option>
//         </select>

//         <input type="text" class="modal-field-value" placeholder="Value" value="${value}" 
//                style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">

//         <select class="modal-keyword-type" onchange="handleModalKeywordType(this)" 
//                 style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
//             <option value="constant" ${keywordType==='constant'?'selected':''}>Constant</option>
//             <option value="variable" ${keywordType==='variable'?'selected':''}>Variable Sticker</option>
//             <option value="variable" ${keywordType==='variable'?'selected':''}>Variable Bacth</option>
//         </select>
// <div class="field-value">
//     <input type="text" class="modal-field-counting" placeholder="Enter Counting" value="${counting}">
// </div>


//         <select class="modal-input-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
//             <option value="manual" ${inputType==='manual'?'selected':''}>Manual</option>
//             <option value="qr" ${inputType==='qr'?'selected':''}>From QR</option>
//             <option value="datetime" ${inputType==='datetime'?'selected':''}>Date/Time</option>
//         </select>

//         <button type="button" onclick="removeModalField(this)" 
//                 style="background:#e74c3c; color:#fff; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;">×</button>
//     `;

//     modalFieldsContainer.appendChild(row);

//     const fieldNameSelect = row.querySelector('.modal-field-name');
//     const keywordTypeSelect = row.querySelector('.modal-keyword-type');
//     const keywordValueTypeSelect = row.querySelector('.modal-keyvalue-type');

//     handleModalKeywordType(keywordTypeSelect);
//     handleModalKeywordValueType(keywordValueTypeSelect);

//     if (displayName === "Title") {
//         fieldNameSelect.value = "Title";
//     } else if (!predefinedFields.includes(displayName)) {
//         handleModalOtherField(fieldNameSelect, displayName);
//     }

//     // 🔄 Update all modal dropdowns when a field is removed
//     row.querySelector('button').onclick = () => {
//         row.remove();
//         refreshModalFieldOptions();
//     };
// }

// 🔄 Function to refresh all modal dropdowns for mutually exclusive
// function refreshModalFieldOptions() {
//     const rows = modalFieldsContainer.querySelectorAll('.modal-field-row');
//     const selectedFields = Array.from(rows).map(r => r.querySelector('.modal-field-name').value);

//     rows.forEach(row => {
//         const select = row.querySelector('.modal-field-name');
//         const currentValue = select.value;

//         Array.from(select.options).forEach(opt => {
//             if (opt.value === "" || opt.value === "other") return;

//             // Serial No & SL.No mutually exclusive
//             if ((opt.value === 'Serial No' && selectedFields.includes('SL.No') && currentValue !== 'Serial No') ||
//                 (opt.value === 'SL.No' && selectedFields.includes('Serial No') && currentValue !== 'SL.No')) {
//                 opt.disabled = true;
//             } else if (selectedFields.includes(opt.value) && currentValue !== opt.value) {
//                 opt.disabled = true;
//             } else {
//                 opt.disabled = false;
//             }
//         });
//     });
// }


// ✅ Remove button helper
// function removeModalField(btn) {
//     btn.closest('.modal-field-row').remove();
//     refreshModalFieldOptions();
// }

function handleModalOtherField(selectEl, presetValue = '') {
    const row = selectEl.closest('.modal-field-row');

    if (selectEl.value === 'other' || presetValue) {
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'modal-field-name';
        input.placeholder = "Enter custom field name";
        input.value = presetValue || '';
        input.style.cssText = "flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;";

        selectEl.replaceWith(input);

        // ✅ Apply current KEYWORD VALUE TYPE
        const keywordValueTypeSelect = row.querySelector('.modal-keyvalue-type');
        if (keywordValueTypeSelect.value === 'constant') {
            input.setAttribute("disabled", "true");
            input.style.backgroundColor = "#e0e0e0";
        }

        input.focus();
    }
}

// ✅ Controls VALUE input
function handleModalKeywordType(selectEl) {
    const row = selectEl.closest('.modal-field-row');
    const inputValue = row.querySelector('.modal-field-value');

    if (selectEl.value === "constant") {
        inputValue.setAttribute("disabled", "true");
        inputValue.style.backgroundColor = "#e0e0e0";
    } else {
        inputValue.removeAttribute("disabled");
        inputValue.style.backgroundColor = "#fff";
    }
}

// ✅ Controls NAME input
function handleModalKeywordValueType(selectEl) {
    const row = selectEl.closest('.modal-field-row');
    const inputName = row.querySelector('.modal-field-name');

    if (selectEl.value === "constant") {
        inputName.setAttribute("disabled", "true");
        inputName.style.backgroundColor = "#e0e0e0";
    } else {
        inputName.removeAttribute("disabled");
        inputName.style.backgroundColor = "#fff";
    }
}

async function fetchStickerForm() {
    modalFieldsContainer.innerHTML = '<p style="text-align:center;color:#555;">⏳ Loading...</p>';

    try {
        const res = await fetch("<?= site_url('items/getFields') ?>", {
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });

        if (!res.ok) {
            const text = await res.text();
            console.error("Server error:", res.status, text);
            modalFieldsContainer.innerHTML = `<p style="color:red;text-align:center;">⚠ Server returned ${res.status}</p>`;
            return;
        }

        let data;
        try {
            data = await res.json();
        } catch (e) {
            console.error("Invalid JSON:", await res.text());
            modalFieldsContainer.innerHTML = `<p style="color:red;text-align:center;">⚠ Invalid JSON received</p>`;
            return;
        }

        modalFieldsContainer.innerHTML = '';

        if (data.status === 'success' && Array.isArray(data.fields) && data.fields.length > 0) {
            // ✅ Filter only current model
            const forms = data.fields.filter(f => f.modelname === currentModelName);

            if (forms.length > 0) {
                const form = forms[0];

                const names = (form.field_name || '').split(',');
                const values = (form.field_value || '').split(',');
                const inputTypes = (form.input_type || '').split(',');
                const keywordTypes = (form.keyword_type || '').split(',');
                const keywordValueTypes = (form.keyword_value_type || '').split(',');
                const countings = (form.counting || '').split(',');   // ✅ NEW
                const fieldXs = (form.field_x || '').toString().split(','); // ✅ NEW
                const fieldYs = (form.field_y || '').toString().split(','); // ✅ NEW
                const positions = (form.position || '').toString().split(','); // ✅ NEW

                const maxLen = Math.max(
                    names.length,
                    values.length,
                    inputTypes.length,
                    keywordTypes.length,
                    keywordValueTypes.length,
                    countings.length,
                    fieldXs.length,
                    fieldYs.length,
                    positions.length
                );

                for (let i = 0; i < maxLen; i++) {
                    let fieldName = names[i] ? names[i].trim() : '';

                    // ✅ Agar DB me blank aaya hai to usko "Title" treat karo
                    if (!fieldName) {
                        fieldName = "Title";
                    }

                    addModalField(
                        fieldName,
                        values[i] ? values[i].trim() : '',
                        inputTypes[i] ? inputTypes[i].trim() : 'manual',
                        keywordTypes[i] ? keywordTypes[i].trim() : 'variable',
                        keywordValueTypes[i] ? keywordValueTypes[i].trim() : 'variable',
                        countings[i] ? countings[i].trim() : '',   // ✅ new param
                        fieldXs[i] ? parseInt(fieldXs[i]) : 0,     // ✅ new param
                        fieldYs[i] ? parseInt(fieldYs[i]) : 0,     // ✅ new param
                        positions[i] ? parseInt(positions[i]) : 0  // ✅ new param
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

// async function saveModalFields() {
//     const fieldRows = document.querySelectorAll('.modal-field-row');

//     if (fieldRows.length === 0) {
//         alert("⚠ Add at least one field before saving!");
//         return;
//     }

//     const fieldNames = [];
//     const fieldValues = [];
//     const countings = [];  // 👈 NEW
//     const inputTypes = [];
//     const keywordTypes = [];
//     const keywordValueTypes = [];

//     const namesSet = new Set();
//     for (let row of fieldRows) {
//         let name = row.querySelector('.modal-field-name')?.value.trim() || '';
//         const value = row.querySelector('.modal-field-value')?.value.trim() || '';
//         const counting = row.querySelector('.modal-field-counting')?.value.trim() || '';  // 👈 NEW
//         const inputType = row.querySelector('.modal-input-type')?.value || 'manual';
//         const keywordType = row.querySelector('.modal-keyword-type')?.value || 'variable';
//         const keywordValueType = row.querySelector('.modal-keyvalue-type')?.value || 'variable';

//         if (!name) {
//             alert("⚠ Field Name cannot be empty!");
//             row.querySelector('.modal-field-name').focus();
//             return;
//         }

//         if (namesSet.has(name)) {
//             alert(`⚠ Duplicate field name: ${name}`);
//             row.querySelector('.modal-field-name').focus();
//             return;
//         }

//         namesSet.add(name);

//         fieldNames.push(name);
//         fieldValues.push(value);
//         countings.push(counting);   // 👈 add to array
//         inputTypes.push(inputType);
//         keywordTypes.push(keywordType);
//         keywordValueTypes.push(keywordValueType);
//     }

//     const payload = {
//         modelname: currentModelName || '',
//         user_id: currentUserId,
//         field_name: fieldNames.join(','),
//         field_value: fieldValues.join(','),
//         counting: countings.join(','),   // 👈 include in payload
//         input_type: inputTypes.join(','),
//         keyword_type: keywordTypes.join(','),
//         keyword_value_type: keywordValueTypes.join(',')
//     };

//     console.log("🚀 Payload to saveFields:", payload);

//     try {
//         const res = await fetch("<?= site_url('items/saveFields') ?>", {
//             method: "POST",
//             headers: {
//                 "Content-Type": "application/json",
//                 "X-Requested-With": "XMLHttpRequest",
//                 "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
//             },
//             body: JSON.stringify(payload)
//         });

//         const data = await res.json();
//         console.log("✅ Response:", data);

//         if (data.status === "success") {
//             alert(data.message || "Fields saved successfully!");
//             closeModal();
//         } else {
//             alert("❌ Error: " + (data.message || "Unknown error"));
//         }

//     } catch (err) {
//         console.error("🔥 Save failed:", err);
//         alert("Something went wrong while saving!");
//     }
// }
async function saveModalFields() {
    const fieldRows = document.querySelectorAll('.modal-field-row');

    if (fieldRows.length === 0) {
        alert("⚠ Add at least one field before saving!");
        return;
    }

    const fieldNames = [];
    const fieldValues = [];
    const countings = [];
    const inputTypes = [];
    const keywordTypes = [];
    const keywordValueTypes = [];

    const namesSet = new Set();
    for (let row of fieldRows) {
        let name = row.querySelector('.modal-field-name')?.value.trim() || '';
        const value = row.querySelector('.modal-field-value')?.value.trim() || '';
        const counting = row.querySelector('.modal-field-counting')?.value.trim() || '';
        const inputType = row.querySelector('.modal-input-type')?.value || 'manual';
        const keywordType = row.querySelector('.modal-keyword-type')?.value || 'variable';
        const keywordValueType = row.querySelector('.modal-keyvalue-type')?.value || 'variable';

        if (!name) {
            alert("⚠ Field Name cannot be empty!");
            row.querySelector('.modal-field-name').focus();
            return;
        }

        // ✅ Duplicate check ignoring Title
        if (name !== "Title" && namesSet.has(name)) {
            alert(`⚠ Duplicate field name: ${name}`);
            row.querySelector('.modal-field-name').focus();
            return;
        }

        if (name !== "Title") namesSet.add(name);

        fieldNames.push(name);
        fieldValues.push(value);
        countings.push(counting);
        inputTypes.push(inputType);
        keywordTypes.push(keywordType);
        keywordValueTypes.push(keywordValueType);
    }

    const payload = {
        modelname: currentModelName || '',
        user_id: currentUserId,
        field_name: fieldNames.join(','),
        field_value: fieldValues.join(','),
        counting: countings.join(','),
        input_type: inputTypes.join(','),
        keyword_type: keywordTypes.join(','),
        keyword_value_type: keywordValueTypes.join(',')
    };

    console.log("🚀 Payload to saveFields:", payload);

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

        const data = await res.json();
        console.log("✅ Response:", data);

        if (data.status === "success") {
            alert(data.message || "Fields saved successfully!");
            closeModal();
        } else {
            alert("❌ Error: " + (data.message || "Unknown error"));
        }

    } catch (err) {
        console.error("🔥 Save failed:", err);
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

    // ✅ Pehle se select hua fields check karna
    const selectedFields = Array.from(container.querySelectorAll('.field-name-select'))
        .map(sel => sel.value);

    // Options me mutually exclusive check
    const optionsHTML = `<option value="">-- Select Field --</option><option value="other">Other</option>` +
        predefinedFields.map(f => {
            // Serial No aur SL.No mutually exclusive
            if ((f === 'Serial No' && selectedFields.includes('SL.No')) ||
                (f === 'SL.No' && selectedFields.includes('Serial No'))) {
                return `<option value="${f}" disabled>${f}</option>`;
            }
            // Agar already select ho chuka to disable
            if (selectedFields.includes(f)) {
                return `<option value="${f}" disabled>${f}</option>`;
            }
            return `<option value="${f}">${f}</option>`;
        }).join('');

    newRow.innerHTML = `
        <div class="field-name">
            <select class="field-name-select" onchange="handleOtherField(this); refreshFieldOptions();">
                ${optionsHTML}
            </select>
        </div>

        <div class="keyword-value-type">
            <select class="keyword-value-type-select" onchange="handleKeywordValueType(this)">
                <option value="constant">Constant</option>
                <option value="variable" selected>Variable Sticker</option>
                <option value="variable" selected>Variable Batch</option>
            </select>
        </div>
     
        <div class="field-value">
            <input type="text" class="field-input" placeholder="Enter value">
        </div>

        <div class="keyword-type">
            <select class="keyword-type-select" onchange="handleKeywordType(this)">
                <option value="constant">Constant</option>
                <option value="variable" selected>Variable Sticker</option>
                   <option value="variable" selected>Variable</option>
            </select>
        </div>
<div class="field-value">
    <input type="text" class="field-counting" placeholder="Enter Counting">
</div>


        <div class="input-method">
            <select class="input-type" onchange="toggleInputMethod(this)">
                <option value="manual">Manual Entry</option>
                <option value="qr">From QR</option>
                <option value="datetime">Date/Time</option>
            </select>
        </div>

        <button type="button" class="remove-field">×</button>
    `;

    container.appendChild(newRow);
    styleRows();

    // ✅ Attach remove button event
    newRow.querySelector('.remove-field').addEventListener('click', function() {
        this.closest('.field-row').remove();
        refreshFieldOptions(); // dropdown refresh for mutual exclusion
    });

    // ✅ Initial checks
    handleKeywordType(newRow.querySelector('.keyword-type-select'));
    handleKeywordValueType(newRow.querySelector('.keyword-value-type-select'));

    // 🔄 Refresh dropdown options for mutual exclusion
    refreshFieldOptions();
}

// 🔹 Function to refresh all field dropdowns for mutually exclusive selection
// function refreshFieldOptions() {
//     const container = document.getElementById('fieldsContainer');
//     const rows = container.querySelectorAll('.field-row');
//     const selectedFields = Array.from(rows).map(r => r.querySelector('.field-name-select').value);

//     rows.forEach(row => {
//         const select = row.querySelector('.field-name-select');
//         const currentValue = select.value;

//         Array.from(select.options).forEach(opt => {
//             if (opt.value === "" || opt.value === "other") return;

//             // Serial No & SL.No mutually exclusive
//             if ((opt.value === 'Serial No' && selectedFields.includes('SL.No') && currentValue !== 'Serial No') ||
//                 (opt.value === 'SL.No' && selectedFields.includes('Serial No') && currentValue !== 'SL.No')) {
//                 opt.disabled = true;
//             } else if (selectedFields.includes(opt.value) && currentValue !== opt.value) {
//                 opt.disabled = true;
//             } else {
//                 opt.disabled = false;
//             }
//         });
//     });
// }
function refreshFieldOptions() {
    const container = document.getElementById('fieldsContainer');
    const rows = container.querySelectorAll('.field-row');
    const selectedFields = Array.from(rows).map(r => r.querySelector('.field-name-select').value);

    rows.forEach(row => {
        const select = row.querySelector('.field-name-select');
        const currentValue = select.value;

        Array.from(select.options).forEach(opt => {
            if (opt.value === "" || opt.value === "other") return;

            // ✅ Title ko multiple select allow
            if (opt.value === "Title") {
                opt.disabled = false;
                return;
            }

            // Serial No & SL.No mutually exclusive
            if ((opt.value === 'Serial No' && selectedFields.includes('SL.No') && currentValue !== 'Serial No') ||
                (opt.value === 'SL.No' && selectedFields.includes('Serial No') && currentValue !== 'SL.No')) {
                opt.disabled = true;
            } else if (selectedFields.includes(opt.value) && currentValue !== opt.value) {
                opt.disabled = true;
            } else {
                opt.disabled = false;
            }
        });
    });
}



// ✅ Controls FIELD NAME dropdown
function handleKeywordValueType(selectEl) {
    const row = selectEl.closest('.field-row');
    const fieldNameSelect = row.querySelector('.field-name-select');

    if (selectEl.value === "constant") {
        fieldNameSelect.setAttribute("disabled", "true");
        fieldNameSelect.style.backgroundColor = "#e0e0e0"; // grey
    } else {
        fieldNameSelect.removeAttribute("disabled");
        fieldNameSelect.style.backgroundColor = "#fff";
    }
}

// ✅ Keyword Type handler
function handleKeywordType(selectEl) {
    const row = selectEl.closest('.field-row');
    const input = row.querySelector('.field-input');

    if (selectEl.value === "constant") {
        input.setAttribute("disabled", "true");
        input.style.backgroundColor = "#e0e0e0"; // grey
    } else {
        input.removeAttribute("disabled");
        input.style.backgroundColor = "#fff"; // normal white
    }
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


// async function submitForm() {
//     const rows = document.querySelectorAll('.field-row');
//     const namesSet = new Set();

//     for (let row of rows) {
//         const nameInput = row.querySelector('.field-name-select');
//         const name = nameInput?.value?.trim() || '';

//         if (!name) { 
//             alert("⚠ Field name cannot be empty"); 
//             nameInput.focus();
//             return; 
//         }

//         if (namesSet.has(name)) { 
//             alert(`⚠ Duplicate field name: ${name}`); 
//             nameInput.focus();
//             return; 
//         }

//         namesSet.add(name);
//     }

//     const mainRows = Array.from(rows).map(row => ({
//         name: row.querySelector('.field-name-select')?.value?.trim() || '',
//         value: row.querySelector('.field-input')?.value?.trim() || '',
//         counting: row.querySelector('.field-counting')?.value?.trim() || '',
//         input_type: row.querySelector('.input-type')?.value || 'manual',
//         keyword_type: row.querySelector('.keyword-type-select')?.value || 'variable',
//         keyword_value_type: row.querySelector('.keyword-value-type-select')?.value || 'variable'
       
//     }));

//     const payload = {
//         modelname: currentModelName || '',
//         user_id: currentUserId,
//         field_name: mainRows.map(r => r.name).join(","),
//         field_value: mainRows.map(r => r.value).join(","),
//          counting: mainRows.map(r => r.counting).join(","),
//         input_type: mainRows.map(r => r.input_type).join(","),
//         keyword_type: mainRows.map(r => r.keyword_type).join(","),
//         keyword_value_type: mainRows.map(r => r.keyword_value_type).join(",")
//     };

//     console.log("🚀 Payload ready to send:", payload);

//     try {
//         const res = await fetch("<?= site_url('items/saveFields') ?>", {
//             method: "POST",
//             headers: {
//                 "Content-Type": "application/json",
//                 "X-Requested-With": "XMLHttpRequest",
//                 "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
//             },
//             body: JSON.stringify(payload)
//         });

//         if (!res.ok) { 
//             const text = await res.text();
//             console.error("❌ Server error:", res.status, text);
//             alert("Server error: " + res.status);
//             return; 
//         }

//         const data = await res.json();
//         console.log("✅ Response from server:", data);

//         if (data.status === "success") {
//             alert(data.message || "Fields saved successfully!");
//         } else {
//             alert("⚠ Error: " + (data.message || "Unknown error"));
//         }

//     } catch (err) {
//         console.error("🔥 Fetch failed:", err);
//         alert("Something went wrong while saving!");
//     }
// }

async function submitForm() {
    const rows = document.querySelectorAll('.field-row');
    const namesSet = new Set();

    for (let row of rows) {
        const nameInput = row.querySelector('.field-name-select');
        const name = nameInput?.value?.trim() || '';

        if (!name) { 
            alert("⚠ Field name cannot be empty"); 
            nameInput.focus();
            return; 
        }

        // ✅ Duplicate check ignoring Title
        if (name !== "Title" && namesSet.has(name)) { 
            alert(`⚠ Duplicate field name: ${name}`); 
            nameInput.focus();
            return; 
        }

        if (name !== "Title") namesSet.add(name);
    }

    const mainRows = Array.from(rows).map(row => ({
        name: row.querySelector('.field-name-select')?.value?.trim() || '',
        value: row.querySelector('.field-input')?.value?.trim() || '',
        counting: row.querySelector('.field-counting')?.value?.trim() || '',
        input_type: row.querySelector('.input-type')?.value || 'manual',
        keyword_type: row.querySelector('.keyword-type-select')?.value || 'variable',
        keyword_value_type: row.querySelector('.keyword-value-type-select')?.value || 'variable'
    }));

    const payload = {
        modelname: currentModelName || '',
        user_id: currentUserId,
        field_name: mainRows.map(r => r.name).join(","),
        field_value: mainRows.map(r => r.value).join(","),
        counting: mainRows.map(r => r.counting).join(","),
        input_type: mainRows.map(r => r.input_type).join(","),
        keyword_type: mainRows.map(r => r.keyword_type).join(","),
        keyword_value_type: mainRows.map(r => r.keyword_value_type).join(",")
    };

    console.log("🚀 Payload ready to send:", payload);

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

        if (!res.ok) { 
            const text = await res.text();
            console.error("❌ Server error:", res.status, text);
            alert("Server error: " + res.status);
            return; 
        }

        const data = await res.json();
        console.log("✅ Response from server:", data);

        if (data.status === "success") {
            alert(data.message || "Fields saved successfully!");
        } else {
            alert("⚠ Error: " + (data.message || "Unknown error"));
        }

    } catch (err) {
        console.error("🔥 Fetch failed:", err);
        alert("Something went wrong while saving!");
    }
}

</script>

</body>
</html>


