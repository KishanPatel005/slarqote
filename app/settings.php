<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../layout.php';
require_admin();
csrf_check();
ensure_tenant_rows(tid());
$tab = get('tab', 'profile');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('act');
    if ($act === 'profile') {
        $d = ['tagline' => post('tagline'), 'phone' => post('phone'), 'email' => post('email'), 'website' => post('website'), 'head_office' => post('head_office'), 'branch_address' => post('branch_address'), 'gstin' => post('gstin'), 'intro_text' => post('intro_text')];
        $l = upload_image('logo', tid(), 'logo'); if ($l) $d['logo'] = $l; else if ($GLOBALS['upload_err']) $upErr = 'Logo: ' . $GLOBALS['upload_err'];
        $sg = upload_image('signature_img', tid(), 'sign'); if ($sg) $d['signature_img'] = $sg; else if ($GLOBALS['upload_err']) $upErr = 'Signature: ' . $GLOBALS['upload_err'];
        update('company_profile', $d, 'tenant_id=?', [tid()]);
        update('tenants', ['name' => post('company_name') ?: val("SELECT name FROM tenants WHERE id=?", [tid()]), 'owner_name' => post('owner_name'), 'mobile' => post('mobile')], 'id=?', [tid()]);
        $fonts = theme_fonts();
        $theme = [
            'theme_color' => hexsafe(post('theme_color'), '#0f766e'),
            'theme_accent' => hexsafe(post('theme_accent'), '#f59e0b'),
            'font_family' => isset($fonts[post('font_family')]) ? post('font_family') : 'Inter',
        ];
        update('proposal_settings', $theme, 'tenant_id=?', [tid()]);
        flash(!empty($upErr) ? 'Company profile saved, but image upload failed. ' . $upErr : 'Company profile and quotation theme saved.', !empty($upErr) ? 'err' : '');
        redirect(url('app/settings.php?tab=profile' . ($l ? '&logouploaded=1' : '') . '#themeSection'));
    } elseif ($act === 'bank') {
        $d = ['ac_holder' => post('ac_holder'), 'bank_name' => post('bank_name'), 'ac_no' => post('ac_no'), 'ifsc' => strtoupper(post('ifsc')), 'branch' => post('branch')];
        $qr = upload_image('upi_qr', tid(), 'upi'); if ($qr) $d['upi_qr'] = $qr; $upErr = $GLOBALS['upload_err'] ?? '';
        update('bank_details', $d, 'tenant_id=?', [tid()]);
        flash($upErr ? 'Bank details saved, but QR upload failed. ' . $upErr : 'Bank details saved.', $upErr ? 'err' : '');
        redirect(url('app/settings.php?tab=bank'));
    } elseif ($act === 'proposal') {
        $d = ['prefix' => post('prefix', 'SQ'), 'validity_days' => max(1, (int)post('validity_days', 7)), 'gst_mode' => post('gst_mode', 'composite_8_9'), 'gst_rate' => (float)post('gst_rate', 8.9), 'cgst_split' => post('cgst_split') ? 1 : 0, 'milestones' => post('milestones'), 'req_docs' => post('req_docs'), 'tnc' => post('tnc'), 'scope_vendor' => post('scope_vendor'), 'scope_customer' => post('scope_customer'), 'dos_text' => post('dos_text'), 'reviews_text' => post('reviews_text')];
        foreach (['show_intro','show_tech','show_process','show_logo','show_name','show_depr','show_photos','show_reviews','show_dos','show_branch','show_terms','show_docs','show_sign'] as $k) $d[$k] = post($k) ? 1 : 0;
        update('proposal_settings', $d, 'tenant_id=?', [tid()]);
        flash('Proposal settings saved.');
        redirect(url('app/settings.php?tab=proposal'));
    } elseif ($act === 'subsidy') {
        $d = ['central_enabled' => post('central_enabled') ? 1 : 0, 'central_per_kw' => (float)post('central_per_kw'), 'central_cap' => (float)post('central_cap'), 'state_enabled' => post('state_enabled') ? 1 : 0, 'state_name' => post('state_name'), 'state_note' => post('state_note')];
        $d['state_slabs'] = post('state_slabs');
        update('subsidy_rules', $d, 'tenant_id=?', [tid()]);
        flash('Subsidy rules saved.');
        redirect(url('app/settings.php?tab=subsidy'));
    } elseif ($act === 'team_add') {
        $email = strtolower(post('email'));
        if ($email === '' || strlen(post('password')) < 6) flash('Email and password (6+) required.', 'err');
        elseif (one("SELECT id FROM users WHERE email=?", [$email])) flash('Email already exists.', 'err');
        else {
            insert('users', ['tenant_id' => tid(), 'name' => post('name'), 'email' => $email, 'mobile' => post('mobile'), 'password_hash' => password_hash(post('password'), PASSWORD_DEFAULT), 'role' => 'staff', 'max_discount_pct' => (float)post('max_discount_pct', 0), 'status' => 1, 'created_at' => now()]);
            flash('Sales executive added.');
        }
        redirect(url('app/settings.php?tab=team'));
    } elseif ($act === 'team_update') {
        $uid = (int)post('uid');
        $u = one("SELECT * FROM users WHERE id=? AND tenant_id=? AND role='staff'", [$uid, tid()]);
        if ($u) {
            $d = ['name' => post('name'), 'mobile' => post('mobile'), 'max_discount_pct' => (float)post('max_discount_pct', 0), 'status' => post('status') ? 1 : 0];
            if (post('password') !== '') $d['password_hash'] = password_hash(post('password'), PASSWORD_DEFAULT);
            update('users', $d, 'id=?', [$uid]);
            flash('Staff updated.');
        }
        redirect(url('app/settings.php?tab=team'));
    } elseif ($act === 'team_del') {
        del('users', "id=? AND tenant_id=? AND role='staff'", [(int)post('uid'), tid()]);
        flash('Staff removed.');
        redirect(url('app/settings.php?tab=team'));
    } elseif ($act === 'photo_add') {
        $p = upload_image('image', tid(), 'proj');
        if ($p) { insert('project_photos', ['tenant_id' => tid(), 'image' => $p, 'caption' => post('caption', 'Completed Project'), 'sort' => (int)val("SELECT COALESCE(MAX(sort),0)+1 FROM project_photos WHERE tenant_id=?", [tid()])]); flash('Photo uploaded.'); }
        else flash('Upload failed (jpg/png/webp max 5MB).', 'err');
        redirect(url('app/settings.php?tab=photos'));
    } elseif ($act === 'photo_del') {
        $pid = (int)post('pid');
        $row = one("SELECT * FROM project_photos WHERE id=? AND tenant_id=?", [$pid, tid()]);
        if ($row) { if (strpos($row['image'], 'uploads/') === 0 && file_exists(__DIR__ . '/../' . $row['image'])) @unlink(__DIR__ . '/../' . $row['image']); del('project_photos', 'id=?', [$pid]); flash('Photo deleted.'); }
        redirect(url('app/settings.php?tab=photos'));
    }
}
$t = tenant_row(tid()); $pf = profile_row(tid()); $bk = bank_row(tid()); $st = settings_row(tid()); $sr = subsidy_row(tid());
$staff = all("SELECT * FROM users WHERE tenant_id=? AND role='staff' ORDER BY id", [tid()]);
$photos = all("SELECT * FROM project_photos WHERE tenant_id=? ORDER BY sort, id", [tid()]);
render_header('Settings', 'settings');
?>
<div class="page-head"><h1>Settings</h1></div>
<div class="tabs">
  <a class="<?= $tab === 'profile' ? 'active' : '' ?>" href="?tab=profile">Company</a>
  <a class="<?= $tab === 'bank' ? 'active' : '' ?>" href="?tab=bank">Bank</a>
  <a class="<?= $tab === 'proposal' ? 'active' : '' ?>" href="?tab=proposal">Proposal</a>
  <a class="<?= $tab === 'subsidy' ? 'active' : '' ?>" href="?tab=subsidy">Subsidy</a>
  <a class="<?= $tab === 'team' ? 'active' : '' ?>" href="?tab=team">Team</a>
  <a class="<?= $tab === 'photos' ? 'active' : '' ?>" href="?tab=photos">Photos</a>
