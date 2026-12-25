<?php
if(!function_exists('ams_prn_result_safe')){
    function ams_prn_result_safe($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
}
$ok=(string)($tone??'')==='accept';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= ams_prn_result_safe($title??'PRN response') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ams_prn_result_safe(base_url('AssetManagementAssets/css/ams-procurement-public.css')) ?>?v=<?= (int) (@filemtime(ROOTPATH . 'AssetManagementAssets/css/ams-procurement-public.css') ?: 1) ?>">
</head>
<body>
<main class="vp-result-shell">
    <section class="vp-result">
        <div class="vp-result-icon <?= $ok?'success':'danger' ?>"><?= $ok?'✓':'!' ?></div>
        <h1><?= ams_prn_result_safe($title??'PRN response recorded') ?></h1>
        <p><?= ams_prn_result_safe($message??'Your response has been recorded.') ?></p>
        <?php if(!empty($return_no)): ?><div class="vp-result-ref"><strong>PRN</strong><br><?= ams_prn_result_safe($return_no) ?></div><?php endif; ?>
    </section>
</main>
</body>
</html>
