const self_sections = [
  {section_name:"Production / Field Output", section_id:null, section_order:0, questions:[
    {question_id:19, question_text:"Enter planned output", question_type:"kra", is_required:1, is_answered:1, answer:{rating_value:10, answer_text:"Best"}, meta:{}}
  ]},
  {section_name:"Attendance & Field Exceptions", section_id:null, section_order:1, questions:[
    {question_id:20, question_text:"Explain delays", question_type:"text", is_required:0, is_answered:1, answer:{answer_text:"Test Game"}, meta:{}}
  ]}
];
const manager_sections = [
  {section_name:"Manager Feedback", section_id:null, section_order:2, questions:[
    {question_id:21, question_text:"Rate quality", question_type:"rating_5", is_required:1, is_answered:0, answer:{}, meta:{}}
  ]}
];

// paste merge logic from file
function sectionKey(sec) { return sec.section_id != null ? ('id:' + sec.section_id) : (sec.section_key || ('name:' + String(sec.section_name || 'General').trim().toLowerCase())); }
function orderOf(sec) { var n = parseInt(sec.section_order, 10); return isFinite(n) ? n : 999; }
function mergeReviewSections(selfSections, managerSections) {
  var orderKeys = [], sections = Object.create(null);
  function ensure(sec) {
    var key = sectionKey(sec);
    if (!sections[key]) {
      sections[key] = { section_id: sec.section_id, section_name: sec.section_name || 'General', section_order: orderOf(sec), items: [], map: Object.create(null) };
      orderKeys.push(key);
    } else {
      sections[key].section_order = Math.min(sections[key].section_order, orderOf(sec));
    }
    return sections[key];
  }
  function questionOrderOf(q) { var n = parseInt(q.sort_order, 10); return isFinite(n) ? n : 999; }
  function add(list, side) {
    (list || []).forEach(function (sec) {
      var target = ensure(sec);
      (sec.questions || []).forEach(function (q) {
        var id = q.question_id != null ? String(q.question_id) : '';
        if (!id) return;
        if (!target.map[id]) {
          target.map[id] = { question_id: q.question_id, employee: null, manager: null, base: q, sort_order: questionOrderOf(q) };
          target.items.push(target.map[id]);
        } else {
          target.map[id].sort_order = Math.min(target.map[id].sort_order, questionOrderOf(q));
        }
        target.map[id][side] = q;
        if (side === 'manager') target.map[id].base = q;
      });
    });
  }
  add(selfSections, 'employee');
  add(managerSections, 'manager');
  return orderKeys.map(function (key) { return sections[key]; }).filter(function (sec) { return sec.items.length > 0; });
}
const merged = mergeReviewSections(self_sections, manager_sections);
console.log('merged_count', merged.length);
merged.forEach(s => console.log(s.section_name, s.items.length, s.items.map(i => ({id:i.question_id, emp:!!i.employee, mgr:!!i.manager}))));
