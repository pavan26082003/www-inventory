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


async function loadMasters(){
  const r=await fetch('api/masters.php');
  const j=await r.json();
  if(!j.success) throw new Error(j.message||'Unable to load brand/branch masters.');
  const brandSel=$('brand_id');
  const branchSel=$('branch_id');
  brandSel.innerHTML='';
  (j.brands||[]).forEach(b=>{ const o=document.createElement('option'); o.value=b.id; o.textContent=`${b.brand_name} (${b.brand_code})`; brandSel.appendChild(o); });
  const renderBranches=()=>{
    const brandId=Number(brandSel.value);
    const current=Number(branchSel.value)||0;
    branchSel.innerHTML='<option value="">Select branch</option>';
    (j.branches||[]).filter(b=>Number(b.brand_id)===brandId).forEach(b=>{ const o=document.createElement('option'); o.value=b.id; o.textContent=`${b.branch_name} (${b.branch_code||b.id})`; branchSel.appendChild(o); });
    const exists=[...branchSel.options].some(o=>Number(o.value)===current);
    if(exists) branchSel.value=String(current);
  };
  brandSel.onchange=renderBranches;
  if((j.brands||[]).some(b=>Number(b.id)===1)) brandSel.value='1';
  renderBranches();
  if([...branchSel.options].some(o=>o.value==='1')) branchSel.value='1';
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
 if(!employeeCode){showStatus('employeeStatus','error','Employee Code is required.');return;}
 if((userType==='owner'||userType==='admin')&&!password&&!editingId){showStatus('employeeStatus','error','Password is required for owner/admin users.');return;}
 const efactorId=String($('efactor_id')?.value||'').trim();
 if(efactorId && !/^\d{1,20}$/.test(efactorId)){showStatus('employeeStatus','error','eFactor ID must contain only digits (maximum 20 digits).');$('efactor_id').focus();return;}
 const body={employee_code:employeeCode,efactor_id:efactorId,name:$('name').value,email:$('emp_email').value,phone:$('phone').value,department:$('department').value,designation:$('designation').value,user_type:userType,status:$('status').value,password:password,brand_id:$('brand_id').value,branch_id:$('branch_id').value};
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
   showStatus('employeeStatus','success',editingId?`Employee ${j.employee?.employee_code||''} updated successfully.`:`Employee ${j.employee_code||''} created successfully. Now select the employee and capture the face.`);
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
   $('user_type').value=u.user_type||'employee';
   $('status').value=u.status||'active';
   $('brand_id').value=String(u.brand_id||'');
   $('brand_id').dispatchEvent(new Event('change'));
   setTimeout(()=>{$('branch_id').value=String(u.branch_id||'');},0);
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
 if($('brand_id')) {$('brand_id').value='1'; $('brand_id').dispatchEvent(new Event('change'));}
 setTimeout(()=>{if($('branch_id')) $('branch_id').value='1';},0);
 if($('createEmployeeBtn')) $('createEmployeeBtn').style.display='inline-flex';
 if($('updateEmployeeBtn')) $('updateEmployeeBtn').style.display='none';
 togglePasswordField();
}

async function loadTodayEvents(){
 try{ const r=await fetch('api/attendance.php?date='+encodeURIComponent(new Date().toISOString().slice(0,10))); const j=await r.json(); const body=$('eventsBody'); const rows=[]; (j.data?.records||[]).forEach(rec=>(rec.attendance||[]).forEach(day=>(day.events||[]).forEach(ev=>rows.push(`<tr><td>${escapeHtml(rec.employee.name)}</td><td>${escapeHtml(ev.event_type)}</td><td>${escapeHtml(ev.event_at)}</td><td>${Number(ev.confidence||0).toFixed(2)}%</td><td>${escapeHtml(ev.location_name||'')}</td></tr>`)))); body.innerHTML=rows.length?rows.join(''):'<tr><td colspan="5" class="empty-cell">No events today.</td></tr>'; }catch(e){console.warn(e);}
}


function togglePasswordField(){ const t=$('user_type').value; const p=$('user_password'); const required=(t==='owner'||t==='admin'); if(p){p.required=required; p.placeholder=required?'Required for owner/admin':'Not used for this user type'; if(!required)p.value='';} const l=$('passwordRequiredLabel'); if(l) l.textContent=required?'(required)':'(owner/admin only)';}

