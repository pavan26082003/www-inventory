'use strict';

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = path.resolve(__dirname, '..', '..');
const target = path.join(root, 'app', 'Views', 'Hrms', 'pages', 'employees', 'details.php');
const source = fs.readFileSync(target, 'utf8').replace(/<\?(?:php|=)[\s\S]*?\?>/gi, 'null');
const scriptPattern = /<script\b([^>]*)>([\s\S]*?)<\/script>/gi;
let match;
let checked = 0;

while ((match = scriptPattern.exec(source)) !== null) {
    const attributes = match[1] || '';
    const body = match[2] || '';
    if (/\bsrc\s*=/i.test(attributes) || /type\s*=\s*["']application\/json["']/i.test(attributes)) {
        continue;
    }
    checked += 1;
    new vm.Script(body, { filename: target + '#inline-script-' + checked });
}

if (checked === 0) {
    throw new Error('No executable inline scripts found in ' + target);
}

process.stdout.write('PASS Employee Details inline JavaScript syntax (' + checked + ' script block(s))\n');
