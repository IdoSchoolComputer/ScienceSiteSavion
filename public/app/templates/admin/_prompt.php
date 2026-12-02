<?php /* A Gemini prompt with a copy button. Expects $prompt and $promptId. */ ?>
<label for="<?= e($promptId) ?>">ההנחיה ל-Gemini</label>
<textarea id="<?= e($promptId) ?>" class="prompt" rows="8" readonly dir="rtl"><?= e($prompt) ?></textarea>
<button type="button" class="copy" data-copy="<?= e($promptId) ?>" data-done="ההנחיה הועתקה. הדביקו אותה ב-Gemini." data-fail="ההעתקה לא הצליחה. סמנו את הטקסט בתיבה והעתיקו אותו ידנית.">העתקת הנחיה ל-Gemini</button>
<p class="copy-status" role="status" aria-live="polite"></p>