function renderImportResult(data){
  const box=$('employeeImportResult');
  if(!box) return;
  box.style.display='block';
  const skipped=data?.skipped||[];
  const invalid=data?.invalid||[];
  const imported=data?.imported||[];
  let html=`<div class="import-summary"><div class="import-stat">Total rows <strong>${Number(data?.total_rows||0)}</strong></div><div class="import-stat">Imported <strong>${Number(data?.imported_count||0)}</strong></div><div class="import-stat">Skipped <strong>${Number(data?.skipped_count||0)}</strong></div><div class="import-stat">Invalid <strong>${Number(data?.invalid_count||0)}</strong></div></div>`;
  if(imported.length){
    html+=`<div class="import-section-title"><strong>Imported employees</strong></div><div class="import-empty">${imported.length} employee(s) were added successfully.</div>`;
  }
  if(skipped.length){
    html+=`<div class="import-section-title"><strong>Skipped existing employees</strong></div><div class="table-wrap"><table class="import-warning-table"><thead><tr><th>File Row</th><th>Employee Code</th><th>Name</th><th>Email</th><th>eFactor ID</th><th>Reason</th><th>Existing User</th></tr></thead><tbody>`;
    skipped.forEach(item=>{
      const ex=item.existing_employee||{};
      html+=`<tr><td>${escapeHtml(item.row_number)}</td><td>${escapeHtml(item.employee_code||'')}</td><td>${escapeHtml(item.name||'')}</td><td>${escapeHtml(item.email||'')}</td><td>${escapeHtml(item.efactor_id||'')}</td><td>${escapeHtml(item.reason||'Already exists')}</td><td>${escapeHtml((ex.employee_code||'')+' — '+(ex.name||'')+' — '+(ex.email||''))}</td></tr>`;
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
  if(!skipped.length&&!invalid.length){ html+=`<div class="import-empty">All uploaded rows were imported successfully.</div>`; }
  box.innerHTML=html;
}

async function importEmployees(){
  const input=$('employeeImportFile');
  const file=input?.files?.[0];
  if(!file){ showStatus('employeeImportStatus','error','Please select a CSV or Excel (.xlsx) file first.'); return; }
  const lower=file.name.toLowerCase();
  if(!lower.endsWith('.csv')&&!lower.endsWith('.xlsx')){ showStatus('employeeImportStatus','error','Only CSV and Excel (.xlsx) files are supported.'); return; }
  if(file.size>10*1024*1024){ showStatus('employeeImportStatus','error','The uploaded file must be 10 MB or smaller.'); return; }
  clearStatus('employeeImportStatus');
  $('employeeImportResult').style.display='none';
  showStatus('employeeImportStatus','info','Uploading employee file and importing records...');
  const formData=new FormData();
  formData.append('employee_file',file);
  try{
    const r=await fetch('api/import_employees.php',{method:'POST',body:formData});
    const j=await r.json();
    if(!r.ok||!j.success) throw new Error(j.message||'Employee import failed.');
    showStatus('employeeImportStatus',j.warning?'warning':'success',j.message||'Employee import completed.');
    renderImportResult(j.data||{});
    input.value='';
    await loadEmployees();
  }catch(err){
    showStatus('employeeImportStatus','error',err.message||'Employee import failed.');
  }
}

function downloadEmployeeImportTemplate(){
  const headers=['employee_code','efactor_id','name','email','phone','department','designation','user_type','status','password','brand_id','branch_id','display_name','first_name','last_name','profile_photo_path','joined_at','notes'];
  const sample=['EMP1001','184','John Doe','john@example.com','9876543210','IT','Software Engineer','employee','active','','1','1','John Doe','John','Doe','','2026-09-25',''];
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
   if($('downloadImportTemplateBtn')) $('downloadImportTemplateBtn').onclick=downloadEmployeeImportTemplate;
 }
 if($('refreshBtn')) $('refreshBtn').onclick=loadTodayEvents;
 try{ await loadModels(); modelsLoaded=true; showStatus('kioskStatus','success','Face models loaded. Starting camera...'); await startCamera(); $('attendanceBtn').disabled=false;
   if($('employeeForm')) { await loadMasters(); await loadEmployees(); await loadTodayEvents(); }
   showStatus('kioskStatus','success','Ready. Employee can verify face now.');
 } catch(e){console.error(e);showStatus('kioskStatus','error','Initialization failed: '+e.message);}
});
