<?php
// Returns ['items'=>[], 'total'=>int, 'pages'=>int] for the given filters.
function get_items(PDO $pdo, array $f, int $page = 1, int $per = 9): array {
    $where = ['1=1']; $p = [];
    if (($f['q'] ?? '') !== '') {
        $where[] = '(title LIKE :q OR description LIKE :q OR location LIKE :q)'; $p[':q'] = '%' . $f['q'] . '%';
    }
    if (in_array($f['type'] ?? '', ['lost', 'found'], true)) { $where[] = 'type = :type'; $p[':type'] = $f['type']; }
    if (in_array($f['category'] ?? '', CATEGORIES, true)) { $where[] = 'category = :cat'; $p[':cat'] = $f['category']; }
    if (($f['location'] ?? '') !== '') { $where[] = 'location LIKE :loc'; $p[':loc'] = '%' . $f['location'] . '%'; }
    if (!empty($f['date_from'])) { $where[] = 'date_event >= :df'; $p[':df'] = $f['date_from']; }
    if (!empty($f['date_to']))   { $where[] = 'date_event <= :dt'; $p[':dt'] = $f['date_to']; }
    $sorts = ['newest' => 'created_at DESC', 'oldest' => 'created_at ASC', 'title' => 'title ASC', 'date' => 'date_event DESC'];
    $order = $sorts[$f['sort'] ?? 'newest'] ?? $sorts['newest'];
    $sql = ' FROM items WHERE ' . implode(' AND ', $where);

    $c = $pdo->prepare('SELECT COUNT(*)' . $sql);
    $c->execute($p);
    $total = (int)$c->fetchColumn();
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);

    $s = $pdo->prepare('SELECT *' . $sql . " ORDER BY $order LIMIT :lim OFFSET :off");
    foreach ($p as $k => $v) $s->bindValue($k, $v);
    $s->bindValue(':lim', $per, PDO::PARAM_INT);
    $s->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
    $s->execute();
    return ['items' => $s->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
}
