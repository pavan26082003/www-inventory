<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Order Link Unavailable</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f6f7fb;font-family:Arial,Helvetica,sans-serif;color:#111827;padding:18px}
        .card{width:min(520px,100%);background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:24px;text-align:center}
        h1{margin:0;font-size:24px}p{color:#6b7280;line-height:1.6}
    </style>
</head>
<body>
    <div class="card">
        <h1>Link unavailable</h1>
        <p><?= esc($message ?? 'This purchase order link is invalid or has expired.'); ?></p>
    </div>
</body>
</html>
