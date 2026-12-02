<label for="topic">נושא</label>
<select id="topic" name="topic">
  <option value="">בחרו נושא</option>
  <?php foreach ($grades as $grade): ?>
    <optgroup label="<?= e($grade['name']) ?>">
      <?php foreach ($grade['topics'] as $topic): ?>
        <option value="<?= (int) $topic['id'] ?>"<?= (int) $topic['id'] === $topicId ? ' selected' : '' ?>><?= e($topic['name']) ?><?= !empty($topic['hidden']) ? ' (מוסתר)' : '' ?></option>
      <?php endforeach ?>
    </optgroup>
  <?php endforeach ?>
</select>
