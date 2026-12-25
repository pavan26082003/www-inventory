'use strict';
// Static syntax only. Does not execute page handlers or perform HTTP requests.
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const root = path.resolve(__dirname, '../..');
const dir = path.join(root, 'app/Views/Hrms/pages/employees');
const results = [];
for (const name of fs.readdirSync(dir).filter(x => x.endsWith('.php'))) {
  const source = fs.readFileSync(path.join(dir, name), 'utf8').replace(/<\?(?:php|=)[\s\S]*?\?>/gi, 'null');
  const pattern = /<script\b([^>]*)>([\s\S]*?)<\/script>/gi;
  let match, count = 0;
  while ((match = pattern.exec(source))) {
    if (/\bsrc\s*=/i.test(match[1]) || /application\/json/i.test(match[1])) continue;
    new vm.Script(match[2], { filename: name + '#' + (++count) });
  }
  results.push({file: name, scripts: count, status: 'PASS'});
}
new vm.Script(fs.readFileSync(path.join(root, 'HRMS_Assets/js/hrms.js'), 'utf8'), {filename: 'hrms.js'});
const directorySource = fs.readFileSync(path.join(dir, 'list.php'), 'utf8');
const filterCode = directorySource.slice(directorySource.indexOf('function normalize(value)'), directorySource.indexOf('Object.keys(filters).forEach'));
const filterTests = [];
for (const [name, selected, expected] of [
  ['all', {}, 2], ['search', {search: 'ALPHA'}, 1], ['no_results', {search: 'EMV1_NO_MATCH'}, 0],
  ['branch', {branch: '1'}, 1], ['department', {department: '10'}, 1], ['designation', {designation: '100'}, 1],
  ['employment', {employment: 'full_time'}, 1], ['status', {status: 'inactive'}, 1], ['combined', {branch: '1', status: 'inactive'}, 0]
]) {
  const values = [{search:'alpha emv1',branch:'1',department:'10',designation:'100',employment:'full_time',status:'active'}, {search:'beta emv1',branch:'2',department:'20',designation:'200',employment:'contract',status:'inactive'}];
  const rows = values.map(data => ({hidden: false, getAttribute(key) {return data[key.replace('data-', '')];}, classList: {toggle(key, hidden) {this.row.hidden = hidden;}}}));
  rows.forEach(row => {row.classList.row = row;});
  const context = {rows, filters: Object.fromEntries(['search','branch','department','designation','employment','status'].map(key => [key, {value:selected[key] || ''}])), resultCount: {}, empty: {}};
  vm.runInNewContext(filterCode + '\napplyFilters();', context);
  const actual = rows.filter(row => !row.hidden).length;
  filterTests.push({name, expected, actual, status: actual === expected ? 'PASS' : 'FAIL'});
}
console.log(JSON.stringify({pageScripts: results, shellSyntax: 'PASS', filterTests, limitation: 'PHP expressions replaced with null; filters tested with DOM doubles, not a browser'}, null, 2));
if (filterTests.some(row => row.status !== 'PASS')) process.exitCode = 1;
