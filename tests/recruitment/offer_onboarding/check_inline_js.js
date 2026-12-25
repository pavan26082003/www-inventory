/* Repeatable syntax check for the Recruitment offer/onboarding inline scripts. */
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..', '..');
const files = [
  'app/Views/Hrms/pages/recruitment/selection/offers.php',
  'app/Views/Hrms/pages/recruitment/selection/interviews.php',
  'app/Views/Hrms/pages/recruitment/candidate-pipeline.php',
  'app/Views/Hrms/pages/recruitment/onboarding.php',
  'app/Views/Hrms/pages/recruitment/onboarding-workspace.php',
  'app/Views/Hrms/public/recruitment-offer-response.php',
  'app/Views/Hrms/pages/recruitment/setup.php'
];

let failures = 0;
for (const relative of files) {
  const absolute = path.join(root, relative);
  let source = fs.readFileSync(absolute, 'utf8');
  source = source
    .replace(/<\?=([\s\S]*?)\?>/g, '"__SERVER_VALUE__"')
    .replace(/<\?php([\s\S]*?)\?>/g, '');

  const blocks = Array.from(source.matchAll(/<script(?:\s[^>]*)?>([\s\S]*?)<\/script>/gi));
  blocks.forEach((match, index) => {
    try {
      // Compilation only: nothing from the application script is executed.
      new Function(match[1]); // eslint-disable-line no-new-func
      process.stdout.write(`PASS ${relative} script ${index + 1}\n`);
    } catch (error) {
      failures += 1;
      process.stderr.write(`FAIL ${relative} script ${index + 1}: ${error.message}\n`);
    }
  });
}

process.exitCode = failures > 0 ? 1 : 0;