</div>
<?php if ($tab === 'profile'): ?>
<div class="card"><form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="profile">
  <div class="row"><label>Company Name<input name="company_name" value="<?= h($t['name']) ?>"></label>
  <label>Owner Name<input name="owner_name" value="<?= h($t['owner_name']) ?>"></label></div>
  <label>Mobile<input name="mobile" value="<?= h($t['mobile']) ?>"></label>
  <div class="row"><label>Logo<input type="file" name="logo" accept="image/*"></label>
  <label>Signature Image<input type="file" name="signature_img" accept="image/*"></label></div>
  <div class="small muted" style="margin:-6px 0 10px">Large images are auto-compressed before upload. PNG, JPG or SVG.</div>
  <?php if (!empty($pf['logo']) || !empty($pf['signature_img'])): ?><div class="flex mb12" style="gap:16px">
    <?php if (!empty($pf['logo'])): ?><div class="small muted">Logo<br><img src="<?= url($pf['logo']) ?>" style="height:44px"></div><?php endif; ?>
    <?php if (!empty($pf['signature_img'])): ?><div class="small muted">Signature<br><img src="<?= url($pf['signature_img']) ?>" style="height:44px"></div><?php endif; ?>
  </div><?php endif; ?>
  <?php $fonts = theme_fonts(); $tc = hexsafe($st['theme_color'] ?? '', '#0f766e'); $ta = hexsafe($st['theme_accent'] ?? '', '#f59e0b'); $ff = isset($fonts[$st['font_family'] ?? 'Inter']) ? $st['font_family'] : 'Inter'; $autoTheme = get('logouploaded') === '1'; ?>
  <div class="sec-title" id="themeSection">🎨 Quotation Color Theme & Font</div>
  <div class="card flat" style="background:#f8fafc" data-logo="<?= !empty($pf['logo']) ? url($pf['logo']) : '' ?>" data-auto="<?= $autoTheme ? '1' : '0' ?>" id="themeBox">
    <p class="small muted" style="margin:.1rem 0 10px" id="themeHint">Colors are used on the quotation PDF (header, sections, tables). <?= $autoTheme ? 'Logo uploaded — colors detected from your logo and pre-selected.' : 'Upload a logo to auto-detect matching colors.' ?></p>
    <div id="logoPalette" class="btn-row mb12" style="display:none"></div>
    <div class="row">
      <label>Primary Theme Color<input type="color" name="theme_color" id="theme_color" value="<?= h($tc) ?>"></label>
      <label>Accent Color<input type="color" name="theme_accent" id="theme_accent" value="<?= h($ta) ?>"></label>
    </div>
    <label>PDF Font<select name="font_family" id="font_family">
      <?php foreach ($fonts as $fk => $fl): ?><option value="<?= h($fk) ?>" <?= $ff === $fk ? 'selected' : '' ?>><?= h($fl) ?></option><?php endforeach; ?>
    </select></label>
    <div class="small muted" style="margin-bottom:6px">Quick Theme Presets</div>
    <div class="btn-row mb12">
      <?php foreach ([['#0f766e', '#f59e0b', 'Teal Solar'], ['#1d4ed8', '#f97316', 'Ocean Blue'], ['#166534', '#eab308', 'Eco Green'], ['#7c3aed', '#ec4899', 'Royal Purple'], ['#b91c1c', '#f59e0b', 'Sunset Red'], ['#0f172a', '#f59e0b', 'Navy Gold'], ['#0369a1', '#facc15', 'Sky Gold'], ['#be123c', '#fbbf24', 'Maroon Gold']] as $pr): ?>
      <button type="button" class="btn sm theme-preset" data-c="<?= $pr[0] ?>" data-a="<?= $pr[1] ?>" title="<?= h($pr[2]) ?>"><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:<?= $pr[0] ?>"></span><span style="display:inline-block;width:12px;height:12px;border-radius:3px;background:<?= $pr[1] ?>"></span><?= h($pr[2]) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="small muted" style="margin-bottom:6px">Live Preview</div>
    <div class="card flat" id="themePreview" style="margin:0;padding:0;overflow:hidden;border:1px solid #cbd5e1">
      <div style="background:var(--pv,#0f766e);color:#fff;padding:8px 12px;font-weight:800;font-size:13px" id="pvHeader">Company Name <span style="opacity:.8;font-weight:500;font-size:10px">· Solar Power Proposal</span></div>
      <div style="padding:10px 12px;font-size:12px;color:#334155" id="pvBody">
        <div style="font-weight:700;margin-bottom:3px" id="pvTitle">3 kW Rooftop Grid-Tied Solar Power Project</div>
        <div style="margin-bottom:5px">Bill of Materials · Commercials · Payment Schedule</div>
        <span id="pvBtn" style="display:inline-block;padding:4px 12px;border-radius:6px;color:#fff;font-weight:700;font-size:11px">Net Cost: ₹1,25,000</span>
      </div>
    </div>
  </div>
  <label>Tagline<input name="tagline" value="<?= h($pf['tagline'] ?? '') ?>"></label>
  <div class="row"><label>Phone<input name="phone" value="<?= h($pf['phone'] ?? '') ?>"></label>
  <label>Email<input name="email" value="<?= h($pf['email'] ?? '') ?>"></label></div>
  <label>Website<input name="website" value="<?= h($pf['website'] ?? '') ?>"></label>
  <label>Head Office<textarea name="head_office"><?= h($pf['head_office'] ?? '') ?></textarea></label>
  <label>Branch Address<textarea name="branch_address"><?= h($pf['branch_address'] ?? '') ?></textarea></label>
  <label>GSTIN<input name="gstin" value="<?= h($pf['gstin'] ?? '') ?>"></label>
  <label>About Company (Intro Page)<textarea name="intro_text" rows="4"><?= h($pf['intro_text'] ?? '') ?></textarea></label>
  <button class="btn primary block">Save Company Profile</button>
