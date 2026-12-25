let modelsLoaded = false;
let stream = null;
let registerStream = null;
let recognitionBusy = false;

const LOCAL_MODELS = '/assets/models/';
const REMOTE_MODELS = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@0.22.2/weights';

const $ = id => document.getElementById(id);

function showStatus(id, type, text) {
  const el = $(id); if (!el) return;
  el.className = 'status-message ' + type; el.textContent = text; el.style.display = 'block';
}
function clearStatus(id) { const el=$(id); if(el){el.style.display='none';el.className='status-message';} }

async function loadModels() {
  const sources = [LOCAL_MODELS, REMOTE_MODELS];
  let lastError = null;
  for (const src of sources) {
    try {
      await faceapi.nets.tinyFaceDetector.loadFromUri(src);
      await faceapi.nets.faceLandmark68Net.loadFromUri(src);
      await faceapi.nets.faceRecognitionNet.loadFromUri(src);
      console.log('Face models loaded from', src);
      return;
    } catch (e) { lastError=e; console.warn('Model source failed',src,e); }
  }
  throw lastError || new Error('Unable to load face models.');
}

async function startCamera() {
  stream = await navigator.mediaDevices.getUserMedia({video:{facingMode:'user',width:640,height:480},audio:false});
  $('video').srcObject=stream; await $('video').play();
  const rv=$('registerVideo'); if(rv){ registerStream=stream; rv.srcObject=stream; await rv.play(); }
}


let knownBrands=[], knownBranches=[];
async function loadMasters(){
  const r=await fetch('api/masters.php');const j=await r.json();
  if(!r.ok||!j.success) throw new Error(j.message||'Unable to load brand/branch suggestions.');
  knownBrands=j.brands||[];knownBranches=j.branches||[];
  const list=$('brandSuggestions');if(!list)return;
  list.replaceChildren();
  const names=new Set();knownBrands.forEach(item=>{
    const key=item.brand.toLowerCase();if(names.has(key))return;names.add(key);
    const option=document.createElement('option');option.value=item.brand;list.appendChild(option);
  });
  refreshBranchSuggestions();
}
function refreshBranchSuggestions(){
  const list=$('branchSuggestions');if(!list)return;
  list.replaceChildren();const brand=$('brand')?.value.trim().toLowerCase()||'';
  const names=new Set();knownBranches.filter(item=>!brand||item.brand.toLowerCase()===brand).forEach(item=>{
    const key=item.branch.toLowerCase();if(names.has(key))return;names.add(key);
    const option=document.createElement('option');option.value=item.branch;list.appendChild(option);
  });
}
function fillBrandIdentifiers(){
  const brand=$('brand')?.value.trim()||'';
  const entry=knownBrands.find(item=>item.brand.toLowerCase()===brand.toLowerCase());
  if(entry && $('brand_id') && !$('brand_id').value.trim()) $('brand_id').value=entry.brand_id;
  refreshBranchSuggestions();
}
function fillBranchIdentifier(){
  const brand=$('brand')?.value.trim()||'',branch=$('branch')?.value.trim()||'';
  const entry=knownBranches.find(item=>item.brand.toLowerCase()===brand.toLowerCase() && item.branch.toLowerCase()===branch.toLowerCase());
  if(entry && $('branch_id') && !$('branch_id').value.trim()) $('branch_id').value=entry.branch_id;
}

async function loadEmployees() {
  const selectedId=$('employeeSelect').value;
  const r=await fetch('api/employees.php'); const j=await r.json();
  const sel=$('employeeSelect'); sel.innerHTML='<option value="">Select employee</option>';
  (j.employees||[]).forEach(u=>{ const o=document.createElement('option'); o.value=u.id; o.dataset.faceRegistered=Number(u.face_registered)?'1':'0'; o.dataset.employeeName=u.name; o.textContent=`${u.name} (${u.employee_code||u.id}) — face ${Number(u.face_registered)?'registered':'not registered'}`; sel.appendChild(o); });
  if(selectedId && [...sel.options].some(option=>option.value===selectedId)) sel.value=selectedId;
  syncDeleteFaceButton();
}

function syncDeleteFaceButton(){
 const selected=$('employeeSelect')?.selectedOptions?.[0];
 const button=$('deleteFaceBtn');
 if(button) button.disabled=!selected||selected.dataset.faceRegistered!=='1';
}

