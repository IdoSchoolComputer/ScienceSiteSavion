<form method="get" action="/search" class="search" role="search">
  <label for="q" class="sr-only">חיפוש באתר</label>
  <?= icon('search') ?>
  <input id="q" name="q" type="search" maxlength="100" placeholder="מה תרצו ללמוד?" value="<?= e($query ?? '') ?>" enterkeyhint="search">
  <button type="submit">חיפוש</button>
</form>
