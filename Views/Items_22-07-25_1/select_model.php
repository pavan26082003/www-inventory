<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Device Model</title>

    <!-- Fonts & Libraries -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/material-components-web@latest/dist/material-components-web.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa, #e4ecf5);
            margin: 0;
            padding: 0;
        }

        .mdc-top-app-bar__title {
            font-size: 22px;
            font-weight: 600;
        }

        .container {
            padding-top: 100px;
            padding-bottom: 40px;
            animation: fadeInUp 0.6s ease-in-out;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .section-title {
            font-size: 28px;
            font-weight: 700;
            color: #1e2a38;
            margin-bottom: 30px;
            text-align: center;
        }

        .model-with-pages {
            background: #ffffff;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-align: center;
        }

        .model-with-pages:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1);
        }

        .model-with-pages span {
            font-size: 18px;
            margin-bottom: 8px;
            display: block;
            color: #333;
        }

        .model-with-pages img {
            border-radius: 10px;
            margin: 10px 0;
            transition: transform 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        .model-with-pages img:hover {
            transform: scale(1.08);
        }

        .model-page-buttons {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-top: 15px;
        }

        .mdc-button {
            border-radius: 30px;
            font-weight: 500;
            font-size: 14px;
            padding: 10px 20px;
            text-transform: none;
            transition: all 0.3s ease;
            border: none;
        }

        .light-blue-button {
            background-color: #cce7ff !important;
            color: #004085 !important;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        .light-blue-button:hover {
            background-color: #b3d8ff !important;
        }

        .bottom-buttons {
            text-align: center;
            margin-top: 40px;
        }

        .bottom-buttons .mdc-button {
            margin: 10px;
            padding: 12px 28px;
            font-size: 16px;
        }

        a {
            text-decoration: none;
        }
    </style>
</head>
<body>
<header class="mdc-top-app-bar mdc-top-app-bar--fixed" style="background-color: #6a0dad;">
    <div class="mdc-top-app-bar__row">
        <section class="mdc-top-app-bar__section mdc-top-app-bar__section--align-start">
            <span class="mdc-top-app-bar__title text-white">Efactor SmartThings</span>
        </section>
    </div>
</header>

<div class="mdc-top-app-bar-fixed-adjust">
    <div class="container">
        <h2 class="section-title">Select a Device Model and Subpage</h2>

        <?php if (!empty($modelsWithPages)): ?>
            <ul class="list-unstyled">
                <?php foreach ($modelsWithPages as $modelNumber => $pages): ?>
                    <li class="model-with-pages animate__animated animate__fadeInUp">
                        <div>
                            <span><strong>Model Number:</strong> <?= $modelNumber; ?></span>
                            <span><strong>Product Name:</strong> <?= $category; ?></span>

                            <?php
                            if (empty($cat_image)) {
                                $normalizedCategory = strtolower($category);
                                switch ($normalizedCategory) {
                                    case 'fan': $cat_image2 = 'fan.png'; break;
                                    case 'cooker': $cat_image2 = 'cooker.png'; break;
                                    case 'swpcp': $cat_image2 = 'swpcp.png'; break;
                                    default: $cat_image2 = 'blank.jpeg'; break;
                                }
                            } else {
                                $cat_image2 = $cat_image;
                            }
                            $cat_image22 = 'https://efactor.tech/files/home/' . $cat_image2;
                            ?>
                            <img src="<?= $cat_image22 ?>" width="80" height="80" alt="Device Image">

                            <!-- Page & Config Buttons -->
                            <div class="model-page-buttons">
                                <?php foreach ($pages as $pageNo): ?>
                                    <a class="mdc-button light-blue-button"
                                       href="<?= site_url("items/callpageFunction/{$modelNumber}/{$pageNo}?category={$category}") ?>">
                                        Page <?= $pageNo ?>
                                    </a>
                                <?php endforeach; ?>

                                <?php
                                $default_pages = ['Operation', 'Config', 'Pairing', 'Test'];
                                foreach ($default_pages as $pageName):
                                    $isPairing = strtolower($pageName) === "pairing";
                                    $url = $isPairing ? site_url('items/modal_paring_config') : site_url('items/modal_config');
                                    $link = $url . '?modelNumber=' . urlencode($modelNumber) . '&pageNo=' . urlencode($pageName);
                                    ?>
                                    <a class="mdc-button light-blue-button" href="<?= $link ?>">
                                        <?= $pageName ?>
                                    </a>
                                <?php endforeach; ?>

                                <!-- Extra Buttons -->
                                <?php
                                $customButtons = ['Page3', '1', 'Page1.Operation', 'Device Communication'];
                                foreach ($customButtons as $label): ?>
                                    <a class="mdc-button light-blue-button"><?= $label ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-center">No device models found.</p>
        <?php endif; ?>

        <!-- Bottom Action Buttons -->
        <div class="bottom-buttons">
            <a href="https://efactor.tech/v8/auto_test.php?model_number=<?= urlencode($modelNumber); ?>&user_id=<?= urlencode($user_id); ?>&node_id=<?= urlencode($node_id); ?>">
                <button class="mdc-button light-blue-button">Auto Test</button>
            </a>
            <a href="https://efactor.tech/v8/api.php?action=guarantee_card_display&model_name=<?= urlencode($modelNumber); ?>&user_id=<?= urlencode($user_id); ?>">
                <button class="mdc-button light-blue-button">Guarantee Card</button>
            </a>
            <a href="https://efactor.tech/v8/api.php?action=app_video&model_name=<?= urlencode($modelNumber); ?>&user_id=<?= urlencode($user_id); ?>">
                <button class="mdc-button light-blue-button">Videos & Specs</button>
            </a>
            <a href="https://efactor.tech/v8/call_services.php?model_number=<?= urlencode($modelNumber); ?>&user_id=<?= urlencode($user_id); ?>&node_id=<?= urlencode($node_id); ?>">
                <button class="mdc-button light-blue-button">Call Services</button>
            </a>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/material-components-web@latest/dist/material-components-web.min.js"></script>
<script>mdc.autoInit();</script>
</body>
</html>
