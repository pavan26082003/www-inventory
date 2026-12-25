<?php $form = $job['application_form'] ?? array(); $answers = is_array($values['answers'] ?? null) ? $values['answers'] : array(); ?>
<?php if (!empty($form['fields'])): ?>
<h2><?= esc($form['name']) ?></h2>
<div class="grid">
<?php foreach ($form['fields'] as $field):
    $key=(string)$field['key']; $type=(string)($field['type']??'text'); $value=(string)($answers[$key]??''); $required=!empty($field['required']);
?>
  <div class="field full">
    <label for="application-<?= esc($key) ?>"><?= esc($field['label']) ?><?= $required ? ' *' : '' ?></label>
    <?php if ($type==='textarea'): ?>
      <textarea id="application-<?= esc($key) ?>" name="answers[<?= esc($key) ?>]" maxlength="5000" <?= $required?'required':'' ?>><?= esc($value) ?></textarea>
    <?php elseif (in_array($type,array('select','yes_no'),true)): $options=$type==='yes_no'?array('yes','no'):(array)($field['options']??array()); ?>
      <select class="input" id="application-<?= esc($key) ?>" name="answers[<?= esc($key) ?>]" <?= $required?'required':'' ?>>
        <option value="">Choose an answer</option>
        <?php foreach($options as $option): ?><option value="<?= esc($option) ?>" <?= $value===$option?'selected':'' ?>><?= esc($option) ?></option><?php endforeach; ?>
      </select>
    <?php else: ?>
      <input class="input" id="application-<?= esc($key) ?>" name="answers[<?= esc($key) ?>]" type="<?= $type==='number'?'number':'text' ?>" <?= $type==='number'?'step="any"':'maxlength="5000"' ?> value="<?= esc($value) ?>" <?= $required?'required':'' ?>>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
