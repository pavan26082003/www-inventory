<?php $av2Key = htmlspecialchars($av2Definition['key'], ENT_QUOTES, 'UTF-8'); ?>
<section class="av2-workspace" data-av2-workspace="<?= $av2Key ?>" hidden>
  <script type="application/json" class="av2-definition"><?= json_encode($av2Definition, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
  <div class="av2-split">
    <section class="av2-panel av2-register" aria-label="Record register"></section>
    <section class="av2-panel av2-editor" aria-label="Record editor"></section>
  </div>
</section>
