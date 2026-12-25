/* Syntax-only validation for Central Messaging inline JavaScript. */
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..');
const relative = 'app/Views/Hrms/pages/messages.php';
const absolute = path.join(root, relative);
let source = fs.readFileSync(absolute, 'utf8');
source = source
  .replace(/<\?=([\s\S]*?)\?>/g, '"__SERVER_VALUE__"')
  .replace(/<\?php([\s\S]*?)\?>/g, '');

const blocks = Array.from(source.matchAll(/<script(?:\s[^>]*)?>([\s\S]*?)<\/script>/gi));
let failures = 0;
blocks.forEach((match, index) => {
  try {
    new Function(match[1]); // eslint-disable-line no-new-func
    process.stdout.write(`PASS ${relative} script ${index + 1}\n`);
  } catch (error) {
    failures += 1;
    process.stderr.write(`FAIL ${relative} script ${index + 1}: ${error.message}\n`);
  }
});

if (!blocks.length) {
  failures += 1;
  process.stderr.write(`FAIL ${relative}: no inline scripts found\n`);
}
process.exitCode = failures > 0 ? 1 : 0;
