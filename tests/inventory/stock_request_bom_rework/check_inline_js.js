'use strict';
const fs = require('fs');
const vm = require('vm');

const files = process.argv.slice(2);
let passed = 0;
let failed = 0;
for (const file of files) {
  const source = fs.readFileSync(file, 'utf8');
  const blocks = [...source.matchAll(/<script(?:[^>]*)>([\s\S]*?)<\/script>/gi)];
  for (let index = 0; index < blocks.length; index += 1) {
    const javascript = blocks[index][1].replace(/<\?(?:php|=)?[\s\S]*?\?>/g, 'null');
    try {
      new vm.Script(javascript, { filename: file + '#script-' + (index + 1) });
      console.log('[PASS] ' + file + ' script ' + (index + 1));
      passed += 1;
    } catch (error) {
      console.log('[FAIL] ' + file + ' script ' + (index + 1) + ': ' + error.message);
      console.log(String(error.stack || '').split('\n').slice(0, 4).join('\n'));
      const lines = javascript.split(/\r?\n/);
      for (let line = 0; line < lines.length; line += 1) {
        if (/^function |^root\.|^\}\)\(\);/.test(lines[line])) {
          try {
            new vm.Script('(function(){\n' + lines.slice(1, line + 1).join('\n') + '\n})();');
          } catch (partialError) {
            console.log('  first failing source line at or before ' + (line + 1) + ': ' + lines[line].slice(0, 180));
            break;
          }
        }
      }
      failed += 1;
    }
  }
}
console.log('SUMMARY pass=' + passed + ' fail=' + failed);
process.exit(failed > 0 ? 1 : 0);
