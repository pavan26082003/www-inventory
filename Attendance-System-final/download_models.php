<?php
header('Content-Type: text/plain; charset=utf-8');

$base = __DIR__ . '/assets/models';
if (!is_dir($base)) mkdir($base, 0777, true);

$files = [
    'tiny_face_detector_model-weights_manifest.json',
    'tiny_face_detector_model-shard1',
    'face_landmark_68_model-weights_manifest.json',
    'face_landmark_68_model-shard1',
    'face_recognition_model-weights_manifest.json',
    'face_recognition_model-shard1',
    'face_recognition_model-shard2',
];

$root = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@0.22.2/weights/';
foreach ($files as $file) {
    $target = $base . '/' . $file;
    if (file_exists($target) && filesize($target) > 0) {
        echo "EXISTS  $file\n";
        continue;
    }
    $data = @file_get_contents($root . rawurlencode($file));
    if ($data === false) {
        echo "FAILED  $file\n";
        continue;
    }
    file_put_contents($target, $data);
    echo "OK      $file\n";
}
