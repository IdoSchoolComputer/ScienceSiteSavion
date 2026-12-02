<?php /* A file picker with Hebrew text: browsers may show their own English "Choose file" otherwise. Expects $fileLabel, $accept. */ ?>
<span class="label"><?= e($fileLabel) ?></span>
<label class="file-picker">
  <input class="file-input" id="file" name="file" type="file" accept="<?= e($accept) ?>">
  <span class="btn ghost small" aria-hidden="true">בחירת קובץ</span>
  <span class="file-name" data-empty="לא נבחר קובץ">לא נבחר קובץ</span>
</label>
