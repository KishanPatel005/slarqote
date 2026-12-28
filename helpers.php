<?php
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function now() { return date('Y-m-d H:i:s'); }
function url($p = '') { return APP_URL . '/' . ltrim($p, '/'); }
function full_url($p = '') {
    $s = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $s . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($p);
}
function inr_fmt($n) {
    $n = round((float)$n);
    $neg = $n < 0;
    $s = (string)abs($n);
    if (strlen($s) <= 3) return ($neg ? '-' : '') . $s;
    $last3 = substr($s, -3);
    $rest = substr($s, 0, -3);
    $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
    return ($neg ? '-' : '') . $rest . ',' . $last3;
}
function money($n) { return '₹' . inr_fmt($n); }
function rs_n($n) { return inr_fmt($n); }
function rs($n) { return 'Rs. ' . inr_fmt($n); }
function gst_label($mode, $rate = 0) {
    return [
        'composite_8_9' => 'GST (8.9% Composite)',
        'flat_5' => 'GST (5%)',
        'flat_12' => 'GST (12%)',
        'flat_18' => 'GST (18%)',
        'exempt' => 'GST (Exempt - 0%)',
        'custom' => 'GST (' . rtrim(rtrim(number_format((float)$rate, 2, '.', ''), '0'), '.') . '%)',
    ][$mode] ?? 'GST';
}
function amount_in_words($num) {
    $num = (int)round((float)$num);
    if ($num <= 0) return 'Zero Only';
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $two = function($n) use ($ones, $tens) {
        if ($n < 20) return $ones[$n];
        return trim($tens[intdiv($n, 10)] . ' ' . $ones[$n % 10]);
    };
    $parts = [];
    $crore = intdiv($num, 10000000); $num %= 10000000;
    $lakh = intdiv($num, 100000); $num %= 100000;
    $thousand = intdiv($num, 1000); $num %= 1000;
    $hundred = intdiv($num, 100); $num %= 100;
    if ($crore) $parts[] = $two($crore) . ' Crore';
    if ($lakh) $parts[] = $two($lakh) . ' Lakh';
    if ($thousand) $parts[] = $two($thousand) . ' Thousand';
    if ($hundred) $parts[] = $ones[$hundred] . ' Hundred';
    if ($num) $parts[] = $two($num);
    return implode(' ', $parts) . ' Only';
}
function fmt_phone($p) {
    $d = preg_replace('/\D/', '', (string)$p);
    if (strlen($d) === 10) return '+91 ' . substr($d, 0, 5) . ' ' . substr($d, 5);
    if (strlen($d) === 12 && substr($d, 0, 2) === '91') return '+91 ' . substr($d, 2, 5) . ' ' . substr($d, 7);
    return trim((string)$p);
}
function money2($n) { return number_format((float)$n, 2); }
function money_in($n) { return '₹' . number_format((float)$n, 2); }
function js($v) { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function num($v) { return (float)str_replace(',', '', (string)$v); }
function inr_safe($v) { return round(num($v)); }
function redirect($p) { header('Location: ' . $p); exit; }
function flash($msg, $type = 'ok') { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; }
function flash_out() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash']; unset($_SESSION['flash']);
        echo '<div class="flash ' . h($f['type']) . '">' . h($f['msg']) . '</div>';
    }
}
function post($k, $d = '') { return isset($_POST[$k]) ? trim(is_array($_POST[$k]) ? '' : (string)$_POST[$k]) : $d; }
function get($k, $d = '') { return isset($_GET[$k]) ? trim((string)$_GET[$k]) : $d; }
function inp($k, $d = '') { return isset($_POST[$k]) ? $_POST[$k] : $d; }

