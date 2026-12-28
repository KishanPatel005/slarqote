<?php
require_once __DIR__ . '/config.php';
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    $sql = file_get_contents(__DIR__ . '/sql/schema.sql');
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
        if ($stmt !== '') $pdo->exec($stmt);
    }
    $hash = password_hash('Admin@123', PASSWORD_DEFAULT);
    if (!$pdo->query("SELECT id FROM users WHERE email='super@cwc.com'")->fetch()) {
        $st = $pdo->prepare("INSERT INTO users (tenant_id,name,email,mobile,password_hash,role,status,created_at) VALUES (NULL,?,?,?,?,?,1,NOW())");
        $st->execute(['Super Admin', 'super@cwc.com', '9999999999', $hash, 'super']);
        echo "Super admin: super@cwc.com / Admin@123<br>";
    }
    // default solar images
    $dir = __DIR__ . '/assets/img/defaults';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $labels = ['Rooftop Installation', 'Solar Panels', 'On-Grid System', 'Solar Inverter', 'Completed Project', 'Solar Plant'];
    $skies = [['#0ea5e9', '#fef3c7'], ['#f97316', '#fde68a'], ['#1d4ed8', '#bae6fd'], ['#059669', '#d1fae5'], ['#0284c7', '#e0f2fe'], ['#7c3aed', '#ede9fe']];
    for ($i = 1; $i <= 6; $i++) {
        $file = $dir . '/solar-' . $i . '.svg';
        if (file_exists($file)) continue;
        [$c1, $c2] = $skies[$i - 1];
        $label = $labels[$i - 1];
        $panels = '';
        for ($r = 0; $r < 2; $r++) {
            for ($c = 0; $c < 4; $c++) {
                $x = 60 + $c * 105; $y = 130 + $r * 85;
                $panels .= '<rect x="' . $x . '" y="' . $y . '" width="95" height="75" rx="6" fill="url(#pg)" stroke="#0f172a" stroke-width="3"/>';
                $panels .= '<line x1="' . ($x + 47) . '" y1="' . $y . '" x2="' . ($x + 47) . '" y2="' . ($y + 75) . '" stroke="#1e3a8a" stroke-width="2"/>';
                $panels .= '<line x1="' . $x . '" y1="' . ($y + 37) . '" x2="' . ($x + 95) . '" y2="' . ($y + 37) . '" stroke="#1e3a8a" stroke-width="2"/>';
            }
        }
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 500 380" width="500" height="380">'
            . '<defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient>'
            . '<linearGradient id="pg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2563eb"/><stop offset="1" stop-color="#0b1e5b"/></linearGradient></defs>'
            . '<rect width="500" height="380" fill="url(#sky)"/>'
            . '<circle cx="420" cy="70" r="36" fill="#fbbf24"/><circle cx="420" cy="70" r="48" fill="#fbbf24" opacity="0.35"/>'
            . '<rect x="0" y="300" width="500" height="80" fill="#e5e7eb"/><rect x="0" y="300" width="500" height="10" fill="#9ca3af"/>'
            . $panels
            . '<text x="250" y="358" font-family="Arial" font-size="20" font-weight="bold" fill="#374151" text-anchor="middle">' . $label . '</text>'
            . '</svg>';
        file_put_contents($file, $svg);
    }
    // demo tenant
    if (!$pdo->query("SELECT id FROM users WHERE email='demo@solar.com'")->fetch()) {
        $pdo->prepare("INSERT INTO tenants (name,owner_name,email,mobile,account_type,trial_expiry,quote_limit,status,created_at) VALUES (?,?,?,?, 'active', NULL, 0, 'active', NOW())")
            ->execute(['Green Rays Solar', 'Rahul Sharma', 'demo@solar.com', '9876543210']);
        $t = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO users (tenant_id,name,email,mobile,password_hash,role,status,created_at) VALUES (?,?,?,?,?,'admin',1,NOW())")
            ->execute([$t, 'Rahul Sharma', 'demo@solar.com', '9876543210', $hash]);
        $pdo->prepare("INSERT INTO company_profile (tenant_id,logo,tagline,phone,email,website,head_office,branch_address,gstin,signature_img,intro_text) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$t, '', 'Powering Homes with Clean Energy', '9876543210', 'demo@solar.com', 'www.greenrayssolar.in', "Green Rays Solar, 401, Solar Tower, Ring Road, Ahmedabad, Gujarat - 380015", "Branch: 12, Main Market, Surat, Gujarat - 395007", '24ABCDE1234F1Z5', '', "Green Rays Solar is a leading EPC company delivering rooftop and ground-mount solar solutions across India. We handle design, supply, installation, net-metering and O&M under one roof."]);
        $pdo->prepare("INSERT INTO bank_details (tenant_id,ac_holder,bank_name,ac_no,ifsc,branch,upi_qr) VALUES (?,?,?,?,?,?,?)")
            ->execute([$t, 'Green Rays Solar Pvt Ltd', 'HDFC Bank', '50200012345678', 'HDFC0001234', 'Ahmedabad Main', '']);
        $pdo->prepare("INSERT INTO proposal_settings (tenant_id,prefix,validity_days,gst_mode,gst_rate,cgst_split,milestones,req_docs,tnc,scope_vendor,scope_customer,dos_text,reviews_text) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([
                $t, 'GRS', 7, 'composite_8_9', 8.9, 1,
                "40% advance with structure dispatch\n40% on structure completion\n20% after meter installation",
                "Electricity Bill\nPAN Card\nAadhaar Card\nBank Details (cancelled cheque)\nPassport Size Photo",
                "1. Prices are valid for the mentioned validity period.\n2. Subsidy is subject to government approval and disbursement.\n3. Net-metering charges, if any, are payable extra.\n4. Any civil work or extra wiring is chargeable separately.\n5. Payment as per agreed milestones.",
                "Supply & installation of solar panels, inverter, mounting structure, ACDB/DCDB, cables, earthing and lightning arrester.\nTesting, commissioning and net-meter application support.",
                "Provide shadow-free rooftop area and safe access.\nArrangement of power supply for installation.\nTimely payment as per milestones.\nAssist in net-metering documentation.",
                "Do's: Switch off main supply before cleaning panels. Clean panels early morning. Keep inverter area ventilated.\nDon'ts: Do not walk on panels. Do not use hard water or abrasive cloth. Do not block inverter airflow.",
                "\"Excellent installation and support. My electricity bill reduced to zero!\" - Mehul Patel, Ahmedabad\n\"Very professional team, subsidy paperwork handled smoothly.\" - Neha Shah, Surat"
            ]);
        $pdo->prepare("INSERT INTO subsidy_rules (tenant_id,central_enabled,central_per_kw,central_cap,state_enabled,state_name,state_slabs,state_note) VALUES (?,1,78000,78000,1,?,?,?)")
            ->execute([$t, 'Gujarat', json_encode([['up_to_kw' => 3, 'amount' => 18000], ['up_to_kw' => 5, 'amount' => 30000], ['up_to_kw' => 10, 'amount' => 45000]]), 'Surya Gujarat Scheme']);
        // categories + products
        $cats = [
            ['Solar Panel', 'Nos', 0, [['Adani', '540-555W Mono PERC', 14500, '12 Yrs Mfg / 30 Yrs Performance'], ['Waaree', '550W Bifacial', 15500, '12 Yrs Mfg / 30 Yrs Performance'], ['Avaada', '720Wp TopCon', 21000, '30 Yrs Performance']]],
            ['Inverter', 'Nos', 0, [['PV Blink', '5kW String Inverter', 28000, '8/10 Yrs Warranty'], ['VSOLE', '1.2kW Micro Inverter', 9450, '10 Yrs Warranty']]],
            ['Structure', 'kW', 18, [['GI Mounting Structure', 'Hot Dip Galvanized', 4500, '10 Yrs Warranty']]],
            ['ACDB/DCDB', 'Set', 18, [['ACDB-DCDB Set', 'IP65 with SPD & MCB', 6500, '5 Yrs Warranty']]],
            ['Cable/Wiring', 'Meter', 18, [['DC/AC Cable', 'Polycab Solar 4sqmm', 120, '25 Yrs Warranty']]],
            ['Earthing', 'Set', 18, [['Earthing Kit', 'Copper Bonded 3 Nos', 3500, '10 Yrs Warranty']]],
            ['Installation', 'Lot', 18, [['Installation & Commissioning', 'Complete execution', 8000, '']]],
        ];
        foreach ($cats as $ci => $c) {
            $pdo->prepare("INSERT INTO categories (tenant_id,name,default_unit,default_gst,sort,active) VALUES (?,?,?,?,?,1)")
                ->execute([$t, $c[0], $c[1], $c[2], $ci]);
            $cid = (int)$pdo->lastInsertId();
            foreach ($c[3] as $p) {
                $pdo->prepare("INSERT INTO products (tenant_id,category_id,brand,spec,unit,base_price,gst_pct,warranty,active) VALUES (?,?,?,?,?,?,?,?,1)")
                    ->execute([$t, $cid, $p[0], $p[1], $c[1], $p[2], $c[2], $p[3]]);
            }
        }
        // kit 3kw
        $pdo->prepare("INSERT INTO kits (tenant_id,name,active) VALUES (?,?,1)")->execute([$t, '3 kW Residential Kit']);
        $kid = (int)$pdo->lastInsertId();
        $kitRows = [
            ['Solar Panel', 6, 'Adani', '540-555W Mono PERC', 14500, '12 Yrs Mfg / 30 Yrs Performance'],
            ['Inverter', 1, 'PV Blink', '5kW String Inverter', 28000, '8/10 Yrs Warranty'],
            ['Structure', 3, 'GI Mounting Structure', 'Hot Dip Galvanized', 4500, '10 Yrs Warranty'],
            ['ACDB/DCDB', 1, 'ACDB-DCDB Set', 'IP65 with SPD & MCB', 6500, '5 Yrs Warranty'],
            ['Earthing', 1, 'Earthing Kit', 'Copper Bonded 3 Nos', 3500, '10 Yrs Warranty'],
            ['Installation', 1, 'Installation & Commissioning', 'Complete execution', 8000, ''],
        ];
        foreach ($kitRows as $k) {
            $pdo->prepare("INSERT INTO kit_items (kit_id,product_id,description,spec,qty,unit,rate,warranty) VALUES (?,NULL,?,?,?,?,?,?)")
                ->execute([$kid, $k[0], $k[3], $k[1], 'Nos', $k[4], $k[5]]);
        }
        echo "Demo: demo@solar.com / Admin@123<br>";
    }
    echo "Setup complete.";
} catch (Throwable $e) {
    die('Setup error: ' . $e->getMessage());
}
