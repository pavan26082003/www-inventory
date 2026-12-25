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
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>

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
      position: relative;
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


    .field-rows {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    /* Base input styling */
    .field-rows .form-control {
      border: 1px solid #ccc;
      border-radius: 4px;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    /*  Focus styling */
    .field-rows .form-control:focus {
      border-color: #1a73e8 !important;
      box-shadow: 0 0 0 1px rgba(26, 115, 232, 1) !important;
      outline: none !important;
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
    /* #workspace {
      position: relative;
      width: 2000px;
      height: 2000px;
      background:
        linear-gradient(#e8eaed 1px, transparent 1px),
        linear-gradient(90deg, #e8eaed 1px, transparent 1px);
      background-size: 40px 40px;
    } */

    /* RULERS – MOVE WITH CANVAS */
    /* #rulerX {
      position: sticky;
      top: 0;
      left: 0px;
      z-index: 20;
      background: #ffffff;
      border-bottom: 1px solid #dadce0;
      box-shadow: 0 1px 2px rgba(60, 64, 67, 0.08);
    } */

    /* #rulerY {
      position: absolute;
      top: 0px;
      left: 0;
      z-index: 18;
      background: #ffffff;
      border-right: 1px solid #dadce0;
      box-shadow: 0 1px 2px rgba(60, 64, 67, 0.08);
    } */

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
      top: -5px;
      border-left: none;
      border-right-color: currentColor;
    }

    .spacing-line.h::after {
      right: 0;
      top: -5px;
      border-right: none;
      border-left-color: currentColor;
    }

    /* Vertical arrows (point inward) */
    .spacing-line.v::before {
      top: 0;
      left: -5px;
      border-top: none;
      border-bottom-color: currentColor;
    }

    .spacing-line.v::after {
      bottom: 0;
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
    /* #printPageBox,
    .label-preview-box {
      cursor: crosshair;
    } */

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
    /* #printPageBox,
    .label-preview-box {
      cursor: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='32' height='32'%3E%3Cline x1='16' y1='0' x2='16' y2='32' stroke='%231a73e8' stroke-width='1'/%3E%3Cline x1='0' y1='16' x2='32' y2='16' stroke='%231a73e8' stroke-width='1'/%3E%3C/svg%3E") 16 16,
        crosshair;
    } */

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
      font-size: 13px;
      color: #5f6368;
      font-weight: 400;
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


  <style>
    .switch {
      position: relative;
      display: inline-block;
      width: 48px;
      height: 24px;
    }

    .switch input {
      display: none;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      inset: 0;
      background-color: #ccc;
      border-radius: 24px;
      transition: .3s;
    }

    .slider:before {
      content: "";
      position: absolute;
      height: 18px;
      width: 18px;
      left: 3px;
      top: 3px;
      background-color: white;
      border-radius: 50%;
      transition: .3s;
    }

    input:checked+.slider {
      background-color: #3b82f6;
    }

    input:checked+.slider:before {
      transform: translateX(24px);
    }

    .alignment_toggle {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
    }

    .alignment_toggle span {
      font-size: 13px;
      color: #5f6368;
      font-weight: 400;
    }

    .alignment_toggle label {
      margin: 0;
    }

    .c-q_head {
      display: flex;
      justify-content: flex-end;
      gap: 2px;
      font-size: 10px;
      font-weight: 600;
      color: #333;
      position: absolute;
      right: 13px;
      top: 15px;
    }

    #span-bar {
      padding-right: 2px;
      border-right: 1px solid #000;
    }
  </style>
  <style>
    .ruler-wrapper {
      display: flex;
      flex-direction: column;
    }

    .ruler-body {
      display: flex;
    }

    .ruler {
      background: #f5f5f5;
    }

    .ruler-top {
      height: 20px;
    }

    .ruler-left {
      width: 20px;
    }

    #printPageBox {
      position: relative;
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
                <!-- <option value="">Select-Type</option> -->
                <option value="code128" selected>Code128</option>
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
                  <option value="verysmall">Very Small</option>
                  <option value="small" selected>Small</option>
                  <option value="medium">Medium</option>
                  <option value="large">Large</option>
                  <option value="xlarge">Extra Large</option>
                </select>
                <button type="button" class="barcode_btn" onclick="generateSVGBarcode()" title="Generate Barcode">Apply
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
              <option value="14" selected>14 mm</option>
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

            <button id="mainLabelBtn" class="tool-btn" title="Preview Label">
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

      <!-- MODAL for NEW LABEL (main Label) -->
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

        <div class="label-preview-box">

          <div id="workspaceWrapper">

            <svg id="workspaceSvg"
              xmlns="http://www.w3.org/2000/svg">

              <!-- STATIC SYSTEM LAYERS -->

              <!-- Grid -->
              <g id="workspaceGrid"
                pointer-events="none"></g>

              <!-- Ruler -->
              <g id="workspaceRuler"
                pointer-events="none"></g>


              <!-- DESIGN LAYER -->

              <g id="printPageGroup">
                <g id="labelGroup"></g>
              </g>


              <!-- SMART GUIDE LAYER -->
              <g id="guideLayer"
                pointer-events="none"></g>


              <!-- SELECTION LAYER -->
              <g id="selectionLayer"
                pointer-events="none"></g>


              <!-- INTERACTION OVERLAY (NON-BLOCKING) -->
              <rect id="interactionOverlay"
                x="0"
                y="0"
                width="100%"
                height="100%"
                fill="transparent"
                pointer-events="none" />

            </svg>

          </div>

          <div class="zoom-ui hidden">
            <button id="zoomOutBtn">−</button>
            <span id="zoomPercent">100%</span>
            <button id="zoomInBtn">+</button>
            <button id="zoomResetBtn">Reset</button>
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
          <label>Alignment</label>
          <div class="alignment_toggle">
            <span>Default</span>

            <label class="switch">
              <input type="checkbox" id="alignmentToggle">
              <span class="slider"></span>
            </label>

            <span>Free Hand</span>
          </div>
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
          <div class="lib-photo-logo"><img src="<?= base_url('files/sticker-images/photo-logo.png/') ?>" alt="icon"></div>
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

            <button onclick="addSelectedToLabel()" class="gbtn primary">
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


    let labelFieldState = {};
    let stickerModal = document.getElementById('stickerModal');
    let modalFieldsContainer = document.getElementById('modalFieldsContainer');
    let currentModelName = "<?= $modelname ?? '' ?>";
    let showAdvancedFields = false;
    let serialFieldName = null;
    let serialStartValue = null;


    let isLocked = false;
    let selectedNodeId = "";
    let keywordCount = 0;
    const maxKeywords = 10;
    let keywordsEnabled = false;
    let spaceAlertShown = false;
    const spacingLayer = document.getElementById('spacingGuideLayer');
    const unitToggle = document.getElementById('unitToggle'); // mm / cm
    const spacingToggle = document.getElementById('spacingToggle');
    const includeBarcode = document.getElementById('includeBarcode');
    const barcodeSection = document.getElementById('barcodeSection');
    const currentUserId = <?= json_encode(session()->get('user_id') ?? '') ?>;


    /* <<<<<<<<<<<<<<<<<<   GLOBAL PRO TOAST SYSTEM (ICONS + PROGRESS + STACK)    >>>>>>>>>>>>>>>>>>>>>>>>>>>>*/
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

      window.showToast = function(message, type = "success", duration = 1500) {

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




    // <<<<<<<<<<<<<<<<<<<<<<<<<   SVG workspace Ruler Engine (MM Based)     >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    const WORKSPACE_SIZE = 300;
    const workspaceSvg = document.getElementById("workspaceSvg");
    const workspaceGrid = document.getElementById("workspaceGrid");
    const workspaceRuler = document.getElementById("workspaceRuler");
    const printPageGroup = document.getElementById("printPageGroup");
    const labelGroup = document.getElementById("labelGroup");
    // workspace initializer
    function initWorkspace() {

      /* ---------- SVG SIZE IN MM ---------- */
      workspaceSvg.setAttribute("width", WORKSPACE_SIZE + "mm");
      workspaceSvg.setAttribute("height", WORKSPACE_SIZE + "mm");
      workspaceSvg.setAttribute("viewBox", `0 0 ${WORKSPACE_SIZE} ${WORKSPACE_SIZE}`);

      /* ---------- DRAW STATIC SYSTEM ---------- */
      drawWorkspaceGrid();
      drawWorkspaceRuler();

      /* ---------- FIX INTERACTION OVERLAY ---------- */
      const overlay = document.getElementById("interactionOverlay");

      if (overlay) {
        overlay.setAttribute("x", 0);
        overlay.setAttribute("y", 0);
        overlay.setAttribute("width", WORKSPACE_SIZE);
        overlay.setAttribute("height", WORKSPACE_SIZE);
      }

      /* ---------- ENSURE LAYERS ARE ABOVE DESIGN ---------- */
      const guideLayer = document.getElementById("guideLayer");
      const selectionLayer = document.getElementById("selectionLayer");

      if (guideLayer) workspaceSvg.appendChild(guideLayer);
      if (selectionLayer) workspaceSvg.appendChild(selectionLayer);
      if (overlay) workspaceSvg.appendChild(overlay);
    }

    // Ruler drawing 
    function drawWorkspaceRuler() {

      workspaceRuler.innerHTML = "";

      const rulerSize = 12;

      for (let i = 0; i <= WORKSPACE_SIZE; i++) {

        const isMajor = i % 10 === 0;
        const isMid = i % 5 === 0;

        let tick = 3;
        if (isMid) tick = 4;
        if (isMajor) tick = 7;

        // Top ticks
        workspaceRuler.appendChild(
          createLine(i, 0, i, tick)
        );

        // Left ticks
        workspaceRuler.appendChild(
          createLine(0, i, tick, i)
        );

        if (isMajor && i !== 0) {

          // X ruler number (just below long tick)
          workspaceRuler.appendChild(
            createText(i, 6, i, "end")
          );

          // Y ruler number (just right of long tick)
          workspaceRuler.appendChild(
            createText(7.5, i - 1, i, "end")
          );
        }
      }
    }

    // ADD GRID
    function drawWorkspaceGrid() {

      workspaceGrid.innerHTML = "";

      for (let i = 0; i <= WORKSPACE_SIZE; i++) {

        const isMajor = i % 10 === 0;

        const color = isMajor ? "#E4DBFA" : "#F3EEFF";

        workspaceGrid.appendChild(
          createLine(i, 0, i, WORKSPACE_SIZE, color, isMajor ? 0.6 : 0.4)
        );

        workspaceGrid.appendChild(
          createLine(0, i, WORKSPACE_SIZE, i, color, isMajor ? 0.6 : 0.4)
        );
      }
    }

    //ruler draw helper function
    function createLine(x1, y1, x2, y2, color = "#6B7280", width = 0.4) {

      const l = document.createElementNS("http://www.w3.org/2000/svg", "line");

      l.setAttribute("x1", x1);
      l.setAttribute("y1", y1);
      l.setAttribute("x2", x2);
      l.setAttribute("y2", y2);

      l.setAttribute("stroke", color);
      l.setAttribute("stroke-width", width);
      l.setAttribute("vector-effect", "non-scaling-stroke");

      return l;
    }

    function createText(x, y, value, anchor = "middle") {

      const t = document.createElementNS("http://www.w3.org/2000/svg", "text");

      t.setAttribute("x", x);
      t.setAttribute("y", y);
      t.setAttribute("font-size", "2.5");
      t.setAttribute("fill", "#374151");
      t.setAttribute("font-family", "Inter, Arial, sans-serif");
      t.setAttribute("text-anchor", anchor);

      t.textContent = value;

      return t;
    }
    window.addEventListener("DOMContentLoaded", async () => {

      initWorkspace();
    });





    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<  PRINT PAGE SIZE   >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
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
    confirmPrintPage?.addEventListener('click', () => {

      const widthMM = parseFloat(printPageWidthInput.value);
      const heightMM = parseFloat(printPageHeightInput.value);

      if (
        isNaN(widthMM) || isNaN(heightMM) ||
        widthMM <= 0 || heightMM <= 0
      ) {
        showToast("Enter valid dimensions in mm", "warning");
        return;
      }

      const PAGE_MARGIN = 10; // 10mm from ruler

      // Save state
      window.currentPrintPage = {
        x: PAGE_MARGIN,
        y: PAGE_MARGIN,
        width: widthMM,
        height: heightMM
      };

      // Clear previous
      printPageGroup.innerHTML = "";

      // Move entire group to page position
      printPageGroup.setAttribute(
        "transform",
        `translate(${PAGE_MARGIN}, ${PAGE_MARGIN})`
      );

      // Create page rectangle at (0,0) inside group
      const rect = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "rect"
      );

      rect.setAttribute("x", 0);
      rect.setAttribute("y", 0);
      rect.setAttribute("width", widthMM);
      rect.setAttribute("height", heightMM);
      rect.setAttribute("fill", "#ffffff");
      rect.setAttribute("stroke", "#111827");
      rect.setAttribute("stroke-width", 0.4);
      rect.setAttribute("vector-effect", "non-scaling-stroke");
      rect.setAttribute("id", "printPageRect");

      printPageGroup.appendChild(rect);

      // Recreate labelGroup inside page
      const labelGroupNew = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "g"
      );

      labelGroupNew.setAttribute("id", "labelGroup");

      printPageGroup.appendChild(labelGroupNew);

      printPageModal.style.display = "none";

      showToast("Print page created", "success");
    });


    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<   MAIN LABEL   >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    const mainLabelBtn = document.getElementById('mainLabelBtn');
    const sizeModalNew = document.getElementById('sizeModalNew');
    const confirmSizeNew = document.getElementById('confirmSizeNew');
    const cancelSizeNew = document.getElementById('cancelSizeNew');
    const labelWidthNew = document.getElementById('labelWidthNew');
    const labelHeightNew = document.getElementById('labelHeightNew');

    /* OPEN SIZE MODAL */
    mainLabelBtn?.addEventListener('click', () => {

      if (!window.currentPrintPage) {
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

    /* CONFIRM SIZE */
    confirmSizeNew?.addEventListener('click', () => {

      const wMM = parseFloat(labelWidthNew.value);
      const hMM = parseFloat(labelHeightNew.value);

      if (isNaN(wMM) || isNaN(hMM) || wMM <= 0 || hMM <= 0) {
        showToast('Enter valid label size', 'warning');
        return;
      }

      if (!window.currentPrintPage) {
        showToast('Create print page first', 'warning');
        return;
      }

      const page = window.currentPrintPage;

      if (wMM > page.width || hMM > page.height) {
        showToast('Label exceeds print page size', 'error');
        return;
      }

      sizeModalNew.style.display = 'none';

      mainLabel(wMM, hMM);

    });

    // SVG main label
    function mainLabel(widthMM, heightMM) {

      if (!window.currentPrintPage) {
        showToast("Create print page first", "warning");
        return;
      }

      const page = window.currentPrintPage;

      if (widthMM > page.width || heightMM > page.height) {
        showToast("Label exceeds print page size", "error");
        return;
      }

      const labelGroup = document.getElementById("labelGroup");
      if (!labelGroup) {
        showToast("Print page not ready", "error");
        return;
      }

      labelGroup.innerHTML = "";

      window.currentLabel = {
        x: 0,
        y: 0,
        width: widthMM,
        height: heightMM,
        elements: []
      };

      // Boundary
      const rect = document.createElementNS(
        "http://www.w3.org/2000/svg",
        "rect"
      );

      rect.setAttribute("x", 0);
      rect.setAttribute("y", 0);
      rect.setAttribute("width", widthMM);
      rect.setAttribute("height", heightMM);
      rect.setAttribute("fill", "none");
      rect.setAttribute("stroke", "#2563EB");
      rect.setAttribute("stroke-width", 0.4);
      rect.setAttribute("vector-effect", "non-scaling-stroke");

      labelGroup.appendChild(rect);

      //  Immediately render modal text fields
      renderModalFieldsToMainLabel();
      enableLabelInteraction()
    }







    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<    FORM LOADING + SAVE FIELDS      >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    /* LIVE SYNC: FORM → SVG LABEL */
    if (modalFieldsContainer) {

      modalFieldsContainer.addEventListener("input", function(e) {

        if (
          e.target.classList.contains('modal-field-name') ||
          e.target.classList.contains('modal-field-value')
        ) {

          // Only render if label exists
          if (window.currentLabel) {
            renderModalFieldsToMainLabel();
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

      // After fields are added
      if (window.currentLabel) {
        renderModalFieldsToMainLabel();
      }
    }






/*
    async function saveModalFields() {

      const fieldRows = document.querySelectorAll('.modal-field-row'); // FIXED selector

      if (!fieldRows.length) {
        showToast("Add at least one field before saving", "warning");
        return;
      }

      const fieldNames = [];
      const fieldValues = [];
      const countings = [];
      const inputTypes = [];
      const keywordTypes = [];
      const keywordValueTypes = [];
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

        // IMPORTANT: send defaults so controller updates correctly
        inputTypes.push("manual");
        keywordTypes.push("variable");
        keywordValueTypes.push("variable");
      }

      const payload = {
        modelname: currentModelName,
        user_id: currentUserId,
        field_name: fieldNames.join(','),
        field_value: fieldValues.join(','),
        counting: countings.join(','),
        input_type: inputTypes.join(','),
        keyword_type: keywordTypes.join(','),
        keyword_value_type: keywordValueTypes.join(',')
      };

      try {

        const csrfMeta = document.querySelector('meta[name="csrf-token"]');

        const res = await fetch("<?= site_url('items/saveFields') ?>", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest",
            ...(csrfMeta ? {
              "X-CSRF-TOKEN": csrfMeta.content
            } : {})
          },
          body: JSON.stringify(payload)
        });

        const data = await res.json();

        if (data.status === "success") {

          showToast("Sticker form saved");

          if (window.currentLabel) {
            renderModalFieldsToMainLabel();
          }

        } else {
          showToast(data.message || "Save failed", "error");
        }

      } catch (err) {
        console.error("Save error:", err);
        showToast("Server error while saving", "error");
      }
    }
    */
    
    
    
    
     async function saveModalFields() {

  const fieldRows = document.querySelectorAll('.modal-field-row');

  if (!fieldRows.length) {
    showToast("Add at least one field before saving", "warning");
    return;
  }

  const fieldNames = [];
  const fieldValues = [];
  const countings = [];
  const inputTypes = [];
  const keywordTypes = [];
  const keywordValueTypes = [];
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

    inputTypes.push("manual");
    keywordTypes.push("variable");
    keywordValueTypes.push("variable");
  }

  const payload = {
    modelname: currentModelName,
    user_id: currentUserId,
    field_name: fieldNames.join(','),
    field_value: fieldValues.join(','),
    counting: countings.join(','),
    input_type: inputTypes.join(','),
    keyword_type: keywordTypes.join(','),
    keyword_value_type: keywordValueTypes.join(',')
  };

  try {

    const res = await fetch("<?= site_url('items/saveFields') ?>", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
        "X-CSRF-TOKEN": "<?= csrf_hash() ?>"
      },
      body: JSON.stringify(payload)
    });

    const data = await res.json();

    if (data.status === "success") {

      showToast("Sticker form saved");

      if (window.currentLabel) {
        renderModalFieldsToMainLabel();
      }

    } else {
      showToast(data.message || "Save failed", "error");
    }

  } catch (err) {
    console.error("Save error:", err);
    showToast("Server error while saving", "error");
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
                                <div class="c-q_head">
                                  <span id="span-bar">Count</span>
                                  <span>QR</span>
                                </div>
                              `;
        heading.style.margin = '15px 0 6px 0';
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
                          <div class="field-rows">
                              <input type="text"
                                    class="modal-field-name form-control"
                                    placeholder="Field Name"
                                    value="${safeName}"
                                    style="flex:0.6; min-width:120px; max-width:160px; padding:7px 10px; background:${nameBg};">

                              <input type="text"
                                    class="modal-field-value form-control"
                                    placeholder="Field Value"
                                    value="${safeValue}"
                                    style="flex:1.2; min-width:100px; max-width:150px; padding:7px 10px; background:${valueBg};">

                              <input type="text"
                                    class="modal-field-counting form-control"
                                    value="${counting}"
                                    style="flex:0.4; width:30px; padding:7px 7px; text-align:center; background:${valueBg};">

                              <input type="checkbox"
                                    class="count-step-checkbox"
                                    title="Count-step"
                                    style="transform:scale(1.2); cursor:pointer;">

                              <input type="checkbox"
                                    class="qr-include-checkbox"
                                    title="Include Value in QR"
                                    style="transform:scale(1.2); cursor:pointer;">
                            </div>
                        `;

      modalFieldsContainer.appendChild(row);


    }

    function renderModalFieldsToMainLabel() {

      if (!window.currentLabel) return;
      if (!modalFieldsContainer) return;

      const labelGroup = document.getElementById("labelGroup");
      if (!labelGroup) return;

      // Remove all text except boundary
      const existingTexts = labelGroup.querySelectorAll("text");
      existingTexts.forEach(t => t.remove());

      window.currentLabel.elements = [];

      const fieldRows = modalFieldsContainer.querySelectorAll('.form-group');
      if (!fieldRows.length) return;

      let currentY = 4; // Start 4mm from top
      const lineSpacing = 6; // 6mm vertical spacing

      fieldRows.forEach((row, idx) => {

        const fieldName = row.querySelector('.modal-field-name')?.value?.trim() || '';
        const fieldValue = row.querySelector('.modal-field-value')?.value?.trim() || '';

        if (!fieldValue) return;

        const isTitle = fieldName.toLowerCase() === 'title';

        const text = isTitle ?
          fieldValue :
          `${fieldName}: ${fieldValue}`;

        addTextElement(
          text,
          4, // 4mm left padding
          currentY,
          isTitle ? 5 : 4,
          `field_${idx}`
        );

        currentY += lineSpacing;
      });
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

      setTimeout(() => {
        if (window.currentLabel) {
          renderModalFieldsToMainLabel();
          renderDefaultProductAndModel();
          addDefaultProductAndModelFields();
        }
      }, 50);
    }

    //Add Product Name + Model Name by default
    function addDefaultProductAndModelFields() {

      if (!modalFieldsContainer) return;

      const productName = document.getElementById("productName")?.value?.trim() || '';
      const modelVal = document.getElementById("modelInput")?.value?.trim() || '';

      //  Check if there are already real user fields
      const existingRows = modalFieldsContainer.querySelectorAll('.modal-field-row');

      // If there are already fields, DO NOTHING
      if (existingRows.length > 0) {
        return;
      }

      // If no fields exist → add defaults
      if (productName) {
        addModalField('Title', productName);
      }

      if (modelVal) {
        addModalField('Model', modelVal);
      }

      // Sync to SVG if label exists
      if (window.currentLabel) {
        renderModalFieldsToMainLabel();
      }
    }
    //PAGE LOAD FLOW (CORRECT ORDER)
    window.addEventListener("DOMContentLoaded", async () => {

      openModal();
      // Load modal form first
      await fetchStickerForm();

      // Add default product/model fields
      addDefaultProductAndModelFields();

    });








    /* <<<<<<<<<<<<<<<<<<<<<<<<<<     DESIGN ENGINE CORE  >>>>>>>>>>>>>>>>>>>>>>>>>>>>>*/

    const SVG_NS = "http://www.w3.org/2000/svg";

    /* ---------- CENTRAL STATE ---------- */

    window.DesignState = {
      selected: [],
      hover: null,
      elements: {},
      history: [],
      redoStack: [],
      snapping: true,
      gridSize: 1, // 1mm
      snapThreshold: 1.2
    };

    /* ---------- ID GENERATOR ---------- */

    function generateId(prefix = "el") {
      return prefix + "_" + Math.random().toString(36).substr(2, 9);
    }

    /* ---------- CREATE WRAPPER GROUP ---------- */

    function createDesignElement(type, xMM, yMM) {

      const g = document.createElementNS(SVG_NS, "g");

      const id = generateId(type);

      g.setAttribute("class", "design-element");
      g.setAttribute("data-id", id);
      g.setAttribute("data-type", type);
      g.setAttribute("data-rotation", "0");
      g.setAttribute("data-scale", "1");
      g.setAttribute("transform", `translate(${xMM}, ${yMM})`);

      DesignState.elements[id] = {
        id,
        type,
        x: xMM,
        y: yMM,
        rotation: 0,
        scale: 1
      };

      return g;
    }

    /* ---------- UPDATE POSITION ---------- */

    function updateElementPosition(el, xMM, yMM) {

      el.setAttribute("transform", `translate(${xMM}, ${yMM})`);

      const id = el.getAttribute("data-id");

      if (DesignState.elements[id]) {
        DesignState.elements[id].x = xMM;
        DesignState.elements[id].y = yMM;
      }
    }

    /* ---------- GET BOUNDING BOX IN MM ---------- */

    function getElementBBox(el) {
      const box = el.getBBox();
      return {
        x: box.x,
        y: box.y,
        width: box.width,
        height: box.height,
        centerX: box.x + box.width / 2,
        centerY: box.y + box.height / 2
      };
    }














    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<  SVG ENGINE  >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>


    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<  TEXT RENDER  >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    function addTextElement(text, xMM, yMM, fontSizeMM = 4, customId = "") {

      const labelGroup = document.getElementById("labelGroup");
      if (!labelGroup) return;

      const wrapper = createDesignElement("text", xMM, yMM);

      if (customId) wrapper.setAttribute("data-id", customId);

      const textEl = document.createElementNS(SVG_NS, "text");

      textEl.setAttribute("x", 0);
      textEl.setAttribute("y", 0);
      textEl.setAttribute("font-size", fontSizeMM);
      textEl.setAttribute("font-family", "Arial");
      textEl.setAttribute("fill", "#000");
      textEl.setAttribute("dominant-baseline", "hanging");

      textEl.textContent = text;

      wrapper.appendChild(textEl);
      labelGroup.appendChild(wrapper);
    }


    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<< SVG QR (VECTOR)  >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    /* DOM HELPER*/
    const $ = (id) => document.getElementById(id);

    /* QR SIZE GETTER  */
    function getQrSizeMm() {
      const el = $("qrSizeInput");
      const value = parseFloat(el?.value);
      return Number.isFinite(value) ? value : 12;
    }

    /*  BUILD QR CONTENT (PURE) */
    function buildQRContent(nodeIdOverride = null, countIndex = null) {

      const nodeId = nodeIdOverride || $("nodeDropdown")?.value?.trim();
      if (!nodeId) return null;

      const model = $("modelInput")?.value?.trim() || "";

      let content = `EF/${model}/${nodeId}`;

      const rows = document.querySelectorAll(
        "#modalFieldsContainer .modal-field-row"
      );

      rows.forEach(row => {

        const include = row.querySelector(".qr-include-checkbox");
        if (!include?.checked) return;

        const name = row.querySelector(".modal-field-name")?.value?.trim();
        let value = row.querySelector(".modal-field-value")?.value?.trim();

        if (!name || !value) return;

        // Batch counting support
        if (countIndex !== null) {
          const countCb = row.querySelector(".count-step-checkbox");
          const startVal = parseInt(
            row.querySelector(".modal-field-counting")?.value || 0,
            10
          );

          if (countCb?.checked && Number.isFinite(startVal)) {
            value = startVal + countIndex;
          }
        }

        content += `/${name}:${value}`;
      });

      return content;
    }

    /* REMOVE QR */
    function removeQR() {

      const labelGroup = $("labelGroup");
      if (!labelGroup) return;

      labelGroup
        .querySelectorAll('[data-type="qr"], [data-type="qr-center"]')
        .forEach(el => el.remove());

      if (window.currentLabel) {
        window.currentLabel.elements =
          window.currentLabel.elements.filter(e => e.type !== "qr");
      }
    }

    function renderQR(data, sizeMM, targetGroup = null) {

      if (!window.currentLabel) return;

      const parentGroup = targetGroup || $("labelGroup");
      if (!parentGroup) return;

      if (!targetGroup) removeQR();

      const margin = 4;
      const quietZone = 4;

      /* Detect width correctly */
      let baseWidth = window.currentLabel.width;

      if (targetGroup && targetGroup.hasAttribute("data-width-mm")) {
        baseWidth = parseFloat(targetGroup.getAttribute("data-width-mm"));
      }

      const xMM = baseWidth - sizeMM - margin;
      const yMM = margin;

      const qr = qrcode(0, "H");
      qr.addData(data);
      qr.make();

      const moduleCount = qr.getModuleCount();
      const totalModules = moduleCount + quietZone * 2;
      const cellSize = sizeMM / totalModules;

      const svgNS = "http://www.w3.org/2000/svg";

      /* ---------- WRAPPER (IMPORTANT) ---------- */
      const wrapper = createDesignElement("qr", xMM, yMM);
      //  STORE DATA PROPERLY ON WRAPPER
      wrapper.dataset.type = "qr";
      wrapper.dataset.value = data; // VERY IMPORTANT
      wrapper.dataset.size = sizeMM;
      wrapper.dataset.ef = "true"; // because EF logo is always added
      wrapper.dataset.efText = "EF";

      /* ---------- QR SVG ---------- */
      const svg = document.createElementNS(svgNS, "svg");

      svg.setAttribute("width", sizeMM);
      svg.setAttribute("height", sizeMM);
      svg.setAttribute("viewBox", `0 0 ${sizeMM} ${sizeMM}`);
      svg.setAttribute("shape-rendering", "crispEdges");

      /* Background */
      const bg = document.createElementNS(svgNS, "rect");
      bg.setAttribute("width", sizeMM);
      bg.setAttribute("height", sizeMM);
      bg.setAttribute("fill", "#fff");
      svg.appendChild(bg);

      /* Modules */
      for (let r = 0; r < moduleCount; r++) {
        for (let c = 0; c < moduleCount; c++) {

          if (!qr.isDark(r, c)) continue;

          const rect = document.createElementNS(svgNS, "rect");
          rect.setAttribute("x", (c + quietZone) * cellSize);
          rect.setAttribute("y", (r + quietZone) * cellSize);
          rect.setAttribute("width", cellSize);
          rect.setAttribute("height", cellSize);
          rect.setAttribute("fill", "#000");

          svg.appendChild(rect);
        }
      }

      wrapper.appendChild(svg);

      /* ---------- CENTER LOGO (INSIDE WRAPPER) ---------- */

      const logoSize = sizeMM * 0.22;

      const knockout = document.createElementNS(svgNS, "circle");
      knockout.setAttribute("cx", sizeMM / 2);
      knockout.setAttribute("cy", sizeMM / 2);
      knockout.setAttribute("r", logoSize / 2);
      knockout.setAttribute("fill", "#fff");

      const text = document.createElementNS(svgNS, "text");
      text.setAttribute("x", sizeMM / 2);
      text.setAttribute("y", sizeMM / 2);
      text.setAttribute("text-anchor", "middle");
      text.setAttribute("dominant-baseline", "middle");
      text.setAttribute("font-size", logoSize * 0.45);
      text.setAttribute("font-weight", "bold");
      text.setAttribute("fill", "#000");
      text.textContent = "EF";

      wrapper.appendChild(knockout);
      wrapper.appendChild(text);

      parentGroup.appendChild(wrapper);

      if (!targetGroup) {
        window.currentLabel.elements.push({
          type: "qr",
          value: data,
          x: xMM,
          y: yMM,
          size: sizeMM
        });
      }
    }

    /* Valida QR capacityt  */
    function validateQRCapacity(data, sizeMM) {

      try {

        const qr = qrcode(0, "H"); // use M instead of H (less dense)
        qr.addData(data);
        qr.make();

        const moduleCount = qr.getModuleCount();

        const QUIET_ZONE = 4; // ISO standard
        const totalModules = moduleCount + (QUIET_ZONE * 2);

        const moduleSizeMM = sizeMM / totalModules;

        //  Optimized safe value
        const MIN_MODULE_MM = 0.28;

        if (moduleSizeMM < MIN_MODULE_MM) {

          const requiredSize = totalModules * MIN_MODULE_MM;

          return {
            valid: false,
            requiredSize: requiredSize.toFixed(2)
          };
        }

        return {
          valid: true
        };

      } catch (err) {
        return {
          valid: false
        };
      }
    }

    /* LIVE UPDATE CONTROLLER  */
    function updateQRLive() {

      if (!window.currentLabel) return;

      const nodeId = $("nodeDropdown")?.value?.trim();

      if (!nodeId) {
        removeQR();
        return;
      }

      const content = buildQRContent();
      if (!content) {
        removeQR();
        return;
      }

      const size = getQrSizeMm();

      const validation = validateQRCapacity(content, size);

      if (!validation.valid) {

        removeQR();

        if (validation.error) {
          showToast("QR data too large for capacity", "error");
        } else {
          showToast(
            `QR too dense. Increase size to at least ${validation.requiredSize} mm`,
            "warning"
          );
        }

        return;
      }

      renderQR(content, size);
    }

    /* BATCH SUPPORT  */
    function renderQRForBatch(nodeId, countIndex = 0) {

      if (!window.currentLabel) return;

      const content = buildQRContent(nodeId, countIndex);
      if (!content) return;

      const size = getQrSizeMm();
      renderQR(content, size);
    }

    /* FETCH NODE IDS  */
    async function fetchNodeIds(modelname) {

      const dropdown = $("nodeDropdown");
      if (!dropdown) return;

      try {

        const response = await fetch(
          `/index.php/items/getNodeId?modelname=${encodeURIComponent(modelname)}`
        );

        const data = await response.json();

        dropdown.innerHTML = '<option value="">--Select Node ID--</option>';

        if (data?.status === "success" && Array.isArray(data.node_ids)) {

          data.node_ids.forEach(id => {
            const opt = document.createElement("option");
            opt.value = id;
            opt.textContent = id;
            dropdown.appendChild(opt);
          });

        }

      } catch (err) {
        console.error("Node ID fetch failed:", err);
      }
    }

    /*  INITIALIZATION */
    document.addEventListener("DOMContentLoaded", function() {

      const modelname = "<?= $modelname ?>";

      fetchNodeIds(modelname);

      const nodeDropdown = $("nodeDropdown");
      const nodeInput = $("Nodeinput");
      const qrSizeInput = $("qrSizeInput");
      const modalContainer = $("modalFieldsContainer");

      nodeDropdown?.addEventListener("change", function() {
        if (nodeInput) nodeInput.value = this.value || '';
        updateQRLive();
      });

      qrSizeInput?.addEventListener("change", updateQRLive);

      modalContainer?.addEventListener("change", function(e) {
        if (e.target.classList.contains("qr-include-checkbox")) {
          updateQRLive();
        }
      });

      modalContainer?.addEventListener("input", function(e) {
        if (
          e.target.classList.contains("modal-field-name") ||
          e.target.classList.contains("modal-field-value")
        ) {
          updateQRLive();
        }
      });

    });



    //<<<<<<<<<<<<<<<<<<<<<<<<<<<  SVG BARCODE (VECTOR)   >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    /*  BARCODE ENGINE – SVG + MM BASED */

    function renderBarcode(value, format, widthMM, heightMM, targetGroup = null) {

      if (!window.currentLabel) return;

      const labelGroup = targetGroup || $("labelGroup");
      if (!labelGroup) return;

      if (!targetGroup) removeBarcode();

      const OUTER_MARGIN_MM = 4;
      const QUIET_ZONE_MM = 2;

      /*  FIX: detect correct height */
      let baseHeight = window.currentLabel.height;

      if (targetGroup && targetGroup.hasAttribute("data-height-mm")) {
        baseHeight = parseFloat(targetGroup.getAttribute("data-height-mm"));
      }

      const xMM = OUTER_MARGIN_MM;
      const yMM = baseHeight - heightMM - OUTER_MARGIN_MM;

      const svgNS = "http://www.w3.org/2000/svg";

      const tempSvg = document.createElementNS(svgNS, "svg");

      JsBarcode(tempSvg, value, {
        format,
        width: 1,
        height: 10,
        displayValue: false,
        margin: 0
      });

      const bars = tempSvg.querySelectorAll("rect");
      if (!bars.length) {
        showToast("Barcode generation failed", "error");
        return;
      }

      let maxRight = 0;
      bars.forEach(bar => {
        const x = parseFloat(bar.getAttribute("x"));
        const w = parseFloat(bar.getAttribute("width"));
        const right = x + w;
        if (right > maxRight) maxRight = right;
      });

      const intrinsicUnits = maxRight;
      const usableWidth = widthMM - (QUIET_ZONE_MM * 2);

      const PRINTER_DPI = 203;
      const DOT_MM = 25.4 / PRINTER_DPI;
      const MIN_MODULE_MM = DOT_MM * 2;

      const moduleWidthMM = usableWidth / intrinsicUnits;

      if (moduleWidthMM < MIN_MODULE_MM) {
        showToast("Barcode too dense for label width", "warning");
        return;
      }

      const svg = document.createElementNS(svgNS, "svg");

      svg.setAttribute("x", xMM);
      svg.setAttribute("y", yMM);
      svg.setAttribute("width", widthMM);
      svg.setAttribute("height", heightMM);
      svg.setAttribute("viewBox", `0 0 ${widthMM} ${heightMM}`);
      // svg.setAttribute("data-type", "barcode");
      // svg.setAttribute("data-value", value);
      // svg.setAttribute("data-format", format);
      svg.setAttribute("shape-rendering", "crispEdges");

      JsBarcode(svg, value, {
        format,
        width: moduleWidthMM,
        height: heightMM,
        displayValue: false,
        margin: QUIET_ZONE_MM
      });

      // labelGroup.appendChild(svg);
      const wrapper = createDesignElement("barcode", xMM, yMM);
      //  STORE DATA ON WRAPPER (NOT SVG)
      wrapper.dataset.type = "barcode";
      wrapper.dataset.value = value;
      wrapper.dataset.format = format;
      wrapper.dataset.width = widthMM;
      wrapper.dataset.height = heightMM;
      wrapper.appendChild(svg);
      labelGroup.appendChild(wrapper);

      if (!targetGroup) {
        window.currentLabel.elements.push({
          type: "barcode",
          value,
          format,
          x: xMM,
          y: yMM,
          width: widthMM,
          height: heightMM
        });
      }
    }


    function removeBarcode() {

      const labelGroup = $("labelGroup");
      if (!labelGroup) return;

      labelGroup
        .querySelectorAll('[data-type="barcode"]')
        .forEach(el => el.remove());

      if (window.currentLabel) {
        window.currentLabel.elements =
          window.currentLabel.elements.filter(e => e.type !== "barcode");
      }
    }


    /*  BARCODE DENSITY VALIDATOR Prevents unreadable ultra-dense codes  */

    function validateBarcodeDensity(value, format, widthMM) {

      try {

        const svgNS = "http://www.w3.org/2000/svg";
        const tempSvg = document.createElementNS(svgNS, "svg");

        JsBarcode(tempSvg, value, {
          format: format,
          width: 1,
          height: 10,
          displayValue: false,
          margin: 0
        });

        const bars = tempSvg.querySelectorAll("rect");
        if (!bars.length) {
          return {
            valid: false
          };
        }

        let totalUnits = 0;
        bars.forEach(bar => {
          totalUnits += parseFloat(bar.getAttribute("width"));
        });

        const QUIET_ZONE_MM = 2;
        const usableWidth = widthMM - (QUIET_ZONE_MM * 2);

        const moduleWidthMM = usableWidth / totalUnits;

        const MIN_MODULE_MM = 0.26; // 203 DPI safe threshold

        if (moduleWidthMM < MIN_MODULE_MM) {
          return {
            valid: false,
            reason: "too_dense"
          };
        }

        return {
          valid: true
        };

      } catch (err) {
        return {
          valid: false
        };
      }
    }


    function generateSVGBarcode() {

      if (!window.currentLabel) {
        showToast("Create label first", "warning");
        return;
      }

      const value = $("barcodeValue")?.value?.trim();
      const type = $("barcodeType")?.value;

      if (!value || !type) {
        showToast("Enter barcode value", "warning");
        return;
      }

      const validation = validateBarcode(value, type);
      if (validation !== true) {
        showToast(validation, "error");
        return;
      }

      const sizeConfig = getBarcodeSizeConfig();

      const widthMM = window.currentLabel.width - 8; // 4mm margin both sides
      const heightMM = sizeConfig.heightMM;

      renderBarcode(value, type, widthMM, heightMM);
    }

    /* BARCODE SIZE CONFIG (DEFAULT = SMALL) */
    function getBarcodeSizeConfig() {

      const size = $("barcodeSize")?.value || "small"; // default small

      switch (size) {

        case "large":
          return {
            heightMM: 16
          };

        case "xlarge":
          return {
            heightMM: 20
          };

        case "medium":
          return {
            heightMM: 12
          };
        case "verysmall":
          return {
            heightMM: 6
          }

        case "small":
        default:
          return {
            heightMM: 8
          }; // default small height
      }
    }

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


    $("includeBarcode")?.addEventListener("change", function() {

      const section = $("barcodeSection");

      if (this.value === "yes") {
        section?.classList.remove("hidden");
      } else {
        section?.classList.add("hidden");
        removeBarcode();
      }

    });


    //<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<   SAVE AND RESTORE    >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    // saving layout design 

    async function saveLayoutData() {

      try {

        if (!window.currentPrintPage) {
          showToast("Create print page first", "warning");
          return;
        }

        const allLabels = [];

        const labelGroups = document.querySelectorAll(
          '#printPageGroup > g#labelGroup, #printPageGroup > g[data-copy="true"]'
        );

        let labelIndex = 1;
        let copyIndex = 1; // separate counter for copies

        labelGroups.forEach(group => {

          const isMain = group.id === "labelGroup";

          const widthMM = parseFloat(
            group.getAttribute("data-width-mm")
          ) || window.currentLabel?.width || 0;

          const heightMM = parseFloat(
            group.getAttribute("data-height-mm")
          ) || window.currentLabel?.height || 0;

          const labelData = {
            labelNumber: labelIndex,
            type: isMain ? "main" : "copy",
            widthMM,
            heightMM,
            elements: []
          };

          let qrCount = 1;
          let barcodeCount = 1;
          let imageCount = 1;
          let textCount = 1;

          group.querySelectorAll(".design-element").forEach(el => {

            const type = el.dataset.type;

            const transform = el.transform.baseVal.consolidate();
            const matrix = transform ? transform.matrix : null;

            const elementData = {
              type,
              transform: {
                x: matrix ? matrix.e : 0,
                y: matrix ? matrix.f : 0,
                angle: parseFloat(el.dataset.rotation || 0),
                scaleX: 1,
                scaleY: 1
              }
            };

            /* ================= TEXT ================= */

            if (type === "text") {

              const textNode = el.querySelector("text");
              if (!textNode) return;

              elementData.id = isMain ?
                `txtl${textCount}` :
                `txtc${copyIndex}_${textCount}`;

              elementData.text = textNode.textContent || "";
              elementData.fontSize = parseFloat(textNode.getAttribute("font-size") || 4);
              elementData.fontFamily = textNode.getAttribute("font-family") || "Arial";
              elementData.fill = textNode.getAttribute("fill") || "#000000";

              elementData.bold = textNode.getAttribute("font-weight") === "bold";
              elementData.italic = textNode.getAttribute("font-style") === "italic";
              elementData.underline = textNode.getAttribute("text-decoration") === "underline";

              textCount++;
            }

            /* ================= QR ================= */

            if (type === "qr") {

              elementData.id = isMain ?
                `qrl${qrCount}` :
                `qrc${copyIndex}_${qrCount}`;

              elementData.value = el.dataset.value || "";
              elementData.size = parseFloat(el.dataset.size || 14);
              elementData.efEnabled = el.dataset.ef === "true";
              elementData.efText = el.dataset.efText || "EF";

              qrCount++;
            }

            /* ================= BARCODE ================= */

            if (type === "barcode") {

              elementData.id = isMain ?
                `bcl${barcodeCount}` :
                `bcc${copyIndex}_${barcodeCount}`;

              elementData.value = el.dataset.value || "";
              elementData.format = el.dataset.format || "code128";
              elementData.width = parseFloat(el.dataset.width || 40);
              elementData.height = parseFloat(el.dataset.height || 10);

              barcodeCount++;
            }

            /* ================= IMAGE ================= */

            if (type === "image") {

              const img = el.querySelector("image");
              if (!img) return;

              elementData.id = isMain ?
                `imgl${imageCount}` :
                `imgc${copyIndex}_${imageCount}`;

              elementData.src = img.getAttribute("href") || "";
              elementData.width = parseFloat(img.getAttribute("width") || 20);
              elementData.height = parseFloat(img.getAttribute("height") || 20);

              imageCount++;
            }

            labelData.elements.push(elementData);
          });

          allLabels.push(labelData);

          if (!isMain) copyIndex++;
          labelIndex++;
        });

        const snapshot = {
          version: 9,
          timestamp: Date.now(),
          printPage: {
            widthMM: currentPrintPage.width,
            heightMM: currentPrintPage.height
          },
          labels: allLabels
        };

        const payload = {
          modelname: currentModelName,
          user_id: currentUserId,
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

        const result = await res.json();

        if (result.status === "success") {
          showToast("Layout saved successfully", "success");
        } else {
          showToast("Save failed", "error");
        }

      } catch (err) {
        console.error("SAVE ERROR:", err);
        showToast("Unexpected save error", "error");
      }
    }



    // restore saved layout 
    document.addEventListener("DOMContentLoaded", function() {
      autoCheckAndRestore();
    });

    async function autoCheckAndRestore() {

      try {

        const res = await fetch(
          "<?= site_url('items/getFields') ?>?modelname=" +
          encodeURIComponent(currentModelName)
        );

        const data = await res.json();

        /* -----------------------------------------
           No record found
        ------------------------------------------ */

        if (data.status !== "success" || !data.fields?.length) {
          showToast("Create layout", "info");
          return;
        }

        const fullSnapshot = data.fields[0].full_snapshot;

        /* -----------------------------------------
           Snapshot NULL
        ------------------------------------------ */

        if (!fullSnapshot || fullSnapshot === "null") {
          showToast("Create layout", "info");
          return;
        }

        /* -----------------------------------------
           Snapshot EXISTS → RESTORE
        ------------------------------------------ */

        let snapshot;

        try {
          snapshot = JSON.parse(fullSnapshot);
        } catch (err) {
          console.error("Invalid snapshot JSON");
          showToast("Saved layout corrupted", "error");
          return;
        }

        if (!snapshot) {
          showToast("Create layout", "info");
          return;
        }

        /*  CALL YOUR EXISTING RESTORE */
        restoreLayout(snapshot);

        console.log("✅ Layout restored automatically");

      } catch (err) {

        console.error("AUTO RESTORE ERROR:", err);
        showToast("Failed to load layout", "error");

      }
    }

    // function restoreLayout(snapshot) {

    //   try {

    //     /* ===============================
    //        1️⃣ VALIDATION (POSTMAN SAFE)
    //     ================================ */

    //     if (!snapshot || typeof snapshot !== "object") {
    //       showToast("Invalid layout data", "error");
    //       return;
    //     }

    //     if (!snapshot.printPage || !Array.isArray(snapshot.labels)) {
    //       showToast("Incomplete layout data", "error");
    //       return;
    //     }

    //     const printPageGroup = document.getElementById("printPageGroup");
    //     if (!printPageGroup) {
    //       showToast("Print page container missing", "error");
    //       return;
    //     }

    //     DesignState.isRestoring = true;

    //     /* ===============================
    //        2️⃣ CLEAR OLD CONTENT
    //     ================================ */

    //     printPageGroup.innerHTML = "";
    //     window.__COPY_LABEL_COUNT__ = 0;
    //     window.__ALL_PRINT_PAGES__ = [];
    //     window.currentLabel = null;

    //     /* ===============================
    //        3️⃣ RESTORE PRINT PAGE
    //     ================================ */

    //     const PAGE_MARGIN = 10;

    //     const pageWidth = Number(snapshot.printPage.widthMM);
    //     const pageHeight = Number(snapshot.printPage.heightMM);

    //     window.currentPrintPage = {
    //       x: PAGE_MARGIN,
    //       y: PAGE_MARGIN,
    //       width: pageWidth,
    //       height: pageHeight
    //     };

    //     printPageGroup.setAttribute(
    //       "transform",
    //       `translate(${PAGE_MARGIN}, ${PAGE_MARGIN})`
    //     );

    //     const rect = document.createElementNS(SVG_NS, "rect");
    //     rect.setAttribute("x", 0);
    //     rect.setAttribute("y", 0);
    //     rect.setAttribute("width", pageWidth);
    //     rect.setAttribute("height", pageHeight);
    //     rect.setAttribute("fill", "#ffffff");
    //     rect.setAttribute("stroke", "#111827");
    //     rect.setAttribute("stroke-width", 0.4);
    //     rect.setAttribute("vector-effect", "non-scaling-stroke");
    //     rect.setAttribute("id", "printPageRect");

    //     printPageGroup.appendChild(rect);

    //     /* ===============================
    //        4️⃣ RESTORE LABELS
    //     ================================ */

    //     snapshot.labels.forEach((labelData, index) => {

    //       const isMain = labelData.type === "main";

    //       let labelGroup;

    //       if (isMain) {

    //         mainLabel(labelData.widthMM, labelData.heightMM);
    //         labelGroup = document.getElementById("labelGroup");

    //       } else {

    //         window.__COPY_LABEL_COUNT__++;
    //         const copyId = "copyLabel" + window.__COPY_LABEL_COUNT__;

    //         labelGroup = document.createElementNS(SVG_NS, "g");
    //         labelGroup.setAttribute("id", copyId);
    //         labelGroup.setAttribute("data-copy", "true");
    //         labelGroup.setAttribute("data-width-mm", labelData.widthMM);
    //         labelGroup.setAttribute("data-height-mm", labelData.heightMM);

    //         /* STACKING */
    //         const gapMM = 5;
    //         let translateY = 0;

    //         printPageGroup
    //           .querySelectorAll('[data-copy="true"]')
    //           .forEach(existing => {
    //             translateY +=
    //               parseFloat(existing.getAttribute("data-height-mm")) + gapMM;
    //           });

    //         labelGroup.setAttribute("transform", `translate(0, ${translateY})`);

    //         printPageGroup.appendChild(labelGroup);

    //         window.__ALL_PRINT_PAGES__.push({
    //           id: copyId,
    //           widthMM: labelData.widthMM,
    //           heightMM: labelData.heightMM
    //         });
    //       }

    //       /* ===============================
    //          5️⃣ RESTORE ELEMENTS
    //       ================================ */

    //       if (!Array.isArray(labelData.elements)) return;

    //       labelData.elements.forEach(el => {

    //         if (!el || !el.type) return;

    //         let wrapper;

    //         /* -------- TEXT -------- */
    //         if (el.type === "text") {

    //           wrapper = createDesignElement("text", 0, 0);

    //           const textEl = document.createElementNS(SVG_NS, "text");
    //           textEl.setAttribute("x", 0);
    //           textEl.setAttribute("y", 0);
    //           textEl.setAttribute("font-size", el.fontSize || 4);
    //           textEl.setAttribute("font-family", el.fontFamily || "Arial");
    //           textEl.setAttribute("fill", el.fill || "#000");
    //           textEl.setAttribute("dominant-baseline", "hanging");

    //           if (el.bold) textEl.setAttribute("font-weight", "bold");
    //           if (el.italic) textEl.setAttribute("font-style", "italic");
    //           if (el.underline) textEl.setAttribute("text-decoration", "underline");

    //           textEl.textContent = el.text || "";

    //           wrapper.appendChild(textEl);
    //           labelGroup.appendChild(wrapper);
    //         }

    //         /* -------- QR -------- */
    //         if (el.type === "qr") {

    //           renderQR(
    //             el.value || "",
    //             el.size || 12,
    //             labelGroup
    //           );

    //           wrapper = labelGroup.querySelector('[data-type="qr"]:last-of-type');
    //         }

    //         /* -------- BARCODE -------- */
    //         if (el.type === "barcode") {

    //           renderBarcode(
    //             el.value || "",
    //             el.format || "code128",
    //             el.width || 40,
    //             el.height || 10,
    //             labelGroup
    //           );

    //           wrapper = labelGroup.querySelector('[data-type="barcode"]:last-of-type');
    //         }

    //         /* -------- IMAGE -------- */
    //         if (el.type === "image") {

    //           wrapper = createDesignElement("image", 0, 0);

    //           const img = document.createElementNS(SVG_NS, "image");
    //           img.setAttribute("href", el.src || "");
    //           img.setAttribute("x", 0);
    //           img.setAttribute("y", 0);
    //           img.setAttribute("width", el.width || 20);
    //           img.setAttribute("height", el.height || 20);

    //           wrapper.appendChild(img);
    //           labelGroup.appendChild(wrapper);
    //         }

    //         /* -------- APPLY TRANSFORM -------- */
    //         if (wrapper && el.transform) {

    //           const t = el.transform;

    //           wrapper.setAttribute(
    //             "transform",
    //             `translate(${t.x || 0}, ${t.y || 0})
    //          rotate(${t.angle || 0})
    //          scale(${t.scaleX || 1}, ${t.scaleY || 1})`
    //           );
    //         }
    //       });

    //     });

    //     clearSelection();
    //     clearGuides();
    //     enableLabelInteraction();

    //     DesignState.isRestoring = false;

    //     showToast("Layout restored successfully", "success");

    //   } catch (err) {

    //     console.error("RESTORE ERROR:", err);
    //     showToast("Failed to restore layout", "error");
    //   }
    // }

    function restoreLayout(snapshot) {

      try {

        if (!snapshot || !snapshot.printPage || !Array.isArray(snapshot.labels)) {
          showToast("Invalid layout data", "error");
          return;
        }

        const printPageGroup = document.getElementById("printPageGroup");
        if (!printPageGroup) {
          showToast("Print page container missing", "error");
          return;
        }

        DesignState.isRestoring = true;

        printPageGroup.innerHTML = "";
        window.__COPY_LABEL_COUNT__ = 0;
        window.__ALL_PRINT_PAGES__ = [];
        window.currentLabel = null;

        /* ================= PRINT PAGE ================= */

        const PAGE_MARGIN = 10;

        const pageWidth = Number(snapshot.printPage.widthMM);
        const pageHeight = Number(snapshot.printPage.heightMM);

        window.currentPrintPage = {
          x: PAGE_MARGIN,
          y: PAGE_MARGIN,
          width: pageWidth,
          height: pageHeight
        };

        printPageGroup.setAttribute(
          "transform",
          `translate(${PAGE_MARGIN}, ${PAGE_MARGIN})`
        );

        const rect = document.createElementNS(SVG_NS, "rect");
        rect.setAttribute("x", 0);
        rect.setAttribute("y", 0);
        rect.setAttribute("width", pageWidth);
        rect.setAttribute("height", pageHeight);
        rect.setAttribute("fill", "#ffffff");
        rect.setAttribute("stroke", "#111827");
        rect.setAttribute("stroke-width", 0.4);
        rect.setAttribute("vector-effect", "non-scaling-stroke");
        rect.setAttribute("id", "printPageRect");

        printPageGroup.appendChild(rect);

        /* ================= LABELS ================= */

        snapshot.labels.forEach(labelData => {

          let labelGroup;

          if (labelData.type === "main") {

            mainLabel(labelData.widthMM, labelData.heightMM);
            labelGroup = document.getElementById("labelGroup");

          } else {

            window.__COPY_LABEL_COUNT__++;
            const copyId = "copyLabel" + window.__COPY_LABEL_COUNT__;

            labelGroup = document.createElementNS(SVG_NS, "g");
            labelGroup.setAttribute("id", copyId);
            labelGroup.setAttribute("data-copy", "true");
            labelGroup.setAttribute("data-width-mm", labelData.widthMM);
            labelGroup.setAttribute("data-height-mm", labelData.heightMM);

            printPageGroup.appendChild(labelGroup);
          }

          if (!labelGroup || !Array.isArray(labelData.elements)) return;

          labelData.elements.forEach(el => {

            let wrapper = null;

            /* TEXT */
            if (el.type === "text") {

              wrapper = createDesignElement("text", 0, 0);

              const textEl = document.createElementNS(SVG_NS, "text");
              textEl.setAttribute("x", 0);
              textEl.setAttribute("y", 0);
              textEl.setAttribute("font-size", el.fontSize || 4);
              textEl.setAttribute("font-family", el.fontFamily || "Arial");
              textEl.setAttribute("fill", el.fill || "#000");
              textEl.setAttribute("dominant-baseline", "hanging");

              if (el.bold) textEl.setAttribute("font-weight", "bold");
              if (el.italic) textEl.setAttribute("font-style", "italic");
              if (el.underline) textEl.setAttribute("text-decoration", "underline");

              textEl.textContent = el.text || "";

              wrapper.appendChild(textEl);
              labelGroup.appendChild(wrapper);
            }

            /* QR */
            if (el.type === "qr") {
              wrapper = renderQR(
                el.value || "",
                el.size || 12,
                labelGroup
              );
            }

            /* BARCODE */
            if (el.type === "barcode") {
              wrapper = renderBarcode(
                el.value || "",
                el.format || "code128",
                el.width || 40,
                el.height || 10,
                labelGroup
              );
            }

            /* IMAGE */
            if (el.type === "image") {

              wrapper = createDesignElement("image", 0, 0);

              const img = document.createElementNS(SVG_NS, "image");
              img.setAttribute("href", el.src || "");
              img.setAttribute("x", 0);
              img.setAttribute("y", 0);
              img.setAttribute("width", el.width || 20);
              img.setAttribute("height", el.height || 20);

              wrapper.appendChild(img);
              labelGroup.appendChild(wrapper);
            }

            /* APPLY TRANSFORM SAFELY */
            if (wrapper && el.transform) {

              const t = el.transform;

              wrapper.setAttribute(
                "transform",
                `translate(${t.x || 0}, ${t.y || 0})
             rotate(${t.angle || 0})
             scale(${t.scaleX || 1}, ${t.scaleY || 1})`
              );
            }
          });

        });

        clearSelection();
        clearGuides();
        enableLabelInteraction();

        DesignState.isRestoring = false;

        showToast("Layout restored successfully", "success");

      } catch (err) {

        console.error("RESTORE ERROR:", err);
        showToast("Failed to restore layout", "error");
      }
    }










    // <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<  COPY LABEL SCRIPT >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    const copyLabelBtn = document.getElementById('copyLabelBtn');
    const copyLabelModal = document.getElementById('copyLabelModal');
    const confirmCopyLabel = document.getElementById('confirmCopyLabel');
    const cancelCopyLabel = document.getElementById('cancelCopyLabel');
    const copyLabelWidth = document.getElementById('copyLabelWidth');
    const copyLabelHeight = document.getElementById('copyLabelHeight');

    copyLabelBtn.addEventListener("click", () => {

      if (!window.currentLabel) {
        showToast("Create a label first", "warning");
        return;
      }

      copyLabelWidth.value = "";
      copyLabelHeight.value = "";

      copyLabelModal.style.display = "flex";
    });

    cancelCopyLabel.addEventListener('click', () => {
      copyLabelModal.style.display = 'none';
    });


    confirmCopyLabel.addEventListener("click", () => {

      const newWidthMM = parseFloat(copyLabelWidth.value);
      const newHeightMM = parseFloat(copyLabelHeight.value);

      if (isNaN(newWidthMM) || isNaN(newHeightMM) || newWidthMM <= 0 || newHeightMM <= 0) {
        showToast("Enter valid dimensions in mm", "warning");
        return;
      }

      if (!window.currentLabel) {
        showToast("No label available to copy", "error");
        return;
      }

      const originalGroup = document.getElementById("labelGroup");
      const printPageGroup = document.getElementById("printPageGroup");

      if (!originalGroup || !printPageGroup) {
        showToast("Print page not initialized", "error");
        return;
      }

      /* Unique ID */
      window.__COPY_LABEL_COUNT__ = (window.__COPY_LABEL_COUNT__ || 0) + 1;
      const copyId = "copyLabel" + window.__COPY_LABEL_COUNT__;

      /* Deep Clone */
      const clone = originalGroup.cloneNode(true);

      clone.setAttribute("id", copyId);
      clone.setAttribute("data-copy", "true");
      clone.setAttribute("data-width-mm", newWidthMM);
      clone.setAttribute("data-height-mm", newHeightMM);

      clone.removeAttribute("transform");

      /* ------------------------------- */
      /* 1️⃣ UPDATE BOUNDARY RECT SIZE  */
      /* ------------------------------- */

      const boundaryRect = clone.querySelector("rect");

      if (boundaryRect) {
        boundaryRect.setAttribute("width", newWidthMM);
        boundaryRect.setAttribute("height", newHeightMM);
      }

      /* ------------------------------- */
      /* 2️⃣ SAFE UNIFORM GROUP SCALING */
      /* ------------------------------- */

      const originalWidth = window.currentLabel.width;
      const originalHeight = window.currentLabel.height;

      const scaleX = newWidthMM / originalWidth;
      const scaleY = newHeightMM / originalHeight;

      const uniformScale = Math.min(scaleX, scaleY);

      /* Auto Vertical Stack */
      const gapMM = 2;
      let translateY = 0;

      printPageGroup.querySelectorAll('[data-copy="true"]').forEach(copy => {
        translateY += parseFloat(copy.getAttribute("data-height-mm")) + gapMM;
      });

      /* Apply translate FIRST, then scale */
      clone.setAttribute(
        "transform",
        `translate(0, ${translateY}) scale(${uniformScale})`
      );

      printPageGroup.appendChild(clone);

      /* ------------------------------- */
      /* 3️⃣ STORE FOR ZPL EXPORT       */
      /* ------------------------------- */

      window.__ALL_PRINT_PAGES__ = window.__ALL_PRINT_PAGES__ || [];

      window.__ALL_PRINT_PAGES__.push({
        id: copyId,
        widthMM: newWidthMM,
        heightMM: newHeightMM,
        scale: uniformScale
      });

      copyLabelModal.style.display = "none";

      showToast(copyId + " created successfully");

      enableLabelInteraction();
    });













    // <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<   QR info modal    >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>

    /*    QR INFO MODAL (LIVE DATA)   */
    document.getElementById("showQRDataBtn")?.addEventListener("click", () => {

      if (!window.currentLabel) {
        showToast("Label not initialized", "warning");
        return;
      }

      const nodeId = $("nodeDropdown")?.value?.trim();

      if (!nodeId) {
        showToast("Select Node ID first", "warning");
        return;
      }

      const content = buildQRContent();

      if (!content) {
        showToast("QR not generated", "warning");
        return;
      }

      /* Parse QR content safely Format: EF/model/node/field:value */

      const parts = content.split("/");

      let html = "<ul style='padding-left:20px;'>";

      // Base data
      html += `<li><strong>Prefix:</strong> ${parts[0]}</li>`;
      html += `<li><strong>Model:</strong> ${parts[1] || ""}</li>`;
      html += `<li><strong>Node ID:</strong> ${parts[2] || ""}</li>`;

      // Dynamic fields
      for (let i = 3; i < parts.length; i++) {

        const pair = parts[i];
        const split = pair.split(":");

        const key = split[0] || "";
        let value = split[1] || "";

        // DOM auto fallback if empty
        if (key.toLowerCase() === "dom" && !value) {
          const today = new Date();
          value = today.toLocaleDateString("en-GB");
        }

        html += `<li><strong>${key}:</strong> ${value}</li>`;
      }

      html += "</ul>";

      $("qrDataContent").innerHTML = html;
      $("qrDataModal").style.display = "block";
      $("modalOverlay").style.display = "block";
    });

    /*  CLOSE MODAL */
    $("closeQRDataModal")?.addEventListener("click", closeQRModal);
    $("modalOverlay")?.addEventListener("click", closeQRModal);

    function closeQRModal() {
      $("qrDataModal").style.display = "none";
      $("modalOverlay").style.display = "none";
    }







    //////////////////////////////////////////////////////////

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
    function addSelectedToLabel() {

      const type = $("imgType")?.value;

      if (!window.currentLabel) {
        showToast("Create label first", "warning");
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
          addImageToLabel(src);
        } else {
          convertMonoAndAdd(src);
        }

      });

      $("libraryOverlay")?.classList.add("hidden");
    }

    /*  ADD IMAGE TO LABEL PREVIEW  */
    // function addImageToLabel(src) {

    //   const labelGroup = $("labelGroup");
    //   if (!labelGroup) return;

    //   const svgNS = "http://www.w3.org/2000/svg";

    //   const image = document.createElementNS(svgNS, "image");

    //   const defaultWidthMM = 20; // safe default size
    //   const defaultHeightMM = 20;

    //   const xMM = 10;
    //   const yMM = 10;

    //   image.setAttribute("href", src);
    //   image.setAttribute("x", xMM);
    //   image.setAttribute("y", yMM);
    //   image.setAttribute("width", defaultWidthMM);
    //   image.setAttribute("height", defaultHeightMM);
    //   image.setAttribute("data-type", "image");

    //   labelGroup.appendChild(image);

    //   window.currentLabel.elements.push({
    //     type: "image",
    //     src: src,
    //     x: xMM,
    //     y: yMM,
    //     width: defaultWidthMM,
    //     height: defaultHeightMM
    //   });

    //   showToast("Image added");
    // }
    function addImageToLabel(src) {

      if (!window.currentLabel) return;

      const labelGroup = $("labelGroup");
      if (!labelGroup) return;

      const SVG_NS = "http://www.w3.org/2000/svg";

      const defaultWidthMM = 20;
      const defaultHeightMM = 20;

      const xMM = 10;
      const yMM = 10;

      /* ---------- WRAPPER (IMPORTANT) ---------- */
      const wrapper = createDesignElement("image", xMM, yMM);

      /* ---------- IMAGE ELEMENT ---------- */
      const image = document.createElementNS(SVG_NS, "image");

      image.setAttribute("href", src);
      image.setAttribute("x", 0); // ALWAYS 0 inside wrapper
      image.setAttribute("y", 0); // ALWAYS 0 inside wrapper
      image.setAttribute("width", defaultWidthMM);
      image.setAttribute("height", defaultHeightMM);

      wrapper.appendChild(image);
      labelGroup.appendChild(wrapper);

      /* ---------- MODEL SAVE ---------- */
      window.currentLabel.elements.push({
        type: "image",
        src: src,
        x: xMM,
        y: yMM,
        width: defaultWidthMM,
        height: defaultHeightMM
      });

      showToast("Image added");
    }

    /*  MONOCHROME CONVERSION */
    function convertMonoAndAdd(src) {

      const img = new Image();
      img.crossOrigin = "anonymous";

      img.onload = function() {

        const canvas = document.createElement("canvas");
        canvas.width = img.width;
        canvas.height = img.height;

        const ctx = canvas.getContext("2d");
        ctx.drawImage(img, 0, 0);

        const data = ctx.getImageData(0, 0, canvas.width, canvas.height);

        for (let i = 0; i < data.data.length; i += 4) {
          const avg = (data.data[i] + data.data[i + 1] + data.data[i + 2]) / 3;
          data.data[i] = data.data[i + 1] = data.data[i + 2] = avg;
        }

        ctx.putImageData(data, 0, 0);

        const monoURL = canvas.toDataURL("image/png");

        addImageToLabel(monoURL);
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


  <!-- <<<<<<<<<<<<  selection and drag  >>>>>>>>>>>>>>>>>> -->
  <script>
    /*  PROFESSIONAL SVG INTERACTION ENGINE  */

    const selectionLayer = document.getElementById("selectionLayer");



    /* LABEL REGISTRATION  */

    function getAllLabels() {
      const labels = [];

      const main = document.getElementById("labelGroup");
      if (main) {
        main.classList.add("design-label");
        main.style.pointerEvents = "all";
        labels.push(main);
      }

      document.querySelectorAll('[data-copy="true"]').forEach(g => {
        g.classList.add("design-label");
        g.style.pointerEvents = "all";
        labels.push(g);
      });

      return labels;
    }

    /*  STATE  */

    DesignState.selected = [];
    DesignState.dragging = false;
    DesignState.editing = false;
    DesignState.rectSelecting = false;
    DesignState.dragOffsets = new Map();




    DesignState.pendingTarget = null;
    DesignState.mouseDownPoint = null;
    DesignState.dragThreshold = 2; // mm in SVG space
    DesignState.activeMode = null; // "drag" | "rect"

    /* SVG POINT  */

    function svgPoint(evt) {
      const pt = workspaceSvg.createSVGPoint();
      pt.x = evt.clientX;
      pt.y = evt.clientY;
      return pt.matrixTransform(workspaceSvg.getScreenCTM().inverse());
    }

    /* SELECTION  */

    function clearSelection() {
      DesignState.selected = [];
      selectionLayer.innerHTML = "";
    }

    function selectItems(items) {
      DesignState.selected = items;
      renderSelection();
    }

    /*  SELECTION BOX RENDER */

    function renderSelection() {
      selectionLayer.innerHTML = "";
      if (!DesignState.selected.length) return;

      const svgRect = workspaceSvg.getBoundingClientRect();
      const scaleX = workspaceSvg.viewBox.baseVal.width / svgRect.width;
      const scaleY = workspaceSvg.viewBox.baseVal.height / svgRect.height;

      DesignState.selected.forEach(el => {
        const box = el.getBoundingClientRect();

        const x = (box.left - svgRect.left) * scaleX;
        const y = (box.top - svgRect.top) * scaleY;
        const w = box.width * scaleX;
        const h = box.height * scaleY;

        const r = document.createElementNS(SVG_NS, "rect");
        r.setAttribute("x", x);
        r.setAttribute("y", y);
        r.setAttribute("width", w);
        r.setAttribute("height", h);
        r.setAttribute("fill", "none");
        r.setAttribute("stroke", "#6366F1");
        r.setAttribute("stroke-width", "0.6");
        r.setAttribute("vector-effect", "non-scaling-stroke");

        selectionLayer.appendChild(r);
      });

      if (
        DesignState.selected.length === 1 &&
        DesignState.selected[0].classList.contains("design-element")
      ) {
        renderTransformHandles();
      }
    }

    /* DRAG START  */
    // function startDrag(e) {

    //   DesignState.dragging = true;
    //   DesignState.dragStart = svgPoint(e);
    //   DesignState.dragOffsets.clear();

    //   DesignState.selected.forEach(el => {

    //     /* ---- LABEL ---- */
    //     if (el.classList.contains("design-label")) {
    //       const t = el.transform.baseVal.consolidate();
    //       const tx = t ? t.matrix.e : 0;
    //       const ty = t ? t.matrix.f : 0;

    //       DesignState.dragOffsets.set(el, {
    //         x: tx,
    //         y: ty
    //       });
    //     }

    //     /* ---- ELEMENT (GENERIC SAFE) ---- */
    //     if (el.classList.contains("design-element")) {

    //       const t = el.transform.baseVal.consolidate();
    //       const tx = t ? t.matrix.e : 0;
    //       const ty = t ? t.matrix.f : 0;

    //       DesignState.dragOffsets.set(el, {
    //         x: tx,
    //         y: ty
    //       });
    //     }
    //   });
    // }
    function startDrag(e) {

      DesignState.dragging = true;
      DesignState.dragStart = svgPoint(e);
      DesignState.dragOffsets.clear();

      DesignState.selected.forEach(el => {

        const t = el.transform.baseVal.consolidate();

        const matrix = t ?
          t.matrix :
          workspaceSvg.createSVGMatrix();

        DesignState.dragOffsets.set(el, {
          matrix: matrix
        });

      });
    }



    DesignState.rectContainer = null; // boundary container for rectangle
    /* MOUSE DOWN  */
    // workspaceSvg.addEventListener("mousedown", function(e) {

    //   if (DesignState.editing) return;

    //   getAllLabels();

    //   const element = e.target.closest(".design-element");
    //   const label = e.target.closest(".design-label");

    //   DesignState.mouseDownPoint = svgPoint(e);
    //   DesignState.activeMode = null;
    //   DesignState.pendingTarget = null;
    //   DesignState.rectContainer = null;


    //   const pt = svgPoint(e);
    //   let handle = null;

    //   const handles = selectionLayer.querySelectorAll(".transform-handle");

    //   handles.forEach(h => {

    //     const x = parseFloat(h.getAttribute("x") || h.getAttribute("cx"));
    //     const y = parseFloat(h.getAttribute("y") || h.getAttribute("cy"));
    //     const size = h.tagName === "circle" ?
    //       parseFloat(h.getAttribute("r")) :
    //       parseFloat(h.getAttribute("width"));

    //     const hx = h.tagName === "circle" ? x : x + size / 2;
    //     const hy = h.tagName === "circle" ? y : y + size / 2;

    //     const distance = Math.hypot(pt.x - hx, pt.y - hy);

    //     if (distance < 6) {
    //       handle = h;
    //     }
    //   });

    //   if (handle &&
    //     DesignState.selected.length === 1 &&
    //     DesignState.selected[0].classList.contains("design-element")) {

    //     beginAction();

    //     const el = DesignState.selected[0];

    //     DesignState.transformMode = true;
    //     DesignState.activeHandle = handle.dataset.handle;

    //     // store svg cursor
    //     DesignState.dragStart = svgPoint(e);

    //     // store transform
    //     DesignState.startTransform = decomposeTransform(el);

    //     // store SCREEN RECT (important!)
    //     const svgRect = workspaceSvg.getBoundingClientRect();
    //     const viewScaleX = workspaceSvg.viewBox.baseVal.width / svgRect.width;
    //     const viewScaleY = workspaceSvg.viewBox.baseVal.height / svgRect.height;

    //     const rect = el.getBoundingClientRect();

    //     DesignState.startRect = {
    //       width: rect.width * viewScaleX,
    //       height: rect.height * viewScaleY
    //     };

    //     // store center once (stable rotation)
    //     DesignState.startCenter = {
    //       cx: (rect.left + rect.width / 2 - svgRect.left) * viewScaleX,
    //       cy: (rect.top + rect.height / 2 - svgRect.top) * viewScaleY
    //     };

    //     return;
    //   }


    //   //  ELEMENT → immediate drag
    //   if (element) {
    //     selectItems([element]);
    //     beginAction();
    //     DesignState.pendingTarget = element;
    //     return;
    //   }

    //   //  LABEL
    //   if (label) {

    //     // already selected → allow drag
    //     if (DesignState.selected.length === 1 &&
    //       DesignState.selected[0] === label) {
    //       DesignState.pendingTarget = label;
    //       return;
    //     }

    //     // single click → select only
    //     selectItems([label]);
    //     return;
    //   }

    //   //  EMPTY SPACE → clear selection
    //   clearSelection();
    // });
    workspaceSvg.addEventListener("mousedown", function(e) {

      if (DesignState.editing) return;

      getAllLabels();

      const element = e.target.closest(".design-element");
      const label = e.target.closest(".design-label");

      DesignState.mouseDownPoint = svgPoint(e);
      DesignState.activeMode = null;
      DesignState.pendingTarget = null;
      DesignState.rectContainer = null;

      const pt = svgPoint(e);
      let handle = null;

      const handles = selectionLayer.querySelectorAll(".transform-handle");

      handles.forEach(h => {

        const x = parseFloat(h.getAttribute("x") || h.getAttribute("cx"));
        const y = parseFloat(h.getAttribute("y") || h.getAttribute("cy"));
        const size = h.tagName === "circle" ?
          parseFloat(h.getAttribute("r")) :
          parseFloat(h.getAttribute("width"));

        const hx = h.tagName === "circle" ? x : x + size / 2;
        const hy = h.tagName === "circle" ? y : y + size / 2;

        const distance = Math.hypot(pt.x - hx, pt.y - hy);

        if (distance < 6) {
          handle = h;
        }
      });

      /* =====================================================
         HANDLE CLICK (Rotate / Resize)
      ===================================================== */
      if (
        handle &&
        DesignState.selected.length === 1 &&
        DesignState.selected[0].classList.contains("design-element")
      ) {

        beginAction();

        const el = DesignState.selected[0];

        DesignState.transformMode = true;
        DesignState.activeHandle = handle.dataset.handle;

        // Store SVG cursor start
        DesignState.dragStart = svgPoint(e);

        // Store existing transform decomposition
        DesignState.startTransform = decomposeTransform(el);

        // Store local BBOX center (SAFE – not screen space)
        const bbox = el.getBBox();
        const cx = bbox.x + bbox.width / 2;
        const cy = bbox.y + bbox.height / 2;

        DesignState.rotateCenter = {
          cx,
          cy
        };

        /* -------- PROFESSIONAL ROTATION PREP -------- */
        if (handle.dataset.handle === "rotate") {

          const startMouseAngle =
            Math.atan2(
              DesignState.dragStart.y - cy,
              DesignState.dragStart.x - cx
            ) * 180 / Math.PI;

          DesignState.startMouseAngle = startMouseAngle;
        }

        /* -------- RESIZE PREP (unchanged logic) -------- */

        const svgRect = workspaceSvg.getBoundingClientRect();
        const viewScaleX = workspaceSvg.viewBox.baseVal.width / svgRect.width;
        const viewScaleY = workspaceSvg.viewBox.baseVal.height / svgRect.height;

        const rect = el.getBoundingClientRect();

        DesignState.startRect = {
          width: rect.width * viewScaleX,
          height: rect.height * viewScaleY
        };

        return;
      }

      /* =====================================================
         ELEMENT → immediate drag
      ===================================================== */
      if (element) {
        selectItems([element]);
        beginAction();
        DesignState.pendingTarget = element;
        return;
      }

      /* =====================================================
         LABEL
      ===================================================== */
      if (label) {

        if (
          DesignState.selected.length === 1 &&
          DesignState.selected[0] === label
        ) {
          DesignState.pendingTarget = label;
          return;
        }

        selectItems([label]);
        return;
      }

      /* =====================================================
         EMPTY SPACE
      ===================================================== */
      clearSelection();
    });


    /* smart magnetic guides and measurement */
    function applySmartGuides(el, newX, newY) {

      if (!DesignState.smartGuidesEnabled) {
        return {
          newX,
          newY
        };
      }

      clearGuides();

      const svgRect = workspaceSvg.getBoundingClientRect();
      const viewBox = workspaceSvg.viewBox.baseVal;

      const scaleX = viewBox.width / svgRect.width;
      const scaleY = viewBox.height / svgRect.height;

      const threshold = DesignState.snapThreshold;

      const originalTransform = el.getAttribute("transform") || "";
      el.setAttribute("transform", `translate(${newX}, ${newY})`);

      const movingRect = el.getBoundingClientRect();

      let moving = {
        left: (movingRect.left - svgRect.left) * scaleX,
        right: (movingRect.right - svgRect.left) * scaleX,
        top: (movingRect.top - svgRect.top) * scaleY,
        bottom: (movingRect.bottom - svgRect.top) * scaleY,
        centerX: ((movingRect.left + movingRect.right) / 2 - svgRect.left) * scaleX,
        centerY: ((movingRect.top + movingRect.bottom) / 2 - svgRect.top) * scaleY
      };

      const isLabel = el.classList.contains("design-label");
      const isElement = el.classList.contains("design-element");

      /* =====================================================
         SNAP TARGETS BASED ON TYPE
      ====================================================== */

      let snapTargets = [];

      if (isLabel) {
        snapTargets = Array.from(
          printPageGroup.querySelectorAll(".design-label")
        ).filter(node => node !== el);
      }

      if (isElement) {
        const parent = el.closest(".design-label");
        if (parent) {
          snapTargets = Array.from(
            parent.querySelectorAll(".design-element")
          ).filter(node => node !== el);
        }
      }

      /* =====================================================
         MAGNETIC SNAP LOGIC (BOTH LABELS & ELEMENTS)
      ====================================================== */

      snapTargets.forEach(other => {

        const rect = other.getBoundingClientRect();

        const otherBox = {
          left: (rect.left - svgRect.left) * scaleX,
          right: (rect.right - svgRect.left) * scaleX,
          top: (rect.top - svgRect.top) * scaleY,
          bottom: (rect.bottom - svgRect.top) * scaleY,
          centerX: ((rect.left + rect.right) / 2 - svgRect.left) * scaleX,
          centerY: ((rect.top + rect.bottom) / 2 - svgRect.top) * scaleY
        };

        /* HORIZONTAL SNAP */

        if (Math.abs(moving.left - otherBox.left) < threshold) {
          newX += (otherBox.left - moving.left);
          drawGuideLine(otherBox.left, viewBox.y, otherBox.left, viewBox.height);
        }

        if (Math.abs(moving.right - otherBox.right) < threshold) {
          newX += (otherBox.right - moving.right);
          drawGuideLine(otherBox.right, viewBox.y, otherBox.right, viewBox.height);
        }

        if (Math.abs(moving.centerX - otherBox.centerX) < threshold) {
          newX += (otherBox.centerX - moving.centerX);
          drawGuideLine(otherBox.centerX, viewBox.y, otherBox.centerX, viewBox.height);
        }

        /* VERTICAL SNAP */

        if (Math.abs(moving.top - otherBox.top) < threshold) {
          newY += (otherBox.top - moving.top);
          drawGuideLine(viewBox.x, otherBox.top, viewBox.width, otherBox.top);
        }

        if (Math.abs(moving.bottom - otherBox.bottom) < threshold) {
          newY += (otherBox.bottom - moving.bottom);
          drawGuideLine(viewBox.x, otherBox.bottom, viewBox.width, otherBox.bottom);
        }

        if (Math.abs(moving.centerY - otherBox.centerY) < threshold) {
          newY += (otherBox.centerY - moving.centerY);
          drawGuideLine(viewBox.x, otherBox.centerY, viewBox.width, otherBox.centerY);
        }

      });

      /* =====================================================
         PAGE EDGE SNAP (ONLY FOR LABELS)
      ====================================================== */

      const pageBox = printPageGroup.getBoundingClientRect();

      const page = {
        left: (pageBox.left - svgRect.left) * scaleX,
        right: (pageBox.right - svgRect.left) * scaleX,
        top: (pageBox.top - svgRect.top) * scaleY,
        bottom: (pageBox.bottom - svgRect.top) * scaleY,
        centerX: ((pageBox.left + pageBox.right) / 2 - svgRect.left) * scaleX,
        centerY: ((pageBox.top + pageBox.bottom) / 2 - svgRect.top) * scaleY
      };

      if (isLabel) {

        if (Math.abs(moving.left - page.left) < threshold) {
          newX += (page.left - moving.left);
          drawGuideLine(page.left, page.top, page.left, page.bottom);
        }

        if (Math.abs(moving.right - page.right) < threshold) {
          newX += (page.right - moving.right);
          drawGuideLine(page.right, page.top, page.right, page.bottom);
        }

        if (Math.abs(moving.centerX - page.centerX) < threshold) {
          newX += (page.centerX - moving.centerX);
          drawGuideLine(page.centerX, page.top, page.centerX, page.bottom);
        }

        if (Math.abs(moving.top - page.top) < threshold) {
          newY += (page.top - moving.top);
          drawGuideLine(page.left, page.top, page.right, page.top);
        }

        if (Math.abs(moving.bottom - page.bottom) < threshold) {
          newY += (page.bottom - moving.bottom);
          drawGuideLine(page.left, page.bottom, page.right, page.bottom);
        }

        if (Math.abs(moving.centerY - page.centerY) < threshold) {
          newY += (page.centerY - moving.centerY);
          drawGuideLine(page.left, page.centerY, page.right, page.centerY);
        }
      }

      /* =====================================================
         APPLY FINAL SNAP POSITION
      ====================================================== */

      el.setAttribute("transform", `translate(${newX}, ${newY})`);

      const finalRect = el.getBoundingClientRect();

      moving = {
        left: (finalRect.left - svgRect.left) * scaleX,
        right: (finalRect.right - svgRect.left) * scaleX,
        top: (finalRect.top - svgRect.top) * scaleY,
        bottom: (finalRect.bottom - svgRect.top) * scaleY,
        centerX: ((finalRect.left + finalRect.right) / 2 - svgRect.left) * scaleX,
        centerY: ((finalRect.top + finalRect.bottom) / 2 - svgRect.top) * scaleY
      };

      /* =====================================================
         MEASUREMENT GUIDES (ONLY FOR LABELS)
      ====================================================== */

      if (isLabel) {

        const siblings = Array.from(
          printPageGroup.querySelectorAll(".design-label")
        ).filter(l => l !== el);

        let hasLeft = false,
          hasRight = false,
          hasTop = false,
          hasBottom = false;

        siblings.forEach(other => {

          const rect = other.getBoundingClientRect();

          const otherBox = {
            left: (rect.left - svgRect.left) * scaleX,
            right: (rect.right - svgRect.left) * scaleX,
            top: (rect.top - svgRect.top) * scaleY,
            bottom: (rect.bottom - svgRect.top) * scaleY
          };

          const gapRight = otherBox.left - moving.right;
          if (gapRight > 0) {
            hasRight = true;
            drawGuideLine(moving.right, moving.centerY, otherBox.left, moving.centerY, true);
            drawMeasurementText(
              moving.right + gapRight / 2,
              moving.centerY - 2,
              gapRight.toFixed(1)
            );
          }

          const gapLeft = moving.left - otherBox.right;
          if (gapLeft > 0) {
            hasLeft = true;
            drawGuideLine(otherBox.right, moving.centerY, moving.left, moving.centerY, true);
            drawMeasurementText(
              otherBox.right + gapLeft / 2,
              moving.centerY - 2,
              gapLeft.toFixed(1)
            );
          }

          const gapBottom = otherBox.top - moving.bottom;
          if (gapBottom > 0) {
            hasBottom = true;
            drawGuideLine(moving.centerX, moving.bottom, moving.centerX, otherBox.top, true);
            drawMeasurementText(
              moving.centerX,
              moving.bottom + gapBottom / 2,
              gapBottom.toFixed(1)
            );
          }

          const gapTop = moving.top - otherBox.bottom;
          if (gapTop > 0) {
            hasTop = true;
            drawGuideLine(moving.centerX, otherBox.bottom, moving.centerX, moving.top, true);
            drawMeasurementText(
              moving.centerX,
              otherBox.bottom + gapTop / 2,
              gapTop.toFixed(1)
            );
          }

        });

        if (!hasLeft) {
          const gap = moving.left - page.left;
          if (gap > 0) {
            drawGuideLine(page.left, moving.centerY, moving.left, moving.centerY, true);
            drawMeasurementText(page.left + gap / 2, moving.centerY - 2, gap.toFixed(1));
          }
        }

        if (!hasRight) {
          const gap = page.right - moving.right;
          if (gap > 0) {
            drawGuideLine(moving.right, moving.centerY, page.right, moving.centerY, true);
            drawMeasurementText(moving.right + gap / 2, moving.centerY - 2, gap.toFixed(1));
          }
        }

        if (!hasTop) {
          const gap = moving.top - page.top;
          if (gap > 0) {
            drawGuideLine(moving.centerX, page.top, moving.centerX, moving.top, true);
            drawMeasurementText(moving.centerX, page.top + gap / 2, gap.toFixed(1));
          }
        }

        if (!hasBottom) {
          const gap = page.bottom - moving.bottom;
          if (gap > 0) {
            drawGuideLine(moving.centerX, moving.bottom, moving.centerX, page.bottom, true);
            drawMeasurementText(moving.centerX, moving.bottom + gap / 2, gap.toFixed(1));
          }
        }

      }

      el.setAttribute("transform", originalTransform);

      return {
        newX,
        newY
      };
    }

    function showTransformMeasurements(el) {

      clearGuides();

      const t = el.transform.baseVal.consolidate();
      if (!t) return;

      const m = t.matrix;

      const scaleX = Math.sqrt(m.a * m.a + m.b * m.b);
      const scaleY = Math.sqrt(m.c * m.c + m.d * m.d);
      const rotation = Math.atan2(m.b, m.a) * (180 / Math.PI);

      /* ----------------------------------
         USE SAME SYSTEM AS SELECTION
         getBoundingClientRect → SVG space
      ----------------------------------- */

      const svgRect = workspaceSvg.getBoundingClientRect();
      const viewScaleX = workspaceSvg.viewBox.baseVal.width / svgRect.width;
      const viewScaleY = workspaceSvg.viewBox.baseVal.height / svgRect.height;

      const rect = el.getBoundingClientRect();

      const x = (rect.left - svgRect.left) * viewScaleX;
      const y = (rect.top - svgRect.top) * viewScaleY;
      const w = rect.width * viewScaleX;
      const h = rect.height * viewScaleY;

      const width = w.toFixed(1);
      const height = h.toFixed(1);

      const cx = x + w / 2;
      const cy = y - 6;

      drawMeasurementText(cx, cy, `W:${width}mm  H:${height}mm`);

      if (DesignState.activeHandle === "rotate") {
        drawMeasurementText(cx, cy - 6, `Angle: ${rotation.toFixed(1)}°`);
      }
    }

    function decomposeTransform(el) {

      const t = el.transform.baseVal.consolidate();
      if (!t) {
        return {
          x: 0,
          y: 0,
          angle: 0,
          scaleX: 1,
          scaleY: 1
        };
      }

      const m = t.matrix;

      const x = m.e;
      const y = m.f;

      const scaleX = Math.sqrt(m.a * m.a + m.b * m.b);
      const scaleY = Math.sqrt(m.c * m.c + m.d * m.d);

      const angle = Math.atan2(m.b, m.a) * (180 / Math.PI);

      return {
        x,
        y,
        angle,
        scaleX,
        scaleY
      };
    }

    /*  MOUSE MOVE  */

    workspaceSvg.addEventListener("mousemove", function(e) {

      if (!DesignState.mouseDownPoint) return;

      const cursor = svgPoint(e);

      /* =====================================================
         TRANSFORM MODE (Resize / Rotate)
      ===================================================== */
      if (DesignState.transformMode) {

        const el = DesignState.selected[0];
        if (!el) return;

        const start = DesignState.startTransform;

        const dx = cursor.x - DesignState.dragStart.x;
        const dy = cursor.y - DesignState.dragStart.y;

        let newAngle = start.angle;
        let newScaleX = start.scaleX;
        let newScaleY = start.scaleY;

        const bbox = el.getBBox();
        const cx = bbox.x + bbox.width / 2;
        const cy = bbox.y + bbox.height / 2;

        /* ---------- ROTATE ---------- */

        if (DesignState.activeHandle === "rotate") {

          const {
            cx,
            cy
          } = DesignState.rotateCenter;

          // Current mouse angle
          let currentMouseAngle =
            Math.atan2(cursor.y - cy, cursor.x - cx) * 180 / Math.PI;

          // Calculate delta
          let deltaAngle = currentMouseAngle - DesignState.startMouseAngle;

          // Add to starting element angle
          let rawAngle = DesignState.startTransform.angle + deltaAngle;

          // Normalize
          rawAngle = (rawAngle + 360) % 360;

          /* -------- USER FRIENDLY SNAP -------- */

          const snapStep = 45;

          // Hold Shift for snap (professional behavior)
          if (!e.shiftKey) {
            // smooth free rotation
            newAngle = rawAngle;
          } else {
            // snap only when shift pressed
            newAngle = Math.round(rawAngle / snapStep) * snapStep;
          }
        }

        /* ---------- RESIZE ---------- */
        else {

          const baseWidth = DesignState.startRect.width;
          const baseHeight = DesignState.startRect.height;

          let scaleFactorX = 1;
          let scaleFactorY = 1;

          if (DesignState.activeHandle.includes("e")) {
            scaleFactorX = (baseWidth + dx) / baseWidth;
          }

          if (DesignState.activeHandle.includes("s")) {
            scaleFactorY = (baseHeight + dy) / baseHeight;
          }

          if (["nw", "ne", "se", "sw"].includes(DesignState.activeHandle)) {
            const uniform = Math.max(scaleFactorX, scaleFactorY);
            scaleFactorX = uniform;
            scaleFactorY = uniform;
          }

          newScaleX = start.scaleX * scaleFactorX;
          newScaleY = start.scaleY * scaleFactorY;
        }

        // Rebuild FULL transform safely
        el.setAttribute(
          "transform",
          `
        translate(${start.x}, ${start.y})
        rotate(${newAngle}, ${cx}, ${cy})
        scale(${newScaleX}, ${newScaleY})
      `
        );

        showTransformMeasurements(el);
        renderSelection();
        return;
      }









      /* =====================================================
         MODE DETECTION
      ===================================================== */

      if (!DesignState.activeMode) {

        const dx = Math.abs(cursor.x - DesignState.mouseDownPoint.x);
        const dy = Math.abs(cursor.y - DesignState.mouseDownPoint.y);

        if (dx > 3 || dy > 3) {

          if (DesignState.pendingTarget) {
            DesignState.activeMode = "drag";
            startDrag(e);
          } else {

            const startTarget = e.target.closest(".design-label");

            DesignState.rectContainer = startTarget || printPageGroup;
            DesignState.activeMode = "rect";
            DesignState.rectStart = DesignState.mouseDownPoint;

            const rect = document.createElementNS(SVG_NS, "rect");
            rect.setAttribute("fill", "rgba(99,102,241,0.1)");
            rect.setAttribute("stroke", "#6366F1");
            rect.setAttribute("stroke-width", "0.6");
            rect.setAttribute("vector-effect", "non-scaling-stroke");

            selectionLayer.appendChild(rect);
            DesignState.selectionRect = rect;
          }
        }
      }

      /* =====================================================
         DRAG MODE (Preserves Rotation & Scale + Guides)
      ===================================================== */

      // if (DesignState.activeMode === "drag") {

      //   DesignState.dragMoved = true;
      //   clearGuides();

      //   const dx = cursor.x - DesignState.dragStart.x;
      //   const dy = cursor.y - DesignState.dragStart.y;

      //   DesignState.selected.forEach(el => {

      //     const offset = DesignState.dragOffsets.get(el);
      //     if (!offset) return;

      //     const m = offset.matrix;

      //     const start = {
      //       x: m.e,
      //       y: m.f,
      //       scaleX: Math.sqrt(m.a * m.a + m.b * m.b),
      //       scaleY: Math.sqrt(m.c * m.c + m.d * m.d),
      //       angle: Math.atan2(m.b, m.a) * (180 / Math.PI)
      //     };

      //     let newX = start.x + dx;
      //     let newY = start.y + dy;

      //     newX = snap(newX);
      //     newY = snap(newY);

      //     const result = applySmartGuides(el, newX, newY);
      //     newX = result.newX;
      //     newY = result.newY;

      //     const bbox = el.getBBox();
      //     const cx = bbox.x + bbox.width / 2;
      //     const cy = bbox.y + bbox.height / 2;

      //     el.setAttribute(
      //       "transform",
      //       `
      //     translate(${newX}, ${newY})
      //     rotate(${start.angle}, ${cx}, ${cy})
      //     scale(${start.scaleX}, ${start.scaleY})
      //   `
      //     );
      //   });

      //   renderSelection();
      // }

      if (DesignState.activeMode === "drag") {

        DesignState.dragMoved = true;
        clearGuides();

        const dx = cursor.x - DesignState.dragStart.x;
        const dy = cursor.y - DesignState.dragStart.y;

        DesignState.selected.forEach(el => {

          const offset = DesignState.dragOffsets.get(el);
          if (!offset) return;

          const m = offset.matrix;

          const start = {
            x: m.e,
            y: m.f,
            scaleX: Math.sqrt(m.a * m.a + m.b * m.b),
            scaleY: Math.sqrt(m.c * m.c + m.d * m.d),
            angle: Math.atan2(m.b, m.a) * (180 / Math.PI)
          };

          let newX = start.x + dx;
          let newY = start.y + dy;

          newX = snap(newX);
          newY = snap(newY);

          /* ----------------------------------------
             APPLY SMART GUIDES FIRST
          ---------------------------------------- */

          // const guideResult = applySmartGuides(el, newX, newY);
          // newX = guideResult.newX;
          // newY = guideResult.newY;


          let guideResult = {
            newX,
            newY
          };

          let canMove = true;

          // boundary test BEFORE guides
          if (el.classList.contains("design-element")) {
            const parent = el.closest(".design-label");
            if (parent) {
              const parentBox = parent.getBBox();
              const bbox = el.getBBox();

              if (
                newX < parentBox.x ||
                newY < parentBox.y ||
                newX + bbox.width > parentBox.x + parentBox.width ||
                newY + bbox.height > parentBox.y + parentBox.height
              ) {
                canMove = false;
              }
            }
          }

          if (el.classList.contains("design-label")) {
            const pageBox = printPageGroup.getBBox();
            const bbox = el.getBBox();

            if (
              newX < pageBox.x ||
              newY < pageBox.y ||
              newX + bbox.width > pageBox.x + pageBox.width ||
              newY + bbox.height > pageBox.y + pageBox.height
            ) {
              canMove = false;
            }
          }

          if (canMove) {
            guideResult = applySmartGuides(el, newX, newY);
          } else {
            clearGuides();
          }

          newX = guideResult.newX;
          newY = guideResult.newY;

          /* ----------------------------------------
             BOUNDARY CLAMP (AFTER GUIDES)
          ---------------------------------------- */

          const bbox = el.getBBox();

          // ELEMENT → inside parent label
          if (el.classList.contains("design-element")) {

            const parent = el.closest(".design-label");
            if (!parent) return;

            const parentBox = parent.getBBox();

            newX = Math.max(
              parentBox.x,
              Math.min(newX, parentBox.x + parentBox.width - bbox.width)
            );

            newY = Math.max(
              parentBox.y,
              Math.min(newY, parentBox.y + parentBox.height - bbox.height)
            );
          }

          // LABEL → inside printPageGroup
          if (el.classList.contains("design-label")) {

            const pageBox = printPageGroup.getBBox();

            newX = Math.max(
              pageBox.x,
              Math.min(newX, pageBox.x + pageBox.width - bbox.width)
            );

            newY = Math.max(
              pageBox.y,
              Math.min(newY, pageBox.y + pageBox.height - bbox.height)
            );
          }

          /* ----------------------------------------
             APPLY FULL TRANSFORM (KEEP SCALE/ROTATE)
          ---------------------------------------- */

          const cx = bbox.x + bbox.width / 2;
          const cy = bbox.y + bbox.height / 2;

          el.setAttribute(
            "transform",
            `
              translate(${newX}, ${newY})
              rotate(${start.angle}, ${cx}, ${cy})
              scale(${start.scaleX}, ${start.scaleY})
              `
          );
        });

        renderSelection();
      }

      /* =====================================================
         RECT MODE (unchanged)
      ===================================================== */

      if (DesignState.activeMode === "rect" && DesignState.selectionRect) {

        const container = DesignState.rectContainer;
        if (!container) return;

        const bbox = container.getBBox();
        const matrix = container.getScreenCTM();
        const inverse = workspaceSvg.getScreenCTM().inverse();
        if (!matrix) return;

        const p1 = workspaceSvg.createSVGPoint();
        p1.x = bbox.x;
        p1.y = bbox.y;

        const p2 = workspaceSvg.createSVGPoint();
        p2.x = bbox.x + bbox.width;
        p2.y = bbox.y + bbox.height;

        const topLeft = p1.matrixTransform(matrix).matrixTransform(inverse);
        const bottomRight = p2.matrixTransform(matrix).matrixTransform(inverse);

        const bounds = {
          x: topLeft.x,
          y: topLeft.y,
          width: bottomRight.x - topLeft.x,
          height: bottomRight.y - topLeft.y
        };

        const clampedCursor = {
          x: Math.max(bounds.x, Math.min(cursor.x, bounds.x + bounds.width)),
          y: Math.max(bounds.y, Math.min(cursor.y, bounds.y + bounds.height))
        };

        const x = Math.min(clampedCursor.x, DesignState.rectStart.x);
        const y = Math.min(clampedCursor.y, DesignState.rectStart.y);
        const w = Math.abs(clampedCursor.x - DesignState.rectStart.x);
        const h = Math.abs(clampedCursor.y - DesignState.rectStart.y);

        DesignState.selectionRect.setAttribute("x", x);
        DesignState.selectionRect.setAttribute("y", y);
        DesignState.selectionRect.setAttribute("width", w);
        DesignState.selectionRect.setAttribute("height", h);
      }

    });

    /* MOUSE UP  */
    workspaceSvg.addEventListener("mouseup", function() {



      if (DesignState.transformMode) {
        endAction();
        DesignState.transformMode = null;
        DesignState.activeHandle = null;
        DesignState.startTransform = null;
      }
      /* DRAG COMPLETE  */
      if (DesignState.activeMode === "drag") {

        if (DesignState.dragMoved) {
          endAction(); // ← ONE clean history push
        } else {
          DesignState.isSavingLocked = false;
        }
      }

      if (DesignState.activeMode === "rect" && DesignState.selectionRect) {

        const rect = DesignState.selectionRect.getBBox();
        const selected = [];

        const container = DesignState.rectContainer || printPageGroup;

        const elements = container.querySelectorAll(".design-element");

        elements.forEach(el => {

          const bbox = el.getBBox();
          const matrix = el.getScreenCTM();
          if (!matrix) return;

          const inverse = workspaceSvg.getScreenCTM().inverse();

          const corners = [{
              x: bbox.x,
              y: bbox.y
            },
            {
              x: bbox.x + bbox.width,
              y: bbox.y
            },
            {
              x: bbox.x + bbox.width,
              y: bbox.y + bbox.height
            },
            {
              x: bbox.x,
              y: bbox.y + bbox.height
            }
          ];

          const fullyInside = corners.every(pt => {

            const p = workspaceSvg.createSVGPoint();
            p.x = pt.x;
            p.y = pt.y;

            const screen = p.matrixTransform(matrix);
            const root = screen.matrixTransform(inverse);

            return (
              root.x >= rect.x &&
              root.x <= rect.x + rect.width &&
              root.y >= rect.y &&
              root.y <= rect.y + rect.height
            );
          });

          if (fullyInside) selected.push(el);
        });

        selectItems(selected);

        DesignState.selectionRect.remove();
        DesignState.selectionRect = null;
      }

      clearGuides();
      DesignState.activeMode = null;
      DesignState.pendingTarget = null;
      DesignState.mouseDownPoint = null;
      DesignState.rectContainer = null;
      DesignState.dragging = false;
    });


    /*  DOUBLE CLICK TEXT EDIT  */
    workspaceSvg.addEventListener("dblclick", function(e) {
      /* ===== DOUBLE CLICK EMPTY LABEL → SELECT LABEL ===== */
      const clickedLabel = e.target.closest(".design-label");
      const clickedElement = e.target.closest(".design-element");

      if (clickedLabel && !clickedElement) {
        selectItems([clickedLabel]);
        return;
      }

      const element = e.target.closest(".design-element");
      if (!element) return;
      if (element.getAttribute("data-type") !== "text") return;

      const textNode = element.querySelector("text");
      if (!textNode) return;

      DesignState.editing = true;
      clearSelection();

      const box = textNode.getBBox();

      const foreign = document.createElementNS(SVG_NS, "foreignObject");
      foreign.setAttribute("x", box.x);
      foreign.setAttribute("y", box.y - box.height);
      foreign.setAttribute("width", box.width + 120);
      foreign.setAttribute("height", box.height + 20);

      const input = document.createElement("input");
      input.value = textNode.textContent;
      input.style.font = window.getComputedStyle(textNode).font;
      input.style.border = "none";
      input.style.background = "transparent";
      input.style.outline = "none";
      input.style.width = "100%";

      foreign.appendChild(input);
      element.appendChild(foreign);

      input.focus();
      input.select();

      function save() {

        if (textNode.textContent === input.value) {
          foreign.remove();
          DesignState.editing = false;
          return;
        }

        beginAction(); // 🔥 start history action

        textNode.textContent = input.value;

        foreign.remove();
        DesignState.editing = false;

        endAction(); // 🔥 push ONE clean snapshot
      }

      input.addEventListener("keydown", function(ev) {
        if (ev.key === "Enter") {
          ev.preventDefault();
          save();
        }
      });

      input.addEventListener("blur", save);
    });

    /*  CTRL + A   */
    document.addEventListener("keydown", function(e) {

      if (DesignState.editing) return;

      if (e.ctrlKey && e.key.toLowerCase() === "a") {
        e.preventDefault();
        getAllLabels();
        const all = workspaceSvg.querySelectorAll(".design-label, .design-element");
        selectItems([...all]);
      }
    });

    function enableLabelInteraction() {
      getAllLabels().forEach(label => {
        label.style.pointerEvents = "all";
        label.style.cursor = "move";
      });
    }
  </script>


  <!-- snapgrid -->
  <script>
    DesignState.snapEnabled = true;
    DesignState.gridSize = 1; // 1mm default
    function toggleSnap() {
      DesignState.snapEnabled = !DesignState.snapEnabled;
      showToast(
        DesignState.snapEnabled ? "Snap Enabled" : "Snap Disabled",
        "info"
      );
    }

    function snap(value) {
      if (!DesignState.snapEnabled) return value;

      const grid = DesignState.gridSize;
      return Math.round(value / grid) * grid;
    }

    function setSnapSize(sizeMM) {
      DesignState.gridSize = sizeMM;
      showToast("Snap size set to " + sizeMM + "mm", "info");
    }

    document.addEventListener("keydown", function(e) {

      if (DesignState.editing) return;
      if (!DesignState.selected.length) return;

      const moveSmall = 1; // 1mm
      const moveLarge = 5; // 5mm with shift
      const step = e.shiftKey ? moveLarge : moveSmall;

      let dx = 0,
        dy = 0;

      if (e.key === "ArrowLeft") dx = -step;
      if (e.key === "ArrowRight") dx = step;
      if (e.key === "ArrowUp") dy = -step;
      if (e.key === "ArrowDown") dy = step;

      if (dx === 0 && dy === 0) return;

      e.preventDefault();

      DesignState.selected.forEach(el => {

        const t = el.transform.baseVal.consolidate();
        const tx = t ? t.matrix.e : 0;
        const ty = t ? t.matrix.f : 0;

        let newX = tx + dx;
        let newY = ty + dy;

        newX = snap(newX);
        newY = snap(newY);

        el.setAttribute("transform", `translate(${newX}, ${newY})`);
      });

      renderSelection();

    });
  </script>


  <!-- smart measurement + alignment guides -->
  <script>
    DesignState.snapThreshold = 1; // mm magnetic range
    DesignState.smartGuidesEnabled = true;



    function initGuideMarkers() {

      const defs = document.createElementNS(SVG_NS, "defs");

      const marker = document.createElementNS(SVG_NS, "marker");
      marker.setAttribute("id", "arrowHead");
      marker.setAttribute("viewBox", "0 0 10 10");
      marker.setAttribute("refX", "5");
      marker.setAttribute("refY", "5");
      marker.setAttribute("markerWidth", "4");
      marker.setAttribute("markerHeight", "4");
      marker.setAttribute("orient", "auto-start-reverse");

      const path = document.createElementNS(SVG_NS, "path");
      path.setAttribute("d", "M 0 0 L 10 5 L 0 10 z");
      path.setAttribute("fill", "#22c55e");

      marker.appendChild(path);
      defs.appendChild(marker);
      workspaceSvg.appendChild(defs);
    }

    initGuideMarkers();

    function clearGuides() {
      const guideLayer = document.getElementById("guideLayer");
      if (guideLayer) guideLayer.innerHTML = "";
    }


    function drawGuideLine(x1, y1, x2, y2, withArrows = false) {
      // if (!isFinite(x1) || !isFinite(y1) || !isFinite(x2) || !isFinite(y2)) return;

      const line = document.createElementNS(SVG_NS, "line");

      line.setAttribute("x1", x1);
      line.setAttribute("y1", y1);
      line.setAttribute("x2", x2);
      line.setAttribute("y2", y2);
      line.setAttribute("stroke", "#22c55e");
      line.setAttribute("stroke-width", "0.6");
      line.setAttribute("vector-effect", "non-scaling-stroke");

      if (withArrows) {
        line.setAttribute("marker-start", "url(#arrowHead)");
        line.setAttribute("marker-end", "url(#arrowHead)");
      }

      document.getElementById("guideLayer").appendChild(line);
    }


    function drawMeasurementText(x, y, value) {

      if (!isFinite(x) || !isFinite(y)) return;

      const text = document.createElementNS(SVG_NS, "text");

      text.setAttribute("x", Number(x));
      text.setAttribute("y", Number(y));
      text.setAttribute("font-size", "3");
      text.setAttribute("fill", "#22c55e");
      text.setAttribute("text-anchor", "middle");

      text.textContent = value + "mm";

      const guideLayer = document.getElementById("guideLayer");
      if (guideLayer) guideLayer.appendChild(text);
    }
  </script>

  <script>
    DesignState.transformMode = null;
    DesignState.activeHandle = null;
    DesignState.startBox = null;
    DesignState.startTransform = null;


    function renderTransformHandles() {

      if (!DesignState.selected.length) return;

      const el = DesignState.selected[0];

      const svgRect = workspaceSvg.getBoundingClientRect();
      const scaleX = workspaceSvg.viewBox.baseVal.width / svgRect.width;
      const scaleY = workspaceSvg.viewBox.baseVal.height / svgRect.height;

      const box = el.getBoundingClientRect();

      const x = (box.left - svgRect.left) * scaleX;
      const y = (box.top - svgRect.top) * scaleY;
      const w = box.width * scaleX;
      const h = box.height * scaleY;

      const handleSize = 3;

      const positions = [{
          name: "nw",
          x: x,
          y: y
        },
        {
          name: "n",
          x: x + w / 2,
          y: y
        },
        {
          name: "ne",
          x: x + w,
          y: y
        },
        {
          name: "e",
          x: x + w,
          y: y + h / 2
        },
        {
          name: "se",
          x: x + w,
          y: y + h
        },
        {
          name: "s",
          x: x + w / 2,
          y: y + h
        },
        {
          name: "sw",
          x: x,
          y: y + h
        },
        {
          name: "w",
          x: x,
          y: y + h / 2
        }
      ];

      positions.forEach(p => {

        const r = document.createElementNS(SVG_NS, "rect");
        r.setAttribute("x", p.x - handleSize / 2);
        r.setAttribute("y", p.y - handleSize / 2);
        r.setAttribute("width", handleSize);
        r.setAttribute("height", handleSize);
        r.setAttribute("fill", "#fff");
        r.setAttribute("stroke", "#6366F1");
        r.setAttribute("stroke-width", "0.6");
        r.setAttribute("class", "transform-handle");
        r.dataset.handle = p.name;

        selectionLayer.appendChild(r);
      });

      // Rotate handle
      const rotate = document.createElementNS(SVG_NS, "circle");
      rotate.setAttribute("cx", x + w / 2);
      rotate.setAttribute("cy", y - 8);
      rotate.setAttribute("r", 2.5);
      rotate.setAttribute("fill", "#22c55e");
      rotate.setAttribute("class", "transform-handle");
      rotate.dataset.handle = "rotate";

      selectionLayer.appendChild(rotate);
    }
  </script>


  <!-- UNDO & REDO -->
  <script>
    /*  STABLE ORDER-SAFE HISTORY SYSTEM  */

    DesignState.history = [];
    DesignState.redoStack = [];
    DesignState.maxHistory = 60;
    DesignState.isRestoring = false;
    DesignState.isSavingLocked = false;

    /* CREATE SNAPSHOT  */

    function createLayoutSnapshot() {
      return {
        printPage: window.currentPrintPage ? {
          ...window.currentPrintPage
        } : null,
        label: window.currentLabel ? {
          width: window.currentLabel.width,
          height: window.currentLabel.height
        } : null,
        html: printPageGroup.innerHTML
      };
    }

    /* SAFE SAVE STATE  */

    function saveState() {

      if (DesignState.isRestoring) return;
      if (DesignState.isSavingLocked) return;

      const snapshot = createLayoutSnapshot();
      const json = JSON.stringify(snapshot);

      const last = DesignState.history[DesignState.history.length - 1];
      if (last === json) return;

      DesignState.history.push(json);
      DesignState.redoStack = [];

      if (DesignState.history.length > DesignState.maxHistory) {
        DesignState.history.shift();
      }
    }

    /* RESTORE */

    function restoreSnapshot(snapshot) {

      if (!snapshot) return;

      DesignState.isRestoring = true;

      printPageGroup.innerHTML = snapshot.html;

      window.currentPrintPage = snapshot.printPage;
      window.currentLabel = snapshot.label;

      clearSelection();
      clearGuides();
      enableLabelInteraction();

      DesignState.isRestoring = false;
    }

    /*  UNDO */

    function undo() {

      if (DesignState.history.length <= 1) return;

      const current = DesignState.history.pop();
      DesignState.redoStack.push(current);

      const previous =
        JSON.parse(DesignState.history[DesignState.history.length - 1]);

      restoreSnapshot(previous);
    }

    /*  REDO  */

    function redo() {

      if (!DesignState.redoStack.length) return;

      const snapshot = DesignState.redoStack.pop();
      DesignState.history.push(snapshot);

      restoreSnapshot(JSON.parse(snapshot));
    }

    /* ACTION BATCHING HELPERS */

    /* Call this BEFORE starting an action (like drag start) */
    function beginAction() {
      DesignState.isSavingLocked = true;
    }

    /* Call this AFTER action completes */
    function endAction() {
      DesignState.isSavingLocked = false;
      saveState();
    }

    /*  INITIAL STATE  */

    window.addEventListener("load", function() {
      setTimeout(() => {
        saveState();
      }, 400);
    });

    /* KEYBOARD SHORTCUTS  */

    document.addEventListener("keydown", function(e) {

      if (e.ctrlKey && e.key.toLowerCase() === "z") {
        e.preventDefault();
        undo();
      }

      if (e.ctrlKey && e.key.toLowerCase() === "y") {
        e.preventDefault();
        redo();
      }

    });

    /*  SAFE UNDO / REDO UI HOOK */

    const undoBtn = document.getElementById("undoBtn");
    const redoBtn = document.getElementById("redoBtn");

    function updateUndoRedoUI() {
      if (!undoBtn || !redoBtn) return;

      undoBtn.disabled = DesignState.history.length <= 1;
      redoBtn.disabled = DesignState.redoStack.length === 0;
    }

    if (undoBtn) {
      undoBtn.addEventListener("click", function() {
        undo();
        updateUndoRedoUI();
      });
    }

    if (redoBtn) {
      redoBtn.addEventListener("click", function() {
        redo();
        updateUndoRedoUI();
      });
    }

    /* Keep UI synced after save */
    const originalSaveState = saveState;
    saveState = function() {
      originalSaveState();
      updateUndoRedoUI();
    };

    /* Sync UI after restore operations */
    const originalUndo = undo;
    undo = function() {
      originalUndo();
      updateUndoRedoUI();
    };

    const originalRedo = redo;
    redo = function() {
      originalRedo();
      updateUndoRedoUI();
    };

    /* Initialize button state */
    window.addEventListener("load", function() {
      setTimeout(updateUndoRedoUI, 500);
    });
  </script>





  <!-- ui hooks  -->
  <script>
    /* TOOLBAR ENGINE   */

    const fontFamilyPicker = document.getElementById("fontFamilyPicker");
    const fontSizePicker = document.getElementById("fontSizePicker");
    const fontColorPicker = document.getElementById("fontColorPicker");
    const deleteBtn = document.getElementById("deleteBtn");

    /* APPLY TO SELECTED TEXT ONLY */

    function applyToSelectedText(callback) {

      DesignState.selected.forEach(el => {

        if (!el.classList.contains("design-element")) return;
        if (el.getAttribute("data-type") !== "text") return;

        const textNode = el.querySelector("text");
        if (!textNode) return;

        callback(textNode);
      });

      renderSelectionBox();
    }

    /* FONT FAMILY  */

    fontFamilyPicker.addEventListener("change", function() {

      if (!DesignState.selected.length) return;

      beginAction();

      applyToSelectedText(t => {
        t.setAttribute("font-family", this.value);
      });

      endAction();
    });


    /* FONT SIZE  */

    fontSizePicker.addEventListener("change", function() {

      if (!DesignState.selected.length) return;

      beginAction();

      applyToSelectedText(t => {
        t.setAttribute("font-size", this.value);
      });

      endAction();
    });


    /*  FONT COLOR  */

    fontColorPicker.addEventListener("input", function() {

      if (!DesignState.selected.length) return;

      beginAction();

      applyToSelectedText(t => {
        t.setAttribute("fill", this.value);
      });

      endAction();
    });


    /*  BOLD  */

    function toggleBold() {

      if (!DesignState.selected.length) return;

      beginAction();

      applyToSelectedText(t => {
        const current = t.getAttribute("font-weight");
        t.setAttribute("font-weight",
          current === "bold" ? "normal" : "bold"
        );
      });

      endAction();
    }


    /*  ITALIC */

    function toggleItalic() {

      if (!DesignState.selected.length) return;

      beginAction();

      applyToSelectedText(t => {
        const current = t.getAttribute("font-style");
        t.setAttribute("font-style",
          current === "italic" ? "normal" : "italic"
        );
      });

      endAction();
    }


    /*  UNDERLINE  */

    function toggleUnderline() {

      if (!DesignState.selected.length) return;

      beginAction();

      applyToSelectedText(t => {
        const current = t.getAttribute("text-decoration");
        t.setAttribute("text-decoration",
          current === "underline" ? "none" : "underline"
        );
      });

      endAction();
    }


    /* DELETE  */

    function deleteSelected() {

      if (!DesignState.selected.length) return;

      beginAction();

      DesignState.selected.forEach(el => {

        if (el.classList.contains("design-element")) {
          const id = el.getAttribute("data-id");
          delete DesignState.elements[id];
          el.remove();
        }

        if (el.classList.contains("design-label")) {
          el.remove();
        }

      });

      clearSelection();
      clearGuides();

      endAction();
    }

    deleteBtn.addEventListener("click", deleteSelected);


    /* KEYBOARD DELETE  */

    document.addEventListener("keydown", function(e) {

      if (e.key === "Delete") {
        deleteSelected();
      }

    });
  </script>























</body>

</html>
