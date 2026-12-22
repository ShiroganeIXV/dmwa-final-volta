<?php $type ??= 'text'; $hint ??= ''; $attributes ??= ''; $error = $errors[$name] ?? null; ?>
<div class="field">
  <label for="<?= $name ?>"><?= e($label) ?></label>
  <?php if ($type === 'textarea'): ?>
  <textarea id="<?= $name ?>" name="<?= $name ?>" rows="6" <?= $attributes ?>><?= e($value) ?></textarea>
  <?php elseif ($type === 'select'): ?>
  <select id="<?= $name ?>" name="<?= $name ?>"><?php foreach ($options as $key => $text): ?><option value="<?= e($key) ?>" <?= (string) $key === (string) $value ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach ?></select>
  <?php else: ?>
  <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" value="<?= $type === 'password' ? '' : e($value) ?>" <?= $attributes ?>>
  <?php endif ?>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php elseif ($hint): ?><p class="hint"><?= e($hint) ?></p><?php endif ?>
</div>
