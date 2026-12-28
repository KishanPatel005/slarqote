<?php
require_once __DIR__ . '/../../auth.php';
require_tenant();
csrf_check();
$id = (int)post('id');
$qt = one("SELECT * FROM quotes WHERE id=? AND tenant_id=?", [$id, tid()]);
$act = post('act');
if (!$qt) { flash('Quotation not found', 'err'); redirect(url('app/quotes/list.php')); }
if ($act === 'duplicate') {
    $block = check_account(current_user());
    if ($block) { flash($block, 'err'); redirect(url('app/quotes/view.php?id=' . $id)); }
    $st = settings_row(tid());
    $copy = $qt;
    unset($copy['id']);
    $copy['offer_no'] = next_offer_no(tid(), $st['prefix'] ?? 'SQ');
    $copy['version'] = (int)$qt['version'] + 1;
    $copy['parent_id'] = $qt['id'];
    $copy['status'] = 'draft';
    $copy['share_token'] = bin2hex(random_bytes(16));
    $copy['created_by'] = current_user()['id'];
    $copy['created_at'] = now();
    $copy['updated_at'] = now();
    $nid = insert('quotes', $copy);
    foreach (all("SELECT * FROM quote_items WHERE quote_id=? ORDER BY sr, id", [$id]) as $it) {
        unset($it['id']);
        $it['quote_id'] = $nid;
        insert('quote_items', $it);
    }
    flash('Duplicated as v' . $copy['version'] . ' — edit and save.');
    redirect(url('app/quotes/form.php?id=' . $nid));
} elseif ($act === 'delete') {
    if (!is_admin()) { flash('Only admin can delete.', 'err'); redirect(url('app/quotes/view.php?id=' . $id)); }
    del('quote_items', 'quote_id=?', [$id]);
    del('quotes', 'id=? AND tenant_id=?', [$id, tid()]);
    flash('Quotation deleted.');
    redirect(url('app/quotes/list.php'));
} elseif ($act === 'status') {
    update('quotes', ['status' => post('status', 'draft'), 'followup_date' => post('followup_date') ?: null, 'internal_note' => post('internal_note')], 'id=? AND tenant_id=?', [$id, tid()]);
    flash('Status updated.');
    redirect(url('app/quotes/view.php?id=' . $id));
}
redirect(url('app/quotes/list.php'));
