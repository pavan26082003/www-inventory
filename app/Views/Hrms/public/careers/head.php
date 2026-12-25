<?php /** Shared <head> assets for public Careers pages. Expects: $cp_title, optional $cp_description. */ ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= cp_e($cp_title ?? 'Careers') ?></title>
<?php if (!empty($cp_description)): ?><meta name="description" content="<?= cp_e($cp_description) ?>"><meta property="og:description" content="<?= cp_e($cp_description) ?>"><?php endif; ?>
<meta property="og:title" content="<?= cp_e($cp_title ?? 'Careers') ?>">
<?php if (!empty($cp['logo_url'])): ?><link rel="icon" href="<?= cp_e($cp['logo_url']) ?>"><meta property="og:image" content="<?= cp_e($cp['logo_url']) ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/hrms-tokens.css') ?>?v=20261211">
<link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/hrms-dark-palettes.css') ?>?v=20261211">
<link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/careers-public.css') ?>?v=20261211-joined-1">
<script>(function(){try{var m=localStorage.getItem('hrms_theme_mode')==='dark'?'dark':'light',r=document.documentElement,p=localStorage.getItem('hrms_theme_palette')||localStorage.getItem('hrms_dark_palette'),c=/^(neutral-graphite|inv-magenta|inv-lavender|inv-red|inv-indigo|inv-midnight|inv-coral|inv-apricot|inv-charcoal|inv-royal|inv-slate|inv-teal|inv-violet|inv-rose)$/.test(p||'');if(!c)p='inv-charcoal';r.setAttribute('data-theme',m);r.setAttribute('data-ems-theme',m);r.setAttribute('data-hrms-dark-palette',p);if(c||p!=='neutral-graphite')r.setAttribute('data-hrms-light-palette',p);}catch(e){}})();</script>
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>