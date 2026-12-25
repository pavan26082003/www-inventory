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
        "Title",
        "Serial No",
        "SL.No",
        "Product Name",
        "Company Name",
        "Model Name",
        "Batch No",
        "MRP",
        "Manufacture Date",
        "Expiry Date",
        "QRCode",
        "Barcode",
        "Capacity",
        "Output",
        "Working Range",
        "Category",
        "Discount",
        "Location",
        "Supplier",
        "Description",
        "Notes",
        "Status",
        "Customer Name",
        "Order No",
        "Invoice No",
        "Packing Type",
        "Delivery Date",
        "Address"
    ];
    ?>
 <!DOCTYPE html>
 <html lang="en">

 <head>
     <meta charset="UTF-8">
     <meta name="csrf-token" content="<?= csrf_hash() ?>">
     <link rel="icon" href="data:,">


     <title>Form edit</title>

     <style>
         /* Global */
         body {
             background: #f3f4f6;
             font-family: 'Inter', sans-serif;
             position: relative;

         }

         .modal {
             display: flex;
             justify-content: center;
             align-items: center;
             padding: 80px 20px;
         }

         /* Modal Card */

         .modal-content {
             width: 1000px;
             background: #ffffff;
             border-radius: 16px;
             padding: 40px;

             box-shadow:
                 0 40px 80px rgba(0, 0, 0, 0.18),
                 0 15px 30px rgba(0, 0, 0, 0.08);

             transform: translateY(40px) scale(0.95);
             opacity: 0;

             transition:
                 transform 0.5s cubic-bezier(.16, 1, .3, 1),
                 opacity 0.4s ease;
         }

         /* When modal opens */
         .modal.show .modal-content {
             transform: translateY(0) scale(1);
             opacity: 1;
         }

         .modal-content input,
         .modal-content select {
             width: 100%;
             background: #f9fafb;
             border: 1px solid #e5e7eb;
             border-radius: 8px;
             padding: 8px 12px;
             font-size: 14px;
             transition: all 0.2s ease;
         }

         .modal-content input:focus,
         .modal-content select:focus {
             border-color: #7c3aed;
             box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.15);
             outline: none;
         }

         /* Header */
         .modal-header {
             display: flex;
             justify-content: space-between;
             align-items: center;
             margin-bottom: 18px;
         }

         .modal-header h1 {
             margin: 0;
             font-size: 28px;
             font-weight: 600;
             color: #1f2937;
         }

         .modal-badge {
             font-size: 12px;
             font-weight: 500;
             padding: 6px 14px;

             color: #6d28d9;

             background: linear-gradient(135deg,
                     #f5f3ff,
                     #ede9fe);

             border: 1px solid #ddd6fe;

             border-radius: 8px;

             letter-spacing: 0.3px;
             box-shadow: 0 4px 12px rgba(109, 40, 217, 0.08);
         }



         /* Divider */
         .modal-divider {
             border: none;
             border-top: 1px solid #e5e7eb;
             margin: 20px 0;
         }

         /* Button Row */
         .modal-button-row {
             display: flex;
             gap: 12px;
             align-items: center;
             justify-content: flex-end;
             flex-wrap: wrap;
         }

         /*  Field Rows */
         .field-row {
             display: flex;
             gap: 12px;
             margin-bottom: 14px;
             align-items: center;
             padding: 10px;
             background: #fdfdfd;
             border-radius: 8px;
             box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
             transition: background 0.3s;
         }

         .field-row:hover {
             background: #f3faff;
         }

         .field-name,
         .field-value,
         .input-method,
         .keyword-type {
             flex: 1;
         }

         /* Remove Button */
         .btn-delete {
             background: transparent;
             border: none;

             width: 28px;
             height: 28px;

             display: flex;
             align-items: center;
             justify-content: center;

             color: #9ca3af;
             /* soft grey */

             font-size: 18px;
             font-weight: 500;

             cursor: pointer;
             border-radius: 6px;

             transition: all 0.2s ease;
         }

         .btn-delete:hover {
             color: #dc2626;
             background: rgba(220, 38, 38, 0.06);
         }

         .btn-delete:active {
             transform: scale(0.92);
         }

         /* Base Button */
         .btn {
             padding: 8px 18px;
             border-radius: 8px;
             font-size: 13px;
             font-weight: 500;
             border: none;
             cursor: pointer;
             transition: all 0.2s ease;
             font-family: 'Inter', sans-serif;
         }

         .action-button {
             padding: 8px 18px;
             border-radius: 8px;
             font-size: 13px;
             font-weight: 500;
             text-decoration: none;
             text-align: center;
             transition: all 0.3s ease;
             letter-spacing: 0.3px;
             display: inline-flex;
             align-items: center;
             justify-content: center;
             gap: 10px;
         }

         /* Primary */
         .btn-primary {
             background: #1a73e8;
             color: #fff;
         }

         .btn-primary:hover {
             background: #1669c1;
             box-shadow: 0 4px 12px rgba(26, 115, 232, 0.25);
         }

         /* Secondary */
         .btn-secondary {
             background: #f3f4f6;
             color: #1f2937;
             border: 1px solid #e5e7eb;
         }

         .btn-secondary:hover {
             background: #e5e7eb;
         }

         /* Danger */
         .btn-danger {
             background: #fee2e2;
             color: #b91c1c;
             border: 1px solid #fecaca;
         }

         .btn-danger:hover {
             background: #fecaca;
         }

         .print-button {
             background: linear-gradient(135deg, #0f172a, #1e293b);
             color: #ffffff;
             box-shadow: 0 12px 30px rgba(15, 23, 42, 0.25);
         }

         .print-button:hover {
             box-shadow: 0 18px 40px rgba(15, 23, 42, 0.35);
         }

         /* Animation */
         @keyframes slideIn {
             from {
                 transform: translateY(-20px);
                 opacity: 0;
             }

             to {
                 transform: translateY(0);
                 opacity: 1;
             }
         }

         .toast-container {
             position: fixed;
             bottom: 28px;
             right: 28px;
             display: flex;
             flex-direction: column;
             gap: 12px;
             z-index: 99999;
         }

         .toast {
             position: relative;
             display: flex;
             align-items: center;
             gap: 10px;
             width: auto;
             max-width: 160px;
             min-width: 120px;

             padding: 10px 14px;

             border-radius: 12px;

             background: #ffffff;

             box-shadow:
                 0 12px 30px rgba(0, 0, 0, 0.08),
                 0 4px 10px rgba(0, 0, 0, 0.04);

             border: 1px solid #f1f1f1;

             font-family: 'Inter', sans-serif;

             transform: translateX(30px);
             opacity: 0;
             transition: all 0.25s ease;

             overflow: hidden;
         }

         .toast.show {
             transform: translateX(0);
             opacity: 1;
         }

         .toast.hide {
             transform: translateX(30px);
             opacity: 0;
         }

         /* Icon */
         .toast-icon {
             font-size: 14px;
             font-weight: 600;
         }

         /* Text */
         .toast-content {
             flex: 1;
             font-size: 13px;
             font-weight: 500;
             color: #374151;
         }

         /* Close */
         .toast-close {
             font-size: 14px;
             color: #9ca3af;
             cursor: pointer;
             transition: 0.2s ease;
         }

         .toast-close:hover {
             color: #111827;
         }

         /* Subtle type color (icon only) */
         .toast.info .toast-icon {
             color: #3b82f6;
         }

         .toast.success .toast-icon {
             color: #16a34a;
         }

         .toast.error .toast-icon {
             color: #dc2626;
         }

         /* Gray background progress fill */
         .toast-progress {
             position: absolute;
             bottom: 0;
             left: 0;
             height: 3px;
             width: 100%;
             background: #f3f4f6;
         }

         .toast-progress-bar {
             height: 100%;
             width: 100%;
             /* background: #d1d5db; normal gray */
             background: linear-gradient(90deg,
                     #2563eb,
                     #6d28d9,
                     #1f2937);
             transition: width linear;
         }

         .empty-state {
             display: flex;
             flex-direction: column;
             align-items: center;
             justify-content: center;
             padding: 60px 20px;
             text-align: center;
             animation: fadeEmpty 0.4s ease;
         }

         .empty-state img {
             width: 120px;
             opacity: 0.8;
         }

         .empty-state p {
             font-size: 15px;
             font-weight: 500;
             color: #6b7280;
             letter-spacing: 0.3px;
             margin: 0;
         }

         @keyframes fadeEmpty {
             from {
                 opacity: 0;
                 transform: translateY(10px);
             }

             to {
                 opacity: 1;
                 transform: translateY(0);
             }
         }
     </style>
 </head>

 <body>

     <!-- Modal -->
     <div id="stickerModal" class="modal">
         <div class="modal-content">

             <div class="modal-header">
                 <h1>Sticker Form</h1>
                 <span class="modal-badge"><?= esc($modelname ?? '') ?></span>
             </div>

             <div id="modalFieldsContainer"></div>
             <!-- Empty State -->
             <div id="emptyState" class="empty-state" style="display:none;">
                 <img src="<?= base_url('files/sticker-images/no_fields_img.svg/') ?>" alt="no fields image">
                 <p>No fields yet, please add fields</p>
             </div>

             <hr class="modal-divider">

             <div class="modal-button-row">
                 <button type="button" class="btn btn-secondary" onclick="addModalField()">+ Add Field</button>
                 <button type="button" class="btn btn-primary" onclick="saveModalFields()">Save</button>
                 <!-- Label Designer -->
                 <a href="<?= site_url(
                                'items/sticker_print/' . $id .
                                    '?modelno=' . urlencode($modelno) .
                                    '&modelname=' . urlencode($modelname) .
                                    '&category=' . urlencode($category)
                            ) ?>"
                     class="action-button print-button"
                     id="stickerPrintBtn">

                     <!-- Bootstrap Icon: pencil-square -->
                     <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-pencil-square" viewBox="0 0 16 16">
                         <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z" />
                         <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5z" />
                     </svg>
                     Label Designer
                 </a>
             </div>

         </div>
     </div>





     <!-- Fabric.js CDN -->
     <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.2.4/fabric.min.js"></script>

     <script>
         // global toast function

         (function() {

             function createContainer() {
                 let container = document.querySelector(".toast-container");
                 if (!container) {
                     container = document.createElement("div");
                     container.className = "toast-container";
                     document.body.appendChild(container);
                 }
                 return container;
             }

             function getIcon(type) {
                 switch (type) {
                     case "success":
                         return "✓";
                     case "error":
                         return "✕";
                     default:
                         return "i";
                 }
             }

             window.showToast = function(message, type = "info", duration = 3000) {

                 const container = createContainer();

                 const toast = document.createElement("div");
                 toast.className = `toast ${type}`;

                 toast.innerHTML = `
                                <div class="toast-icon">${getIcon(type)}</div>
                                <div class="toast-content">${message}</div>
                                <div class="toast-close">&times;</div>
                                <div class="toast-progress">
                                    <div class="toast-progress-bar"></div>
                                </div>
                            `;

                 container.appendChild(toast);

                 const progressBar = toast.querySelector(".toast-progress-bar");

                 setTimeout(() => {
                     toast.classList.add("show");
                     progressBar.style.transitionDuration = duration + "ms";
                     progressBar.style.width = "0%";
                 }, 20);

                 const timeout = setTimeout(() => removeToast(toast), duration);

                 toast.querySelector(".toast-close").onclick = () => {
                     clearTimeout(timeout);
                     removeToast(toast);
                 };

             };

             function removeToast(toast) {
                 toast.classList.remove("show");
                 toast.classList.add("hide");
                 setTimeout(() => toast.remove(), 200);
             }

         })();














         const currentUserId = <?= json_encode(session()->get('user_id') ?? '') ?>;
         const currentModelName = <?= json_encode($modelname ?? '') ?>;
         const predefinedFields = <?= json_encode($predefinedFields) ?>;
         const maxFields = 20;

         let stickerModal = document.getElementById('stickerModal');
         let modalFieldsContainer = document.getElementById('modalFieldsContainer');
         let serialStart = 0;

         // Fabric Canvas
         if (typeof fabric !== 'undefined') {
             window.previewCanvas = new fabric.Canvas('canvas-id');
         } else {
             console.warn("⚠ Fabric.js not loaded!");
         }

         function handleFieldNameChange(select) {
             const row = select.closest('.field-row');
             const input = row.querySelector('.field-input');

             if (select.value === 'Serial No') {
                 input.addEventListener('input', () => {
                     const val = parseInt(input.value, 10);
                     if (!isNaN(val)) serialStart = val; // capture starting serial number
                 });
             }

             if (select.value === 'other') {
                 const inputField = document.createElement('input');
                 inputField.type = 'text';
                 inputField.className = "field-name-select";
                 inputField.placeholder = "Enter custom field name";
                 inputField.style.cssText = "padding:6px; border:1px solid #ccc; border-radius:4px; width:100%;";
                 select.replaceWith(inputField);
                 inputField.focus();
             }
         }

         // Prevent modal-content click from closing modal
         document.querySelector(".modal-content").addEventListener("click", (e) => e.stopPropagation());

         function addModalField(name = '', value = '', inputType = 'manual', keywordType = 'variable', keywordValueType = 'variable', counting = '') {
             document.getElementById("emptyState").style.display = "none";
             if (modalFieldsContainer.children.length >= maxFields) {
                 showToast(`⚠ Max ${maxFields} fields allowed`, "info");
                 return;
             }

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

                                    <select class="modal-keyvalue-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
                                        <option value="constant" ${keywordValueType==='constant'?'selected':''}>Constant</option>
                                        <option value="variable" ${keywordValueType==='variable'?'selected':''}>Variable Sticker</option>
                                    </select>

                                    <input type="text" class="modal-field-value" placeholder="Value" value="${value}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">

                                    <select class="modal-keyword-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
                                        <option value="constant" ${keywordType==='constant'?'selected':''}>Constant</option>
                                        <option value="variable" ${keywordType==='variable'?'selected':''}>Variable Sticker</option>
                                    </select>

                                    <input type="text" class="modal-field-counting" placeholder="Counting" value="${counting}" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">

                                    <select class="modal-input-type" style="flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;">
                                        <option value="manual" ${inputType==='manual'?'selected':''}>Manual</option>
                                        <option value="qr" ${inputType==='qr'?'selected':''}>From QR</option>
                                        <option value="datetime" ${inputType==='datetime'?'selected':''}>Date/Time</option>
                                    </select>

                                     <button type="button" class="btn-delete">&times;</button>
                                `;
             modalFieldsContainer.appendChild(row);

             const removeBtn = row.querySelector('button');
             const fieldNameSelect = row.querySelector('.modal-field-name');

             /* ── AUTO-RESTORE CUSTOM FIELD NAMES ────────────────────────────
                When loading from DB, custom names are not in predefinedFields.
                The <select> will show "-- Select Field --" for them because no
                option matches. Detect this case and replace the select with a
                text input (same as the user clicking "Other" manually), but
                without stealing focus (noFocus = true during batch load).     */
             const isKnownField = predefinedFields.includes(name.trim());
             if (name.trim() !== '' && !isKnownField) {
                 /* fieldNameSelect still exists in the DOM at this point */
                 handleModalOtherField(fieldNameSelect, name.trim(), /*noFocus=*/true);
             }

             /* ── APPLY INITIAL DISABLED STATES ──────────────────────────────
                handleModalKeywordType  → greys out VALUE input when "constant"
                handleModalKeywordValueType → greys out NAME input when "constant"
                These must run after append so the row is in the DOM.          */
             const kvTypeEl  = row.querySelector('.modal-keyvalue-type');
             const kwTypeEl  = row.querySelector('.modal-keyword-type');
             if (kvTypeEl) handleModalKeywordValueType(kvTypeEl);
             if (kwTypeEl) handleModalKeywordType(kwTypeEl);

             /* ── REFRESH DROPDOWN MUTUAL-EXCLUSION ──────────────────────── */
             refreshModalFieldOptions();

             // ---------------- Remove Field Logic ----------------
             removeBtn.onclick = async () => {
                 const fieldName = fieldNameSelect.value.trim();
                 const modelName = currentModelName;

                 // Remove from UI
                 row.remove();

                 // Remove from positions column
                 if (fieldName && modelName) {
                     try {
                         const existingRes = await fetch(`<?= site_url('items/loadStickerFields') ?>?modelname=${modelName}`);
                         const existingData = await existingRes.json();
                         let positions = [];

                         if (existingData.status === 'success') {
                             positions = existingData.data.positions || [];
                             positions = positions.filter(p => !p.name.includes(fieldName));
                         }

                         const payload = {
                             modelname: modelName,
                             // field_name: fieldName,
                             field_name: encodeURIComponent(fieldName),
                             field_value: '',
                             counting: '',
                             input_type: '',
                             keyword_type: '',
                             keyword_value_type: '',
                             positions: positions.length ? positions : null
                         };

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
                         if (data.status === "success") {
                             console.log(`🗑️ Deleted ${fieldName} from positions`);
                         }
                     } catch (err) {
                         console.error("❌ Error deleting field positions:", err);
                     }
                 }
             };
         }

         async function saveModalFields() {

             const fieldRows = document.querySelectorAll('.modal-field-row');

             if (!fieldRows.length) {
                 showToast("⚠ Add at least one field before saving!", "info");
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

                 /* .modal-field-name can be either a <select> (predefined)
                    or a plain <input> (custom "Other" field).
                    We read .value directly — works for both.
                    We must NOT skip disabled elements (greyed-out constant
                    name inputs still have a real value we need to save).      */
                 const nameEl    = row.querySelector('.modal-field-name');
                 const name      = nameEl ? nameEl.value.trim() : '';
                 const value     = row.querySelector('.modal-field-value')?.value?.trim() || '';
                 const counting  = row.querySelector('.modal-field-counting')?.value?.trim() || '';
                 const inputType = row.querySelector('.modal-input-type')?.value || 'manual';
                 const keywordType = row.querySelector('.modal-keyword-type')?.value || 'variable';
                 const keywordValueType = row.querySelector('.modal-keyvalue-type')?.value || 'variable';

                 if (!name) {
                     showToast("⚠ Field Name cannot be empty!", "error");
                     if (nameEl) nameEl.focus();
                     return;
                 }

                 // Allow multiple Title
                 if (name !== "Title" && namesSet.has(name)) {
                     showToast(`⚠ Duplicate field name: ${name}`, "error");
                     if (nameEl) nameEl.focus();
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
                 user_id: currentUserId || '',
                 field_name: fieldNames.join(','),
                 field_value: fieldValues.join(','),
                 counting: countings.join(','),
                 input_type: inputTypes.join(','),
                 keyword_type: keywordTypes.join(','),
                 keyword_value_type: keywordValueTypes.join(',')
             };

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

                 if (data.status === "success") {
                     showToast("Sticker form saved successfully", "success");

                     setTimeout(() => {
                         window.location.href =
                             "<?= site_url('items/sticker_print?id=' . $id . '&modelno=' . $modelno . '&modelname=' . $modelname . '&category=' . $category) ?>";
                     }, 3000);
                 } else {
                     showToast("❌ " + (data.message || "Save failed"), "error");
                 }

             } catch (err) {
                 console.error("Save error:", err);
                 showToast("Server error while saving", "error");
             }
         }

         // ---------------- Refresh Modal Field Options ----------------
         function refreshModalFieldOptions() {
             const rows = modalFieldsContainer.querySelectorAll('.modal-field-row');

             /* Collect all currently selected field names, skipping
                custom-name inputs (they can't conflict with predefined options)
                and skipping "Title" (allowed multiple times).                 */
             const selectedFields = Array.from(rows)
                 .map(r => {
                     const el = r.querySelector('.modal-field-name');
                     return el ? el.value : '';
                 })
                 .filter(f => f !== 'Title' && f !== '' && f !== 'other');

             rows.forEach(row => {
                 const nameEl = row.querySelector('.modal-field-name');
                 if (!nameEl) return;

                 /* If this row uses a plain text input (custom / "Other" field),
                    there are no <option> elements to enable/disable — skip it.  */
                 if (nameEl.tagName === 'INPUT') return;

                 const currentValue = nameEl.value;

                 Array.from(nameEl.options).forEach(opt => {
                     if (opt.value === '' || opt.value === 'other') return;

                     //  Title can be selected multiple times
                     if (opt.value === 'Title') {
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

         function handleModalOtherField(selectEl, presetValue = '', noFocus = false) {
             const row = selectEl.closest('.modal-field-row');

             if (selectEl.value === 'other' || presetValue) {
                 const input = document.createElement('input');
                 input.type = 'text';
                 input.className = 'modal-field-name';
                 input.placeholder = "Enter custom field name";
                 input.value = presetValue || '';
                 input.style.cssText = "flex:1; padding:6px 8px; border:1px solid #ccc; border-radius:4px;";

                 selectEl.replaceWith(input);

                 //  Apply KEYWORD VALUE TYPE setting
                 const keywordValueTypeSelect = row.querySelector('.modal-keyvalue-type');
                 if (keywordValueTypeSelect && keywordValueTypeSelect.value === 'constant') {
                     input.setAttribute("disabled", "true");
                     input.style.backgroundColor = "#e0e0e0";
                 }

                 // Only focus when triggered by user interaction, not batch-load
                 if (!noFocus) input.focus();
             }
         }

         //  Controls VALUE input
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

         //  Controls NAME input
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

             modalFieldsContainer.innerHTML =
                 '<p style="text-align:center;color:#555;">⏳ Loading...</p>';

             const emptyState = document.getElementById("emptyState"); 

             try {
                 const res = await fetch("<?= site_url('items/getFields') ?>", {
                     headers: {
                         "X-Requested-With": "XMLHttpRequest"
                     }
                 });

                 if (!res.ok) {
                     modalFieldsContainer.innerHTML =
                         `<p style="color:red;text-align:center;">⚠ Server error ${res.status}</p>`;
                     return;
                 }

                 const data = await res.json();
                 modalFieldsContainer.innerHTML = '';

                 emptyState.style.display = "none"; 

                 //REMOVE old "No fields available" UI
                 if (!data || data.status !== 'success' || !Array.isArray(data.fields)) {
                     emptyState.style.display = "flex"; 
                     return;
                 }

                 // find current model only
                 const form = data.fields.find(f => f.modelname === currentModelName);

                 // REMOVE old "No fields yet" UI
                 if (!form || !form.field_name) {
                     emptyState.style.display = "flex"; 
                     return;
                 }

                 // Safe CSV split
                 const names = (form.field_name || '').split(',');
                 const values = (form.field_value || '').split(',');
                 const inputTypes = (form.input_type || '').split(',');
                 const keywordTypes = (form.keyword_type || '').split(',');
                 const keywordValueTypes = (form.keyword_value_type || '').split(',');
                 const countings = (form.counting || '').split(',');

                 const total = names.length;

                 for (let i = 0; i < total; i++) {

                     let fieldName = (names[i] || '').trim();
                     if (!fieldName) fieldName = "Title";

                     addModalField(
                         fieldName,
                         (values[i] || '').trim(),
                         (inputTypes[i] || 'manual').trim(),
                         (keywordTypes[i] || 'variable').trim(),
                         (keywordValueTypes[i] || 'variable').trim(),
                         (countings[i] || '').trim()
                     );
                 }

             } catch (err) {
                 console.error("Fetch failed:", err);
                 modalFieldsContainer.innerHTML =
                     '<p style="color:red;text-align:center;">⚠ Failed to load fields</p>';
             }
         }

         function addField() {
             const container = document.getElementById('fieldsContainer');
             const totalFields = container.querySelectorAll('.field-row').length;

             if (totalFields >= maxFields) {
                 showToast(`⚠️ Maximum ${maxFields} fields allowed!`);
                 return;
             }

             const newRow = document.createElement('div');
             newRow.className = 'field-row';


             const selectedFields = Array.from(container.querySelectorAll('.field-name-select'))
                 .map(sel => sel.value);


             const optionsHTML = `<option value="">-- Select Field --</option><option value="other">Other</option>` +
                 predefinedFields.map(f => {

                     if ((f === 'Serial No' && selectedFields.includes('SL.No')) ||
                         (f === 'SL.No' && selectedFields.includes('Serial No'))) {
                         return `<option value="${f}" disabled>${f}</option>`;
                     }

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

                                <button type="button" class="remove-field">&times;</button>
                            `;

             container.appendChild(newRow);
             styleRows();

             //  Attach remove button event
             newRow.querySelector('.remove-field').addEventListener('click', function() {
                 this.closest('.field-row').remove();
                 refreshFieldOptions(); // dropdown refresh for mutual exclusion
             });

             //  Initial checks
             handleKeywordType(newRow.querySelector('.keyword-type-select'));
             handleKeywordValueType(newRow.querySelector('.keyword-value-type-select'));

             //  Refresh dropdown options for mutual exclusion
             refreshFieldOptions();
         }

         function refreshFieldOptions() {
             const container = document.getElementById('fieldsContainer');
             const rows = container.querySelectorAll('.field-row');
             const selectedFields = Array.from(rows).map(r => r.querySelector('.field-name-select').value);

             rows.forEach(row => {
                 const select = row.querySelector('.field-name-select');
                 const currentValue = select.value;

                 Array.from(select.options).forEach(opt => {
                     if (opt.value === "" || opt.value === "other") return;

                     // Title  multiple select allow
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

         //  Controls FIELD NAME dropdown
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

         //  Keyword Type handler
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
                 input.className = "field-name-select"; 
                 input.placeholder = "Enter custom field name";
                 input.style.cssText = "padding:6px; border:1px solid #ccc; border-radius:4px; width:100%;";

                 select.replaceWith(input); 
                 input.focus();
             }
         }

         function styleRows() {
             document.querySelectorAll('.field-row').forEach((row, index) => {
                 row.style.backgroundColor = index % 2 === 0 ? '#fff' : '#f9f9f9';
             });
         }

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
             const modal = document.getElementById("stickerModal");

             // small delay for smoother effect
             setTimeout(() => {
                 modal.classList.add("show");
             }, 100);

             fetchStickerForm();
         });
     </script>

 </body>

 </html>
