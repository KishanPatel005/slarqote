<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../layout.php';
require_admin();
csrf_check();
ensure_tenant_rows(tid());
$step = max(1, min(3, (int)get('step', 1)));
$pf = profile_row(tid());
$bk = bank_row(tid());
$st = settings_row(tid());
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = (int)post('step', 1);
    if ($s === 1) {
        $d = ['tagline' => post('tagline'), 'phone' => post('phone'), 'email' => post('email'), 'website' => post('website'), 'head_office' => post('head_office'), 'branch_address' => post('branch_address'), 'gstin' => post('gstin'), 'intro_text' => post('intro_text')];
        $l = upload_image('logo', tid(), 'logo'); if ($l) $d['logo'] = $l; else if ($GLOBALS['upload_err']) $upErr = 'Logo: ' . $GLOBALS['upload_err'];
        $sg = upload_image('signature_img', tid(), 'sign'); if ($sg) $d['signature_img'] = $sg; else if ($GLOBALS['upload_err']) $upErr = 'Signature: ' . $GLOBALS['upload_err'];
        update('company_profile', $d, 'tenant_id=?', [tid()]);
        if (!empty($upErr)) { flash('Image upload failed. ' . $upErr, 'err'); redirect(url('app/onboarding.php?step=1')); }
        redirect(url('app/onboarding.php?step=2'));
    } elseif ($s === 2) {
        $d = ['ac_holder' => post('ac_holder'), 'bank_name' => post('bank_name'), 'ac_no' => post('ac_no'), 'ifsc' => strtoupper(post('ifsc')), 'branch' => post('branch')];
        $qr = upload_image('upi_qr', tid(), 'upi'); if ($qr) $d['upi_qr'] = $qr;
        update('bank_details', $d, 'tenant_id=?', [tid()]);
        redirect(url('app/onboarding.php?step=3'));
    } else {
        $d = ['prefix' => post('prefix', 'SQ'), 'validity_days' => max(1, (int)post('validity_days', 7)), 'gst_mode' => post('gst_mode', 'composite_8_9'), 'gst_rate' => (float)post('gst_rate', 8.9), 'cgst_split' => post('cgst_split') ? 1 : 0, 'milestones' => post('milestones'), 'req_docs' => post('req_docs'), 'tnc' => post('tnc'), 'show_intro' => post('show_intro') ? 1 : 0, 'show_tech' => post('show_tech') ? 1 : 0, 'show_photos' => post('show_photos') ? 1 : 0, 'show_reviews' => post('show_reviews') ? 1 : 0, 'show_dos' => post('show_dos') ? 1 : 0, 'show_branch' => post('show_branch') ? 1 : 0, 'show_terms' => post('show_terms') ? 1 : 0, 'show_docs' => post('show_docs') ? 1 : 0, 'show_sign' => post('show_sign') ? 1 : 0, 'onboarding_done' => 1];
        update('proposal_settings', $d, 'tenant_id=?', [tid()]);
        flash('Setup complete! Create your first quotation.');
        redirect(url('app/quotes/form.php'));
    }
}
render_header('Setup', 'settings');
?>
<div class="page-head"><h1>Setup Wizard</h1><span class="small muted">Step <?= $step ?> of 3</span></div>
<div class="tabs"><a class="<?= $step === 1 ? 'active' : '' ?>" href="?step=1">1. Company & Branding</a><a class="<?= $step === 2 ? 'active' : '' ?>" href="?step=2">2. Bank & Payment</a><a class="<?= $step === 3 ? 'active' : '' ?>" href="?step=3">3. Proposal Rules</a></div>
<?php if ($step === 1): ?>
<div class="card"><form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="step" value="1">
  <div class="row"><label>Company Logo<input type="file" name="logo" accept="image/*"></label>
  <label>Digital Signature Image<input type="file" name="signature_img" accept="image/*"></label></div>
  <div class="small muted" style="margin:-6px 0 10px">Large images are auto-compressed before upload. PNG, JPG or SVG.</div>
  <?php if (!empty($pf['logo'])): ?><div class="small muted mb12">Current logo: <img src="<?= url($pf['logo']) ?>" style="height:40px;vertical-align:middle"></div><?php endif; ?>
  <label>Tagline<input name="tagline" value="<?= h($pf['tagline'] ?? '') ?>" placeholder="Powering Homes with Clean Energy"></label>
  <div class="row"><label>Phone<input name="phone" value="<?= h($pf['phone'] ?? '') ?>"></label>
  <label>Email<input type="email" name="email" value="<?= h($pf['email'] ?? '') ?>"></label></div>
  <label>Website<input name="website" value="<?= h($pf['website'] ?? '') ?>"></label>
  <label>Head Office Address<textarea name="head_office"><?= h($pf['head_office'] ?? '') ?></textarea></label>
  <label>Branch Address<textarea name="branch_address"><?= h($pf['branch_address'] ?? '') ?></textarea></label>
  <label>GSTIN<input name="gstin" value="<?= h($pf['gstin'] ?? '') ?>" placeholder="24ABCDE1234F1Z5"></label>
  <label>About Company (for proposal intro page)<textarea name="intro_text" rows="4"><?= h($pf['intro_text'] ?? '') ?></textarea></label>
  <button class="btn primary block">Next → Bank & Payment</button>
