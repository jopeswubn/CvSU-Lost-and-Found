<?php
function send_notification(PDO $pdo, int $userId, string $message, ?string $link = null) {
    $pdo->prepare('INSERT INTO notifications (user_id,message,link) VALUES (?,?,?)')->execute([$userId, $message, $link]);
}
function notify_admins(PDO $pdo, string $message, ?string $link = null) {
    foreach ($pdo->query("SELECT id FROM users WHERE role='admin' AND is_active=1")->fetchAll() as $a)
        send_notification($pdo, (int)$a['id'], $message, $link);
}