</form></div>
<?php elseif ($tab === 'bank'): ?>
<div class="card"><form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="bank">
  <label>Account Holder Name<input name="ac_holder" value="<?= h($bk['ac_holder'] ?? '') ?>"></label>
  <label>Bank Name<input name="bank_name" value="<?= h($bk['bank_name'] ?? '') ?>"></label>
  <div class="row"><label>Account Number<input name="ac_no" value="<?= h($bk['ac_no'] ?? '') ?>"></label>
  <label>IFSC<input name="ifsc" value="<?= h($bk['ifsc'] ?? '') ?>"></label></div>
  <label>Branch<input name="branch" value="<?= h($bk['branch'] ?? '') ?>"></label>
  <label>UPI QR Image<input type="file" name="upi_qr" accept="image/*"></label>
  <?php if (!empty($bk['upi_qr'])): ?><div class="small muted mb12">Current QR<br><img src="<?= url($bk['upi_qr']) ?>" style="height:110px"></div><?php endif; ?>
  <button class="btn primary block">Save Bank Details</button>
</form></div>
<?php elseif ($tab === 'proposal'):
  $gm = $st['gst_mode'] ?? 'composite_8_9';
  $modes = ['composite_8_9' => '8.9% Composite Solar GST', 'flat_5' => 'Flat 5%', 'flat_12' => 'Flat 12%', 'flat_18' => 'Flat 18%', 'custom' => 'Custom %', 'exempt' => 'Tax Exempt (0%)'];
