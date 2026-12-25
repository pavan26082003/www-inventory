const fs = require('fs');
const path = require('path');

const viewPath = path.resolve(__dirname, '../../../app/Views/Hrms/pages/field-operations.php');
const source = fs.readFileSync(viewPath, 'utf8');
const scripts = Array.from(source.matchAll(/<script>([\s\S]*?)<\/script>/g)).map((match) => match[1]);
if (!scripts.length) {
  throw new Error('No inline Field Operations script found.');
}
scripts.forEach((script, index) => {
  try {
    new Function(script);
  } catch (error) {
    throw new Error(`Inline script ${index + 1} is invalid: ${error.message}`);
  }
});
console.log(`PASS inline-js-syntax scripts=${scripts.length}`);
