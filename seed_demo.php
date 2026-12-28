<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$t = one("SELECT * FROM tenants WHERE email='demo@solar.com'");
if (!$t) die("Demo tenant missing\n");
$tid = (int)$t['id'];
$pdo = db();
$pdo->exec("TRUNCATE TABLE quote_items");
$pdo->exec("TRUNCATE TABLE quotes");
del('kit_items', 'kit_id IN (SELECT id FROM kits WHERE tenant_id=?)', [$tid]);
del('kits', 'tenant_id=?', [$tid]);
del('products', 'tenant_id=?', [$tid]);
del('categories', 'tenant_id=?', [$tid]);
del('project_photos', 'tenant_id=?', [$tid]);
ensure_tenant_rows($tid);

/* ---------------- profile / settings ---------------- */
update('tenants', ['name' => 'Green Rays Solar', 'owner_name' => 'Rahul Sharma', 'mobile' => '9876543210'], 'id=?', [$tid]);
update('company_profile', [
    'tagline' => 'Powering Homes & Businesses with Clean Energy',
    'phone' => '+91 98765 43210',
    'email' => 'info@greenrayssolar.in',
    'website' => 'www.greenrayssolar.in',
    'head_office' => "Green Rays Solar, 401, Solar Tower, Opp. Iscon Cross Road, S.G. Highway, Ahmedabad, Gujarat - 380015",
    'branch_address' => "Branch Office: 12, Shanti Complex, Ring Road, Surat, Gujarat - 395007\nBranch Office: 8, Kalawad Road, Rajkot, Gujarat - 360005",
    'gstin' => '24ABCDE1234F1Z5',
    'intro_text' => "Green Rays Solar is an MNRE-empanelled solar EPC company delivering turnkey rooftop and ground-mount solar power systems across Gujarat and India. With 850+ installations totalling 12 MW+, we handle design, supply, installation, net-metering and O&M under one roof.\n\nWhat we offer: Rooftop on-grid & hybrid systems, commercial & industrial plants, solar water pumps, street lighting, battery storage and AMC services.\n\nSectors served: Residential societies, villas & bungalows, schools & colleges, hospitals, hotels, textile & manufacturing industries and government buildings.",
], 'tenant_id=?', [$tid]);
update('bank_details', [
    'ac_holder' => 'Green Rays Solar Pvt Ltd', 'bank_name' => 'HDFC Bank', 'ac_no' => '50200012345678',
    'ifsc' => 'HDFC0001234', 'branch' => 'Iscon Cross Road, Ahmedabad',
], 'tenant_id=?', [$tid]);
$milestones = "40% advance with structure dispatch\n40% on structure & panel installation completion\n20% after net-meter installation & commissioning";
$docs = "Latest Electricity Bill (last 3 months)\nPAN Card of Applicant\nAadhaar Card of Applicant\nCancelled Cheque / Bank Passbook\nPassport Size Photo";
$tnc = "1. Prices are exclusive of any additional civil work and are valid for the mentioned validity period.\n2. Central and State subsidy is subject to government approval and direct disbursement to the customer's bank account.\n3. Net-metering charges, if any, are payable extra as per DISCOM tariff.\n4. Payment to be made as per the agreed milestone schedule.\n5. Any change in scope or capacity after signing will be treated as a revision.\n6. Force majeure events (weather, government restrictions) may affect project timelines.";
$scopeV = "Design & engineering of the solar power system\nSupply of modules, inverter, mounting structure, cables, ACDB/DCDB & earthing\nInstallation, testing and commissioning\nLiaison support for DISCOM net-meter application\n5 years workmanship warranty and module/inverter warranty as per datasheet";
$scopeC = "Provide shadow-free rooftop area and safe site access\nArrange 1-phase/3-phase power supply during installation\nTimely payment as per milestones\nSupport for net-metering documentation & DISCOM visits\nBear any civil work or additional wiring beyond scope";
$dos = "Do's:\n• Switch off the main supply before cleaning the panels.\n• Clean panels early morning or late evening with plain water.\n• Keep the inverter area well ventilated and dust-free.\n• Contact us for any abnormal noise or fault indication.\n\nDon'ts:\n• Do not walk or stand on solar panels.\n• Do not use hard water, detergent or abrasive cloth.\n• Do not block airflow around the inverter.\n• Do not attempt electrical repairs on your own.";
$reviews = "\"Installation was completed in just 3 days. Our electricity bill of ₹4,200/month is now only ₹180! Subsidy paperwork was handled by their team.\" — Ramesh Patel, Satellite, Ahmedabad\n\"Very professional team. They installed a 50kW plant at our textile unit. Generation is as promised and payback looks on track.\" — Shreeji Textiles Pvt Ltd, Vatva, Ahmedabad\n\"Great after-sales support. Panel cleaning AMC is worth every rupee. Highly recommended for home solar.\" — Mehur Desai, Gandhinagar";
update('proposal_settings', [
    'prefix' => 'GRS', 'validity_days' => 7, 'gst_mode' => 'composite_8_9', 'gst_rate' => 8.9, 'cgst_split' => 1,
    'milestones' => $milestones, 'req_docs' => $docs, 'tnc' => $tnc, 'scope_vendor' => $scopeV, 'scope_customer' => $scopeC,
    'dos_text' => $dos, 'reviews_text' => $reviews,
    'show_intro' => 1, 'show_tech' => 1, 'show_depr' => 0, 'show_photos' => 1, 'show_reviews' => 1, 'show_dos' => 1, 'show_branch' => 1,
    'show_terms' => 1, 'show_docs' => 1, 'show_sign' => 1, 'onboarding_done' => 1,
    'theme_color' => '#166534', 'theme_accent' => '#eab308', 'font_family' => 'Poppins',
], 'tenant_id=?', [$tid]);
update('subsidy_rules', [
    'central_enabled' => 1, 'central_per_kw' => 78000, 'central_cap' => 78000,
    'state_enabled' => 1, 'state_name' => 'Gujarat', 'state_note' => 'Surya Gujarat Scheme',
    'state_slabs' => json_encode([['up_to_kw' => 3, 'amount' => 18000], ['up_to_kw' => 5, 'amount' => 30000], ['up_to_kw' => 10, 'amount' => 45000]]),
], 'tenant_id=?', [$tid]);
$sub = subsidy_row($tid);
$stateSlabs = $sub['state_slabs'];

