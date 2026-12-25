/* Syntax-only validation for inline scripts touched by the Talent retirement cutover. */
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..', '..');
const files = [
  'app/Views/Hrms/pages/recruitment/dashboard.php',
  'app/Views/Hrms/pages/recruitment/hiring-jobs.php',
  'app/Views/Hrms/pages/recruitment/hiring/workforce-plan.php',
  'app/Views/Hrms/pages/recruitment/hiring/hiring-requests.php',
  'app/Views/Hrms/pages/recruitment/hiring/job-openings.php',
  'app/Views/Hrms/pages/recruitment/hiring/sourcing.php',
  'app/Views/Hrms/pages/recruitment/candidate-pipeline.php',
  'app/Views/Hrms/pages/recruitment/selection-offers.php',
  'app/Views/Hrms/pages/recruitment/selection/interviews.php',
  'app/Views/Hrms/pages/recruitment/selection/decisions.php',
  'app/Views/Hrms/pages/recruitment/selection/offers.php',
  'app/Views/Hrms/pages/recruitment/setup.php',
  'app/Views/Hrms/pages/recruitment/onboarding.php',
  'app/Views/Hrms/pages/exit/dashboard.php',
  'app/Views/Hrms/pages/requests.php',
  'app/Views/Hrms/pages/dashboard.php',
  'app/Views/Hrms/public/recruitment-public-form.php',
  'app/Views/Hrms/public/recruitment-offer-response.php'
];

let failures = 0;
let scripts = 0;
for (const relative of files) {
  const absolute = path.join(root, relative);
  if (!fs.existsSync(absolute)) {
    failures += 1;
    process.stderr.write(`FAIL missing view ${relative}\n`);
    continue;
  }
  let source = fs.readFileSync(absolute, 'utf8');
  source = source
    // Echo tags appear both inside JS string literals and as raw JSON/scalars.
    // Preserve the surrounding grammar without evaluating server-side code.
    .replace(/<\?=([\s\S]*?)\?>/g, function(match, _body, offset, whole) {
      const before = whole.charAt(offset - 1);
      const after = whole.charAt(offset + match.length);
      return (before === after && (before === '"' || before === "'")) ? '' : 'null';
    })
    .replace(/<\?php([\s\S]*?)\?>/g, '');
  const blocks = Array.from(source.matchAll(/<script(?:\s[^>]*)?>([\s\S]*?)<\/script>/gi));
  for (let index = 0; index < blocks.length; index += 1) {
    scripts += 1;
    try {
      // Compilation only: the application code is never executed.
      new Function(blocks[index][1]); // eslint-disable-line no-new-func
      process.stdout.write(`PASS ${relative} script ${index + 1}\n`);
    } catch (error) {
      failures += 1;
      process.stderr.write(`FAIL ${relative} script ${index + 1}: ${error.message}\n`);
    }
  }
}
process.stdout.write(`INLINE_JS_SCRIPTS=${scripts}\nINLINE_JS_FAILURES=${failures}\n`);
process.exitCode = failures > 0 ? 1 : 0;
