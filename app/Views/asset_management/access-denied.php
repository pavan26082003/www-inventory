<!doctype html>
<html lang="en" data-ams-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#1a73e8">
    <title>Asset Management · Access denied</title>
    <script>(function(){try{document.documentElement.setAttribute('data-ams-theme',localStorage.getItem('ams_theme')==='dark'?'dark':'light')}catch(e){}})();</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
      :root{--bg:#f8fafc;--surface:#fff;--surface-2:#f1f5f9;--text:#111827;--muted:#64748b;--border:#e2e8f0;--primary:#1a73e8;--primary-soft:#e8f0fe;--danger:#b42318;--danger-soft:#fef3f2;--shadow:0 8px 24px rgba(15,23,42,.08)}
      [data-ams-theme=dark]{--bg:#0f172a;--surface:#1e293b;--surface-2:#263449;--text:#f8fafc;--muted:#a5b4c7;--border:#334155;--primary:#8ab4f8;--primary-soft:#16355f;--danger:#f97066;--danger-soft:#4b1f24;--shadow:0 12px 36px rgba(0,0,0,.28)}
      *{box-sizing:border-box}html,body{margin:0;min-height:100%;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased}
      body{min-height:100dvh;display:grid;place-items:center;padding:20px}.access-shell{width:min(100%,560px)}
      .access-mark{width:48px;height:48px;border-radius:10px;display:grid;place-items:center;background:var(--danger-soft);color:var(--danger);margin-bottom:18px;border:1px solid color-mix(in srgb,var(--danger) 18%,var(--border))}
      .access-mark svg{width:23px;height:23px}.access-card{background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:clamp(22px,5vw,34px);box-shadow:var(--shadow)}
      .access-eyebrow{display:block;color:var(--primary);font-size:11px;line-height:1.2;font-weight:700;text-transform:uppercase;letter-spacing:.08em;margin-bottom:8px}
      h1{font-size:clamp(24px,5vw,30px);line-height:1.2;letter-spacing:-.03em;margin:0 0 10px}p{color:var(--muted);font-size:14px;line-height:1.65;margin:0}
      code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.9em;color:var(--text);background:var(--surface-2);border:1px solid var(--border);border-radius:5px;padding:2px 5px}
      .access-foot{display:flex;align-items:center;gap:8px;margin-top:22px;padding-top:16px;border-top:1px solid var(--border);font-size:12px;color:var(--muted)}
      .access-foot span{width:7px;height:7px;border-radius:50%;background:var(--primary)}
      @media (min-width:768px){body{padding:32px}.access-card{border-radius:12px}}
      @media (prefers-reduced-motion:no-preference){.access-card{animation:enter .22s ease-out both}@keyframes enter{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}}
    </style>
</head>
<body>
  <main class="access-shell">
    <section class="access-card" role="alert" aria-labelledby="access-title">
      <div class="access-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M3.34 17a2 2 0 0 0 1.73 3h13.86a2 2 0 0 0 1.73-3L13.73 5a2 2 0 0 0-3.46 0z"/></svg>
      </div>
      <span class="access-eyebrow">Asset Management</span>
      <h1 id="access-title">Access denied</h1>
      <p><?php echo htmlspecialchars((string) (($message ?? '') !== '' ? $message : 'Factor did not authorize asset management for this brand and branch.'), ENT_QUOTES, 'UTF-8'); ?></p>
      <div class="access-foot"><span aria-hidden="true"></span>Access is controlled by your current brand and module permissions.</div>
    </section>
  </main>
</body>
</html>
