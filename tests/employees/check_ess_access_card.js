const fs = require('fs');
const vm = require('vm');
const source = fs.readFileSync('app/Views/Hrms/pages/employees/details.php', 'utf8');
const begin = source.indexOf('            function erRenderAccessAction(data) {');
const end = source.indexOf('            function erCheckEmployeeAccess() {', begin);
if (begin < 0 || end < 0) throw new Error('Access action renderer missing');
const first = source.indexOf('data-er-reinstate-modal');
const advanced = source.indexOf('data-er-access-advanced');
if (first < 0 || advanced < 0 || first > advanced) throw new Error('Restore dialog must be outside collapsed advanced area');
const actionCode = source.slice(begin, end);
function check(name, data, expected) {
    const nodes = {};
    for (const key of ['primary', 'guidance', 'summary-status']) {
        nodes[key] = {textContent:'', disabled:true, attributes:{},
            setAttribute(k,v){this.attributes[k]=v;}, removeAttribute(k){delete this.attributes[k];}};
    }
    const context = {erIdentityNode(selector){
        if (selector === '[data-er-access-primary]') return nodes.primary;
        if (selector === '[data-er-access-guidance]') return nodes.guidance;
        if (selector === '[data-er-access-summary-status]') return nodes['summary-status'];
        if (selector === '[data-er-identity-workflow]') return data.can_link_identity === false ? null : {};
        return null;
    }};
    vm.createContext(context);
    vm.runInContext(actionCode, context);
    context.erRenderAccessAction(data);
    if (nodes.primary.textContent !== expected.title || nodes.primary.attributes['data-access-action'] !== expected.action
        || nodes.primary.disabled || nodes['summary-status'].textContent !== expected.status) {
        throw new Error(name + ': incorrect action or status ' + JSON.stringify(nodes));
    }
    console.log('PASS ESS card ' + name);
}
check('unlinked', {identity_verified:false}, {title:'Link eFactor Account',action:undefined,status:'Not enabled'});
check('unlinked without link permission', {identity_verified:false,can_link_identity:false}, {title:'Review Access',action:'review',status:'Not enabled'});
check('new verified', {identity_verified:true,can_enable:true}, {title:'Enable HRMS Access',action:'enable',status:'Not enabled'});
check('active', {identity_verified:true,login_enabled:true}, {title:'Manage Access',action:'manage',status:'HRMS Access Active'});
check('revoked', {identity_verified:true,membership_state:'revoked',can_restore:true}, {title:'Restore HRMS Access',action:'restore',status:'Previously revoked'});
check('branch conflict', {identity_verified:true,scope_conflict:true,can_enable:false}, {title:'Review Access',action:'review',status:'Not enabled'});
check('unavailable', {identity_verified:true,can_enable:false}, {title:'Review Access',action:'review',status:'Not enabled'});
