<?php
$performance_initial_section = 'overview';
$performance_settings_page = '';
$overviewStylesPath = FCPATH . 'HRMS_Assets/css/performance/overview.css';
echo '<link rel="stylesheet" href="' . esc(base_url('HRMS_Assets/css/performance/overview.css')) . '?v=' . (is_file($overviewStylesPath) ? (int) filemtime($overviewStylesPath) : 1) . '">';
echo view('Hrms/pages/performance/partials/workspace', get_defined_vars());