/* ---------------- catalog ---------------- */
function seedCat($tid, $name, $unit, $gst, $sort, $prods) {
    $cid = insert('categories', ['tenant_id' => $tid, 'name' => $name, 'default_unit' => $unit, 'default_gst' => $gst, 'sort' => $sort, 'active' => 1]);
    $map = [];
    foreach ($prods as $p) {
        $id = insert('products', ['tenant_id' => $tid, 'category_id' => $cid, 'brand' => $p[0], 'spec' => $p[1], 'unit' => $p[2] ?? $unit, 'base_price' => $p[3], 'gst_pct' => $gst, 'warranty' => $p[4] ?? '', 'active' => 1]);
        $map[$p[0] . '|' . $p[1]] = ['id' => $id, 'cat' => $name, 'brand' => $p[0], 'spec' => $p[1], 'unit' => $p[2] ?? $unit, 'price' => $p[3], 'warranty' => $p[4] ?? ''];
    }
    return $map;
}
$P = [];
$P += seedCat($tid, 'Solar Panel', 'Nos', 0, 1, [
    ['Adani', '540-555W Mono PERC Bifacial', 'Nos', 14500, '12 Yrs Mfg / 30 Yrs Performance'],
    ['Waaree', '550W Bifacial Dual Glass', 'Nos', 14800, '12 Yrs Mfg / 30 Yrs Performance'],
    ['Vikram Solar', '555W Somera N-Type TopCon', 'Nos', 15200, '12 Yrs Mfg / 30 Yrs Performance'],
    ['Renewsys', '545W Deserv TopCon', 'Nos', 14100, '12 Yrs Mfg / 30 Yrs Performance'],
    ['Avaada', '720Wp TopCon', 'Nos', 21500, '30 Yrs Performance'],
]);
$P += seedCat($tid, 'Inverter', 'Nos', 0, 2, [
    ['Growatt', '3kW On-Grid String Inverter', 'Nos', 24500, '5 Yrs Warranty'],
    ['Growatt', '5kW On-Grid String Inverter', 'Nos', 32500, '5 Yrs Warranty'],
    ['Sungrow', 'SG5.0RT 5kW String Inverter', 'Nos', 34500, '5 Yrs Warranty'],
    ['Deye', '5kW Hybrid SUN-5K-SG04LP1', 'Nos', 42500, '5 Yrs Warranty'],
    ['Sungrow', 'SG50CX 50kW String Inverter', 'Nos', 185000, '5 Yrs Warranty'],
    ['VSOLE', '1.2kW Micro Inverter', 'Nos', 9450, '10 Yrs Warranty'],
]);
$P += seedCat($tid, 'Structure', 'kW', 18, 3, [
    ['GI Elevated Structure', 'Residential 3-5kW Hot Dip Galvanized', 'kW', 4500, '10 Yrs Warranty'],
    ['GI Elevated Structure', 'Commercial Hot Dip Galvanized', 'kW', 4000, '10 Yrs Warranty'],
    ['Aluminium', 'Rail Mounting Structure', 'kW', 6200, '10 Yrs Warranty'],
    ['Elevated GI Shed', 'Walkway Shed Structure', 'kW', 5500, '10 Yrs Warranty'],
]);
$P += seedCat($tid, 'ACDB/DCDB', 'Set', 18, 4, [
    ['Standard', 'ACDB-DCDB Set (up to 5kW) IP65', 'Set', 6500, '5 Yrs Warranty'],
    ['Havells', 'ACDB-DCDB Set (up to 10kW)', 'Set', 8500, '5 Yrs Warranty'],
    ['Standard', 'ACDB-DCDB Set (up to 50kW)', 'Set', 22000, '5 Yrs Warranty'],
]);
$P += seedCat($tid, 'Cable/Wiring', 'Meter', 18, 5, [
    ['Polycab', 'DC Solar Cable 4 sqmm', 'Meter', 120, '25 Yrs Warranty'],
    ['Polycab', 'AC Cable 6 sqmm 3 Core', 'Meter', 150, '25 Yrs Warranty'],
    ['Copper', 'Earthing Strip 25x3mm', 'Meter', 180, '25 Yrs Warranty'],
]);
$P += seedCat($tid, 'Earthing', 'Set', 18, 6, [
    ['Standard', 'Copper Bonded Earthing Kit', 'Set', 3500, '10 Yrs Warranty'],
    ['Standard', 'Lightning Arrester Kit', 'Set', 6500, '10 Yrs Warranty'],
]);
$P += seedCat($tid, 'Installation', 'kW', 18, 7, [
    ['Green Rays', 'Installation & Commissioning (Residential)', 'kW', 2500, '5 Yrs Workmanship'],
    ['Green Rays', 'Installation & Commissioning (Commercial)', 'kW', 2000, '5 Yrs Workmanship'],
]);
$P += seedCat($tid, 'Battery', 'Nos', 18, 8, [
    ['Exide', '150Ah 12V Tubular Battery', 'Nos', 18500, '36 Months Warranty'],
    ['Luminous', '165Ah 12V Tall Tubular Battery', 'Nos', 19500, '36 Months Warranty'],
    ['Standard', 'LiFePO4 51.2V 100Ah (5kWh)', 'Nos', 38000, '5 Yrs Warranty'],
]);
$P += seedCat($tid, 'EV Charger', 'Nos', 18, 9, [
    ['Exicom', '7.4kW AC Type-2 EV Charger', 'Nos', 29000, '2 Yrs Warranty'],
    ['Delta', '11kW AC Type-2 EV Charger', 'Nos', 42000, '3 Yrs Warranty'],
]);
$P += seedCat($tid, 'Solar Cleaning', 'Nos', 18, 10, [
    ['Green Rays', 'Solar Panel Cleaning (per visit)', 'Nos', 40, ''],
    ['Green Rays', 'Quarterly Cleaning AMC (per panel/year)', 'Nos', 160, '1 Yr Service'],
    ['Green Rays', 'Monthly Cleaning AMC (per panel/year)', 'Nos', 480, '1 Yr Service'],
]);
$P += seedCat($tid, 'Solar Water Pump', 'Set', 0, 11, [
    ['CRI', '3HP Solar Submersible Pump Set', 'Set', 125000, '5 Yrs Warranty'],
    ['CRI', '5HP Solar Submersible Pump Set', 'Set', 185000, '5 Yrs Warranty'],
]);
$P += seedCat($tid, 'Street Light', 'Nos', 18, 12, [
    ['Wipro', '40W All-in-One Solar Street Light', 'Nos', 6800, '3 Yrs Warranty'],
    ['Wipro', '60W All-in-One Solar Street Light', 'Nos', 9500, '3 Yrs Warranty'],
]);

