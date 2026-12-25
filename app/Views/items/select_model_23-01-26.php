<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Device Model</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/material-components-web@latest/dist/material-components-web.min.css">
    <style>
        
        .mdc-top-app-bar-fixed-adjust {
            padding-top: 64px; 
        }
        .content {
            margin: 2px; 
        }
        .model-with-pages {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            margin-bottom: 20px;  
        }
        .model-with-pages .mdc-button {
            margin-left: 20px;  
        }

        .container {
            display: flex;
        }

        .group {
            margin-right: 20px; 
        }

        .save-button {
            background-color: blue;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .save-button:hover {
            background-color: darkblue;
        } 
        .bottom-buttons {
            display: flex;
            justify-content: space-around;
            margin-top: 40px; 
            padding: 20px;
        }

        .bottom-buttons .mdc-button {
            padding: 12px 24px;
            font-size: 16px;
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
            <h2>Select a Device Model and Subpage</h2>
            <?php if (!empty($modelsWithPages)): ?>
                <ul class="mdc-list">
                    <?php foreach ($modelsWithPages as $modelNumber => $pages): ?>
                        <li class="mdc-list-item model-with-pages">
                            <span>Model Number: <?= $modelNumber; ?></span>
                            <span>Product Name: <?= $category; ?></span>
                            <?php
                              if (empty($cat_image)) {
                                $normalizedCategory = strtolower($category);
                                switch ($normalizedCategory) {
                                    case 'fan':
                                        $cat_image2 = 'fan.png';  
                                        break;
                                    case 'cooker':
                                        $cat_image2 = 'cooker.png';  
                                        break;
                                    case 'swpcp':
                                        $cat_image2 = 'swpcp.png';  
                                        break;
                                    default:
                                        $cat_image2 = 'blank.jpeg';   
                                        break;
                                } 
                            }else{
                                $cat_image2 = $cat_image; 
                            }
                            ?>
                            <?php $cat_image22 = 'https://efactor.tech/files/home/' . $cat_image2; ?> 
                            <img src="<?php echo $cat_image22; ?>" style="max-width: 100px; max-height: 100px;">
                            <div>  
                                <?php foreach ($pages as $pageNo): ?>
                                    <a class="mdc-button mdc-button--raised" href="<?= site_url("items/callpageFunction/{$modelNumber}/{$pageNo}?category={$category}") ?>">
                                        <span class="mdc-button__label" style="text-transform: none;"><?= $pageNo ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <!-- No models with pages available -->
            <?php endif; ?>
        </div> 
        <div class="bottom-buttons">
            <a href="https://efactor.tech/v8/auto_test.php?model_number=<?php echo urlencode($modelNumber); ?>&user_id=<?php echo urlencode($user_id); ?>&node_id=<?php echo urlencode($node_id); ?>">Link</a>
            <!--a href="http://localhost/factor_17-05/v6/api (29-oct).php?action=guarantee_card_display&model_name=<!?php echo urlencode($modelNumber); ?>&user_id=<!?php echo urlencode($user_id); ?>"-->
             <a href="https://efactor.tech/v8/api.php?action=guarantee_card_display&model_name=<?php echo urlencode($modelNumber); ?>&user_id=<?php echo urlencode($user_id); ?>">
           <button class="mdc-button mdc-button--raised" style="background-color: #6200ea; color: white;margin:30px">
           <span class="mdc-button__label">Guarantee Card</span>
           </button>
            </a>
            <a href="https://efactor.tech/v8/api.php?action=app_video&model_name=<?php echo urlencode($modelNumber); ?>&user_id=<?php echo urlencode($user_id); ?>">
            <!--a href="http://localhost/factor_17-05/v6/api (29-oct).php?action=app_video&model_name=<!?php echo urlencode($modelNumber); ?>&user_id=<!?php echo urlencode($user_id); ?>"-->
            <button class="mdc-button mdc-button--raised" style="background-color: #6200ea; color: white;margin:30px">
                <span class="mdc-button__label">Videos and Specifications</span>
            </button>
            </a>
            <a href="https://efactor.tech/v8/auto_test.php?model_number=<?php echo urlencode($modelNumber); ?>&user_id=<?php echo urlencode($user_id); ?>&node_id=<?php echo urlencode($node_id); ?>">
                <button class="mdc-button mdc-button--raised" style="background-color: #6200ea; color: white;margin:30px">
        <span class="mdc-button__label">Auto Test</span>
    </button> 
</a>
<a href="https://efactor.tech/v8/call_services.php?model_number=<?php echo urlencode($modelNumber); ?>&user_id=<?php echo urlencode($user_id); ?>&node_id=<?php echo urlencode($node_id); ?>">
<!--a href="http://localhost/factor_17-05/v6/call_services.php?model_number=<-?php echo urlencode($modelNumber); ?>&user_id=<-?php echo urlencode($user_id); ?>&node_id=<-?php echo urlencode($node_id); ?>"-->
<!--a href="http://192.168.0.130/v8/call_services.php?model_number=<?php echo urlencode($modelNumber); ?>&user_id=<?php echo urlencode($user_id); ?>&node_id=<?php echo urlencode($node_id); ?>"-->
    <button class="mdc-button mdc-button--raised" style="background-color: #6200ea; color: white;margin:30px">
        <span class="mdc-button__label">Call Services</span>
    </button> 
</a>

<!--a class="mdc-button mdc-button--raised" href="<?= site_url('items/modal_config') . '?modelNumber=' . urlencode($modelNumber) . '&pageNo=' . urlencode($pageNo) ?>">
    <button class="mdc-button mdc-button--raised" style="background-color: #6200ea; color: white;">
        <span class="mdc-button__label">Product Config</span>
    </button> 
</a-->
 <?php if (!empty($modelsWithPages)): ?>
    <ul class="mdc-list">
        <?php foreach ($modelsWithPages as $modelNumber => $pages): ?>
            <li class="mdc-list-item model-with-pages">
                <div>
                    <?php 
                    $default_pages = ['Operation', 'Config', 'Pairing', 'Test'];
                    foreach ($default_pages as $pageName): ?>
                    <?php if($pageName == "Pairing"){ ?>
                     <div style="margin:10px">
                        <a class="mdc-button mdc-button--raised" href="<?= site_url('items/modal_paring_config') . '?modelNumber=' . urlencode($modelNumber) . '&pageNo=' . urlencode($pageName) ?>">
                            <span class="mdc-button__label" style="text-transform: none"><?= $pageName ?></span>
                        </a>
                        </div>
                     <?php }else{ ?>
                      <div style="margin:10px">
                        <a class="mdc-button mdc-button--raised" href="<?= site_url('items/modal_config') . '?modelNumber=' . urlencode($modelNumber) . '&pageNo=' . urlencode($pageName) ?>">
                            <span class="mdc-button__label" style="text-transform: none"><?= $pageName ?></span>
                        </a>
                        </div>
                         <?php } ?>
                    <?php endforeach; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
<?php endif; ?>

            
            
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/material-components-web@latest/dist/material-components-web.min.js"></script>
    <script>mdc.autoInit()</script>
</body>
</html>
