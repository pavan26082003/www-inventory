/**
 * Verifies the HRMS browser diagnostics never surface sensitive content.
 * Loads the real HRMSDiag block out of hrms.js and feeds it hostile bodies.
 *
 * Run: node tests/hrms/hrms_diagnostics_leak_test.js
 */
const fs = require('fs');
const path = require('path');

const jsPath = path.join(__dirname, '..', '..', 'HRMS_Assets', 'js', 'hrms.js');
const src = fs.readFileSync(jsPath, 'utf8');

const start = src.indexOf('var HRMSDiag = (function () {');
const end = src.indexOf('window.HRMSDiag = HRMSDiag;');
if (start === -1 || end === -1) {
  console.error('FAIL: HRMSDiag block not found in hrms.js');
  process.exit(1);
}

const captured = [];
global.window = {};
global.console = {
  groupCollapsed: (s) => captured.push(s),
  group: (s) => captured.push(s),
  groupEnd: () => {},
  log: (s) => captured.push(s),
  warn: (s) => captured.push(s),
  error: (s) => captured.push(s)
};

eval(src.slice(start, end));

const FORBIDDEN = [
  { label: 'SQL keyword', re: /\b(SELECT|INSERT INTO|UPDATE\s+\w+\s+SET|DELETE FROM)\b/i },
  { label: 'SQLSTATE', re: /SQLSTATE\[/i },
  { label: 'absolute unix path', re: /\/(var|home|usr|etc|opt)\// },
  { label: 'absolute windows path', re: /[A-Za-z]:\\/ },
  { label: 'stack frame', re: /#\d+\s+\// },
  { label: 'password', re: /password\s*[:=]\s*(?!\[redacted\])\S/i },
  { label: 'csrf token', re: /csrf\w*\s*[:=]\s*(?!\[redacted\])\S/i },
  { label: 'session id', re: /PHPSESSID\s*[:=]\s*(?!\[redacted\])\S/i },
  { label: 'long hash', re: /\b[a-f0-9]{32,}\b/i }
];

const hostileBodies = [
  {
    name: 'MySQL exception HTML',
    body: "<pre>mysqli_sql_exception: Unknown column 'u.employment_stage' in 'field list' " +
          "SELECT u.id, u.employment_stage FROM hrms_users u WHERE u.brand_id = 1 " +
          "in /var/www/html/app/Models/HRMS/HRMSEmployeeModel.php:214</pre>"
  },
  {
    name: 'PDO SQLSTATE JSON',
    body: JSON.stringify({
      success: false,
      message: "SQLSTATE[42S22]: Column not found: 1054 Unknown column 'x' in 'field list'"
    })
  },
  {
    name: 'stack trace body',
    body: "Fatal error\n#0 /var/www/html/app/Controllers/X.php(88): foo()\n#1 /var/www/html/index.php(23): bar()"
  },
  {
    name: 'credentials in body',
    body: "DB connect failed: password=SuperSecret123 csrf_token=ab12cd34 PHPSESSID=9f8e7d6c"
  },
  {
    name: 'windows path',
    body: "Error in C:\\Program Files\\Ampps\\www\\app\\Models\\HRMS\\HRMSEmployeeModel.php on line 214"
  },
  {
    name: 'sha256 hash',
    body: "evidence_hash mismatch: 9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08"
  },
  {
    name: 'well-formed sanitized JSON (should pass through)',
    body: JSON.stringify({
      success: false,
      message: 'Employee Directory data could not be loaded.',
      diagnostic: { stage: 'payload:getEmployeeListPageData', error_id: 'HRMS-ED-20260909-104233-a71c' }
    })
  },
  {
    name: 'sanitized HTML with reference lines',
    body: "<pre>Employee Directory data could not be loaded.\n\nReference: HRMS-ED-20260909-104233-a71c\nStage: payload:getEmployeeListPageData</pre>"
  }
];

let failures = 0;

console.log = (...a) => process.stdout.write(a.join(' ') + '\n');
const out = (s) => process.stdout.write(s + '\n');

out('=== HRMS DIAGNOSTICS LEAK TEST ===\n');

for (const testCase of hostileBodies) {
  captured.length = 0;
  HRMSDiag.requestFailure('[HRMS Employee Directory]', {
    url: '/index.php/hrms/admin/page/employee-list',
    method: 'GET',
    status: 500,
    contentType: 'text/html',
    body: testCase.body
  });

  const printed = captured.join('\n');
  const leaks = FORBIDDEN.filter((f) => f.re.test(printed)).map((f) => f.label);

  if (leaks.length) {
    failures++;
    out(`FAIL  ${testCase.name}`);
    out(`      leaked: ${leaks.join(', ')}`);
    out(`      output: ${printed.replace(/\n/g, ' | ')}`);
  } else {
    out(`PASS  ${testCase.name}`);
  }
}

/* The sanitized case must still carry stage + error id through. */
captured.length = 0;
HRMSDiag.requestFailure('[HRMS Employee Directory]', {
  url: '/index.php/hrms/admin/page/employee-list',
  status: 500,
  contentType: 'application/json',
  body: hostileBodies[6].body
});
const good = captured.join('\n');
const keepsStage = good.includes('payload:getEmployeeListPageData');
const keepsId = good.includes('HRMS-ED-20260909-104233-a71c');
out('');
out(`${keepsStage ? 'PASS' : 'FAIL'}  stage survives sanitization`);
out(`${keepsId ? 'PASS' : 'FAIL'}  error_id survives sanitization`);
if (!keepsStage || !keepsId) failures++;

/* Daily attendance inconsistency shape. */
captured.length = 0;
HRMSDiag.inconsistent('[HRMS Daily Attendance]', {
  HTTP: 200,
  Stage: 'daily-data',
  rows: 0,
  filtered_employee_count: 26,
  total_employees: 26,
  Warning: 'API returned positive filtered count with zero rows'
});
const daily = captured.join('\n');
const dailyOk = daily.includes('rows: 0') &&
  daily.includes('filtered_employee_count: 26') &&
  daily.includes('total_employees: 26');
out(`${dailyOk ? 'PASS' : 'FAIL'}  daily attendance counts printed`);
if (!dailyOk) failures++;

out('');
out(failures === 0 ? 'RESULT: PASS' : `RESULT: FAIL (${failures})`);
process.exit(failures === 0 ? 0 : 1);
