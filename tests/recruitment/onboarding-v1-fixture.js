/* In-memory responses and browser interaction checks. Never included by HRMS. */
(function () {
    'use strict';
    var base = '/mock/hrms/admin/recruitment/onboarding', calls = [], failure = false, readOnly = false, delay = false;
    function date(delta) { var d = new Date(); d.setDate(d.getDate()+delta); return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0'); }
    var rows = Array.from({length:12},function(_,i) { return {id:i+1,candidate_id:100+i,candidate_name:'UI Test '+String(i+1).padStart(2,'0'),candidate_email:'candidate'+i+'@example.invalid',candidate_mobile:'555000'+String(i).padStart(4,'0'),job_title:'Quality Engineer',department_name:i%2?'Engineering':'Operations',branch_name:'Test branch',joining_date:i===11?null:date(i-2),onboarding_type:'candidate_joining',onboarding_status:i===0?'ready_to_join':'in_progress',offer_id:100+i,offer_status:'accepted',offer_employment_type:'full_time',total_tasks:6,completed_tasks:5,main_user_id:i===1?201:0,required_documents:1,verified_required_documents:1,pending_required_documents:0,created_at:date(-10)+' 10:00:00',updated_at:date(-1)+' 11:00:00',notes:i===0?'Actual fixture note <not HTML>':''}; });
    var capabilities = {can_manage:true,can_verify_documents:true,can_verify_identity:true,can_manage_acknowledgements:true,can_manage_handovers:true,can_approve_readiness:true,can_convert:true,can_waive:true};
    window.fetch = function (url,options) {
        var pathname = new URL(url,location.origin).pathname, isPost = options && options.method === 'POST';
        calls.push({path:pathname,method:isPost?'POST':'GET',body:options && options.body});
        if (pathname.indexOf('/mock/') !== 0) return Promise.reject(new Error('Non-mock network access blocked by isolated test harness.'));
        if (failure && pathname === base) return Promise.resolve(new Response('<html>Unexpected sign-in</html>',{status:200}));
        var id = Number(pathname.split('/').pop()), data = {};
        if (isPost) data = {employee_id:99999};
        else if (pathname === base) data = {rows:rows,capabilities:readOnly?{}:capabilities};
        else if (pathname.indexOf('/readiness/')>=0) data = {ready:true,conversion_ready:true,readiness_approved:true,failed_rule_count:0,rules:[{key:'documents',label:'Required documents verified',state:'pass'},{key:'tasks',label:'Required checklist',state:'pass'},{key:'identity',label:'eFactor identity',state:id===2?'pass':'optional',blocker:'Identity can be linked later.'}]};
        else if (pathname.indexOf('/tasks/')>=0) data = {rows:Array.from({length:6},function(_,i){return {id:id*100+i,task_title:'Candidate '+id+' task '+i,task_type:i===5?'account':'general',status:i===5?'pending':'completed',notes:i===0?'Checklist note':''};})};
        else if (pathname.indexOf('/documents/')>=0 || /\/documents$/.test(pathname)) data = {rows:[{id:id*100,document_type_name:'Qualification',requirement_status:'submitted',verification_status:'verified',is_required:1,local_current_version_id:501}],upload_driver:'secure_local',vault_available:false};
        else if (pathname.indexOf('/assets/')>=0) data = {rows:[]};
        else if (pathname.indexOf('/acknowledgements/')>=0) data = {rows:[],templates:[]};
        else data = {rows:[]};
        var response = new Response(JSON.stringify({success:true,data:data}),{status:200,headers:{'Content-Type':'application/json'}});
        return new Promise(function(resolve) {setTimeout(function(){resolve(response);},delay && /\/1$/.test(pathname)?150:0);});
    };
    function wait(ms) {return new Promise(function(resolve){setTimeout(resolve,ms || 35);});}
    function q(s) {return document.querySelector('[data-tmo-root] '+s);}
    function click(s) {var el=q(s); if(!el)throw new Error('Missing control '+s); el.click();}
    function change(s,value,type) {var el=q(s);el.value=value;el.dispatchEvent(new Event(type || 'change',{bubbles:true}));}
    document.addEventListener('DOMContentLoaded',function(){
        document.getElementById('test-theme').onclick=function(){var dark=document.documentElement.getAttribute('data-theme')!=='dark'; document.documentElement.setAttribute('data-theme',dark?'dark':'light');};
        document.getElementById('test-run').onclick=async function(){
            var results=[],out=document.getElementById('test-results');
            function assert(name,value){results.push((value?'PASS ':'FAIL ')+name);out.textContent=results.join('\n');if(!value)throw new Error(name);}
            try {
                assert('drawer closed on load',!q('[data-drawer]').classList.contains('open'));
                assert('six live KPIs',document.querySelectorAll('[data-summary-filter]').length===6);
                assert('table: six cells per row',Array.from(document.querySelectorAll('[data-list] tr')).every(function(r){return r.cells.length===6;}));
                assert('pagination limits to ten rows',document.querySelectorAll('[data-list] tr').length===10);
                change('[data-search]','5550000003','input');assert('phone search',document.querySelectorAll('[data-list] tr').length===1);click('[data-clear-filters]');
                change('[data-department-filter]','Engineering');assert('department filter',document.querySelectorAll('[data-list] tr').length===6);click('[data-clear-filters]');
                change('[data-joining-filter]','past');assert('joining date filter',document.querySelectorAll('[data-list] tr').length===2);click('[data-clear-filters]');
                change('[data-status-filter]','ready_to_join');assert('status filter',document.querySelectorAll('[data-list] tr').length===1);click('[data-clear-filters]');
                click('[data-summary-filter="efactor_pending"]');assert('KPI and select agree',q('[data-status-filter]').value==='efactor_pending');click('[data-clear-filters]');
                change('[data-sort]','joining_desc');assert('newest joining sort',q('[data-list] tr').getAttribute('data-record-id')==='11');
                click('[data-page-nav="next"]');assert('undated joins sorted last',q('[data-list] tr:last-child').getAttribute('data-record-id')==='12');click('[data-page-nav="prev"]');
                click('[data-view-mode="card"]');assert('card view',q('.tmo-table').classList.contains('is-card'));click('[data-view-mode="list"]');
                change('[data-search]','UI Test 01','input');click('[data-open="1"]');await wait();
                assert('correct candidate opened',q('[data-drawer-name]').textContent==='UI Test 01');
                assert('drawer focus',document.activeElement===q('[data-close-drawer]'));
                assert('no identity provisional conversion enabled',!q('[data-action="convert-employee"]').disabled && q('[data-action="convert-employee"]').textContent.indexOf('Provisional')>=0);
                assert('exact 5/6 progress',q('[data-drawer-progress-label]').textContent.indexOf('5 / 6')>=0 && q('[data-drawer-progress-bar]').value===83);
                ['documents','checklist','efactor','notes','activity','summary'].forEach(function(tab){click('[data-tmo-tab="'+tab+'"]');assert(tab+' tab works',q('[data-tmo-tab-panel="'+tab+'"]').classList.contains('active'));});
                click('[data-tmo-tab="documents"]');click('[data-tmo-tab-panel="documents"] [data-subtab="acks"]');assert('forms preserved',q('[data-tmo-tab-panel="acks"]').classList.contains('active'));
                click('[data-tmo-tab="checklist"]');click('[data-tmo-tab-panel="checklist"] [data-subtab="assets"]');assert('handovers preserved',q('[data-tmo-tab-panel="assets"]').classList.contains('active'));
                click('[data-tmo-tab="notes"]');assert('notes escaped',q('[data-candidate-notes]').textContent.indexOf('<not HTML>')>=0 && !q('[data-candidate-notes] not'));
                click('[data-action="convert-employee"]');assert('provisional confirmation',q('[data-confirm-message]').textContent.indexOf('provisional')>=0);click('[data-confirm-submit]');await wait(80);
                assert('handoff endpoint preserved (mock only)',calls.some(function(c){return c.path===base+'/convert-employee' && c.method==='POST' && JSON.parse(c.body).onboarding_id===1;}));
                click('[data-close-drawer]');assert('drawer closes',!q('[data-drawer]').classList.contains('open'));
                click('[data-clear-filters]');change('[data-search]','UI Test 01','input');click('[data-row-more="1"]');assert('real overflow shortcuts',!q('[data-row-menu]').hidden);click('[data-candidate-shortcut="1"][data-shortcut-tab="documents"]');await wait();assert('overflow opens documents',q('[data-tmo-tab-panel="documents"]').classList.contains('active'));click('[data-close-drawer]');
                delay=true;click('[data-open="1"]');click('[data-close-drawer]');click('[data-clear-filters]');change('[data-search]','UI Test 02','input');click('[data-open="2"]');await wait(200);assert('stale candidate response ignored',q('[data-task-list]').textContent.indexOf('Candidate 2 task')>=0 && q('[data-task-list]').textContent.indexOf('Candidate 1 task')<0);click('[data-close-drawer]');delay=false;
                readOnly=true;click('[data-refresh]');await wait();click('[data-open="2"]');await wait();assert('view-only write controls hidden',q('[data-action="convert-employee"]').hidden && !q('[data-task-toggle]') && q('.tmo-admin-menu').hidden);click('[data-close-drawer]');readOnly=false;
                failure=true;click('[data-refresh]');await wait();assert('invalid JSON is visible error, not empty success',q('[data-queue-notice]').textContent.indexOf('unexpected response')>=0);failure=false;click('[data-refresh]');await wait();click('[data-clear-filters]');
                assert('refresh never automatically opens drawer',!q('[data-drawer]').classList.contains('open'));
                out.textContent=results.join('\n')+'\nAll UI checks passed. Mock responses only; no product records changed.';
            } catch(e) {out.textContent=results.join('\n')+'\nERROR '+e.message;}
        };
    });
})();