function upload_image($key, $tenantId, $prefix = 'img') {
    $GLOBALS['upload_err'] = '';
    $f = $_FILES[$key] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $GLOBALS['upload_err'] = 'Upload failed (error ' . (int)$f['error'] . '). File may be larger than the server limit.';
        return null;
    }
    if ($f['size'] > 10 * 1024 * 1024) {
        $GLOBALS['upload_err'] = 'Image too large (max 10 MB). Please use a smaller file.';
        return null;
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'svg', 'avif'])) {
        $GLOBALS['upload_err'] = 'Unsupported image format' . ($ext !== '' ? ' (.' . $ext . ')' : '') . '. Use PNG, JPG, WEBP or SVG.';
        return null;
    }
    $dir = __DIR__ . '/uploads/' . (int)$tenantId;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if ($ext === 'svg') {
        $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.svg';
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) { $GLOBALS['upload_err'] = 'Could not save uploaded file.'; return null; }
        return 'uploads/' . (int)$tenantId . '/' . $name;
    }
    $data = @file_get_contents($f['tmp_name']);
    $im = ($data !== false && function_exists('imagecreatefromstring')) ? @imagecreatefromstring($data) : false;
    if ($im) {
        $isPhoto = $prefix === 'proj';
        $maxDim = $isPhoto ? 1400 : ($prefix === 'logo' ? 700 : 500);
        $w = imagesx($im); $h = imagesy($im);
        if ($w > $maxDim || $h > $maxDim) {
            $sc = $maxDim / max($w, $h);
            $nw = max(1, (int)round($w * $sc)); $nh = max(1, (int)round($h * $sc));
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false); imagesavealpha($dst, true);
            $bg = imagecolorallocatealpha($dst, 255, 255, 255, 0);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $isPhoto ? $bg : imagecolorallocatealpha($dst, 0, 0, 0, 127));
            imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $im = $dst;
        }
        $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . ($isPhoto ? '.jpg' : '.png');
        if ($isPhoto) {
            $flat = imagecreatetruecolor(imagesx($im), imagesy($im));
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));
            if (@imagejpeg($flat, $dir . '/' . $name, 86)) return 'uploads/' . (int)$tenantId . '/' . $name;
        } else {
            imagesavealpha($im, true);
            if (@imagepng($im, $dir . '/' . $name, 6)) return 'uploads/' . (int)$tenantId . '/' . $name;
        }
    }
    $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) { $GLOBALS['upload_err'] = 'Could not save uploaded file.'; return null; }
    return 'uploads/' . (int)$tenantId . '/' . $name;
}

function img_data_uri($rel) {
    $rel = (string)$rel;
    if ($rel === '') return '';
    if (preg_match('#^data:#', $rel)) return $rel;
    if (preg_match('#^https?://#', $rel)) return $rel;
    $f = __DIR__ . '/' . ltrim($rel, '/');
    if (!is_file($f)) return url($rel);
    $data = @file_get_contents($f);
    if ($data === false) return url($rel);
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    if ($ext === 'svg') return 'data:image/svg+xml;base64,' . base64_encode($data);
    $im = @imagecreatefromstring($data);
    if ($im) {
        imagesavealpha($im, true);
        ob_start(); imagepng($im, null, 6); $png = ob_get_clean();
        return 'data:image/png;base64,' . base64_encode($png);
    }
    $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'png' => 'image/png'][$ext] ?? 'image/png';
    return 'data:' . $mime . ';base64,' . base64_encode($data);
}

function fy_label() {
    $y = (int)date('n') >= 4 ? (int)date('Y') : (int)date('Y') - 1;
    return $y . '-' . substr((string)($y + 1), 2);
}
function next_offer_no($tenantId, $prefix) {
    $prefix = rtrim($prefix, '/');
    $base = ($prefix !== '' ? $prefix : 'Q') . '/' . fy_label() . '/';
    $like = str_replace(['%', '_'], ['\%', '\_'], $base) . '%';
    $nos = all("SELECT offer_no FROM quotes WHERE tenant_id=? AND offer_no LIKE ?", [$tenantId, $like]);
    $max = 0;
    foreach ($nos as $r) {
        $tail = substr($r['offer_no'], strlen($base));
        if (ctype_digit($tail)) $max = max($max, (int)$tail);
    }
    return $base . str_pad((string)($max + 1), 2, '0', STR_PAD_LEFT);
}

