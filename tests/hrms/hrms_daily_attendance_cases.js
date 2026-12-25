/**
 * Daily Attendance grid regression cases.
 *
 * Lifts renderRows()/renderRowHtml()/updateFooter() and the console helper out
 * of app/Views/Hrms/pages/attendance/daily.php and runs the real code against
 * the four cases that matter, rather than asserting on source text.
 *
 * Run: node tests/hrms/hrms_daily_attendance_cases.js
 */
'use strict';

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const VIEW = path.join(__dirname, '..', '..', 'app', 'Views', 'Hrms', 'pages', 'attendance', 'daily.php');
const src = fs.readFileSync(VIEW, 'utf8');

let failures = 0;
function res(ok, name, detail) {
    if (!ok) failures++;
    console.log((ok ? 'PASS  ' : 'FAIL  ') + '  ' + name + (detail ? ' — ' + detail : ''));
}

/* ---------- lift the real functions out of the view ---------- */

function extract(startMarker, openChar, closeChar) {
    const start = src.indexOf(startMarker);
    if (start === -1) throw new Error('marker not found: ' + startMarker);

    let i = src.indexOf(openChar, start);
    let depth = 0;
    for (; i < src.length; i++) {
        if (src[i] === openChar) depth++;
        else if (src[i] === closeChar) {
            depth--;
            if (depth === 0) break;
        }
    }
    return src.slice(start, i + 1);
}

const pieces = [
    extract('const diag = (function() {', '{', '}') + ')();',
    extract('function renderRows(rows) {', '{', '}'),
    extract('function safeRowIdentifier(row) {', '{', '}'),
    extract('function renderRowHtml(row, index) {', '{', '}'),
    extract('function updateFooter() {', '{', '}')
];

/* ---------- minimal environment ---------- */

const footerNodes = [{ textContent: '' }, { textContent: '' }];
const bodyNode = { innerHTML: '' };
const emptyNode = { visible: false, classList: { toggle: function(c, on) { emptyNode.visible = !!on; } } };

const warnings = [];
const sandbox = {
    console: {
        log: function() {},
        warn: function(label, fields) { warnings.push({ label: label, fields: fields }); },
        error: function(label, fields) { warnings.push({ label: label, fields: fields }); },
        groupCollapsed: function(label) { warnings.push({ label: label, fields: null }); },
        groupEnd: function() {}
    },
    state: { rows: [], rendered: 0, total: 0, stats: {} },
    body: bodyNode,
    empty: emptyNode,
    root: { querySelectorAll: function() { return footerNodes; } },
    ensureAttendanceTableVisible: function() {},
    refreshIcons: function() {},
    // helpers renderRowHtml() leans on
    esc: function(v) { return String(v == null ? '' : v); },
    normalizeStatus: function(v) { return String(v || 'present'); },
    statusClass: function(v) { return 'is-' + v; },
    label: function(v) { return v; },
    sourceWithEvidence: function() { return 'device'; },
    avatarHtml: function() { return '<span class="ad-avatar"></span>'; },
    formatMinutes: function(m) { return String(m) + 'm'; }
};
vm.createContext(sandbox);
// `const diag` is lexical and would not land on the context global.
vm.runInContext(pieces.join('\n') + '\nthis.diag = diag;', sandbox);

function goodRow(i) {
    return {
        employee_code: 'EMP' + String(1000 + i),
        user_id: i + 1,
        display_name: 'Employee ' + i,
        department_name: 'Ops',
        shift_name: 'General',
        status: 'present',
        work_minutes: 480
    };
}

function countRows(html) {
    const m = html.match(/<tr /g);
    return m ? m.length : 0;
}

function reset() {
    warnings.length = 0;
    bodyNode.innerHTML = '';
    sandbox.state.rows = [];
    sandbox.state.rendered = 0;
}

console.log('=== DAILY ATTENDANCE GRID REGRESSION CASES ===\n');

/* Case 1 — rows=26, filtered=26 → 26 rows visible */
reset();
const full = [];
for (let i = 0; i < 26; i++) full.push(goodRow(i));
sandbox.state.total = 26;
sandbox.renderRows(full);
sandbox.updateFooter();
res(countRows(bodyNode.innerHTML) === 26, 'Case 1: rows=26 filtered=26', countRows(bodyNode.innerHTML) + ' rows in DOM');
res(!emptyNode.visible, 'Case 1: empty state hidden', 'empty state not shown');
res(footerNodes[0].textContent === 'Showing 26 of 26 employees', 'Case 1: footer', footerNodes[0].textContent);

/* Case 2 — rows=0, filtered=0 → empty state */
reset();
sandbox.state.total = 0;
sandbox.renderRows([]);
sandbox.updateFooter();
res(countRows(bodyNode.innerHTML) === 0, 'Case 2: rows=0 filtered=0', 'no rows rendered');
res(emptyNode.visible, 'Case 2: empty state shown', 'empty state visible');
res(footerNodes[0].textContent === 'Showing 0 of 0 employees', 'Case 2: footer', footerNodes[0].textContent);

/* Case 4 — one malformed row must not destroy the other 25 */
reset();
const mixed = [];
for (let i = 0; i < 26; i++) mixed.push(i === 7 ? null : goodRow(i));
sandbox.state.total = 26;
sandbox.renderRows(mixed);
sandbox.updateFooter();

const renderedCount = countRows(bodyNode.innerHTML);
res(renderedCount === 25, 'Case 4: malformed row skipped, rest survive', renderedCount + ' of 26 rendered');
res(renderedCount > 0, 'Case 4: grid is not blanked', 'previously innerHTML was never assigned');

const skipWarn = warnings.filter(function(w) { return w.label === '[HRMS Daily Attendance Row Skipped]'; });
res(skipWarn.length === 1, 'Case 4: skipped row reported to console', skipWarn.length + ' warning(s)');
res(
    footerNodes[0].textContent === 'Showing 25 of 26 employees',
    'Case 4: footer counts only rendered rows',
    footerNodes[0].textContent
);

/*
 * The console must identify a skipped row, never dump it. Build a row that
 * carries real personal data and throws during rendering.
 */
reset();
sandbox.state.total = 1;
const sensitive = {
    employee_code: 'EMP4242',
    display_name: 'Priya Confidential',
    personal_email: 'priya.private@example.com',
    salary: 987654,
    get department_name() { throw new Error('column department_name is missing'); }
};
sandbox.renderRows([sensitive]);

const payload = JSON.stringify(warnings);
res(payload.indexOf('Priya Confidential') === -1, 'Skipped-row log excludes the employee name', 'name not in console payload');
res(payload.indexOf('priya.private@example.com') === -1, 'Skipped-row log excludes contact data', 'email not in console payload');
res(payload.indexOf('987654') === -1, 'Skipped-row log excludes salary', 'salary not in console payload');
res(payload.indexOf('EMP4242') !== -1, 'Skipped-row log keeps a usable identifier', 'employee code present');

/* Redaction guard on the self-contained helper. */
const hostile = "SELECT * FROM hrms_users WHERE id=1 /var/www/html/app/Models/X.php csrf_token=abcdef1234567890abcdef1234567890";
const clean = sandbox.diag.redact(hostile);
res(clean.indexOf('SELECT') === -1, 'Console redacts SQL', clean.slice(0, 40));
res(clean.indexOf('/var/www') === -1, 'Console redacts server paths', 'path removed');

console.log('\nRESULT: ' + (failures === 0 ? 'PASS' : 'FAIL (' + failures + ')'));
process.exit(failures === 0 ? 0 : 1);
