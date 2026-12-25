<?php
/**
 * Control Center modal loader. Replaces the shared circle spinner
 * only after this console is on the page.
 */
?>
<div id="cc-modal-loader-source" hidden>
    <div class="cc-loader" role="status" aria-label="Loading">
        <span class="cc-loader-track" aria-hidden="true"><span class="cc-loader-glide"></span></span>
    </div>
</div>
<script>
window.CCModalLoader = {
    html: function () {
        var node = document.getElementById('cc-modal-loader-source');
        return node ? node.innerHTML : '';
    },
    mount: function () {
        var html = this.html();
        var slot = document.querySelector('#ajaxModalOriginalContent .original-modal-body');
        if (!html || !slot) { return; }
        slot.innerHTML = html;
    }
};
document.addEventListener('DOMContentLoaded', function () {
    window.CCModalLoader.mount();
});
</script>