/* ---------------- kits ---------------- */
function seedKit($tid, $name, $rows) {
    $kid = insert('kits', ['tenant_id' => $tid, 'name' => $name, 'active' => 1]);
    foreach ($rows as $r) {
        insert('kit_items', ['kit_id' => $kid, 'product_id' => null, 'description' => $r[0], 'spec' => $r[1], 'qty' => $r[2], 'unit' => $r[3], 'rate' => $r[4], 'warranty' => $r[5]]);
    }
    return $kid;
}
seedKit($tid, '3 kW Residential Kit', [
    ['Solar Panel', 'Adani 540-555W Mono PERC Bifacial', 6, 'Nos', 14500, '12 Yrs Mfg / 30 Yrs Performance'],
    ['Inverter', 'Growatt 3kW On-Grid String Inverter', 1, 'Nos', 24500, '5 Yrs Warranty'],
    ['Structure', 'GI Elevated Structure (Residential 3-5kW)', 3, 'kW', 4500, '10 Yrs Warranty'],
    ['ACDB/DCDB', 'ACDB-DCDB Set (up to 5kW) IP65', 1, 'Set', 6500, '5 Yrs Warranty'],
    ['Cable/Wiring', 'Polycab DC Solar Cable 4 sqmm', 60, 'Meter', 120, '25 Yrs Warranty'],
    ['Earthing', 'Copper Bonded Earthing Kit', 1, 'Set', 3500, '10 Yrs Warranty'],
    ['Installation', 'Installation & Commissioning (Residential)', 3, 'kW', 2500, '5 Yrs Workmanship'],
]);
seedKit($tid, '5 kW Residential Kit', [
    ['Solar Panel', 'Waaree 550W Bifacial Dual Glass', 9, 'Nos', 14800, '12 Yrs Mfg / 30 Yrs Performance'],
    ['Inverter', 'Sungrow SG5.0RT 5kW String Inverter', 1, 'Nos', 34500, '5 Yrs Warranty'],
    ['Structure', 'GI Elevated Structure (Residential 3-5kW)', 5, 'kW', 4500, '10 Yrs Warranty'],
    ['ACDB/DCDB', 'Havells ACDB-DCDB Set (up to 10kW)', 1, 'Set', 8500, '5 Yrs Warranty'],
    ['Cable/Wiring', 'Polycab DC Solar Cable 4 sqmm', 100, 'Meter', 120, '25 Yrs Warranty'],
    ['Earthing', 'Copper Bonded Earthing Kit', 1, 'Set', 3500, '10 Yrs Warranty'],
    ['Earthing', 'Lightning Arrester Kit', 1, 'Set', 6500, '10 Yrs Warranty'],
    ['Installation', 'Installation & Commissioning (Residential)', 5, 'kW', 2500, '5 Yrs Workmanship'],
]);
seedKit($tid, '50 kW Commercial Kit', [
    ['Solar Panel', 'Waaree 550W Bifacial Dual Glass', 91, 'Nos', 14800, '12 Yrs Mfg / 30 Yrs Performance'],
    ['Inverter', 'Sungrow SG50CX 50kW String Inverter', 1, 'Nos', 185000, '5 Yrs Warranty'],
    ['Structure', 'GI Elevated Structure (Commercial Hot Dip Galvanized)', 50, 'kW', 4000, '10 Yrs Warranty'],
    ['ACDB/DCDB', 'ACDB-DCDB Set (up to 50kW)', 1, 'Set', 22000, '5 Yrs Warranty'],
    ['Cable/Wiring', 'Polycab DC Solar Cable 4 sqmm', 800, 'Meter', 120, '25 Yrs Warranty'],
    ['Cable/Wiring', 'Polycab AC Cable 6 sqmm 3 Core', 120, 'Meter', 150, '25 Yrs Warranty'],
    ['Earthing', 'Copper Bonded Earthing Kit', 2, 'Set', 3500, '10 Yrs Warranty'],
    ['Earthing', 'Lightning Arrester Kit', 2, 'Set', 6500, '10 Yrs Warranty'],
    ['Installation', 'Installation & Commissioning (Commercial)', 50, 'kW', 2000, '5 Yrs Workmanship'],
]);