?>
<div class="card"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="proposal">
  <div class="row"><label>Offer No. Prefix<input name="prefix" value="<?= h($st['prefix'] ?? 'SQ') ?>"></label>
  <label>Default Validity (Days)<input type="number" name="validity_days" value="<?= (int)($st['validity_days'] ?? 7) ?>"></label></div>
  <div class="row"><label>Default GST Mode<select name="gst_mode">
    <?php foreach ($modes as $k => $l): ?><option value="<?= $k ?>" <?= $gm === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?>
  </select></label>
  <label>Custom GST %<input type="number" step="0.01" name="gst_rate" value="<?= h($st['gst_rate'] ?? 8.9) ?>"></label></div>
  <label class="chk" style="width:fit-content;margin-bottom:12px"><input type="checkbox" name="cgst_split" <?= !empty($st['cgst_split']) ? 'checked' : '' ?>> Show CGST/SGST split</label>
  <label>Payment Milestones (one per line)<textarea name="milestones" rows="3"><?= h($st['milestones'] ?? "40% on structure dispatch\n40% on structure completion\n20% after meter installation") ?></textarea></label>
  <label>Required Documents (one per line)<textarea name="req_docs" rows="3"><?= h($st['req_docs'] ?? "Electricity Bill\nPAN Card\nAadhaar Card\nBank Details\nPassport Size Photo") ?></textarea></label>
  <label>Terms & Conditions<textarea name="tnc" rows="4"><?= h($st['tnc'] ?? '') ?></textarea></label>
  <label>Vendor Scope of Work (one per line)<textarea name="scope_vendor" rows="3"><?= h($st['scope_vendor'] ?? '') ?></textarea></label>
  <label>Customer Scope of Work (one per line)<textarea name="scope_customer" rows="3"><?= h($st['scope_customer'] ?? '') ?></textarea></label>
  <label>Do's & Don'ts<textarea name="dos_text" rows="3"><?= h($st['dos_text'] ?? '') ?></textarea></label>
  <label>Customer Reviews / Testimonials<textarea name="reviews_text" rows="3"><?= h($st['reviews_text'] ?? '') ?></textarea></label>
  <div class="sec-title">Default Proposal Blocks</div>
  <div class="chk-grid">
    <?php foreach (['show_logo' => 'Header: Logo', 'show_name' => 'Header: Company Name', 'show_intro' => 'Company Intro', 'show_tech' => 'Technical & Scope', 'show_process' => 'Solar Process Image', 'show_depr' => 'Depreciation 40% WDV', 'show_photos' => 'Project Photos', 'show_reviews' => 'Customer Reviews', 'show_dos' => "Do's & Don'ts", 'show_branch' => 'Branch Contact', 'show_terms' => 'Terms & Conditions', 'show_docs' => 'Document Checklist', 'show_sign' => 'Signatures'] as $k => $lbl): ?>
    <label class="chk"><input type="checkbox" name="<?= $k ?>" <?= !empty($st[$k]) ? 'checked' : '' ?>><?= h($lbl) ?></label>
    <?php endforeach; ?>
  </div>
  <button class="btn primary block mt12">Save Proposal Settings</button>
