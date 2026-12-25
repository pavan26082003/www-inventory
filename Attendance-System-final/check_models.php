<?php
header('Content-Type: text/html; charset=utf-8');
$files = [
    'tiny_face_detector_model-weights_manifest.json','tiny_face_detector_model-shard1',
    'face_landmark_68_model-weights_manifest.json','face_landmark_68_model-shard1',
    'face_recognition_model-weights_manifest.json','face_recognition_model-shard1','face_recognition_model-shard2'
];
echo '<h2>Face Model Check</h2><table border="1" cellpadding="8"><tr><th>File</th><th>Exists</th><th>Bytes</th></tr>';
foreach ($files as $file) {
    $path = __DIR__ . '/assets/models/' . $file;
    echo '<tr><td>' . htmlspecialchars($file) . '</td><td>' . (is_file($path) ? 'YES' : 'NO') . '</td><td>' . (is_file($path) ? filesize($path) : 0) . '</td></tr>';
}
echo '</table>';
