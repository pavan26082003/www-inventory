<?php
$dir = 'ltr';
if (function_exists('get_setting') && get_setting('rtl')) {
    $dir = 'rtl';
}
?>
<!DOCTYPE html>
<html lang="en" dir="<?php echo $dir; ?>" class="cc-html">
    <script>
    (function () {
        try {
            var s = localStorage.getItem('cc_theme');
            var t = (s === 'dark' || s === 'light')
                ? s
                : ((window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light');
            document.documentElement.setAttribute('data-cc-theme', t);
            var allowed = { sapphire:1, teal:1, indigo:1, emerald:1, amber:1, slate:1, ocean:1 };
            var p = localStorage.getItem('cc_palette') || 'emerald';
            if (!allowed[p]) { p = 'emerald'; }
            document.documentElement.setAttribute('data-cc-palette', p);
            document.documentElement.classList.add('cc-palette-' + p);
        } catch (e) {}
    })();
    </script>
    <style id="cc-critical-fullbleed">
        /* Critical: pin CC flush to viewport before app.all.css can leave a top gap */
        html.cc-html, html.cc-html body.cc-standalone {
            margin: 0 !important;
            padding: 0 !important;
            height: 100% !important;
            width: 100% !important;
            overflow: hidden !important;
        }
        body.cc-standalone {
            position: fixed !important;
            inset: 0 !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            height: 100dvh !important;
        }
        body.cc-standalone .navbar,
        body.cc-standalone .navbar-fixed-top,
        body.cc-standalone #sidebar,
        body.cc-standalone .sidebar,
        body.cc-standalone .page-topbar {
            display: none !important;
            height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        body.cc-standalone .cc-standalone-page,
        body.cc-standalone #page-content,
        body.cc-standalone .page-wrapper,
        body.cc-standalone .cc-page,
        body.cc-standalone .cc-shell {
            position: absolute !important;
            inset: 0 !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            height: 100% !important;
            max-width: none !important;
        }
    </style>
    <?php echo view('includes/head'); ?>
    <body class="cc-standalone">
        <?php
        if ((defined('CC_DEBUG') && CC_DEBUG) || (!empty($_GET['cc_debug']) && (string) $_GET['cc_debug'] === '1')) {
            echo view('ControlCenter/_debug');
        }
        ?>
        <div class="cc-standalone-page">
            <?php
            if (isset($content_view) && $content_view != '') {
                echo view($content_view, get_defined_vars());
            }
            ?>
        </div>

        <?php echo view('modal/index'); ?>
        <?php echo view('modal/confirmation'); ?>

        <div style="display:none;">
            <script type="text/javascript">
                if (window.feather) { feather.replace(); }
                if (window.ccDebug) { window.ccDebug('layout ready', { content_view: <?php echo json_encode(isset($content_view) ? (string) $content_view : ''); ?> }); }
<?php
$session = \Config\Services::session();
$error_message = $session->getFlashdata('error_message');
$success_message = $session->getFlashdata('success_message');
if (isset($error)) {
    echo 'appAlert.error(' . json_encode((string) $error) . ');';
}
if (isset($error_message)) {
    echo 'appAlert.error(' . json_encode((string) $error_message) . ');';
}
if (isset($success_message)) {
    echo 'appAlert.success(' . json_encode((string) $success_message) . ', {duration: 10000});';
}
?>
            </script>
        </div>
    </body>
</html>