/* ---------------- quotes ---------------- */
function seedQuote($tid, $data, $items, $sub) {
    $base = 0;
    foreach ($items as &$it) {
        $it['amount'] = round($it['qty'] * $it['rate']);
        $base += $it['amount'];
    }
    unset($it);
    $calc = calc_quote([
        'base' => $base,
        'gst_mode' => $data['gst_mode'] ?? 'composite_8_9', 'gst_rate' => $data['gst_rate'] ?? 8.9,
        'meter_mode' => $data['meter_mode'] ?? 'included', 'meter_charge' => $data['meter_charge'] ?? 0,
        'discount' => $data['discount'] ?? 0, 'kw' => $data['system_kw'] ?? 0,
        'central_enabled' => $data['central_enabled'] ?? 0, 'central_amt' => null,
        'central_per_kw' => $sub['central_per_kw'], 'central_cap' => $sub['central_cap'],
        'state_enabled' => $data['state_enabled'] ?? 0, 'state_amt' => null, 'state_slabs' => $sub['state_slabs'],
    ]);
    $st = settings_row($tid);
    $row = array_merge([
        'tenant_id' => $tid, 'mode' => 'residential', 'version' => 1, 'parent_id' => 0,
        'customer_name' => '', 'mobile' => '', 'city_site' => '', 'bill_ref' => '',
        'system_kw' => 0, 'panel_count' => 0, 'cleaning_freq' => '', 'cleaning_rate' => 0, 'avg_bill' => 0, 'annual_saving' => 0,
        'status' => 'draft', 'followup_date' => null, 'internal_note' => '',
        'quote_date' => date('Y-m-d'), 'validity_days' => 7,
        'cgst_split' => 1, 'meter_mode' => $calc['meter_mode'], 'meter_charge' => $data['meter_charge'] ?? 0, 'discount' => $calc['discount'],
        'central_enabled' => $data['central_enabled'] ?? 0, 'state_enabled' => $data['state_enabled'] ?? 0,
        'chk_intro' => 1, 'chk_tech' => 1, 'chk_depr' => 0, 'chk_photos' => 1, 'chk_reviews' => 1, 'chk_dos' => 1,
        'chk_branch' => 1, 'chk_terms' => 1, 'chk_docs' => 1, 'chk_sign' => 1, 'chk_central' => 1, 'chk_state' => 1,
        'photo_ids' => 'res-1,res-2,res-3,res-4,res-5,res-6',
        'offer_no' => next_offer_no($tid, $st['prefix'] ?? 'SQ'),
        'share_token' => bin2hex(random_bytes(16)), 'created_by' => 0,
        'created_at' => now(), 'updated_at' => now(),
    ], $data);
    $row['gst_mode'] = $calc['gst_mode'];
    $row['gst_rate'] = $calc['gst_rate'];
    $row['central_amt'] = $calc['central'];
    $row['state_amt'] = $calc['state'];
    $row['base_cost'] = $calc['base'];
    $row['gst_amt'] = $calc['gst'];
    $row['other_amt'] = $calc['other'];
    $row['grand_total'] = $calc['grand'];
    $row['net_cost'] = $calc['net'];
    $qid = insert('quotes', $row);
    foreach ($items as $i => $it) {
        insert('quote_items', [
            'quote_id' => $qid, 'sr' => $i + 1, 'description' => $it['description'], 'spec' => $it['spec'] ?? '',
            'qty' => $it['qty'], 'unit' => $it['unit'] ?? 'Nos', 'brand' => $it['brand'] ?? '', 'warranty' => $it['warranty'] ?? '',
            'rate' => $it['rate'], 'amount' => $it['amount'],
        ]);
    }
    echo $qid . ' ' . $row['offer_no'] . ' -> base ' . $calc['base'] . ' gst ' . $calc['gst'] . ' grand ' . $calc['grand'] . ' net ' . $calc['net'] . "\n";
    return $qid;
}