</form></div>
<?php elseif ($tab === 'subsidy'): ?>
<div class="card"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="subsidy">
  <div class="sec-title">Central / National Subsidy</div>
  <label class="chk" style="width:fit-content;margin-bottom:10px"><input type="checkbox" name="central_enabled" <?= !empty($sr['central_enabled']) ? 'checked' : '' ?>> Enable Central Subsidy</label>
  <div class="row"><label>Rate per kW (₹)<input type="number" name="central_per_kw" value="<?= h($sr['central_per_kw'] ?? 78000) ?>"></label>
  <label>Maximum Cap (₹)<input type="number" name="central_cap" value="<?= h($sr['central_cap'] ?? 78000) ?>"></label></div>
  <div class="sec-title">State Government Subsidy</div>
  <label class="chk" style="width:fit-content;margin-bottom:10px"><input type="checkbox" name="state_enabled" <?= !empty($sr['state_enabled']) ? 'checked' : '' ?>> Enable State Subsidy</label>
  <label>State Name<input name="state_name" value="<?= h($sr['state_name'] ?? '') ?>"></label>
  <label>State Slabs (one per line: <code>up_to_kw | amount</code>)<textarea name="state_slabs" rows="4" placeholder="3|18000&#10;5|30000&#10;10|45000"><?php
    $slabs = json_decode($sr['state_slabs'] ?? '[]', true) ?: [];
    foreach ($slabs as $s) echo h(($s['up_to_kw'] ?? 0) . '|' . ($s['amount'] ?? 0)) . "\n";
  ?></textarea></label>
  <label>State Subsidy Note<input name="state_note" value="<?= h($sr['state_note'] ?? '') ?>"></label>
  <button class="btn primary block">Save Subsidy Rules</button>
