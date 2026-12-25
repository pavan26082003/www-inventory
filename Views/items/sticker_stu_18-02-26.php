<?php
session_start();
header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? 0;
$dir = "files/sticker_studio_images/$user_id/";

if ($user_id && !is_dir($dir)) {
  mkdir($dir, 0777, true);
}

$action = $_GET['action'] ?? $_POST['action'] ?? null;

/*<<<<<  1) LOAD IMAGES  >>>>>>*/
if ($action === 'load_images') {
  $imgs = [];

  if ($user_id && is_dir($dir)) {
    foreach (glob($dir . "*") as $f) {
      $imgs[] = "/" . $f;   // FIX: absolute path for browser
    }
  }

  echo json_encode($imgs);
  exit;
}

/*<<<<<< 2) UPLOAD IMAGES  >>>>>>> */
if ($action === 'upload_images') {

  if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Session expired']);
    exit;
  }

  if (!isset($_FILES['images'])) {
    echo json_encode(['status' => 'error', 'message' => 'No files received']);
    exit;
  }

  if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
  }

  $existing = glob($dir . "img*");
  $i = count($existing) + 1;

  foreach ($_FILES['images']['tmp_name'] as $k => $tmp) {

    if (!is_uploaded_file($tmp)) continue;
    if ($_FILES['images']['size'][$k] > 5 * 1024 * 1024) continue;

    // get original extension
    $ext = strtolower(pathinfo($_FILES['images']['name'][$k], PATHINFO_EXTENSION));

    // allowed formats
    $allowed = ['jpg', 'jpeg', 'png', 'svg', 'webp'];
    if (!in_array($ext, $allowed)) continue;

    // save with SAME extension
    $name = "img" . str_pad($i++, 3, "0", STR_PAD_LEFT) . "." . $ext;

    move_uploaded_file($tmp, $dir . $name);
  }

  echo json_encode(['status' => 'ok']);
  exit;
}


/*<<<<< 3) DELETE IMAGES   >>>>>>*/
$raw = json_decode(file_get_contents("php://input"), true);

$action =
  $_GET['action']
  ?? $_POST['action']
  ?? ($raw['action'] ?? null);

if ($action === 'delete_images') {

  if (!isset($raw['images']) || !is_array($raw['images'])) {
    echo json_encode(['status' => 'error']);
    exit;
  }

  foreach ($raw['images'] as $imgUrl) {

    // extract only filename from URL
    $filename = basename($imgUrl);

    // build real file path
    $file = $dir . $filename;

    if (file_exists($file)) {
      unlink($file);
    }
  }

  echo json_encode(['status' => 'ok']);
  exit;
}



?>



<!DOCTYPE html>
<html>

<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Label Designer</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">


  <script defer src="https://cdn.jsdelivr.net/npm/qrious@4.0.2/dist/qrious.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/bwip-js/dist/bwip-js-min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.0/fabric.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
  <!-- QZ Tray -->
  <script src="https://cdn.jsdelivr.net/npm/qz-tray@2.2.5/qz-tray.js"></script>

  <style>
    /*<<<<<<<<<<<  RESET & BASE >>>>>>>>> */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      background: #f8fafd;

    }

    .pacifico-regular {
      font-family: "Pacifico", cursive;
      font-weight: 400;
      font-style: normal;
    }

    /* Hide utility */
    .hidden {
      display: none !important;
    }

    /*<<<<<<< MAIN LAYOUT >>>>>>>>>>>>>*/
    .responsive-shell {
      display: flex;
      gap: 4px;
    }

    /* LEFT PANEL (FORM) */
    .app-container {
      flex: 0 0 32%;
      max-width: 32%;
      background: transparent !important;
    }

    /* RIGHT PANEL (PREVIEW) */
    .label-preview {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-direction: column;
      background: #ffffff;
      padding: 8px;
      border-radius: 14px;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
      position: sticky;
      top: 10px;
      height: calc(100vh - 40px);
      overflow: hidden;
      margin-right: 16px;
    }

    /* LEFT PANEL – STATIC */
    .app-container {
      height: calc(100vh - 30px);
      display: flex;
      flex-direction: column;
      padding: 14px 10px 0px 14px;
    }

    /* ONLY CONTROLS SHOULD SCROLL */
    .controls {
      flex: 1;
      overflow-y: auto;
      padding: 6px 6px;
      scrollbar-width: thin;
      /* scrollbar safety */
    }

    /* RIGHT PANEL MUST NOT SCROLL */
    .label-preview {
      overflow: hidden;
    }

    /* tablet */
    @media (max-width: 992px) {
      .responsive-shell {
        flex-direction: column;
      }

      .app-container,
      .label-preview {
        max-width: 100%;
        flex: 1 1 100%;
      }

      .label-preview {
        position: relative;
        height: 800px;
        min-height: 800px;
        max-height: 800px;
        overflow: auto;
      }
    }


    /*<<<<<<<<<<<<<  HEADINGS  >>>>>>>>>>>>>>*/
    h1,
    h2,
    h3 {
      margin-bottom: 12px;
      color: #222;
    }

    h2 {
      font-size: 18px;
    }

    /*<<<<<<<<  FORM SECTIONS  >>>>>>>>>.*/
    .product_sec,
    .modal-content {
      background: #fff;
      padding: 16px 16px 16px 10px;
      border-radius: 14px;
      box-shadow: 0 1px 6px rgba(32, 33, 36, 0.28);
      margin-bottom: 16px;
    }

    .control-group {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 14px;
      flex-wrap: wrap;
    }

    .control-group label {
      font-weight: 500;
      font-size: 13px;
      min-width: 100px;
    }

    /* BASE */
    .control-group input,
    .control-group select,
    .control-group textarea {
      flex: 1;
      padding: 8px 12px;
      font-size: 14px;
      color: #202124;

      border: 1px solid #dadce0;
      border-radius: 8px;
      background-color: #fff;

      outline: none;
      box-shadow: none;

      transition: border-color 0.2s ease,
        box-shadow 0.2s ease;
    }

    /* THICK FOCUS */
    .control-group input:focus,
    .control-group select:focus,
    .control-group textarea:focus {
      border-color: #1a73e8;
      box-shadow: 0 0 0 1px rgba(26, 115, 232, 1);
    }

    /* CLEAN SELECT */
    .control-group select {
      appearance: none;
      -webkit-appearance: none;
      -moz-appearance: none;
      background-clip: padding-box;
    }

    /*<<<<<<<<<<<<<<<  BUTTONS (GLOBAL) >>>>>>>>>>>>> */
    button {
      border: none;
      border-radius: 18px;
      padding: 8px 14px;
      font-size: 13px;
      font-weight: 500 !important;
      cursor: pointer;
      transition: all 0.2s ease;
      background: #007bff;
      color: #fff;
    }

    button:hover {
      opacity: 0.9;
      transform: translateY(-1px);
    }

    button.success {
      background: #28a745;
    }

    button.warning {
      background: #ffc107;
      color: #333;
    }

    /*<< ACTION BUTTON BAR  >>>>>>>>>>>*/


    .action_btns {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 10px;
      margin-top: 22px;
    }

    .action_btns .neutral-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;

      padding: 8px 16px;

      font-size: 13.5px;
      font-weight: 500;

      background: #ffffff;
      color: #374151;

      border: 1px solid #e5e7eb;
      border-radius: 8px;

      text-decoration: none;
      cursor: pointer;

      box-shadow: 0 1px 3px rgba(0, 0, 0, .06);

      transition: all .15s ease;
    }

    .action_btns .neutral-btn:hover {
      background: #f3f4f6;
      border-color: #d1d5db;
      transform: translateY(-1px);
    }

    .action_btns .neutral-btn:active {
      transform: scale(.97);
    }


    .save-btn i {
      color: #16a34a;
    }

    .edit-btn i {
      color: #2563eb;
    }

    .action_btns i {
      font-size: 15px;
    }

    #savePreviewBtn {
      background: linear-gradient(180deg,
          #2f3136,
          #1f2023);
      color: #ffffff;

      border: 1px solid #1a1b1e;
      border-radius: 8px;

      padding: 8px 18px;
      font-size: 13.5px;
      font-weight: 600;
      letter-spacing: .3px;

      cursor: pointer;

      box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, .08),
        0 3px 8px rgba(0, 0, 0, .35);

      transition:
        transform .06s ease,
        box-shadow .15s ease,
        background .15s ease;
    }

    #savePreviewBtn:hover {
      background: linear-gradient(180deg,
          #3a3d42,
          #232427);

      box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, .10),
        0 6px 14px rgba(0, 0, 0, .45);
    }


    /*<<<<<<<<<<<<  PREVIEW TOOLBAR  >>>>>>>>>>>>>>*/
    .label-preview .control-group {
      justify-content: center;
      background: #f8f9fa;
      padding: 10px 12px;
      border-radius: 10px;
      border: 1px solid #e0e0e0;
    }

    #fontSizePicker {
      width: 45px;
      font-size: 12px;
    }

    #fontFamilyPicker {
      width: 130px;
    }

    #fontColorPicker {
      padding: 4px 7px;
      background: #fff;
    }

    /*MOVE BUTTONS*/
    #moveButtons {
      display: flex;
      gap: 6px;
    }

    #moveButtons button {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: #ffc107;
      color: #333;
      padding: 0;
    }

    #moveButtons button:hover {
      background: #e0a800;
    }

    /* <<<<<<<<<<<  CANVAS AREA  >>>>>>>>*/
    .preview-box {
      display: flex;
      justify-content: center;
      align-items: center;
      background: #fafafa;
      border: 2px dashed #ddd;
      border-radius: 12px;
      height: 340px;
      margin-bottom: 15px;
    }

    /* IMPORTANT: Fabric.js fix */
    .canvas-container {
      position: relative !important;
    }

    canvas {
      display: block;
      max-width: 100%;
      height: auto;
    }

    /* <<<<<<<<<<<<<  STATUS CHECK BOX >>>>>*/
    .status-box {
      width: 20px;
      height: 20px;
      border-radius: 4px;
      border: 2px solid #bbb;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: bold;
    }

    .status-box.active {
      background: #28a745;
      border-color: #28a745;
      color: #fff;
    }

    /* <<<<<<<<<<, LABEL GRID (PRINT PAGE) >>>>>>>>>>>. */
    .labels-container {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      justify-content: center;
    }

    .label-box {
      width: 4.6cm;
      height: 4.6cm;
      border: 1px solid #000;
      background: #fff;
      overflow: hidden;
    }

    .barcode-input {
      display: flex;
      align-items: center;
      gap: 6px;
      flex: 1;
    }

    /* <<<  the mail right tool bar  >>> */

    .word-toolbar {
      display: flex;
      padding: 10px;

      background: linear-gradient(180deg,
          #ffffff 0%,
          #f8f9fd 40%,
          #eef2fb 100%);

      border: 1px solid #dadce0;
      border-radius: 14px;

      box-shadow:
        0 1px 2px rgba(60, 64, 67, 0.08),
        0 4px 12px rgba(60, 64, 67, 0.12);
    }

    .word-toolbar:hover {

      box-shadow:
        0 1px 3px rgba(26, 115, 232, 0.25),
        0 4px 8px rgba(26, 115, 232, 0.15);
    }

    .left-tools {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      background: transparent;


    }

    .right-tools {
      display: flex;
      flex-wrap: wrap;
      background: transparent;
    }

    .right-tools button {
      background: #fff;
      border: 1px solid #dadce0;
      border-radius: 6px;
      color: #000;
    }

    .photos i {
      font-size: 35px;
      vertical-align: middle;
      margin-right: 6px;
    }


    /* Groups */
    .toolbar-group {
      display: flex;
      align-items: center;
      gap: 6px;
      padding-right: 6px;
      border-right: 1px solid #e0e0e0;
      margin-top: 5px;
    }

    .toolbar-group:last-child {
      border-right: none;
    }

    /* Buttons */
    .tool-btn {
      height: 34px;
      min-width: 34px;
      border: 1px solid #dadce0;
      border-radius: 6px;
      background: #fff;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      transition: background .15s ease, border .15s ease;
    }

    .tool-btn:hover {
      background: #e8f0fe;
      border-color: #1a73e8;
    }

    .tool-btn.danger:hover {
      background: #e8f0fe;
      border-color: #1a73e8;
    }

    /* Selects */
    .toolbar-select {
      height: 34px;
      padding: 0 4px 0px 6px;
      border-radius: 6px;
      border: 1px solid #dadce0;
      font-size: 14px;
      background: #fff;
    }

    .toolbar-select.small {
      width: 72px;
    }

    /* focus */
    .toolbar-select:focus,
    .tool-btn:focus {
      outline: none;
      border-color: #1a73e8;
      box-shadow: 0 0 0 3px rgba(26, 115, 232, .35);
    }

    /* Color Picker */
    .color-picker {
      width: 36px;
      height: 34px;
      border: 1px solid #dadce0;
      border-radius: 6px;
      padding: 2px;
      cursor: pointer;
    }

    /* Status */
    .status-box {
      width: 14px;
      height: 14px;
      border-radius: 3px;
      border: 1px solid #ccc;
      background: #fff;
    }

    .bi {
      font-size: 16px;
      color: #5f6368;
      transition: color 0.15s ease, transform 0.15s ease;
    }

    .bi:hover {
      color: #1a73e8;
    }

    .red {
      color: #dc3545;
    }

    .green {
      color: #4caf50;
    }

    .last_btns {
      background-color: #fff;
      color: #000;
      border: 1px solid #dadce0;
      border-radius: 6px;
    }

    .last_btns:hover {
      color: #1a73e8;
      border-color: #1a73e8;

    }

    .clear_btn {
      background-color: #dc3545;
      color: #fff;
      border: 1px solid #dadce0;
      border-radius: 6px;
    }

    .clear_btn:hover {
      border-color: #dc3545;

    }

    .barcode_btn {
      border-radius: 6px;

    }

    /* <<<<<<<<<<<  canavs ruler properties   >>>>>>>>>>>> */

    /* OUTER FRAME – lives inside .label-preview */
    .label-preview-frame {
      width: 100%;
      height: 100%;
      display: flex;
      flex-direction: column;
      background: #fff;
      border-radius: 12px;
      border: 1px solid #dadce0;
      overflow: hidden;
      padding: 8px;
      margin-top: 10px;
    }

    .label-preview-frame:hover {
      box-shadow:
        0 0 6px rgba(26, 115, 232, 0.28),
        0 0 14px rgba(26, 115, 232, 0.18);
    }

    /* INNER SCROLL CONTAINER */
    .label-preview-box {
      flex: 1;
      position: relative;
      overflow: auto;
      background: #f4f6fb;
    }

    /* LARGE WORKSPACE */
    #workspace {
      position: relative;
      width: 2000px;
      height: 2000px;
      background:
        linear-gradient(#e8eaed 1px, transparent 1px),
        linear-gradient(90deg, #e8eaed 1px, transparent 1px);
      background-size: 40px 40px;
    }

    /* RULERS – MOVE WITH CANVAS */
    #rulerX {
      position: sticky;
      top: 0;
      left: 0px;
      z-index: 20;
      background: #ffffff;
      border-bottom: 1px solid #dadce0;
      box-shadow: 0 1px 2px rgba(60, 64, 67, 0.08);
    }

    #rulerY {
      position: absolute;
      top: 0px;
      left: 0;
      z-index: 18;
      background: #ffffff;
      border-right: 1px solid #dadce0;
      box-shadow: 0 1px 2px rgba(60, 64, 67, 0.08);
    }

    /* ===== PROFESSIONAL GOOGLE-BLUE SCROLLBAR ===== */
    .label-preview-box::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    .label-preview-box::-webkit-scrollbar-track {
      background: linear-gradient(to bottom,
          #f8f9fa,
          #eef1f7);
      border-radius: 10px;
    }

    .label-preview-box::-webkit-scrollbar-thumb {
      background: linear-gradient(180deg,
          rgba(26, 115, 232, 0.55),
          rgba(26, 115, 232, 0.85));
      border-radius: 10px;
      border: 2px solid #f4f6fb;
      /* blends with grid */
      transition: background 0.2s ease, box-shadow 0.2s ease;
    }

    .label-preview-box::-webkit-scrollbar-thumb:hover {
      background: linear-gradient(180deg,
          rgba(26, 115, 232, 0.8),
          #1a73e8);
      box-shadow: 0 0 6px rgba(26, 115, 232, 0.45);
    }

    .label-preview-box::-webkit-scrollbar-thumb:active {
      background: #174ea6;
    }

    .cursor-line-x,
    .cursor-line-y {
      position: absolute;
      pointer-events: none;
      z-index: 15;
      background: rgba(26, 115, 232, 0.6);
    }

    .cursor-line-x {
      height: 1px;
      width: 100%;
    }

    .cursor-line-y {
      width: 1px;
      height: 100%;
    }

    /* ---------- Figma-like spacing guides ---------- */

    /* SPACING GUIDE LAYER*/
    #spacingGuideLayer {
      position: absolute;
      inset: 0;
      pointer-events: none;
      z-index: 9999;
    }

    /*SPACING LINE BASE */
    .spacing-line {
      position: absolute;
      color: #1a73e8;
      pointer-events: none;
    }

    /* Measurement lines */
    .spacing-line.h {
      border-top: 1px dashed currentColor;
    }

    .spacing-line.v {
      border-left: 1px dashed currentColor;
    }

    /* ARROWS — INSIDE THE MEASUREMENT*/
    .spacing-line::before,
    .spacing-line::after {
      content: "";
      position: absolute;
      width: 0;
      height: 0;
      border: 5px solid transparent;
    }

    /* Horizontal arrows (point inward) */
    .spacing-line.h::before {
      left: 0;
      /* EXACT start edge */
      top: -5px;
      border-left: none;
      border-right-color: currentColor;
    }

    .spacing-line.h::after {
      right: 0;
      /* EXACT end edge */
      top: -5px;
      border-right: none;
      border-left-color: currentColor;
    }

    /* Vertical arrows (point inward) */
    .spacing-line.v::before {
      top: 0;
      /* EXACT start edge */
      left: -5px;
      border-top: none;
      border-bottom-color: currentColor;
    }

    .spacing-line.v::after {
      bottom: 0;
      /* EXACT end edge */
      left: -5px;
      border-bottom: none;
      border-top-color: currentColor;
    }

    /*   DISTANCE LABEL */
    .spacing-label {
      position: absolute;
      background: #1a73e8;
      color: #ffffff;
      font-size: 10px;
      font-weight: 500;
      padding: 2px 6px;
      border-radius: 999px;
      white-space: nowrap;
      pointer-events: none;
      box-shadow: 0 2px 6px rgba(26, 115, 232, 0.35);
    }

    /* Horizontal label (above, centered) */
    .spacing-line.h+.spacing-label {
      transform: translate(-50%, -120%);
    }

    /* Vertical label (close to line, centered) */
    .spacing-line.v+.spacing-label {
      transform: translate(-105%, -50%);
    }

    /* SMALL DISTANCE SAFETY*/
    .spacing-line.small-distance::before,
    .spacing-line.small-distance::after {
      display: none;
    }

    /*<<<<<<<<<< DRAW GUIDE ACTIONS >>>>>>>>>>>>> */

    .draw_guide_actions {
      position: sticky;
      top: 30px;
      left: 38px;
      display: inline-flex;
      align-items: center;
      gap: 0px;
      background: #ffffff;
      border-radius: 14px;
      box-shadow: 0 4px 12px rgba(60, 64, 67, 0.15);
      padding: 6px;
      z-index: 50;
      transition: box-shadow 0.25s ease;
    }

    .draw_guide_actions:hover {
      box-shadow: 0 6px 18px rgba(60, 64, 67, 0.22);
    }

    /*<<<< GUIDE TOGGLE BUTTON >>>>*/

    .draw_guide_actions button {
      background: none;
    }

    .guide-toggle-btn {
      border: none;
      background: linear-gradient(135deg, #1a73e8, #4285f4);
      padding: 5px;
      border-radius: 50%;
      cursor: pointer;
      display: grid;
      place-items: center;
      color: #ffffff;
      box-shadow:
        0 2px 6px rgba(26, 115, 232, 0.35),
        inset 0 -1px 0 rgba(255, 255, 255, 0.25);
      transition:
        transform 0.25s ease,
        box-shadow 0.25s ease,
        background 0.3s ease;
    }

    /* SVG */
    .guide-toggle-btn svg {
      width: 14px;
      height: 14px;
      /* padding: 8px;
      border-radius: 50%; */
      transition: transform 0.3s ease;
    }

    /* Hover */
    .guide-toggle-btn:hover {
      transform: translateY(-1px);
      box-shadow:
        0 6px 14px rgba(26, 115, 232, 0.45),
        inset 0 -1px 0 rgba(255, 255, 255, 0.35);
    }

    /* Active (click) */
    .guide-toggle-btn:active {
      transform: scale(0.95);
    }

    /* Rotated when panel open */

    .guide-toggle-btn.active {
      background: #e8f0fe;
      color: #1a73e8;
      box-shadow:
        0 0 0 2px rgba(26, 115, 232, 0.15),
        0 2px 6px rgba(26, 115, 232, 0.25);
    }

    .guide-toggle-btn.active svg {
      transform: rotate(90deg);
    }

    /* Subtle pulse on first load */
    @keyframes guidePulse {
      0% {
        box-shadow: 0 0 0 0 rgba(26, 115, 232, 0.45);
      }

      100% {
        box-shadow: 0 0 0 10px rgba(26, 115, 232, 0);
      }
    }

    .guide-toggle-btn {
      animation: guidePulse 1.4s ease-out 1;
    }


    /* Panel */
    .guide-panel {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 0 6px 0 12px;
      max-width: 260px;
      overflow: hidden;
      opacity: 1;
      transition: max-width 0.35s ease, opacity 0.25s ease;
    }

    /* Collapsed via toggle button */
    .draw_guide_actions:not(.open) .guide-panel {
      max-width: 0;
      opacity: 0;
      padding: 0;
    }

    /* Auto-hide on scroll (ICON STAYS) */
    .draw_guide_actions.panel-hide .guide-panel {
      max-width: 0;
      opacity: 0;
      padding: 0;
    }

    /* Items */
    .guide-item {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 10px;
      font-weight: 500;
      color: #202124;
      white-space: nowrap;
    }

    .guide-item select {
      border-radius: 6px;
      border: 1px solid #dadce0;
      padding: 3px 4px;
      font-size: 10px;
      background: #fff;
    }

    .guide-item input[type="checkbox"] {
      accent-color: #1a73e8;
    }

    /* additional custom  STUDIO CURSOR SYSTEM */

    /* ---------- Precision crosshair (idle) ---------- */
    #printPageBox,
    .label-preview-box {
      cursor: crosshair;
    }

    /* ---------- Draggable label wrappers ---------- */
    /* wrappers are created dynamically inside printPageBox */
    #printPageBox .label-wrapper,
    #printPageBox .draggable,
    .label-preview-box .label-wrapper {
      cursor: grab;
    }

    /* ---------- While dragging ---------- */
    #printPageBox .dragging,
    .label-preview-box .dragging {
      cursor: grabbing !important;
    }

    /* ---------- Text editing ---------- */
    #printPageBox .text-element,
    .label-preview-box .text-element {
      cursor: text;
    }

    /* ---------- Resize handles (if present) ---------- */
    #printPageBox .resize-handle,
    .label-preview-box .resize-handle {
      cursor: nwse-resize;
    }

    /* ---------- Custom Figma-style crosshair ---------- */
    #printPageBox,
    .label-preview-box {
      cursor: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='32' height='32'%3E%3Cline x1='16' y1='0' x2='16' y2='32' stroke='%231a73e8' stroke-width='1'/%3E%3Cline x1='0' y1='16' x2='32' y2='16' stroke='%231a73e8' stroke-width='1'/%3E%3C/svg%3E") 16 16,
        crosshair;
    }

    /* SCREEN SIZE BLOCKER */

    #screenBlocker {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.75);
      z-index: 999999;
      display: none;
      align-items: center;
      justify-content: center;
    }

    .screenBlockerBox {
      background: #fff;
      padding: 30px 40px;
      border-radius: 12px;
      text-align: center;
      max-width: 420px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
    }

    .screenBlockerBox i {
      font-size: 48px;
      color: #333;
      margin-bottom: 10px;
    }

    .screenBlockerBox h2 {
      font-size: 20px;
      margin-bottom: 8px;
      color: #111;
    }

    .screenBlockerBox p {
      font-size: 14px;
      color: #555;
    }

    /* Block interaction behind popup */
    body.screen-blocked {
      overflow: hidden;
    }
  </style>




  <style>
    /* ===== Modern-Style Print UI ===== */
    .gprint-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(32, 33, 36, 0.6);
      backdrop-filter: blur(4px);
      z-index: 99999;
      display: none;
      /* Controlled by JS as 'flex' */
      justify-content: center;
      align-items: center;
      font-family: 'Roboto', 'Segoe UI', Arial, sans-serif;
    }

    .gprint-dialog {
      width: 90vw;
      max-width: 1100px;
      height: 85vh;
      background: #fff;
      border-radius: 8px;
      display: flex;
      overflow: hidden;
      box-shadow: 0 24px 38px 3px rgba(0, 0, 0, 0.14), 0 9px 46px 8px rgba(0, 0, 0, 0.12), 0 11px 15px -7px rgba(0, 0, 0, 0.2);
      animation: gModalIn 0.2s cubic-bezier(0, 0, 0.2, 1);
    }

    @keyframes gModalIn {
      from {
        transform: scale(0.95);
        opacity: 0;
      }

      to {
        transform: scale(1);
        opacity: 1;
      }
    }

    .gprint-sidebar {
      width: 230px;
      padding: 20px 15px;
      border-right: 1px solid #dadce0;
      display: flex;
      flex-direction: column;
      background: #fff;
      overflow-y: auto;

    }

    .gprint-sidebar {
      scroll-behavior: smooth;
      scrollbar-width: thin;
      scrollbar-color: rgba(26, 115, 232, 0.6) transparent;
    }


    .gprint-sidebar h2 {
      margin: 0 0 15px;
      font-size: 22px;
      font-weight: 400;
      color: #3c4043;
    }

    /* Width */
    .gprint-sidebar::-webkit-scrollbar {
      width: 8px;
    }

    /* Track */
    .gprint-sidebar::-webkit-scrollbar-track {
      background: transparent;
    }

    /* Thumb */
    .gprint-sidebar::-webkit-scrollbar-thumb {
      background: linear-gradient(180deg,
          rgba(26, 115, 232, 0.35),
          rgba(26, 115, 232, 0.6));
      border-radius: 20px;
      backdrop-filter: blur(6px);
      transition: all 0.3s ease;
    }

    /* Hover effect */
    .gprint-sidebar::-webkit-scrollbar-thumb:hover {
      background: linear-gradient(180deg,
          rgba(26, 115, 232, 0.6),
          rgba(26, 115, 232, 0.9));
    }

    /* Active press */
    .gprint-sidebar::-webkit-scrollbar-thumb:active {
      background: rgba(26, 115, 232, 1);
    }




    .g-field {
      margin-bottom: 10px;
    }

    .g-field label,
    .size-field label {
      font-size: 13px;
      color: #5f6368;
      margin-bottom: 8px;
      display: block;
      font-weight: 500;
    }

    .size-field span {
      font-size: 13px;
      color: #5f6368;
      font-weight: 400;
    }

    .g-field select,
    .g-field input {
      width: 100%;
      padding: 5px;
      border: 1px solid #dadce0;
      border-radius: 4px;
      font-size: 14px;
      color: #3c4043;
      transition: border-color 0.2s;
    }

    .g-field select:focus,
    .g-field input:focus {
      outline: none;
      border-color: #1a73e8;
      box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.2);
    }

    .g-hint {
      font-size: 12px;
      color: #70757a;
      margin-top: 6px;
    }

    .g-actions {
      /* margin-top: auto; */
      display: flex;
      justify-content: space-between;
      gap: 12px;
      padding-top: 20px;
    }

    .btn {
      padding: 8px 24px;
      border-radius: 4px;
      font-size: 14px;
      cursor: pointer;
      font-weight: 500;
      border: 1px solid transparent;
    }

    .btn.primary {
      background: #1a73e8;
      color: #fff;
    }

    .btn.primary:hover {
      background: #1765cc;
    }

    .btn.ghost {
      background: #fff;
      border-color: #dadce0;
      color: #1a73e8;
    }

    .btn.ghost:hover {
      background: #f8f9fa;
    }

    .gprint-preview {
      flex: 1;
      background: #f1f3f4;
      padding: 20px;
      overflow-y: auto;
      display: flex;
      justify-content: center;
      overflow-x: hidden;
      overflow-y: auto;
    }

    #printPreviewContainer {
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
      background: #fff;
      height: fit-content;
    }

    .paper-page img {
      display: block;
      width: 100%;
      height: auto;
    }

    .tool-btn svg {
      width: 14px;
      height: 14px;
      font-size: 20px;
      fill: #5f6368;
      color: #5f6368;
    }

    .tool-btn svg:hover {
      fill: #007bff;
      color: #007bff;
    }
  </style>








  <style>
    .lib-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .65);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
    }

    .hidden {
      display: none;
    }

    .lib-modal {
      width: 85%;
      height: 85%;
      background: #fff;
      border-radius: 16px;
      display: flex;
      flex-direction: column;
      box-shadow: 0 10px 40px rgba(0, 0, 0, .3);
    }

    .lib-header {
      padding: 12px 18px;
      border-bottom: 1px solid #eee;
      font-weight: 600;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }


    .lib-content {
      flex: 1;
      padding: 20px;
      overflow: auto;
    }

    .no-images {
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: #999;
    }

    .no-images i {
      font-size: 60px;
      margin-bottom: 10px;
    }

    .img-card img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .lib-bottom {
      padding: 12px;
      border-top: 1px solid #eee;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .left-lib-btns,
    .right-lib-btns {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 20px;
    }

    .lib-actions-1 {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 2px;
    }

    .lib-actions-2 {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
    }


    .gbtn {
      padding: 8px 14px;
      border-radius: 8px;
      border: 1px solid #ddd;
      background: #f8f9fa;
      cursor: pointer;
      color: #000;
    }

    .uploadbtn {
      padding: 9.5px 14px;
      border-radius: 0px 8px 8px 0px;
      cursor: pointer;
      background-color: #1a73e8;
      color: #fff;

    }

    .primary {
      background: #4285f4;
      color: #fff;
      border: none;
    }

    .upload-preview {
      display: flex;
      justify-content: start;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      padding: 10px;
      overflow-y: auto;
      overflow-x: hidden;
      max-height: 200px;
    }


    .lib-close {
      background: transparent;
      color: none;
      border: none;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      padding: 0;
    }

    /* SVG icon */
    .lib-close svg {
      width: 30px;
      height: 30px;
      fill: currentColor;
      color: #1a73e8;
    }



    .select-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      background-color: #1a73e8;
      color: #fff;
      padding: 8px 10px;
      border-radius: 8px 0px 0px 8px;
      transition: all 0.2s ease;
    }

    /* Hide the actual file input */
    .select-btn input {
      display: none;
    }

    /* Icon sizing only */
    .select-btn svg {
      width: 18px;
      height: 18px;
      fill: #fff;
      /* makes icon white */
    }

    /* Hover */
    .select-btn:hover {
      background-color: #1669c1;
      transform: translateY(-1px);
    }

    /* Click press */
    .select-btn:active {
      transform: scale(0.95);
    }

    /* GRID */
    .img-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
      gap: 16px;
      padding: 10px;
    }

    /* CARD */
    .img-card {
      position: relative;
      border-radius: 14px;
      overflow: hidden;
      background: #fff;
      cursor: pointer;
      transition: all 0.18s ease;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    }

    /* IMAGE WRAPPER */
    .img-wrap {
      width: 100%;
      height: 95px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #f7f7f7;
    }

    .img-wrap img {
      max-width: 85%;
      max-height: 85%;
      object-fit: contain;
      transition: transform 0.18s ease;
    }

    /* HOVER (Google style) */
    .img-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 22px rgba(0, 0, 0, 0.15);
    }

    .img-card:hover img {
      transform: scale(1.05);
    }

    /* SELECTED STATE */
    .img-card.selected {
      outline: 2px solid #2563eb;
      box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
    }

    /* CHECK ICON */
    .img-check {
      position: absolute;
      top: 6px;
      right: 6px;
      width: 22px;
      height: 22px;
      border-radius: 50%;
      background: #2563eb;
      color: #fff;
      font-size: 13px;
      font-weight: bold;
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      transform: scale(0.6);
      transition: all 0.18s ease;
    }

    /* show when selected */
    .img-card.selected .img-check {
      opacity: 1;
      transform: scale(1);
    }

    .select-placeholder {
      color: #9e9e9e;
    }

    .select-placeholder.valid {
      color: #000;
    }

    .select-cunt {
      font-size: 14px;
      font-weight: 400;
      color: #666;
    }

    .lib-photo-logo {
      display: block;
      width: 40px;
      height: 40px;
    }

    .lib-photo-logo img {
      display: inline-flex;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .lib-title {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 8px;
    }
  </style>
  <style>
    .zoom-ui {
      position: sticky;
      top: 30px;
      left: 628px;
      display: inline-block;
      align-items: center;
      gap: 0px;
      background: #ffffff;
      border-radius: 14px;
      box-shadow: 0 4px 12px rgba(60, 64, 67, 0.15);
      padding: 6px;
      z-index: 50;
      transition: box-shadow 0.25s ease;
    }

    .zoom-ui button {
      border: 1px solid #ccc;
      background: #f8f8f8;
      border-radius: 6px;
      cursor: pointer;
      font-weight: bold;
      color: #000;
      padding: 4px 10px;
    }

    .zoom-ui button:hover {
      background: #eee;
    }
  </style>



  <style>
    /* Container */
    .custom-size-box {
      display: none;
      flex-direction: column;
      gap: 6px;
      margin-top: 6px;
      margin-bottom: 8px;
    }

    /* Row for inputs */
    .size-input-row {
      display: flex;
      gap: 6px;
    }

    /* Small width & height inputs */
    .size-input-row input {
      width: 90px;
      height: 28px;
      padding: 4px;
      font-size: 12px;
      border: 1px solid #ccc;
      border-radius: 4px;
      outline: none;
      transition: border 0.15s ease, box-shadow 0.15s ease;
    }

    /* Google-like blue focus border */
    .size-input-row input:focus {
      border: 2px solid #1a73e8;
      box-shadow: 0 0 0 1px rgba(26, 115, 232, 0.15);
    }

    /* Small black Apply button */
    .apply-btn {
      align-self: flex-start;
      padding: 4px 10px;
      font-size: 12px;
      background: #000;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      transition: transform 0.1s ease, opacity 0.15s ease;
    }

    /* Click press effect */
    .apply-btn:active {
      transform: scale(0.96);
    }

    /* Hover */
    .apply-btn:hover {
      opacity: 0.9;
    }



    /* Container */
    .content-box {
      height: 110px;
      overflow-y: auto;
      overflow-x: hidden;
      border: 1px solid #dadce0;
      border-radius: 8px;
      padding: 6px 0;
      background: #fff;
      font-family: "Roboto", Arial, sans-serif;
      margin: 8px 0px;
      scrollbar-width: thin;
      padding: 10px;
      display: grid;
    }

    /* Each row */
    .content-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 7px 12px;
      cursor: pointer;
      transition: background 0.18s ease;
    }

    /* Hover like Google */
    .content-row:hover {
      background: #f1f3f4;
    }

    /* Text */
    .content-text {
      font-size: 13px;
      color: #202124;
    }

    /* Checkbox (Google feel) */
    .google-check {
      width: 16px;
      height: 16px;
      accent-color: #1a73e8;
      cursor: pointer;
    }

    /* Scrollbar styling */
    .content-box::-webkit-scrollbar {
      width: 6px;
    }

    .content-box::-webkit-scrollbar-thumb {
      background: #dadce0;
      border-radius: 10px;
    }

    .content-box::-webkit-scrollbar-thumb:hover {
      background: #c6c6c6;
    }
  </style>

