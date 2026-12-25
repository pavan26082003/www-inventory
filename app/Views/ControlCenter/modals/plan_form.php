<?php
$planCode = isset($planCode) ? (string) $planCode : '';
$plan = isset($plan) && is_array($plan) ? $plan : array();
$defaults = isset($plan['defaults']) && is_array($plan['defaults']) ? $plan['defaults'] : array();
$isNew = !empty($isNew);
$apiUrl = get_uri('api/v1/control-center/save-plan');
?>
<form id="cc-plan-form" class="cc-mini-form cc-brand-form" novalidate>
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
    <?php if ($isNew) { ?>
        <input type="hidden" name="allow_new" value="1">
    <?php } else { ?>
        <input type="hidden" name="plan_code" value="<?php echo htmlspecialchars($planCode, ENT_QUOTES, 'UTF-8'); ?>">
    <?php } ?>
    <div class="modal-body clearfix">
        <div class="cc-brand-stack">
            <div class="cc-field cc-brand-full">
                <label>Plan name <span class="text-danger">*</span></label>
                <input type="text" name="label" class="form-control" maxlength="80" required value="<?php echo htmlspecialchars((string) ($plan['label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <?php if ($isNew) { ?>
            <div class="cc-field cc-brand-full">
                <label>Plan code <span class="text-danger">*</span></label>
                <input type="text" name="plan_code" class="form-control" maxlength="40" required placeholder="e.g. starter" pattern="[A-Za-z][A-Za-z0-9_]{0,39}">
                <p class="cc-brand-id-hint">Letters, numbers, and underscores. This cannot be changed later.</p>
            </div>
            <?php } ?>
            <div class="cc-field cc-brand-full">
                <label>Duration (days) <span class="text-danger">*</span></label>
                <input type="number" name="duration_days" class="form-control" min="1" max="3650" required value="<?php echo (int) ($defaults['duration_days'] ?? 30); ?>">
            </div>
        </div>
        <div id="cc-plan-form-msg" class="cc-form-msg" hidden></div>
    </div>
    <div class="modal-footer cc-mini-footer">
        <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="cc-btn cc-btn-primary" id="cc-plan-save"><?php echo $isNew ? 'Add plan' : 'Update'; ?></button>
    </div>
</form>
<script type="text/javascript">
(function ($) {
    if (!$) { return; }
    var $form = $('#cc-plan-form');
    var saving = false;
    function showMsg(text, ok) {
        var $msg = $('#cc-plan-form-msg');
        $msg.prop('hidden', text === '').text(text).css('color', ok ? '#047857' : '#b91c1c');
        if (window.CCNotify && text && !ok) { window.CCNotify.toast(text, 'error'); }
    }
    $form.on('submit', function (e) {
        e.preventDefault();
        if (saving) { return; }
        saving = true;
        var $btn = $('#cc-plan-save');
        $btn.prop('disabled', true).text('Saving…');
        $.ajax({
            url: <?php echo json_encode($apiUrl); ?>,
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (res) {
            if (res && res.success) {
                window.location = res.redirect || <?php echo json_encode(get_uri('control-center/subscriptions')); ?>;
                return;
            }
            saving = false;
            $btn.prop('disabled', false).text(<?php echo json_encode($isNew ? 'Add plan' : 'Update'); ?>);
            showMsg((res && res.message) ? res.message : 'Save failed.', false);
        }).fail(function () {
            saving = false;
            $btn.prop('disabled', false).text(<?php echo json_encode($isNew ? 'Add plan' : 'Update'); ?>);
            showMsg('Save failed.', false);
        });
    });
})(window.jQuery);
</script>
