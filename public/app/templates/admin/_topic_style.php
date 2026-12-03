<?php
/* Colour and icon pickers for a topic. Expects $styleIcon, $styleColor, $styleId (unique per form);
   optional $styleAuto: offer "choose from the name" (new topics). */
use App\Content\TopicStyle;
?>
<fieldset class="style-picker">
  <legend>צבע המדבקה</legend>
  <div class="swatches">
    <?php if (!empty($styleAuto)): ?>
      <label><input type="radio" name="color" value="auto"<?= $styleColor === 'auto' ? ' checked' : '' ?>><span class="dot"></span>לפי השם</label>
    <?php endif ?>
    <?php foreach (TopicStyle::COLORS as $value => $name): ?>
      <label class="c-<?= e($value) ?>"><input type="radio" name="color" value="<?= e($value) ?>"<?= $styleColor === $value ? ' checked' : '' ?>><span class="dot"></span><?= e($name) ?></label>
    <?php endforeach ?>
  </div>
</fieldset>
<fieldset class="style-picker">
  <legend>סמל</legend>
  <div class="swatches">
    <?php if (!empty($styleAuto)): ?>
      <label><input type="radio" name="icon" value="auto"<?= $styleIcon === 'auto' ? ' checked' : '' ?>><span class="dot"></span>לפי השם</label>
    <?php endif ?>
    <?php foreach (TopicStyle::ICONS as $value => $name): ?>
      <label><input type="radio" name="icon" value="<?= e($value) ?>"<?= $styleIcon === $value ? ' checked' : '' ?>><span class="dot"><?= icon($value) ?></span><?= e($name) ?></label>
    <?php endforeach ?>
  </div>
</fieldset>
