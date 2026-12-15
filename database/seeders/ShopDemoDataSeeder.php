<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\ShopStore;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ShopDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $store = app(ShopStore::class);
        $state = $store->defaultState();

        $owner = User::where('role', User::ROLE_OWNER)->first();
        $cashier = User::where('role', User::ROLE_CASHIER)->first();
        $staff = User::where('role', User::ROLE_STAFF)->first();
        $invUser = User::where('role', User::ROLE_INVENTORY)->first();

        $ownerName = $owner?->name ?? 'Maria Riza Canal';
        $cashierName = $cashier?->name ?? 'Ana Santos';
        $staffName = $staff?->name ?? 'Mark Villanueva';
        $staffId = $staff?->id ?? 3;
        $invName = $invUser?->name ?? 'Carlo Mendoza';

        // 1. Suppliers (2 Davao City suppliers)
        $suppliers = [
            [
                'id' => $store->nextCode($state, 'supplier', 'SUP-', 3),
                'name' => 'Bolton Paper & Print Supply',
                'contact_person' => 'Engr. Roberto Lim',
                'phone' => '0917-412-8831',
                'address' => 'Bolton St., Brgy. 3-A, Davao City',
                'materials' => 'Bond Paper (A4/Short/Long), C2S Glossy, Calling Card Board, Vellum, Photo Paper',
            ],
            [
                'id' => $store->nextCode($state, 'supplier', 'SUP-', 3),
                'name' => 'Davao Wide-Format & Ink Trading',
                'contact_person' => 'Maricel Tan-Uy',
                'phone' => '0928-645-1904',
                'address' => 'R. Magsaysay Ave., Poblacion, Davao City',
                'materials' => 'Tarpaulin Flex 10oz/13oz, Vinyl Sticker Roll, Eco-Solvent Ink, Epson 003 Ink',
            ],
        ];
        $state['suppliers'] = array_reverse($suppliers);

        // 2. Inventory Materials (realistic Davao PHP prices & stock levels, including 2 low-stock items)
        $rawInventory = [
            ['A4 Bond Paper (80gsm)', 'Paper', 'sheets', 2400, 500, 0.55],
            ['Long / Legal Bond Paper (80gsm)', 'Paper', 'sheets', 1600, 400, 0.65],
            ['Short / Letter Bond Paper (80gsm)', 'Paper', 'sheets', 1200, 350, 0.50],
            ['A4 Glossy Photo Paper (230gsm)', 'Paper', 'sheets', 360, 100, 4.50],
            ['C2S Glossy Paper 150gsm', 'Paper', 'sheets', 580, 150, 3.50],
            ['300gsm Matte Calling Card Board', 'Paper', 'packs', 26, 8, 95.00],
            ['Vellum Invitation Board (220gsm)', 'Paper', 'sheets', 240, 80, 5.00],
            ['Tarpaulin Flex Banner 10oz', 'Large Format', 'sq.ft', 540, 120, 14.00],
            ['Tarpaulin Flex Banner 13oz Heavy', 'Large Format', 'sq.ft', 85, 100, 19.00], // Low Stock
            ['Glossy Vinyl Sticker Roll', 'Large Format', 'sq.ft', 220, 60, 22.00],
            ['Eco-Solvent Ink — Cyan (1L)', 'Ink', 'bottles', 6, 2, 780.00],
            ['Eco-Solvent Ink — Magenta (1L)', 'Ink', 'bottles', 5, 2, 780.00],
            ['Eco-Solvent Ink — Yellow (1L)', 'Ink', 'bottles', 2, 3, 780.00], // Low Stock
            ['Eco-Solvent Ink — Black (1L)', 'Ink', 'bottles', 7, 2, 750.00],
            ['Epson 003 Pigment Ink (65ml)', 'Ink', 'bottles', 12, 4, 295.00],
        ];

        $invByName = [];
        foreach ($rawInventory as [$name, $cat, $unit, $stock, $min, $cost]) {
            $id = $store->nextCode($state, 'material', 'MAT-', 3);
            $item = [
                'id' => $id,
                'name' => $name,
                'category' => $cat,
                'unit' => $unit,
                'current_stock' => (float) $stock,
                'min_stock' => (float) $min,
                'unit_cost' => (float) $cost,
                'status' => ShopStore::stockStatus((float) $stock, (float) $min),
            ];
            array_unshift($state['inventory'], $item);
            $invByName[$name] = $item;
        }

        // 3. Service Catalog (realistic Davao PHP B&W + Colored rates)
        $rawServices = [
            ['Document Printing', 'Digital', 'page', 3.00, 8.00],
            ['Tarpaulin Printing (10oz)', 'Large Format', 'sq.ft', 25.00, 35.00],
            ['Tarpaulin Printing (13oz Heavy)', 'Large Format', 'sq.ft', 35.00, 45.00],
            ['Calling Cards (100 pcs/box)', 'Offset', 'box', 180.00, 280.00],
            ['Flyers / Leaflets (A5)', 'Digital', 'pcs', 4.00, 7.50],
            ['Event Invitations (5x7)', 'Digital', 'pcs', 18.00, 32.00],
            ['Tri-Fold Brochures (A4)', 'Digital', 'pcs', 12.00, 22.00],
            ['Vinyl Sticker Printing', 'Large Format', 'sq.ft', 45.00, 65.00],
            ['Photo Printing (4R / A4)', 'Digital', 'pcs', 15.00, 25.00],
            ['Custom Receipts / Invoices (50s)', 'Offset', 'pad', 120.00, 165.00],
        ];

        $svcByName = [];
        foreach ($rawServices as [$name, $cat, $unit, $bw, $colored]) {
            $id = $store->nextCode($state, 'service', 'SVC-', 3);
            $svc = [
                'id' => $id,
                'name' => $name,
                'category' => $cat,
                'unit' => $unit,
                'base_price' => (float) $bw,
                'colored_price' => (float) $colored,
                'is_active' => true,
            ];
            array_unshift($state['services'], $svc);
            $svcByName[$name] = $svc;
        }

        // 4. Finishing & Rush Add-ons
        $rawAddons = [
            ['Metal Eyelets (4 corners)', 25.00, 'flat'],
            ['Cold Lamination (Matte/Glossy)', 15.00, 'per_unit'],
            ['Ring / Coil Binding', 45.00, 'flat'],
            ['Same-Day Rush Processing', 100.00, 'flat'],
        ];
        $addonByName = [];
        foreach ($rawAddons as [$name, $price, $ctype]) {
            $id = $store->nextCode($state, 'addon', 'ADD-', 3);
            $ad = [
                'id' => $id,
                'name' => $name,
                'price' => (float) $price,
                'charge_type' => $ctype,
                'is_active' => true,
            ];
            array_unshift($state['addons'], $ad);
            $addonByName[$name] = $ad;
        }

        // 5. Realistic Davao Customers (18 recurring clients + anonymous walk-ins)
        $rawCustomers = [
            ['Jessa Mae Bautista', 'Facebook', '0917-842-1190', 'jessamae.bautista@gmail.com', 'Jessa Mae B.', 'Matina Crossing, Davao City'],
            ['Engr. Ramon Villanueva', 'Phone', '0918-503-4421', 'ramon.villanueva@gmail.com', '', 'Buhangin, Davao City'],
            ['Kuya Jun Lechon House', 'Facebook', '0927-619-8032', 'kuyajunlechon.dvo@gmail.com', 'Kuya Jun Lechon Davao', 'Toril, Davao City'],
            ['UM CCE Student Council', 'Email', '0939-221-7745', 'cce.council@umindanao.edu.ph', 'UM CCE Council', 'Matina Campus, Davao City'],
            ['Tricia Ann Ocampo', 'Walk-in', '0915-774-3310', 'tricia.ocampo@gmail.com', '', 'Obrero, Davao City'],
            ['Barangay 3-A Council', 'Walk-in', '0917-305-6612', '', '', 'Bolton St., Davao City'],
            ['Rodel & Sons Auto Parts', 'Phone', '0920-884-1290', 'rodelsons.auto@gmail.com', '', 'Agdao, Davao City'],
            ['Shiela Mae Dizon', 'Facebook', '0966-412-5508', 'shielamae.dizon@gmail.com', 'Shiela Dizon', 'Lanang, Davao City'],
            ['San Pedro Parish Youth', 'Facebook', '0919-731-2084', 'sppy.davao@gmail.com', 'San Pedro Youth Ministry', 'San Pedro St., Davao City'],
            ['Kape Dabaw Coffee Co.', 'Email', '0917-908-3411', 'hello@kapedabaw.ph', 'Kape Dabaw', 'Torres St., Davao City'],
            ['Mang Ernesto Dela Torre', 'Walk-in', '0909-541-8823', '', '', 'Bankerohan, Davao City'],
            ['Kristine Joy Alcantara', 'Facebook', '0977-231-9044', 'kristine.alcantara@gmail.com', 'Tin Alcantara', 'Ecoland, Davao City'],
            ['Davao Dental Care Clinic', 'Email', '0917-622-4109', 'davaodentalcare@gmail.com', '', 'Bajada, Davao City'],
            ['Mark Anthony Soriano', 'Walk-in', '0956-813-2201', 'mark.soriano@gmail.com', '', 'Maa, Davao City'],
            ['Lola Nena Bakeshop', 'Phone', '0922-409-7150', '', '', 'Claveria St., Davao City'],
            ['Graceful Events Davao', 'Facebook', '0917-534-9981', 'gracefulevents.dvo@gmail.com', 'Graceful Events DVO', 'Catalunan Grande, Davao City'],
            ['Ateneo Debate Society', 'Email', '0945-118-6230', 'addu.debate@gmail.com', '', 'Jacinto St., Davao City'],
            ['Paolo Miguel Reyes', 'Walk-in', '0995-340-7718', 'paolo.reyes@gmail.com', '', 'Bangkal, Davao City'],
        ];

        $customers = [];
        foreach ($rawCustomers as $idx => [$name, $ch, $phone, $email, $fb, $addr]) {
            $id = $store->nextCode($state, 'customer', 'CUST-', 4);
            $c = [
                'id' => $id,
                'name' => $name,
                'channel' => $ch,
                'phone' => $phone,
                'email' => $email,
                'facebook_name' => $fb,
                'address' => $addr,
                'notes' => $name === 'Mang Ernesto Dela Torre' ? 'Keypad phone (Call/SMS updates)' : '',
                'created_by' => $cashierName,
                'created_at' => Carbon::today()->subDays(28 - ($idx % 18))->format('M d, Y'),
            ];
            array_unshift($state['customers'], $c);
            $customers[] = $c;
        }

        // 6. 50 Realistic Transactions spread over the last 28 days (including Today, This Week, This Month)
        $orderTemplates = [
            // [daysAgo, custIdx (null=walk-in), svcName, color, size, qty, matName, matQty, addonName, file, src, payMethod, payRatio, jobStatus, discountCard]
            [27, 0, 'Tarpaulin Printing (10oz)', 'colored', '3x5 ft', 15, 'Tarpaulin Flex Banner 10oz', 15, 'Metal Eyelets (4 corners)', 'baby_lucas_1stbday_3x5.pdf', 'Facebook Messenger', 'GCash', 1.0, 'Completed', false],
            [26, 2, 'Flyers / Leaflets (A5)', 'colored', 'A5', 100, 'C2S Glossy Paper 150gsm', 50, null, 'lechon_promo_flyer.png', 'Facebook Messenger', 'Cash', 1.0, 'Completed', true],
            [25, 3, 'Document Printing', 'bw', 'A4', 65, 'A4 Bond Paper (80gsm)', 65, 'Ring / Coil Binding', 'CCE_Assembly_Minutes.pdf', 'Email', 'Maya', 1.0, 'Completed', false],
            [24, 1, 'Custom Receipts / Invoices (50s)', 'bw', 'Short / Letter (8.5x11)', 6, null, 0, null, 'Villanueva_JobOrder_Form.pdf', 'Email', 'MariBank', 1.0, 'Completed', false],
            [23, null, 'Document Printing', 'colored', 'A4', 6, null, 0, null, 'lab_report_bio101.docx', 'Bluetooth', 'Cash', 1.0, 'Completed', false],
            [22, 6, 'Calling Cards (100 pcs/box)', 'colored', '3.5x2 in (Calling Card)', 3, '300gsm Matte Calling Card Board', 3, null, 'rodel_autoparts_card.ai', 'Email', 'GCash', 1.0, 'Completed', true],
            [21, 8, 'Tarpaulin Printing (10oz)', 'colored', '4x8 ft', 32, 'Tarpaulin Flex Banner 10oz', 32, 'Metal Eyelets (4 corners)', 'youth_camp_banner_4x8.jpg', 'Facebook Messenger', 'Cash', 1.0, 'Completed', true],
            [20, 9, 'Vinyl Sticker Printing', 'colored', '2x3 ft', 6, 'Glossy Vinyl Sticker Roll', 6, null, 'kapedabaw_cup_logo.png', 'Email', 'GoTyme', 1.0, 'Completed', false],
            [19, 10, 'Document Printing', 'bw', 'Long / Legal (8.5x13)', 14, null, 0, null, 'brgy_clearance_docs.pdf', 'USB / Flash Drive', 'Cash', 1.0, 'Completed', false],
            [18, 12, 'Tri-Fold Brochures (A4)', 'colored', 'A4', 50, 'C2S Glossy Paper 150gsm', 50, null, 'dental_services_trifold.pdf', 'Email', 'GCash', 1.0, 'Completed', false],
            [17, 15, 'Event Invitations (5x7)', 'colored', '5x7 in (Invitation)', 40, 'Vellum Invitation Board (220gsm)', 20, null, ' debut_invite_sofia.pdf', 'Facebook Messenger', 'Maya', 1.0, 'Completed', true],
            [16, 4, 'Photo Printing (4R / A4)', 'colored', 'A4', 12, 'A4 Glossy Photo Paper (230gsm)', 12, 'Cold Lamination (Matte/Glossy)', 'grad_portraits_final.jpg', 'USB / Flash Drive', 'Cash', 1.0, 'Completed', false],
            [15, 5, 'Tarpaulin Printing (13oz Heavy)', 'colored', '4x8 ft', 32, 'Tarpaulin Flex Banner 13oz Heavy', 32, 'Metal Eyelets (4 corners)', 'brgy3a_fiesta_stage.pdf', 'USB / Flash Drive', 'Cash', 1.0, 'Completed', false],
            [14, 11, 'Calling Cards (100 pcs/box)', 'colored', '3.5x2 in (Calling Card)', 2, '300gsm Matte Calling Card Board', 2, null, 'tin_realty_card.png', 'Facebook Messenger', 'GCash', 1.0, 'Completed', false],
            [13, null, 'Document Printing', 'colored', 'A4', 4, null, 0, null, 'resume_2026_updated.pdf', 'Bluetooth', 'Cash', 1.0, 'Completed', false],
            [12, 14, 'Vinyl Sticker Printing', 'colored', '3x4 ft', 12, 'Glossy Vinyl Sticker Roll', 12, null, 'lola_nena_box_seal.png', 'Facebook Messenger', 'Cash', 1.0, 'Completed', true],
            [11, 7, 'Event Invitations (5x7)', 'colored', '5x7 in (Invitation)', 30, 'Vellum Invitation Board (220gsm)', 15, null, 'christening_card_v2.pdf', 'Facebook Messenger', 'GoTyme', 1.0, 'Completed', false],
            [10, 16, 'Document Printing', 'bw', 'A4', 90, 'A4 Bond Paper (80gsm)', 90, 'Ring / Coil Binding', 'debate_casebook_final.pdf', 'Email', 'GCash', 1.0, 'Completed', false],
            [9, 13, 'Tarpaulin Printing (10oz)', 'colored', '2x3 ft', 6, 'Tarpaulin Flex Banner 10oz', 6, 'Metal Eyelets (4 corners)', 'for_rent_signage.jpg', 'Bluetooth', 'Cash', 1.0, 'Completed', false],
            [9, 2, 'Tarpaulin Printing (10oz)', 'colored', '3x6 ft', 18, 'Tarpaulin Flex Banner 10oz', 18, 'Same-Day Rush Processing', 'lechon_menu_board_3x6.pdf', 'Facebook Messenger', 'GCash', 1.0, 'Voided', false], // Voided 1
            [8, 17, 'Flyers / Leaflets (A5)', 'colored', 'A5', 80, 'C2S Glossy Paper 150gsm', 40, null, 'gym_opening_flyer.png', 'Email', 'Maya', 1.0, 'Completed', false],
            [8, null, 'Document Printing', 'bw', 'Short / Letter (8.5x11)', 18, null, 0, null, 'accounting_worksheet.pdf', 'USB / Flash Drive', 'Cash', 1.0, 'Completed', false],
            [7, 1, 'Tri-Fold Brochures (A4)', 'colored', 'A4', 40, 'C2S Glossy Paper 150gsm', 40, null, 'civil_works_profile.pdf', 'Email', 'MariBank', 1.0, 'Completed', true],
            [7, 9, 'Calling Cards (100 pcs/box)', 'colored', '3.5x2 in (Calling Card)', 4, '300gsm Matte Calling Card Board', 4, null, 'kapedabaw_loyalty_card.pdf', 'Email', 'GCash', 1.0, 'Completed', false],
            [6, 0, 'Photo Printing (4R / A4)', 'colored', 'A4', 8, 'A4 Glossy Photo Paper (230gsm)', 8, null, 'family_reunion_pics.zip', 'Facebook Messenger', 'Cash', 1.0, 'Completed', false],
            [6, 6, 'Custom Receipts / Invoices (50s)', 'bw', 'Short / Letter (8.5x11)', 10, null, 0, null, 'rodel_delivery_receipt.pdf', 'Email', 'GCash', 1.0, 'Completed', true],
            [5, 3, 'Tarpaulin Printing (10oz)', 'colored', '4x6 ft', 24, 'Tarpaulin Flex Banner 10oz', 24, 'Metal Eyelets (4 corners)', 'it_week_backdrop_4x6.png', 'Email', 'Maya', 1.0, 'Completed', false],
            [5, 11, 'Flyers / Leaflets (A5)', 'colored', 'A5', 150, 'C2S Glossy Paper 150gsm', 75, null, 'condo_preselling_a5.pdf', 'Facebook Messenger', 'GoTyme', 1.0, 'Completed', false],
            [5, null, 'Document Printing', 'colored', 'A4', 10, null, 0, null, 'infographic_poster.pdf', 'Bluetooth', 'Cash', 1.0, 'Completed', false],
            [4, 15, 'Event Invitations (5x7)', 'colored', '5x7 in (Invitation)', 50, 'Vellum Invitation Board (220gsm)', 25, 'Same-Day Rush Processing', 'wedding_suite_marco_bea.pdf', 'Facebook Messenger', 'GCash', 1.0, 'Completed', true],
            [4, 12, 'Calling Cards (100 pcs/box)', 'colored', '3.5x2 in (Calling Card)', 2, '300gsm Matte Calling Card Board', 2, null, 'dr_santos_appt_card.pdf', 'Email', 'MariBank', 1.0, 'Completed', false],
            [4, 14, 'Tarpaulin Printing (10oz)', 'colored', '2x4 ft', 8, 'Tarpaulin Flex Banner 10oz', 8, 'Metal Eyelets (4 corners)', 'bakeshop_christmas_promo.jpg', 'Facebook Messenger', 'Cash', 1.0, 'Voided', false], // Voided 2
            [3, 8, 'Flyers / Leaflets (A5)', 'bw', 'A5', 200, 'A4 Bond Paper (80gsm)', 100, null, 'novena_schedule_a5.pdf', 'Facebook Messenger', 'Cash', 1.0, 'Completed', false],
            [3, 4, 'Document Printing', 'colored', 'A4', 35, 'A4 Bond Paper (80gsm)', 35, 'Ring / Coil Binding', 'capstone_manuscript_ch1_3.pdf', 'Email', 'GCash', 1.0, 'Completed', false],
            [3, 17, 'Vinyl Sticker Printing', 'colored', '2x4 ft', 8, 'Glossy Vinyl Sticker Roll', 8, null, 'milk_tea_labels_diecut.png', 'Facebook Messenger', 'Maya', 1.0, 'Completed', false],
            [2, 5, 'Document Printing', 'bw', 'Long / Legal (8.5x13)', 120, 'Long / Legal Bond Paper (80gsm)', 120, null, 'brgy_budget_report_2026.pdf', 'USB / Flash Drive', 'Cash', 1.0, 'Completed', false],
            [2, 7, 'Photo Printing (4R / A4)', 'colored', 'A4', 15, 'A4 Glossy Photo Paper (230gsm)', 15, 'Cold Lamination (Matte/Glossy)', 'kids_art_certificates.pdf', 'Facebook Messenger', 'GCash', 1.0, 'Completed', false],
            [2, 13, 'Calling Cards (100 pcs/box)', 'bw', '3.5x2 in (Calling Card)', 2, '300gsm Matte Calling Card Board', 2, null, 'soriano_repair_card.png', 'Bluetooth', 'Cash', 1.0, 'Completed', false],
            [2, null, 'Document Printing', 'colored', 'A4', 3, null, 0, null, 'pds_csc_form.pdf', 'USB / Flash Drive', 'Cash', 1.0, 'Completed', false],
            [1, 2, 'Tarpaulin Printing (13oz Heavy)', 'colored', '3x8 ft', 24, 'Tarpaulin Flex Banner 13oz Heavy', 24, 'Metal Eyelets (4 corners)', 'lechon_storefront_3x8.pdf', 'Facebook Messenger', 'GCash', 1.0, 'Completed', true],
            [1, 9, 'Tri-Fold Brochures (A4)', 'colored', 'A4', 60, 'C2S Glossy Paper 150gsm', 60, null, 'coffee_catering_menu.pdf', 'Email', 'GoTyme', 1.0, 'Completed', false],
            [1, 16, 'Event Invitations (5x7)', 'colored', '5x7 in (Invitation)', 25, 'Vellum Invitation Board (220gsm)', 13, null, 'awards_night_invite.pdf', 'Email', 'Maya', 1.0, 'Completed', false],
            [1, 10, 'Custom Receipts / Invoices (50s)', 'bw', 'Short / Letter (8.5x11)', 4, null, 0, null, 'delatorre_order_pad.jpg', 'USB / Flash Drive', 'Cash', 0.5, 'Ready for Pickup', false],
            // TODAY'S ORDERS (7 realistic orders for live demo: Completed, Ready for Pickup, In Production, Pending, Voided!)
            [0, null, 'Document Printing', 'colored', 'A4', 2, null, 0, null, 'student_assignment_2pg.pdf', 'Bluetooth', 'Cash', 1.0, 'Completed', false],
            [0, 0, 'Tarpaulin Printing (10oz)', 'colored', '3x5 ft', 15, 'Tarpaulin Flex Banner 10oz', 15, 'Metal Eyelets (4 corners)', 'xmas_party_tarp_3x5.pdf', 'Facebook Messenger', 'GCash', 1.0, 'Completed', true],
            [0, 11, 'Calling Cards (100 pcs/box)', 'colored', '3.5x2 in (Calling Card)', 2, '300gsm Matte Calling Card Board', 2, 'Same-Day Rush Processing', 'alcantara_broker_card.pdf', 'Facebook Messenger', 'Maya', 1.0, 'Ready for Pickup', false],
            [0, 3, 'Document Printing', 'colored', 'A4', 42, 'A4 Bond Paper (80gsm)', 42, 'Ring / Coil Binding', 'IT12L_Final_Paper_Grp12.pdf', 'Email', 'Cash', 0.5, 'In Production', false],
            [0, 15, 'Vinyl Sticker Printing', 'colored', '3x4 ft', 12, 'Glossy Vinyl Sticker Roll', 12, null, 'wedding_souvenir_stickers.png', 'Facebook Messenger', 'GoTyme', 0.5, 'Pending', false],
            [0, 12, 'Flyers / Leaflets (A5)', 'colored', 'A5', 100, 'C2S Glossy Paper 150gsm', 50, null, 'dental_holiday_promo.pdf', 'Email', 'Cash', 0.0, 'Pending', false],
            [0, 14, 'Photo Printing (4R / A4)', 'colored', 'A4', 10, 'A4 Glossy Photo Paper (230gsm)', 10, null, 'cake_menu_prints_old.jpg', 'Facebook Messenger', 'Cash', 0.0, 'Voided', false], // Voided 3
        ];

        $refCounter = 74120;
        foreach ($orderTemplates as $tIdx => $row) {
            [$daysAgo, $custIdx, $svcName, $colorMode, $size, $qty, $matName, $matQty, $addonName, $fileName, $fileSrc, $payMethod, $payRatio, $jobStatus, $useCard] = $row;

            $dateCarbon = Carbon::today()->subDays($daysAgo)->setTime(9 + ($tIdx % 8), ($tIdx * 13) % 60);
            $dateStr = $dateCarbon->toDateString();
            $dateLabel = $dateCarbon->format('M d, Y · g:i A');

            $cust = $custIdx !== null ? $customers[$custIdx] : null;
            $svc = $svcByName[$svcName];
            $mat = $matName ? $invByName[$matName] : null;
            $addon = $addonName ? $addonByName[$addonName] : null;

            $colorLabel = $colorMode === 'colored' ? 'Colored' : 'Black & White';
            $unitPrice = $colorMode === 'colored' ? $svc['colored_price'] : $svc['base_price'];
            $svcSub = round($qty * $unitPrice, 2);
            $matUnitCost = $mat ? $mat['unit_cost'] : 0.0;
            $matCost = $mat ? round($matQty * $matUnitCost, 2) : 0.0;
            $addonCost = 0.0;
            if ($addon) {
                $addonCost = $addon['charge_type'] === 'per_unit'
                    ? round($addon['price'] * $qty, 2)
                    : round($addon['price'], 2);
            }

            $subtotal = round($svcSub + $matCost + $addonCost, 2);
            $discAmt = $useCard ? round($subtotal * 0.10, 2) : 0.0;
            $total = max(0, round($subtotal - $discAmt, 2));
            $paid = $jobStatus === 'Voided' ? 0.0 : round($total * $payRatio, 2);

            $orderId = $store->nextCode($state, 'order', 'HIP-', 4);
            $displayCust = $cust ? $cust['name'] : "Walk-in #{$orderId}";
            $sizeDisplay = $size . ' · ' . $colorLabel . ($mat ? ' · ' . $mat['name'] : '') . ($addon ? ' · +' . $addon['name'] : '');

            $isClaimed = in_array($jobStatus, ['In Production', 'Ready for Pickup', 'Completed'], true);
            $isDone = $jobStatus === 'Completed';

            $lineItem = [
                'service_id' => $svc['id'],
                'service_name' => $svc['name'],
                'color_mode' => $colorMode,
                'color_label' => $colorLabel,
                'size_specs' => $sizeDisplay,
                'quantity' => (float) $qty,
                'unit_price' => $unitPrice,
                'service_subtotal' => $svcSub,
                'material_id' => $mat ? $mat['id'] : null,
                'material_name' => $mat ? $mat['name'] : null,
                'material_qty' => (float) $matQty,
                'material_unit_cost' => $matUnitCost,
                'material_cost' => $matCost,
                'addon_id' => $addon ? $addon['id'] : null,
                'addon_name' => $addon ? $addon['name'] : null,
                'addon_cost' => $addonCost,
                'line_total' => $subtotal,
                'design_notes' => $addon ? $addon['name'] : '',
                'file_name' => trim($fileName),
                'file_source' => $fileSrc,
            ];

            $order = [
                'id' => $orderId,
                'customer_id' => $cust ? $cust['id'] : null,
                'customer_name' => $displayCust,
                'customer_phone' => $cust ? $cust['phone'] : '',
                'customer_email' => $cust ? $cust['email'] : '',
                'keypad_phone' => $cust && $cust['name'] === 'Mang Ernesto Dela Torre',
                'channel' => $cust ? $cust['channel'] : 'Walk-in',
                'service_id' => $svc['id'],
                'service_name' => $svc['name'],
                'color_mode' => $colorMode,
                'color_label' => $colorLabel,
                'material_name' => $mat ? $mat['name'] : null,
                'material_qty' => (float) $matQty,
                'material_cost' => $matCost,
                'addon_cost' => $addonCost,
                'size_specs' => $sizeDisplay,
                'quantity' => (float) $qty,
                'unit_price' => $unitPrice,
                'service_subtotal' => $svcSub,
                'subtotal' => $subtotal,
                'discount_type' => $useCard ? 'discount_card' : 'none',
                'discount_percent' => $useCard ? 10 : 0,
                'discount_amount' => $discAmt,
                'requested_discount' => 0.0,
                'discount_status' => $useCard ? 'approved' : 'none',
                'total_amount' => $total,
                'amount_paid' => $paid,
                'payment_status' => $jobStatus === 'Voided' ? 'Voided' : ShopStore::paymentStatus($total, $paid),
                'job_status' => $jobStatus,
                'design_notes' => $addon ? $addon['name'] : '',
                'file_name' => trim($fileName),
                'file_source' => $fileSrc,
                'pickup_date' => $dateCarbon->copy()->addDay()->toDateString(),
                'void_requested' => false,
                'notified_at' => $jobStatus === 'Ready for Pickup' ? $dateCarbon->copy()->addHours(2)->format('M d · g:i A') : null,
                'assigned_staff_id' => $isClaimed ? $staffId : null,
                'assigned_staff_name' => $isClaimed ? $staffName : null,
                'claimed_at' => $isClaimed ? $dateCarbon->copy()->addMinutes(20)->format('M d · g:i A') : null,
                'completed_by_id' => $isDone ? $staffId : null,
                'completed_by_name' => $isDone ? $staffName : null,
                'completed_at' => $isDone ? $dateCarbon->copy()->addHours(3)->format('M d, Y · g:i A') : null,
                'completed_date' => $isDone ? $dateStr : null,
                'created_by' => $cashierName,
                'created_at' => $dateLabel,
                'created_date' => $dateStr,
                'items' => [$lineItem],
            ];

            array_unshift($state['orders'], $order);

            if ($paid > 0) {
                $rcpId = $store->nextCode($state, 'payment', 'RCP-', 4);
                $refPrefix = match ($payMethod) {
                    'GCash' => 'GC-',
                    'Maya' => 'MY-',
                    'MariBank' => 'MB-',
                    'GoTyme' => 'GT-',
                    default => '',
                };
                $refNo = $refPrefix ? $refPrefix . (++$refCounter) : '';

                array_unshift($state['payments'], [
                    'id' => $rcpId,
                    'order_id' => $orderId,
                    'customer_name' => $displayCust,
                    'item_summary' => $svc['name'] . ' (' . $size . ' × ' . $qty . ')',
                    'method' => $payMethod,
                    'amount' => $paid,
                    'order_total' => $total,
                    'balance_after' => max(0, round($total - $paid, 2)),
                    'reference_number' => $refNo,
                    'recorded_by' => $cashierName,
                    'paid_at' => $dateLabel,
                    'paid_date' => $dateStr,
                ]);
            }
        }

        // 7. Realistic Inventory Transactions (recent usage + restock + ink bottle deduction)
        $txSamples = [
            ['A4 Bond Paper (80gsm)', 'Restock', '+2000 sheets', 'Auto-Restock (PO-0001)', $ownerName, 10],
            ['Eco-Solvent Ink — Yellow (1L)', 'Usage', '-1 bottles', 'Large-format printer refill', $invName, 4],
            ['Tarpaulin Flex Banner 10oz', 'Usage', '-45 sq.ft', 'Weekly tarpaulin batch', $invName, 3],
            ['C2S Glossy Paper 150gsm', 'Usage', '-120 sheets', 'Brochure & flyer runs', $invName, 1],
            ['Tarpaulin Flex Banner 10oz', 'Usage', '-15 sq.ft', 'Order #HIP-0045', $cashierName, 0],
        ];
        foreach ($txSamples as [$itemName, $type, $qtyTxt, $ref, $by, $daysAgo]) {
            $txId = $store->nextCode($state, 'transaction', 'TXN-', 4);
            array_unshift($state['inventory_transactions'], [
                'id' => $txId,
                'material_id' => $invByName[$itemName]['id'] ?? null,
                'date' => Carbon::today()->subDays($daysAgo)->format('M d, Y · 2:15 PM'),
                'item' => $itemName,
                'type' => $type,
                'qty' => $qtyTxt,
                'ref' => $ref,
                'by' => $by,
            ]);
        }

        // 8. Re-Supply Purchase Orders (1 Completed auto-restocked + 1 Pending for Owner approval)
        $po1Id = $store->nextCode($state, 'po', 'PO-', 4);
        $po2Id = $store->nextCode($state, 'po', 'PO-', 4);
        $state['purchase_orders'] = [
            [
                'id' => $po2Id,
                'supplier_id' => $suppliers[1]['id'],
                'supplier_name' => $suppliers[1]['name'],
                'material_id' => $invByName['Eco-Solvent Ink — Yellow (1L)']['id'],
                'material_name' => 'Eco-Solvent Ink — Yellow (1L)',
                'material_unit' => 'bottles',
                'quantity' => 5.0,
                'items_summary' => 'Eco-Solvent Ink — Yellow (1L) (5 bottles)',
                'notes' => 'Running low on Yellow eco-solvent ink for tarpaulin printer',
                'total_cost' => 3900.0,
                'status' => 'Pending',
                'requested_by' => $invName,
                'created_at' => Carbon::today()->format('M d, Y · 9:10 AM'),
                'completed_at' => null,
                'received_at' => null,
                'auto_restocked' => false,
            ],
            [
                'id' => $po1Id,
                'supplier_id' => $suppliers[0]['id'],
                'supplier_name' => $suppliers[0]['name'],
                'material_id' => $invByName['A4 Bond Paper (80gsm)']['id'],
                'material_name' => 'A4 Bond Paper (80gsm)',
                'material_unit' => 'sheets',
                'quantity' => 2000.0,
                'items_summary' => 'A4 Bond Paper (80gsm) (2000 sheets)',
                'notes' => '4 reams regular restock from Bolton Paper',
                'total_cost' => 1100.0,
                'status' => 'Completed',
                'requested_by' => $invName,
                'created_at' => Carbon::today()->subDays(11)->format('M d, Y · 10:30 AM'),
                'completed_at' => Carbon::today()->subDays(10)->format('M d, Y · 2:15 PM'),
                'received_at' => null,
                'auto_restocked' => true,
            ],
        ];

        // 9. 1 Pending Stock Adjustment (for Owner approval demo)
        $adjId = $store->nextCode($state, 'adjustment', 'ADJ-', 4);
        $state['stock_adjustments'] = [[
            'id' => $adjId,
            'material_id' => $invByName['A4 Glossy Photo Paper (230gsm)']['id'],
            'material_name' => 'A4 Glossy Photo Paper (230gsm)',
            'unit' => 'sheets',
            'delta' => -10.0,
            'reason' => 'Damaged corner sheets from storage rack',
            'requested_by' => $invName,
            'status' => 'Pending',
            'created_at' => Carbon::yesterday()->format('M d, Y · 4:40 PM'),
        ]];

        // 10. 3 End-of-Day Cash Balancing Submissions (last 3 days)
        foreach ([3, 2, 1] as $dAgo) {
            $dStr = Carbon::today()->subDays($dAgo)->toDateString();
            $dayPays = array_filter($state['payments'], fn ($p) => ($p['paid_date'] ?? '') === $dStr);
            $expCash = round(array_sum(array_map(fn ($p) => $p['method'] === 'Cash' ? (float) $p['amount'] : 0, $dayPays)), 2);
            $ewallet = round(array_sum(array_map(fn ($p) => $p['method'] !== 'Cash' ? (float) $p['amount'] : 0, $dayPays)), 2);
            $clsId = $store->nextCode($state, 'closing', 'CLS-', 4);
            array_unshift($state['cash_closings'], [
                'id' => $clsId,
                'user_id' => $cashier?->id,
                'closing_date' => $dStr,
                'submitted_by' => $cashierName,
                'expected_cash' => $expCash,
                'actual_cash' => $expCash,
                'variance' => 0.0,
                'status' => 'Balanced',
                'ewallet_total' => $ewallet,
                'grand_total' => round($expCash + $ewallet, 2),
                'remarks' => 'All e-wallet reference numbers matched',
                'submitted_at' => Carbon::today()->subDays($dAgo)->format('M d, Y · 6:05 PM'),
            ]);
        }

        // 11. Realistic Audit Logs
        $logs = [
            [$invName, 'Inventory', 'Requested Re-Supply', "{$po2Id} · Eco-Solvent Ink — Yellow (1L) (5 bottles)"],
            [$cashierName, 'Cashier / Manager', 'Created Print Order', 'HIP-0049 (Davao Dental Care Clinic)'],
            [$staffName, 'Staff', 'Claimed Print Task', 'HIP-0047 · UM CCE Student Council'],
            [$cashierName, 'Cashier / Manager', 'Voided Order', 'HIP-0050 · Lola Nena Bakeshop (Stock returned)'],
            [$cashierName, 'Cashier / Manager', 'Submitted Cash Balancing', 'CLS-0003 · Balanced'],
            [$ownerName, 'Admin / Owner', 'Re-Supply Completed', "{$po1Id} · A4 Bond Paper (80gsm) Auto-Restocked"],
        ];
        foreach (array_reverse($logs) as [$u, $r, $act, $tgt]) {
            $store->logAudit($state, $u, $r, $act, $tgt);
        }

        $store->reset();
        $store->write($state, true);
    }
}
