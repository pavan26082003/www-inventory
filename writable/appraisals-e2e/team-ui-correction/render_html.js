const fs = require('fs');
const detail = JSON.parse(fs.readFileSync('c:/Program Files/Ampps/www/writable/appraisals-e2e/team-ui-correction/detail-146-live.json','utf8'));
function esc(v){return String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
function sectionKey(sec){return sec.section_id!=null?('id:'+sec.section_id):(sec.section_key||('name:'+String(sec.section_name||'General').trim().toLowerCase()));}
function orderOf(sec){var n=parseInt(sec.section_order,10);return isFinite(n)?n:999;}
function mergeReviewSections(selfSections, managerSections){
  var orderKeys=[], sections=Object.create(null);
  function ensure(sec){var key=sectionKey(sec);if(!sections[key]){sections[key]={section_id:sec.section_id,section_name:sec.section_name||'General',section_order:orderOf(sec),items:[],map:Object.create(null)};orderKeys.push(key);}else{sections[key].section_order=Math.min(sections[key].section_order,orderOf(sec));}return sections[key];}
  function questionOrderOf(q){var n=parseInt(q.sort_order,10);return isFinite(n)?n:999;}
  function add(list,side){(list||[]).forEach(function(sec){var target=ensure(sec);(sec.questions||[]).forEach(function(q){var id=q.question_id!=null?String(q.question_id):'';if(!id)return;if(!target.map[id]){target.map[id]={question_id:q.question_id,employee:null,manager:null,base:q,sort_order:questionOrderOf(q)};target.items.push(target.map[id]);}else{target.map[id].sort_order=Math.min(target.map[id].sort_order,questionOrderOf(q));}target.map[id][side]=q;if(side==='manager')target.map[id].base=q;});});}
  add(selfSections,'employee');add(managerSections,'manager');
  return orderKeys.map(k=>sections[k]).filter(s=>s.items.length>0).sort((a,b)=>a.section_order-b.section_order||String(a.section_name).localeCompare(String(b.section_name)));
}
function renderQuestionComparison(item,num){
  var q=item.base||item.manager||item.employee||{}, selfQ=item.employee, managerQ=item.manager;
  var mode=managerQ&&selfQ?'shared':(managerQ?'manager':'employee');
  return '<article class="tr-question audience-'+mode+'"><div class="tr-question-text">'+esc(q.question_text||'')+'</div></article>';
}
function renderMergedSections(sections){
  return sections.map(function(section){
    return '<section class="tr-section"><div class="tr-section-head"><h4>'+esc(section.section_name||'General')+'</h4></div><div class="tr-section-body">'+section.items.map((item,i)=>renderQuestionComparison(item,i+1)).join('')+'</div></section>';
  }).join('');
}
const merged=mergeReviewSections(detail.self_sections||[], detail.manager_sections||[]);
const html=renderMergedSections(merged);
console.log('merged', merged.length);
console.log('html_len', html.length);
console.log(html.slice(0,500));
console.log('---');
console.log('section tags', (html.match(/tr-section/g)||[]).length);
console.log('question texts present', merged.map(s=>s.items.map(i=>(i.base||{}).question_text).join(' | ')));