async function captureDescriptor(video, canvas) {
  canvas.width=video.videoWidth||640; canvas.height=video.videoHeight||480;
  const ctx=canvas.getContext('2d'); ctx.drawImage(video,0,0,canvas.width,canvas.height);
  let detection=await faceapi.detectSingleFace(canvas,new faceapi.TinyFaceDetectorOptions({inputSize:512,scoreThreshold:0.5})).withFaceLandmarks().withFaceDescriptor();
  if(!detection){ detection=await faceapi.detectSingleFace(canvas,new faceapi.TinyFaceDetectorOptions({inputSize:320,scoreThreshold:0.3})).withFaceLandmarks().withFaceDescriptor(); }
  if(!detection) throw new Error('No face detected. Please position one clear face inside the frame.');
  return {descriptor:Array.from(detection.descriptor),imageData:canvas.toDataURL('image/jpeg',0.85),confidence:detection.detection.score||0.95};
}

async function verifyAndRecord() {
  if(!modelsLoaded||recognitionBusy) return;
  recognitionBusy=true; $('attendanceBtn').disabled=true; showStatus('kioskStatus','info','Verifying face and determining the next attendance action...');
  try {
    if (!navigator.geolocation) throw new Error('Browser geolocation is not available.');
    const pos=await new Promise((resolve,reject)=>navigator.geolocation.getCurrentPosition(resolve,reject,{enableHighAccuracy:true,timeout:10000,maximumAge:0}));
    const face=await captureDescriptor($('video'),$('canvas'));
    const body={descriptor:face.descriptor,image_data:face.imageData,latitude:pos.coords.latitude,longitude:pos.coords.longitude,location_name:'Employee Portal / Web Camera'};
    const r=await fetch('api/attendance.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
    const j=await r.json();
    if(!j.success) throw new Error(j.message||'Attendance operation failed.');
    if(!j.verified){ showStatus('kioskStatus','error','Face not recognized.'); renderResult({error:true,best:j.best_match,similarity:j.best_similarity}); return; }
    const label=j.event_type==='check_in'?'CHECK-IN':'CHECK-OUT';
    showStatus('kioskStatus','success',`${label} recorded successfully for ${j.employee.name}.`);
    renderResult(j); await loadTodayEvents(); setTimeout(()=>resetKiosk(),3000);
  } catch(e){ console.error(e); showStatus('kioskStatus','error',e.message||'Attendance failed.'); }
  finally{ recognitionBusy=false; $('attendanceBtn').disabled=!modelsLoaded; }
}

function renderResult(j){
  const p=$('resultCard'); p.className='result-panel success-panel';
  if(j.error){p.innerHTML=`<div class="panel-icon">!</div><h3>Face not recognized</h3><p class="muted">Best similarity: ${Number(j.similarity||0).toFixed(2)}%</p>`;return;}
  const s=j.summary||{};
  p.innerHTML=`<div class="panel-icon">✓</div><div class="event-pill ${j.event_type==='check_in'?'in':'out'}">${j.event_type.replace('_',' ').toUpperCase()}</div><h3>${escapeHtml(j.employee.name)}</h3><p>${escapeHtml(j.employee.email||'')}</p><div class="metric"><span>Confidence</span><strong>${Number(j.similarity||0).toFixed(2)}%</strong></div><div class="metric"><span>Total work today</span><strong>${s.total_work_time||'00:00:00'}</strong></div><div class="metric"><span>Sessions</span><strong>${s.total_sessions||0}</strong></div>`;
}
function escapeHtml(v){return String(v??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));}
function resetKiosk(){ const v=$('video'); const c=$('canvas'); c.style.display='none'; v.style.display='block'; clearStatus('kioskStatus'); $('resultCard').className='result-panel empty-panel'; $('resultCard').innerHTML='<div class="panel-icon">◎</div><h3>Ready for verification</h3><p class="muted">The next employee can verify now.</p>'; }

