'use strict';

const fs = require('fs');
const path = require('path');
const root = path.resolve(__dirname, '..', '..');
const source = fs.readFileSync(path.join(root, 'app', 'Views', 'Hrms', 'pages', 'payroll', 'process-payroll.php'), 'utf8');
const scripts = [...source.matchAll(/<script(?![^>]*type=["']application\/json["'])[^>]*>([\s\S]*?)<\/script>/gi)].map((match) => match[1]);
if (!scripts.length) {
  throw new Error('No executable inline Payroll V2 script found.');
}
for (const script of scripts) {
  // PHP appears only in HTML attributes/data blocks, not inside this script.
  // Compilation catches malformed promise chains, handlers and object literals.
  new Function(script);
}
console.log(`PASS Payroll V2 inline JS syntax (${scripts.length} script block)`);

