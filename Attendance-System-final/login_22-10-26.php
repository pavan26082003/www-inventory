<?php
require_once __DIR__ . '/config/auth.php';
startAttendanceSession();
if (!empty($_SESSION['admin_id']) && in_array($_SESSION['admin_role'] ?? '', ['owner', 'admin'], true)) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — Attendance System</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<main class="auth-card">
    <div class="brand-mark">◉</div>
    <h1>Attendance System</h1>
    <p class="muted">Owner / Administrator login</p>
    <div id="loginMessage" class="status-message"></div>
    <form id="loginForm" class="stack-form">
        <label>Email</label>
        <input id="email" type="email" required value="admin@attendance.local" autocomplete="username">
        <label>Password</label>
        <input id="password" type="password" required autocomplete="current-password">
        <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
    <p class="login-note">Admin: face-recognition attendance only. Owner: face recognition plus employee registration, user updates, and face management. Employees never log in; they verify their face at the attendance kiosk.</p>
</main>
<script>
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
</script>
</body>
</html>