// 1. Residential 3kW - sent (v1)
$q1 = seedQuote($tid, [
    'mode' => 'residential', 'customer_name' => 'Ramesh Patel', 'mobile' => '9876500011',
    'city_site' => 'Bungalow 12, Satellite, Ahmedabad', 'bill_ref' => 'GVCL-884512',
    'system_kw' => 3, 'panel_count' => 6, 'status' => 'sent', 'quote_date' => '2026-11-10', 'validity_days' => 7,
    'central_enabled' => 1, 'state_enabled' => 1, 'meter_mode' => 'extra', 'meter_charge' => 5000,
    'internal_note' => 'Customer wants installation before Diwali.',
], [
    ['description' => 'Solar Panel', 'spec' => '540-555W Mono PERC Bifacial', 'qty' => 6, 'unit' => 'Nos', 'brand' => 'Adani', 'warranty' => '12 Yrs Mfg / 30 Yrs Performance', 'rate' => 14500],
    ['description' => 'Inverter', 'spec' => '3kW On-Grid String Inverter', 'qty' => 1, 'unit' => 'Nos', 'brand' => 'Growatt', 'warranty' => '5 Yrs Warranty', 'rate' => 24500],
    ['description' => 'Structure', 'spec' => 'Residential 3-5kW Hot Dip Galvanized', 'qty' => 3, 'unit' => 'kW', 'brand' => 'GI Elevated Structure', 'warranty' => '10 Yrs Warranty', 'rate' => 4500],
    ['description' => 'ACDB/DCDB', 'spec' => 'ACDB-DCDB Set (up to 5kW) IP65', 'qty' => 1, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '5 Yrs Warranty', 'rate' => 6500],
    ['description' => 'Cable/Wiring', 'spec' => 'DC Solar Cable 4 sqmm', 'qty' => 60, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 120],
    ['description' => 'Earthing', 'spec' => 'Copper Bonded Earthing Kit', 'qty' => 1, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '10 Yrs Warranty', 'rate' => 3500],
    ['description' => 'Installation', 'spec' => 'Installation & Commissioning (Residential)', 'qty' => 3, 'unit' => 'kW', 'brand' => 'Green Rays', 'warranty' => '5 Yrs Workmanship', 'rate' => 2500],
], $sub);

