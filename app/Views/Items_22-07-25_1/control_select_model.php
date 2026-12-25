<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/material-components-web@latest/dist/material-components-web.min.css">
    <style>
        :root {
            --primary-color: #6200ee;
            --primary-dark: #3700b3;
            --background: #f5f5f5;
            --card-bg: #ffffff;
            --text-primary: #212121;
            --text-secondary: #757575;
        }

        body {
            background-color: var(--background);
            color: var(--text-primary);
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .mdc-top-app-bar {
            background-color: var(--primary-color);
            position: fixed;
            top: 0;
            z-index: 7;
        }

        .mdc-top-app-bar-fixed-adjust {
            padding-top: 64px;
        }

        .content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px;
            flex: 1;
        }

        .page-title {
            color: var(--text-primary);
            margin-bottom: 32px;
            font-weight: 500;
        }

        .info-section {
            background-color: var(--card-bg);
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 24px;
        }

        .model-section {
            background-color: var(--card-bg);
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            margin-top: auto;
        }

        .model-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .model-info {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .model-label {
            font-weight: 500;
            color: var(--text-primary);
        }

        .model-value {
            color: var(--text-secondary);
        }

        .page-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 16px;
        }

        .mdc-button--raised {
            background-color: var(--primary-color);
            border-radius: 4px;
        }

        .mdc-button--raised:hover {
            background-color: var(--primary-dark);
        }

        .mdc-button__label {
            text-transform: none;
            font-weight: 500;
        }

        .footer {
            text-align: center;
            padding: 16px;
            color: var(--text-secondary);
            font-size: 0.9em;
        }

        @media (max-width: 600px) {
            .model-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            
            .content {
                padding: 16px;
            }
            
            .page-buttons {
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<div class="mdc-top-app-bar">
    <div class="mdc-top-app-bar__row">
        <section class="mdc-top-app-bar__section mdc-top-app-bar__section--align-start">
            <span class="mdc-top-app-bar__title">Efactor SmartThings</span>
        </section>
    </div>
</div>

<div class="mdc-top-app-bar-fixed-adjust content">
    <div class="mdc-typography">
        
        
       
        <?php if (!empty($modelsWithPages)): ?>
            <div class="model-section">
                <h3>Available Models</h3>
                <div class="model-list">
                    <?php foreach ($modelsWithPages as $modelNumber => $pages): ?>
                        <div class="model-item">
                            <div class="model-header">
                                <div class="model-info">
                                    <div>
                                        <span class="model-label">Model Number:</span>
                                        <span class="model-value"><?= $modelNumber ?></span>
                                    </div>
                                    <div>
                                        <span class="model-label">Node ID:</span>
                                        <span class="model-value"><?= $node_id ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="page-buttons">
                                <?php foreach ($pages as $pageNo): ?>
                                    <a class="mdc-button mdc-button--raised" 
                                       href="<?= site_url("items/controlpageFunction/{$modelNumber}/{$pageNo}?node_id={$node_id}") ?>">
                                        <span class="mdc-button__label">Page <?= $pageNo ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="footer">
    <p>Efactor SmartThings Control Panel © <?= date('Y') ?></p>
</div>

<script src="https://cdn.jsdelivr.net/npm/material-components-web@latest/dist/material-components-web.min.js"></script>
<script>mdc.autoInit();</script>
</body>
</html>