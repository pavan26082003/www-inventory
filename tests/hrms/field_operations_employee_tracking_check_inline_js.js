const fs = require('fs');
const path = require('path');

const file = path.resolve(__dirname, '../../app/Views/Hrms/pages/field-operations-self.php');
const source = fs.readFileSync(file, 'utf8');
const scripts = [];
const expression = /<script(?:\s[^>]*)?>([\s\S]*?)<\/script>/gi;
let match;
while ((match = expression.exec(source))) {
  if (match[1].indexOf('(function(){') !== -1) scripts.push(match[1]);
}
if (scripts.length !== 1) {
  throw new Error('Expected exactly one employee self-service inline script.');
}
new Function(scripts[0]);
console.log('PASS employee self-service inline JavaScript syntax');
