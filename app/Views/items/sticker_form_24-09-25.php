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
<title>Sticker Form with Keyword Type</title>

<style>
/* -------------------- Styles -------------------- */
body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; padding:30px; background:linear-gradient(135deg,#f3f4f6,#e5e7eb);}
.form-container { width:750px; margin:auto; background:#fff; padding:25px 30px; border-radius:12px; box-shadow:0 8px 20px rgba(0,0,0,0.1);}
h2{text-align:center;margin-bottom:25px;font-size:26px;color:#333;font-weight:700;}
.field-row{display:flex;gap:12px;margin-bottom:14px;align-items:center;padding:10px;background:#fdfdfd;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.08);}
.field-row:hover{background:#f3faff;}
select,input[type="text"]{width:100%;padding:10px;box-sizing:border-box;border:1px solid #ddd;border-radius:6px;font-size:14px;}
select:focus,input:focus{border-color:#2196F3;box-shadow:0 0 6px rgba(33,150,243,0.4);outline:none;}
.add-field,.submit-btn{width:100%;padding:12px;margin:12px 0;cursor:pointer;border:none;border-radius:8px;font-size:15px;font-weight:600;}
.add-field{background:linear-gradient(135deg,#43a047,#388e3c);color:#fff;}
.add-field:hover{background:linear-gradient(135deg,#66bb6a,#43a047);}
.submit-btn{background:linear-gradient(135deg,#2196F3,#1976D2);color:#fff;}
.submit-btn:hover{background:linear-gradient(135deg,#42a5f5,#1e88e5);}
.remove-field{background:#e74c3c;color:#fff;border:none;padding:8px 12px;border-radius:6px;cursor:pointer;font-size:14px;}
.remove-field:hover{background:#c0392b;}
.modal{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:none;justify-content:center;align-items:center;z-index:9999;}
.modal.show{display:flex;}
.modal-content{width:650px;background:#fff;border-radius:12px;padding:25px;position:relative;box-shadow:0 10px 25px rgba(0,0,0,0.2);}
.modal-content h3{margin:0 0 20px 0;font-size:20px;font-weight:600;color:#fff;padding:12px 18px;background:linear-gradient(135deg,#2196F3,#1976D2);border-radius:8px;text-align:center;}
.modal-content button{padding:10px 16px;margin:8px 6px 0 0;border:none;border-radius:8px;cursor:pointer;font-weight:600;transition:all 0.3s ease;}
.modal-content button:first-of-type{background:linear-gradient(135deg,#4CAF50,#388E3C);color:#fff;}
.modal-content button:first-of-type:hover{background:linear-gradient(135deg,#66BB6A,#43A047);}
.modal-content button:nth-of-type(2){background:linear-gradient(135deg,#2196F3,#1976D2);color:#fff;}
.modal-content button:nth-of-type(2):hover{background:linear-gradient(135deg,#42A5F5,#1E88E5);}
.modal-content button:last-of-type{background:#e74c3c;color:#fff;}
.modal-content button:last-of-type:hover{background:#c0392b;}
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
  <button type="button" id="editButton" onclick="openModal()">Edit Sticker Form</button>
</div>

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
let currentModelName = <?= json_encode($modelname ?? '') ?>;

// ---------------- Modal ----------------
function openModal(){ stickerModal.style.display='flex'; document.body.style.overflow="hidden"; fetchStickerForm(); }
function closeModal(){ stickerModal.style.display='none'; document.body.style.overflow=""; }
stickerModal.addEventListener("click",(e)=>{ if(e.target===stickerModal) closeModal(); });
document.querySelector(".modal-content").addEventListener("click",(e)=>e.stopPropagation());

// ---------------- Add Field ----------------
function addField(){
    const container = document.getElementById('fieldsContainer');
    const totalFields = container.querySelectorAll('.field-row').length;
    if(totalFields>=maxFields){ alert(`⚠️ Maximum ${maxFields} fields allowed!`); return; }

    const optionsHTML = `<option value="other">Other</option>` + predefinedFields.map(f=>`<option value="${f}">${f}</option>`).join('');

    const newRow = document.createElement('div'); newRow.className='field-row';
    newRow.innerHTML=`
        <div class="field-name">
            <select class="field-name-select" onchange="handleOtherField(this)">
                <option value="">-- Select Field --</option>${optionsHTML}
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
    container.appendChild(newRow); styleRows();
}

function handleOtherField(select){
    if(select.value==='other'){
        const input=document.createElement("input");
        input.type="text"; input.className="field-name-select"; input.placeholder="Enter custom field name";
        input.style.cssText="padding:6px;border:1px solid #ccc;border-radius:4px;width:100%;";
        select.replaceWith(input); input.focus();
    }
}
function removeField(btn){ btn.closest('.field-row').remove(); styleRows(); }
function styleRows(){ document.querySelectorAll('.field-row').forEach((row,index)=>{ row.style.backgroundColor=index%2===0?'#fff':'#f9f9f9'; }); }
function toggleInputMethod(sel){ const row=sel.closest('.field-row'); const inp=row.querySelector('.field-input'); if(sel.value==='datetime'){ inp.value=new Date().toLocaleString(); inp.disabled=true;} else if(sel.value==='qr'){ inp.value=''; inp.placeholder="Will be filled from QR"; inp.disabled=true;} else{ inp.disabled=false; inp.placeholder="Enter value";} }
window.onload=()=>addField();

// ---------------- Modal Fields ----------------
function addModalField(name='', value='', inputType='manual', keywordType='variable'){
    const row=document.createElement('div'); row.className='modal-field-row';
    row.style.cssText="display:flex;align-items:center;gap:10px;margin-bottom:12px;background:#f7f7f7;padding:8px;border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,0.1)";
    row.innerHTML=`
        <input type="text" class="modal-field-name" placeholder="Field Name" value="${name}" style="flex:1;padding:6px 8px;border:1px solid #ccc;border-radius:4px;">
        <input type="text" class="modal-field-value" placeholder="Value" value="${value}" style="flex:1;padding:6px 8px;border:1px solid #ccc;border-radius:4px;">
        <select class="modal-input-type" style="flex:1;padding:6px 8px;border:1px solid #ccc;border-radius:4px;">
            <option value="manual" ${inputType==='manual'?'selected':''}>Manual</option>
            <option value="qr" ${inputType==='qr'?'selected':''}>From QR</option>
            <option value="datetime" ${inputType==='datetime'?'selected':''}>Date/Time</option>
        </select>
        <select class="modal-keyword-type" style="flex:1;padding:6px 8px;border:1px solid #ccc;border-radius:4px;">
            <option value="constant" ${keywordType==='constant'?'selected':''}>Constant</option>
            <option value="variable" ${keywordType==='variable'?'selected':''}>Variable</option>
        </select>
        <button type="button" onclick="this.closest('.modal-field-row').remove()" style="background:#e74c3c;color:#fff;border:none;padding:6px 10px;border-radius:4px;cursor:pointer;">×</button>
    `;
    modalFieldsContainer.appendChild(row);
}

async function fetchStickerForm(){
    modalFieldsContainer.innerHTML='<p style="text-align:center;color:#555;">⏳ Loading...</p>';
    try{
        const res=await fetch("<?= site_url('items/getFields') ?>",{headers:{"X-Requested-With":"XMLHttpRequest"}});
        if(!res.ok){ modalFieldsContainer.innerHTML=`<p style="color:red;text-align:center;">⚠ Server returned ${res.status}</p>`; return; }
        const data=await res.json();
        modalFieldsContainer.innerHTML='';
        if(data.status==='success' && Array.isArray(data.fields)){
            const forms=data.fields.filter(f=>f.modelname===currentModelName);
            if(forms.length>0){
                const form=forms[0];
                const names=(form.field_name||'').split(',').map(s=>s.trim());
                const values=(form.field_value||'').split(',').map(s=>s.trim());
                const inputTypes=(form.input_type||'').split(',').map(s=>s.trim());
                const keywordTypes=(form.keyword_type||'').split(',').map(s=>s.trim());
                for(let i=0;i<names.length;i++) addModalField(names[i]||'',values[i]||'',inputTypes[i]||'manual',keywordTypes[i]||'variable');
            } else { modalFieldsContainer.innerHTML='<p style="text-align:center;color:#555;">No fields yet for this model.</p>'; }
        } else { modalFieldsContainer.innerHTML='<p style="text-align:center;color:#555;">No fields available.</p>'; }
    }catch(err){ modalFieldsContainer.innerHTML='<p style="color:red;text-align:center;">⚠ Failed to load fields</p>'; console.error(err);}
}

async function saveModalFields(){
    const fieldNames=Array.from(document.querySelectorAll('.modal-field-name')).map(f=>f.value.trim()).join(',');
    const fieldValues=Array.from(document.querySelectorAll('.modal-field-value')).map(f=>f.value.trim()).join(',');
    const inputTypes=Array.from(document.querySelectorAll('.modal-input-type')).map(f=>f.value).join(',');
    const keywordTypes=Array.from(document.querySelectorAll('.modal-keyword-type')).map(f=>f.value).join(',');

    if(!fieldNames){ alert("⚠ Please add at least one field before saving."); return; }

    try{
        const res=await fetch("<?= site_url('Items/saveFields') ?>",{
            method:"POST",
            headers:{
                "Content-Type":"application/json",
                "X-Requested-With":"XMLHttpRequest",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || ""
            },
            body: JSON.stringify({
                sticker_id: stickerId,
                modelname: currentModelName,
                field_name: fieldNames,
                field_value: fieldValues,
                input_type: inputTypes,
                keyword_type: keywordTypes,
                user_id: <?= json_encode(session()->get('user_id')) ?>
            }),
            credentials:'include'
        });
        if(!res.ok){ alert("Server returned error: "+res.status); return; }
        const data=await res.json();
        if(data.status==='success'){ alert(data.message); closeModal(); } else { alert("Error: "+data.message); }
    }catch(err){ console.error(err); alert("Something went wrong while saving!"); }
}

// ---------------- Main Form Submit ----------------


function submitForm() {
    const rows = document.querySelectorAll('.field-row');
    const namesSet = new Set();

    // Validate duplicate / empty field names
    for (let row of rows) {
        const name = row.querySelector('.field-name-select')?.value.trim();
        if (!name) { alert("⚠ Field name cannot be empty"); return; }
        if (namesSet.has(name)) { alert(`⚠ Duplicate field name: ${name}`); return; }
        namesSet.add(name);
    }

    // Create FormData
    const formData = new FormData();
    formData.append('sticker_id', '111');
    formData.append('field_name', Array.from(document.querySelectorAll('.field-name-select')).map(r => r.value.trim()).join(","));
    formData.append('field_value', Array.from(document.querySelectorAll('.field-input')).map(r => r.value.trim()).join(","));
    formData.append('input_type', Array.from(document.querySelectorAll('.input-type')).map(r => r.value).join(","));
    formData.append('keyword_type', Array.from(document.querySelectorAll('.keyword-type-select')).map(r => r.value).join(","));
    formData.append('user_id', <?= json_encode(session()->get('user_id')) ?>);
    formData.append('modelname', <?= json_encode($modelname ?? '') ?>);

    // Send to controller
    fetch("<?= site_url('items/saveFields') ?>", {
        method: "POST",
        body: formData,
        credentials: 'include'
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            alert(data.message || "Saved successfully!");
        } else {
            alert("Error: " + (data.message || "Unknown error"));
        }
    })
    .catch(err => {
        console.error("Error:", err);
        alert("Something went wrong while saving!");
    });
}


/*
function submitForm() {
    const rows = document.querySelectorAll('.field-row');
    const namesSet = new Set();

    // Validate duplicate / empty field names
    for (let row of rows) {
        const name = row.querySelector('.field-name-select')?.value.trim();
        if (!name) { alert("⚠ Field name cannot be empty"); return; }
        if (namesSet.has(name)) { alert(`⚠ Duplicate field name: ${name}`); return; }
        namesSet.add(name);
    }

    // Prepare payload (comma-separated strings)
    const payload = {
        sticker_id: '111',
        field_name: Array.from(document.querySelectorAll('.field-name-select')).map(r => r.value.trim()).join(","),
        field_value: Array.from(document.querySelectorAll('.field-input')).map(r => r.value.trim()).join(","),
        input_type: Array.from(document.querySelectorAll('.input-type')).map(r => r.value).join(","),
        keyword_type: Array.from(document.querySelectorAll('.keyword-type-select')).map(r => r.value).join(","),
        user_id: <?= json_encode(session()->get('user_id')) ?>,
        modelname: <?= json_encode($modelname ?? '') ?>
    };

    console.log("🚀 Payload:", payload);

    fetch("<?= site_url('items/saveFields') ?>", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || ""
        },
        body: JSON.stringify(payload),
        credentials: 'include'
    })
    .then(function(res) {
        if (!res.ok) {
            alert("Server error: " + res.status);
            throw new Error("Server error " + res.status);
        }
        return res.json();
    })
    .then(function(data) {
        if (data.status === "success") {
            alert(data.message || "Saved successfully!");
        } else {
            alert("Error: " + (data.message || "Unknown error"));
        }
    })
    .catch(function(err) {
        console.error("Fetch error:", err);
        alert("Something went wrong while saving!");
    });
}*/

/*

function submitForm() {
    const rows = document.querySelectorAll('.field-row');
    const namesSet = new Set();

    // Validate duplicate / empty field names
    for (let row of rows) {
        const name = row.querySelector('.field-name-select')?.value.trim();
        if (!name) {
            alert("⚠ Field name cannot be empty");
            return false; // stop form submission
        }
        if (namesSet.has(name)) {
            alert(`⚠ Duplicate field name: ${name}`);
            return false; // stop form submission
        }
        namesSet.add(name);
    }

    // Prepare hidden inputs to submit as normal form
    const form = document.getElementById('file-form');

    // Remove existing temporary inputs if any
    ['field_name', 'field_value', 'input_type', 'keyword_type', 'sticker_id', 'user_id', 'modelname'].forEach(name => {
        const existing = form.querySelector(`input[name="${name}"]`);
        if (existing) existing.remove();
    });

    // Create hidden inputs with comma-separated values
    const payload = {
        sticker_id: '111',
        field_name: Array.from(document.querySelectorAll('.field-name-select')).map(r => r.value.trim()).join(","),
        field_value: Array.from(document.querySelectorAll('.field-input')).map(r => r.value.trim()).join(","),
        input_type: Array.from(document.querySelectorAll('.input-type')).map(r => r.value).join(","),
        keyword_type: Array.from(document.querySelectorAll('.keyword-type-select')).map(r => r.value).join(","),
        user_id: <?= json_encode(session()->get('user_id')) ?>,
        modelname: <?= json_encode($modelname ?? '') ?>
    };

    for (let key in payload) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = payload[key];
        form.appendChild(input);
    }

    console.log("🚀 Submitting form with payload:", payload);

    // Submit the form normally
    form.submit();
}
*/

</script>
</body>
</html>
