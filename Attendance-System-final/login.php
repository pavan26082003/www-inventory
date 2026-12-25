<?php
require_once __DIR__ . '/config/auth.php';
startAttendanceSession();
if (!empty($_SESSION['admin_id']) && in_array($_SESSION['admin_role'] ?? '', ['owner', 'admin'], true)) {header('Location: index.php');exit;}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in — eFactor Attendance</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/assets/css/style.css') ?>">
<script>try{document.documentElement.dataset.theme=localStorage.getItem('efactor-attendance-theme')==='dark'?'dark':'light';}catch(e){document.documentElement.dataset.theme='light';}</script></head>
<body class="auth-page"><main class="auth-card"><div class="brand-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3"/><circle cx="12" cy="10" r="3"/><path d="M6.5 18c1.4-3.3 9.6-3.3 11 0"/></svg></div>
<div class="page-eyebrow">EFACTOR ATTENDANCE</div><h1>Welcome back</h1><p class="muted">Sign in to your attendance management workspace.</p>
<div id="loginMessage" class="status-message" role="status" aria-live="polite"></div>
<form id="loginForm" class="stack-form"><label for="email">Email address</label><input id="email" type="email" required value="admin@attendance.local" autocomplete="username" placeholder="name@company.com"><label for="password">Password</label>
<div class="auth-password-field">
  <input id="password" type="password" required autocomplete="current-password" placeholder="Enter your password">
  <button type="button" id="passwordVisibilityToggle" class="auth-password-toggle" aria-label="Show password" aria-controls="password" aria-pressed="false" title="Show password">
    <svg class="auth-password-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
    <svg class="auth-password-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.6 10.6 0 0 1 12 5c4.8 0 8.5 3 10 7a10.6 10.6 0 0 1-3.1 4.3"/><path d="M6.5 6.5A11 11 0 0 0 2 12c1.5 4 5.2 7 10 7 1.1 0 2.2-.2 3.2-.5"/></svg>
  </button>
</div><button class="btn btn-primary" type="submit" id="loginSubmit">Sign in to workspace</button></form>
<p class="login-note">Only authorized owners and attendance administrators can sign in. Employees record attendance through face verification.</p></main>
<script>
// UI-only password visibility control; does not change sign-in payload or validation.
const passwordInput = document.getElementById('password');
const visibilityToggle = document.getElementById('passwordVisibilityToggle');
visibilityToggle.addEventListener('click', () => {
  const showing = passwordInput.type === 'password';
  passwordInput.type = showing ? 'text' : 'password';
  const action = showing ? 'Hide password' : 'Show password';
  visibilityToggle.setAttribute('aria-label', action);
  visibilityToggle.setAttribute('title', action);
  visibilityToggle.setAttribute('aria-pressed', String(showing));
  visibilityToggle.querySelector('.auth-password-eye').hidden = showing;
  visibilityToggle.querySelector('.auth-password-eye-off').hidden = !showing;
});
const msg=document.getElementById('loginMessage');
function show(type,text){msg.className='status-message '+type;msg.textContent=text;msg.style.display='block';}
document.getElementById('loginForm').addEventListener('submit',async e=>{
 e.preventDefault();
 show('info','Signing in...');
 try{
  const r=await fetch('api/admin_login.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:email.value,password:password.value})});
  const text = await r.text();
  let j;
  try { j = JSON.parse(text); }
  catch { throw new Error('Server returned a non-JSON response. Open /api/db_health.php to diagnose the database connection.'); }
  if(j.success){location.href='index.php';}else show('error',j.message||'Login failed.');
 }catch(err){show('error',err.message || 'Login request failed.');}
});
</script></body></html>