async function createEmployee(e){
 e.preventDefault();
 showStatus('employeeStatus','info','Saving employee...');
 const editingId=Number($('editing_user_id')?.value||0);
 const employeeCode=String($('employee_code')?.value||'').trim();
 const userType=$('user_type').value;
 const password=$('user_password').value;
 if(userType!=='owner' && userType!=='admin' && !employeeCode){showStatus('employeeStatus','error','Employee Code is required for employees.');return;}
 if((userType==='owner'||userType==='admin')&&!password&&!editingId){showStatus('employeeStatus','error','Password is required for owner/admin users.');return;}
 const efactorId=String($('efactor_id')?.value||'').trim();
 if(efactorId && !/^\d{1,20}$/.test(efactorId)){showStatus('employeeStatus','error','eFactor ID must contain only digits (maximum 20 digits).');$('efactor_id').focus();return;}
 if((userType==='owner'||userType==='admin')&&!$('emp_email').value.trim()){showStatus('employeeStatus','error','Email is required for owner/admin login accounts.'); return;}
 const body={employee_code:employeeCode,efactor_id:efactorId,name:$('name').value,email:$('emp_email').value,phone:$('phone').value,department:$('department').value,designation:$('designation').value,employement_type:$('employement_type').value,user_type:userType,status:$('status').value,password:password,brand:$('brand').value.trim(),branch:$('branch').value.trim(),brand_id:$('brand_id').value.trim(),branch_id:$('branch_id').value.trim()};
 try{
   const r=await fetch('api/employees.php',{method:editingId?'PUT':'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(editingId?{...body,user_id:editingId}:body)});
   const j=await r.json();
   if(!j.success){
     if(j.warning || j.error?.code==='EMPLOYEE_CODE_ALREADY_EXISTS' || j.error?.code==='EFACTOR_ID_ALREADY_EXISTS'){
       showStatus('employeeStatus','warning',j.message||'The entered identifier is already registered to another user.');
       if(j.error?.code==='EFACTOR_ID_ALREADY_EXISTS'){
         $('efactor_id').focus();
         $('efactor_id').select();
       } else {
         $('employee_code').focus();
         $('employee_code').select();
       }
       return;
     }
     throw new Error(j.message||'Employee operation failed.');
   }
   const isLoginAccount=(userType==='owner'||userType==='admin');
   const savedLabel=isLoginAccount?(userType==='owner'?'Owner':'Administrator'):`Employee ${j.employee?.employee_code||j.employee_code||''}`;
   showStatus('employeeStatus','success',editingId?`${savedLabel} updated successfully.`:`${savedLabel} created successfully.${isLoginAccount?'':' Now select the employee and capture the face.'}`);
   const keepId=j.employee?.id||j.user_id||editingId||0;
   clearEmployeeForm();
   await loadEmployees();
   if(keepId) $('employeeSelect').value=String(keepId);
 }catch(err){showStatus('employeeStatus','error',err.message);}
}

async function registerFace(){
 const userId=Number($('employeeSelect')?.value||0); if(!userId){showStatus('faceRegisterStatus','error','Select an employee first.');return;}
 showStatus('faceRegisterStatus','info','Capturing face...');
 try{
   const f=await captureDescriptor($('registerVideo'),$('registerCanvas'));
   const base64Image=f.imageData.includes(',') ? f.imageData.substring(f.imageData.indexOf(',')+1) : f.imageData;
   const r=await fetch('api/register_face.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({user_id:userId,descriptor:f.descriptor,image_data:base64Image,confidence:f.confidence})});
   const j=await r.json();
   if(!j.success) throw new Error(j.message);
   showStatus('faceRegisterStatus','success', j.operation==='updated' ? 'Face updated successfully. A new face-history record was created.' : 'Face registered successfully.');
   await loadEmployees();
 }catch(err){showStatus('faceRegisterStatus','error',err.message);}
}

async function deleteFace(){
 const selected=$('employeeSelect')?.selectedOptions?.[0];
 const userId=Number(selected?.value||0);
 if(!userId||selected.dataset.faceRegistered!=='1') return;
 if(!window.confirm(`Delete all face records for ${selected.dataset.employeeName}? This cannot be undone.`)) return;
 showStatus('faceRegisterStatus','info','Deleting face records...');
 try{
   const r=await fetch('api/register_face.php',{method:'DELETE',headers:{'Content-Type':'application/json'},body:JSON.stringify({user_id:userId})});
   const j=await r.json();
   if(!r.ok||!j.success) throw new Error(j.message||'Face deletion failed.');
   await loadEmployees();
   $('employeeSelect').value=String(userId);
   syncDeleteFaceButton();
   showStatus('faceRegisterStatus','success',`${j.deleted_records} face record(s) deleted. Face is not registered.`);
 }catch(err){showStatus('faceRegisterStatus','error',err.message);}
}

async function loadEmployeeDetails(){
 const userId=Number($('employeeSelect')?.value||0);
 if(!userId){showStatus('employeeStatus','error','Select an employee first.');return;}
 try{
   const r=await fetch('api/employees.php?user_id='+encodeURIComponent(userId));
   const j=await r.json();
   if(!j.success) throw new Error(j.message||'Unable to load employee.');
   const u=j.employee;
   if(!u) throw new Error('Employee details not found.');
   $('editing_user_id').value=u.id;
   $('employee_code').value=u.employee_code||'';
   $('efactor_id').value=u.external_user_id===null || u.external_user_id===undefined ? '' : String(u.external_user_id);
   $('name').value=u.name||'';
   $('emp_email').value=u.email||'';
   $('phone').value=u.phone||'';
   $('department').value=u.department||'';
   $('designation').value=u.designation||'';
   $('employement_type').value=u.employement_type||'';
   $('user_type').value=u.user_type||'employee';
   $('status').value=u.status||'active';
   $('brand').value=u.brand||'';
   $('brand_id').value=u.brand_id||'';
   refreshBranchSuggestions();
   $('branch').value=u.branch||'';
   $('branch_id').value=u.branch_id||'';
   $('user_password').value='';
   togglePasswordField();
   $('updateEmployeeBtn').style.display='inline-flex';
   $('createEmployeeBtn').style.display='none';
   showStatus('employeeStatus','info','Employee details loaded for update.');
 }catch(err){showStatus('employeeStatus','error',err.message);}
}

function clearEmployeeForm(){
 const form=$('employeeForm'); if(form) form.reset();
 if($('editing_user_id')) $('editing_user_id').value='';
 if($('employee_code')) $('employee_code').value='';
 if($('efactor_id')) $('efactor_id').value='';
 if($('brand')) $('brand').value='';
 if($('branch')) $('branch').value='';
 if($('brand_id')) $('brand_id').value='';
 if($('branch_id')) $('branch_id').value='';
 refreshBranchSuggestions();
 if($('createEmployeeBtn')) $('createEmployeeBtn').style.display='inline-flex';
 if($('updateEmployeeBtn')) $('updateEmployeeBtn').style.display='none';
 togglePasswordField();
}

async function loadTodayEvents(){
 try{ const r=await fetch('api/attendance.php?date='+encodeURIComponent(new Date().toISOString().slice(0,10))); const j=await r.json(); const body=$('eventsBody'); const rows=[]; (j.data?.records||[]).forEach(rec=>(rec.attendance||[]).forEach(day=>(day.events||[]).forEach(ev=>rows.push(`<tr><td>${escapeHtml(rec.employee.name)}</td><td>${escapeHtml(ev.event_type)}</td><td>${escapeHtml(ev.event_at)}</td><td>${Number(ev.confidence||0).toFixed(2)}%</td><td>${escapeHtml(ev.location_name||'')}</td></tr>`)))); body.innerHTML=rows.length?rows.join(''):'<tr><td colspan="5" class="empty-cell">No events today.</td></tr>'; }catch(e){console.warn(e);}
}


function togglePasswordField(){
 const t=$('user_type').value;
 const isLoginAccount=(t==='owner'||t==='admin');
 const code=$('employee_code');
 if(code){
   code.required=!isLoginAccount;
   code.disabled=isLoginAccount;
   if(isLoginAccount) code.value='';
   code.placeholder=isLoginAccount?'Not applicable to owner/admin':'Enter employee code (e.g. EMP006)';
 }
 const codeLabel=$('employeeCodeRequirement');
 if(codeLabel) codeLabel.textContent=isLoginAccount?'(not applicable)':'*';
 const p=$('user_password');
 if(p){
   // Password is mandatory when creating owner/admin, optional on edit.
   const editing=Number($('editing_user_id')?.value||0)>0;
   p.required=isLoginAccount&&!editing;
   p.placeholder=isLoginAccount?(editing?'Leave blank to keep current password':'Required for owner/admin'):'Not used for this user type';
   if(!isLoginAccount)p.value='';
 }
 const label=$('passwordRequiredLabel');
 if(label) label.textContent=isLoginAccount?'(required when creating)':'(owner/admin only)';
}

function renderImportResult(data){
  const box=$('employeeImportResult');
  if(!box) return;
  box.style.display='block';
  const skipped=data?.skipped||[];
  const invalid=data?.invalid||[];
  const imported=data?.imported||[];
  const updated=data?.updated||[];
  const newBranches=data?.created_branches||[];
  const newBrands=data?.created_brands||[];
  let html=`<div class="import-summary"><div class="import-stat">Total rows <strong>${Number(data?.total_rows||0)}</strong></div><div class="import-stat">Created <strong>${Number(data?.imported_count||0)}</strong></div><div class="import-stat">Updated <strong>${Number(data?.updated_count||0)}</strong></div><div class="import-stat">Repeated rows <strong>${Number(data?.skipped_count||0)}</strong></div><div class="import-stat">Invalid <strong>${Number(data?.invalid_count||0)}</strong></div></div>`;
  if(Number(data?.missing_email_count||0)>0){
    html+=`<div class="import-empty">${Number(data.missing_email_count)} new employee(s) created without an email (stored as NULL).</div>`;
  }
  if(newBrands.length){
    html+=`<div class="import-empty">New brands encountered: ${newBrands.map(b=>escapeHtml(b.brand_name||'')).join(', ')}</div>`;
  }
  if(newBranches.length){
    html+=`<div class="import-empty">New branches encountered: ${newBranches.map(b=>escapeHtml(b.branch_name||'')).join(', ')}</div>`;
  }
  if(Number(data?.phone_review_count||0)>0){
    html+=`<div class="import-empty">${Number(data.phone_review_count)} imported phone value(s) need review. Their original text was preserved.</div>`;
  }
  if(imported.length){
    html+=`<div class="import-section-title"><strong>Imported employees</strong></div><div class="import-empty">${imported.length} employee(s) were added successfully.</div>`;
  }
  if(updated.length){
    html+=`<div class="import-section-title"><strong>Existing employees updated</strong></div><div class="table-wrap"><table class="import-warning-table"><thead><tr><th>File Row</th><th>Employee Code</th><th>Name</th><th>Employee ID</th></tr></thead><tbody>`;
    updated.forEach(item=>{
      html+=`<tr><td>${escapeHtml(item.row_number)}</td><td>${escapeHtml(item.employee_code||'')}</td><td>${escapeHtml(item.name||'')}</td><td>${escapeHtml(item.id||'')}</td></tr>`;
    });
    html+=`</tbody></table></div>`;
  }
  if(skipped.length){
    html+=`<div class="import-section-title"><strong>Repeated rows in upload</strong></div><div class="table-wrap"><table class="import-warning-table"><thead><tr><th>File Row</th><th>Employee Code</th><th>Name</th><th>Reason</th></tr></thead><tbody>`;
    skipped.forEach(item=>{
      html+=`<tr><td>${escapeHtml(item.row_number)}</td><td>${escapeHtml(item.employee_code||'')}</td><td>${escapeHtml(item.name||'')}</td><td>${escapeHtml(item.reason||'Repeated code')}</td></tr>`;
    });
    html+=`</tbody></table></div>`;
  }
  if(invalid.length){
    html+=`<div class="import-section-title"><strong>Rows not imported</strong></div><div class="table-wrap"><table class="import-warning-table import-invalid-table"><thead><tr><th>File Row</th><th>Employee Code</th><th>Name</th><th>Email</th><th>Reason</th></tr></thead><tbody>`;
    invalid.forEach(item=>{
      html+=`<tr><td>${escapeHtml(item.row_number)}</td><td>${escapeHtml(item.employee_code||'')}</td><td>${escapeHtml(item.name||'')}</td><td>${escapeHtml(item.email||'')}</td><td>${escapeHtml(item.reason||'Invalid row')}</td></tr>`;
    });
    html+=`</tbody></table></div>`;
  }
  if(!skipped.length&&!invalid.length){ html+=`<div class="import-empty">All uploaded rows were processed successfully.</div>`; }
  box.innerHTML=html;
}

// CSV/XLSX import mapping stays local to the import section. Only the upload
// reaches PHP, which independently validates every source column and target.
let employeeImportPreview = null;
let employeeImportPreviewFile = null;
let employeeImportPreviewRequest = 0;
let employeeImportSubmitting = false;
let employeePreviewShowAllColumns = false;

function resetEmployeeImportPreview(){
  employeeImportPreviewRequest++;
  employeeImportPreview = null;
  employeeImportPreviewFile = null;
  employeePreviewShowAllColumns = false;
  const previewToggle = $('employeePreviewColumnsToggle');
  if(previewToggle){
    previewToggle.textContent = 'Show all CSV columns';
    previewToggle.setAttribute('aria-pressed','false');
  }
  if($('employeeImportMappedCount')) $('employeeImportMappedCount').textContent = '';
  if($('employeeColumnMapping')) $('employeeColumnMapping').hidden = true;
  if($('employeeMappingGrid')) $('employeeMappingGrid').replaceChildren();
  if($('employeeImportPreviewTable')) $('employeeImportPreviewTable').replaceChildren();
  if($('importEmployeesBtn')) $('importEmployeesBtn').disabled = true;
}

function selectedEmployeeMapping(){
  const mapping = {};
  document.querySelectorAll('#employeeMappingGrid select[data-import-field]').forEach(select=>{
    mapping[select.dataset.importField] = select.value;
  });
  return mapping;
}

function validateEmployeeMapping(){
  const message = $('employeeMappingValidation');
  if(!employeeImportPreview || employeeImportPreviewFile !== $('employeeImportFile')?.files?.[0]){
    if($('importEmployeesBtn')) $('importEmployeesBtn').disabled = true;
    return false;
  }
  const mapping=selectedEmployeeMapping();
  const mappedCount=Object.values(mapping).filter(Boolean).length;
  if($('employeeImportMappedCount')) $('employeeImportMappedCount').textContent=`${mappedCount} field${mappedCount===1?'':'s'} mapped`;
  let error='';
  if(!mapping.employee_code || !mapping.name) error='Map Employee Code and Full Name to file columns.';
  else if(!mapping.brand && !mapping.brand_id && !$('employeeImportBrand')?.value.trim()) error='Map Brand / Brand ID or enter Brand for this import.';
  else if(!mapping.branch && !mapping.branch_id && !$('employeeImportBranch')?.value.trim()) error='Map Branch / Branch ID or enter a Branch fallback.';
  const used=new Set();
  if(!error){
    for(const col of Object.values(mapping)){
      if(!col) continue;
      if(used.has(col)){error='Each CSV column can be mapped to only one employee field.'; break;}
      used.add(col);
    }
  }
  if(message){message.textContent=error||'Mapping is valid. Review the sample values and import when ready.'; message.classList.toggle('invalid', Boolean(error));}
  if($('importEmployeesBtn')) $('importEmployeesBtn').disabled=Boolean(error)||employeeImportSubmitting;
  return !error;
}

// By default preview the fields users actually plan to import instead of
// expanding the full page with every source column. A switch exposes all
// source fields for auditing without changing the submitted mapping.
function renderEmployeePreviewTable(){
  const table=$('employeeImportPreviewTable');
  if(!table || !employeeImportPreview) return;
  const data=employeeImportPreview;
  const mapping=selectedEmployeeMapping();
  const columns=data.columns||[];
  const columnByKey=new Map(columns.map(col=>[col.key,col]));
  const preferredFields=['employee_code','name','email','phone','brand','branch','department','designation','employement_type','status','joined_at'];
  const fields=data.fields||{};
  let visible=[];
  if(employeePreviewShowAllColumns){
    visible=columns.map(col=>({key:col.key,label:col.label,source:col.key}));
  } else {
    visible=preferredFields.filter(field=>fields[field]).map(field=>({
      key:field,
      label:fields[field].label || field,
      source:mapping[field]||'',
      fallback:field==='brand' ? $('employeeImportBrand')?.value.trim()||'' :
               field==='branch' ? $('employeeImportBranch')?.value.trim()||'' : ''
    })).filter(col=>col.source || col.fallback || col.key==='employee_code' || col.key==='name' || col.key==='email');
    // Still show any manually mapped nonstandard destination fields at the end.
    Object.keys(fields).forEach(field=>{
      if(preferredFields.includes(field) || !mapping[field]) return;
      visible.push({key:field,label:fields[field].label||field,source:mapping[field]});
    });
  }
  table.replaceChildren();
  const caption=document.createElement('caption');
  caption.className='visually-hidden';
  caption.textContent=employeePreviewShowAllColumns ? 'First five rows - all source CSV columns' : 'First five rows - mapped employee fields';
  table.appendChild(caption);
  const thead=document.createElement('thead');
  const header=document.createElement('tr');
  const rowHeader=document.createElement('th');rowHeader.textContent='Row'; rowHeader.scope='col';header.appendChild(rowHeader);
  visible.forEach(col=>{
    const th=document.createElement('th');th.scope='col';th.textContent=col.label;
    if(!employeePreviewShowAllColumns){
      const note=document.createElement('small');note.className='import-preview-source';
      note.textContent=col.source ? (columnByKey.get(col.source)?.label || col.source) : col.fallback ? 'Import default' : 'Not mapped';
      th.appendChild(note);
    }
    header.appendChild(th);
  });
  thead.appendChild(header);table.appendChild(thead);
  const body=document.createElement('tbody');
  (data.sample_rows||[]).slice(0,5).forEach(row=>{
    const tr=document.createElement('tr');
    const number=document.createElement('th');number.scope='row';number.textContent=String(row.row_number);tr.appendChild(number);
    visible.forEach(col=>{
      const td=document.createElement('td');
      const csvValue=col.source ? row.values?.[col.source] : '';
      const str=String(csvValue===null || csvValue===undefined?'':csvValue).trim();
      const value=str || col.fallback || '';
      td.textContent=value || '—';
      td.title=value || 'No value';
      if(!value) td.classList.add('import-preview-empty');
      if(!str && col.fallback) td.classList.add('import-preview-default');
      tr.appendChild(td);
    });
    body.appendChild(tr);
  });
  table.appendChild(body);
}

function renderEmployeeImportPreview(data){
  employeeImportPreview=data;
  $('employeeColumnMapping').hidden=false;
  $('employeeImportRowCount').textContent=`${Number(data.total_rows||0)} rows found`;
  const grid=$('employeeMappingGrid');
  grid.replaceChildren();
  Object.entries(data.fields||{}).forEach(([field,info])=>{
    const wrap=document.createElement('div');wrap.className='import-mapping-field';
    const label=document.createElement('label');
    const select=document.createElement('select');
    const selectId='importMap_'+field;
    label.htmlFor=selectId;label.textContent=info.label;
    if(info.required){const required=document.createElement('span');required.className='import-required-mark';required.textContent=' *';required.setAttribute('aria-label','Required');label.appendChild(required);}
    select.id=selectId;select.dataset.importField=field;
    select.setAttribute('aria-label',`Column to use for ${info.label}`);
    const none=document.createElement('option');none.value='';none.textContent='— Do not import —';select.appendChild(none);
    (data.columns||[]).forEach(col=>{
      const opt=document.createElement('option');opt.value=col.key;opt.textContent=col.label;
      select.appendChild(opt);
    });
    select.value=data.suggestions?.[field]||'';
    const updateField=()=>{
      wrap.classList.toggle('is-mapped',Boolean(select.value));
      validateEmployeeMapping();
      renderEmployeePreviewTable();
    };
    wrap.classList.toggle('is-mapped',Boolean(select.value));
    select.addEventListener('change',updateField);
    wrap.append(label,select);grid.appendChild(wrap);
  });
  renderEmployeePreviewTable();
  validateEmployeeMapping();
}

async function previewEmployeeImport(){
  const file=$('employeeImportFile')?.files?.[0];
  resetEmployeeImportPreview();
  if(!file){clearStatus('employeeImportStatus');return;}
  const request=employeeImportPreviewRequest;
  const lower=file.name.toLowerCase();
  if(!lower.endsWith('.csv')&&!lower.endsWith('.xlsx')){
    showStatus('employeeImportStatus','error','Select a CSV or Excel (.xlsx) file.');return;
  }
  if(file.size>10*1024*1024){showStatus('employeeImportStatus','error','File must be 10 MB or smaller.');return;}
  showStatus('employeeImportStatus','info','Reading uploaded columns and sample records...');
  const fd=new FormData(); fd.append('action','preview');fd.append('employee_file',file);
  try{
    const response=await fetch('api/import_employees.php',{method:'POST',body:fd});
    const result=await response.json();
    if(!response.ok||!result.success)throw new Error(result.message||'Unable to read columns.');
    if(result.data?.import_mode !== 'employee_code_upsert_flat_brand_branch_v5') throw new Error('Outdated employee import API. Install Flat Brand/Branch v5 (PHP and JavaScript), then hard-refresh.');
    if(request!==employeeImportPreviewRequest || file!==$('employeeImportFile')?.files?.[0])return;
    employeeImportPreviewFile=file;
    renderEmployeeImportPreview(result.data||{});
    showStatus('employeeImportStatus','success',`Found ${Number(result.data?.total_rows||0)} rows. Check the column mapping below.`);
  }catch(error){
    if(request!==employeeImportPreviewRequest)return;
    showStatus('employeeImportStatus','error',error.message||'Unable to read uploaded file.');
  }
}

async function importEmployees(){
  if(employeeImportSubmitting || !validateEmployeeMapping()) return;
  const input=$('employeeImportFile');
  const file=input?.files?.[0];
  if(!file || !employeeImportPreview){showStatus('employeeImportStatus','error','Choose and preview a file first.');return;}
  employeeImportSubmitting=true; $('importEmployeesBtn').disabled=true;
  $('employeeImportResult').style.display='none';
  showStatus('employeeImportStatus','info','Validating mapping and importing employee records...');
  const fd=new FormData();
  fd.append('action','import');
  fd.append('employee_file',file);
  fd.append('column_mapping',JSON.stringify(selectedEmployeeMapping()));
  fd.append('import_brand',$('employeeImportBrand')?.value.trim()||'');
  fd.append('import_branch',$('employeeImportBranch')?.value.trim()||'');
  try{
    const response=await fetch('api/import_employees.php',{method:'POST',body:fd});
    const result=await response.json();
    if(!response.ok||!result.success) throw new Error(result.message||'Employee import failed.');
    if(result.data?.import_mode !== 'employee_code_upsert_flat_brand_branch_v5') throw new Error('Import response came from an outdated API. Install the Flat Brand/Branch v5 patch, then hard-refresh before retrying.');
    showStatus('employeeImportStatus',result.warning?'warning':'success',result.message||'Import completed.');
    renderImportResult(result.data||{});
    input.value='';resetEmployeeImportPreview();
    await loadEmployees();
    try{await loadMasters();}catch(error){console.warn('Unable to refresh master lists:',error);}
  }catch(error){showStatus('employeeImportStatus','error',error.message||'Employee import failed.');}
  finally{employeeImportSubmitting=false;validateEmployeeMapping();}
}

function downloadEmployeeImportTemplate(){
  const headers=['employee_code','efactor_id','name','email','phone','department','designation','employment_type','status','brand','branch','first_name','last_name','profile_photo_path','joined_at','notes'];
  const sample=['EMP1001','184','John Doe','john@example.com','9876543210','IT','Software Engineer','full_time','active','Efactor','Main Factory','John','Doe','','2026-09-25',''];
  const csv=[headers,sample].map(row=>row.map(v=>`"${String(v).replace(/"/g,'""')}"`).join(',')).join('\r\n');
  const blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});
  const url=URL.createObjectURL(blob);
  const a=document.createElement('a'); a.href=url; a.download='employee_import_template.csv'; a.click();
  setTimeout(()=>URL.revokeObjectURL(url),1000);
}

async function logout(){await fetch('api/admin_logout.php',{method:'POST'});location.href='login.php';}

document.addEventListener('DOMContentLoaded',async()=>{
 $('logoutBtn').onclick=logout;
 $('attendanceBtn').onclick=verifyAndRecord;
 if($('employeeForm')) {
   $('employeeForm').onsubmit=createEmployee;
   $('user_type').onchange=togglePasswordField;
   $('updateEmployeeBtn').onclick=createEmployee;
   $('clearEmployeeBtn').onclick=()=>{clearEmployeeForm(); clearStatus('employeeStatus');};
   $('loadEmployeeBtn').onclick=loadEmployeeDetails;
   $('captureFaceBtn').onclick=registerFace;
  $('deleteFaceBtn').onclick=deleteFace;
  $('employeeSelect').addEventListener('change',syncDeleteFaceButton);
   togglePasswordField();
   if($('importEmployeesBtn')) $('importEmployeesBtn').onclick=importEmployees;
   if($('employeeImportFile')) $('employeeImportFile').addEventListener('change',previewEmployeeImport);
   const refreshDefaults=()=>{validateEmployeeMapping();renderEmployeePreviewTable();};
   if($('employeeImportBrand')) $('employeeImportBrand').addEventListener('input',refreshDefaults);
   if($('employeeImportBranch')) $('employeeImportBranch').addEventListener('input',refreshDefaults);
   if($('employeePreviewColumnsToggle')) $('employeePreviewColumnsToggle').addEventListener('click',()=>{
      employeePreviewShowAllColumns=!employeePreviewShowAllColumns;
      const toggle=$('employeePreviewColumnsToggle');
      toggle.textContent=employeePreviewShowAllColumns ? 'Show mapped columns' : 'Show all CSV columns';
      toggle.setAttribute('aria-pressed',String(employeePreviewShowAllColumns));
      renderEmployeePreviewTable();
   });
   if($('downloadImportTemplateBtn')) $('downloadImportTemplateBtn').onclick=downloadEmployeeImportTemplate;
 }
 if($('refreshBtn')) $('refreshBtn').onclick=loadTodayEvents;
 try{ await loadModels(); modelsLoaded=true; showStatus('kioskStatus','success','Face models loaded. Starting camera...'); await startCamera(); $('attendanceBtn').disabled=false;
   if($('employeeForm')) { await loadMasters(); await loadEmployees(); await loadTodayEvents(); }
   showStatus('kioskStatus','success','Ready. Employee can verify face now.');
 } catch(e){console.error(e);showStatus('kioskStatus','error','Initialization failed: '+e.message);}
});

document.getElementById('brand')?.addEventListener('change',fillBrandIdentifiers);
document.getElementById('brand')?.addEventListener('input',()=>{
  if($('brand_id')) $('brand_id').value='';
  if($('branch')) $('branch').value='';
  if($('branch_id')) $('branch_id').value='';
  refreshBranchSuggestions();
});
document.getElementById('branch')?.addEventListener('input',()=>{if($('branch_id')) $('branch_id').value='';});
document.getElementById('branch')?.addEventListener('change',fillBranchIdentifier);
