<?php
function rpt_flash($type, $message) {
    set_flash($message, $type);
}
function rpt_format_dt($value) {
    return format_dt($value);
}
function rpt_badge($status) {
    return status_badge($status);
}
function rpt_photo_url($photo) {
    return photo_url($photo);
}
function rpt_delete_photo($photo) {
    if (!$photo) return;
    $path = UPLOAD_DIR . basename($photo);
    if (is_file($path)) unlink($path);
}
function rpt_lookups(mysqli $conn) {
    list($categories, $locations) = load_lookups($conn);
    return ['categories' => $categories, 'locations' => $locations];
}
function rpt_collect() {
    $fields = ['item_name', 'category_id', 'location_id', 'date_time', 'description',
               'identifying_marks', 'storage_status', 'contact_preference',
               'category_other', 'item_color', 'item_color_other', 'location_other',
               'storage_status_other', 'claim_verification'];
    $old = [];
    foreach ($fields as $field) $old[$field] = trim((string)($_POST[$field] ?? ''));
    return $old;
}
function rpt_color_options() {
    return ['Black', 'White', 'Gray', 'Silver', 'Red', 'Blue', 'Green', 'Yellow',
            'Orange', 'Brown', 'Purple', 'Pink', 'Gold', 'Clear'];
}
function rpt_color_value(array $old) {
    return ($old['item_color'] ?? '') === 'other'
        ? trim((string)($old['item_color_other'] ?? ''))
        : trim((string)($old['item_color'] ?? ''));
}
function rpt_resolve_category(mysqli $conn, string $categoryId, string $customCategory, array $categories) {
    if ($categoryId !== 'other') {
        if (!id_exists($categories, 'category_id', $categoryId)) {
            throw new InvalidArgumentException('Choose a valid category.');
        }
        return (int)$categoryId;
    }

    $customCategory = trim($customCategory);
    if ($customCategory === '' || mb_strlen($customCategory) > 50) {
        throw new InvalidArgumentException('Enter a category of 1 to 50 characters.');
    }

    $stmt = $conn->prepare('SELECT category_id FROM categories WHERE category_name = ? LIMIT 1');
    $stmt->bind_param('s', $customCategory);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($existing) return (int)$existing['category_id'];

    $stmt = $conn->prepare('INSERT INTO categories (category_name) VALUES (?)');
    $stmt->bind_param('s', $customCategory);
    $stmt->execute();
    $categoryId = (int)$stmt->insert_id;
    $stmt->close();
    return $categoryId;
}
function rpt_resolve_location(mysqli $conn, string $locationId, string $customLocation, array $locations) {
    if ($locationId !== 'other') {
        if (!id_exists($locations, 'location_id', $locationId)) {
            throw new InvalidArgumentException('Choose a valid location.');
        }
        return (int)$locationId;
    }

    $customLocation = trim($customLocation);
    if ($customLocation === '' || mb_strlen($customLocation) > 100) {
        throw new InvalidArgumentException('Enter a location of 1 to 100 characters.');
    }

    $stmt = $conn->prepare('SELECT location_id FROM locations WHERE location_name = ? LIMIT 1');
    $stmt->bind_param('s', $customLocation);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($existing) return (int)$existing['location_id'];

    $stmt = $conn->prepare('INSERT INTO locations (location_name) VALUES (?)');
    $stmt->bind_param('s', $customLocation);
    $stmt->execute();
    $locationId = (int)$stmt->insert_id;
    $stmt->close();
    return $locationId;
}
function rpt_validate(mysqli $conn, $type, array $old, &$dateTime) {
    $errors = [];
    if (mb_strlen($old['item_name']) < 2 || mb_strlen($old['item_name']) > 100) {
        $errors['item_name'] = 'Item name must be between 2 and 100 characters.';
    }
    list($categories, $locations) = load_lookups($conn);
    if ($old['category_id'] === 'other') {
        if (mb_strlen($old['category_other']) < 1 || mb_strlen($old['category_other']) > 50) {
            $errors['category_other'] = 'Enter a category of 1 to 50 characters.';
        }
    } elseif (!id_exists($categories, 'category_id', $old['category_id'])) {
        $errors['category_id'] = 'Please choose a category.';
    }
    if ($old['location_id'] === 'other') {
        if (mb_strlen($old['location_other']) < 1 || mb_strlen($old['location_other']) > 100) {
            $errors['location_other'] = 'Enter a location of 1 to 100 characters.';
        }
    } elseif (!id_exists($locations, 'location_id', $old['location_id'])) {
        $errors['location_id'] = 'Please choose a location.';
    }
    $dateTime = parse_datetime_input($old['date_time']);
    if ($dateTime === null) $errors['date_time'] = 'Please enter a valid date and time that is not in the future.';
    if (mb_strlen($old['description']) < 10) $errors['description'] = 'Description must be at least 10 characters.';
    if ($type === 'found') {
        $storageOptions = ['With finder', 'At security office', 'Turned over to admin'];
        if ($old['storage_status'] === 'other') {
            if (mb_strlen($old['storage_status_other']) < 1 || mb_strlen($old['storage_status_other']) > 100) {
                $errors['storage_status_other'] = 'Enter pickup details of 1 to 100 characters.';
            }
        } elseif (!in_array($old['storage_status'], $storageOptions, true)) {
            $errors['storage_status'] = 'Please choose where the item is being kept.';
        }
    }
    $color = rpt_color_value($old);
    $colorChoice = $old['item_color'] ?? '';
    if ($colorChoice !== '' && $colorChoice !== 'other' && !in_array($colorChoice, rpt_color_options(), true)) {
        $errors['item_color'] = 'Choose a color or select Other.';
    } elseif ($colorChoice === 'other' && $color === '') {
        $errors['item_color'] = 'Enter a color.';
    } elseif (mb_strlen($color) > 50) {
        $errors['item_color'] = 'Color must be 50 characters or fewer.';
    }
    if ($type === 'found' && !in_array($old['claim_verification'], ['admin', 'finder'], true)) {
        $errors['claim_verification'] = 'Choose who will verify ownership claims.';
    }
    if (mb_strlen($old['contact_preference']) > 100) $errors['contact_preference'] = 'Contact preference must be 100 characters or fewer.';
    return $errors;
}
function rpt_photo_upload($fieldName, array &$errors) {
    if (empty($_FILES[$fieldName]) || ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    require_once __DIR__ . '/uploadHelper.php';
    [$ok, $result] = upload_photo($_FILES[$fieldName]);
    if (!$ok) {
        $errors['photo'] = $result;
        return null;
    }
    return $result;
}
function rpt_log($action, $details) {
    log_action($GLOBALS['conn'], $_SESSION['user_id'], $action, $details);
}
function rpt_match_value($value) {
    return mb_strtolower(trim((string)$value), 'UTF-8');
}
function rpt_item_match_score(array $first, array $second): int {
    if (rpt_match_value($first['category_name'] ?? '') === ''
        || rpt_match_value($first['category_name'] ?? '') !== rpt_match_value($second['category_name'] ?? '')) {
        return 0;
    }

    $score = 1;
    if (rpt_match_value($first['location_name'] ?? '') !== ''
        && rpt_match_value($first['location_name'] ?? '') === rpt_match_value($second['location_name'] ?? '')) {
        $score++;
    }
    if (rpt_match_value($first['item_color'] ?? '') !== ''
        && rpt_match_value($first['item_color'] ?? '') === rpt_match_value($second['item_color'] ?? '')) {
        $score++;
    }
    if (substr((string)($first['item_date'] ?? ''), 0, 10) !== ''
        && substr((string)($first['item_date'] ?? ''), 0, 10) === substr((string)($second['item_date'] ?? ''), 0, 10)) {
        $score++;
    }

    return $score >= 2 ? $score : 0;
}
function rpt_match_strength(int $score): string {
    if ($score >= 4) return 'Very strong';
    if ($score === 3) return 'Strong';
    return 'Possible';
}
function rpt_finder_confirmation_message(int $foundItemId, int $lostItemId): string {
    return 'A finder confirmed found report #' . $foundItemId . ' for your lost report #' . $lostItemId . '.';
}
function rpt_has_finder_confirmation(mysqli $conn, int $foundItemId, int $lostItemId, int $lostOwnerId): bool {
    $message = rpt_finder_confirmation_message($foundItemId, $lostItemId);
    $stmt = $conn->prepare("SELECT notification_id FROM notifications
                             WHERE user_id = ? AND item_id = ? AND claim_id IS NULL AND message = ?
                             LIMIT 1");
    $stmt->bind_param('iis', $lostOwnerId, $foundItemId, $message);
    $stmt->execute();
    $confirmed = (bool)$stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $confirmed;
}
function rpt_find_item_matches(mysqli $conn, int $itemId): array {
    $stmt = $conn->prepare("SELECT i.item_id, i.user_id, i.report_type, i.item_name, i.item_color, i.status,
                                   DATE(i.date_time) AS item_date, c.category_name, l.location_name
                              FROM items i
                              JOIN categories c ON c.category_id = i.category_id
                              JOIN locations l ON l.location_id = i.location_id
                             WHERE i.item_id = ?");
    $stmt->bind_param('i', $itemId);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$item) return [];

    $oppositeType = $item['report_type'] === 'lost' ? 'found' : 'lost';
    $stmt = $conn->prepare("SELECT i.item_id, i.user_id, i.report_type, i.item_name, i.item_color, i.status,
                                   DATE(i.date_time) AS item_date, c.category_name, l.location_name
                              FROM items i
                              JOIN categories c ON c.category_id = i.category_id
                              JOIN locations l ON l.location_id = i.location_id
                             WHERE i.report_type = ?
                               AND i.user_id <> ?
                               AND i.status <> 'claimed'
                               AND LOWER(TRIM(c.category_name)) = LOWER(TRIM(?))");
    $stmt->bind_param('sis', $oppositeType, $item['user_id'], $item['category_name']);
    $stmt->execute();
    $candidates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $matches = [];
    foreach ($candidates as $candidate) {
        $score = rpt_item_match_score($item, $candidate);
        if ($score < 2) continue;
        $candidate['match_score'] = $score;
        $candidate['match_strength'] = rpt_match_strength($score);
        $matches[] = $candidate;
    }
    usort($matches, function ($first, $second) {
        return $second['match_score'] <=> $first['match_score']
            ?: $second['item_id'] <=> $first['item_id'];
    });
    return $matches;
}
function rpt_notify_item_matches(mysqli $conn, int $itemId): void {
    $stmt = $conn->prepare("SELECT user_id, report_type FROM items WHERE item_id = ?");
    $stmt->bind_param('i', $itemId);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$item) return;

    foreach (rpt_find_item_matches($conn, $itemId) as $match) {
        $lostId = $item['report_type'] === 'lost' ? $itemId : (int)$match['item_id'];
        $foundId = $item['report_type'] === 'found' ? $itemId : (int)$match['item_id'];
        $message = $match['match_strength'] . ' match (' . $match['match_score'] . '/4): lost report #'
            . $lostId . ' and found report #' . $foundId . '.';

        add_notification($conn, (int)$item['user_id'], null, $message, $foundId);
        add_notification($conn, (int)$match['user_id'], null, $message, $foundId);
    }
}
