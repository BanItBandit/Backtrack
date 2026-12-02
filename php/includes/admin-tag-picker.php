<?php
// Tag checkboxes grouped by category. Expects $tagsByCategory.
?>
<div class="admin-tags">
  <span class="tag-picker-label">Tags:</span>
  <div class="tag-picker">
    <?php foreach ($tagsByCategory as $cat => $catTags): ?>
      <details>
        <summary><?= htmlspecialchars($cat) ?></summary>
        <div class="tag-options">
          <?php foreach ($catTags as $t): ?>
            <label>
              <input type="checkbox" name="tag_ids[]" value="<?= (int) $t['tag_id'] ?>">
              <?= htmlspecialchars($t['tag_name']) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </details>
    <?php endforeach; ?>
  </div>
</div>