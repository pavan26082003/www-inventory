<?php
$link = isset($link) && is_array($link) ? $link : array();
$events = isset($events) && is_array($events) ? $events : array();
$releaseUrl = isset($releaseUrl) ? (string) $releaseUrl : get_uri('api/v1/control-center/release-ios-link');
$hasLink = !empty($link['id']);
$status = strtolower((string) ($link['status'] ?? ''));
$isActive = ($status === 'active');
?>
<div class="modal-body clearfix cc-brand-sheet">
    <?php if (!$hasLink) { ?>
        <div class="cc-empty">This IOS link was not found.</div>
    <?php } else { ?>
        <div class="cc-brand-sheet-id" style="margin-bottom:14px;">
            <strong style="font-size:1rem; font-weight:600;"><?php echo htmlspecialchars((string) ($link['ios_node_id'] ?? 'IOS'), ENT_QUOTES, 'UTF-8'); ?></strong>
            <span style="color:var(--cc-muted); font-size:0.78rem;">IOS link · <?php echo htmlspecialchars($status !== '' ? $status : '—', ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <dl class="cc-brand-sheet-facts is-active" style="display:grid;">
            <div>
                <dt>Brand</dt>
                <dd><?php echo htmlspecialchars((string) (($link['brand_name'] ?? '') !== '' ? $link['brand_name'] : ($link['brand_id'] ?? '—')), ENT_QUOTES, 'UTF-8'); ?></dd>
            </div>
            <div>
                <dt>brand_id</dt>
                <dd><code><?php echo htmlspecialchars((string) ($link['brand_id'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></code></dd>
            </div>
            <div>
                <dt>branch_id</dt>
                <dd><code><?php echo htmlspecialchars((string) ($link['branch_id'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></code></dd>
            </div>
            <div>
                <dt>Module</dt>
                <dd><?php echo htmlspecialchars((string) ($link['module_key'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></dd>
            </div>
            <div>
                <dt>Assigned</dt>
                <dd><?php echo !empty($link['assigned_at']) ? htmlspecialchars(date('d M Y H:i', strtotime($link['assigned_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></dd>
            </div>
            <?php if (!empty($link['released_at'])) { ?>
            <div>
                <dt>Released</dt>
                <dd><?php echo htmlspecialchars(date('d M Y H:i', strtotime($link['released_at'])), ENT_QUOTES, 'UTF-8'); ?></dd>
            </div>
            <?php } ?>
            <?php if (!empty($link['notes'])) { ?>
            <div>
                <dt>Notes</dt>
                <dd><?php echo htmlspecialchars((string) $link['notes'], ENT_QUOTES, 'UTF-8'); ?></dd>
            </div>
            <?php } ?>
        </dl>

        <h3 style="margin:18px 0 8px; font-size:0.86rem; color:var(--cc-ink);">Timeline</h3>
        <?php if (empty($events)) { ?>
            <div class="cc-empty">No events for this link.</div>
        <?php } else { ?>
            <div class="table-responsive" style="max-height:240px; overflow:auto;">
                <table class="cc-table">
                    <thead>
                        <tr><th>When</th><th>Event</th><th>Actor</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($events as $ev) { ?>
                        <tr>
                            <td><?php echo !empty($ev['created_at']) ? htmlspecialchars(date('d M H:i', strtotime($ev['created_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) ($ev['event_type'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) ($ev['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><code><?php echo htmlspecialchars((string) (($ev['actor_grid_id'] ?? '') !== '' ? $ev['actor_grid_id'] : '—'), ENT_QUOTES, 'UTF-8'); ?></code></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>

        <?php if ($isActive) { ?>
        <div id="cc-ios-release-box" style="margin-top:16px;">
            <label class="cc-muted-note" for="cc-ios-release-msg">Release note</label>
            <input type="text" id="cc-ios-release-msg" class="form-control" maxlength="500" placeholder="Why this IOS is being released">
            <div id="cc-ios-detail-msg" class="text-off" style="margin-top:8px;"></div>
        </div>
        <?php } ?>
    <?php } ?>
</div>
<div class="modal-footer cc-mini-footer">
    <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Close</button>
    <?php if ($hasLink && $isActive) { ?>
        <button type="button" class="cc-btn cc-btn-danger" id="cc-ios-release-btn"
                data-id="<?php echo (int) $link['id']; ?>"
                data-url="<?php echo htmlspecialchars($releaseUrl, ENT_QUOTES, 'UTF-8'); ?>">
            Release IOS
        </button>
    <?php } ?>
</div>
<script>
(function ($) {
    var $btn = $('#cc-ios-release-btn');
    if (!$btn.length) { return; }
    var busy = false;
    $btn.on('click', function () {
        if (busy) { return; }
        var id = parseInt($btn.data('id'), 10) || 0;
        var url = String($btn.data('url') || '');
        if (!id || !url) { return; }
        if (!window.confirm('Release this IOS link? The ID returns to the UNASSIGNED pool. History is kept.')) {
            return;
        }
        busy = true;
        $btn.prop('disabled', true);
        $('#cc-ios-detail-msg').text('Releasing…').css('color', '');
        $.ajax({
            url: url,
            method: 'POST',
            dataType: 'json',
            data: {
                id: id,
                message: String($('#cc-ios-release-msg').val() || '')
            }
        }).done(function (res) {
            if (res && res.success) {
                $('#cc-ios-detail-msg').text(res.message || 'Released.');
                if (window.CCNotify && CCNotify.success) { CCNotify.success(res.message || 'IOS released.'); }
                setTimeout(function () {
                    try { $('#ajaxModal').modal('hide'); } catch (err) {}
                    window.location.reload();
                }, 450);
            } else {
                $('#cc-ios-detail-msg').text((res && res.message) || 'Release failed.').css('color', '#b42318');
                busy = false;
                $btn.prop('disabled', false);
            }
        }).fail(function (xhr) {
            var msg = 'Release failed.';
            try {
                var j = JSON.parse(xhr.responseText || '{}');
                if (j.message) { msg = j.message; }
            } catch (err) {}
            $('#cc-ios-detail-msg').text(msg).css('color', '#b42318');
            busy = false;
            $btn.prop('disabled', false);
        });
    });
})(window.jQuery);
</script>