// 2. Same customer revised 4kW - won (v2)
$q2 = seedQuote($tid, [
    'mode' => 'residential', 'customer_name' => 'Ramesh Patel', 'mobile' => '9876500011',
    'city_site' => 'Bungalow 12, Satellite, Ahmedabad', 'bill_ref' => 'GVCL-884512',
    'system_kw' => 4, 'panel_count' => 8, 'status' => 'won', 'version' => 2, 'parent_id' => $q1,
    'quote_date' => '2026-11-14', 'validity_days' => 7,
    'central_enabled' => 1, 'state_enabled' => 1, 'meter_mode' => 'included',
    'internal_note' => 'Upgraded from 3kW to 4kW. Advance received.',
], [
    ['description' => 'Solar Panel', 'spec' => '540-555W Mono PERC Bifacial', 'qty' => 8, 'unit' => 'Nos', 'brand' => 'Adani', 'warranty' => '12 Yrs Mfg / 30 Yrs Performance', 'rate' => 14500],
    ['description' => 'Inverter', 'spec' => '5kW On-Grid String Inverter', 'qty' => 1, 'unit' => 'Nos', 'brand' => 'Growatt', 'warranty' => '5 Yrs Warranty', 'rate' => 32500],
    ['description' => 'Structure', 'spec' => 'Residential 3-5kW Hot Dip Galvanized', 'qty' => 4, 'unit' => 'kW', 'brand' => 'GI Elevated Structure', 'warranty' => '10 Yrs Warranty', 'rate' => 4500],
    ['description' => 'ACDB/DCDB', 'spec' => 'ACDB-DCDB Set (up to 5kW) IP65', 'qty' => 1, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '5 Yrs Warranty', 'rate' => 6500],
    ['description' => 'Cable/Wiring', 'spec' => 'DC Solar Cable 4 sqmm', 'qty' => 80, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 120],
    ['description' => 'Cable/Wiring', 'spec' => 'AC Cable 6 sqmm 3 Core', 'qty' => 20, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 150],
    ['description' => 'Earthing', 'spec' => 'Copper Bonded Earthing Kit', 'qty' => 1, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '10 Yrs Warranty', 'rate' => 3500],
    ['description' => 'Installation', 'spec' => 'Installation & Commissioning (Residential)', 'qty' => 4, 'unit' => 'kW', 'brand' => 'Green Rays', 'warranty' => '5 Yrs Workmanship', 'rate' => 2500],
], $sub);

// 3. Residential 5kW hybrid + battery - followup
$q3 = seedQuote($tid, [
    'mode' => 'residential', 'customer_name' => 'Priya Shah', 'mobile' => '9825000033',
    'city_site' => 'Villa 7, Vesu, Surat', 'bill_ref' => 'DGVCL-773901',
    'system_kw' => 5, 'panel_count' => 9, 'status' => 'followup', 'followup_date' => '2026-12-30', 'quote_date' => '2026-11-20', 'validity_days' => 10,
    'central_enabled' => 0, 'state_enabled' => 0, 'meter_mode' => 'included',
    'internal_note' => 'Wants battery backup for night load. Comparing with another vendor.',
], [
    ['description' => 'Solar Panel', 'spec' => '550W Bifacial Dual Glass', 'qty' => 9, 'unit' => 'Nos', 'brand' => 'Waaree', 'warranty' => '12 Yrs Mfg / 30 Yrs Performance', 'rate' => 14800],
    ['description' => 'Inverter', 'spec' => '5kW Hybrid SUN-5K-SG04LP1', 'qty' => 1, 'unit' => 'Nos', 'brand' => 'Deye', 'warranty' => '5 Yrs Warranty', 'rate' => 42500],
    ['description' => 'Structure', 'spec' => 'Rail Mounting Structure', 'qty' => 5, 'unit' => 'kW', 'brand' => 'Aluminium', 'warranty' => '10 Yrs Warranty', 'rate' => 6200],
    ['description' => 'ACDB/DCDB', 'spec' => 'ACDB-DCDB Set (up to 10kW)', 'qty' => 1, 'unit' => 'Set', 'brand' => 'Havells', 'warranty' => '5 Yrs Warranty', 'rate' => 8500],
    ['description' => 'Cable/Wiring', 'spec' => 'DC Solar Cable 4 sqmm', 'qty' => 100, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 120],
    ['description' => 'Cable/Wiring', 'spec' => 'AC Cable 6 sqmm 3 Core', 'qty' => 25, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 150],
    ['description' => 'Earthing', 'spec' => 'Copper Bonded Earthing Kit', 'qty' => 1, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '10 Yrs Warranty', 'rate' => 3500],
    ['description' => 'Earthing', 'spec' => 'Lightning Arrester Kit', 'qty' => 1, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '10 Yrs Warranty', 'rate' => 6500],
    ['description' => 'Battery', 'spec' => 'LiFePO4 51.2V 100Ah (5kWh)', 'qty' => 2, 'unit' => 'Nos', 'brand' => 'Standard', 'warranty' => '5 Yrs Warranty', 'rate' => 38000],
    ['description' => 'Installation', 'spec' => 'Installation & Commissioning (Residential)', 'qty' => 5, 'unit' => 'kW', 'brand' => 'Green Rays', 'warranty' => '5 Yrs Workmanship', 'rate' => 2500],
], $sub);

