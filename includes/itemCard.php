<?php
// Reusable item card. Usage: render_item_card($itemRow);
function render_item_card(array $i) {
    $img = !empty($i['photo'])
        ? '<img src="' . UPLOAD_URL . e($i['photo']) . '" alt="' . e($i['title']) . '">'
        : '<div class="no-photo">' . ($i['type'] === 'lost' ? '?' : '📦') . '</div>';
    echo '<article class="card item-card">',
         '<div class="card-img">', $img, '</div>',
         '<div class="card-body">',
         '<span class="tag tag-', e($i['type']), '">', e(ucfirst($i['type'])), '</span> ',
         '<span class="tag tag-status-', e($i['status']), '">', e(str_replace('_', ' ', $i['status'])), '</span>',
         '<h3>', e($i['title']), '</h3>',
         '<p class="muted"> ', e($i['location']), '<br> ', e(date('M d, Y', strtotime($i['date_event']))), ' · ', e($i['category']), '</p>',
         '<a class="btn btn-sm" href="', BASE_URL, '/items/view.php?id=', (int)$i['id'], '">View details</a>',
         '</div></article>';
}
