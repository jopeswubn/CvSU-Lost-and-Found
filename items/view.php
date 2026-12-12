<?php
// ADD to items/view.php where the action buttons are printed
$can_claim = is_logged_in()
    && $item['report_type'] === 'found'
    && in_array($item['status'], ['open', 'claim_pending'], true)
    && (int)$item['user_id'] !== (int)$_SESSION['user_id'];
?>
<?php if ($can_claim): ?>
    <a class="btn btn-success" href="<?= BASE_URL ?>/claims/submit_claim.php?item_id=<?= (int)$item['item_id'] ?>">Claim this item</a>
<?php endif; ?>