// 4. Cleaning & AMC - sent
$q4 = seedQuote($tid, [
    'mode' => 'cleaning', 'customer_name' => 'Mehul Desai', 'mobile' => '9727000044',
    'city_site' => 'Row House 4, Sector 11, Gandhinagar', 'system_kw' => 0, 'panel_count' => 24,
    'cleaning_freq' => 'Quarterly', 'cleaning_rate' => 160, 'status' => 'sent', 'quote_date' => '2026-12-02', 'validity_days' => 7,
    'gst_mode' => 'flat_18', 'gst_rate' => 18, 'central_enabled' => 0, 'state_enabled' => 0, 'meter_mode' => 'included',
    'internal_note' => 'Existing 10kW system installed by us in 2023.',
    'photo_ids' => 'd1,d2,d3,d4,d5,d6', 'chk_reviews' => 0, 'chk_dos' => 1,
], [
    ['description' => 'Solar Panel Cleaning AMC (Quarterly)', 'spec' => '24 Panels × 4 visits/year', 'qty' => 24, 'unit' => 'Nos', 'brand' => 'Green Rays', 'warranty' => '1 Yr Service', 'rate' => 160],
], $sub);

// 5. Commercial 50kW factory - sent
$q5 = seedQuote($tid, [
    'mode' => 'commercial', 'customer_name' => 'Shreeji Textiles Pvt Ltd', 'mobile' => '9898000055',
    'city_site' => 'Plot 42, GIDC Vatva, Ahmedabad', 'bill_ref' => 'TORRENT-HT-55021',
    'system_kw' => 50, 'panel_count' => 91, 'status' => 'sent', 'quote_date' => '2026-12-08', 'validity_days' => 15,
    'avg_bill' => 185000, 'annual_saving' => 620000, 'central_enabled' => 0, 'state_enabled' => 0,
    'meter_mode' => 'extra', 'meter_charge' => 25000, 'chk_depr' => 1,
    'internal_note' => 'Director meeting scheduled for final approval.',
    'photo_ids' => 'com-1,com-2,com-3,ind-1,ind-2,ind-3',
], [
    ['description' => 'Solar Panel', 'spec' => '550W Bifacial Dual Glass', 'qty' => 91, 'unit' => 'Nos', 'brand' => 'Waaree', 'warranty' => '12 Yrs Mfg / 30 Yrs Performance', 'rate' => 14800],
    ['description' => 'Inverter', 'spec' => 'SG50CX 50kW String Inverter', 'qty' => 1, 'unit' => 'Nos', 'brand' => 'Sungrow', 'warranty' => '5 Yrs Warranty', 'rate' => 185000],
    ['description' => 'Structure', 'spec' => 'Commercial Hot Dip Galvanized', 'qty' => 50, 'unit' => 'kW', 'brand' => 'GI Elevated Structure', 'warranty' => '10 Yrs Warranty', 'rate' => 4000],
    ['description' => 'ACDB/DCDB', 'spec' => 'ACDB-DCDB Set (up to 50kW)', 'qty' => 1, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '5 Yrs Warranty', 'rate' => 22000],
    ['description' => 'Cable/Wiring', 'spec' => 'DC Solar Cable 4 sqmm', 'qty' => 800, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 120],
    ['description' => 'Cable/Wiring', 'spec' => 'AC Cable 6 sqmm 3 Core', 'qty' => 120, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 150],
    ['description' => 'Earthing', 'spec' => 'Copper Bonded Earthing Kit', 'qty' => 2, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '10 Yrs Warranty', 'rate' => 3500],
    ['description' => 'Earthing', 'spec' => 'Lightning Arrester Kit', 'qty' => 2, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '10 Yrs Warranty', 'rate' => 6500],
    ['description' => 'Installation', 'spec' => 'Installation & Commissioning (Commercial)', 'qty' => 50, 'unit' => 'kW', 'brand' => 'Green Rays', 'warranty' => '5 Yrs Workmanship', 'rate' => 2000],
], $sub);

