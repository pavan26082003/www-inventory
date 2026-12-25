const fs = require('fs');
const vm = require('vm');
const cp = require('child_process');
const source = fs.readFileSync('app/Views/Hrms/pages/employees/details.php', 'utf8');
const scripts = [...source.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)];
for (const [index, match] of scripts.entries()) {
    if (match[1].includes('<?')) throw new Error('PHP inside JS: render before checking');
    const result = cp.spawnSync(process.execPath, ['--check'], {input: match[1], encoding: 'utf8'});
    if (result.status !== 0) throw new Error(result.stderr);
    console.log('PASS final saved inline JS node --check block ' + (index + 1));
}
const begin = source.indexOf('            var erAccessBusy = false;');
const end = source.indexOf('            var selfAttendance = {', begin);
const access = source.slice(begin, end);
if (!access || !scripts.length) throw new Error('Missing access JS');
async function scenario(kind) {
    const logs = []; let reloads = 0;
    const button = {disabled: false, textContent: 'Save & Enable Access'};
    const nodes = {'[data-er-access-level]': {value: 'employee'}, '[data-er-access-save]':button,
        '[data-er-access-reinstate]':{disabled:false}, '[data-er-access-state]':{textContent:''}};
    const debug = {diagnostic_mode:true,failed_stage:'erp_brand_member_insert_or_update',operation:'execute',
        completed_stages:['employee_lookup'],error_category:'database',mysql_errno:1062,sqlstate:'23000',
        rollback_status:'confirmed',transactions:{erp:'started',hrms:'started'},rollbacks:{erp:'confirmed',hrms:'confirmed'},retry_safe:false};
    const body = kind === 'success' ? {success:true,data:{access_debug:{...debug, failed_stage:null}},message:'Done'} :
        {success:false,message:'Private UI message not for console',data:{...debug,error_reference:'HRMS-ACCESS-12345678',
            password:'secret-password',sql:'SELECT private',email:'private@example.test'}};
    if (kind === 'disabled') body.data = {error_reference:'HRMS-ACCESS-12345678',failed_stage:'erp_provisioning'};
    const sandbox = {
        console: Object.fromEntries(['log','error','table','groupCollapsed','groupEnd'].map(name=>[name,(...args)=>logs.push([name,...args])])),
        root:{getAttribute(name){return name==='data-access-url'?'/employees/3314/access':name==='data-csrf-hash'?'secret-csrf':'';}},
        erLastAccessAudit:null,
        erIdentityNode:selector=>nodes[selector], erAppendAuth:url=>url,
        erReloadEmployeeRecord:()=>{reloads++;}, FormData:class{append(){}},
        fetch:()=>kind==='network'?Promise.reject(new Error('secret-network-details')):
            Promise.resolve({status:kind==='success'?200:500,ok:kind==='success',json:()=>kind==='invalid'?Promise.reject(new Error('not JSON')):Promise.resolve(body)})
    };
    vm.createContext(sandbox); vm.runInContext(access,sandbox); sandbox.erSaveEmployeeAccess(false, true);
    await new Promise(resolve=>setTimeout(resolve,20));
    const text=JSON.stringify(logs);
    for (const secret of ['secret-password','SELECT private','private@example.test','secret-csrf','secret-network-details','Private UI message']) {
        if (text.includes(secret)) throw new Error('Console leaked '+secret);
    }
    if (logs.length !== 0) throw new Error('Release access action wrote browser diagnostics');
    if (kind==='success' && reloads!==1) throw new Error('Success did not reload');
    if (kind!=='success' && button.disabled) throw new Error('Failure left Save disabled');
    console.log('PASS frontend '+kind+' (mock fetch; quiet console, state)');
}
(async()=>{for(const kind of ['success','failure','disabled','invalid','network']) await scenario(kind);})().catch(error=>{console.error(error);process.exitCode=1;});
