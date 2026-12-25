<?php
$type = isset($type) ? (string) $type : 'audit';
$event = isset($event) && is_array($event) ? $event : array();
$request = isset($request) && is_array($request) ? $request : array();
$isRequest = ($type === 'request');
$row = $isRequest ? $request : $event;
$hasRow = !empty($row['id']);

$facts = array();
if ($hasRow && $isRequest) {
    $facts = array(
        'Number' => (string) ($request['request_no'] ?? ''),
        'Brand' => (string) ($request['brand_name'] ?? ''),
        'Status' => (string) ($request['request_status'] ?? ''),
        'From' => (string) ($request['source_module'] ?? ''),
        'To' => (string) ($request['target_module'] ?? ''),
        'When' => !empty($request['created_at']) ? date('d M Y H:i', strtotime($request['created_at'])) : '',
    );
} elseif ($hasRow) {
    $facts = array(
        'Action' => (string) ($event['action_key'] ?? ''),
        'Module' => (string) ($event['module_key'] ?? ''),
        'Brand' => (string) ($event['brand_name'] ?? 'Platform'),
        'When' => !empty($event['created_at']) ? date('d M Y H:i', strtotime($event['created_at'])) : '',
    );
}
$title = $isRequest
    ? (string) (($request['request_title'] ?? '') !== '' ? $request['request_title'] : ($request['request_no'] ?? 'Request'))
    : (string) ($event['action_key'] ?? 'Event');
?>
<div class="modal-body clearfix cc-brand-sheet">
    <?php if (!$hasRow) { ?>
        <div class="cc-empty">This record is no longer available.</div>
    <?php } else { ?>
        <div class="cc-brand-sheet-id" style="margin-bottom:14px;">
            <strong style="font-size:1rem; font-weight:600;"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></strong>
            <span style="color:#64748b; font-size:0.78rem;"><?php echo $isRequest ? 'Request' : 'Audit event'; ?></span>
        </div>
        <dl class="cc-brand-sheet-facts is-active" style="display:grid;">
            <?php foreach ($facts as $label => $value) {
                $value = trim($value);
                if ($value === '') {
                    continue;
                }
                ?>
                <div>
                    <dt><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></dt>
                    <dd><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></dd>
                </div>
            <?php } ?>
        </dl>
    <?php } ?>
</div>
<div class="modal-footer cc-mini-footer">
    <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Close</button>
</div>
