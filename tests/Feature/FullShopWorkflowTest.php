<?php

namespace Tests\Feature;

use App\Mail\OrderReadyMail;
use App\Services\ShopStore;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FullShopWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        app(ShopStore::class)->reset();
    }

    protected function tearDown(): void
    {
        app(ShopStore::class)->reset();
        parent::tearDown();
    }

    public function test_fresh_system_starts_with_zero_pre_data(): void
    {
        $this->post('/login', [
            'email' => 'owner@holyinfantpress.com',
            'password' => 'owner123',
        ]);

        $this->get('/dashboard')->assertStatus(200)->assertSee('Gross Revenue')->assertSee('Sales by Order Channel (BI)');
        $this->get('/customers')->assertStatus(200)->assertSee('No customers yet.')->assertDontSee('Add Customer');
        $this->get('/inventory')->assertStatus(200)->assertSee('No materials in inventory yet.')->assertDontSee('Add Material');
        $this->get('/suppliers')->assertStatus(200)->assertSee('No suppliers registered yet.');
        $this->get('/reports')->assertStatus(200)->assertSee('₱0.00');
        $this->get('/settings')->assertStatus(200)->assertSee('No services configured yet.');
    }

    public function test_full_end_to_end_shop_workflow_across_all_four_roles(): void
    {
        // 1. OWNER configures Service Price List & Supplier
        $this->post('/login', ['email' => 'owner@holyinfantpress.com', 'password' => 'owner123']);

        $this->post('/settings/services', [
            'name' => 'Tarpaulin 10oz',
            'category' => 'Large Format',
            'unit' => 'sq.ft',
            'base_price' => 40,
            'colored_price' => 60,
        ])->assertRedirect();

        $this->post('/suppliers', [
            'name' => 'Davao Paper Supply',
            'contact_person' => 'Roberto Lim',
            'phone' => '0917-111-2222',
            'address' => 'Bolton St., Davao City',
            'materials' => 'Bond Paper',
        ])->assertRedirect();

        $this->post('/logout');

        // 2. INVENTORY adds material, logs usage, requests adjustment & PO
        $this->post('/login', ['email' => 'inventory@holyinfantpress.com', 'password' => 'inventory123']);

        $this->post('/inventory/materials', [
            'name' => 'A4 Bond Paper',
            'category' => 'Paper',
            'unit' => 'reams',
            'current_stock' => 25,
            'min_stock' => 10,
            'unit_cost' => 210,
        ])->assertRedirect();

        $this->post('/inventory/usage', [
            'material_id' => 'MAT-001',
            'quantity' => 5,
            'remarks' => 'Test print',
        ])->assertRedirect();

        $this->post('/inventory/adjust', [
            'material_id' => 'MAT-001',
            'delta' => -2,
            'reason' => 'Water damage',
        ])->assertRedirect();

        $this->post('/purchase-orders', [
            'supplier_id' => 'SUP-001',
            'material_id' => 'MAT-001',
            'quantity' => 20,
            'total_cost' => 4200,
        ])->assertRedirect();

        $this->post('/logout');

        // 3. CASHIER adds customer, creates order with partial GCash payment & discount request, then pays balance
        $this->post('/login', ['email' => 'cashier@holyinfantpress.com', 'password' => 'cashier123']);

        $this->post('/customers', [
            'name' => 'Juan Dela Cruz',
            'channel' => 'Facebook',
            'phone' => '0917-555-8888',
            'email' => 'juan@example.com',
        ])->assertRedirect();

        // Attempting an order that exceeds available A4 Bond Paper stock (20 remaining) is blocked
        $this->from('/pos')->post('/orders', [
            'customer_id' => 'CUST-0001',
            'customer_name' => 'Juan Dela Cruz',
            'channel' => 'Facebook',
            'service_id' => 'SVC-001',
            'color_mode' => 'colored',
            'size_specs' => '3×5 ft',
            'quantity' => 50,
            'material_id' => 'MAT-001',
            'material_qty' => 50,
        ])->assertRedirect('/pos')->assertSessionHasErrors('material_qty');

        $this->post('/orders', [
            'customer_id' => 'CUST-0001',
            'customer_name' => 'Juan Dela Cruz',
            'channel' => 'Facebook',
            'service_id' => 'SVC-001',
            'color_mode' => 'colored',
            'size_specs' => '3×5 ft',
            'quantity' => 10,
            'material_id' => 'MAT-001',
            'material_qty' => 2,
            'file_name' => 'Juan_Tarp_3x5.pdf',
            'file_source' => 'Facebook Messenger',
            'discount_type' => 'discount_card',
            'payment_method' => 'GCash',
            'amount_paid' => 500,
            'reference_number' => 'GC-123456',
        ])->assertRedirect();

        $this->get('/orders')->assertStatus(200)->assertSee('HIP-0001')->assertSee('Partially Paid')->assertSee('Juan_Tarp_3x5.pdf')->assertSee('Facebook Messenger');
        $this->post('/logout');

        // 4. STAFF claims print task (locks out other staff to prevent duplicate printing) & updates status
        $staff2 = \App\Models\User::create([
            'name' => 'Rico Bautista',
            'email' => 'staff2@holyinfantpress.com',
            'password' => \Illuminate\Support\Facades\Hash::make('staff123'),
            'role' => \App\Models\User::ROLE_STAFF,
            'is_active' => true,
        ]);

        $this->post('/login', ['email' => 'staff@holyinfantpress.com', 'password' => 'staff123']);
        $this->get('/production')->assertStatus(200)->assertSee('HIP-0001')->assertSee('Claim Task')->assertSee('Juan_Tarp_3x5.pdf')->assertSee('Facebook Messenger');

        // Cannot start printing before claiming
        $this->post('/production/HIP-0001/status', ['job_status' => 'In Production'])->assertSessionHasErrors('production');

        // Staff 1 claims HIP-0001 and starts printing
        $this->post('/production/HIP-0001/claim')->assertRedirect()->assertSessionHas('success');
        $this->post('/production/HIP-0001/status', ['job_status' => 'In Production'])->assertRedirect();
        $this->post('/logout');

        // Staff 2 is BLOCKED from claiming or updating Staff 1's locked job
        $this->post('/login', ['email' => 'staff2@holyinfantpress.com', 'password' => 'staff123']);
        $this->get('/production')->assertStatus(200)->assertSee('Handled by Mark Villanueva');
        $this->post('/production/HIP-0001/claim')->assertSessionHasErrors('production');
        $this->post('/production/HIP-0001/status', ['job_status' => 'Ready for Pickup'])->assertSessionHasErrors('production');
        $this->post('/logout');

        // Staff 1 finishes the job -> Ready for Pickup (sends pickup email!) -> Completed, then checks Completed Tasks & downloads PDF
        Mail::fake();
        $this->post('/login', ['email' => 'staff@holyinfantpress.com', 'password' => 'staff123']);
        $this->post('/production/HIP-0001/status', ['job_status' => 'Ready for Pickup'])->assertRedirect();
        Mail::assertSent(OrderReadyMail::class, fn ($mail) => $mail->hasTo('juan@example.com') && $mail->order['id'] === 'HIP-0001');
        $this->post('/production/HIP-0001/status', ['job_status' => 'Completed'])->assertRedirect();

        $today = now()->toDateString();
        $this->get("/production/records?scope=mine&from={$today}&to={$today}")
            ->assertStatus(200)
            ->assertSee('HIP-0001')
            ->assertSee('Juan Dela Cruz');

        $staffPdf = $this->get("/production/records/download?scope=mine&from={$today}&to={$today}");
        $staffPdf->assertStatus(200)->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $staffPdf->getContent());
        $this->assertStringContainsString('HIP-0001', $staffPdf->getContent());
        $this->post('/logout');

        // 5. ADMIN / OWNER approves Stock Adjustment and advances Re-Supply PO (Pending -> Confirmed -> Ready to Ship -> Completed = Auto-Restock!)
        $this->post('/login', ['email' => 'owner@holyinfantpress.com', 'password' => 'owner123']);

        $this->post('/inventory/adjustments/ADJ-0001/decision', ['decision' => 'approve'])->assertRedirect();
        $this->post('/purchase-orders/PO-0001/status', ['status' => 'Confirmed'])->assertRedirect();
        $this->post('/purchase-orders/PO-0001/status', ['status' => 'Ready to Ship'])->assertRedirect();
        $this->post('/purchase-orders/PO-0001/status', ['status' => 'Completed'])->assertRedirect();

        // Verify final state:
        // Service (10 × ₱60 Colored = ₱600) + Material (2 × ₱210 = ₱420) = ₱1,020 subtotal
        // 10% Discount Card = ₱102 off -> ₱918.00 total
        // Stock: 25 - 5 usage - 2 order deduction - 2 adj + 20 auto-restock = 36
        $state = app(ShopStore::class)->read();
        $this->assertSame(600.0, (float) $state['orders'][0]['service_subtotal']);
        $this->assertSame(420.0, (float) $state['orders'][0]['material_cost']);
        $this->assertSame(918.0, (float) $state['orders'][0]['total_amount']);
        $this->assertSame('colored', $state['orders'][0]['color_mode']);
        $this->assertSame('discount_card', $state['orders'][0]['discount_type']);
        $this->assertSame(36.0, (float) $state['inventory'][0]['current_stock']);
        $this->assertSame('Completed', $state['purchase_orders'][0]['status']);
        $this->assertTrue($state['purchase_orders'][0]['auto_restocked']);
        $this->assertSame('Completed', $state['orders'][0]['job_status']);
        $this->assertNotEmpty($state['audit_logs']);

        $this->get('/reports')->assertStatus(200)->assertSee('₱918.00')->assertSee('₱500.00');

        // Custom From - To date filter (past range excludes today's order; today's range includes it)
        $this->get('/reports?from=2025-01-01&to=2025-01-31')->assertStatus(200)->assertSee('₱0.00');
        $today = now()->toDateString();
        $this->get("/reports?from={$today}&to={$today}")->assertStatus(200)->assertSee('₱918.00');

        // Download PDF Report with custom date filter
        $pdfResp = $this->get("/reports/download?from={$today}&to={$today}");
        $pdfResp->assertStatus(200)->assertHeader('Content-Type', 'application/pdf');
        $content = $pdfResp->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('%%EOF', $content);
        $this->assertStringContainsString('PHP 918.00', $content);

        $this->get('/settings')->assertStatus(200)->assertSee('Tarpaulin 10oz')->assertSee('Admin / Owner')->assertSee('Cashier / Manager')->assertSee('Download Backup (.sql)');

        $backup = $this->get('/settings/backup');
        $backup->assertStatus(200);
        $this->assertStringContainsString('INSERT INTO "orders"', $backup->getContent());
        $this->assertStringContainsString('HIP-0001', $backup->getContent());
    }

    public function test_optional_customer_keypad_phone_rule_receipt_prompt_and_public_queue_privacy(): void
    {
        $this->post('/login', ['email' => 'cashier@holyinfantpress.com', 'password' => 'cashier123']);

        // 1. Anonymous walk-in order (no name, no phone) + Save Without Receipt
        $this->post('/orders', [
            'channel' => 'Walk-in',
            'service_name' => 'Flyers A5',
            'size_specs' => 'A5 glossy',
            'quantity' => 100,
            'unit_price' => 3,
            'print_receipt' => '0',
        ])->assertRedirect('/orders');

        // 2. Keypad phone checked WITHOUT phone -> validation error
        $this->from('/pos')->post('/orders', [
            'channel' => 'Walk-in',
            'keypad_phone' => '1',
            'service_name' => 'Tarpaulin',
            'size_specs' => '2x3 ft',
            'quantity' => 1,
            'unit_price' => 250,
            'print_receipt' => '1',
        ])->assertRedirect('/pos')->assertSessionHasErrors('customer_phone');

        // 3. Keypad phone checked WITH phone (still no name!) + Save & Print Receipt
        $this->post('/orders', [
            'channel' => 'Walk-in',
            'keypad_phone' => '1',
            'customer_phone' => '0917-999-1234',
            'service_name' => 'Tarpaulin',
            'size_specs' => '2x3 ft',
            'quantity' => 1,
            'unit_price' => 250,
            'print_receipt' => '1',
        ])->assertRedirect('/pos?order_slip=HIP-0002');

        // Receipt displays Order ID, QR code container, and direct Queue URL
        $this->get('/pos?order_slip=HIP-0002')
            ->assertStatus(200)
            ->assertSee('HIP-0002')
            ->assertSee('receiptQrBox')
            ->assertSee('/queue?id=HIP-0002');

        // 4. Logout and verify PUBLIC /queue shows ONLY Order IDs & Statuses (NO names or phone numbers!)
        $this->post('/logout');
        $this->assertGuest();

        $this->get('/queue')
            ->assertStatus(200)
            ->assertSee('HIP-0001')
            ->assertSee('HIP-0002')
            ->assertDontSee('0917-999-1234')
            ->assertDontSee('Walk-in (0917-999-1234)');

        $this->get('/queue?id=HIP-0002')
            ->assertStatus(200)
            ->assertSee('HIP-0002')
            ->assertSee('Pending')
            ->assertDontSee('0917-999-1234');
    }

    public function test_multi_item_pos_cart_combines_items_checks_stock_and_prints_combined_receipt(): void
    {
        // Owner creates 2 printing services
        $this->post('/login', ['email' => 'owner@holyinfantpress.com', 'password' => 'owner123']);
        $this->post('/settings/services', [
            'name' => 'Tarpaulin 10oz', 'category' => 'Large Format', 'unit' => 'sq.ft',
            'base_price' => 40, 'colored_price' => 60,
        ])->assertRedirect();
        $this->post('/settings/services', [
            'name' => 'Calling Cards', 'category' => 'Offset', 'unit' => 'box',
            'base_price' => 150, 'colored_price' => 250,
        ])->assertRedirect();
        $this->post('/logout');

        // Inventory adds paper material with stock = 5
        $this->post('/login', ['email' => 'inventory@holyinfantpress.com', 'password' => 'inventory123']);
        $this->post('/inventory/materials', [
            'name' => 'Matte Board', 'category' => 'Paper', 'unit' => 'packs',
            'current_stock' => 5, 'min_stock' => 2, 'unit_cost' => 100,
        ])->assertRedirect();
        $this->post('/logout');

        // Cashier submits a 2-item cart that exceeds combined Matte Board stock (4 + 3 = 7 > 5) -> BLOCKED
        $this->post('/login', ['email' => 'cashier@holyinfantpress.com', 'password' => 'cashier123']);
        $overStockCart = json_encode([
            ['service_id' => 'SVC-001', 'color_mode' => 'colored', 'size_specs' => '3×5 ft', 'quantity' => 2, 'material_id' => 'MAT-001', 'material_qty' => 4],
            ['service_id' => 'SVC-002', 'color_mode' => 'bw', 'size_specs' => '3.5×2 in', 'quantity' => 1, 'material_id' => 'MAT-001', 'material_qty' => 3],
        ]);
        $this->from('/pos')->post('/orders', [
            'channel' => 'Walk-in',
            'cart_items' => $overStockCart,
        ])->assertRedirect('/pos')->assertSessionHasErrors('material_qty');

        // Cashier submits a valid 2-item cart:
        // Item 1: Tarpaulin Colored 10 × ₱60 = ₱600 + 2 packs Matte Board (₱200) = ₱800
        // Item 2: Calling Cards B&W 2 × ₱150 = ₱300 + 1 pack Matte Board (₱100) = ₱400
        // Combined Total = ₱1,200.00, Paid ₱1,200.00 Cash, Matte Board remaining = 5 - 3 = 2
        $validCart = json_encode([
            ['service_id' => 'SVC-001', 'color_mode' => 'colored', 'size_specs' => '3×5 ft', 'quantity' => 10, 'material_id' => 'MAT-001', 'material_qty' => 2],
            ['service_id' => 'SVC-002', 'color_mode' => 'bw', 'size_specs' => '3.5×2 in', 'quantity' => 2, 'material_id' => 'MAT-001', 'material_qty' => 1],
        ]);
        $this->post('/orders', [
            'channel' => 'Walk-in',
            'cart_items' => $validCart,
            'payment_method' => 'Cash',
            'amount_paid' => 1200,
            'print_receipt' => '1',
        ])->assertRedirect('/pos?receipt=RCP-0001');

        $state = app(ShopStore::class)->read();
        $this->assertCount(1, $state['orders']);
        $this->assertCount(2, $state['orders'][0]['items']);
        $this->assertSame(1200.0, (float) $state['orders'][0]['total_amount']);
        $this->assertSame(2.0, (float) $state['inventory'][0]['current_stock']);

        // Combined receipt lists both items under HIP-0001
        $this->get('/pos?receipt=RCP-0001')
            ->assertStatus(200)
            ->assertSee('HIP-0001')
            ->assertSee('Tarpaulin 10oz')
            ->assertSee('Calling Cards')
            ->assertSee('Items (2)');
    }

    public function test_void_cutoff_returns_stock_when_in_time_blocks_when_with_staff_and_shows_in_owner_bi(): void
    {
        // Setup service & material (stock = 10)
        $this->post('/login', ['email' => 'owner@holyinfantpress.com', 'password' => 'owner123']);
        $this->post('/settings/services', [
            'name' => 'Flyers A5', 'category' => 'Offset', 'unit' => 'pcs',
            'base_price' => 5, 'colored_price' => 10,
        ])->assertRedirect();
        $this->post('/logout');

        $this->post('/login', ['email' => 'inventory@holyinfantpress.com', 'password' => 'inventory123']);
        $this->post('/inventory/materials', [
            'name' => 'Glossy Paper', 'category' => 'Paper', 'unit' => 'packs',
            'current_stock' => 10, 'min_stock' => 2, 'unit_cost' => 100,
        ])->assertRedirect();
        $this->post('/logout');

        // Cashier creates 2 orders using 3 packs each (stock: 10 - 3 - 3 = 4)
        $this->post('/login', ['email' => 'cashier@holyinfantpress.com', 'password' => 'cashier123']);
        $this->post('/orders', [
            'channel' => 'Walk-in', 'customer_name' => 'Early Cancel Customer',
            'service_id' => 'SVC-001', 'color_mode' => 'colored', 'size_specs' => 'A5',
            'quantity' => 20, 'material_id' => 'MAT-001', 'material_qty' => 3, 'print_receipt' => '0',
        ])->assertRedirect();
        $this->post('/orders', [
            'channel' => 'Walk-in', 'customer_name' => 'Late Cancel Customer',
            'service_id' => 'SVC-001', 'color_mode' => 'colored', 'size_specs' => 'A5',
            'quantity' => 20, 'material_id' => 'MAT-001', 'material_qty' => 3, 'print_receipt' => '0',
        ])->assertRedirect();

        // 1. Void HIP-0001 IN TIME (Pending & unclaimed) -> succeeds and returns 3 packs (stock: 4 + 3 = 7)
        $this->post('/orders/HIP-0001/void')->assertRedirect()->assertSessionHas('success');
        $state = app(ShopStore::class)->read();
        $this->assertSame(7.0, (float) $state['inventory'][0]['current_stock']);
        $this->post('/logout');

        // 2. Production Staff claims HIP-0002
        $this->post('/login', ['email' => 'staff@holyinfantpress.com', 'password' => 'staff123']);
        $this->post('/production/HIP-0002/claim')->assertRedirect()->assertSessionHas('success');
        $this->post('/logout');

        // 3. Cashier tries to void HIP-0002 AFTER staff claimed it -> BLOCKED (Late Notice!)
        $this->post('/login', ['email' => 'cashier@holyinfantpress.com', 'password' => 'cashier123']);
        $this->from('/orders')->post('/orders/HIP-0002/void')
            ->assertRedirect('/orders')
            ->assertSessionHasErrors('order');
        $this->post('/logout');

        // 4. Owner Dashboard displays Voided Orders (BI) KPI card + clickable modal listing HIP-0001
        $this->post('/login', ['email' => 'owner@holyinfantpress.com', 'password' => 'owner123']);
        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Voided Orders (BI)')
            ->assertSee('voidedOrdersModal')
            ->assertSee('HIP-0001')
            ->assertSee('Early Cancel Customer')
            ->assertSee('₱500.00');
    }

    public function test_tarpaulin_area_calculator_and_admin_finishing_rush_addons(): void
    {
        // Owner creates a Large Format sq.ft service + Finishing/Rush add-ons
        $this->post('/login', ['email' => 'owner@holyinfantpress.com', 'password' => 'owner123']);
        $this->post('/settings/services', [
            'name' => 'Tarpaulin 10oz', 'category' => 'Large Format', 'unit' => 'sq.ft',
            'base_price' => 40, 'colored_price' => 60,
        ])->assertRedirect();
        $this->post('/settings/addons', [
            'name' => 'Eyelets', 'price' => 50, 'charge_type' => 'flat',
        ])->assertRedirect();
        $this->post('/settings/addons', [
            'name' => 'Lamination', 'price' => 10, 'charge_type' => 'per_unit',
        ])->assertRedirect();
        $this->post('/logout');

        // Cashier opens POS -> sees Tarpaulin Area Auto-Calculator & Add-on dropdown
        $this->post('/login', ['email' => 'cashier@holyinfantpress.com', 'password' => 'cashier123']);
        $this->get('/pos')
            ->assertStatus(200)
            ->assertSee('areaCalcWrap')
            ->assertSee('Eyelets')
            ->assertSee('Lamination');

        // 3x5 ft = 15 sq.ft Colored (15 * 60 = 900) + Eyelets flat (50) = 950.00
        $this->post('/orders', [
            'channel' => 'Walk-in',
            'service_id' => 'SVC-001',
            'color_mode' => 'colored',
            'size_specs' => 'Custom',
            'custom_size' => '3×5 ft',
            'quantity' => 15,
            'addon_id' => 'ADD-001',
            'print_receipt' => '0',
        ])->assertRedirect();

        $state = app(ShopStore::class)->read();
        $this->assertSame(900.0, (float) $state['orders'][0]['service_subtotal']);
        $this->assertSame(50.0, (float) $state['orders'][0]['addon_cost']);
        $this->assertSame(950.0, (float) $state['orders'][0]['total_amount']);
    }
}