</form></div>
<?php elseif ($step === 2): ?>
<div class="card"><form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?><input type="hidden" name="step" value="2">
  <label>Account Holder Name<input name="ac_holder" value="<?= h($bk['ac_holder'] ?? '') ?>"></label>
  <label>Bank Name<input name="bank_name" value="<?= h($bk['bank_name'] ?? '') ?>"></label>
  <div class="row"><label>Account Number<input name="ac_no" value="<?= h($bk['ac_no'] ?? '') ?>"></label>
  <label>IFSC Code<input name="ifsc" value="<?= h($bk['ifsc'] ?? '') ?>"></label></div>
  <label>Branch Name<input name="branch" value="<?= h($bk['branch'] ?? '') ?>"></label>
  <label>UPI QR Code Image (optional)<input type="file" name="upi_qr" accept="image/*"></label>
  <div class="btn-row"><a class="btn" href="?step=1">← Back</a><button class="btn primary" style="flex:1">Next → Proposal Rules</button></div>
</form></div>
<?php else:
  $gm = $st['gst_mode'] ?? 'composite_8_9';
?>
<div class="card"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="step" value="3">
  <div class="row"><label>Offer Number Prefix<input name="prefix" value="<?= h($st['prefix'] ?? 'SQ') ?>" placeholder="GRS"></label>
  <label>Default Validity (Days)<input type="number" name="validity_days" value="<?= (int)($st['validity_days'] ?? 7) ?>"></label></div>
  <div class="row"><label>Default GST Mode<select name="gst_mode">
    <option value="composite_8_9" <?= $gm === 'composite_8_9' ? 'selected' : '' ?>>8.9% Composite Solar GST</option>
    <option value="flat_5" <?= $gm === 'flat_5' ? 'selected' : '' ?>>Flat 5%</option>
    <option value="flat_12" <?= $gm === 'flat_12' ? 'selected' : '' ?>>Flat 12%</option>
    <option value="flat_18" <?= $gm === 'flat_18' ? 'selected' : '' ?>>Flat 18%</option>
    <option value="custom" <?= $gm === 'custom' ? 'selected' : '' ?>>Custom %</option>
    <option value="exempt" <?= $gm === 'exempt' ? 'selected' : '' ?>>Tax Exempt (0%)</option>
  </select></label>
  <label>Custom GST % (if custom)<input type="number" step="0.01" name="gst_rate" value="<?= h($st['gst_rate'] ?? 8.9) ?>"></label></div>
  <label class="chk" style="width:fit-content"><input type="checkbox" name="cgst_split" <?= !empty($st['cgst_split']) ? 'checked' : '' ?>> Show CGST/SGST split</label>
  <label>Default Payment Milestones (one per line)<textarea name="milestones" rows="3"><?= h($st['milestones'] ?? "40% on structure dispatch\n40% on structure completion\n20% after meter installation") ?></textarea></label>
  <label>Required Customer Documents (one per line)<textarea name="req_docs" rows="3"><?= h($st['req_docs'] ?? "Electricity Bill\nPAN Card\nAadhaar Card\nBank Details\nPassport Size Photo") ?></textarea></label>
  <label>Default Terms & Conditions<textarea name="tnc" rows="4"><?= h($st['tnc'] ?? "1. Prices are valid for the mentioned validity period.\n2. Payment as per agreed milestones.") ?></textarea></label>
  <div class="sec-title">Optional Proposal Blocks</div>
  <div class="chk-grid">
    <?php foreach (['show_intro' => 'Company Intro', 'show_tech' => 'Technical & Scope', 'show_photos' => 'Project Photos', 'show_reviews' => 'Customer Reviews', 'show_dos' => "Do's & Don'ts", 'show_branch' => 'Branch Contact', 'show_terms' => 'Terms & Conditions', 'show_docs' => 'Document Checklist', 'show_sign' => 'Signatures'] as $k => $lbl): ?>
    <label class="chk"><input type="checkbox" name="<?= $k ?>" <?= !empty($st[$k]) ? 'checked' : '' ?>><?= h($lbl) ?></label>
    <?php endforeach; ?>
  </div>
  <div class="btn-row mt12"><a class="btn" href="?step=2">← Back</a><button class="btn primary" style="flex:1">Finish Setup ✓</button></div>
</form></div>
<?php endif;
render_footer('settings'); ?>
