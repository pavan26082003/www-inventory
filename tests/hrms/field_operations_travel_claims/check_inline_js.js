const fs = require('fs');
const source = fs.readFileSync('app/Views/Hrms/pages/field-operations.php', 'utf8');
const blocks = source.match(/<script>([\s\S]*?)<\/script>/g) || [];
const inline = blocks.filter((block) => block.indexOf('function start(root)') !== -1).pop();
if (!inline) throw new Error('Field Operations inline script was not found.');
const js = inline.replace(/^<script>|<\/script>$/g, '').replace(/<\?=\s*json_encode\([\s\S]*?\)\s*\?>/g, '{}');
new Function(js);
console.log('PASS inline Field Operations JavaScript syntax');