// 6. Industrial 100kW PEB plant - won
$q6 = seedQuote($tid, [
    'mode' => 'commercial', 'customer_name' => 'Kalp Engineering Works', 'mobile' => '9909000066',
    'city_site' => 'PEB Manufacturing Plant, Changodar, Ahmedabad', 'bill_ref' => 'UGVCL-HT-90112',
    'system_kw' => 100.2, 'panel_count' => 182, 'status' => 'won', 'quote_date' => '2026-12-12', 'validity_days' => 15,
    'avg_bill' => 420000, 'annual_saving' => 1350000, 'central_enabled' => 0, 'state_enabled' => 0,
    'meter_mode' => 'extra', 'meter_charge' => 40000, 'discount' => 50000, 'chk_depr' => 1,
    'internal_note' => 'PO received. Work order to be issued after 20% advance.',
    'photo_ids' => 'ind-1,ind-2,ind-3,ind-4,ind-5,ind-6',
], [
    ['description' => 'Solar Panel', 'spec' => '550W Bifacial Dual Glass', 'qty' => 182, 'unit' => 'Nos', 'brand' => 'Waaree', 'warranty' => '12 Yrs Mfg / 30 Yrs Performance', 'rate' => 14800],
    ['description' => 'Inverter', 'spec' => 'SG50CX 50kW String Inverter', 'qty' => 2, 'unit' => 'Nos', 'brand' => 'Sungrow', 'warranty' => '5 Yrs Warranty', 'rate' => 185000],
    ['description' => 'Structure', 'spec' => 'Commercial Hot Dip Galvanized', 'qty' => 100.2, 'unit' => 'kW', 'brand' => 'GI Elevated Structure', 'warranty' => '10 Yrs Warranty', 'rate' => 4000],
    ['description' => 'ACDB/DCDB', 'spec' => 'ACDB-DCDB Set (up to 50kW)', 'qty' => 2, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '5 Yrs Warranty', 'rate' => 22000],
    ['description' => 'Cable/Wiring', 'spec' => 'DC Solar Cable 4 sqmm', 'qty' => 1500, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 120],
    ['description' => 'Cable/Wiring', 'spec' => 'AC Cable 6 sqmm 3 Core', 'qty' => 250, 'unit' => 'Meter', 'brand' => 'Polycab', 'warranty' => '25 Yrs Warranty', 'rate' => 150],
    ['description' => 'Earthing', 'spec' => 'Copper Bonded Earthing Kit', 'qty' => 4, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '10 Yrs Warranty', 'rate' => 3500],
    ['description' => 'Earthing', 'spec' => 'Lightning Arrester Kit', 'qty' => 3, 'unit' => 'Set', 'brand' => 'Standard', 'warranty' => '10 Yrs Warranty', 'rate' => 6500],
    ['description' => 'Installation', 'spec' => 'Installation & Commissioning (Commercial)', 'qty' => 100.2, 'unit' => 'kW', 'brand' => 'Green Rays', 'warranty' => '5 Yrs Workmanship', 'rate' => 2000],
], $sub);

// 7. Custom dealer order (pump + street lights) - draft
$q7 = seedQuote($tid, [
    'mode' => 'custom', 'customer_name' => 'Rajesh Bhai (Saurashtra Agro Agencies)', 'mobile' => '9824000077',
    'city_site' => 'Kalawad Road, Rajkot', 'system_kw' => 0, 'status' => 'draft', 'quote_date' => '2026-12-18', 'validity_days' => 7,
    'gst_mode' => 'flat_12', 'gst_rate' => 12, 'central_enabled' => 0, 'state_enabled' => 0, 'meter_mode' => 'included',
    'internal_note' => 'Dealer price list - pump + street light combo for village project.',
    'photo_ids' => 'd1,d2,d3,d4,d5,d6', 'chk_reviews' => 0,
], [
    ['description' => 'Solar Water Pump', 'spec' => '5HP Solar Submersible Pump Set', 'qty' => 1, 'unit' => 'Set', 'brand' => 'CRI', 'warranty' => '5 Yrs Warranty', 'rate' => 185000],
    ['description' => 'Street Light', 'spec' => '40W All-in-One Solar Street Light', 'qty' => 10, 'unit' => 'Nos', 'brand' => 'Wipro', 'warranty' => '3 Yrs Warranty', 'rate' => 6800],
], $sub);

echo "Seed complete for tenant #$tid\n";