function calc_quote($in) {
    $base = round((float)($in['base'] ?? 0));
    $gstMode = $in['gst_mode'] ?? 'composite_8_9';
    $gstRate = (float)($in['gst_rate'] ?? 0);
    $gst = 0;
    $gstNote = '';
    if ($gstMode === 'composite_8_9') {
        $g5 = round($base * 0.70 * 0.05);
        $g18 = round($base * 0.30 * 0.18);
        $gst = $g5 + $g18;
        $gstNote = 'GST @ 8.9% composite: 5% GST on 70% of taxable value (₹' . number_format($base * 0.70, 0) . ' × 5% = ₹' . number_format($g5, 0) . ') + 18% GST on 30% (₹' . number_format($base * 0.30, 0) . ' × 18% = ₹' . number_format($g18, 0) . ') = ₹' . number_format($gst, 0) . ' (effective 8.9%)';
    } elseif ($gstMode === 'flat_5') {
        $gst = round($base * 5 / 100);
    } elseif ($gstMode === 'flat_12') {
        $gst = round($base * 12 / 100);
    } elseif ($gstMode === 'flat_18') {
        $gst = round($base * 18 / 100);
    } elseif ($gstMode === 'custom') {
        $gst = round($base * $gstRate / 100);
    } else {
        $gst = 0;
    }
    $meterMode = $in['meter_mode'] ?? 'included';
    $other = $meterMode === 'extra' ? round((float)($in['meter_charge'] ?? 0)) : 0;
    $discount = round((float)($in['discount'] ?? 0));
    $grand = max(0, $base + $gst + $other - $discount);

    $kw = (float)($in['kw'] ?? 0);
    $central = 0;
    if (!empty($in['central_enabled'])) {
        if ($in['central_amt'] !== null && $in['central_amt'] !== '' && (float)$in['central_amt'] > 0) {
            $central = round((float)$in['central_amt']);
        } else {
            $per = (float)($in['central_per_kw'] ?? 0);
            $cap = (float)($in['central_cap'] ?? 0);
            $c = $kw * $per;
            if ($cap > 0) $c = min($c, $cap);
            $central = round(max(0, $c));
        }
    }
    $state = 0;
    if (!empty($in['state_enabled'])) {
        if ($in['state_amt'] !== null && $in['state_amt'] !== '' && (float)$in['state_amt'] > 0) {
            $state = round((float)$in['state_amt']);
        } else {
            $slabs = $in['state_slabs'] ?? [];
            if (is_string($slabs)) $slabs = json_decode($slabs, true) ?: [];
            usort($slabs, fn($a, $b) => ((float)($a['up_to_kw'] ?? 0)) <=> ((float)($b['up_to_kw'] ?? 0)));
            foreach ($slabs as $s) {
                if ($kw <= (float)($s['up_to_kw'] ?? 0)) { $state = round((float)($s['amount'] ?? 0)); break; }
            }
        }
    }
    $central = min($central, $grand);
    $state = min($state, $grand - $central);
    $net = max(0, $grand - $central - $state);
    return [
        'base' => $base, 'gst_mode' => $gstMode, 'gst_rate' => $gstRate, 'gst' => $gst, 'gst_note' => $gstNote,
        'meter_mode' => $meterMode, 'other' => $other, 'discount' => $discount, 'grand' => $grand,
        'central' => $central, 'state' => $state, 'net' => $net,
    ];
}

function check_account($user) {
    if (($user['role'] ?? '') === 'super') return null;
    $t = one("SELECT * FROM tenants WHERE id=?", [$user['tenant_id']]);
    if (!$t) return 'Account not found.';
    if ($t['status'] !== 'active') return 'Your account is suspended. Contact administrator.';
    if ($t['account_type'] === 'trial' && $t['trial_expiry'] && $t['trial_expiry'] < date('Y-m-d')) return 'Your trial has expired. Contact administrator.';
    if ($t['account_type'] === 'trial' && $t['quote_limit'] > 0) {
        $cnt = (int)val("SELECT COUNT(*) FROM quotes WHERE tenant_id=?", [$t['id']]);
        if ($cnt >= (int)$t['quote_limit']) return 'Trial quotation limit reached. Contact administrator to upgrade.';
    }
    return null;
}

