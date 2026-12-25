<?php
// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Read JSON body
  $data = json_decode(file_get_contents("php://input"), true);

  if (!$data) {
    echo json_encode([
      'status' => 'error',
      'message' => 'No data received'
    ]);
    exit;
  }

  // Example: Save data into DB (here just printing)
  // In real project, insert into your database
  // foreach ($data as $field) { ... insert into DB ... }

  echo json_encode([
    'status' => 'success',
    'message' => 'Fields saved successfully!',
    'receivedData' => $data
  ]);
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
      margin-top: 25px;
      flex-wrap: wrap;
    }

    .action_btns button {
      background: #ffffff;
      color: #1f2937;

      border: 1px solid #cfd4dc;
      border-radius: 8px;

      padding: 8px 16px;
      font-size: 13.5px;
      font-weight: 500;
      letter-spacing: .2px;

      cursor: pointer;

      box-shadow:
        inset 0 -1px 0 rgba(0, 0, 0, .05),
        0 1px 2px rgba(0, 0, 0, .06);

      transition:
        background .15s ease,
        border-color .15s ease,
        box-shadow .15s ease,
        transform .05s ease;
    }

    .action_btns button:hover {
      background: #f9fafb;
      border-color: #9ca3af;

      box-shadow:
        inset 0 -1px 0 rgba(0, 0, 0, .06),
        0 3px 8px rgba(0, 0, 0, .10);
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
      flex-wrap: wrap;
      gap: 10px;
      padding: 12px;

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

    /* Groups */
    .toolbar-group {
      display: flex;
      align-items: center;
      gap: 6px;
      padding-right: 10px;
      border-right: 1px solid #e0e0e0;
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

    /*SPACING GUIDE LAYER*/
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
    /* SVG is URL-encoded → NO browser errors */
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
    /* ===== Modern Google-Style Print UI ===== */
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
      width: 310px;
      padding: 24px;
      border-right: 1px solid #dadce0;
      display: flex;
      flex-direction: column;
      background: #fff;
    }

    .gprint-sidebar h2 {
      margin: 0 0 24px;
      font-size: 22px;
      font-weight: 400;
      color: #3c4043;
    }

    .g-field {
      margin-bottom: 20px;
    }

    .g-field label {
      font-size: 13px;
      color: #5f6368;
      margin-bottom: 8px;
      display: block;
      font-weight: 500;
    }

    .g-field select,
    .g-field input {
      width: 100%;
      padding: 10px;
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
      margin-top: auto;
      display: flex;
      justify-content: flex-end;
      gap: 12px;
      padding-top: 20px;
    }

    .btn {
      padding: 10px 24px;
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
      padding: 40px;
      overflow-y: auto;
      display: flex;
      justify-content: center;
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
                <button type="button" class="" onclick="saveModalFields()">Save Form</button>
                <a href="<?= site_url('items/sticker_form?id=' . $id . '&modelno=' . $modelno . '&modelname=' . $modelname . '&category=' . $category . '&open=edit') ?>">
                  <button type="button">Edit Field</button>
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
              <select id="barcodeType">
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

          <div class="control-group">
            <label for="logoUpload">Upload Image:</label>
            <input type="file" id="logoUpload" accept="image/*">
          </div>

        </div>
      </div>
    </div>

    <!-- Preview Editor Box -->
    <div class="label-preview no-print">
      <!-- <<<<<<<<<<<<<<<<  tool bar   >>>>>>>>>>>>>>>> -->
      <div class="word-toolbar">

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
          <button id="deleteBtn" class="last_btns">Delete</button>
          <button id="undoBtn" class="last_btns">Undo</button>
          <button id="redoBtn" class="last_btns">Redo</button>
          <button id="btn-delete-page" class="clear_btn" onclick="deletePrintPage()">Clear Page</button>
          <button type="button" id="savePreviewBtn" onclick="saveAndUpdatePreview()">Save</button>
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

      <!-- LABEL PREVIEW BOX -->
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

        <div class="g-field">
          <label>Copies</label>
          <input type="number" id="printCopies" value="1" min="1">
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
          <button class="btn ghost" onclick="closePrintPopup()">Cancel</button>
          <button class="btn primary" id="finalPrintBtn">Print</button>
        </div>
      </div>

      <div class="gprint-preview">
        <div id="printPreviewContainer"></div>
      </div>

    </div>
  </div>



  <script>
    // <<<<<<<<<<<<global   >>>>>>>>>>>>>>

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
    // let canvases = [];
    // let previewCanvas = null;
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

    // Add this function to calculate max characters based on QR size
    function getMaxCharsForQRSize(mm) {
      // Character capacity approximation for QR codes based on size (mm)
      // These values are approximate and can be adjusted
      const capacityMap = {
        12: 50,   // Very small QR
        14: 70,
        16: 90,
        18: 110,
        20: 130,
        22: 150,
        24: 170,
        26: 190,
        28: 210,
        30: 230,
        32: 250,
        34: 270,
        36: 290,
        38: 310,
        40: 330,
        42: 350,
        44: 370,
        46: 390,
        48: 410,
        50: 430   // Large QR
      };
      
      // Find the closest size if exact match not found
      const sizes = Object.keys(capacityMap).map(Number).sort((a, b) => a - b);
      const closestSize = sizes.reduce((prev, curr) => 
        Math.abs(curr - mm) < Math.abs(prev - mm) ? curr : prev
      );
      
      return capacityMap[closestSize] || 50; // Default to 50 if not found
    }

    // Add character counter display in the QR section
    function updateQRCharacterCounter() {
      const qrSizeInput = document.getElementById("qrSizeInput");
      if (!qrSizeInput) return;
      
      const qrSizeMm = parseFloat(qrSizeInput.value) || 12;
      const maxChars = getMaxCharsForQRSize(qrSizeMm);
      
      // Create or update character counter display
      let counterDisplay = document.getElementById("qrCharCounter");
      if (!counterDisplay) {
        counterDisplay = document.createElement("div");
        counterDisplay.id = "qrCharCounter";
        counterDisplay.style.cssText = `
          font-size: 11px;
          color: #5f6368;
          margin-top: 4px;
          padding: 4px 8px;
          background: #f8f9fa;
          border-radius: 4px;
          display: inline-block;
        `;
        qrSizeInput.parentNode.appendChild(counterDisplay);
      }
      
      counterDisplay.textContent = `Max characters: ${maxChars}`;
      counterDisplay.title = `QR Code size ${qrSizeMm}mm can hold up to ${maxChars} characters`;
    }

    // Add a function to calculate current QR data length
    function calculateCurrentQRDataLength() {
      const nodeDropdown = document.getElementById("nodeDropdown");
      const nodeId = nodeDropdown?.value || '';
      if (!nodeId) return 0;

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

      return qrContent.length;
    }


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

      const rulerX = setupHiDPICanvas(rulerXCanvas, 2000, 20);
      const rulerY = setupHiDPICanvas(rulerYCanvas, 32, 2000);

      const workspace = document.getElementById('workspace');



      function setupLabelPreviewBox(widthMm = 200, heightMm = 200) {
        workspace.width = widthMm * pxPerMm;
        workspace.height = heightMm * pxPerMm;

        rulerX.clearRect(0, 0, workspace.width, 20);
        rulerY.clearRect(0, 0, 20, workspace.height);

        rulerX.strokeStyle = "#000";
        rulerY.strokeStyle = "#000";
        rulerX.fillStyle = "#000";
        rulerY.fillStyle = "#000";
        // rulerX.font = "10px Arial";
        // rulerY.font = "10px Arial";
        // rulerX.textBaseline = "middle";
        // rulerY.textBaseline = "middle";
        rulerX.font = "11px Roboto, Arial";
        rulerY.font = "11px Roboto, Arial";

        rulerX.fillStyle = "#3c4043";
        rulerY.fillStyle = "#3c4043";

        rulerX.textBaseline = "middle";
        rulerY.textBaseline = "middle";

        rulerX.textAlign = "left";
        rulerY.textAlign = "left";





        // X Ruler (mm-based, labels in cm)
        for (let i = 0; i <= widthMm; i++) {
          const x = Math.round(i * pxPerMm) + 0.5; // crisp line
          rulerX.beginPath();

          if (i % 10 === 0) {
            // 1 cm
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
        // Y Ruler (mm-based, labels in cm)
        for (let i = 0; i <= heightMm; i++) {
          const y = Math.round(i * pxPerMm) + 0.5;
          rulerY.beginPath();

          if (i % 10 === 0) {
            // 1 cm
            rulerY.lineWidth = 1.5;
            rulerY.moveTo(20, y);
            rulerY.lineTo(0, y);
            rulerY.stroke();

            rulerY.fillText((i / 10) + "cm", 2, y + 9);
          } else if (i % 5 === 0) {
            // 5 mm
            rulerY.lineWidth = 1.25;
            rulerY.moveTo(20, y);
            rulerY.lineTo(11, y);
            rulerY.stroke();
          } else {
            // 1 mm
            rulerY.lineWidth = 0.75;
            rulerY.moveTo(20, y);
            rulerY.lineTo(15, y);
            rulerY.stroke();
          }
        }
      }
      setupLabelPreviewBox(200, 200);

      // Auto-open modal if needed
      openModal();

      // Fetch last saved print page size
      fetch("<?= site_url('items/getLastPrintPage') ?>?modelname=" + currentModelName)
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') {
            const widthPX = data.width_mm * 7.992;
            const heightPX = data.height_mm * 7.992;

            if (printPageBox) printPageBox.remove();

            printPageBox = document.createElement('div');
            Object.assign(printPageBox.style, {
              width: widthPX + 'px',
              height: heightPX + 'px',
              background: '#fff',
              border: '2px solid #000',
              position: 'absolute',
              top: '80px',
              left: '80px',
              zIndex: '5',
              boxShadow: '0 0 10px rgba(0,0,0,0.3)',
              cursor: 'default',
              pointerEvents: 'auto'
            });
            printPageBox.id = "printPageBox";
            labelPreviewBox.appendChild(printPageBox);
          }
        })
        .catch(err => console.error('❌ Error loading saved print page size:', err));

      markDone("chk-create");

      const lineX = document.querySelector('.cursor-line-x');
      const lineY = document.querySelector('.cursor-line-y');

      labelPreviewBox.addEventListener('mousemove', (e) => {
        const rect = labelPreviewBox.getBoundingClientRect();

        const x = e.clientX - rect.left + labelPreviewBox.scrollLeft;
        const y = e.clientY - rect.top + labelPreviewBox.scrollTop;

        lineX.style.top = y + 'px';
        lineY.style.left = x + 'px';
      });

    });

    // ---------------- PRINT PAGE SETUP ----------------
    const printPageBtn = document.getElementById('printPageBtn');
    const printPageModal = document.getElementById('printPageModal');
    const confirmPrintPage = document.getElementById('confirmPrintPage');
    const cancelPrintPage = document.getElementById('cancelPrintPage');
    const printPageWidthInput = document.getElementById('printPageWidth');
    const printPageHeightInput = document.getElementById('printPageHeight');

    printPageBtn.addEventListener('click', () => {
      printPageWidthInput.value = '';
      printPageHeightInput.value = '';
      printPageModal.style.display = 'flex';
    });

    cancelPrintPage.addEventListener('click', () => {
      printPageModal.style.display = 'none';
    });

    confirmPrintPage.addEventListener('click', async () => {
      const widthMM = parseFloat(printPageWidthInput.value);
      const heightMM = parseFloat(printPageHeightInput.value);

      if (isNaN(widthMM) || isNaN(heightMM) || widthMM <= 0 || heightMM <= 0) {
        alert('Please enter valid dimensions in mm');
        return;
      }

      const widthPX = widthMM * 7.992;
      const heightPX = heightMM * 7.992;

      if (printPageBox) printPageBox.remove();

      printPageBox = document.createElement('div');
      Object.assign(printPageBox.style, {
        width: widthPX + 'px',
        height: heightPX + 'px',
        background: '#fff',
        border: '2px solid #000',
        position: 'absolute',
        top: '80px',
        left: '80px',
        zIndex: '5',
        boxShadow: '0 0 10px rgba(0,0,0,0.3)',
        cursor: 'default',
        pointerEvents: 'auto'
      });
      printPageBox.id = "printPageBox";
      labelPreviewBox.appendChild(printPageBox);

      printPageModal.style.display = 'none';

      if (!previewCanvas) {
        alert("Canvas not initialized yet! Please wait for it to load.");
        return;
      }

      try {
        await saveModalFields();
      } catch (err) {
        console.error("Error saving fields:", err);
        alert("❌ Failed to save print page size. Reload canceled.");
      }
    });

    // ---------------- PREVIEW LABEL (NEW) ----------------
    const previewLabelBtn = document.getElementById('previewLabelBtn');
    const sizeModalNew = document.getElementById('sizeModalNew');
    const confirmSizeNew = document.getElementById('confirmSizeNew');
    const cancelSizeNew = document.getElementById('cancelSizeNew');
    const labelWidthNew = document.getElementById('labelWidthNew');
    const labelHeightNew = document.getElementById('labelHeightNew');

    previewLabelBtn.addEventListener('click', () => {
      if (!printPageBox) {
        alert('⚠️ Please create a print page first!');
        return;
      }
      labelWidthNew.value = '';
      labelHeightNew.value = '';
      sizeModalNew.style.display = 'flex';
    });

    cancelSizeNew.addEventListener('click', () => {
      sizeModalNew.style.display = 'none';
    });


    function createPreviewLabelCanvas(wMM, hMM) {
      if (!printPageBox) {
        console.warn('⚠️ printPageBox not ready, skipping label preview.');
        return;
      }

      const pxPerMM = 7.992;
      const w = Math.round(wMM * pxPerMM);
      const h = Math.round(hMM * pxPerMM);

      const oldPreview = document.querySelector('#previewCanvas');
      if (oldPreview) {
        const oldWrapper = oldPreview.closest('div');
        if (oldWrapper && oldWrapper.parentNode) oldWrapper.remove();
      }

      if (previewCanvas) {
        try {
          previewCanvas.dispose();
        } catch (err) {
          console.warn('⚠️ Error disposing old previewCanvas:', err);
        }
        previewCanvas = null;
      }

      const rightOffset = 10;

      const wrapperDiv = document.createElement('div');
      Object.assign(wrapperDiv.style, {
        position: 'absolute',
        top: '0px',
        left: rightOffset + 'px',
        cursor: 'grab',
        zIndex: 10,
        overflow: 'visible'
      });

      const canvasEl = document.createElement('canvas');
      canvasEl.id = 'previewCanvas';
      canvasEl.width = w;
      canvasEl.height = h;
      Object.assign(canvasEl.style, {
        position: 'absolute',
        top: '0px',
        left: '0px',
        background: 'transparent'
      });

      wrapperDiv.appendChild(canvasEl);
      printPageBox.appendChild(wrapperDiv);

      window.previewCanvas = new fabric.Canvas(canvasEl, {
        selection: true,
        preserveObjectStacking: true,
        backgroundColor: 'transparent'
      });
      previewCanvas.wrapperEl = wrapperDiv;

      const bg = new fabric.Rect({
        left: 0,
        top: 0,
        width: w,
        height: h,
        fill: '#fff',
        selectable: false
      });
      previewCanvas.add(bg);
      bg.sendToBack();

      const border = new fabric.Rect({
        left: 2,
        top: 2,
        width: w - 4,
        height: h - 4,
        stroke: '#00BFFF',
        strokeWidth: 2,
        fill: 'transparent',
        strokeDashArray: [10, 5],
        selectable: false,
        evented: false,
        strokeUniform: true,
        paintFirst: 'stroke',
        name: 'labelBorder'
      });

      const objects = previewCanvas.getObjects();
      objects.forEach(obj => {
        if (obj.name === 'labelBorder') previewCanvas.remove(obj);
      });

      previewCanvas.add(border);
      border.center();
      border.bringToFront();
      previewCanvas.renderAll();

      makeWrapperDraggableSmart(wrapperDiv, printPageBox, previewCanvas);
      saveCanvasPositionToDB(wrapperDiv, true);
      restoreCanvasPosition(wrapperDiv, true);

      wrapperDiv.addEventListener('click', e => {
        e.stopPropagation();
        if (selectedCanvasWrapper) selectedCanvasWrapper.style.outline = '';
        selectedCanvasWrapper = wrapperDiv;
        wrapperDiv.style.outline = '2px dashed red';
      });


      if (typeof fetchStickerForm === 'function') fetchStickerForm();
      if (typeof snapshot === "function") snapshot(); // ⭐⭐⭐ ADD


      console.log(`✅ Preview Label created: ${wMM}mm × ${hMM}mm, shifted right by ${rightOffset}px`);




    }

    confirmSizeNew.addEventListener('click', () => {
      const wMM = parseFloat(labelWidthNew.value);
      const hMM = parseFloat(labelHeightNew.value);

      if (isNaN(wMM) || isNaN(hMM) || wMM <= 0 || hMM <= 0) {
        alert('Please enter valid label dimensions in mm');
        return;
      }

      const printPageWidthMM = (printPageBox?.offsetWidth || 0) / 7.992;
      const printPageHeightMM = (printPageBox?.offsetHeight || 0) / 7.992;

      if (wMM > printPageWidthMM || hMM > printPageHeightMM) {
        alert(`❌ Label size exceeds Print Page Box! Max allowed: ${printPageWidthMM.toFixed(2)}mm × ${printPageHeightMM.toFixed(2)}mm`);
        return;
      }

      sizeModalNew.style.display = 'none';
      createPreviewLabelCanvas(wMM, hMM);
      saveModalFields();
      markDone("chk-preview");
    });

    // Auto-load from DB once page + printPageBox ready
    window.addEventListener('load', async () => {
      const checkExist = setInterval(async () => {
        if (printPageBox) {
          clearInterval(checkExist);
          try {
            const res = await fetch("<?= site_url('items/getLastLabelSize') ?>?modelname=" + currentModelName);
            const data = await res.json();
            if (data.status === 'success') {
              createPreviewLabelCanvas(parseFloat(data.label_width_mm), parseFloat(data.label_height_mm));
            }
          } catch (err) {
            console.error('❌ Error loading saved label size:', err);
          }
        }
      }, 300);
    });






    // ---------------- SMART DRAG FUNCTION ----------------
    function makeWrapperDraggableSmart(wrapper, container, fabricCanvas) {
      let isDragging = false;
      let startX, startY;

      wrapper.addEventListener('mousedown', (e) => {
        const target = fabricCanvas.findTarget(e);

        if (target && target.name !== 'background' && target.name !== 'border') {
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






    // ------------------- COPY LABEL SCRIPT -------------------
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

            regenerateQR(qrContent);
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
      const baseCanvasEl = document.getElementById('previewCanvas');
      if (!baseCanvasEl || !previewCanvas) {
        console.error("❌ previewCanvas not found!");
        return null;
      }

      const offsetXCanvas = 45;
      const offsetYCanvas = 19;

      const wrapperDiv = document.createElement('div');
      Object.assign(wrapperDiv.style, {
        position: 'absolute',
        left: restoredPosition?.left !== undefined ? restoredPosition.left + 'px' : (parseInt(baseCanvasEl.style.left) || 0) + previewCanvas.getWidth() + offsetXCanvas + 'px',
        top: restoredPosition?.top !== undefined ? restoredPosition.top + 'px' : (parseInt(baseCanvasEl.style.top) || 0) + offsetYCanvas + 'px',
        cursor: 'grab',
        zIndex: 10,
        overflow: 'visible'
      });

      const newCanvasId = `previewCanvasCopy_${Date.now()}`;
      const newCanvasEl = document.createElement('canvas');
      newCanvasEl.id = newCanvasId;
      newCanvasEl.width = userWidth;
      newCanvasEl.height = userHeight;
      newCanvasEl.style.background = 'transparent';
      wrapperDiv.appendChild(newCanvasEl);
      printPageBox.appendChild(wrapperDiv);

      const newFabricCanvas = new fabric.Canvas(newCanvasId, {
        selection: true,
        preserveObjectStacking: true,
        backgroundColor: 'transparent',
        defaultCursor: 'default'
      });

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

      const strokeW = 2;
      const border = new fabric.Rect({
        left: 2,
        top: 2,
        width: userWidth - 4,
        height: userHeight - 4,
        // stroke: '#00BFFF',
        // strokeWidth: strokeW,
        fill: 'transparent',
        // strokeDashArray: [10, 5],
        selectable: false,
        evented: false,
        strokeUniform: true,
        paintFirst: 'stroke',
        name: 'border'
      });

      const oldB = newFabricCanvas.getObjects().find(o => o.name === 'border');
      if (oldB) newFabricCanvas.remove(oldB);

      newFabricCanvas.add(border);
      border.bringToFront();
      newFabricCanvas.add(border);
      border.bringToFront();

      const sourceObjects = previewCanvas.getObjects().filter(o => !['background', 'border', 'qr'].includes(o.name));
      sourceObjects.forEach(obj => {
        obj.clone(clone => {
          // clone.set({
          //   selectable: false,
          //   evented: false
          // });
          clone.set({
            selectable: true, // ⭐ enable selection
            evented: true
          });

          newFabricCanvas.add(clone);
        });
      });

      const qrObj = previewCanvas.getObjects().find(o => o.name === 'qr');
      if (qrObj) {
        qrObj.clone(clone => {
          // clone.set({
          //   selectable: false,
          //   evented: false
          // });
          clone.set({
            selectable: true, // ⭐ enable selection
            evented: true
          });

          newFabricCanvas.add(clone);
          newFabricCanvas.renderAll();

          function syncQR() {
            clone.set({
              left: qrObj.left,
              top: qrObj.top,
              scaleX: qrObj.scaleX,
              scaleY: qrObj.scaleY,
              angle: qrObj.angle,
              text: qrObj.text
            });
            clone.setCoords();
            newFabricCanvas.renderAll();
          }

          ['moving', 'scaling', 'rotating', 'modified'].forEach(ev =>
            previewCanvas.on(`object:${ev}`, e => {
              if (e.target === qrObj) syncQR();
            })
          );
          previewCanvas.on('text:changed', e => {
            if (e.target === qrObj) syncQR();
          });
        });
      }


      newFabricCanvas.wrapperEl = wrapperDiv;
      window.canvases.push(newFabricCanvas);

      makeWrapperDraggableSmart(wrapperDiv, printPageBox, newFabricCanvas);

      wrapperDiv.addEventListener('click', e => {
        e.stopPropagation();

        if (selectedCanvasWrapper && selectedCanvasWrapper !== wrapperDiv) {
          selectedCanvasWrapper.style.outline = '';
        }

        selectedCanvasWrapper = wrapperDiv;
        wrapperDiv.style.outline = '2px dashed red';
        console.log("✅ Copy Label Selected");
      });

      if (!restoredPosition) saveCanvasPositionToDB(wrapperDiv, true);

      if (typeof snapshot === "function") snapshot(); // ⭐⭐⭐ ADD


      console.log("✅ Copy label created with QR & rounded border (rest unchanged)");
      return newFabricCanvas;
    }

    // ---------------- RESTORE COPY LABEL ----------------
    window.addEventListener('load', async () => {
      const waitForOriginal = setInterval(async () => {
        if (printPageBox && previewCanvas && document.getElementById('previewCanvas')) {
          clearInterval(waitForOriginal);

          try {
            const res = await fetch("<?= site_url('items/getLastCopyLabel') ?>?modelname=" + currentModelName);
            const data = await res.json();

            if (data.status === 'success' && data.copy_width_mm && data.copy_height_mm) {
              const pxPerMM = 8.2;
              const copyW = data.copy_width_mm * pxPerMM;
              const copyH = data.copy_height_mm * pxPerMM;
              const origPositions = JSON.parse(data.positions || '[]');

              if (document.getElementById('previewCanvas')) {
                createCanvasCopy(copyW, copyH, origPositions);
                console.log("✅ Copy Label Restored Successfully!");
              }
            }
          } catch (err) {
            console.error("❌ Error loading copy label:", err);
          }
        }
      }, 400);
    });

    // Deselect on outer click
    document.addEventListener('click', (e) => {
      if (selectedCanvasWrapper && !selectedCanvasWrapper.contains(e.target)) {
        selectedCanvasWrapper.style.outline = '';
        selectedCanvasWrapper = null;
      }
    });



    // 🔹 Save canvas wrapper position (mm)
    function saveCanvasPositionToDB(wrapperDiv, isPreview = true) {
      if (!wrapperDiv) return;

      const pxPerMM = 7.992;
      const leftMM = parseInt(wrapperDiv.style.left || 0) / pxPerMM;
      const topMM = parseInt(wrapperDiv.style.top || 0) / pxPerMM;

      const payload = {
        modelname: currentModelName,
        user_id: "<?= session()->get('user_id') ?>",
        preview_left_mm: isPreview ? leftMM : null,
        preview_top_mm: isPreview ? topMM : null,
        copy_left_mm: !isPreview ? leftMM : null,
        copy_top_mm: !isPreview ? topMM : null
      };

      fetch("<?= site_url('items/saveCanvasPosition') ?>", {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
          },
          body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => console.log('✅ Canvas position saved:', data))
        .catch(err => console.error('❌ Error saving canvas position:', err));
    }

    async function restoreCanvasPosition(wrapperDiv, isPreview = true) {
      try {
        const type = isPreview ? 'preview' : 'copy';
        const res = await fetch(`<?= site_url('items/getCanvasPosition') ?>?modelname=${currentModelName}&canvasType=${type}`);
        const data = await res.json();
        if (data.status === 'success') {
          const pxPerMM = 7.992;
          if (isPreview && data.preview_left_mm !== undefined && data.preview_top_mm !== undefined) {
            wrapperDiv.style.left = data.preview_left_mm * pxPerMM + 'px';
            wrapperDiv.style.top = data.preview_top_mm * pxPerMM + 'px';
          } else if (!isPreview && data.copy_left_mm !== undefined && data.copy_top_mm !== undefined) {
            wrapperDiv.style.left = data.copy_left_mm * pxPerMM + 'px';
            wrapperDiv.style.top = data.copy_top_mm * pxPerMM + 'px';
          }
        }
      } catch (err) {
        console.error('❌ Error restoring canvas position:', err);
      }
    }

    function openModal() {
      stickerModal.style.display = 'block';
      fetchStickerForm();
    }

    function closeModal() {
      stickerModal.style.display = 'none';
    }

    function addModalField(name = '', value = '', counting = '', savedData = null) {
      if (!modalFieldsContainer || !previewCanvas) return;

      try {
        name = decodeURIComponent(name);
        value = decodeURIComponent(value);
      } catch (e) {
        console.warn("Decoding failed, using raw value:", e);
      }

      const lowerName = name.trim().toLowerCase();
      const isTitle = lowerName === 'title';

      if (!isTitle && Array.from(modalFieldsContainer.querySelectorAll('.modal-field-name'))
        .some(f => f.value === name)) return;

      if (!document.querySelector('#qr-fields-heading')) {
        const heading = document.createElement('h5');
        heading.id = 'qr-fields-heading';
        heading.innerHTML = `
          <div style="display:flex; justify-content:flex-end; gap:0px; font-weight:600; color:#333;">
            <span>Count</span>&nbsp;&nbsp;&nbsp;
            <span>Show in QR</span>
          </div>`;
        heading.style.margin = '15px 0';
        modalFieldsContainer.prepend(heading);
      }

      const row = document.createElement('div');
      row.className = 'form-group';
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
                value="${counting}" readonly 
                style="flex:0.4; min-width:50px; max-width:80px; padding:7px 10px; 
                border:1px solid #ccc; border-radius:4px; text-align:center; background:#e0e0e0;">

          <input type="checkbox" class="qr-keyword-checkbox" title="Include Field Name in QR" 
                style="transform:scale(1.2); cursor:pointer;">
          <input type="checkbox" class="qr-include-checkbox" title="Include Value in QR" 
                style="transform:scale(1.2); cursor:pointer;">
        </div>`;

      modalFieldsContainer.appendChild(row);

      const canvasWidth = previewCanvas.getWidth();
      const canvasHeight = previewCanvas.getHeight();

      let left = parseFloat(savedData?.left) || 10 + modalFieldsContainer.children.length * 10;
      let top = parseFloat(savedData?.top) || 10 + modalFieldsContainer.children.length * 10;
      let scaleX = parseFloat(savedData?.scaleX) || 1;
      let scaleY = parseFloat(savedData?.scaleY) || 1;
      let fontSize = parseInt(savedData?.fontSize) || 20;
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
      const objHeight = tempObj.getScaledHeight();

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
      if (!previewCanvas) return;

      const fieldRows = modalFieldsContainer.querySelectorAll('.form-group');
      const baseLabelHeight = previewCanvas.getHeight();

      let estimatedTotalHeight = (fieldRows.length * 22) + 80;
      if (estimatedTotalHeight > baseLabelHeight) {
        if (!spaceAlertShown) {
          alert("Please select the correct dimension! Space is not enough for all fields.");
          spaceAlertShown = true;
          setTimeout(() => {
            spaceAlertShown = false;
          }, 3000);
        }
      }

      previewCanvas.getObjects().forEach(obj => {
        if (!['background', 'logo', 'qrCode', 'barCode', 'barCodePlaceholder'].includes(obj.name)) {
          previewCanvas.remove(obj);
        }
      });

      if (estimatedTotalHeight > baseLabelHeight) {
        previewCanvas.setHeight(estimatedTotalHeight + 50);
      }

      const strokeW = 2;
      const labelBoundary = new fabric.Rect({
        left: 1,
        top: 1,
        width: previewCanvas.getWidth() - 3,
        height: baseLabelHeight - 3,
        fill: 'transparent',
        stroke: '#00BFFF',
        strokeWidth: strokeW,
        strokeDashArray: [10, 5],
        selectable: false,
        evented: false,
        strokeUniform: true,
        paintFirst: 'stroke',
        name: 'labelBoundary'
      });

      const oldBoundary = previewCanvas.getObjects().find(o => o.name === 'labelBoundary');
      if (oldBoundary) previewCanvas.remove(oldBoundary);

      previewCanvas.add(labelBoundary);
      labelBoundary.bringToFront();

      let currentTop = 15;
      const verticalGap = 5;

      fieldRows.forEach((row, idx) => {
        const fieldName = row.querySelector('.modal-field-name')?.value || '';
        const fieldValue = row.querySelector('.modal-field-value')?.value || '';
        if (!fieldValue) return;

        let fontSize = (fieldName.toLowerCase() === 'title') ? 16 : 14;
        let displayText = (fieldName.toLowerCase() === 'title') ? fieldValue : `${fieldName}: ${fieldValue}`;

        const fieldObj = new fabric.Textbox(displayText, {
          left: 15,
          top: currentTop,
          width: 250,
          fontSize: fontSize,
          fontWeight: 'bold',
          fontFamily: 'Verdana',
          selectable: !isLocked,
          name: `field_${fieldName}_${idx}`
        });

        previewCanvas.add(fieldObj);
        fieldObj.setCoords();

        currentTop += (fieldObj.getScaledHeight()) + verticalGap;
      });

      previewCanvas.renderAll();
    }

    function loadModalFieldsFromDB(savedData = {}) {
      if (!modalFieldsContainer) return;

      modalFieldsContainer.innerHTML = '';

      const names = savedData.field_name?.split(',') || [];
      const values = savedData.field_value?.split(',') || [];
      const countings = savedData.counting?.split(',') || [];
      const lefts = savedData.field_left?.split(',') || [];
      const tops = savedData.field_top?.split(',') || [];
      const scaleXs = savedData.field_scaleX?.split(',') || [];
      const scaleYs = savedData.field_scaleY?.split(',') || [];
      const rotations = savedData.field_rotation?.split(',') || [];
      const fontSizes = savedData.field_fontsize?.split(',') || [];
      const fontWeights = savedData.field_fontweight?.split(',') || [];
      const fontFamilies = savedData.field_fontfamily?.split(',') || [];

      let autoTop = 15;
      const gap = 5;

      for (let i = 0; i < names.length; i++) {
        addModalField(
          names[i],
          values[i],
          countings[i] || '', {
            left: lefts[i],
            top: tops[i],
            scaleX: scaleXs[i],
            scaleY: scaleYs[i],
            rotation: rotations[i],
            fontSize: fontSizes[i],
            fontWeight: fontWeights[i],
            fontFamily: fontFamilies[i]
          }
        );

        if (!tops[i]) {
          autoTop += (parseFloat(fontSizes[i]) || 12) + gap;
        }
      }

      renderModalFieldsToCanvas();
      renderDefaultProductAndModel();
      addDefaultProductAndModelFields();
    }

    // Add Product Name + Model Name to Canvas by default
    function renderDefaultProductAndModel() {
      if (!previewCanvas) return;

      previewCanvas.getObjects().forEach(obj => {
        if (['productName_0', 'model'].includes(obj.name)) {
          previewCanvas.remove(obj);
        }
      });

      const productName = document.getElementById("productName")?.value?.trim() || '';
      if (productName) {
        const productObj = new fabric.Textbox(productName, {
          left: 20,
          top: 20,
          fontSize: 26,
          fontWeight: 'bold',
          fontFamily: 'Verdana',
          name: 'productName_0',
          selectable: true,
          evented: true
        });
        previewCanvas.add(productObj);
        productObj.setCoords();
        labelFieldState['productName_0'] = {
          text: productName,
          left: 20,
          top: 20,
          fontSize: 26,
          fontWeight: 'bold',
          scaleX: 1,
          scaleY: 1,
          rotation: 0
        };
      }

      const modelVal = document.getElementById("modelInput")?.value?.trim() || '';
      if (modelVal) {
        const modelObj = new fabric.Textbox(`${modelVal}`, {
          left: 20,
          top: 70,
          fontSize: 26,
          fontWeight: 'bold',
          fontFamily: 'Verdana',
          name: 'model',
          selectable: true,
          evented: true
        });
        previewCanvas.add(modelObj);
        modelObj.setCoords();
        labelFieldState['model'] = {
          text: `${modelVal}`,
          left: 20,
          top: 70,
          fontSize: 26,
          fontWeight: 'bold',
          scaleX: 1,
          scaleY: 1,
          rotation: 0
        };
      }

      previewCanvas.renderAll();
    }

    function addDefaultProductAndModelFields() {
      const productName = document.getElementById("productName")?.value?.trim() || '';
      const modelVal = document.getElementById("modelInput")?.value?.trim() || '';

      if (!modalFieldsContainer) return;

      const existingFields = Array.from(modalFieldsContainer.querySelectorAll('.modal-field-name'))
        .map(input => input.value.trim().toLowerCase());
      const existingValues = Array.from(modalFieldsContainer.querySelectorAll('.modal-field-value'))
        .map(input => input.value.trim().toLowerCase());

      if (productName && !existingValues.includes(productName.toLowerCase())) {
        addModalField('title', productName);
      }

      if (modelVal && !existingValues.includes(modelVal.toLowerCase())) {
        addModalField('title', modelVal);
      }

      renderModalFieldsToCanvas();
    }

    function updateLabelContent(canvasInstance, appendOnly = false) {
      if (!appendOnly) {
        canvasInstance.getObjects().forEach(obj => {
          if (!['background', 'logo', 'qrCode', 'barCode'].includes(obj.name)) {
            canvasInstance.remove(obj);
          }
        });
      }

      let topPosition = 10;

      const addTextBox = (text, objName, fontWeight = 'normal', fontSize = 40) => {
        if (!text) return;
        const textbox = new fabric.Textbox(text, {
          left: 10,
          top: topPosition,
          width: 400,
          fontSize,
          fontWeight,
          fill: '#000',
          fontFamily: 'Verdana',
          selectable: !isLocked,
          evented: !isLocked,
          hasControls: !isLocked,
          name: objName,
          editable: false
        });
        textbox.scaleX = 0.6;
        textbox.scaleY = 0.8;
        canvasInstance.add(textbox);
        textbox.setCoords();
        topPosition += textbox.height * textbox.scaleY + 8;
      };

      const productName = document.getElementById("productName")?.value?.trim() || '';
      addTextBox(productName, 'productName_0', 'bold', 32);

      const modelVal = document.getElementById("modelInput")?.value?.trim() || '';
      if (modelVal) addTextBox(`Model: ${modelVal}`, 'model', 'bold', 30);

      const fieldNames = Array.from(document.querySelectorAll('.modal-field-name')).map(f => f.value.trim());
      const fieldValues = Array.from(document.querySelectorAll('.modal-field-value')).map(f => f.value.trim());

      for (let i = 0; i < fieldNames.length; i++) {
        const fieldName = fieldNames[i];
        const fieldValue = fieldValues[i];
        if (!fieldValue) continue;

        const lowerName = fieldName.toLowerCase();
        const fieldObjName = `field_${fieldName}_${i}`;
        const displayText = lowerName === 'title' ?
          fieldValue :
          `${fieldName}: ${fieldValue}`;

        addTextBox(displayText, fieldObjName, 'bold', 30);
      }

      canvasInstance.renderAll();
    }

    // 🔥 Page load auto-fetch
    window.addEventListener("load", () => {
      fetchStickerForm();
      openModal();
      loadLastQRPosition();
    });

    function fetchStickerForm() {
      if (!modalFieldsContainer) return;

      modalFieldsContainer.innerHTML = '';

      fetch("<?= site_url('items/getFields') ?>?modelname=" + encodeURIComponent(currentModelName))
        .then(res => res.json())
        .then(data => {
          if (data.status !== 'success') return;

          const forms = data.fields.filter(f => f.modelname === currentModelName);
          if (!forms.length) return;

          const form = forms[0];

          const savedData = {
            field_name: form.field_name || '',
            field_value: form.field_value || '',
            counting: form.counting || '',
            field_left: form.field_left || '',
            field_top: form.field_top || '',
            field_scaleX: form.field_scaleX || '',
            field_scaleY: form.field_scaleY || '',
            field_rotation: form.field_rotation || '',
            field_fontsize: form.field_fontsize || '',
            field_fontweight: form.field_fontweight || '',
            field_fontfamily: form.field_fontfamily || ''
          };

          loadModalFieldsFromDB(savedData);

          if (form.qr_node_id) {
            const nodeId = form.qr_node_id;
            const qrSizeMm = form.qr_size_mm || 12;

            const nodeDropdown = document.getElementById("nodeDropdown");
            if (nodeDropdown) nodeDropdown.value = nodeId;

            const nodeInput = document.getElementById("Nodeinput");
            if (nodeInput) nodeInput.value = nodeId;

            const qrSizeInput = document.getElementById("qrSizeInput");
            if (qrSizeInput) qrSizeInput.value = qrSizeMm;

            const model = currentModelName;
            const dom = document.getElementById("domInput")?.value || "";

            let qrContent = `EF/${model}/${dom}/${nodeId}`;

            const fieldRows = document.querySelectorAll("#modalFieldsContainer .form-group");
            let extraData = {};
            fieldRows.forEach((row, idx) => {
              const keywordCb = row.querySelector(".qr-keyword-checkbox");
              const valueCb = row.querySelector(".qr-include-checkbox");
              const fieldName = row.querySelector(".modal-field-name")?.value || "";
              const fieldValue = row.querySelector(".modal-field-value")?.value || "";

              let fieldContent = "";
              if (keywordCb?.checked && fieldName) fieldContent += fieldName;
              if (valueCb?.checked && fieldValue) fieldContent += (fieldContent ? ":" : "") + fieldValue;
              if (fieldContent) {
                qrContent += `/${fieldContent}`;
                extraData[`Field ${idx+1}`] = fieldContent;
              }
            });

            window.currentQRData = {
              NodeID: nodeId,
              QRSizeMM: qrSizeMm,
              Model: model,
              DOM: dom,
              ...extraData
            };

            const qrLeft = parseFloat(form.qr_position_left ?? 50);
            const qrTop = parseFloat(form.qr_position_top ?? 50);
            const qrScaleX = parseFloat(form.qr_position_scaleX ?? 1);
            const qrScaleY = parseFloat(form.qr_position_scaleY ?? 1);
            const qrRotation = parseFloat(form.qr_position_rotation ?? 0);

            regenerateQR(qrContent, {
              left: qrLeft,
              top: qrTop,
              scaleX: qrScaleX,
              scaleY: qrScaleY,
              rotation: qrRotation,
              qrSizeMm: qrSizeMm
            });
          }
        })
        .catch(err => console.error(err));
    }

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

    async function loadLastQRPosition() {
      if (!currentModelName || !previewCanvas) return;

      try {
        const res = await fetch(`<?= site_url('items/getQRPosition?modelname=') ?>${currentModelName}`);
        const data = await res.json();

        if (data.status === 'success') {
          const qrPos = data.qr_position;

          let qrObj = previewCanvas.getObjects().find(o => o.name === 'qrCode');
          if (qrObj && qrPos) {
            qrObj.set({
              left: qrPos.left,
              top: qrPos.top,
              scaleX: qrPos.scaleX,
              scaleY: qrPos.scaleY,
              angle: qrPos.rotation
            });
            previewCanvas.renderAll();
          }
        }
      } catch (err) {
        console.error("Error loading QR position:", err);
      }
    }


    /*<<<<<<<< AUTO SAVE CONFIG >>>>>*/
    let autoSaveInterval = null;
    let isSaving = false;
    let lastSavedHash = null;

    /*<<<<<< HASH GENERATOR (change detect)  >>>>>>*/
    function generateSaveHash(payload) {
      return JSON.stringify(payload);
    }

    /*<<<<<<<<<  SAVE FUNCTION (AUTO + MANUAL) >>>>>>*/
    async function saveModalFields() {
      if (isSaving) return;
      isSaving = true;

      try {
        if (!previewCanvas) {
          console.warn("Canvas not initialized");
          return;
        }

        const fieldNames = Array.from(document.querySelectorAll('.modal-field-name')).map(f => f.value.trim());
        const fieldValues = Array.from(document.querySelectorAll('.modal-field-value')).map(f => f.value.trim());
        const countings = Array.from(document.querySelectorAll('.modal-field-counting')).map(f => f.value.trim());

        const fieldLefts = [],
          fieldTops = [],
          fieldScaleXs = [],
          fieldScaleYs = [],
          fieldRotations = [],
          fieldFontSizes = [],
          fieldFontWeights = [],
          fieldFontFamilies = [];

        const canvasFields = previewCanvas.getObjects().map(obj => {
          let leftNum = Number(obj.left) || 0;
          let topNum = Number(obj.top) || 0;
          let scaleXNum = Number(obj.scaleX) || 1;
          let scaleYNum = Number(obj.scaleY) || 1;
          let angleNum = Number(obj.angle) || 0;
          const isQR = obj.name === 'qrCode';

          if (obj.type === 'group') {
            const bounds = obj.getBoundingRect();
            leftNum = bounds.left || 0;
            topNum = bounds.top || 0;
          }

          if (!isQR) {
            fieldLefts.push(leftNum.toFixed(3));
            fieldTops.push(topNum.toFixed(3));
            fieldScaleXs.push(scaleXNum.toFixed(3));
            fieldScaleYs.push(scaleYNum.toFixed(3));
            fieldRotations.push(angleNum.toFixed(3));
            fieldFontSizes.push(parseInt(obj.fontSize || 12));
            fieldFontWeights.push(obj.fontWeight || 'normal');
            fieldFontFamilies.push(obj.fontFamily || 'Arial');
          }

          return {
            id: obj.dbId || null,
            field_name: obj.name || '',
            field_value: obj.text || '',
            counting: labelFieldState?.[obj.name]?.counting || '',
            left: leftNum,
            top: topNum,
            scaleX: scaleXNum,
            scaleY: scaleYNum,
            rotation: angleNum
          };
        });

        const widthPX = printPageBox ? Math.round(printPageBox.offsetWidth) : null;
        const heightPX = printPageBox ? Math.round(printPageBox.offsetHeight) : null;
        const widthMM = widthPX ? (widthPX / 7.992).toFixed(2) : null;
        const heightMM = heightPX ? (heightPX / 7.992).toFixed(2) : null;

        const payload = {
          modelname: currentModelName,
          user_id: "<?= session()->get('user_id') ?>",
          field_name: fieldNames.join(','),
          field_value: fieldValues.join(','),
          counting: countings.join(','),
          field_left: fieldLefts.join(','),
          field_top: fieldTops.join(','),
          field_scaleX: fieldScaleXs.join(','),
          field_scaleY: fieldScaleYs.join(','),
          field_rotation: fieldRotations.join(','),
          field_fontsize: fieldFontSizes.join(','),
          field_fontweight: fieldFontWeights.join(','),
          field_fontfamily: fieldFontFamilies.join(','),
          canvas_fields: canvasFields,
          width_mm: parseFloat(widthMM),
          height_mm: parseFloat(heightMM),
          width_px: widthPX,
          height_px: heightPX
        };

        const currentHash = generateSaveHash(payload);
        if (currentHash === lastSavedHash) {
          return;
        }

        const res = await fetch("<?= site_url('items/saveFields') ?>", {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
          },
          body: JSON.stringify(payload)
        });

        const data = await res.json();

        if (data.status === 'success') {
          lastSavedHash = currentHash;
          console.log("✅ Auto-saved at", new Date().toLocaleTimeString());
        } else {
          console.error("❌ Save failed", data);
        }

      } catch (err) {
        console.error("❌ saveModalFields error:", err);
      } finally {
        isSaving = false;
      }
    }

    /* <<<<  AUTO SAVE EVERY 2 MINUTES  >>>>> */
    document.addEventListener("DOMContentLoaded", () => {
      autoSaveInterval = setInterval(() => {
        saveModalFields();
      }, 120000); // 2 minutes
    });







    async function saveAndUpdatePreview() {
      console.log("🚀 Updating Canvas Preview reliably...");

      try {
        if (!previewCanvas) {
          alert("⚠️ Preview Canvas not found!");
          return;
        }

        const inputs = document.querySelectorAll('.app-container input[type="text"]');
        let canvasObjects = previewCanvas.getObjects().filter(obj =>
          (obj.type === 'text' || obj.type === 'i-text' || obj.type === 'textbox') && obj.name !== 'logo'
        );

        // Keep track of used canvas objects to prevent duplicates
        let usedIndices = new Set();
        let currentTop = 10;

        for (let i = 0; i < inputs.length; i += 2) {
          const labelName = inputs[i]?.value.trim() || "";
          const labelValue = inputs[i + 1]?.value.trim() || "";

          if (!labelName && !labelValue) continue;

          let finalString = labelName.toLowerCase() === 'title' ?
            labelValue :
            (labelName && labelValue ? `${labelName} : ${labelValue}` : labelName || labelValue);

          // Check if there is an existing object that hasn't been used
          let existingObj = canvasObjects.find((obj, idx) => !usedIndices.has(idx));
          let fontSize = 14;
          let lineHeight = 0.8; // minimum safe lineHeight
          let width = 600;

          if (existingObj) {
            // Update existing object
            existingObj.set({
              text: finalString,
              fontWeight: existingObj.fontWeight || 'bold',
              fontStyle: existingObj.fontStyle || 'normal',
              fontSize: existingObj.fontSize || fontSize,
              lineHeight: Math.max(existingObj.lineHeight || lineHeight, 0.8),
              width: existingObj.width || width,
              fontFamily: existingObj.fontFamily || 'Verdana',
              fill: existingObj.fill || '#000',
              textAlign: existingObj.textAlign || 'left',
              top: currentTop,
              splitByGrapheme: true, // prevents fragmented text
              objectCaching: false
            });
            existingObj.setCoords();
            usedIndices.add(canvasObjects.indexOf(existingObj));
          } else {
            // Add new text object
            const newText = new fabric.Textbox(finalString, {
              left: 10,
              top: currentTop,
              fontSize: fontSize,
              fontWeight: 'bold',
              fontStyle: 'normal',
              lineHeight: lineHeight,
              width: width,
              fontFamily: 'Verdana',
              fill: '#000',
              textAlign: 'left',
              splitByGrapheme: true,
              objectCaching: false
            });
            previewCanvas.add(newText);
          }

          // Dynamically move to next top position
          let tempObj = existingObj || previewCanvas.item(previewCanvas.size() - 1);
          currentTop += tempObj.height * tempObj.scaleY + 4;
        }

        // Remove any leftover unused objects
        canvasObjects.forEach((obj, idx) => {
          if (!usedIndices.has(idx)) previewCanvas.remove(obj);
        });

        previewCanvas.renderAll();

        // Call existing sync function if present
        if (typeof syncCopiesFromOriginal === "function") await syncCopiesFromOriginal();

        // Save full canvas data to backend
        await saveCanvasData(); // Ensure this function sends full objects as JSON

        alert("✅ Preview Updated & Saved correctly!");

      } catch (err) {
        console.error("🚨 Update Error:", err);
      }
    }


    window.addEventListener("load", () => {
      fetchStickerForm();
      openModal();
      loadLastQRPosition();
    });


    const $ = (id) => document.getElementById(id);

    async function fetchNodeIds(modelname) {
      try {
       // let response = await fetch(`/index.php/items/getNodeId?modelname=${encodeURIComponent(modelname)}`);
       
       let response = await fetch("<?= site_url('items/getNodeId') ?>?modelname=" + encodeURIComponent(modelname));
       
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
      return new Promise((resolve, reject) => {
        if (!previewCanvas || !qrContent) return resolve();

        const qrSizeMm = opts.qrSizeMm || getQrSizeMm();
        const qrSizePx = mmToPx(qrSizeMm);

        // Calculate max characters for this QR size
        const maxChars = getMaxCharsForQRSize(qrSizeMm);
        
        // Check character limit
        if (qrContent.length > maxChars) {
          const errorMsg = `⚠️ Data too long (${qrContent.length} characters) for ${qrSizeMm}mm QR.\nMax allowed: ${maxChars} characters.\n\nCurrent data: "${qrContent.substring(0, 50)}${qrContent.length > 50 ? '...' : ''}"`;
          alert(errorMsg);
          return reject(new Error(errorMsg));
        }

        const exQR = previewCanvas.getObjects().find(o => o.name === 'qrCode');
        if (exQR) previewCanvas.remove(exQR);

        const baseQr = new QRious({
          value: qrContent,
          size: qrSizePx * 4,
          foreground: '#000000'
        });
        const qrURL = baseQr.toDataURL();
        window.currentQRDataURL = qrURL;
        window.lastQRContent = qrContent;

        fabric.Image.fromURL(qrURL, img => {
          const scale = qrSizePx / img.width;
          img.set({
            originX: 'center',
            originY: 'center',
            scaleX: scale,
            scaleY: scale
          });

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
            selectable: true,
            evented: true,
            scaleX: opts.scaleX || 1,
            scaleY: opts.scaleY || 1,
            angle: opts.rotation || 0,
            name: 'qrCode'
          });

          qrGroup.left = typeof opts.left === 'number' ? opts.left : 20;
          qrGroup.top = typeof opts.top === 'number' ? opts.top : 20;

          previewCanvas.add(qrGroup);
          previewCanvas.renderAll();
          
          // Show character count in console
          console.log(`✅ QR Generated: ${qrSizeMm}mm, ${qrContent.length}/${maxChars} characters`);
          resolve();
        }, err => reject(err));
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

      // Get current QR size
      const qrSizeInput = document.getElementById("qrSizeInput");
      const qrSizeMm = qrSizeInput?.value || 12;
      const maxChars = getMaxCharsForQRSize(parseFloat(qrSizeMm));
      
      // Validate before generating
      if (qrContent.length > maxChars) {
        const errorMsg = `⚠️ QR data (${qrContent.length} characters) exceeds limit for ${qrSizeMm}mm QR (${maxChars} characters).\n\nPlease:\n1. Use larger QR size, or\n2. Reduce data by unchecking some fields`;
        alert(errorMsg);
        return;
      }

      window.currentQRData = {
        NodeID: nodeId,
        Model: model,
        DOM: dom
      };

      regenerateQR(qrContent);

      const payload = {
        modelname: currentModelName,
        qr_node_id: nodeId,
        qr_size_mm: qrSizeMm,
        user_id: "<?= session()->get('user_id') ?>"
      };

      fetch("<?= site_url('items/saveFields') ?>", {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
          },
          body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') {
            console.log("✅ Node ID + QR size updated successfully:", payload);
          } else {
            console.warn("❌ Node ID save failed:", data.message);
          }
        })
        .catch(err => console.error("❌ Node ID save error:", err));
    }

    document.addEventListener("DOMContentLoaded", function() {
      const qrSizeInput = document.getElementById("qrSizeInput");
      if (!qrSizeInput) return;

      // Initialize character counter
      updateQRCharacterCounter();
      
      qrSizeInput.addEventListener("change", function() {
        // Update character counter
        updateQRCharacterCounter();
        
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

        // Get max characters for new size
        const qrSizeMm = qrSizeInput.value || 12;
        const maxChars = getMaxCharsForQRSize(parseFloat(qrSizeMm));
        
        // Validate before generating
        if (qrContent.length > maxChars) {
          const errorMsg = `⚠️ QR data (${qrContent.length} characters) exceeds limit for ${qrSizeMm}mm QR (${maxChars} characters).\n\nPlease:\n1. Use larger QR size, or\n2. Reduce data by unchecking some fields`;
          alert(errorMsg);
          
          // Revert to previous valid size if available
          const previousValidSize = window.lastValidQRSize || 12;
          this.value = previousValidSize;
          updateQRCharacterCounter();
          return;
        } else {
          window.lastValidQRSize = qrSizeMm;
        }

        window.currentQRData = {
          NodeID: nodeId,
          Model: model,
          DOM: dom
        };

        regenerateQR(qrContent);

        const payload = {
          modelname: currentModelName,
          qr_node_id: nodeId,
          qr_size_mm: qrSizeMm,
          user_id: "<?= session()->get('user_id') ?>"
        };

        fetch("<?= site_url('items/saveFields') ?>", {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
              'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
            },
            body: JSON.stringify(payload)
          })
          .then(res => res.json())
          .then(data => {
            if (data.status === 'success') {
              console.log("✅ QR size updated successfully:", payload);
            } else {
              console.warn("❌ QR size save failed:", data.message);
            }
          })
          .catch(err => console.error("❌ QR size save error:", err));
      });
    });

    // Add a check button to verify current QR data length
    document.addEventListener("DOMContentLoaded", function() {
      // Add a check button next to QR size (optional)
      const qrSizeInput = document.getElementById("qrSizeInput");
      if (qrSizeInput && qrSizeInput.parentNode) {
        const checkButton = document.createElement("button");
        checkButton.textContent = "Check Limit";
        checkButton.style.cssText = `
          margin-left: 8px;
          padding: 4px 8px;
          font-size: 11px;
          background: #4285f4;
          color: white;
          border: none;
          border-radius: 3px;
          cursor: pointer;
        `;
        checkButton.title = "Check if current data fits selected QR size";
        checkButton.onclick = function() {
          const qrSizeMm = parseFloat(qrSizeInput.value) || 12;
          const maxChars = getMaxCharsForQRSize(qrSizeMm);
          const currentLength = calculateCurrentQRDataLength();
          
          if (currentLength === 0) {
            alert("No QR data to check. Please select a Node ID first.");
            return;
          }
          
          const percentage = Math.round((currentLength / maxChars) * 100);
          let message = `QR Size: ${qrSizeMm}mm\n`;
          message += `Max Capacity: ${maxChars} characters\n`;
          message += `Current Data: ${currentLength} characters\n`;
          message += `Usage: ${percentage}%\n\n`;
          
          if (currentLength > maxChars) {
            message += `❌ Data exceeds limit by ${currentLength - maxChars} characters!\n`;
            message += `Please reduce data or use larger QR size.`;
          } else if (percentage > 90) {
            message += `⚠️ Warning: Close to capacity!\n`;
            message += `Consider using larger QR size for reliability.`;
          } else {
            message += `✅ OK: Data fits within limit.`;
          }
          
          alert(message);
        };
        
        qrSizeInput.parentNode.appendChild(checkButton);
      }
    });














    function applyLogoToPreview() {
      if (!window.currentLogoURL || !previewCanvas) return;

      const existing = previewCanvas.getObjects().find(o => o.name === 'logo');
      if (existing) {
        previewCanvas.remove(existing);
      }

      fabric.Image.fromURL(window.currentLogoURL, imgObj => {
        const padding = 20;
        const maxW = (previewCanvas.width - 2 * padding) * 0.5;
        const maxH = (previewCanvas.height / 5) * 0.5;
        let scale = 1;

        if (imgObj.width > maxW || imgObj.height > maxH) {
          scale = Math.min(maxW / imgObj.width, maxH / imgObj.height);
        }

        imgObj.set({
          left: (previewCanvas.width - imgObj.width * scale) / 2,
          top: padding,
          scaleX: scale,
          scaleY: scale,
          selectable: true,
          evented: true,
          hasControls: true,
          lockUniScaling: false,
          name: 'logo'
        });

        previewCanvas.add(imgObj);
        previewCanvas.bringToFront(imgObj);
        previewCanvas.setActiveObject(imgObj);
        previewCanvas.renderAll();
      });
    }

    document.getElementById("logoUpload").addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (!file) return;
      this.value = '';

      const reader = new FileReader();
      reader.onload = function(event) {
        const img = new Image();
        img.onload = function() {
          const tmp = document.createElement('canvas');
          tmp.width = img.width;
          tmp.height = img.height;
          const ctx = tmp.getContext('2d');
          ctx.drawImage(img, 0, 0);

          const imageData = ctx.getImageData(0, 0, tmp.width, tmp.height);
          const d = imageData.data;
          for (let i = 0; i < d.length; i += 4) {
            const avg = (d[i] + d[i + 1] + d[i + 2]) / 3;
            const v = avg > 128 ? 255 : 0;
            d[i] = d[i + 1] = d[i + 2] = v;
          }
          ctx.putImageData(imageData, 0, 0);

          window.currentLogoURL = tmp.toDataURL();
          applyLogoToPreview();
          syncLogoToAllCanvases();
        };
        img.src = event.target.result;
      };
      reader.readAsDataURL(file);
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


    function generateBarcode() {
      const value = $("barcodeValue").value.trim();
      const type = $("barcodeType").value;
      if (!type || !value) return;

      const validation = validateBarcode(value, type);
      if (validation !== true) {
        alert("⚠ " + validation);
        $("barcodeType").value = "";
        return;
      }

      const sizeConfig = getBarcodeSizeConfig();

      try {
        const hiddenCanvas = document.createElement("canvas");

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
            lineColor: "#080808ff"
          });
        }

        window.currentBarcodeDataURL = hiddenCanvas.toDataURL("image/png");

        if (previewCanvas) {
          addOrReplaceImage(previewCanvas, window.currentBarcodeDataURL, {
            left: 100,
            top: 230,
            scaleX: 0.5,
            scaleY: 0.3
          }, 'barCode');
          previewCanvas.renderAll();
        }
      } catch (err) {
        alert("⚠ Error generating " + type + " barcode!\n\n" + err.message);
        $("barcodeType").value = "";
      }
    }

    $("barcodeType").addEventListener('change', generateBarcode);
    $("barcodeValue").addEventListener('blur', generateBarcode);
    $("barcodeSize")?.addEventListener("change", generateBarcode);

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

    function addQRCodeWithCenterEF(nodeId) {
      if (!previewCanvas || !nodeId) return;

      const qrURL = makeQRDataURL(nodeId, 115, '#111111');

      fabric.Image.fromURL(qrURL, qrImg => {
        const maxW = 110;
        const maxH = 110;
        let scale = Math.min(maxW / qrImg.width, maxH / qrImg.height);

        qrImg.set({
          scaleX: scale,
          scaleY: scale
        });

        const efText = new fabric.Text('EF', {
          fontSize: 18,
          fontWeight: 'bold',
          fill: '#ff0000',
          originX: 'center',
          originY: 'center'
        });

        const qrGroup = new fabric.Group([qrImg, efText], {
          left: 245,
          top: 60,
          selectable: !isLocked,
          evented: !isLocked,
          name: 'qrCode'
        });

        const existing = previewCanvas.getObjects().find(o => o.name === 'qrCode');
        if (existing) previewCanvas.remove(existing);

        previewCanvas.add(qrGroup);
        previewCanvas.renderAll();
      });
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


    async function syncCopiesFromOriginal() {
      const clonePromises = canvases.map(copyCanvas => {
        if (!copyCanvas || copyCanvas === previewCanvas) return Promise.resolve();

        return new Promise(resolveCanvas => {
          try {
            // 🔹 Preserve only background & border
            const preserved = copyCanvas.getObjects().filter(
              o => o.name === 'background' || o.name === 'border'
            );

            // 🔹 Remove others safely (no mutation during loop)
            const toRemove = copyCanvas.getObjects().filter(
              o => !preserved.includes(o)
            );
            toRemove.forEach(o => copyCanvas.remove(o));

            const scaleX = copyCanvas.getWidth() / previewCanvas.getWidth();
            const scaleY = copyCanvas.getHeight() / previewCanvas.getHeight();

            const objPromises = previewCanvas.getObjects().map(obj => {
              if (obj.name === 'background' || obj.name === 'border') {
                return Promise.resolve();
              }

              return new Promise(resolveObj => {
                obj.clone(cloned => {
                  if (!cloned) return resolveObj();

                  // 🔹 Universal transform (Bartender-style)
                  cloned.set({
                    left: obj.left * scaleX,
                    top: obj.top * scaleY,
                    scaleX: obj.scaleX * scaleX,
                    scaleY: obj.scaleY * scaleY,
                    angle: obj.angle,
                    name: obj.name
                  });

                  // 🔹 Text: keep fontSize unchanged
                  if (cloned.type === "text" || cloned.type === "textbox") {
                    cloned.set({
                      text: obj.text,
                      fontSize: obj.fontSize,
                      fontFamily: obj.fontFamily,
                      fontWeight: obj.fontWeight,
                      lineHeight: obj.lineHeight,
                      textAlign: obj.textAlign
                    });
                  }

                  // 🔹 Image reload safety
                  if (cloned.type === "image" && obj._element?.src) {
                    const img = new Image();
                    img.crossOrigin = "anonymous";
                    img.onload = () => {
                      cloned.setElement(img);
                      cloned.setCoords();
                      copyCanvas.add(cloned);
                      resolveObj();
                    };
                    img.src = obj._element.src;
                  } else {
                    cloned.setCoords();
                    copyCanvas.add(cloned);
                    resolveObj();
                  }
                });
              });
            });

            Promise.all(objPromises).then(() => {
              copyCanvas.renderAll(); // 🔹 render ONCE
              resolveCanvas();
            });

          } catch (err) {
            console.warn("⚠️ Sync failed:", err);
            resolveCanvas();
          }
        });
      });

      await Promise.all(clonePromises);
      console.log("✅ All copies synced correctly (Bartender-style)");
    }



    function updateProgress(stepId) {
      const statusEl = document.getElementById('tick-step' + stepId);
      if (statusEl) {
        statusEl.style.visibility = 'visible';
        statusEl.innerHTML = "✅";
        statusEl.style.color = "green";
      }
    }

    confirmPrintPage.addEventListener('click', async () => {
      const widthMM = parseFloat(printPageWidthInput.value);
      const heightMM = parseFloat(printPageHeightInput.value);

      if (isNaN(widthMM) || isNaN(heightMM) || widthMM <= 0 || heightMM <= 0) {
        alert('Please enter valid dimensions in mm');
        return;
      }

      const widthPX = widthMM * 7.992;
      const heightPX = heightMM * 7.992;

      if (printPageBox) printPageBox.remove();

      printPageBox = document.createElement('div');
      printPageBox.id = "printPageBox";

      Object.assign(printPageBox.style, {
        width: widthPX + 'px',
        height: heightPX + 'px',
        background: '#fff',
        border: '2px solid #000',
        position: 'absolute',
        top: '80px',
        left: '80px',
        zIndex: '5'
      });

      labelPreviewBox.appendChild(printPageBox);

      const tick = document.getElementById('tick-step1');
      if (tick) {
        tick.style.visibility = 'visible';
      }

      printPageModal.style.display = 'none';
    });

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

    function calculateLabelLayout(paperSize, labelSize, margins) {
      const paper = getPaperDimensions(paperSize);
      const usableWidth = paper.width - margins.left - margins.right;
      const usableHeight = paper.height - margins.top - margins.bottom;

      const cols = Math.floor(usableWidth / labelSize.width);
      const rows = Math.floor(usableHeight / labelSize.height);

      return {
        cols: cols,
        rows: rows,
        total: cols * rows,
        spacing: {
          horizontal: (usableWidth - (cols * labelSize.width)) / (cols - 1) || 0,
          vertical: (usableHeight - (rows * labelSize.height)) / (rows - 1) || 0
        }
      };
    }
  </script>

  <script>
    /* <<<<<<<<<<< SIMPLE STABLE LABEL EDITOR CONTROLLER >>>>>>>>> */

    (function() {

      let history = [];
      let redo = [];
      let restoring = false;

      function getCanvases() {
        const arr = [];
        if (window.previewCanvas) arr.push(window.previewCanvas);
        if (Array.isArray(window.canvases)) arr.push(...window.canvases);
        return arr.filter(Boolean);
      }

      /* =========================
         HISTORY
      ========================= */

      function snapshot() {
        if (restoring) return;

        const cvs = getCanvases();
        if (!cvs.length) return;

        history.push(JSON.stringify(cvs.map(c => c.toDatalessJSON(['name']))));
        if (history.length > 40) history.shift();
        redo = [];
      }

      async function restore(state) {
        restoring = true;

        const data = JSON.parse(state);
        const cvs = getCanvases();

        await Promise.all(data.map((d, i) =>
          new Promise(res => cvs[i]?.loadFromJSON(d, () => {
            cvs[i].renderAll();
            res();
          }))
        ));

        restoring = false;
      }

      async function undo() {
        if (history.length < 2) return;
        const cur = history.pop();
        redo.push(cur);
        await restore(history[history.length - 1]);
      }

      async function redoAction() {
        if (!redo.length) return;
        const s = redo.pop();
        history.push(s);
        await restore(s);
      }

      /* =========================
         DELETE
      ========================= */

      function deleteSelected() {

        let changed = false;

        getCanvases().forEach(cv => {
          cv.getActiveObjects().forEach(o => {
            cv.remove(o);
            changed = true;
          });
          cv.discardActiveObject();
          cv.renderAll();
        });

        if (changed) snapshot();
      }

      /* =========================
         STYLE
      ========================= */

      function applyStyle(cb) {
        getCanvases().forEach(cv => {
          cv.getActiveObjects().forEach(o => {
            if (o.type === "textbox" || o.type === "text") cb(o);
          });
          cv.renderAll();
        });
        snapshot();
      }

      /* =========================
         REGISTER CANVAS
      ========================= */

      function register(cv) {
        if (!cv || cv.__editorRegistered) return;

        cv.__editorRegistered = true;

        cv.on("object:added", snapshot);
        cv.on("object:modified", snapshot);
        cv.on("object:removed", snapshot);
        cv.on("mouse:up", snapshot);

        snapshot();
      }

      /* auto detect new canvases */
      setInterval(() => {
        getCanvases().forEach(register);
      }, 300);

      /* =========================
         UI HOOKS
      ========================= */

      document.getElementById("undoBtn")?.addEventListener("click", undo);
      document.getElementById("redoBtn")?.addEventListener("click", redoAction);
      document.getElementById("deleteBtn")?.addEventListener("click", deleteSelected);

      document.getElementById("fontSizePicker")?.addEventListener("change", e =>
        applyStyle(o => o.set("fontSize", +e.target.value))
      );

      document.getElementById("fontColorPicker")?.addEventListener("input", e =>
        applyStyle(o => o.set("fill", e.target.value))
      );

      document.getElementById("fontFamilyPicker")?.addEventListener("change", e =>
        applyStyle(o => o.set("fontFamily", e.target.value))
      );

      /* =========================
         KEYBOARD
      ========================= */

      document.addEventListener("keydown", e => {

        const ctrl = e.ctrlKey || e.metaKey;

        if (e.key === "Delete") deleteSelected();

        if (ctrl && e.key === "z") undo();
        if (ctrl && e.key === "y") redoAction();
      });





      /* =========================
   BOLD / ITALIC / UNDERLINE
========================= */

      window.toggleBold = function() {
        applyStyle(o =>
          o.set("fontWeight", o.fontWeight === "bold" ? "normal" : "bold")
        );
      };

      window.toggleItalic = function() {
        applyStyle(o =>
          o.set("fontStyle", o.fontStyle === "italic" ? "normal" : "italic")
        );
      };

      window.toggleUnderline = function() {
        applyStyle(o =>
          o.set("underline", !o.underline)
        );
      };


      /* =========================
         MOVE (arrow buttons)
      ========================= */

      window.moveSelected = function(dir) {

        const step = 2; // px move amount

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

        snapshot();
      };


    })();
  </script>



  <script>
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



    document.addEventListener("DOMContentLoaded", function() {


      let isConnecting = false;

      // 1. Setup Security (Required for QZ)
      qz.security.setCertificatePromise(function(resolve, reject) {
        resolve(null); // local/dev
      });

      qz.security.setSignaturePromise(function(toSign) {
        return function(resolve, reject) {
          resolve(null);
        };
      });


      // 2. The Connection Logic (Fixed to prevent loops)
      async function connectToQZ() {
        if (qz.websocket.isActive()) return true;
        if (isConnecting) return false;

        isConnecting = true;
        const status = document.getElementById("printerStatus");
        const select = document.getElementById("printerSelect");

        try {
          status.textContent = "Connecting to QZ Tray...";
          // Attempt connection with a 5 second timeout
          await qz.websocket.connect({
            retries: 2,
            delay: 1
          });
          status.textContent = "Connected! Loading printers...";
          return true;
        } catch (err) {
          console.error("QZ Connection Failed:", err);
          status.innerHTML = '<span style="color:#d93025;">QZ Tray not running.</span>';
          select.innerHTML = '<option value="">(Application not found)</option>';
          return false;
        } finally {
          isConnecting = false;
        }
      }
      qz.api.getVersion().then(v => {
        console.log("QZ Tray Version:", v);
      });


      // 3. Load Printers (Using findAll)
      async function refreshPrinters() {
        const select = document.getElementById("printerSelect");
        const status = document.getElementById("printerStatus");

        if (!select || !status) return;

        try {
          status.textContent = "Connecting to QZ Tray...";
          await qz.websocket.connect();

          status.textContent = "Loading printers...";

          const printers = await qz.printers.find(); // ✅ correct for 2.2.5

          select.innerHTML = "";

          printers.forEach(p => {
            const opt = document.createElement("option");
            opt.value = p;
            opt.textContent = p;
            select.appendChild(opt);
          });

          const def = await qz.printers.getDefault();
          if (def) select.value = def;

          status.textContent = "Ready to print";

        } catch (err) {
          console.error("Printer load error:", err);
          status.textContent = "Failed to load printers";
        }
      }



      // 4. Open Modal and Generate Preview
      async function openPrintPopupFinal() {
        // Show Modal
        const modal = document.getElementById('printModal');
        modal.style.display = 'flex'; // Ensure flex for centering

        // Start printer detection
        refreshPrinters();

        // Generate the high-quality image for the preview
        const printPage = document.getElementById("printPageBox");
        if (!printPage) return;

        try {
          const scaleFactor = PRINT_DPI / 96;
          const canvasImg = await html2canvas(printPage, {
            scale: scaleFactor,
            useCORS: true,
            backgroundColor: "#ffffff"
          });

          const imgURL = canvasImg.toDataURL("image/png");
          window.__FINAL_PRINT_IMAGE__ = imgURL;

          const previewContainer = document.getElementById("printPreviewContainer");
          previewContainer.innerHTML = `
                <div class="paper-page" style="width:${printPage.offsetWidth}px; height:${printPage.offsetHeight}px;">
                    <img src="${imgURL}" style="width:100%; height:100%; display:block;">
                </div>`;
        } catch (e) {
          console.error("Preview generation failed", e);
        }
      }

      // 5. Final Print Action
      async function doQZFinalPrint() {
        if (!window.__FINAL_PRINT_IMAGE__) return alert("No image to print!");

        const printer = document.getElementById("printerSelect").value;
        if (!printer) return alert("Please select a printer first.");

        const copies = parseInt(document.getElementById("printCopies").value) || 1;
        const colorMode = document.getElementById("colorMode").value;

        try {
          await connectToQZ();

          const config = qz.configs.create(printer, {
            copies: copies,
            colorType: colorMode === "grayscale" ? "grayscale" : "color",
            units: "px",
            rasterize: true,
            interpolation: "nearest"
          });

          const data = [{
            type: 'image',
            format: 'base64',
            data: window.__FINAL_PRINT_IMAGE__.split(',')[1]
          }];


          await qz.print(config, data);
          closePrintPopup();
        } catch (err) {
          alert("Printing Error: " + err);
        }
      }
      // Event Listener
      document.getElementById('printBtn')?.addEventListener('click', openPrintPopupFinal);

      document.getElementById("finalPrintBtn")?.addEventListener("click", doQZFinalPrint);



    });


    function closePrintPopup() {
      document.getElementById('printModal').style.display = 'none';
    }
    // Save choice on change
    document.getElementById("printerSelect")?.addEventListener("change", function() {
      localStorage.setItem("qz_printer", this.value);
    });
  </script>









</body>

</html>