</form></div>
<?php elseif ($tab === 'team'): ?>
<div class="card"><h2>Add Sales Executive</h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="team_add">
  <div class="row"><label>Name<input name="name" required></label><label>Email<input type="email" name="email" required></label></div>
  <div class="row"><label>Mobile<input name="mobile"></label><label>Password<input name="password" required minlength="6"></label></div>
  <label>Max Discount Allowed (%)<input type="number" step="0.01" name="max_discount_pct" value="0"></label>
  <button class="btn primary block">Add Staff</button>
</form></div>
<?php foreach ($staff as $s): ?>
<div class="card"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="team_update"><input type="hidden" name="uid" value="<?= $s['id'] ?>">
  <div class="flex between mb12"><strong><?= h($s['name']) ?></strong><span class="badge b-<?= $s['status'] ? 'active' : 'suspended' ?>"><?= $s['status'] ? 'Active' : 'Disabled' ?></span></div>
  <div class="row"><label>Name<input name="name" value="<?= h($s['name']) ?>"></label><label>Mobile<input name="mobile" value="<?= h($s['mobile']) ?>"></label></div>
  <div class="row"><label>Max Discount %<input type="number" step="0.01" name="max_discount_pct" value="<?= h($s['max_discount_pct']) ?>"></label>
  <label>New Password<input name="password" placeholder="leave blank"></label></div>
  <label class="chk" style="width:fit-content;margin-bottom:10px"><input type="checkbox" name="status" <?= $s['status'] ? 'checked' : '' ?>> Active</label>
  <div class="btn-row"><button class="btn primary sm">Update</button><button class="btn sm danger" name="act" value="team_del" onclick="return confirm('Remove this staff?')">Remove</button></div>
</form></div>
<?php endforeach; ?>
<?php if (!$staff): ?><div class="card center muted small">No sales staff yet.</div><?php endif; ?>
<?php elseif ($tab === 'photos'): ?>
<div class="card"><h2>Project Photos Gallery</h2>
<p class="small muted">Shown as 3-per-row grid on the proposal. If no photos uploaded, built-in solar images are used automatically: Residential (5 images) for residential quotes and Commercial + Industrial (10 images) for commercial quotes.</p>
<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="photo_add">
  <div class="row"><label>Upload Photo<input type="file" name="image" accept="image/*" required></label><label>Caption<input name="caption" placeholder="Completed Project"></label></div>
  <button class="btn primary block">Upload Photo</button>
</form></div>
<div class="pgrid mb12">
<?php foreach ($photos as $p): ?>
  <div class="ph">
    <img src="<?= url($p['image']) ?>" alt="">
    <div class="cap"><?= h($p['caption']) ?></div>
    <form method="post" onsubmit="return confirm('Delete photo?')"><?= csrf_field() ?><input type="hidden" name="act" value="photo_del"><input type="hidden" name="pid" value="<?= $p['id'] ?>"><button class="del" type="submit">×</button></form>
  </div>
<?php endforeach; ?>
<?php if (!$photos): ?><div class="card center muted small" style="grid-column:1/-1">No custom photos yet — default solar images will be used (6 images, 3 per row).</div><?php endif; ?>
</div>
<?php endif;
render_footer('settings'); ?>