</head>

<body>
  <div id="modalOverlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:999;"></div>

  <div id="qrDataModal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; padding:20px; border-radius:8px; width:400px; max-width:90%; z-index:1000;">
    <h2>QR Data</h2>
    <div id="qrDataContent" style="margin-top:10px;"></div>
    <button id="closeQRDataModal" style="margin-top:15px;">Close</button>
  </div>

  <div class="responsive-shell">
    <div class="app-container">
      <div class="left_title">
        <h1 class="no-print pacifico-regular">Label Designer</h1>
      </div>

      <div class="controls no-print">

        <div class="form-container">
          <div id="stickerModal" class="modal" style="display:none;">
            <div class="modal-content">
              <div id="modalFieldsContainer"></div>
              <div class="action_btns com_flex">

                <button type="button" class="btn neutral-btn save-btn" onclick="saveModalFields()">
                  <i class="bi bi-check-circle-fill"></i>
                  Save Form
                </button>

                <a class="btn neutral-btn edit-btn"
                  href="<?= site_url('items/sticker_form?id=' . $id . '&modelno=' . $modelno . '&modelname=' . $modelname . '&category=' . $category . '&open=edit') ?>">
                  <i class="bi bi-pencil-square"></i>
                  Edit Field
                </a>

              </div>


            </div>
          </div>
        </div>

        <input type="hidden" id="capacityInput" placeholder="Enter capacity">
        <input type="hidden" id="rangeInput" placeholder="Enter working range">
        <input type="hidden" id="outputInput" placeholder="Enter output">
        <input type="hidden" id="domInput" placeholder="Date of manufacture">
        <input type="hidden" id="mrpInput" placeholder="Enter MRP">
        <input type="hidden" id="serialInput" placeholder="Serial number">

        <input type="hidden" id="companyName" value="Factor Enovations Pvt Ltd">
        <input type="hidden" id="website" value="efactor.tech">
        <input type="hidden" id="address" value="Hyderabad -62">
        <input type="hidden" id="tagline" value="">
        <div class="product_sec">
          <h2>Product Specifications</h2>

          <div class="control-group">
            <label for="productName">Product Name:</label>
            <input type="text" id="productName" value="<?php echo htmlspecialchars($category); ?>" placeholder="Enter Product name" readonly>
          </div>

          <div class="control-group">
            <label for="modelInput">Model:</label>
            <input type="text" id="modelInput" value="<?php echo htmlspecialchars($modelname); ?>" placeholder="Enter model name" readonly>
          </div>
          <!-- INCLUDE BARCODE -->
          <div class="control-group">
            <label for="includeBarcode">Include Barcode:</label>
            <select id="includeBarcode">
              <option value="">Select Yes / No</option>
              <option value="yes">Yes</option>
              <option value="no">No</option>
            </select>
          </div>

          <!-- BARCODE SECTION -->
          <div id="barcodeSection" class="barcode-section hidden">

            <div class="control-group">
              <label for="barcodeType">Barcode Type:</label>
              <select id="barcodeType" class="select-placeholder">
                <option value="">Select-Type</option>
                <option value="code128">Code128</option>
                <option value="code39">Code39</option>
                <option value="ean13">EAN13</option>
                <option value="upc">UPC-A</option>
                <option value="itf">ITF</option>
                <option value="gs1databar">GS1 DataBar</option>
              </select>
            </div>

            <div class="control-group">
              <label for="barcodeValue">Barcode Value:</label>
              <div class="barcode-input">
                <input type="text" id="barcodeValue" placeholder="Enter value">
              </div>
              <div class="control-group">
                <label for="barcodeSize">Barcode Size:</label>
                <select id="barcodeSize">
                  <option value="">Select Size</option>
                  <option value="small">Small</option>
                  <option value="medium" selected>Medium</option>
                  <option value="large">Large</option>
                  <option value="xlarge">Extra Large</option>
                </select>
                <button type="button" class="barcode_btn" onclick="generateBarcode()" title="Generate Barcode">Apply
                </button>
              </div>

            </div>


          </div>


          <div class="control-group">
            <label for="nodeDropdown">Select Node ID:</label>
            <select id="nodeDropdown" onchange="document.getElementById('Nodeinput').value=this.value">
              <option value="">--Select Node ID--</option>
              <?php if (!empty($nodeIds)): ?>
                <?php foreach ($nodeIds as $node): ?>
                  <option value="<?= $node; ?>"><?= $node; ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
          <div class="control-group">
            <label for="qrSizeInput">QR Size (mm):</label>
            <select id="qrSizeInput">
              <option value="12" selected>12 mm</option>
              <option value="14">14 mm</option>
              <option value="16">16 mm</option>
              <option value="18">18 mm</option>
              <option value="20">20 mm</option>
              <option value="22">22 mm</option>
              <option value="24">24 mm</option>
              <option value="26">26 mm</option>
              <option value="28">28 mm</option>
              <option value="30">30 mm</option>
              <option value="32">32 mm</option>
              <option value="34">34 mm</option>
              <option value="36">36 mm</option>
              <option value="38">38 mm</option>
              <option value="40">40 mm</option>
              <option value="42">42 mm</option>
              <option value="44">44 mm</option>
              <option value="46">46 mm</option>
              <option value="48">48 mm</option>
              <option value="50">50 mm</option>
            </select>
          </div>



        </div>
      </div>
    </div>

    <!-- Preview Editor Box -->
    <div class="label-preview no-print">
      <!-- <<<<<<<<<<<<<<<<  tool bar   >>>>>>>>>>>>>>>> -->
      <div class="word-toolbar">

        <div class="left-tools">
          <!-- FONT FAMILY -->
          <div class="toolbar-group">
            <select id="fontFamilyPicker" class="toolbar-select">
              <option value="Arial" style="font-family: Arial;">Arial</option>
              <option value="Verdana" style="font-family: Verdana;">Verdana</option>
              <option value="Tahoma" style="font-family: Tahoma;">Tahoma</option>
              <option value="Times New Roman" style="font-family: 'Times New Roman';">Times New Roman</option>
              <option value="Georgia" style="font-family: Georgia;">Georgia</option>
              <option value="Courier New" style="font-family: 'Courier New';">Courier New</option>
              <option value="Impact" style="font-family: Impact;">Impact</option>
            </select>

            <!-- FONT SIZE -->
            <label>
              <select id="fontSizePicker" class="toolbar-select small">
                <option value="8">8</option>
                <option value="10" selected>10</option>
                <option value="12">12</option>
                <option value="14">14</option>
                <option value="16">16</option>
                <option value="18">18</option>
                <option value="20">20</option>
                <option value="22">22</option>
                <option value="24">24</option>
                <option value="26">26</option>
                <option value="28">28</option>
                <option value="30">30</option>
                <option value="32">32</option>
              </select>
            </label>

            <!-- FONT COLOR -->
            <label>
              <input type="color" id="fontColorPicker" value="#000000" class="color-picker">
            </label>
          </div>

          <!-- TEXT STYLE -->
          <div class="toolbar-group">
            <button type="button" onclick="toggleBold()" class="tool-btn" title="Bold">
              <i class="bi bi-type-bold"></i>
            </button>
            <button type="button" onclick="toggleItalic()" class="tool-btn" title="Italic">
              <i class="bi bi-type-italic"></i>
            </button>
            <button type="button" onclick="toggleUnderline()" class="tool-btn" title="Underline">
              <i class="bi bi-type-underline"></i>
            </button>
          </div>

          <!-- MOVE -->
          <div class="toolbar-group">
            <button type="button" onclick="moveSelected('up')" class="tool-btn"><i class="bi bi-arrow-up"></i></button>
            <button type="button" onclick="moveSelected('left')" class="tool-btn"><i class="bi bi-arrow-left"></i></button>
            <button type="button" onclick="moveSelected('down')" class="tool-btn"><i class="bi bi-arrow-down"></i></button>
            <button type="button" onclick="moveSelected('right')" class="tool-btn"><i class="bi bi-arrow-right"></i></button>
          </div>



          <!-- ACTIONS -->
          <div class="toolbar-group">
            <button type="button" class="tool-btn danger" id="deleteBtn" title="Delete">
              <i class="bi bi-trash red"></i>
            </button>
            <button class="tool-btn " id="undoBtn" title="Undo">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                <path d="M255.545 8c-66.269.119-126.438 26.233-170.86 68.685L48.971 40.971C33.851 25.851 8 36.559 8 57.941V192c0 13.255 10.745 24 24 24h134.059c21.382 0 32.09-25.851 16.971-40.971l-41.75-41.75c30.864-28.899 70.801-44.907 113.23-45.273 92.398-.798 170.283 73.977 169.484 169.442C423.236 348.009 349.816 424 256 424c-41.127 0-79.997-14.678-110.63-41.556-4.743-4.161-11.906-3.908-16.368.553L89.34 422.659c-4.872 4.872-4.631 12.815.482 17.433C133.798 479.813 192.074 504 256 504c136.966 0 247.999-111.033 248-247.998C504.001 119.193 392.354 7.755 255.545 8z" />
              </svg>
            </button>
            <button class="tool-btn" id="redoBtn" title="Redo">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                <path d="M256.455 8c66.269.119 126.437 26.233 170.859 68.685l35.715-35.715C478.149 25.851 504 36.559 504 57.941V192c0 13.255-10.745 24-24 24H345.941c-21.382 0-32.09-25.851-16.971-40.971l41.75-41.75c-30.864-28.899-70.801-44.907-113.23-45.273-92.398-.798-170.283 73.977-169.484 169.442C88.764 348.009 162.184 424 256 424c41.127 0 79.997-14.678 110.629-41.556 4.743-4.161 11.906-3.908 16.368.553l39.662 39.662c4.872 4.872 4.631 12.815-.482 17.433C378.202 479.813 319.926 504 256 504 119.034 504 8.001 392.967 8 256.002 7.999 119.193 119.646 7.755 256.455 8z" />
              </svg>
            </button>
          </div>


          <!-- PRINT / PREVIEW -->
          <div class="toolbar-group">
            <button id="printPageBtn" class="tool-btn" title="Create Print Page">
              <i class="bi bi-file-earmark-plus"></i>
            </button>
            <span class="status-box" id="chk-create"></span>

            <button id="previewLabelBtn" class="tool-btn" title="Preview Label">
              <i class="bi bi-eye"></i>
            </button>
            <span class="status-box" id="chk-preview"></span>

            <button id="copyLabelBtn" class="tool-btn" title="Copy Label">
              <i class="bi bi-files"></i>
            </button>
            <span class="status-box" id="chk-copy"></span>

            <button type="button" id="printBtn" class="tool-btn" title="Print">
              <i class="bi bi-printer"></i>
            </button>
            <span class="status-box" id="chk-print"></span>

          </div>
          <div class="toolbar-group">
            <button id="showQRDataBtn" class="last_btns">QR Info</button>
            <button id="btn-delete-page" class="clear_btn" onclick="deletePrintPage()">Clear Page</button>
            <button type="button" id="savePreviewBtn" onclick="saveLayoutData()">Save</button>

          </div>

        </div>
        <div class="right-tools">
          <button class=" photos" onclick="toggleLibrary()">
            <i class="bi bi-images"></i> Library
          </button>

        </div>


      </div>

      <!-- MODAL for NEW LABEL (Preview Label) -->
      <div id="sizeModalNew" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:9999;">
        <div style="background:#fff; padding:20px 30px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.3); width:320px; text-align:center;">
          <h3 style="margin-bottom:15px;">Set Label Size (MM)</h3>
          <label>Width:</label><br>
          <input type="number" id="labelWidthNew" style="width:100%; padding:6px; margin:6px 0;"><br>
          <label>Height:</label><br>
          <input type="number" id="labelHeightNew" style="width:100%; padding:6px; margin:6px 0;"><br>
          <div style="margin-top:15px;">
            <button id="confirmSizeNew" style="padding:6px 12px; margin-right:10px;">Confirm</button>
            <button id="cancelSizeNew" style="padding:6px 12px;">Cancel</button>
          </div>
        </div>
      </div>

      <!-- MODAL for COPY LABEL -->
      <div id="copyLabelModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:10000;">
        <div style="background:#fff; padding:20px 30px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.3); width:320px; text-align:center;">
          <h3 style="margin-bottom:15px;">Set Copy Label Size (MM)</h3>
          <label>Width:</label><br>
          <input type="number" id="copyLabelWidth" style="width:100%; padding:6px; margin:6px 0;"><br>
          <label>Height:</label><br>
          <input type="number" id="copyLabelHeight" style="width:100%; padding:6px; margin:6px 0;"><br>
          <div style="margin-top:15px;">
            <button id="confirmCopyLabel" style="padding:6px 12px; margin-right:10px;">Confirm</button>
            <button id="cancelCopyLabel" style="padding:6px 12px;">Cancel</button>
          </div>
        </div>
      </div>

      <!-- MODAL for PRINT PAGE -->
      <div id="printPageModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:10000;">
        <div style="background:#fff; padding:20px 30px; border-radius:10px; box-shadow:0 5px 20px rgba(0,0,0,0.3); width:320px; text-align:center;">
          <h3 style="margin-bottom:15px;">Set Print Page Size (MM)</h3>
          <label>Width:</label><br>
          <input type="number" id="printPageWidth" style="width:100%; padding:6px; margin:6px 0;"><br>
          <label>Height:</label><br>
          <input type="number" id="printPageHeight" style="width:100%; padding:6px; margin:6px 0;"><br>
          <div style="margin-top:15px;">
            <button id="confirmPrintPage" style="padding:6px 12px; margin-right:10px;">Confirm</button>
            <button id="cancelPrintPage" style="padding:6px 12px;">Cancel</button>
          </div>
        </div>
      </div>

      <!---------------------------- LABEL PREVIEW BOX  ---------------------------------->
      <!-- OUTER FIXED FRAME -->
      <div class="label-preview-frame">

        <!-- INNER SCROLLABLE BOX (THIS replaces old label-preview-box role) -->
        <div class="label-preview-box">
          <div id="spacingGuideLayer"></div>

          <div id="workspace">

            <canvas id="rulerX" width="2000" height="20"></canvas>
            <canvas id="rulerY" width="20" height="2000"></canvas>



            <!-- Draw / Guide Actions -->
            <div class="draw_guide_actions" id="drawGuideActions">
              <button class="guide-toggle-btn" id="guideToggleBtn" title="Guide Settings">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-sliders" viewBox="0 0 16 16">
                  <path fill-rule="evenodd" d="M11.5 2a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M9.05 3a2.5 2.5 0 0 1 4.9 0H16v1h-2.05a2.5 2.5 0 0 1-4.9 0H0V3zM4.5 7a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M2.05 8a2.5 2.5 0 0 1 4.9 0H16v1H6.95a2.5 2.5 0 0 1-4.9 0H0V8zm9.45 4a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3m-2.45 1a2.5 2.5 0 0 1 4.9 0H16v1h-2.05a2.5 2.5 0 0 1-4.9 0H0v-1z" />
                </svg>
              </button>

              <div class="guide-panel">
                <label class="guide-item">
                  <span>Spacing Guides</span>
                  <input type="checkbox" id="spacingToggle" checked>
                </label>

                <label class="guide-item">
                  <span>Unit</span>
                  <select id="unitToggle">
                    <option value="mm">mm</option>
                    <option value="cm">cm</option>
                  </select>
                </label>
              </div>
            </div>

            <div class="zoom-ui">
              <button id="zoomOutBtn">−</button>
              <span id="zoomPercent">100%</span>
              <button id="zoomInBtn">+</button>
              <button id="zoomResetBtn">Reset</button>
            </div>



          </div>

        </div>
      </div>
    </div>
  </div>


  <!-- Screen size restriction overlay -->
  <div id="screenBlocker">
    <div class="screenBlockerBox">
      <i class="bi bi-laptop"></i>
      <h2>Please use a Tablet or Desktop</h2>
      <p>This label designer is optimized for larger screens.</p>
    </div>
  </div>

  <!-- <<<< printer function >>>>> -->
  <div id="printModal" class="gprint-backdrop" style="display:none;">
    <div class="gprint-dialog">

      <div class="gprint-sidebar">
        <h2>Print</h2>

        <div class="g-field">
          <label>Destination</label>
          <select id="printerSelect">
            <option>Loading printers…</option>
          </select>
          <div class="g-hint" id="printerStatus">Detecting printers</div>
        </div>

        <div class="size-field">
          <label>Page Size</label>

          <div style="display:flex; flex-direction:column; gap:6px;">
            <span>
              <input type="radio" name="pageSizeMode" value="default" checked>
              Default
            </span>

            <span>
              <input type="radio" name="pageSizeMode" value="custom">
              Custom Size
            </span>
          </div>
        </div>

        <div id="customSizeBox" class="custom-size-box">
          <div class="size-input-row">
            <input type="number" id="customWidth" placeholder="Width (mm)" min="1">
            <input type="number" id="customHeight" placeholder="Height (mm)" min="1">
          </div>

          <button id="applyCustomSize" class="apply-btn">Apply</button>
        </div>



        <div class="g-fieldd">
          <label>Content</label>

          <div id="contentBox" class="content-box"></div>


        </div>




        <div class="g-field">
          <label>Copies</label>
          <input type="number" id="printCopies" value="1" min="1">
        </div>
        <div class="g-field">
          <label>Count limit</label>
          <input type="number" id="count-limit" value="0" min="0">
        </div>

        <div class="g-field">
          <label>Color</label>
          <select id="colorMode">
            <option value="color">Color</option>
            <option value="grayscale">Black & white</option>
          </select>
        </div>

        <div class="g-field">
          <label>Quality</label>
          <select id="printQuality">
            <option value="VERY_HIGH">Very high (300 DPI)</option>
            <option value="HIGH">High</option>
          </select>
        </div>

        <div class="g-actions">
          <!-- <button class="btn ghost" onclick="closePrintPopup()">Cancel</button> -->
          <button class="btn ghost" id="cancelPrintBtn">Cancel</button>
          <button class="btn primary" id="finalPrintBtn">Print</button>
        </div>
      </div>

      <div class="gprint-preview">
        <div id="printPreviewContainer"></div>
      </div>

    </div>
  </div>

  <!-- <<<<<   image library popup block  >>>>>> -->
  <div id="libraryOverlay" class="lib-overlay hidden">

    <div class="lib-modal">

      <div class="lib-header">
        <div class="lib-title">
          <div class="lib-photo-logo"><img src="<?= base_url('files/sticker_stu_logos/photo-logo.png/') ?>" alt="icon"></div>
          <span>
            Photo Library
          </span>
        </div>

        <div id="selectionCount" class="select-cunt">0 / 10 selected</div>
        <button onclick="toggleLibrary()" class="lib-close">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-x" viewBox="0 0 16 16">
            <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708" />
          </svg>
        </button>
      </div>

      <div id="libContent" class="lib-content"></div>

      <div class="lib-bottom">
        <div class="left-lib-btns">
          <div class="lib-actions-1">
            <label class="select-btn" for="fileInput">
              <input type="file" id="fileInput" multiple accept="image/*">

              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                fill="currentColor" class="bi bi-paperclip" viewBox="0 0 16 16">
                <path d="M4.5 3a2.5 2.5 0 0 1 5 0v9a1.5 1.5 0 0 1-3 0V5a.5.5 0 0 1 1 0v7a.5.5 0 0 0 1 0V3a1.5 1.5 0 1 0-3 0v9a2.5 2.5 0 0 0 5 0V5a.5.5 0 0 1 1 0v7a3.5 3.5 0 1 1-7 0z" />
              </svg>
            </label>


            <button onclick="uploadImages()" class="uploadbtn">Upload</button>

          </div>



          <div class="lib-actions-2">
            <select id="imgType" class="gbtn">
              <option value="">Image Type</option>
              <option value="color">Color</option>
              <option value="mono">Monochrome</option>
            </select>

            <button onclick="addSelectedToPreview()" class="gbtn primary">
              Add to Label
            </button>

            <button onclick="deleteSelectedImg()" class="gbtn ">
              <i class="bi bi-trash red"></i>
            </button>

          </div>
        </div>

        <div class="right-lib-btns">
          <div id="totalImageCount" style="font-size:13px; color:#666;"></div>
        </div>
      </div>

      <div id="uploadPreview" class="upload-preview"></div>

    </div>
  </div>


  <!-- <<<<<<<<<<< main functions   >>>>>>>>>>> -->
  <script>
    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<     global  variables     >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    // GC420t DPI
    const DPI = 203;
    const pxPerMm = DPI / 25.4;
    const PRINT_DPI = 300; // VERY HIGH QUALITY (safe for inkjet & thermal)
    const MM_TO_PX = PRINT_DPI / 25.4;

    let labelFieldState = {};
    let stickerModal = document.getElementById('stickerModal');
    let modalFieldsContainer = document.getElementById('modalFieldsContainer');
    let currentModelName = "<?= $modelname ?? '' ?>";
    let showAdvancedFields = false;
    let serialFieldName = null;
    let serialStartValue = null;
    window.canvases = [];
    window.previewCanvas = null;

    let isLocked = false;
    let selectedNodeId = "";
    let keywordCount = 0;
    const maxKeywords = 10;
    let keywordsEnabled = false;
    let printPageBox = null;
    let printPageCanvas = null;
    let printPageObject = null;
    let deletedPrintPages = [];
    let selectedCanvasWrapper = null;
    let spaceAlertShown = false;
    const SNAP_EQUAL_DISTANCE = true;
    const SNAP_TOLERANCE = 5;
    const workspace = document.getElementById('workspace');
    const labelPreviewBox = document.querySelector('.label-preview-box');
    const spacingLayer = document.getElementById('spacingGuideLayer');
    const unitToggle = document.getElementById('unitToggle'); // mm / cm
    const spacingToggle = document.getElementById('spacingToggle');
    const includeBarcode = document.getElementById('includeBarcode');
    const barcodeSection = document.getElementById('barcodeSection');
    const currentUserId = <?= json_encode(session()->get('user_id') ?? '') ?>;




    /* GLOBAL PRO TOAST SYSTEM (ICONS + PROGRESS + STACK)*/

    (function() {

      let container = document.getElementById("globalToastContainer");

      if (!container) {
        container = document.createElement("div");
        container.id = "globalToastContainer";
        container.style = `
                          position: fixed;
                          bottom: 20px;
                          right: 20px;
                          display: flex;
                          flex-direction: column;
                          gap: 12px;
                          z-index: 999999;
                          pointer-events: none;
                        `;
        document.body.appendChild(container);
      }

      const config = {
        success: {
          color: "#22c55e",
          icon: "✔"
        },
        error: {
          color: "#ef4444",
          icon: "✖"
        },
        warning: {
          color: "#f59e0b",
          icon: "⚠"
        },
        info: {
          color: "#3b82f6",
          icon: "ℹ"
        }
      };

      window.showToast = function(message, type = "success", duration = 2400) {

        const t = config[type] || config.success;

        const toast = document.createElement("div");

        toast.style = `
                        min-width: 220px;
                        max-width: 340px;
                        background: ${t.color};
                        color: #fff;
                        padding: 12px 14px 16px 14px;
                        border-radius: 12px;
                        font-size: 14px;
                        font-weight: 600;
                        box-shadow: 0 10px 25px rgba(0,0,0,0.25);
                        opacity: 0;
                        transform: translateY(20px);
                        transition: all 0.25s ease;
                        pointer-events: auto;
                        position: relative;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        gap: 10px;
                      `;

        toast.innerHTML = `
                            <span style="font-size:16px">${t.icon}</span>
                            <span style="flex:1">${message}</span>
                          `;

        /* Progress bar */
        const progress = document.createElement("div");
        progress.style = `
                          position:absolute;
                          bottom:0;
                          left:0;
                          height:3px;
                          width:100%;
                          background:rgba(255,255,255,0.7);
                          border-radius:0 0 12px 12px;
                          transform-origin:left;
                          transform:scaleX(1);
                          transition:transform ${duration}ms linear;
                        `;

        toast.appendChild(progress);
        container.appendChild(toast);

        /* Animate in */
        setTimeout(() => {
          toast.style.opacity = "1";
          toast.style.transform = "translateY(0)";
          progress.style.transform = "scaleX(0)";
        }, 30);

        /* Auto remove */
        const removeToast = () => {
          toast.style.opacity = "0";
          toast.style.transform = "translateY(20px)";
          setTimeout(() => toast.remove(), 250);
        };

        const timer = setTimeout(removeToast, duration);

        /* Click to close */
        toast.addEventListener("click", () => {
          clearTimeout(timer);
          removeToast();
        });
      };

    })();



    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<     WORKSPACE FUNCTIONS,CANVAS,MEASURE GUIDES     >>>>>>>>>>>>>>>>>>>>>>>>>

    /*CURSOR STATE SYNC */

    function enableStudioCursors(container) {
      if (!container) return;

      container.addEventListener("mousedown", e => {
        const target = e.target.closest(".label-wrapper, .draggable");
        if (target) {
          target.classList.add("dragging");
        }
      });

      document.addEventListener("mouseup", () => {
        document
          .querySelectorAll(".dragging")
          .forEach(el => el.classList.remove("dragging"));
      });
    }

    /* Apply to BOTH real areas */
    enableStudioCursors(document.getElementById("printPageBox"));
    enableStudioCursors(document.querySelector(".label-preview-box"));


    includeBarcode.addEventListener('change', () => {
      if (includeBarcode.value === 'yes') {
        barcodeSection.classList.remove('hidden');
      } else {
        barcodeSection.classList.add('hidden');
      }
    });


    const guideBox = document.getElementById('drawGuideActions');
    const guideBtn = document.getElementById('guideToggleBtn');
    const scrollContainer = document.querySelector('.label-preview-box');

    let lastScrollTop = 0;

    /* OPEN BY DEFAULT */
    guideBox.classList.add('open');
    guideBtn.classList.add('active');

    /* Toggle open / close manually */
    guideBtn.addEventListener('click', () => {
      guideBox.classList.toggle('open');
      guideBtn.classList.toggle('active');
    });

    /* Auto hide ONLY panel on scroll */
    scrollContainer.addEventListener('scroll', (e) => {
      const st = e.target.scrollTop;

      if (st > lastScrollTop + 10) {
        guideBox.classList.add('panel-hide');
      } else if (st < 10) {
        guideBox.classList.remove('panel-hide');
      }

      lastScrollTop = st;
    });


    function clearSpacingGuides() {
      spacingLayer.innerHTML = '';
    }

    function pxToUnit(px) {
      const mm = px / pxPerMm;
      return unitToggle?.value === 'cm' ?
        (mm / 10).toFixed(2) + ' cm' :
        mm.toFixed(1) + ' mm';
    }


    function getReferenceContainer(el) {
      if (!el) return null;

      // preview label wrapper inside print page
      const previewWrapper = el.closest('#printPageBox > div');
      if (previewWrapper && printPageBox?.contains(previewWrapper)) {
        return printPageBox;
      }

      // element directly inside print page
      if (printPageBox && printPageBox.contains(el)) {
        return printPageBox;
      }

      return null; // NEVER workspace
    }


    function drawGuide(x, y, len, dir, labelText) {
      if (len <= 0) return;

      const line = document.createElement('div');
      line.className = `spacing-line ${dir}`;

      if (dir === 'h') {
        line.style.left = x + 'px';
        line.style.top = y + 'px';
        line.style.width = len + 'px';
      } else {
        line.style.left = x + 'px';
        line.style.top = y + 'px';
        line.style.height = len + 'px';
      }

      const label = document.createElement('div');
      label.className = 'spacing-label';
      label.textContent = labelText;
      label.style.left = (dir === 'h' ? x + len / 2 : x) + 'px';
      label.style.top = (dir === 'v' ? y + len / 2 : y) + 'px';

      spacingLayer.appendChild(line);
      spacingLayer.appendChild(label);
    }

    function showElementDistances(el) {
      if (!spacingToggle.checked) return;

      clearSpacingGuides();

      const ref = getReferenceContainer(el);
      if (!ref) return;

      const box = labelPreviewBox.getBoundingClientRect();
      const r = ref.getBoundingClientRect();
      const e = el.getBoundingClientRect();
      const siblings = getSiblingWrappers(el);

      let nearest = {
        left: null,
        right: null,
        top: null,
        bottom: null
      };


      // Convert viewport → preview-box local coords
      const offsetX = r.left - box.left + labelPreviewBox.scrollLeft;
      const offsetY = r.top - box.top + labelPreviewBox.scrollTop;

      const elLeft = e.left - box.left + labelPreviewBox.scrollLeft;
      const elTop = e.top - box.top + labelPreviewBox.scrollTop;

      const left = elLeft - offsetX;
      const right = (offsetX + r.width) - (elLeft + e.width);
      const top = elTop - offsetY;
      const bottom = (offsetY + r.height) - (elTop + e.height);


      siblings.forEach(sib => {
        const s = sib.getBoundingClientRect();

        // LEFT
        if (s.right <= e.left) {
          const d = e.left - s.right;
          if (!nearest.left || d < nearest.left.dist) {
            nearest.left = {
              dist: d,
              edge: s.right
            };
          }
        }

        // RIGHT
        if (s.left >= e.right) {
          const d = s.left - e.right;
          if (!nearest.right || d < nearest.right.dist) {
            nearest.right = {
              dist: d,
              edge: s.left
            };
          }
        }

        // TOP
        if (s.bottom <= e.top) {
          const d = e.top - s.bottom;
          if (!nearest.top || d < nearest.top.dist) {
            nearest.top = {
              dist: d,
              edge: s.bottom
            };
          }
        }

        // BOTTOM
        if (s.top >= e.bottom) {
          const d = s.top - e.bottom;
          if (!nearest.bottom || d < nearest.bottom.dist) {
            nearest.bottom = {
              dist: d,
              edge: s.top
            };
          }
        }
      });
      const useSibling = {
        left: !!nearest.left,
        right: !!nearest.right,
        top: !!nearest.top,
        bottom: !!nearest.bottom
      };


      // LEFT
      if (useSibling.left) {
        drawGuide(
          nearest.left.edge - box.left + labelPreviewBox.scrollLeft,
          elTop + e.height / 2,
          nearest.left.dist,
          'h',
          pxToUnit(nearest.left.dist)
        );
      } else if (left > 0) {
        drawGuide(
          offsetX,
          elTop + e.height / 2,
          left,
          'h',
          pxToUnit(left)
        );
      }

      // RIGHT
      if (useSibling.right) {
        drawGuide(
          e.right - box.left + labelPreviewBox.scrollLeft,
          elTop + e.height / 2,
          nearest.right.dist,
          'h',
          pxToUnit(nearest.right.dist)
        );
      } else if (right > 0) {
        drawGuide(
          elLeft + e.width,
          elTop + e.height / 2,
          right,
          'h',
          pxToUnit(right)
        );
      }

      // TOP
      if (useSibling.top) {
        drawGuide(
          elLeft + e.width / 2,
          nearest.top.edge - box.top + labelPreviewBox.scrollTop,
          nearest.top.dist,
          'v',
          pxToUnit(nearest.top.dist)
        );
      } else if (top > 0) {
        drawGuide(
          elLeft + e.width / 2,
          offsetY,
          top,
          'v',
          pxToUnit(top)
        );
      }

      // BOTTOM
      if (useSibling.bottom) {
        drawGuide(
          elLeft + e.width / 2,
          e.bottom - box.top + labelPreviewBox.scrollTop,
          nearest.bottom.dist,
          'v',
          pxToUnit(nearest.bottom.dist)
        );
      } else if (bottom > 0) {
        drawGuide(
          elLeft + e.width / 2,
          elTop + e.height,
          bottom,
          'v',
          pxToUnit(bottom)
        );
      }


    }


    function getSiblingWrappers(el) {
      if (!printPageBox) return [];
      return [...printPageBox.children].filter(
        node => node !== el && node.nodeType === 1
      );
    }


    function setupHiDPICanvas(canvas, cssWidth, cssHeight) {
      const dpr = window.devicePixelRatio || 1;

      canvas.style.width = cssWidth + "px";
      canvas.style.height = cssHeight + "px";

      canvas.width = cssWidth * dpr;
      canvas.height = cssHeight * dpr;

      const ctx = canvas.getContext("2d");
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      return ctx;
    }


    // Initialize on window load
    window.addEventListener("load", function() {

      const rulerXCanvas = document.getElementById('rulerX');
      const rulerYCanvas = document.getElementById('rulerY');
      const workspace = document.getElementById('workspace');

      const rulerX = setupHiDPICanvas(rulerXCanvas, 2000, 20);
      const rulerY = setupHiDPICanvas(rulerYCanvas, 32, 2000);

      /* RULER DRAW  */
      function setupLabelPreviewBox(widthMm = 200, heightMm = 200) {

        workspace.width = widthMm * pxPerMm;
        workspace.height = heightMm * pxPerMm;

        rulerX.clearRect(0, 0, workspace.width, 20);
        rulerY.clearRect(0, 0, 20, workspace.height);

        rulerX.strokeStyle = "#000";
        rulerY.strokeStyle = "#000";
        rulerX.fillStyle = "#3c4043";
        rulerY.fillStyle = "#3c4043";

        rulerX.font = "11px Roboto, Arial";
        rulerY.font = "11px Roboto, Arial";

        rulerX.textBaseline = "middle";
        rulerY.textBaseline = "middle";

        rulerX.textAlign = "left";
        rulerY.textAlign = "left";

        // X ruler
        for (let i = 0; i <= widthMm; i++) {
          const x = Math.round(i * pxPerMm) + 0.5;
          rulerX.beginPath();

          if (i % 10 === 0) {
            rulerX.lineWidth = 1.5;
            rulerX.moveTo(x, 20);
            rulerX.lineTo(x, 0);
            rulerX.stroke();
            rulerX.fillText((i / 10) + "cm", x + 2, 10);
          } else if (i % 5 === 0) {
            rulerX.lineWidth = 1.25;
            rulerX.moveTo(x, 20);
            rulerX.lineTo(x, 11);
            rulerX.stroke();
          } else {
            rulerX.lineWidth = 0.75;
            rulerX.moveTo(x, 20);
            rulerX.lineTo(x, 15);
            rulerX.stroke();
          }
        }

        // Y ruler
        for (let i = 0; i <= heightMm; i++) {
          const y = Math.round(i * pxPerMm) + 0.5;
          rulerY.beginPath();

          if (i % 10 === 0) {
            rulerY.lineWidth = 1.5;
            rulerY.moveTo(20, y);
            rulerY.lineTo(0, y);
            rulerY.stroke();
            rulerY.fillText((i / 10) + "cm", 2, y + 9);
          } else if (i % 5 === 0) {
            rulerY.lineWidth = 1.25;
            rulerY.moveTo(20, y);
            rulerY.lineTo(11, y);
            rulerY.stroke();
          } else {
            rulerY.lineWidth = 0.75;
            rulerY.moveTo(20, y);
            rulerY.lineTo(15, y);
            rulerY.stroke();
          }
        }
      }

      /*  INITIALIZE DEFAULT WORKSPACE  */
      setupLabelPreviewBox(200, 200);

      /*  CURSOR GUIDES */
      const lineX = document.querySelector('.cursor-line-x');
      const lineY = document.querySelector('.cursor-line-y');

      labelPreviewBox.addEventListener('mousemove', (e) => {
        const rect = labelPreviewBox.getBoundingClientRect();

        const x = e.clientX - rect.left + labelPreviewBox.scrollLeft;
        const y = e.clientY - rect.top + labelPreviewBox.scrollTop;

        if (lineX) lineX.style.top = y + 'px';
        if (lineY) lineY.style.left = x + 'px';
      });

      /*  MARK STEP DONE  */
      markDone("chk-create");

    });




    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<      FORM LOADING + SAVE       >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    /*  LIVE SYNC: FORM → PREVIEW LABEL (ADD HERE) */
    if (modalFieldsContainer) {
      modalFieldsContainer.addEventListener("input", function(e) {

        if (
          e.target.classList.contains('modal-field-name') ||
          e.target.classList.contains('modal-field-value')
        ) {
          // Update preview immediately when user types
          if (typeof renderModalFieldsToCanvas === "function") {
            renderModalFieldsToCanvas();
          }
        }

      });
    }

    async function fetchStickerForm() {

      modalFieldsContainer.innerHTML =
        '<p style="text-align:center;color:#555;">⏳ Loading...</p>';

      try {
        const res = await fetch("<?= site_url('items/getFields') ?>", {
          headers: {
            "X-Requested-With": "XMLHttpRequest"
          }
        });

        if (!res.ok) {
          modalFieldsContainer.innerHTML =
            `<p style="color:red;text-align:center;">⚠ Server error ${res.status}</p>`;
          return;
        }

        const data = await res.json();
        modalFieldsContainer.innerHTML = '';

        if (!data || data.status !== 'success' || !Array.isArray(data.fields)) {
          modalFieldsContainer.innerHTML =
            '<p style="text-align:center;color:#555;">No fields available.</p>';
          return;
        }

        const form = data.fields.find(f => f.modelname === currentModelName);

        if (!form || !form.field_name) {
          modalFieldsContainer.innerHTML =
            '<p style="text-align:center;color:#888;">No fields found. Add fields to start.</p>';
          openModal();
          return;
        }

        const names = (form.field_name || '').split(',');
        const values = (form.field_value || '').split(',');
        const inputTypes = (form.input_type || '').split(',');
        const keywordTypes = (form.keyword_type || '').split(',');
        const keywordValueTypes = (form.keyword_value_type || '').split(',');
        const countings = (form.counting || '').split(',');

        const total = names.length;

        for (let i = 0; i < total; i++) {

          let fieldName = decodeURIComponent(names[i] || '').trim();
          if (!fieldName) fieldName = "Title";

          addModalField(
            fieldName,
            decodeURIComponent(values[i] || '').trim(),
            decodeURIComponent(countings[i] || '').trim()
          );
        }

      } catch (err) {
        console.error("Fetch failed:", err);
        modalFieldsContainer.innerHTML =
          '<p style="color:red;text-align:center;">⚠ Failed to load fields</p>';
      }
    }
    
    
    
    
    
    
