<div class="search-controls">
  <details class="search-popover">
    <summary>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16M7 12h10m-7 7h4"></path><circle cx="8" cy="5" r="1.5"></circle><circle cx="15" cy="12" r="1.5"></circle><circle cx="11" cy="19" r="1.5"></circle></svg>
      Filter
    </summary>
    <div class="popover-panel">
      <div class="form-group">
        <label for="filter-type">Report type</label>
        <select id="filter-type" name="type">
          <option value="">Lost &amp; found</option>
          <option value="lost" <?= $filters['type'] === 'lost' ? 'selected' : '' ?>>Lost only</option>
          <option value="found" <?= $filters['type'] === 'found' ? 'selected' : '' ?>>Found only</option>
        </select>
      </div>
      <div class="form-group">
        <label for="filter-category">Category</label>
        <select id="filter-category" name="category" data-searchable>
          <option value="">All categories</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>" <?= $filters['category'] === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="filter-location">Location</label>
        <select id="filter-location" name="location" data-searchable>
          <option value="">All locations</option>
          <?php foreach ($locations as $l): ?>
            <option value="<?= (int)$l['location_id'] ?>" <?= $filters['location'] === (int)$l['location_id'] ? 'selected' : '' ?>><?= e($l['location_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="filter-status">Status</label>
        <select id="filter-status" name="status">
          <option value="">Active items</option>
          <?php foreach (SEARCH_STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $s))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="date-row">
        <label>From<input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
        <label>To<input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
      </div>
    </div>
  </details>
  <details class="search-popover">
    <summary>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h12M4 6h1m3 6h12m-16 0h1m3 6h12m-16 0h1"></path><circle cx="7" cy="6" r="1.5"></circle><circle cx="11" cy="12" r="1.5"></circle><circle cx="7" cy="18" r="1.5"></circle></svg>
      Sort
    </summary>
    <div class="popover-panel">
      <label for="sort-items">Sort items by</label>
      <select id="sort-items" name="sort">
        <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
        <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
        <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Name A–Z</option>
      </select>
    </div>
  </details>
</div>
