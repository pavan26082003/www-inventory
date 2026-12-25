const $=id=>document.getElementById(id);
function esc(v){return String(v??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));}
let recognitionPage=1;
let recognitionHasMore=false;
let recognitionLoading=false;
let recognitionPageSize=25;
let attendancePage=1;
let attendanceHasMore=false;
let attendancePageSize=25;
let attendanceRequestId=0;
let activeAttendanceFilters=new URLSearchParams();
function localDateString(date=new Date()){
 const offsetDate=new Date(date.getTime()-date.getTimezoneOffset()*60000);
 return offsetDate.toISOString().slice(0,10);
}
function buildAttendanceFilters(){
 const fromDate=$('filterFromDate').value, toDate=$('filterToDate').value;
 const toDateInput=$('filterToDate');
 toDateInput.setCustomValidity(fromDate&&toDate&&fromDate>toDate?'To date must be on or after from date.':'');
 if(!toDateInput.reportValidity()) return null;
 const p=new URLSearchParams(); if($('filterEmployee').value.trim()) p.set('employee_code',$('filterEmployee').value.trim()); if($('filterBrand').value) p.set('brand_id',$('filterBrand').value); if($('filterBranch').value) p.set('branch_id',$('filterBranch').value); if($('filterType').value) p.set('event_type',$('filterType').value); if($('filterLocation').value) p.set('location_name',$('filterLocation').value); if(fromDate) p.set('from_date',fromDate); if(toDate) p.set('to_date',toDate);
 return p;
}
async function loadDashboard(){
 try{
   const response=await fetch('api/employees.php');
   const ej=await response.json();
   if(!response.ok||!ej.success) throw new Error(ej.message||'Unable to load employees.');
  $('totalEmployees').textContent=(ej.employees||[]).length;
  $('faceRegistered').textContent=(ej.employees||[]).filter(x=>Number(x.face_registered)).length;
   loadAttendanceEvents(1);
   loadRecognitionLogs(1);
 }catch(err){console.error(err);}
}
async function loadAttendanceEvents(page){
 const requestId=++attendanceRequestId;
 const previousButton=$('attendancePrevious'), nextButton=$('attendanceNext');
 if(previousButton) previousButton.disabled=true;
 if(nextButton) nextButton.disabled=true;
 $('dashboardBody').innerHTML='<tr><td colspan="9" class="empty-cell">Loading...</td></tr>';
 const params=new URLSearchParams(activeAttendanceFilters);
 params.set('page',String(page));
 params.set('per_page',String(attendancePageSize));
 try{
   const response=await fetch('api/attendance.php?'+params.toString());
   const result=await response.json();
   if(!response.ok||!result.success) throw new Error(result.message||'Unable to load attendance events.');
   if(requestId!==attendanceRequestId) return;
   const records=result.data?.records||[];
   const rows=[];
   records.forEach(rec=>(rec.attendance||[]).forEach(day=>(day.events||[]).forEach(ev=>rows.push(`<tr><td>${esc(rec.employee.name)}<div class="tiny-note">${esc(rec.employee.employee_code||'')}</div></td><td>${esc(ev.brand_id ?? rec.employee.brand_id ?? '')}</td><td>${esc(ev.branch_id ?? rec.employee.branch_id ?? '')}</td><td>${esc(ev.event_at)}</td><td>${esc(ev.event_type)}</td><td>${Number(ev.confidence||0).toFixed(2)}%</td><td>${esc(ev.latitude ?? '')}</td><td>${esc(ev.longitude ?? '')}</td><td>${esc(ev.location_name||'')}</td></tr>`))));
   $('dashboardBody').innerHTML=rows.length?rows.join(''):'<tr><td colspan="9" class="empty-cell">No attendance events found.</td></tr>';
   const pagination=result.data?.pagination||{};
   attendancePage=Number(pagination.page||page);
   attendanceHasMore=Boolean(pagination.has_more);
  const allEvents=Number(pagination.total_all);
  const resultEvents=Number(pagination.total);
  const todayEventsElement=$('todayEvents');
  if(todayEventsElement) todayEventsElement.textContent=(allEvents>0?allEvents:(Number.isFinite(resultEvents)?resultEvents:0)).toLocaleString();
   const pageInfo=$('attendancePageInfo');
   if(pageInfo) pageInfo.textContent=`Page ${attendancePage} of ${Math.max(1,Number(pagination.total_pages||0))}`;
   if(previousButton) previousButton.disabled=attendancePage<=1;
   if(nextButton) nextButton.disabled=!attendanceHasMore;
 }catch(err){
   if(requestId!==attendanceRequestId) return;
   console.error(err);
   $('dashboardBody').innerHTML='<tr><td colspan="9" class="empty-cell">Unable to load attendance events.</td></tr>';
   const pageInfo=$('attendancePageInfo');
   if(pageInfo) pageInfo.textContent='Page unavailable';
 }finally{
   if(requestId===attendanceRequestId){
    if(previousButton) previousButton.disabled=attendancePage<=1;
    if(nextButton) nextButton.disabled=!attendanceHasMore;
   }
 }
}
function applyAttendanceFilters(){
 const filters=buildAttendanceFilters();
 if(!filters) return;
 activeAttendanceFilters=filters;
 loadAttendanceEvents(1);
}
async function loadRecognitionLogs(page){
 if(recognitionLoading) return;
 recognitionLoading=true;
 const previousButton=$('recognitionPrevious'), nextButton=$('recognitionNext');
 if(previousButton) previousButton.disabled=true;
 if(nextButton) nextButton.disabled=true;
 $('recognitionBody').innerHTML='<tr><td colspan="5" class="empty-cell">Loading...</td></tr>';
 try{
    const params=new URLSearchParams({page:String(page),per_page:String(recognitionPageSize)});
    const response=await fetch('api/recognition_logs.php?'+params.toString());
    const result=await response.json();
    if(!response.ok||!result.success) throw new Error(result.message||'Unable to load recognition logs.');
    const records=result.data?.records||[];
    const rows=records.map(x=>`<tr><td>${esc(x.name)}</td><td>${esc(x.compared_at)}</td><td>${Number(x.match_percentage||0).toFixed(2)}%</td><td>${Number(x.is_match)?'YES':'NO'}</td><td>${esc(x.mode)}</td></tr>`);
    $('recognitionBody').innerHTML=rows.length?rows.join(''):'<tr><td colspan="5" class="empty-cell">No recognition logs found.</td></tr>';
    recognitionPage=Number(result.data?.pagination?.page||page);
    recognitionHasMore=Boolean(result.data?.pagination?.has_more);
   const pagination=result.data?.pagination||{};
   recognitionPageSize=Number(pagination.per_page||recognitionPageSize);
   if($('recognitionLogs')) $('recognitionLogs').textContent=Number(pagination.total||0).toLocaleString();
    const pageInfo=$('recognitionPageInfo');
   if(pageInfo) pageInfo.textContent=`Page ${recognitionPage} of ${Math.max(1,Number(pagination.total_pages||0))}`;
    if(previousButton) previousButton.disabled=recognitionPage<=1;
   if(nextButton) nextButton.disabled=!recognitionHasMore;
 }catch(err){
    console.error(err);
    $('recognitionBody').innerHTML='<tr><td colspan="5" class="empty-cell">Unable to load recognition logs.</td></tr>';
    const pageInfo=$('recognitionPageInfo');
    if(pageInfo) pageInfo.textContent='Page unavailable';
 }
 finally{recognitionLoading=false;}
}
const page=document.querySelector('[data-dashboard-page]')?.dataset.dashboardPage||'overview';
if($('logoutBtn')) $('logoutBtn').onclick=async()=>{await fetch('api/admin_logout.php',{method:'POST'});location.href='login.php';};
if($('applyFilter')) $('applyFilter').onclick=applyAttendanceFilters;
$('recognitionPrevious')?.addEventListener('click',()=>{if(recognitionPage>1) loadRecognitionLogs(recognitionPage-1);});
$('recognitionNext')?.addEventListener('click',()=>{if(recognitionHasMore) loadRecognitionLogs(recognitionPage+1);});
$('recognitionPageSize')?.addEventListener('change',event=>{recognitionPageSize=Number(event.currentTarget.value)||25;loadRecognitionLogs(1);});
$('attendancePrevious')?.addEventListener('click',()=>{if(attendancePage>1) loadAttendanceEvents(attendancePage-1);});
$('attendanceNext')?.addEventListener('click',()=>{if(attendanceHasMore) loadAttendanceEvents(attendancePage+1);});
$('attendancePageSize')?.addEventListener('change',event=>{attendancePageSize=Number(event.currentTarget.value)||25;loadAttendanceEvents(1);});
if($('todayFilter')) $('todayFilter').onclick=()=>{const today=localDateString();$('filterFromDate').value=today;$('filterToDate').value=today;applyAttendanceFilters();};
if($('clearFilters')) $('clearFilters').onclick=()=>{
 ['filterEmployee','filterBrand','filterBranch','filterType','filterLocation','filterFromDate','filterToDate'].forEach(id=>$(id).value='');
 $('filterToDate').setCustomValidity('');
 applyAttendanceFilters();
};
if(page==='overview') loadDashboard();
else if(page==='attendance') applyAttendanceFilters();
else if(page==='recognition') loadRecognitionLogs(1);
