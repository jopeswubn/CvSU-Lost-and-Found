<?php
// Usage: render_pagination($page, $totalPages, $_GET);
function render_pagination(int $page, int $pages, array $params = []) {
    if ($pages <= 1) return;
    unset($params['page']);
    $link = fn($p) => '?' . http_build_query($params + ['page' => $p]);
    echo '<nav class="pagination">';
    if ($page > 1) echo '<a href="' . e($link($page - 1)) . '">&laquo; Prev</a>';
    for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++)
        echo $p === $page ? "<span class=\"current\">$p</span>" : '<a href="' . e($link($p)) . "\">$p</a>";
    if ($page < $pages) echo '<a href="' . e($link($page + 1)) . '">Next &raquo;</a>';
    echo '</nav>';
}
