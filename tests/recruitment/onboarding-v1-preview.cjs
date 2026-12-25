/* Isolated UI harness: no database, authentication, email or product API access.
 * Run: node tests/recruitment/onboarding-v1-preview.cjs
 * Open http://127.0.0.1:8768/ ; stop with Ctrl+C. Do not deploy this test server.
 */
const http = require('http');
const fs = require('fs');
const path = require('path');
const {execFileSync} = require('child_process');
const root = path.resolve(__dirname, '../..');
const php = process.env.HRMS_TEST_PHP || 'C:/Program Files/Ampps/php/php.exe';
const view = path.join(root, 'app/Views/Hrms/pages/recruitment/onboarding.php').replace(/\\/g,'/');
const render = () => execFileSync(php, ['-r', "function esc($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');} function site_url($v){return '/mock/'.$v;} require '"+view+"';"], {encoding:'utf8'});
http.createServer((req,res) => {
  const url = new URL(req.url,'http://127.0.0.1');
  const files = {'/hrms.css':'HRMS_Assets/css/hrms.css','/fixture.js':'tests/recruitment/onboarding-v1-fixture.js'};
  if (files[url.pathname]) {res.setHeader('Content-Type',url.pathname.endsWith('.css')?'text/css':'text/javascript');return res.end(fs.readFileSync(path.join(root,files[url.pathname])));}
  if (url.pathname !== '/') {res.writeHead(404);return res.end('No product endpoints are exposed by this harness.');}
  res.setHeader('Content-Type','text/html; charset=utf-8');
  res.end('<!doctype html><html lang="en"><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>V1 Onboarding — isolated UI test</title><link rel="stylesheet" href="/hrms.css"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap"><script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script><style>body{margin:0}.test-sidebar{position:fixed;inset:0 auto 0 0;width:var(--sidebar-w);background:var(--ems-surface);border-right:1px solid var(--ems-border);padding:24px;color:var(--ems-text)}.main-area{margin-left:var(--sidebar-w);min-width:0}.test-content{padding:100px 24px 24px}.test-controls{display:flex;gap:8px}.test-results{padding:14px;border:1px solid var(--ems-border);background:var(--ems-surface);color:var(--ems-text);white-space:pre-wrap;font-size:12px}.main-navbar{z-index:170}.test-sidebar{z-index:170}@media(max-width:700px){:root{--sidebar-w:0px}.test-sidebar{display:none}.test-content{padding:90px 12px 12px}.main-navbar{padding:10px;gap:6px}} </style></head><body><aside class="test-sidebar"><h2>eFactor HRMS</h2><p>Recruitment</p><strong>Onboarding</strong><p>Isolated UI test<br>No real records</p></aside><section class="main-area"><header class="main-navbar"><span>Onboarding V1 · test harness</span><div class="test-controls"><button id="test-theme">Light / dark</button><button id="test-run">Run UI checks</button></div></header><main class="test-content"><script src="/fixture.js"></script>'+render()+'<pre class="test-results" id="test-results">Ready. All responses are in-memory test data; no HRMS APIs are contacted.</pre></main></section></body></html>');
}).listen(8768,'127.0.0.1',()=>console.log('Isolated Onboarding preview http://127.0.0.1:8768/ (no database access)'));
