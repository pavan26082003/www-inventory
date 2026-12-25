const $=id=>document.getElementById(id);
function esc(v){return String(v??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));}
let recognitionPage=1;
let recognitionHasMore=false;
let recognitionLoading=false;
let recognitionPageSize=25;
function localDateString(date=new Date()){
 const offsetDate=new Date(date.getTime()-date.getTimezoneOffset()*60000);
 return offsetDate.toISOString().slice(0,10);
}
async function loadDashboard(){
 const fromDate=$('filterFromDate').value, toDate=$('filterToDate').value;
 const toDateInput=$('filterToDate');
 toDateInput.setCustomValidity(fromDate&&toDate&&fromDate>toDate?'To date must be on or after from date.':'');
 if(!toDateInput.reportValidity()) return;
 const p=new URLSearchParams(); if($('filterEmployee').value) p.set('employee_id',$('filterEmployee').value); if($('filterBrand').value) p.set('brand_id',$('filterBrand').value); if($('filterBranch').value) p.set('branch_id',$('filterBranch').value); if($('filterType').value) p.set('event_type',$('filterType').value); if($('filterLocation').value) p.set('location_name',$('filterLocation').value); if(fromDate) p.set('from_date',fromDate); if(toDate) p.set('to_date',toDate);
 try{
    const [a,e]=await Promise.all([fetch('api/attendance.php?'+p.toString()),fetch('api/employees.php')]);
    const aj=await a.json(), ej=await e.json();
  const rows=[]; (aj.data?.records||[]).forEach(rec=>(rec.attendance||[]).forEach(day=>(day.events||[]).forEach(ev=>rows.push(`<tr><td>${esc(rec.employee.name)}<div class="tiny-note">${esc(rec.employee.employee_code||'')}</div></td><td>${esc(ev.brand_id ?? rec.employee.brand_id ?? '')}</td><td>${esc(ev.branch_id ?? rec.employee.branch_id ?? '')}</td><td>${esc(ev.event_at)}</td><td>${esc(ev.event_type)}</td><td>${Number(ev.confidence||0).toFixed(2)}%</td><td>${esc(ev.latitude ?? '')}</td><td>${esc(ev.longitude ?? '')}</td><td>${esc(ev.location_name||'')}</td></tr>`))));
  $('dashboardBody').innerHTML=rows.length?rows.join(''):'<tr><td colspan="9" class="empty-cell">No attendance events found.</td></tr>';
  $('totalEmployees').textContent=(ej.employees||[]).length;
  $('faceRegistered').textContent=(ej.employees||[]).filter(x=>Number(x.face_registered)).length;
  $('todayEvents').textContent=rows.length;
    loadRecognitionLogs(1);
 }catch(err){console.error(err);}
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
   $('recognitionLogs').textContent=Number(pagination.total||0).toLocaleString();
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
$('logoutBtn').onclick=async()=>{await fetch('api/admin_logout.php',{method:'POST'});location.href='login.php';};
$('applyFilter').onclick=loadDashboard;
$('recognitionPrevious')?.addEventListener('click',()=>{if(recognitionPage>1) loadRecognitionLogs(recognitionPage-1);});
$('recognitionNext')?.addEventListener('click',()=>{if(recognitionHasMore) loadRecognitionLogs(recognitionPage+1);});
$('recognitionPageSize')?.addEventListener('change',event=>{
 recognitionPageSize=Number(event.currentTarget.value)||25;
 loadRecognitionLogs(1);
});
$('todayFilter').onclick=()=>{const today=localDateString();$('filterFromDate').value=today;$('filterToDate').value=today;loadDashboard();};
$('clearFilters').onclick=()=>{
 ['filterEmployee','filterBrand','filterBranch','filterType','filterLocation','filterFromDate','filterToDate'].forEach(id=>$(id).value='');
 $('filterToDate').setCustomValidity('');
 loadDashboard();
};
loadDashboard();
