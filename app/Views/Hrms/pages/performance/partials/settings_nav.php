<?php
$activeSettingsPage = isset($settingsPage) ? (string) $settingsPage : 'overview';
?>
<aside class="pv-settings-local-nav" aria-label="Performance Settings sections">
    <div class="pv-settings-local-group">PMS Configuration</div>
    <a class="pv-settings-local-item active" href="#performance-settings">
        <span class="pv-icon"><i data-lucide="sliders-horizontal"></i></span>
        <span>
            <strong>PMS Setup</strong>
            <small>Appraisal, weights, reviewers and rating scale</small>
        </span>
    </a>
</aside>