function theme_fonts() {
    return [
        'Inter' => 'Inter (Modern Sans)',
        'Poppins' => 'Poppins (Geometric)',
        'Montserrat' => 'Montserrat (Bold Display)',
        'Manrope' => 'Manrope (Clean Sans)',
        'Roboto' => 'Roboto (Neutral)',
        'Open Sans' => 'Open Sans (Classic)',
        'Lora' => 'Lora (Elegant Serif)',
        'Playfair Display' => 'Playfair Display (Luxury Serif)',
    ];
}
function hexsafe($c, $fallback) {
    return preg_match('/^#[0-9a-fA-F]{6}$/', (string)$c) ? $c : $fallback;
}
function tenant_row($id) { return one("SELECT * FROM tenants WHERE id=?", [$id]); }
function profile_row($tid) { return one("SELECT * FROM company_profile WHERE tenant_id=?", [$tid]) ?: []; }
function bank_row($tid) { return one("SELECT * FROM bank_details WHERE tenant_id=?", [$tid]) ?: []; }
function settings_row($tid) { return one("SELECT * FROM proposal_settings WHERE tenant_id=?", [$tid]) ?: []; }
function subsidy_row($tid) { return one("SELECT * FROM subsidy_rules WHERE tenant_id=?", [$tid]) ?: []; }

function ensure_tenant_rows($tid) {
    if (!one("SELECT tenant_id FROM company_profile WHERE tenant_id=?", [$tid])) insert('company_profile', ['tenant_id' => $tid]);
    if (!one("SELECT tenant_id FROM bank_details WHERE tenant_id=?", [$tid])) insert('bank_details', ['tenant_id' => $tid]);
    if (!one("SELECT tenant_id FROM proposal_settings WHERE tenant_id=?", [$tid])) insert('proposal_settings', ['tenant_id' => $tid, 'prefix' => 'SQ', 'validity_days' => 7, 'gst_mode' => 'composite_8_9', 'gst_rate' => 8.9, 'cgst_split' => 1, 'show_intro' => 1, 'show_tech' => 1, 'show_photos' => 1, 'show_reviews' => 1, 'show_dos' => 1, 'show_branch' => 1]);
    if (!one("SELECT tenant_id FROM subsidy_rules WHERE tenant_id=?", [$tid])) insert('subsidy_rules', ['tenant_id' => $tid, 'central_enabled' => 1, 'central_per_kw' => 78000, 'central_cap' => 78000, 'state_enabled' => 0]);
}

function gallery_defaults($mode = 'residential') {
    $caps = [
        'res' => ['Residential Rooftop Installation', 'Villa Sloped Roof Solar', 'Apartment Terrace Solar', 'Solar Panel Close-up', 'Modern Home Aerial View', 'Bungalow Rooftop Solar Array'],
        'com' => ['Corporate Office Rooftop', 'Solar Carport Canopy', 'Shopping Mall Solar', 'Institutional Campus Solar', 'Commercial Rooftop Array', 'Office Rooftop Solar View'],
        'ind' => ['Factory Tin Shed Solar', 'Logistics Warehouse Solar', 'Industrial Shed Mounting', 'Ground Mount Utility Solar', 'Manufacturing Plant Solar', 'Factory Rooftop Solar Array'],
    ];
    $groups = [];
    if ($mode === 'residential') $groups = ['res'];
    elseif ($mode === 'commercial') $groups = ['com', 'ind'];
    else $groups = ['res'];
    if ($groups) {
        $out = [];
        foreach ($groups as $g) {
            foreach ($caps[$g] as $i => $cap) {
                $out[] = ['id' => $g . '-' . ($i + 1), 'grp' => $g, 'image' => 'assets/img/gallery/' . $g . '-' . ($i + 1) . '.jpg', 'caption' => $cap, 'sort' => $i];
            }
        }
        return $out;
    }
    $out = [];
    for ($i = 1; $i <= 6; $i++) {
        $out[] = ['id' => 'd' . $i, 'grp' => 'svg', 'image' => 'assets/img/defaults/solar-' . $i . '.svg', 'caption' => 'Completed Project ' . $i, 'sort' => $i];
    }
    return $out;
}
function tenant_photos($tid) {
    return all("SELECT * FROM project_photos WHERE tenant_id=? ORDER BY sort, id", [$tid]);
}
function photo_list($tid, $mode = 'residential') {
    $rows = tenant_photos($tid);
    if ($rows) return $rows;
    return gallery_defaults($mode);
}
function photo_src($p) {
    $img = $p['image'] ?? '';
    if (preg_match('#^https?://#', $img)) return $img;
    if (strpos($img, 'assets/') === 0) return url($img);
    return url($img);
}