async function saveModalFields() {

  const fieldRows = document.querySelectorAll('.modal-field-row');

  if (!fieldRows.length) {
    showToast("Add at least one field before saving", "warning");
    return;
  }

  const fieldNames = [];
  const fieldValues = [];
  const countings = [];
  const namesSet = new Set();

  for (let row of fieldRows) {

    const nameInput = row.querySelector('.modal-field-name');
    const valueInput = row.querySelector('.modal-field-value');
    const countingInput = row.querySelector('.modal-field-counting');

    const name = nameInput?.value?.trim() || '';
    const value = valueInput?.value?.trim() || '';
    const counting = countingInput?.value?.trim() || '';

    if (!name) {
      showToast("Field Name cannot be empty", "warning");
      nameInput.focus();
      return;
    }

    if (name !== "Title" && namesSet.has(name)) {
      showToast(`Duplicate field name: ${name}`, "warning");
      nameInput.focus();
      return;
    }

    if (name !== "Title") namesSet.add(name);

    fieldNames.push(encodeURIComponent(name));
    fieldValues.push(encodeURIComponent(value));
    countings.push(encodeURIComponent(counting));
  }

  const formData = new FormData();
  formData.append('modelname', currentModelName);
  formData.append('user_id', currentUserId);
  formData.append('field_name', fieldNames.join(','));
  formData.append('field_value', fieldValues.join(','));
  formData.append('counting', countings.join(','));
  formData.append('input_type', 'manual');
  formData.append('keyword_type', 'variable');
  formData.append('keyword_value_type', 'variable');

  // ✅ Attach CSRF safely
  if (typeof CSRF_NAME !== "undefined" && typeof CSRF_HASH !== "undefined") {
      formData.append(CSRF_NAME, CSRF_HASH);
  }

  try {

    const url = "<?= site_url('items/saveFields') ?>";

    const res = await fetch(url, {
      method: "POST",
      body: formData
    });

    const text = await res.text();

    if (!res.ok) {
      showToast("HTTP Error " + res.status, "error");
      return;
    }

    if (!text) {
      showToast("Empty response from server", "error");
      return;
    }

    const data = JSON.parse(text);

    if (data.status === "success") {
      showToast("Fields saved successfully!", "success");
    } else {
      showToast(data.message || "Save failed", "error");
    }

  } catch (err) {
    console.error("Save error:", err);
    showToast("Server error: " + err.message, "error");
  }
}

    
    
    
    
    
    
    

    function openModal() {
      stickerModal.style.display = 'block';
      fetchStickerForm();
    }

    function addModalField(name = '', value = '', counting = '', savedData = null) {

      if (!modalFieldsContainer) return;

      try {
        name = decodeURIComponent(name);
        value = decodeURIComponent(value);
      } catch (e) {
        console.warn("Decoding failed, using raw value:", e);
      }

      const lowerName = name.trim().toLowerCase();
      const isTitle = lowerName === 'title';

      // Prevent duplicates except Title
      if (!isTitle && Array.from(modalFieldsContainer.querySelectorAll('.modal-field-name'))
        .some(f => f.value === name)) return;

      // Header
      if (!document.querySelector('#qr-fields-heading')) {
        const heading = document.createElement('h5');
        heading.id = 'qr-fields-heading';
        heading.innerHTML = `
                                <div style="display:flex; justify-content:flex-end; gap:0px; font-weight:600; color:#333;">
                                  <span>Count</span>&nbsp;&nbsp;&nbsp;
                                  <span>Show in QR</span>
                                </div>
                              `;
        heading.style.margin = '15px 0';
        modalFieldsContainer.prepend(heading);
      }

      const row = document.createElement('div');
      row.className = 'form-group modal-field-row';
      row.style.marginBottom = '10px';

      const nameBg = savedData?.fontWeight ? '#e0e0e0' : '#fff';
      const valueBg = savedData?.fontSize ? '#e0e0e0' : '#fff';

      const safeName = name.replace(/"/g, '&quot;');
      const safeValue = value.replace(/"/g, '&quot;');

      row.innerHTML = `
                          <div style="display:flex; align-items:center; gap:8px;">
                            <input type="text" class="modal-field-name form-control" placeholder="Field Name" 
                                  value="${safeName}" 
                                  style="flex:0.6; min-width:120px; max-width:160px; padding:7px 10px; 
                                  border:1px solid #ccc; border-radius:4px; background:${nameBg};">

                            <input type="text" class="modal-field-value form-control" placeholder="Field Value" 
                                  value="${safeValue}" 
                                  style="flex:1.2; min-width:100px; max-width:150px; padding:7px 10px; 
                                  border:1px solid #ccc; border-radius:4px; background:${valueBg};">

                            <input type="text" class="modal-field-counting form-control" 
                                  value="${counting}" 
                                  style="flex:0.4; min-width:50px; max-width:80px; padding:7px 10px; 
                                  border:1px solid #ccc; border-radius:4px; text-align:center; background:#e0e0e0;">

                            <input type="checkbox" class="count-step-checkbox" title="Count-step" 
                                  style="transform:scale(1.2); cursor:pointer;">
                            <input type="checkbox" class="qr-include-checkbox" title="Include Value in QR" 
                                  style="transform:scale(1.2); cursor:pointer;">
                          </div>
                        `;

      modalFieldsContainer.appendChild(row);

      /*SAFE CANVAS PART (prevents crash when preview not created) */

      if (!window.previewCanvas) return;

      const canvasWidth = previewCanvas.getWidth();
      const canvasHeight = previewCanvas.getHeight();

      let left = parseFloat(savedData?.left) || 10 + modalFieldsContainer.children.length * 10;
      let top = parseFloat(savedData?.top) || 10 + modalFieldsContainer.children.length * 10;
      let scaleX = parseFloat(savedData?.scaleX) || 1;
      let scaleY = parseFloat(savedData?.scaleY) || 1;
      let fontSize = parseInt(savedData?.fontSize) || 10;
      let fontWeight = savedData?.fontWeight || 'bold';
      let fontFamily = savedData?.fontFamily || 'Verdana';
      let rotation = parseFloat(savedData?.rotation) || 0;

      const tempObj = new fabric.Textbox(value || name, {
        fontSize,
        fontWeight,
        scaleX,
        scaleY,
        fontFamily
      });

      tempObj.set({
        left: 0,
        top: 0
      });
      tempObj.setCoords();

      const objWidth = tempObj.getScaledWidth();

      left = Math.min(Math.max(0, left), canvasWidth - objWidth);
      top = Math.max(0, top);

      row.dataset.left = left;
      row.dataset.top = top;
      row.dataset.scaleX = scaleX;
      row.dataset.scaleY = scaleY;
      row.dataset.fontSize = fontSize;
      row.dataset.fontWeight = fontWeight;
      row.dataset.fontFamily = fontFamily;
      row.dataset.rotation = rotation;

      const textObj = new fabric.Textbox(value || name, {
        left,
        top,
        fontSize,
        fontWeight,
        fontFamily,
        scaleX,
        scaleY,
        angle: rotation,
        fill: '#000',
        originX: 'left',
        originY: 'top',
        hasControls: true,
        editable: true
      });

      textObj.fieldName = name;
      textObj.fieldValue = value;
      textObj.counting = counting;

      previewCanvas.add(textObj);
      previewCanvas.renderAll();
    }

    function renderModalFieldsToCanvas() {
      if (!previewCanvas || !modalFieldsContainer) return;

      const fieldRows = modalFieldsContainer.querySelectorAll('.form-group');
      if (!fieldRows.length) return;

      /* REMOVE ONLY BLUE BORDER */
      previewCanvas.getObjects().forEach(obj => {
        if (obj.name === 'labelBoundary') {
          previewCanvas.remove(obj);
        }
      });

      /* DRAW BORDER (UI ONLY) */
      const labelBoundary = new fabric.Rect({
        left: 1,
        top: 1,
        width: previewCanvas.getWidth() - 3,
        height: previewCanvas.getHeight() - 3,
        fill: 'transparent',
        stroke: '#00BFFF',
        strokeWidth: 2,
        strokeDashArray: [10, 5],
        selectable: false,
        evented: false,
        excludeFromExport: true,
        name: 'labelBoundary'
      });

      previewCanvas.add(labelBoundary);
      labelBoundary.bringToFront();

      /* ONLY UPDATE TEXT CONTENT */
      fieldRows.forEach((row, idx) => {

        const fieldName = row.querySelector('.modal-field-name')?.value?.trim() || '';
        const fieldValue = row.querySelector('.modal-field-value')?.value?.trim() || '';

        if (!fieldValue) return;

        const name = `field_${idx}`;

        const existing = previewCanvas.getObjects().find(o => o.name === name);

        const isTitle = fieldName.toLowerCase() === 'title';
        const text = isTitle ?
          fieldValue :
          `${fieldName}: ${fieldValue}`;

        if (existing) {
          // ONLY update text
          existing.text = text;
          existing.setCoords();
        } else {
          // Create ONLY if not restored yet
          const tb = new fabric.Textbox(text, {
            left: 15,
            top: 15 + (idx * 25),
            width: previewCanvas.getWidth() - 30,
            selectable: !isLocked,
            name: name
          });

          previewCanvas.add(tb);
        }
      });

      previewCanvas.renderAll();
    }

    function loadModalFieldsFromDB(savedData = {}) {
      if (!modalFieldsContainer) return;

      modalFieldsContainer.innerHTML = '';

      const names = (savedData.field_name || '').split(',');
      const values = (savedData.field_value || '').split(',');
      const countings = (savedData.counting || '').split(',');

      for (let i = 0; i < names.length; i++) {
        addModalField(
          decodeURIComponent(names[i] || ''),
          decodeURIComponent(values[i] || ''),
          decodeURIComponent(countings[i] || '')
        );
      }

      // Render after DOM built
      setTimeout(() => {
        renderModalFieldsToCanvas();
        renderDefaultProductAndModel();
        addDefaultProductAndModelFields();
      }, 50);
    }

    // Add Product Name + Model Name to Canvas by default
    function renderDefaultProductAndModel() {
      if (!previewCanvas) return;

      previewCanvas.getObjects().forEach(obj => {
        if (obj.name === 'productName_0' || obj.name === 'model') {
          previewCanvas.remove(obj);
        }
      });

      const productName = document.getElementById("productName")?.value?.trim() || '';
      const modelVal = document.getElementById("modelInput")?.value?.trim() || '';

      if (productName) {
        previewCanvas.add(new fabric.Textbox(productName, {
          left: 20,
          top: 20,
          fontSize: 16,
          fontWeight: 'bold',
          fontFamily: 'Verdana',
          name: 'productName_0'
        }));
      }

      if (modelVal) {
        previewCanvas.add(new fabric.Textbox(modelVal, {
          left: 20,
          top: 70,
          fontSize: 16,
          fontWeight: 'bold',
          fontFamily: 'Verdana',
          name: 'model'
        }));
      }

      previewCanvas.renderAll();
    }

    function addDefaultProductAndModelFields() {
      if (!modalFieldsContainer) return;

      const productName = document.getElementById("productName")?.value?.trim() || '';
      const modelVal = document.getElementById("modelInput")?.value?.trim() || '';

      const existingValues = Array.from(
        modalFieldsContainer.querySelectorAll('.modal-field-value')
      ).map(i => i.value.trim().toLowerCase());

      if (productName && !existingValues.includes(productName.toLowerCase())) {
        addModalField('title', productName);
      }

      if (modelVal && !existingValues.includes(modelVal.toLowerCase())) {
        addModalField('title', modelVal);
      }

      setTimeout(renderModalFieldsToCanvas, 50);
    }

    //PAGE LOAD FLOW (CORRECT ORDER)
    window.addEventListener("DOMContentLoaded", async () => {


      openModal();

      //  Always load form first
      await fetchStickerForm();

      // Then load layout
      await restoreSavedLayout();

      //  Sync form → preview (NOT reverse)
      if (typeof syncFormToPreview === "function") {
        syncFormToPreview();
      }

    });



    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<     SAVE LAYOUT AND RENDER LAYOUT         >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    async function saveLayoutData() {
      try {
        if (!previewCanvas || !printPageBox) return;

        const px = v => ({
          value: Math.round(v || 0),
          unit: "px"
        });
        const deg = v => ({
          value: Math.round(v || 0),
          unit: "deg"
        });
        const scale = v => ({
          value: Number(v || 1),
          unit: "x"
        });

        const skip = ["background", "labelBorder", "labelBoundary"];

        const buildObject = (obj, index, isPreview = false) => {
          if (!obj || skip.includes(obj.name)) return null;

          const base = {
            id: (obj.name || "obj") + "_" + index, // UNIQUE ID FIX
            type: obj.type,
            fieldName: obj.name || "",

            position: {
              left: px(obj.left),
              top: px(obj.top)
            },

            transform: {
              scaleX: scale(obj.scaleX),
              scaleY: scale(obj.scaleY),
              angle: deg(obj.angle)
            },

            size: {
              width: px(obj.width),
              height: px(obj.height)
            },

            style: {
              fontSize: obj.fontSize ? px(obj.fontSize) : null,
              fontWeight: obj.fontWeight || null,
              fontFamily: obj.fontFamily || null,
              fontStyle: obj.fontStyle || null,
              underline: !!obj.underline,
              color: obj.fill || null,
              textAlign: obj.textAlign || null,
              lineHeight: obj.lineHeight || null
            }
          };

          /* TEXT (only store for copies) */
          if ((obj.type === "textbox" || obj.type === "text") && !isPreview) {
            base.text = obj.text || "";
          }

          /* QR */
          if (obj.name === "qrCode" && obj.qr_value) {
            base.type = "qr";
            base.dataSource = {
              type: "qr",
              value: obj.qr_value,
              sizeMM: obj.qr_size_mm
            };
          }

          /* BARCODE */
          if (obj.name === "barCode" && obj.barcode_value) {
            base.type = "barcode";
            base.dataSource = {
              type: "barcode",
              value: obj.barcode_value,
              format: obj.barcode_format
            };
          }

          /* IMAGE (store REAL SRC only) */
          if (obj.type === "image" && obj.name !== "qrCode" && obj.name !== "barCode") {
            const src = obj.original_src || obj.imageSrc || obj._element?.src;
            if (src) base.imageSrc = src;
          }

          return base;
        };

        const snapshot = {
          version: 8,

          printPage: {
            width: px(printPageBox.offsetWidth),
            height: px(printPageBox.offsetHeight)
          },

          previewLabel: {
            canvasSize: {
              width: px(previewCanvas.width),
              height: px(previewCanvas.height)
            },
            position: {
              left: px(parseFloat(previewCanvas.wrapperEl.style.left || 0)),
              top: px(parseFloat(previewCanvas.wrapperEl.style.top || 0))
            },
            objects: previewCanvas
              .getObjects()
              .map((o, i) => buildObject(o, i, true))
              .filter(Boolean)
          },

          copyLabels: []
        };

        /* COPY LABELS (NO LINKING TO PREVIEW) */
        (window.canvases || []).forEach((cv, index) => {
          if (!cv || cv === previewCanvas || !cv.wrapperEl) return;

          snapshot.copyLabels.push({
            index,

            canvasSize: {
              width: px(cv.width),
              height: px(cv.height)
            },

            position: {
              left: px(parseFloat(cv.wrapperEl.style.left || 0)),
              top: px(parseFloat(cv.wrapperEl.style.top || 0))
            },

            objects: cv
              .getObjects()
              .map((o, i) => buildObject(o, i, false))
              .filter(Boolean)
          });
        });

        const payload = {
          modelname: currentModelName,
          user_id: "<?= session()->get('user_id') ?>",
          full_snapshot: JSON.stringify(snapshot)
        };

        const res = await fetch("<?= site_url('items/saveFields') ?>", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": "<?= csrf_hash() ?>"
          },
          body: JSON.stringify(payload)
        });

        const data = await res.json();

        if (data.status === "success") {
          showToast("Layout saved", "success");
          clearHistory();
        } else {
          showToast("Save failed", "error");
        }

      } catch (err) {
        console.error("SAVE ERROR:", err);
      }
    }

    /*  RESTORE FULL LAYOUT (PRINT + PREVIEW + COPIES) */

    async function restoreSavedLayout(snapshotFromAPI = null) {
      try {

        let snapshot;

        if (snapshotFromAPI) {
          snapshot = snapshotFromAPI;
        } else {
          const res = await fetch(
            "<?= site_url('items/getFields') ?>?modelname=" +
            encodeURIComponent(currentModelName)
          );

          const data = await res.json();
          if (data.status !== 'success' || !data.fields.length) return;

          snapshot = JSON.parse(data.fields[0].full_snapshot);
        }

        if (!snapshot) return;

        /*  PRINT PAGE */
        if (snapshot.printPage) {
          const w = snapshot.printPage.width.value;
          const h = snapshot.printPage.height.value;

          if (printPageBox) printPageBox.remove();

          printPageBox = document.createElement('div');
          printPageBox.id = "printPageBox";

          Object.assign(printPageBox.style, {
            width: w + 'px',
            height: h + 'px',
            background: '#fff',
            border: '2px solid #000',
            position: 'absolute',
            top: '80px',
            left: '80px'
          });

          labelPreviewBox.appendChild(printPageBox);
        }

        /* PREVIEW LABEL (FROM JSON) */
        if (snapshot.previewLabel) {

          const w = snapshot.previewLabel.canvasSize.width.value;
          const h = snapshot.previewLabel.canvasSize.height.value;

          // createPreviewLabelCanvas(w / 7.992, h / 7.992);

          createPreviewLabelCanvas(
            w / 7.992,
            h / 7.992,
            snapshot.previewLabel.position ? {
              left: snapshot.previewLabel.position.left.value,
              top: snapshot.previewLabel.position.top.value
            } :
            null
          );


          for (const obj of snapshot.previewLabel.objects) {

            const left = obj.position.left.value;
            const top = obj.position.top.value;
            const scaleX = obj.transform.scaleX.value;
            const scaleY = obj.transform.scaleY.value;
            const angle = obj.transform.angle.value;

            /* -------- QR -------- */
            if (obj.type === "qr" && obj.dataSource?.value) {
              await regenerateQR(obj.dataSource.value, {
                left,
                top,
                scaleX,
                scaleY,
                rotation: angle,
                qrSizeMm: obj.dataSource.sizeMM
              });
              continue;
            }

            /* -------- BARCODE -------- */
            if (obj.type === "barcode" && obj.dataSource?.value) {

              /* set UI inputs so generator uses SAME config */
              $("barcodeValue").value = obj.dataSource.value;
              $("barcodeType").value = obj.dataSource.format;

              /* generate using original engine */
              generateBarcode({
                targetCanvas: previewCanvas,
                value: obj.dataSource.value,
                type: obj.dataSource.format,
                left,
                top,
                scaleX,
                scaleY,
                rotation: angle
              });


              continue;
            }


            /* -------- IMAGE -------- */
            if (obj.type === "image" && obj.imageSrc) {
              fabric.Image.fromURL(obj.imageSrc, img => {
                img.set({
                  left,
                  top,
                  scaleX,
                  scaleY,
                  angle,
                  name: obj.fieldName
                });
                img.original_src = obj.imageSrc;
                previewCanvas.add(img);
                previewCanvas.renderAll();
              });
            }
          }

          /* TEXT FROM UI FORM */
          // renderModalFieldsToCanvas();
          if (!window.__HIDE_PREVIEW__) {
            renderModalFieldsToCanvas();
          }

          /*  APPLY JSON STYLES TO PREVIEW TEXT */

          const jsonTextObjects = snapshot.previewLabel.objects.filter(o => o.type === "textbox");

          previewCanvas.getObjects().forEach(canvasObj => {

            if (!canvasObj.name || !canvasObj.name.startsWith("field_")) return;

            const jsonObj = jsonTextObjects.find(j => j.fieldName === canvasObj.name);

            if (!jsonObj) return;

            /* APPLY POSITION */
            canvasObj.left = jsonObj.position.left.value;
            canvasObj.top = jsonObj.position.top.value;

            /* APPLY SCALE + ROTATION */
            canvasObj.scaleX = jsonObj.transform.scaleX.value;
            canvasObj.scaleY = jsonObj.transform.scaleY.value;
            canvasObj.angle = jsonObj.transform.angle.value;

            /* APPLY SIZE */
            canvasObj.width = jsonObj.size.width.value;

            /* APPLY STYLE */
            canvasObj.fontSize = jsonObj.style.fontSize?.value || canvasObj.fontSize;
            canvasObj.fontWeight = jsonObj.style.fontWeight || canvasObj.fontWeight;
            canvasObj.fontFamily = jsonObj.style.fontFamily || canvasObj.fontFamily;
            canvasObj.fontStyle = jsonObj.style.fontStyle || canvasObj.fontStyle;
            canvasObj.fill = jsonObj.style.color || canvasObj.fill;
            canvasObj.textAlign = jsonObj.style.textAlign || canvasObj.textAlign;
            canvasObj.lineHeight = jsonObj.style.lineHeight || canvasObj.lineHeight;
            canvasObj.underline = jsonObj.style.underline || false;

            canvasObj.setCoords();
          });

          previewCanvas.renderAll();

        }

        /* COPY LABELS (FROM JSON ONLY) */
        if (snapshot.copyLabels?.length) {

          for (const copy of snapshot.copyLabels) {

            /* IMPORTANT: use EMPTY canvas creator */
            const cv = createEmptyCopyCanvas(
              copy.canvasSize.width.value,
              copy.canvasSize.height.value, {
                left: copy.position.left.value,
                top: copy.position.top.value
              }
            );

            for (const obj of copy.objects) {

              const left = obj.position.left.value;
              const top = obj.position.top.value;
              const scaleX = obj.transform.scaleX.value;
              const scaleY = obj.transform.scaleY.value;
              const angle = obj.transform.angle.value;

              /* -------- TEXT -------- */
              if (obj.type === "textbox" && obj.text) {
                const tb = new fabric.Textbox(obj.text, {
                  left,
                  top,
                  width: obj.size.width.value,
                  fontSize: obj.style.fontSize?.value,
                  fontWeight: obj.style.fontWeight,
                  fontFamily: obj.style.fontFamily,
                  fontStyle: obj.style.fontStyle,
                  fill: obj.style.color,
                  textAlign: obj.style.textAlign,
                  lineHeight: obj.style.lineHeight,
                  underline: obj.style.underline
                });

                tb.scaleX = scaleX;
                tb.scaleY = scaleY;
                tb.angle = angle;

                cv.add(tb);
                continue;
              }

              /* -------- QR (FIXED) -------- */
              if (obj.type === "qr" && obj.dataSource?.value) {

                await regenerateQR(obj.dataSource.value, {
                  targetCanvas: cv,
                  left: left,
                  top: top,
                  scaleX: scaleX,
                  scaleY: scaleY,
                  rotation: angle,
                  qrSizeMm: obj.dataSource.sizeMM
                });

                continue;
              }


              /* -------- BARCODE -------- */
              if (obj.type === "barcode" && obj.dataSource?.value) {

                /* set UI inputs so generator uses SAME config */
                $("barcodeValue").value = obj.dataSource.value;
                $("barcodeType").value = obj.dataSource.format;

                /* generate using original engine */
                generateBarcode({
                  targetCanvas: cv,
                  value: obj.dataSource.value,
                  type: obj.dataSource.format,
                  left,
                  top,
                  scaleX,
                  scaleY,
                  rotation: angle
                });


                continue;
              }

              /* -------- IMAGE -------- */
              if (obj.type === "image" && obj.imageSrc) {
                fabric.Image.fromURL(obj.imageSrc, img => {
                  img.set({
                    left,
                    top,
                    scaleX,
                    scaleY,
                    angle
                  });

                  img.original_src = obj.imageSrc;
                  cv.add(img);
                  cv.renderAll();
                });
              }
            }
          }
        }

        console.log("✅ RESTORE PERFECT — EXACT JSON REBUILD");
        showToast("Restore Successfully")

      } catch (err) {
        console.error("RESTORE ERROR:", err);
        showToast("Restore Failed", "error")
      }
    }


    function createEmptyCopyCanvas(userWidth, userHeight, restoredPosition) {

      if (!printPageBox) return null;

      /* ---------------- WRAPPER ---------------- */
      const wrapperDiv = document.createElement('div');

      Object.assign(wrapperDiv.style, {
        position: 'absolute',
        left: (restoredPosition?.left ?? 40) + 'px',
        top: (restoredPosition?.top ?? 40) + 'px',
        cursor: 'grab',
        zIndex: 10,
        overflow: 'visible'
      });

      /* ---------------- CANVAS ---------------- */
      const canvasId = `copyCanvas_${Date.now()}`;

      const canvasEl = document.createElement('canvas');
      canvasEl.id = canvasId;
      canvasEl.width = userWidth;
      canvasEl.height = userHeight;

      wrapperDiv.appendChild(canvasEl);
      printPageBox.appendChild(wrapperDiv);

      const cv = new fabric.Canvas(canvasId, {
        selection: true,
        preserveObjectStacking: true,
        backgroundColor: 'transparent'
      });

      /* ---------------- WHITE BACKGROUND ---------------- */
      const bg = new fabric.Rect({
        left: 0,
        top: 0,
        width: userWidth,
        height: userHeight,
        fill: '#fff',
        selectable: false,
        evented: false,
        name: 'background'
      });
      cv.add(bg);
      bg.sendToBack();

      /* ---------------- BLUE BORDER ---------------- */
      const boundary = new fabric.Rect({
        left: 1,
        top: 1,
        width: userWidth - 3,
        height: userHeight - 3,
        fill: 'transparent',
        stroke: '#00BFFF',
        strokeWidth: 2,
        strokeDashArray: [10, 5],
        selectable: false,
        evented: false,
        excludeFromExport: true,
        name: 'labelBoundary'
      });

      cv.add(boundary);
      boundary.bringToFront();

      /* ---------------- ENABLE DRAG ---------------- */
      makeWrapperDraggableSmart(wrapperDiv, printPageBox, cv);

      /* ---------------- LABEL SELECT LOGIC ---------------- */
      cv.on('mouse:down', function(opt) {

        // Clicked on object → don't select label wrapper
        if (opt.target) {
          if (selectedCanvasWrapper)
            selectedCanvasWrapper.style.outline = '';
          selectedCanvasWrapper = null;
          return;
        }

        // Clicked empty space → select label
        if (selectedCanvasWrapper)
          selectedCanvasWrapper.style.outline = '';

        selectedCanvasWrapper = wrapperDiv;
        wrapperDiv.style.outline = '2px dashed red';
      });

      /* ---------------- REGISTER ---------------- */
      cv.wrapperEl = wrapperDiv;
      window.canvases.push(cv);

      return cv;
    }




    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<      PRINT PAGE SETUP       >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    const printPageBtn = document.getElementById('printPageBtn');
    const printPageModal = document.getElementById('printPageModal');
    const confirmPrintPage = document.getElementById('confirmPrintPage');
    const cancelPrintPage = document.getElementById('cancelPrintPage');
    const printPageWidthInput = document.getElementById('printPageWidth');
    const printPageHeightInput = document.getElementById('printPageHeight');

    /* OPEN MODAL */
    printPageBtn?.addEventListener('click', () => {
      if (!printPageModal) return;

      if (printPageWidthInput) printPageWidthInput.value = '';
      if (printPageHeightInput) printPageHeightInput.value = '';

      printPageModal.style.display = 'flex';
    });

    /* CLOSE MODAL */
    cancelPrintPage?.addEventListener('click', () => {
      if (printPageModal) printPageModal.style.display = 'none';
    });

    /* CREATE PRINT PAGE */
    confirmPrintPage?.addEventListener('click', async () => {

      if (!printPageWidthInput || !printPageHeightInput) {
        showToast("Inputs not found", "error");
        return;
      }

      const widthMM = parseFloat(printPageWidthInput.value);
      const heightMM = parseFloat(printPageHeightInput.value);

      /* VALIDATION */
      if (
        isNaN(widthMM) || isNaN(heightMM) ||
        widthMM <= 0 || heightMM <= 0
      ) {
        showToast("Enter valid dimensions in mm", "warning");
        return;
      }

      const widthPX = Math.round(widthMM * 7.992);
      const heightPX = Math.round(heightMM * 7.992);

      /* REMOVE OLD PAGE */
      if (typeof printPageBox !== "undefined" && printPageBox) {
        printPageBox.remove();
      }

      /* SAFETY: container must exist */
      if (!labelPreviewBox) {
        showToast("Preview container not ready", "error");
        return;
      }

      /* CREATE NEW PAGE */
      printPageBox = document.createElement('div');

      Object.assign(printPageBox.style, {
        width: widthPX + 'px',
        height: heightPX + 'px',
        background: '#fff',
        border: '1px solid #000',
        position: 'absolute',
        top: '80px',
        left: '80px',
        zIndex: '5',
        boxShadow: '0 0 10px rgba(0,0,0,0.25)',
        cursor: 'default',
        pointerEvents: 'auto'
      });

      printPageBox.id = "printPageBox";
      labelPreviewBox.appendChild(printPageBox);

      /* CLOSE MODAL */
      if (printPageModal) {
        printPageModal.style.display = 'none';
      }

      /* SUCCESS */
      showToast("Print page created", "success");

    });



    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<         PREVIEW LABEL            >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    const previewLabelBtn = document.getElementById('previewLabelBtn');
    const sizeModalNew = document.getElementById('sizeModalNew');
    const confirmSizeNew = document.getElementById('confirmSizeNew');
    const cancelSizeNew = document.getElementById('cancelSizeNew');
    const labelWidthNew = document.getElementById('labelWidthNew');
    const labelHeightNew = document.getElementById('labelHeightNew');


    /*  OPEN SIZE MODAL*/
    previewLabelBtn?.addEventListener('click', () => {

      if (!printPageBox) {
        showToast('Create print page first', 'warning');
        return;
      }

      labelWidthNew.value = '';
      labelHeightNew.value = '';
      sizeModalNew.style.display = 'flex';
    });


    /* CLOSE MODAL */
    cancelSizeNew?.addEventListener('click', () => {
      sizeModalNew.style.display = 'none';
    });


    /* CREATE PREVIEW LABEL CANVAS (FINAL CLEAN VERSION)*/
    function createPreviewLabelCanvas(wMM, hMM, restoredPosition = null) {
      if (!printPageBox) {
        console.warn('printPageBox missing');
        return;
      }

      const pxPerMM = 7.992;
      const w = Math.round(wMM * pxPerMM);
      const h = Math.round(hMM * pxPerMM);

      /* REMOVE OLD PREVIEW */
      const oldPreview = document.querySelector('#previewCanvas');
      if (oldPreview) {
        oldPreview.closest('div')?.remove();
      }

      if (window.previewCanvas) {
        try {
          previewCanvas.dispose();
        } catch {}
        previewCanvas = null;
      }

      /* WRAPPER */
      const wrapperDiv = document.createElement('div');

      Object.assign(wrapperDiv.style, {
        position: 'absolute',
        top: (restoredPosition?.top ?? 0) + 'px',
        left: (restoredPosition?.left ?? 20) + 'px',
        cursor: 'grab',
        zIndex: 10
      });

      /* CANVAS */
      const canvasEl = document.createElement('canvas');
      canvasEl.id = 'previewCanvas';
      canvasEl.width = w;
      canvasEl.height = h;

      wrapperDiv.appendChild(canvasEl);
      printPageBox.appendChild(wrapperDiv);

      /* FABRIC INIT */
      window.previewCanvas = new fabric.Canvas(canvasEl, {
        selection: true,
        preserveObjectStacking: true,
        backgroundColor: 'transparent'
      });

      previewCanvas.wrapperEl = wrapperDiv;

      /* WHITE BACKGROUND */
      const bg = new fabric.Rect({
        left: 0,
        top: 0,
        width: w,
        height: h,
        fill: '#fff',
        selectable: false,
        evented: false,
        name: 'background'
      });
      previewCanvas.add(bg);
      bg.sendToBack();

      /* BORDER */
      const border = new fabric.Rect({
        left: 0,
        top: 0,
        width: w,
        height: h,
        fill: 'transparent',
        selectable: false,
        evented: false,
        strokeUniform: true,
        objectCaching: false,
        excludeFromExport: true,
        name: 'labelBorder'
      });
      previewCanvas.add(border);
      border.bringToFront();

      //drag enable 
      makeWrapperDraggableSmart(wrapperDiv, printPageBox, previewCanvas);

      /* SELECT LABEL */
      previewCanvas.on('mouse:down', function(opt) {
        if (opt.target) {
          if (selectedCanvasWrapper)
            selectedCanvasWrapper.style.outline = '';
          selectedCanvasWrapper = null;
          return;
        }

        if (selectedCanvasWrapper)
          selectedCanvasWrapper.style.outline = '';

        selectedCanvasWrapper = wrapperDiv;
        wrapperDiv.style.outline = '2px dashed red';
      });

      // showToast(`Preview created: ${wMM}mm × ${hMM}mm`, "success");
      const cleanW = Math.round(wMM);
      const cleanH = Math.round(hMM);

      showToast(`Preview created: ${cleanW}mm × ${cleanH}mm`, "success");

    }



    /* CONFIRM SIZE */
    confirmSizeNew?.addEventListener('click', () => {

      const wMM = parseFloat(labelWidthNew.value);
      const hMM = parseFloat(labelHeightNew.value);

      if (isNaN(wMM) || isNaN(hMM) || wMM <= 0 || hMM <= 0) {
        showToast('Enter valid label size', 'warning');
        return;
      }

      const printPageWidthMM = (printPageBox?.offsetWidth || 0) / 7.992;
      const printPageHeightMM = (printPageBox?.offsetHeight || 0) / 7.992;

      if (wMM > printPageWidthMM || hMM > printPageHeightMM) {
        showToast('Label exceeds print page size', 'error');
        return;
      }

      sizeModalNew.style.display = 'none';

      createPreviewLabelCanvas(wMM, hMM);

      /* CALL TEXT RENDER ONCE (CONTROLLED) */
      if (typeof renderModalFieldsToCanvas === "function") {
        renderModalFieldsToCanvas();
      }
    });




    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<      SMART DRAG FUNCTION       >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    function makeWrapperDraggableSmart(wrapper, container, fabricCanvas) {
      let isDragging = false;
      let startX, startY;

      wrapper.addEventListener('mousedown', (e) => {

        const target = fabricCanvas.findTarget(e);

        /* Allow drag ONLY if clicking on empty space or background/border */
        if (target && target.name !== 'background' && target.name !== 'labelBorder') {
          return;
        }

        e.preventDefault();
        isDragging = true;

        startX = e.clientX - wrapper.offsetLeft;
        startY = e.clientY - wrapper.offsetTop;

        wrapper.style.cursor = 'grabbing';
      });

      window.addEventListener('mousemove', (e) => {
        if (!isDragging) return;

        let x = e.clientX - startX;
        let y = e.clientY - startY;

        /* Keep inside print page */
        x = Math.max(0, Math.min(container.clientWidth - wrapper.offsetWidth, x));
        y = Math.max(0, Math.min(container.clientHeight - wrapper.offsetHeight, y));

        wrapper.style.left = x + 'px';
        wrapper.style.top = y + 'px';

        showElementDistances(wrapper);
      });

      window.addEventListener('mouseup', () => {
        if (isDragging) {
          isDragging = false;
          wrapper.style.cursor = 'grab';
          clearSpacingGuides();
        }
      });
    }

    function setPrintPageBox(el) {
      printPageBox = el;
    }
    // Deselect on outer click
    document.addEventListener('click', (e) => {
      if (selectedCanvasWrapper && !selectedCanvasWrapper.contains(e.target)) {
        selectedCanvasWrapper.style.outline = '';
        selectedCanvasWrapper = null;
      }
    });



    // <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<  COPY LABEL SCRIPT >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    const copyLabelBtn = document.getElementById('copyLabelBtn');
    const copyLabelModal = document.getElementById('copyLabelModal');
    const confirmCopyLabel = document.getElementById('confirmCopyLabel');
    const cancelCopyLabel = document.getElementById('cancelCopyLabel');
    const copyLabelWidth = document.getElementById('copyLabelWidth');
    const copyLabelHeight = document.getElementById('copyLabelHeight');

    copyLabelBtn.addEventListener('click', async () => {
      if (!previewCanvas) {
        return;
      }

      if (!selectedNodeId) {
        try {
          const res = await fetch("<?= site_url('items/getFields') ?>?modelname=" + encodeURIComponent(currentModelName));
          const data = await res.json();
          const forms = data.fields.filter(f => f.modelname === currentModelName);

          if (forms.length > 0 && forms[0].qr_node_id) {
            selectedNodeId = forms[0].qr_node_id;

            const nodeDropdown = document.getElementById("nodeDropdown");
            if (nodeDropdown) nodeDropdown.value = selectedNodeId;
            const nodeInput = document.getElementById("Nodeinput");
            if (nodeInput) nodeInput.value = selectedNodeId;

            const qrSizeInput = document.getElementById("qrSizeInput");
            if (qrSizeInput && forms[0].qr_size_mm) qrSizeInput.value = forms[0].qr_size_mm;

            const model = currentModelName;
            const dom = document.getElementById("domInput")?.value || "";
            let qrContent = `EF/${model}/${dom}/${selectedNodeId}`;

            const fieldRows = document.querySelectorAll("#modalFieldsContainer .form-group");
            fieldRows.forEach((row) => {
              const keywordCb = row.querySelector(".qr-keyword-checkbox");
              const valueCb = row.querySelector(".qr-include-checkbox");
              const fieldName = row.querySelector(".modal-field-name")?.value || "";
              const fieldValue = row.querySelector(".modal-field-value")?.value || "";

              let fieldContent = "";
              if (keywordCb?.checked && fieldName) fieldContent += fieldName;
              if (valueCb?.checked && fieldValue) fieldContent += (fieldContent ? ":" : "") + fieldValue;
              if (fieldContent) qrContent += `/${fieldContent}`;
            });

            window.currentQRData = {
              NodeID: selectedNodeId,
              QRSizeMM: forms[0].qr_size_mm || 12,
              Model: model,
              DOM: dom
            };

          } else {
            alert("⚠️ Please select a Node ID / QR code in the original preview canvas first!");
            return;
          }
        } catch (err) {
          console.error("Failed to fetch saved Node ID:", err);
          alert("⚠️ Could not fetch Node ID from backend!");
          return;
        }
      }

      copyLabelWidth.value = '';
      copyLabelHeight.value = '';
      copyLabelModal.style.display = 'flex';
    });

    cancelCopyLabel.addEventListener('click', () => {
      copyLabelModal.style.display = 'none';
    });

    confirmCopyLabel.addEventListener('click', () => {
      const wMM = parseFloat(copyLabelWidth.value);
      const hMM = parseFloat(copyLabelHeight.value);

      if (isNaN(wMM) || isNaN(hMM) || wMM <= 0 || hMM <= 0) {
        alert('Please enter valid label copy dimensions in mm');
        return;
      }

      const printPageWidthMM = (printPageBox?.offsetWidth || 0) / 7.992;
      const printPageHeightMM = (printPageBox?.offsetHeight || 0) / 7.992;

      if (wMM > printPageWidthMM || hMM > printPageHeightMM) {
        alert(`❌ Copy label size exceeds Print Page Box! Max allowed: ${printPageWidthMM.toFixed(2)}mm × ${printPageHeightMM.toFixed(2)}mm`);
        return;
      }

      const pxPerMM = 7.992;
      const w = Math.round(wMM * pxPerMM);
      const h = Math.round(hMM * pxPerMM);

      copyLabelModal.style.display = 'none';
      createCanvasCopy(w, h);
      saveModalFields();
      markDone("chk-copy");
    });

    document.getElementById('nodeDropdown').addEventListener('change', function() {
      selectedNodeId = this.value;
    });



    function createCanvasCopy(userWidth, userHeight, restoredPosition = null) {
      if (!previewCanvas || !printPageBox) {
        console.error("❌ previewCanvas not ready!");
        return null;
      }

      /* ---------------- WRAPPER ---------------- */
      const wrapperDiv = document.createElement('div');

      Object.assign(wrapperDiv.style, {
        position: 'absolute',
        left: restoredPosition?.left !== undefined ? restoredPosition.left + 'px' : '40px',
        top: restoredPosition?.top !== undefined ? restoredPosition.top + 'px' : '40px',
        cursor: 'grab',
        zIndex: 10,
        overflow: 'visible'
      });

      /* ---------------- CANVAS ---------------- */
      const newCanvasId = `previewCanvasCopy_${Date.now()}`;

      const canvasEl = document.createElement('canvas');
      canvasEl.id = newCanvasId;
      canvasEl.width = userWidth;
      canvasEl.height = userHeight;

      wrapperDiv.appendChild(canvasEl);
      printPageBox.appendChild(wrapperDiv);

      const newFabricCanvas = new fabric.Canvas(newCanvasId, {
        selection: true,
        preserveObjectStacking: true,
        backgroundColor: 'transparent'
      });

      /* ---------------- CLONE PREVIEW WITH METADATA ---------------- */
      const json = previewCanvas.toJSON([
        'name',
        'qr_value',
        'qr_size_mm',
        'barcode_value',
        'barcode_format',
        'dataSource',
        'imageSrc'
      ]);

      newFabricCanvas.loadFromJSON(json, () => {

        /* REMOVE PREVIEW BOUNDARY */
        newFabricCanvas.getObjects().forEach(o => {
          if (o.name === 'labelBoundary') {
            newFabricCanvas.remove(o);
          }
        });

        /* LOCK BACKGROUND + BORDER */
        newFabricCanvas.getObjects().forEach(o => {
          if (['background', 'labelBorder'].includes(o.name)) {
            o.selectable = false;
            o.evented = false;
            o.excludeFromExport = true;
          }
        });

        /* ADD DYNAMIC COPY BORDER */
        const boundary = new fabric.Rect({
          left: 1,
          top: 1,
          width: newFabricCanvas.getWidth() - 3,
          height: newFabricCanvas.getHeight() - 3,
          fill: 'transparent',
          stroke: '#00BFFF',
          strokeWidth: 2,
          strokeDashArray: [10, 5],
          selectable: false,
          evented: false,
          excludeFromExport: true,
          name: 'labelBoundary'
        });

        newFabricCanvas.add(boundary);
        boundary.bringToFront();

        newFabricCanvas.renderAll();
      });

      /* ---------------- DRAG ---------------- */
      makeWrapperDraggableSmart(wrapperDiv, printPageBox, newFabricCanvas);

      /* ---------------- SELECT LABEL ---------------- */
      newFabricCanvas.on('mouse:down', function(opt) {

        if (opt.target) {
          if (selectedCanvasWrapper)
            selectedCanvasWrapper.style.outline = '';
          selectedCanvasWrapper = null;
          return;
        }

        if (selectedCanvasWrapper)
          selectedCanvasWrapper.style.outline = '';

        selectedCanvasWrapper = wrapperDiv;
        wrapperDiv.style.outline = '2px dashed red';
      });

      /* ---------------- REGISTER CANVAS ---------------- */
      newFabricCanvas.wrapperEl = wrapperDiv;
      window.canvases.push(newFabricCanvas);

      if (!restoredPosition)
        saveCanvasPositionToDB(wrapperDiv, false);

      if (typeof snapshot === "function")
        snapshot();

      console.log("✅ Copy label created (metadata preserved)");

      return newFabricCanvas;
    }




    // <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<   QR info modal     >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>


    // --- Show QR Data button ---
    document.getElementById("showQRDataBtn").addEventListener("click", () => {
      if (!window.currentQRData || Object.keys(window.currentQRData).length === 0) {
        alert("No QR data available!");
        return;
      }

      let html = "<ul style='padding-left:20px;'>";
      for (let key in window.currentQRData) {
        let value = window.currentQRData[key];

        if (key.toLowerCase() === "dom" && (!value || value.trim() === "")) {
          const today = new Date();
          const day = String(today.getDate()).padStart(2, "0");
          const month = String(today.getMonth() + 1).padStart(2, "0");
          const year = today.getFullYear();
          value = `${day}-${month}-${year}`;
        }

        html += `<li><strong>${key}:</strong> ${value ?? ""}</li>`;
      }
      html += "</ul>";

      document.getElementById("qrDataContent").innerHTML = html;
      document.getElementById("qrDataModal").style.display = "block";
      document.getElementById("modalOverlay").style.display = "block";
    });

    document.getElementById("closeQRDataModal").addEventListener("click", () => {
      document.getElementById("qrDataModal").style.display = "none";
      document.getElementById("modalOverlay").style.display = "none";
    });

    document.getElementById("modalOverlay").addEventListener("click", () => {
      document.getElementById("qrDataModal").style.display = "none";
      document.getElementById("modalOverlay").style.display = "none";
    });

    function refreshModalFields() {
      modalFieldsContainer.innerHTML = '';
      fetchStickerForm();
    }

    // <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<   NodeID fetch , QR , BARCODE  >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    const $ = (id) => document.getElementById(id);

    async function fetchNodeIds(modelname) {
      try {
        let response = await fetch(`/index.php/items/getNodeId?modelname=${encodeURIComponent(modelname)}`);
        let data = await response.json();
        console.log("Node IDs fetched:", data);

        let dropdown = document.getElementById("nodeDropdown");

        if (dropdown.options.length > 1) return;

        dropdown.innerHTML = '<option value="">--Select Node ID--</option>';

        if (data.status === "success" && data.node_ids.length > 0) {
          data.node_ids.forEach(id => {
            let opt = document.createElement("option");
            opt.value = id;
            opt.textContent = id;
            dropdown.appendChild(opt);
          });
        } else {
          console.warn("No Node IDs found for this model!");
        }
      } catch (err) {
        console.error("Error fetching Node IDs:", err);
      }
    }

    document.addEventListener("DOMContentLoaded", function() {
      fetchNodeIds("<?= $modelname ?>");
    });

    document.getElementById("nodeDropdown").addEventListener("change", function() {
      document.getElementById("Nodeinput").value = this.value;
    });

    function toggleBarcodeInputs() {
      const includeBarcode = document.getElementById('includeBarcode');
      const barcodeType = document.getElementById('barcodeType');
      const barcodeTypeLabel = document.querySelector('label[for="barcodeType"]');
      const barcodeValue = document.getElementById('barcodeValue');
      const barcodeValueContainer = barcodeValue.parentElement;
      const barcodeValueLabel = document.querySelector('label[for="barcodeValue"]');

      if (!barcodeType || !barcodeTypeLabel || !barcodeValue || !barcodeValueContainer || !barcodeValueLabel) return;

      if (includeBarcode.value === 'yes') {
        barcodeType.style.display = 'inline-block';
        barcodeTypeLabel.style.display = 'inline-block';
        barcodeValueContainer.style.display = 'flex';
        barcodeValueLabel.style.display = 'inline-block';
      } else {
        barcodeType.style.display = 'none';
        barcodeTypeLabel.style.display = 'none';
        barcodeValueContainer.style.display = 'none';
        barcodeValueLabel.style.display = 'none';
      }
    }

    document.getElementById('includeBarcode').addEventListener('change', toggleBarcodeInputs);
    toggleBarcodeInputs();

    function makeQRDataURL(value, size = 100, color = '#111111') {
      const qr = new QRious({
        value,
        size,
        foreground: color
      });
      return qr.toDataURL();
    }



    function addOrReplaceImage(canvasInstance, dataURL, props, nameKey = 'qrCode') {
      const existing = canvasInstance.getObjects().find(o => o.name === nameKey);
      if (existing) canvasInstance.remove(existing);

      fabric.Image.fromURL(dataURL, img => {
        img.set({
          ...props,
          selectable: !isLocked,
          evented: !isLocked,
          hasControls: !isLocked,
          name: nameKey
        });
        canvasInstance.add(img);
        canvasInstance.renderAll();
      });
    }

    function splitTextIntoLines(text, maxLength) {
      const words = (text || '').split(' ');
      const lines = [];
      let current = words[0] || '';
      for (let i = 1; i < words.length; i++) {
        if ((current + ' ' + words[i]).length <= maxLength) current += ' ' + words[i];
        else {
          lines.push(current);
          current = words[i];
        }
      }
      if (current) lines.push(current);
      return lines;
    }


    let scaleFactor = 1;

    function calibrateScreenMm() {
      const refMm = 100;
      const div = document.createElement("div");
      div.style.width = refMm + "mm";
      div.style.position = "absolute";
      div.style.visibility = "hidden";
      document.body.appendChild(div);

      const cssPixels = div.offsetWidth;
      document.body.removeChild(div);

      const measuredMm = 50;
      scaleFactor = refMm / measuredMm;
    }


    function getQrSizeMm() {
      const qrSizeInput = document.getElementById("qrSizeInput");
      return qrSizeInput ? parseFloat(qrSizeInput.value) || 12 : 12;
    }

    function mmToPx(mm) {
      const div = document.createElement("div");
      div.style.width = "10mm";
      div.style.position = "absolute";
      div.style.visibility = "hidden";
      document.body.appendChild(div);

      const pxPerCssMm = div.offsetWidth / 10;
      document.body.removeChild(div);

      return Math.round(mm * pxPerCssMm * scaleFactor);
    }

    document.addEventListener("DOMContentLoaded", calibrateScreenMm);




    function regenerateQR(qrContent, opts = {}) {
      return new Promise((resolve) => {

        const targetCanvas = opts.targetCanvas || previewCanvas;
        if (!targetCanvas || !qrContent) return resolve();

        const qrSizeMm = opts.qrSizeMm || getQrSizeMm();
        const qrSizePx = mmToPx(qrSizeMm); // FINAL REAL SIZE

        /* REMOVE OLD QR FROM THIS CANVAS ONLY */
        const old = targetCanvas.getObjects().find(o => o.name === 'qrCode');

        let prevLeft = 20;
        let prevTop = 20;
        let prevScaleX = 1;
        let prevScaleY = 1;
        let prevAngle = 0;

        if (old) {
          prevLeft = old.left;
          prevTop = old.top;
          prevScaleX = old.scaleX;
          prevScaleY = old.scaleY;
          prevAngle = old.angle;
          targetCanvas.remove(old);
        }

        /* CREATE QR AT EXACT FINAL SIZE (NO MULTIPLIER) */
        const qr = new QRious({
          value: qrContent,
          size: qrSizePx,
          foreground: '#000'
        });

        const qrURL = qr.toDataURL();

        fabric.Image.fromURL(qrURL, img => {

          img.set({
            originX: 'center',
            originY: 'center'
          });

          /* EF CENTER TEXT */
          const efFont = Math.max(4, Math.round(qrSizePx * 0.12));
          const efText = new fabric.Text('EF', {
            fontSize: efFont,
            fontWeight: 'bold',
            fill: '#000',
            originX: 'center',
            originY: 'center'
          });

          const efBg = new fabric.Rect({
            width: efText.width + 4,
            height: efText.height + 2,
            fill: '#fff',
            originX: 'center',
            originY: 'center',
            rx: 1,
            ry: 1
          });

          const underFont = Math.max(4, Math.round(qrSizePx * 0.10));
          const underText = new fabric.Text('DOWNLOAD', {
            fontSize: underFont,
            fill: '#000',
            fontFamily: 'Verdana',
            fontWeight: 'bold',
            originX: 'center',
            originY: 'top',
            top: (qrSizePx / 2) + (underFont * 0.6)
          });

          const qrGroup = new fabric.Group([img, efBg, efText, underText], {
            originX: 'left',
            originY: 'top',
            left: opts.left ?? prevLeft,
            top: opts.top ?? prevTop,
            scaleX: opts.scaleX ?? prevScaleX,
            scaleY: opts.scaleY ?? prevScaleY,
            angle: opts.rotation ?? prevAngle,
            selectable: !isLocked,
            evented: !isLocked,
            name: 'qrCode'
          });

          /* STORE SNAPSHOT DATA */
          qrGroup.qr_value = qrContent;
          qrGroup.qr_size_mm = qrSizeMm;

          targetCanvas.add(qrGroup);
          targetCanvas.renderAll();

          resolve();
        });
      });
    }



    window.currentQRData = {};

    function handleNodeOrBarcodeChange() {
      const nodeDropdown = document.getElementById("nodeDropdown");
      const nodeInput = document.getElementById("Nodeinput");
      const nodeId = nodeDropdown?.value || '';
      if (!nodeId) return;

      if (nodeInput) nodeInput.value = nodeId;

      const model = document.getElementById("modelInput")?.value || "";
      const dom = document.getElementById("domInput")?.value || "";

      let qrContent = `EF/${model}/${dom}/${nodeId}`;

      const fieldRows = document.querySelectorAll("#modalFieldsContainer .form-group");
      fieldRows.forEach((row, idx) => {
        const keywordCb = row.querySelector(".qr-keyword-checkbox");
        const valueCb = row.querySelector(".qr-include-checkbox");
        const fieldName = row.querySelector(".modal-field-name")?.value || "";
        const fieldValue = row.querySelector(".modal-field-value")?.value || "";

        let fieldContent = "";
        if (keywordCb?.checked && fieldName) fieldContent += fieldName;
        if (valueCb?.checked && fieldValue) fieldContent += (fieldContent ? ":" : "") + fieldValue;
        if (fieldContent) qrContent += `/${fieldContent}`;
      });

      window.currentQRData = {
        NodeID: nodeId,
        Model: model,
        DOM: dom
      };

      regenerateQR(qrContent);

      const qrSizeInput = document.getElementById("qrSizeInput");
      const qrSizeMm = qrSizeInput?.value || 12;

      console.log("QR rendered only — not saving to DB");

    }

    document.addEventListener("DOMContentLoaded", function() {
      const qrSizeInput = document.getElementById("qrSizeInput");
      if (!qrSizeInput) return;

      qrSizeInput.addEventListener("change", function() {
        const nodeDropdown = document.getElementById("nodeDropdown");
        const nodeId = nodeDropdown?.value?.trim();
        if (!nodeId) return;

        const model = document.getElementById("modelInput")?.value || "";
        const dom = document.getElementById("domInput")?.value || "";

        let qrContent = `EF/${model}/${dom}/${nodeId}`;

        const fieldRows = document.querySelectorAll("#modalFieldsContainer .form-group");
        fieldRows.forEach((row, idx) => {
          const keywordCb = row.querySelector(".qr-keyword-checkbox");
          const valueCb = row.querySelector(".qr-include-checkbox");
          const fieldName = row.querySelector(".modal-field-name")?.value || "";
          const fieldValue = row.querySelector(".modal-field-value")?.value || "";

          let fieldContent = "";
          if (keywordCb?.checked && fieldName) fieldContent += fieldName;
          if (valueCb?.checked && fieldValue) fieldContent += (fieldContent ? ":" : "") + fieldValue;
          if (fieldContent) qrContent += `/${fieldContent}`;
        });

        window.currentQRData = {
          NodeID: nodeId,
          Model: model,
          DOM: dom
        };

        regenerateQR(qrContent);

        const qrSizeMm = qrSizeInput.value || 12;

        console.log("QR size updated — not saving to DB");

      });
    });

    function validateBarcode(value, type) {
      const onlyNumbers = /^[0-9]+$/;
      const code39Chars = /^[0-9A-Z\-\.\ \$\/\+\%]+$/;

      switch (type) {
        case 'code128':
          return value ? true : "Code128 requires a value (any ASCII).";
        case 'code39':
          return code39Chars.test(value) ? true : "Code39 allows only A–Z, 0–9, and - . $ / + % SPACE.";
        case 'ean13':
          if (!onlyNumbers.test(value)) return "EAN13 must be numeric only.";
          if (value.length !== 12) return "EAN13 requires exactly 12 digits (13th is checksum).";
          return true;
        case 'upc':
          if (!onlyNumbers.test(value)) return "UPC-A must be numeric only.";
          if (value.length !== 11) return "UPC-A requires exactly 11 digits (12th is checksum).";
          return true;
        case 'itf':
          if (!onlyNumbers.test(value)) return "ITF requires numeric only.";
          if (value.length % 2 !== 0) return "ITF requires an even number of digits.";
          return true;
        case 'gs1databar':
          if (!onlyNumbers.test(value)) return "GS1 DataBar requires numeric only.";
          if (value.length !== 14) return "GS1 DataBar requires exactly 14 digits (GTIN).";
          return true;
        default:
          return "Please select a barcode type.";
      }
    }

    function getBarcodeSizeConfig() {
      const size = $("barcodeSize")?.value || "medium";

      switch (size) {
        case "small":
          return {
            scale: 2, width: 1, height: 40
          };
        case "large":
          return {
            scale: 4, width: 3, height: 80
          };
        case "xlarge":
          return {
            scale: 5, width: 4, height: 100
          };
        default: // medium
          return {
            scale: 3, width: 2, height: 60
          };
      }
    }
    const typeSelect = $("barcodeType");

    typeSelect.addEventListener("change", function() {
      if (this.value) {
        this.classList.add("valid");
      } else {
        this.classList.remove("valid");
      }
    });




    function generateBarcode(opts = {}) {

      const targetCanvas = opts.targetCanvas || previewCanvas;

      const value = opts.value ?? $("barcodeValue").value.trim();
      const type = opts.type ?? $("barcodeType").value;

      // if (!targetCanvas || !type || !value) return;
      if (!targetCanvas) return;

      if (!type) {
        showToast("Please select a barcode type", "warning");
        return;
      }

      if (!value) {
        showToast("Please enter barcode value", "warning");
        return;
      }

      const size = $("barcodeSize")?.value;
      if (!size) {
        showToast("Please select barcode size", "warning");
        return;
      }


      const validation = validateBarcode(value, type);
      if (validation !== true) {
        // alert("⚠ " + validation);
        showToast(validation, "warning");
        return;
      }

      const sizeConfig = getBarcodeSizeConfig();

      try {
        const hiddenCanvas = document.createElement("canvas");

        /* BUILD BARCODE IMAGE */
        if (type === 'gs1databar') {
          BwipJS.toCanvas(hiddenCanvas, {
            bcid: 'databaromni',
            text: value,
            scale: sizeConfig.scale,
            height: sizeConfig.height / 10,
            includetext: true,
            barcolor: '999999',
            backgroundcolor: 'FFFFFF',
            textxalign: 'center'
          });
        } else {
          JsBarcode(hiddenCanvas, value, {
            format: type.toUpperCase(),
            width: sizeConfig.width,
            height: sizeConfig.height,
            displayValue: false,
            lineColor: "#000"
          });
        }

        const dataURL = hiddenCanvas.toDataURL("image/png");

        /* REMOVE OLD BARCODE FROM SAME CANVAS */
        const old = targetCanvas.getObjects().find(o => o.name === 'barCode');

        let prevLeft = 100;
        let prevTop = 230;
        let prevScaleX = 0.5;
        let prevScaleY = 0.3;
        let prevAngle = 0;

        if (old) {
          prevLeft = old.left;
          prevTop = old.top;
          prevScaleX = old.scaleX;
          prevScaleY = old.scaleY;
          prevAngle = old.angle;
          targetCanvas.remove(old);
        }

        /* ADD IMAGE TO TARGET CANVAS */
        fabric.Image.fromURL(dataURL, img => {

          img.set({
            left: opts.left ?? prevLeft,
            top: opts.top ?? prevTop,
            scaleX: opts.scaleX ?? prevScaleX,
            scaleY: opts.scaleY ?? prevScaleY,
            angle: opts.rotation ?? prevAngle,
            selectable: !isLocked,
            evented: !isLocked,
            name: 'barCode'
          });

          /* SAVE METADATA FOR SNAPSHOT */
          img.barcode_value = value;
          img.barcode_format = type;
          img.barcode_size = sizeConfig;

          targetCanvas.add(img);
          targetCanvas.renderAll();
        });

      } catch (err) {
        // alert("⚠ Error generating " + type + " barcode!\n\n" + err.message);
        showToast("Error generating " + type + " barcode!\n\n" + err.message, "error");

      }
    }



    // $("barcodeType").addEventListener('change', generateBarcode);
    // $("barcodeValue").addEventListener('blur', generateBarcode);
    // $("barcodeSize")?.addEventListener("change", generateBarcode);

    function toggleLockAll() {
      isLocked = !isLocked;
      canvases.slice(1).forEach(cv => {
        cv.getObjects().forEach(o => {
          if (o.name !== 'background') {
            o.selectable = !isLocked;
            o.evented = !isLocked;
          }
        });
        cv.renderAll();
      });

      const lockBtn = document.querySelector('.lock-btn');
      if (lockBtn) lockBtn.textContent = isLocked ? 'Unlock All' : 'Lock All';
    }

    document.addEventListener("DOMContentLoaded", function() {
      $("nodeDropdown").addEventListener("change", handleNodeOrBarcodeChange);
    });



    // --- DELETE PRINT PAGE FUNCTION ---
    function deletePrintPage() {
      if (!confirm("Are you sure you want to delete the print page?")) return;

      const boxToRemove = document.getElementById("printPageBox");
      if (boxToRemove) {
        boxToRemove.remove();
        console.log("Print page deleted.");
      } else {
        alert("No print page found.");
        return;
      }

      resetDone("chk-create");
      resetDone("chk-preview");
      resetDone("chk-copy");
      resetDone("chk-print");

      alert("✅ Reset successful.");
    }


    document.addEventListener("DOMContentLoaded", () => {
      const toggleBtn = document.getElementById("toggleKeywordsBtn");
      const addBtn = document.getElementById("addKeywordBtn");

      if (!toggleBtn || !addBtn) return;

      toggleBtn.addEventListener("click", () => {
        keywordsEnabled = !keywordsEnabled;
        toggleBtn.textContent = keywordsEnabled ? "Close Keywords" : "Enable Keywords";
        addBtn.style.display = keywordsEnabled ? "inline-block" : "none";

        document.querySelectorAll(".keyword-field button").forEach(btn => {
          btn.style.display = keywordsEnabled ? "inline-block" : "none";
        });
      });

      addBtn.addEventListener("click", () => {
        if (keywordCount >= maxKeywords) {
          alert("⚠ Maximum 10 keywords!");
          return;
        }
        addKeywordField();
      });

      document.querySelectorAll(".keyword-field button").forEach(btn => {
        btn.style.display = "none";
      });
    });

    document.addEventListener("DOMContentLoaded", () => {
      const customFormBtn = document.getElementById("customFormBtn");
      const addKeywordBtn = document.getElementById("addKeywordBtn");

      addKeywordBtn.style.display = "none";

      document.querySelectorAll(".keyword-field button").forEach(btn => {
        btn.style.display = "none";
      });

      customFormBtn.addEventListener("click", () => {
        keywordsEnabled = !keywordsEnabled;

        addKeywordBtn.style.display = keywordsEnabled ? "inline-block" : "none";

        document.querySelectorAll(".keyword-field button").forEach(btn => {
          btn.style.display = keywordsEnabled ? "inline-block" : "none";
        });
      });

      addKeywordBtn.addEventListener("click", () => {
        if (keywordCount >= maxKeywords) {
          alert("⚠ Maximum 10 keywords!");
          return;
        }
        addKeywordField();
      });
    });

    function deleteField(btn) {
      btn.parentElement.remove();
    }

    document.querySelectorAll(".delete-btn").forEach(btn => {
      btn.style.display = "none";
    });

    document.getElementById("customFormBtn").addEventListener("click", function() {
      document.querySelectorAll(".delete-btn").forEach(btn => {
        btn.style.display = (btn.style.display === "none") ? "inline-block" : "none";
      });
    });

    function cmToPx(cm) {
      const PX_PER_CM = 192 / 2.54;
      return Math.round(Number(cm) * PX_PER_CM);
    }

    function ensureBasePropsForCanvas(cv) {
      if (!cv) return;
      cv.getObjects().forEach(obj => {
        if (obj._baseSet) return;
        obj._baseScaleX = (obj.scaleX == null ? 1 : obj.scaleX);
        obj._baseScaleY = (obj.scaleY == null ? 1 : obj.scaleY);
        obj._baseLeft = (obj.left == null ? 0 : obj.left);
        obj._baseTop = (obj.top == null ? 0 : obj.top);
        if (obj.width != null) obj._baseWidth = obj.width;
        if (obj.height != null) obj._baseHeight = obj.height;
        obj._baseSet = true;
      });
    }

    document.addEventListener("DOMContentLoaded", function() {
      const nodeDropdown = document.getElementById("nodeDropdown");
      const nodeInput = document.getElementById("Nodeinput");
      if (nodeDropdown && nodeInput) {
        nodeDropdown.addEventListener("change", function() {
          nodeInput.value = this.value || '';
        });
      } else {
        console.warn("nodeDropdown or Nodeinput not present at DOMContentLoaded.");
      }

      try {
        resizeAllLabels();
      } catch (e) {}
    });


    // <<<<<<<<<<<<<<<<<<<    check box update status function        >>>>>>>>>>>>>>>>>>>>>

    function updateProgress(stepId) {
      const statusEl = document.getElementById('tick-step' + stepId);
      if (statusEl) {
        statusEl.style.visibility = 'visible';
        statusEl.innerHTML = "✅";
        statusEl.style.color = "green";
      }
    }


    function markDone(id) {
      const box = document.getElementById(id);
      if (!box) return;

      box.classList.add("active");
      box.textContent = "✔";
    }

    function resetDone(id) {
      const box = document.getElementById(id);
      if (!box) return;

      box.classList.remove("active");
      box.textContent = "";
    }




    // <<<<<<<< check screen size and  block webpage view for small screens >>>>>>>>>>>>>

    function checkScreenSize() {
      const blocker = document.getElementById('screenBlocker');

      if (window.innerWidth < 678) {
        blocker.style.display = 'flex';
        document.body.classList.add('screen-blocked');
      } else {
        blocker.style.display = 'none';
        document.body.classList.remove('screen-blocked');
      }
    }

    // Initial check
    checkScreenSize();

    // Re-check on resize / orientation change
    window.addEventListener('resize', checkScreenSize);
  </script>



  <!-- <<<<<<<<<<<<<<   undo , redo , delete >>>>>>>>>>>> -->
  <script>
    (function() {

      let undoStack = [];
      let redoStack = [];
      let isRestoring = false;

      function getCanvases() {
        const arr = [];
        if (window.previewCanvas) arr.push(window.previewCanvas);
        if (Array.isArray(window.canvases)) arr.push(...window.canvases);
        return arr.filter(Boolean);
      }

      function isProtected(o) {
        return ['background', 'border', 'labelBorder', 'labelBoundary'].includes(o.name);
      }

      function push(action) {
        if (isRestoring) return;
        undoStack.push(action);
        if (undoStack.length > 120) undoStack.shift();
        redoStack = [];
      }

      /* REGISTER CANVAS EVENTS */

      function registerCanvas(cv) {
        if (!cv || cv.__historyBound) return;
        cv.__historyBound = true;

        cv.on("object:modified", e => {
          const o = e.target;
          if (!o || isProtected(o)) return;

          push({
            type: "modify",
            canvas: cv,
            obj: o,
            prev: e.transform?.original || {},
            next: {
              left: o.left,
              top: o.top,
              scaleX: o.scaleX,
              scaleY: o.scaleY,
              angle: o.angle
            }
          });
        });

        cv.on("object:removed", e => {
          const o = e.target;
          if (!o || isProtected(o)) return;
          push({
            type: "delete",
            canvas: cv,
            obj: o
          });
        });

        cv.on("object:added", e => {
          if (isRestoring) return;
          const o = e.target;
          if (!o || isProtected(o)) return;
          push({
            type: "add",
            canvas: cv,
            obj: o
          });
        });
      }

      setInterval(() => {
        getCanvases().forEach(registerCanvas);
      }, 300);

      /* UNDO */

      async function undo() {
        const a = undoStack.pop();
        if (!a) return;
        redoStack.push(a);
        isRestoring = true;

        if (a.type === "modify") {
          Object.assign(a.obj, a.prev);
          a.obj.setCoords();
          a.canvas.renderAll();
        }

        if (a.type === "add") {
          a.canvas.remove(a.obj);
          a.canvas.renderAll();
        }

        if (a.type === "delete") {
          a.obj.selectable = true;
          a.obj.evented = true;
          a.obj.hasControls = true;
          a.canvas.add(a.obj);
          a.canvas.setActiveObject(a.obj);

          /* 🔧 FIX: sync wrapper selection after undo */
          if (window.selectedCanvasWrapper)
            window.selectedCanvasWrapper.style.outline = '';

          if (a.canvas.wrapperEl) {
            window.selectedCanvasWrapper = a.canvas.wrapperEl;
            window.selectedCanvasWrapper.style.outline = '2px dashed red';
          }

          a.canvas.renderAll();
        }

        if (a.type === "style") {
          a.obj.set(a.prev);
          a.canvas.renderAll();
        }

        if (a.type === "deleteCanvas") {
          printPageBox.appendChild(a.wrapper);
          window.canvases.push(a.canvas);

          a.canvas.wrapperEl = a.wrapper;
          makeWrapperDraggableSmart(a.wrapper, printPageBox, a.canvas);

          a.canvas.getObjects().forEach(o => {
            if (!isProtected(o)) {
              o.selectable = true;
              o.evented = true;
              o.hasControls = true;
            }
          });

          registerCanvas(a.canvas);

          /* 🔧 FIX: select restored wrapper correctly */
          if (window.selectedCanvasWrapper)
            window.selectedCanvasWrapper.style.outline = '';

          window.selectedCanvasWrapper = a.wrapper;
          a.wrapper.style.outline = '2px dashed red';

          a.canvas.renderAll();
        }

        isRestoring = false;
      }

      /* REDO */

      async function redo() {
        const a = redoStack.pop();
        if (!a) return;
        undoStack.push(a);
        isRestoring = true;

        if (a.type === "modify") {
          Object.assign(a.obj, a.next);
          a.obj.setCoords();
          a.canvas.renderAll();
        }

        if (a.type === "add") {
          a.canvas.add(a.obj);
          a.canvas.renderAll();
        }

        if (a.type === "delete") {
          a.canvas.remove(a.obj);
          a.canvas.renderAll();
        }

        if (a.type === "style") {
          a.obj.set(a.next);
          a.canvas.renderAll();
        }

        if (a.type === "deleteCanvas") {
          a.wrapper.remove();
          window.canvases = window.canvases.filter(c => c !== a.canvas);
        }

        isRestoring = false;
      }

      /* DELETE */

      function deleteSelected() {

        if (selectedCanvasWrapper) {
          const cv = (window.canvases || []).find(c => c.wrapperEl === selectedCanvasWrapper);
          if (!cv) return;

          push({
            type: "deleteCanvas",
            wrapper: selectedCanvasWrapper,
            canvas: cv
          });

          selectedCanvasWrapper.remove();
          window.canvases = window.canvases.filter(c => c !== cv);
          selectedCanvasWrapper = null;
          return;
        }

        getCanvases().forEach(cv => {
          cv.getActiveObjects().forEach(o => {
            if (!isProtected(o)) cv.remove(o);
          });
          cv.discardActiveObject();
          cv.renderAll();
        });
      }

      /* STYLE HISTORY */

      function applyStyle(cb) {
        getCanvases().forEach(cv => {
          cv.getActiveObjects().forEach(o => {
            if (o.type === "textbox" || o.type === "text") {
              const prev = {
                fill: o.fill,
                fontSize: o.fontSize,
                fontFamily: o.fontFamily,
                fontWeight: o.fontWeight,
                fontStyle: o.fontStyle,
                underline: o.underline
              };

              cb(o);

              push({
                type: "style",
                canvas: cv,
                obj: o,
                prev,
                next: {
                  fill: o.fill,
                  fontSize: o.fontSize,
                  fontFamily: o.fontFamily,
                  fontWeight: o.fontWeight,
                  fontStyle: o.fontStyle,
                  underline: o.underline
                }
              });
            }
          });
          cv.renderAll();
        });
      }

      document.getElementById("fontColorPicker")?.addEventListener("input", e =>
        applyStyle(o => o.set("fill", e.target.value))
      );

      document.getElementById("fontSizePicker")?.addEventListener("change", e =>
        applyStyle(o => o.set("fontSize", +e.target.value))
      );

      document.getElementById("fontFamilyPicker")?.addEventListener("change", e =>
        applyStyle(o => o.set("fontFamily", e.target.value))
      );

      window.toggleBold = () =>
        applyStyle(o => o.set("fontWeight", o.fontWeight === "bold" ? "normal" : "bold"));

      window.toggleItalic = () =>
        applyStyle(o => o.set("fontStyle", o.fontStyle === "italic" ? "normal" : "italic"));

      window.toggleUnderline = () =>
        applyStyle(o => o.set("underline", !o.underline));

      window.moveSelected = function(dir) {
        const step = 2;
        getCanvases().forEach(cv => {
          cv.getActiveObjects().forEach(o => {
            if (dir === "up") o.top -= step;
            if (dir === "down") o.top += step;
            if (dir === "left") o.left -= step;
            if (dir === "right") o.left += step;
            o.setCoords();
          });
          cv.renderAll();
        });
      }

      document.addEventListener("keydown", e => {
        const ctrl = e.ctrlKey || e.metaKey;

        if (e.key === "Delete") {
          deleteSelected();
          e.preventDefault();
        }

        if (ctrl && e.key.toLowerCase() === "z") {
          undo();
          e.preventDefault();
        }

        if (ctrl && e.key.toLowerCase() === "y") {
          redo();
          e.preventDefault();
        }
      });

      document.getElementById("undoBtn")?.addEventListener("click", undo);
      document.getElementById("redoBtn")?.addEventListener("click", redo);
      document.getElementById("deleteBtn")?.addEventListener("click", deleteSelected);

      document.getElementById("saveBtn")?.addEventListener("click", () => {
        undoStack = [];
        redoStack = [];
      });

    })();
  </script>



  <!-- <<<<<<<<<<<<<<<<<<   zoom function >>>>>>>>>>>>>>> -->
  <script>
    (function() {

      let zoom = 1;
      const MIN = 0.3;
      const MAX = 2.5;
      const STEP = 0.1;

      let panX = 0;
      let panY = 0;

      const percentText = document.getElementById('zoomPercent');

      function getBox() {
        return document.getElementById('printPageBox');
      }

      function applyTransform() {
        const box = getBox();
        if (!box) return;

        box.style.transform = `translate(${panX}px, ${panY}px) scale(${zoom})`;
        box.style.transformOrigin = "0 0";

        if (percentText)
          percentText.textContent = Math.round(zoom * 100) + "%";
      }

      function zoomAtPoint(delta, clientX, clientY) {
        const box = getBox();
        if (!box) return;

        const rect = box.getBoundingClientRect();

        const offsetX = clientX - rect.left;
        const offsetY = clientY - rect.top;

        const prevZoom = zoom;

        zoom += delta;
        zoom = Math.max(MIN, Math.min(MAX, zoom));

        const scale = zoom / prevZoom;

        panX -= offsetX * (scale - 1);
        panY -= offsetY * (scale - 1);

        applyTransform();
      }

      function zoomIn() {
        zoomAtPoint(STEP, window.innerWidth / 2, window.innerHeight / 2);
      }

      function zoomOut() {
        zoomAtPoint(-STEP, window.innerWidth / 2, window.innerHeight / 2);
      }

      function resetZoom() {
        zoom = 1;
        panX = 0;
        panY = 0;
        applyTransform();
      }

      document.getElementById('zoomInBtn')?.addEventListener('click', zoomIn);
      document.getElementById('zoomOutBtn')?.addEventListener('click', zoomOut);
      document.getElementById('zoomResetBtn')?.addEventListener('click', resetZoom);

      /* CTRL + SCROLL ZOOM */
      document.addEventListener('wheel', function(e) {
        if (!e.ctrlKey) return;
        const box = getBox();
        if (!box) return;

        if (!box.contains(e.target)) return;

        e.preventDefault();

        const delta = e.deltaY < 0 ? STEP : -STEP;
        zoomAtPoint(delta, e.clientX, e.clientY);

      }, {
        passive: false
      });

      /* MIDDLE MOUSE PAN */
      let isPanning = false;
      let startX, startY;

      document.addEventListener('mousedown', function(e) {
        const box = getBox();
        if (!box) return;

        if (e.button !== 1) return;
        if (!box.contains(e.target)) return;

        isPanning = true;
        startX = e.clientX - panX;
        startY = e.clientY - panY;
        box.style.cursor = "grabbing";
      });

      window.addEventListener('mousemove', function(e) {
        if (!isPanning) return;

        panX = e.clientX - startX;
        panY = e.clientY - startY;
        applyTransform();
      });

      window.addEventListener('mouseup', function() {
        const box = getBox();
        if (box) box.style.cursor = "default";
        isPanning = false;
      });

    })();
  </script>


  <!-- <<<<<<<<<< image library >>>>>>>>>>>>> -->
  <script>
    // <<<<<<<<<<<<<<<<<<<  image library and adding image to preview >>>>>>>>>>>>>>>>>>>>>>>>>

    let selectedFiles = [];
    let selectedImages = new Set();
    const MAX_SELECT = 10;
    const MAX_LIBRARY = 100;

    const API = "<?= site_url('items/sticker_print') ?>";



    //  SELECTION COUNTER

    function updateSelectionCount() {
      const countEl = document.getElementById("selectionCount");
      if (!countEl) return;
      countEl.textContent = `${selectedImages.size} / ${MAX_SELECT} selected`;
    }



    /* OPEN / CLOSE */
    function toggleLibrary() {
      document.getElementById("libraryOverlay").classList.toggle("hidden");
      loadLibrary();
    }

    /* LOAD IMAGES */
    function loadLibrary() {
      selectedImages.clear();
      updateSelectionCount();


      const cacheBuster = Date.now(); // force fresh load

      fetch(API + "?action=load_images&ts=" + cacheBuster, {
          cache: "no-store"
        })
        .then(r => r.json())
        .then(data => {
          const box = document.getElementById("libContent");
          const totalCount = data.length;
          const info = document.getElementById("totalImageCount");
          if (info) info.textContent = `Stored: ${totalCount}/100  |  Free: ${100 - totalCount}`;

          if (!data || data.length === 0) {
            box.innerHTML = `
        <div class="no-images">
          <i class="bi bi-images"></i>
          <div>No images. Please upload images</div>
        </div>`;
            return;
          }

          box.innerHTML =
            '<div class="img-grid">' +
            data.map(src => `
          <div class="img-card" data-src="${src}">
            
            <div class="img-wrap">
              <img src="${src}?t=${cacheBuster}" loading="lazy">
            </div>

            <div class="img-check">✓</div>

          </div>
        `).join('') +
            '</div>';

          // attach click handlers
          document.querySelectorAll(".img-card").forEach(card => {
            card.addEventListener("click", (e) => selectImage(card, e));
          });
        })
        .catch(() => showToast("Failed to load images"));
    }



    /*  SELECT / UNSELECT (TOGGLE) */
    function selectImage(el, e) {
      if (e.target.classList.contains("del-cross")) return;

      const src = el.dataset.src;

      if (selectedImages.has(src)) {
        el.classList.remove("selected");
        selectedImages.delete(src);
      } else {

        if (selectedImages.size >= MAX_SELECT) {
          showToast("Max 10 images can be selected");
          return;
        }

        el.classList.add("selected");
        selectedImages.add(src);
      }

      updateSelectionCount();
    }


    /* FILE INPUT PREVIEW  */
    document.addEventListener("change", function(e) {
      if (e.target.id !== "fileInput") return;

      selectedFiles = [...e.target.files];

      const box = document.getElementById("uploadPreview");
      box.innerHTML = "";

      selectedFiles.forEach(f => {
        if (f.size > 5 * 1024 * 1024) {
          showToast("Max 5MB per image");
          return;
        }

        const url = URL.createObjectURL(f);
        box.innerHTML += `
      <div>
        <img src="${url}" width="60">
        <div>${f.name}</div>
      </div>`;
      });
    });

    /*  UPLOAD IMAGES */
    function uploadImages() {
      const currentCount = document.querySelectorAll(".img-card").length;

      if (currentCount + selectedFiles.length > MAX_LIBRARY) {
        showToast("Library limit 100 images per user");
        return;
      }
      if (selectedFiles.length === 0) {
        showToast("Select images first");
        return;
      }

      const fd = new FormData();
      selectedFiles.forEach(f => fd.append("images[]", f));
      fd.append("action", "upload_images");

      fetch(API, {
          method: "POST",
          body: fd
        })
        .then(r => r.json())
        .then(res => {
          if (res.status === "ok") {
            showToast("Upload successful");
            selectedFiles = [];
            document.getElementById("uploadPreview").innerHTML = "";
            loadLibrary();
          } else {
            showToast(res.message || "Upload failed");
          }
        })
        .catch(() => showToast("Upload error"));
    }

    /* ADD TO LABEL  */
    function addSelectedToPreview() {
      const type = document.getElementById("imgType").value;

      if (!previewCanvas) {
        showToast("Create preview label first", "warning");
        return;
      }

      if (!type) {
        showToast("Select image type");
        return;
      }

      if (selectedImages.size === 0) {
        showToast("Select at least one image");
        return;
      }

      selectedImages.forEach(src => {
        if (type === "color") {
          addImageToPreview(src);
        } else {
          convertMono(src);
        }
      });
      //  CLOSE AFTER ALL ADDED
      document.getElementById("libraryOverlay").classList.add("hidden");
    }


    /*  ADD IMAGE TO LABEL PREVIEW  */
    function addImageToPreview(src) {
      if (!previewCanvas) return;

      fabric.Image.fromURL(src, function(img) {

        img.set({
          left: 30,
          top: 30,
          scaleX: 0.3,
          scaleY: 0.3,
          selectable: !isLocked,
          evented: !isLocked,
          name: 'userImage'
        });

        // store original path for save/restore
        img.original_src = src;
        img.imageSrc = src;

        previewCanvas.add(img);
        previewCanvas.setActiveObject(img);
        previewCanvas.renderAll();

        showToast("Image added");
      });
    }


    /*  MONOCHROME CONVERSION */
    function convertMono(src) {
      const img = new Image();
      img.crossOrigin = "anonymous";

      img.onload = function() {
        const c = document.createElement("canvas");
        c.width = img.width;
        c.height = img.height;

        const ctx = c.getContext("2d");
        ctx.drawImage(img, 0, 0);

        const d = ctx.getImageData(0, 0, c.width, c.height);

        for (let i = 0; i < d.data.length; i += 4) {
          const avg = (d.data[i] + d.data[i + 1] + d.data[i + 2]) / 3;
          d.data[i] = d.data[i + 1] = d.data[i + 2] = avg;
        }

        ctx.putImageData(d, 0, 0);

        const monoURL = c.toDataURL();

        addImageToPreview(monoURL);
      };

      img.src = src;
    }

    /*  DELETE MULTI  */
    function deleteSelectedImg() {
      if (selectedImages.size === 0) {
        showToast("No images selected");
        return;
      }

      fetch(API, {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          },
          body: JSON.stringify({
            action: "delete_images",
            images: Array.from(selectedImages)
          })
        })
        .then(r => r.json())
        .then(res => {
          if (res.status === "ok") {
            selectedImages.clear();
            loadLibrary();
            showToast("Deleted");
          } else {
            showToast("Delete failed");
          }
        })
        .catch(() => showToast("Delete error"));
    }

    /*  DELETE SINGLE  */
    function deleteSingle(src, e) {
      e.stopPropagation();

      fetch(API, {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          },
          body: JSON.stringify({
            action: "delete_images",
            images: [src]
          })
        })
        .then(r => r.json())
        .then(res => {
          if (res.status === "ok") {
            selectedImages.delete(src);
            loadLibrary();
            showToast("Deleted");
          } else {
            showToast("Delete failed");
          }
        })
        .catch(() => showToast("Delete error"));
    }

    // keyboard  key actions 
    document.addEventListener("keydown", function(e) {

      const overlayOpen = !document.getElementById("libraryOverlay").classList.contains("hidden");
      if (!overlayOpen) return;

      /* CTRL + A */
      if (e.ctrlKey && e.key.toLowerCase() === "a") {
        e.preventDefault();

        const cards = document.querySelectorAll(".img-card");

        selectedImages.clear();
        document.querySelectorAll(".img-card").forEach(c => c.classList.remove("selected"));

        let count = 0;
        cards.forEach(card => {
          if (count >= MAX_SELECT) return;

          card.classList.add("selected");
          selectedImages.add(card.dataset.src);
          count++;
        });

        updateSelectionCount();
      }

      /* DELETE KEY */
      if (e.key === "Delete") {
        if (selectedImages.size > 0) {
          deleteSelectedImg();
        }
      }
    });
  </script>



  <!-- <<<<  print function  >>>>>>>>>>>>>>> -->





  <!-- <script>
    document.addEventListener("DOMContentLoaded", function() {

      const scale = PRINT_DPI / 96;
      const MM_TO_PX = 7.992;
      let isConnecting = false;
      window.__ALL_PRINT_PAGES__ = [];

      /* ================= QZ ================= */
      qz.security.setCertificatePromise(res => res(null));
      qz.security.setSignaturePromise(() => res => res(null));

      async function connectQZ() {
        if (qz.websocket.isActive()) return true;
        if (isConnecting) return false;
        isConnecting = true;
        try {
          await qz.websocket.connect({
            retries: 2,
            delay: 1
          });
          return true;
        } catch {
          showToast("QZ Tray not running", "error");
          return false;
        } finally {
          isConnecting = false;
        }
      }

      async function refreshPrinters() {
        await connectQZ();
        const list = await qz.printers.find();
        const sel = document.getElementById("printerSelect");
        sel.innerHTML = "";
        list.forEach(p => {
          const o = document.createElement("option");
          o.value = p;
          o.textContent = p;
          sel.appendChild(o);
        });
      }

      /* ================= PAGE SIZE ================= */

      function getPageSizeMode() {
        return document.querySelector('input[name="pageSizeMode"]:checked')?.value || "default";
      }

      function getCustomSizePx() {
        const wmm = parseFloat(document.getElementById("customWidth")?.value || 0);
        const hmm = parseFloat(document.getElementById("customHeight")?.value || 0);
        if (!wmm || !hmm) return null;
        return {
          w: Math.round(wmm * MM_TO_PX),
          h: Math.round(hmm * MM_TO_PX)
        };
      }

      function applyPageSize(snapshot) {
        const mode = getPageSizeMode();
        let w, h;

        if (mode === "custom") {
          const s = getCustomSizePx();
          if (!s) return false;
          w = s.w;
          h = s.h;
        } else {
          w = snapshot.printPage.width.value;
          h = snapshot.printPage.height.value;
        }

        if (window.printPageBox) {
          printPageBox.style.width = w + "px";
          printPageBox.style.height = h + "px";
        }
        return true;
      }

      function toggleCustomSizeBox() {
        const mode = getPageSizeMode();
        const box = document.getElementById("customSizeBox");
        if (!box) return;
        box.style.display = (mode === "custom") ? "block" : "none";

        if (mode === "default") {
          buildPreview();
        }
      }

      document.querySelectorAll('input[name="pageSizeMode"]').forEach(r => {
        r.addEventListener("change", toggleCustomSizeBox);
      });

      document.getElementById("applyCustomSize")?.addEventListener("click", () => {
        const w = document.getElementById("customWidth").value;
        const h = document.getElementById("customHeight").value;
        if (!w || !h) {
          showToast("Enter width & height");
          return;
        }
        showToast("Custom size applied");
        buildPreview();
      });

      /* ================= NODE IDS ================= */
      async function getNodeIdsFromDB() {
        const model = document.getElementById("modelInput")?.value || "";
        const res = await fetch(`/index.php/items/getNodeId?modelname=${encodeURIComponent(model)}`);
        const data = await res.json();
        return data?.node_ids || [];
      }

      /* ================= MODE ================= */
      function detectMode() {
        const limit = parseInt(document.getElementById("count-limit")?.value || 0);
        const any = [...document.querySelectorAll(".count-step-checkbox")]
          .some(cb => cb.checked);
        return (limit > 0 && any) ? "batch" : "static";
      }

      /* ================= CONTENT LIST ================= */
      async function loadContentCheckboxes(snapshot) {
        const box = document.getElementById("contentBox");
        box.innerHTML = "";

        const add = (label, val) => {
          const row = document.createElement("label");
          row.style.display = "flex";
          row.style.justifyContent = "space-between";
          row.innerHTML = `<span>${label}</span>
      <input type="checkbox" class="printContentChk" value="${val}">`;
          box.appendChild(row);
        };

        add("Full Layout", "full");
        add("Main Label", "preview");

        snapshot.copyLabels?.forEach((_, i) => {
          add("Copy " + (i + 1), "copy_" + i);
        });
      }

      function getSelectedContent() {
        return [...document.querySelectorAll(".printContentChk:checked")]
          .map(x => x.value);
      }

      /* ================= LOAD SNAPSHOT ================= */
      async function loadSnapshot() {
        const res = await fetch("<?= site_url('items/getFields') ?>?modelname=" + encodeURIComponent(currentModelName));
        const data = await res.json();
        return JSON.parse(data.fields[0].full_snapshot);
      }

      /* ================= FIELD VALUES ================= */
      function injectFieldValues(snapshot, pageIndex) {
        document.querySelectorAll(".modal-field-row").forEach((row, idx) => {
          const base = row.querySelector(".modal-field-value").value;
          const step = parseInt(row.querySelector(".modal-field-counting").value) || 0;
          const enabled = row.querySelector(".count-step-checkbox")?.checked;

          let finalVal = base;
          if (enabled) {
            const v = parseInt(base) + (step * pageIndex);
            finalVal = String(v).padStart(base.length, "0");
          }

          snapshot.previewLabel.objects.forEach(o => {
            if (o.fieldName === "field_" + idx) o.text = finalVal;
          });

          snapshot.copyLabels?.forEach(copy => {
            copy.objects.forEach(o => {
              if (o.text && o.text.includes(base)) {
                o.text = o.text.replace(base, finalVal);
              }
            });
          });
        });
      }

      /* ================= QR ================= */
      function updateQR(snapshot, nodeId, pageIndex) {

        const model = document.getElementById("modelInput").value;
        const dom = document.getElementById("domInput").value;
        let qr = `EF/${model}/${dom}/${nodeId}`;

        document.querySelectorAll(".modal-field-row").forEach((row, idx) => {
          if (!row.querySelector(".qr-include-checkbox")?.checked) return;

          const name = row.querySelector(".modal-field-name").value;
          const base = row.querySelector(".modal-field-value").value;
          const step = parseInt(row.querySelector(".modal-field-counting").value) || 0;
          const enabled = row.querySelector(".count-step-checkbox")?.checked;

          let val = base;
          if (enabled) {
            const v = parseInt(base) + (step * pageIndex);
            val = String(v).padStart(base.length, "0");
          }

          qr += `/${name}:${val}`;
        });

        snapshot.previewLabel.objects.forEach(o => {
          if (o.type === "qr") o.dataSource.value = qr;
        });

        snapshot.copyLabels?.forEach(copy => {
          copy.objects.forEach(o => {
            if (o.type === "qr") o.dataSource.value = qr;
          });
        });
      }

      /* ================= CONTENT FILTER ================= */
      // function applyContentSelectionVisibility(snapshot, selected) {

      //   if (selected.includes("full")) return snapshot;

      //   const snap = JSON.parse(JSON.stringify(snapshot));

      //   if (!selected.includes("preview")) {
      //     snap.previewLabel.objects = [];
      //   }

      //   snap.copyLabels = snap.copyLabels?.filter((c, i) =>
      //     selected.includes("copy_" + i)
      //   );

      //   return snap;
      // }


      function applyContentSelectionVisibility(snapshot, selected) {

        if (selected.includes("full")) return snapshot;

        const snap = JSON.parse(JSON.stringify(snapshot));

        const keepPreview = selected.includes("preview");

        /* ===== HANDLE PREVIEW ===== */
        if (!keepPreview) {
          snap.previewLabel.objects = [];
        }

        /* ===== HANDLE COPIES (KEEP INDEX ORDER SAFE) ===== */
        const newCopies = [];

        snap.copyLabels?.forEach((copy, i) => {
          if (selected.includes("copy_" + i)) {
            newCopies.push(copy);
          }
        });

        snap.copyLabels = newCopies;

        return snap;
      }

      /* ================= SMART CENTER ================= */
      // function centerLayoutInsidePage(snapshot, selected) {

      //   if (selected.includes("full")) return snapshot;
      //   if (selected.length !== 1) return snapshot;

      //   const pageW = snapshot.printPage.width.value;
      //   const pageH = snapshot.printPage.height.value;

      //   const preview = snapshot.previewLabel;
      //   const contentW = preview.canvasSize.width.value;
      //   const contentH = preview.canvasSize.height.value;

      //   const offsetX = Math.round((pageW - contentW) / 2);
      //   const offsetY = Math.round((pageH - contentH) / 2);

      //   preview.position.left.value = offsetX;
      //   preview.position.top.value = offsetY;

      //   snapshot.copyLabels?.forEach(copy => {
      //     copy.position.left.value = offsetX;
      //     copy.position.top.value = offsetY;
      //   });

      //   return snapshot;
      // }

      function centerLayoutInsidePage(snapshot, selected) {

        if (selected.includes("full")) return snapshot;

        const pageW = snapshot.printPage.width.value;
        const pageH = snapshot.printPage.height.value;

        const onlyPreview =
          selected.length === 1 && selected[0] === "preview";

        const onlyCopy =
          selected.length === 1 && selected[0].startsWith("copy_");

        /* ===============================
           CENTER MAIN LABEL ONLY
        =============================== */
        if (onlyPreview) {

          const contentW = snapshot.previewLabel.canvasSize.width.value;
          const contentH = snapshot.previewLabel.canvasSize.height.value;

          snapshot.previewLabel.position.left.value =
            Math.round((pageW - contentW) / 2);

          snapshot.previewLabel.position.top.value =
            Math.round((pageH - contentH) / 2);

          return snapshot;
        }

        /* ===============================
           CENTER SINGLE COPY ONLY
        =============================== */
        if (onlyCopy) {

          const idx = parseInt(selected[0].split("_")[1]);
          const copy = snapshot.copyLabels?.[idx];
          if (!copy) return snapshot;

          const contentW = copy.canvasSize.width.value;
          const contentH = copy.canvasSize.height.value;

          copy.position.left.value =
            Math.round((pageW - contentW) / 2);

          copy.position.top.value =
            Math.round((pageH - contentH) / 2);

          return snapshot;
        }

        /* ===============================
           CUSTOM PAGE SIZE CENTER FIX
           (when multiple labels selected)
        =============================== */

        const mode = getPageSizeMode();
        if (mode === "custom") {

          const custom = getCustomSizePx();
          if (!custom) return snapshot;

          const offsetX = Math.round((custom.w - pageW) / 2);
          const offsetY = Math.round((custom.h - pageH) / 2);

          snapshot.previewLabel.position.left.value += offsetX;
          snapshot.previewLabel.position.top.value += offsetY;

          snapshot.copyLabels?.forEach(copy => {
            copy.position.left.value += offsetX;
            copy.position.top.value += offsetY;
          });
        }

        return snapshot;
      }



      /* ================= BUILD PREVIEW ================= */
      async function buildPreview() {

        const selected = getSelectedContent();
        const container = document.getElementById("printPreviewContainer");

        if (!selected.length) {
          showToast("Select content");
          container.innerHTML = "";
          return;
        }

        const snapshot = await loadSnapshot();
        const nodeIds = await getNodeIdsFromDB();

        const mode = detectMode();
        const limit = parseInt(document.getElementById("count-limit")?.value || 0);
        const pages = mode === "batch" ? limit : 1;

        container.innerHTML = "";
        window.__ALL_PRINT_PAGES__ = [];

        for (let i = 0; i < pages; i++) {

          let snap = JSON.parse(JSON.stringify(snapshot));
          const nodeId = mode === "batch" ? nodeIds[i] : nodeIds[0];

          injectFieldValues(snap, i);
          updateQR(snap, nodeId, i);

          snap = applyContentSelectionVisibility(snap, selected);
          snap = centerLayoutInsidePage(snap, selected);

          await restoreSavedLayout(snap);
          await new Promise(r => setTimeout(r, 120));

          applyPageSize(snap);

          const shot = await html2canvas(printPageBox, {
            scale,
            backgroundColor: "#fff"
          });

          const url = shot.toDataURL("image/png");

          const img = document.createElement("img");
          img.src = url;
          img.style.width = printPageBox.offsetWidth + "px";
          img.style.marginBottom = "60px";

          container.appendChild(img);
          window.__ALL_PRINT_PAGES__.push({
            url,
            nodeId
          });
        }
      }

      /* ================= PRINT ================= */
      async function finalPrint() {

        if (!window.__ALL_PRINT_PAGES__.length) {
          showToast("Preview not ready");
          return;
        }

        const printer = document.getElementById("printerSelect").value;
        if (!printer) {
          showToast("Select printer");
          return;
        }

        await connectQZ();
        const config = qz.configs.create(printer, {
          units: "px"
        });

        const log = [];

        for (let i = 0; i < window.__ALL_PRINT_PAGES__.length; i++) {
          const p = window.__ALL_PRINT_PAGES__[i];

          await qz.print(config, [{
            type: "image",
            format: "base64",
            data: p.url.split(",")[1]
          }]);

          log.push({
            id: i + 1,
            node_id: p.nodeId,
            status: "assigned"
          });
        }

        console.log(log);
        showToast("Print Success");
      }

      /* ================= OPEN MODAL ================= */
      document.getElementById("printBtn")?.addEventListener("click", async () => {
        const snapshot = await loadSnapshot();
        await loadContentCheckboxes(snapshot);
        await refreshPrinters();
        document.getElementById("printModal").style.display = "flex";
        document.getElementById("printPreviewContainer").innerHTML = "";
      });

      /* ================= CLOSE ================= */
      document.getElementById("cancelPrintBtn")?.addEventListener("click", () => {
        document.getElementById("printModal").style.display = "none";
        restoreSavedLayout();
      });

      /* ================= LIVE ================= */
      document.addEventListener("input", e => {
        if (
          e.target.id === "count-limit" ||
          e.target.classList.contains("count-step-checkbox") ||
          e.target.classList.contains("modal-field-counting") ||
          e.target.classList.contains("printContentChk")
        ) buildPreview();
      });

      document.getElementById("finalPrintBtn")?.addEventListener("click", finalPrint);

    });
  </script> -->
  <!-- working  -->


  <script>
    document.addEventListener("DOMContentLoaded", function() {

      const scale = PRINT_DPI / 96;
      const MM_TO_PX = 7.992;
      let isConnecting = false;
      window.__ALL_PRINT_PAGES__ = [];

      /* ================= QZ ================= */
      qz.security.setCertificatePromise(res => res(null));
      qz.security.setSignaturePromise(() => res => res(null));

      async function connectQZ() {
        if (qz.websocket.isActive()) return true;
        if (isConnecting) return false;
        isConnecting = true;
        try {
          await qz.websocket.connect({
            retries: 2,
            delay: 1
          });
          return true;
        } catch {
          showToast("QZ Tray not running", "error");
          return false;
        } finally {
          isConnecting = false;
        }
      }

      async function refreshPrinters() {
        await connectQZ();
        const list = await qz.printers.find();
        const sel = document.getElementById("printerSelect");
        sel.innerHTML = "";
        list.forEach(p => {
          const o = document.createElement("option");
          o.value = p;
          o.textContent = p;
          sel.appendChild(o);
        });
      }

      /* ================= PAGE SIZE ================= */

      function getPageSizeMode() {
        return document.querySelector('input[name="pageSizeMode"]:checked')?.value || "default";
      }

      function getCustomSizePx() {
        const wmm = parseFloat(document.getElementById("customWidth")?.value || 0);
        const hmm = parseFloat(document.getElementById("customHeight")?.value || 0);
        if (!wmm || !hmm) return null;
        return {
          w: Math.round(wmm * MM_TO_PX),
          h: Math.round(hmm * MM_TO_PX)
        };
      }

      function applyPageSize(snapshot) {
        const mode = getPageSizeMode();
        let w, h;

        if (mode === "custom") {
          const s = getCustomSizePx();
          if (!s) return false;
          w = s.w;
          h = s.h;
        } else {
          w = snapshot.printPage.width.value;
          h = snapshot.printPage.height.value;
        }

        if (window.printPageBox) {
          printPageBox.style.width = w + "px";
          printPageBox.style.height = h + "px";
        }
        return true;
      }

      function toggleCustomSizeBox() {
        const mode = getPageSizeMode();
        const box = document.getElementById("customSizeBox");
        if (!box) return;
        box.style.display = (mode === "custom") ? "block" : "none";

        if (mode === "default") {
          buildPreview();
        }
      }

      document.querySelectorAll('input[name="pageSizeMode"]').forEach(r => {
        r.addEventListener("change", toggleCustomSizeBox);
      });

      document.getElementById("applyCustomSize")?.addEventListener("click", () => {
        const w = document.getElementById("customWidth").value;
        const h = document.getElementById("customHeight").value;
        if (!w || !h) {
          showToast("Enter width & height");
          return;
        }
        showToast("Custom size applied");
        buildPreview();
      });

      /* ================= NODE IDS ================= */
      async function getNodeIdsFromDB() {
        const model = document.getElementById("modelInput")?.value || "";
        const res = await fetch(`/index.php/items/getNodeId?modelname=${encodeURIComponent(model)}`);
        const data = await res.json();
        return data?.node_ids || [];
      }

      /* ================= MODE ================= */
      function detectMode() {
        const limit = parseInt(document.getElementById("count-limit")?.value || 0);
        const any = [...document.querySelectorAll(".count-step-checkbox")]
          .some(cb => cb.checked);
        return (limit > 0 && any) ? "batch" : "static";
      }

      /* ================= CONTENT LIST ================= */
      async function loadContentCheckboxes(snapshot) {
        const box = document.getElementById("contentBox");
        box.innerHTML = "";

        const add = (label, val) => {
          const row = document.createElement("label");
          row.style.display = "flex";
          row.style.justifyContent = "space-between";
          row.innerHTML = `<span>${label}</span>
      <input type="checkbox" class="printContentChk" value="${val}">`;
          box.appendChild(row);
        };

        add("Full Layout", "full");
        add("Main Label", "preview");

        snapshot.copyLabels?.forEach((_, i) => {
          add("Copy " + (i + 1), "copy_" + i);
        });
      }

      function getSelectedContent() {
        return [...document.querySelectorAll(".printContentChk:checked")]
          .map(x => x.value);
      }

      /* ================= LOAD SNAPSHOT ================= */
      async function loadSnapshot() {
        const res = await fetch("<?= site_url('items/getFields') ?>?modelname=" + encodeURIComponent(currentModelName));
        const data = await res.json();
        return JSON.parse(data.fields[0].full_snapshot);
      }

      /* ================= FIELD VALUES ================= */
      function injectFieldValues(snapshot, pageIndex) {
        document.querySelectorAll(".modal-field-row").forEach((row, idx) => {
          const base = row.querySelector(".modal-field-value").value;
          const step = parseInt(row.querySelector(".modal-field-counting").value) || 0;
          const enabled = row.querySelector(".count-step-checkbox")?.checked;

          let finalVal = base;
          if (enabled) {
            const v = parseInt(base) + (step * pageIndex);
            finalVal = String(v).padStart(base.length, "0");
          }

          snapshot.previewLabel.objects.forEach(o => {
            if (o.fieldName === "field_" + idx) o.text = finalVal;
          });

          snapshot.copyLabels?.forEach(copy => {
            copy.objects.forEach(o => {
              if (o.text && o.text.includes(base)) {
                o.text = o.text.replace(base, finalVal);
              }
            });
          });
        });
      }

      /* ================= QR ================= */
      function updateQR(snapshot, nodeId, pageIndex) {

        const model = document.getElementById("modelInput").value;
        const dom = document.getElementById("domInput").value;
        let qr = `EF/${model}/${dom}/${nodeId}`;

        document.querySelectorAll(".modal-field-row").forEach((row, idx) => {
          if (!row.querySelector(".qr-include-checkbox")?.checked) return;

          const name = row.querySelector(".modal-field-name").value;
          const base = row.querySelector(".modal-field-value").value;
          const step = parseInt(row.querySelector(".modal-field-counting").value) || 0;
          const enabled = row.querySelector(".count-step-checkbox")?.checked;

          let val = base;
          if (enabled) {
            const v = parseInt(base) + (step * pageIndex);
            val = String(v).padStart(base.length, "0");
          }

          qr += `/${name}:${val}`;
        });

        snapshot.previewLabel.objects.forEach(o => {
          if (o.type === "qr") o.dataSource.value = qr;
        });

        snapshot.copyLabels?.forEach(copy => {
          copy.objects.forEach(o => {
            if (o.type === "qr") o.dataSource.value = qr;
          });
        });
      }

      /* ================= CONTENT FILTER ================= */

      function applyContentSelectionVisibility(snapshot, selected) {

        if (selected.includes("full")) return snapshot;

        const snap = JSON.parse(JSON.stringify(snapshot));

        const keepPreview = selected.includes("preview");

        /* ===== HANDLE PREVIEW ===== */
        if (!keepPreview) {
          snap.previewLabel.objects = [];
        }

        /* ===== HANDLE COPIES (KEEP INDEX ORDER SAFE) ===== */
        const newCopies = [];

        snap.copyLabels?.forEach((copy, i) => {
          if (selected.includes("copy_" + i)) {
            newCopies.push(copy);
          }
        });

        snap.copyLabels = newCopies;

        return snap;
      }

      /* ================= SMART CENTER ================= */

      function centerLayoutInsidePage(snapshot, selected) {

        if (selected.includes("full")) return snapshot;

        const pageW = snapshot.printPage.width.value;
        const pageH = snapshot.printPage.height.value;

        const onlyPreview =
          selected.length === 1 && selected[0] === "preview";

        const onlyCopy =
          selected.length === 1 && selected[0].startsWith("copy_");

        /* CENTER MAIN */
        if (onlyPreview) {
          const w = snapshot.previewLabel.canvasSize.width.value;
          const h = snapshot.previewLabel.canvasSize.height.value;

          snapshot.previewLabel.position.left.value = Math.round((pageW - w) / 2);
          snapshot.previewLabel.position.top.value = Math.round((pageH - h) / 2);
        }

        /* CENTER SINGLE COPY */
        if (onlyCopy) {
          const idx = parseInt(selected[0].split("_")[1]);
          const copy = snapshot.copyLabels?.[idx];
          if (!copy) return snapshot;

          const w = copy.canvasSize.width.value;
          const h = copy.canvasSize.height.value;

          copy.position.left.value = Math.round((pageW - w) / 2);
          copy.position.top.value = Math.round((pageH - h) / 2);
        }

        /* CUSTOM PAGE CENTER FULL CONTENT */
        if (getPageSizeMode() === "custom") {
          const s = getCustomSizePx();
          if (!s) return snapshot;

          const offsetX = Math.round((s.w - pageW) / 2);
          const offsetY = Math.round((s.h - pageH) / 2);

          snapshot.previewLabel.position.left.value += offsetX;
          snapshot.previewLabel.position.top.value += offsetY;

          snapshot.copyLabels?.forEach(copy => {
            copy.position.left.value += offsetX;
            copy.position.top.value += offsetY;
          });
        }

        return snapshot;
      }

      function hidePreviewDomIfNotSelected(selected) {
        const preview = document.querySelector("#previewLabelBox, #previewLabel, #mainPreview");
        if (!preview) return;

        if (!selected.includes("preview") && !selected.includes("full")) {
          preview.dataset.prevDisplay = preview.style.display;
          preview.style.display = "none";
        }
      }

      function restorePreviewDom() {
        const preview = document.querySelector("#previewLabelBox, #previewLabel, #mainPreview");
        if (!preview) return;

        if (preview.dataset.prevDisplay !== undefined) {
          preview.style.display = preview.dataset.prevDisplay;
        } else {
          preview.style.display = "";
        }
      }

      function shouldRenderPreview(selected) {
        return selected.includes("preview") || selected.includes("full");
      }



      /* ================= BUILD PREVIEW ================= */
      async function buildPreview() {

        const selected = getSelectedContent();
        const container = document.getElementById("printPreviewContainer");

        if (!selected.length) {
          showToast("Select content");
          container.innerHTML = "";
          return;
        }

        /* ===== CONTROL PREVIEW RENDER ===== */
        window.__HIDE_PREVIEW__ = !shouldRenderPreview(selected);
        hidePreviewDomIfNotSelected(selected);

        const snapshot = await loadSnapshot();
        const nodeIds = await getNodeIdsFromDB();

        const mode = detectMode();
        const limit = parseInt(document.getElementById("count-limit")?.value || 0);
        const pages = mode === "batch" ? limit : 1;

        container.innerHTML = "";
        window.__ALL_PRINT_PAGES__ = [];

        for (let i = 0; i < pages; i++) {

          let snap = JSON.parse(JSON.stringify(snapshot));
          const nodeId = mode === "batch" ? nodeIds[i] : nodeIds[0];

          injectFieldValues(snap, i);
          updateQR(snap, nodeId, i);

          snap = applyContentSelectionVisibility(snap, selected);
          snap = centerLayoutInsidePage(snap, selected);

          await restoreSavedLayout(snap);
          await new Promise(r => setTimeout(r, 120));

          applyPageSize(snap);

          const shot = await html2canvas(printPageBox, {
            scale,
            backgroundColor: "#fff"
          });

          const url = shot.toDataURL("image/png");

          const img = document.createElement("img");
          img.src = url;
          img.style.width = printPageBox.offsetWidth + "px";
          img.style.marginBottom = "60px";

          container.appendChild(img);

          window.__ALL_PRINT_PAGES__.push({
            url,
            nodeId
          });
        }

        /* ===== RESTORE PREVIEW AFTER ALL PAGES ===== */
        restorePreviewDom();
        window.__HIDE_PREVIEW__ = false;
      }


      /* ================= PRINT ================= */
      async function finalPrint() {

        if (!window.__ALL_PRINT_PAGES__.length) {
          showToast("Preview not ready");
          return;
        }

        const printer = document.getElementById("printerSelect").value;
        if (!printer) {
          showToast("Select printer");
          return;
        }

        await connectQZ();
        const config = qz.configs.create(printer, {
          units: "px"
        });

        const log = [];

        for (let i = 0; i < window.__ALL_PRINT_PAGES__.length; i++) {
          const p = window.__ALL_PRINT_PAGES__[i];

          await qz.print(config, [{
            type: "image",
            format: "base64",
            data: p.url.split(",")[1]
          }]);

          log.push({
            id: i + 1,
            node_id: p.nodeId,
            status: "assigned"
          });
        }

        console.log(log);
        showToast("Print Success");
      }

      /* ================= OPEN MODAL ================= */
      document.getElementById("printBtn")?.addEventListener("click", async () => {
        const snapshot = await loadSnapshot();
        await loadContentCheckboxes(snapshot);
        await refreshPrinters();
        document.getElementById("printModal").style.display = "flex";
        document.getElementById("printPreviewContainer").innerHTML = "";
      });

      /* ================= CLOSE ================= */
      document.getElementById("cancelPrintBtn")?.addEventListener("click", () => {
        document.getElementById("printModal").style.display = "none";
        restorePreviewDom();
        restoreSavedLayout();
      });

      /* ================= LIVE ================= */
      document.addEventListener("input", e => {
        if (
          e.target.id === "count-limit" ||
          e.target.classList.contains("count-step-checkbox") ||
          e.target.classList.contains("modal-field-counting") ||
          e.target.classList.contains("printContentChk")
        ) buildPreview();
      });

      document.getElementById("finalPrintBtn")?.addEventListener("click", finalPrint);

    });
  </script>


























</body>

</html>
