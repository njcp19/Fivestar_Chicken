<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffInventoryReportsTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $o = []): Product
    {
        return Product::create($o + ['name' => 'Fried Chicken', 'category' => 'Chicken', 'price' => 100, 'stock' => 50, 'is_active' => true]);
    }

    private function sale(User $cashier, array $o = []): Order
    {
        return Order::create($o + [
            'order_code' => 'ORD-'.uniqid(), 'txn_code' => 'TXN-'.uniqid(), 'user_id' => $cashier->id,
            'customer_name' => '-', 'payment_method' => 'cash', 'subtotal' => 100, 'total' => 100, 'status' => 'completed',
        ]);
    }

    // ---------- Users ----------

    public function test_users_list_hides_admins_and_shows_only_staff(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Boss Admin', 'email' => 'boss@example.com']);
        User::factory()->cashier()->create(['name' => 'Juan Cashier', 'email' => 'juan@example.com']);

        $this->actingAs($admin)->get('/users')
            ->assertOk()
            ->assertSee('Juan Cashier')
            ->assertDontSee('boss@example.com');
    }

    public function test_admin_can_approve_and_update_staff_from_view_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->pending()->create();

        $this->actingAs($admin)->post("/users/{$staff->id}/approve")->assertSessionHas('success');
        $this->assertTrue($staff->refresh()->is_approved);

        $this->put("/users/{$staff->id}", [
            'first_name' => 'Maria', 'middle_name' => 'Cruz', 'last_name' => 'Santos',
            'email' => 'maria@example.com', 'phone' => '0917', 'birthday' => '2000-05-01',
            'address' => 'Urdaneta City', 'role' => 'cashier',
        ])->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame('Maria C. Santos', $staff->name);
        $this->assertSame('Urdaneta City', $staff->address);
    }

    public function test_reset_password_gives_a_working_temporary_password(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->cashier()->create(['reset_requested_at' => now()]);

        $res = $this->actingAs($admin)->post("/users/{$staff->id}/reset-password");
        $res->assertSessionHas('success')->assertSessionHas('temp_password');

        $temp = session('temp_password')['password'];
        $this->assertSame(8, strlen($temp));
        $staff->refresh();
        $this->assertTrue(Hash::check($temp, $staff->password));
        $this->assertNull($staff->reset_requested_at);

        auth()->logout();
        $this->post('/login', ['email' => $staff->email, 'password' => $temp])->assertRedirect('/');
    }

    // ---------- POS ----------

    public function test_gcash_and_card_need_a_reference_number_but_cash_does_not(): void
    {
        $cashier = User::factory()->cashier()->create();
        $p = $this->product();
        $items = [['product_id' => $p->id, 'qty' => 1]];

        $this->actingAs($cashier)->post('/pos', ['items' => $items, 'payment_method' => 'gcash'])->assertSessionHasErrors('ref_no');
        $this->post('/pos', ['items' => $items, 'payment_method' => 'card'])->assertSessionHasErrors('ref_no');
        $this->assertSame(0, Order::count());

        $this->post('/pos', ['items' => $items, 'payment_method' => 'gcash', 'ref_no' => 'GC123'])->assertSessionHasNoErrors();
        $this->post('/pos', ['items' => $items, 'payment_method' => 'card', 'ref_no' => 'TX999'])->assertSessionHasNoErrors();
        $this->post('/pos', ['items' => $items, 'payment_method' => 'cash', 'ref_no' => 'ignored'])->assertSessionHasNoErrors();

        $this->assertSame('GC123', Order::where('payment_method', 'gcash')->first()->ref_no);
        $this->assertSame('TX999', Order::where('payment_method', 'card')->first()->ref_no);
        $this->assertNull(Order::where('payment_method', 'cash')->first()->ref_no);
        $this->assertSame('-', Order::first()->customer_name);
    }

    public function test_void_and_refund_record_who_did_it_and_show_processed_by(): void
    {
        $maker = User::factory()->cashier()->create(['name' => 'Juan Dela Cruz']);
        $voider = User::factory()->cashier()->create(['name' => 'Maria Santos']);
        $p = $this->product();
        $order = $this->sale($maker);
        $order->items()->create(['product_id' => $p->id, 'product_name' => $p->name, 'qty' => 2, 'unit_price' => 50, 'total' => 100]);

        $this->actingAs($voider)->post("/transactions/{$order->id}/void")->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('voided', $order->status);
        $this->assertSame($voider->id, $order->voided_by);

        $this->get('/transactions?order='.$order->id)
            ->assertOk()
            ->assertSee('Processed by: Juan Dela Cruz (Cashier)')
            ->assertSee('Voided by: Maria Santos (Cashier)');
    }

    // ---------- Inventory ----------

    public function test_products_get_stock_numbers_and_low_stock_is_20_or_below(): void
    {
        $a = $this->product(['name' => 'A', 'stock' => 21]);
        $b = $this->product(['name' => 'B', 'stock' => 20]);
        $c = $this->product(['name' => 'C', 'stock' => 0]);

        $this->assertSame('STK-'.str_pad((string) $a->id, 4, '0', STR_PAD_LEFT), $a->refresh()->stock_no);
        $this->assertSame('ok', $a->stockStatus());
        $this->assertSame('low', $b->stockStatus());
        $this->assertSame('out', $c->stockStatus());

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/inventory')
            ->assertOk()
            ->assertSee('In stock')
            ->assertSee('Low stock (20 or below)')
            ->assertSee('Out of stock')
            ->assertSee($a->stock_no);
    }

    public function test_stock_in_and_out_for_products_are_logged_with_restocked_by(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin']);
        $p = $this->product(['stock' => 10]);

        $this->actingAs($admin)->post("/inventory/{$p->id}/restock", ['qty' => 5])->assertSessionHas('success');
        $this->assertSame(15, $p->refresh()->stock);

        $this->post("/inventory/{$p->id}/stock-out", ['qty' => 4, 'reason' => 'Expired'])->assertSessionHas('success');
        $this->assertSame(11, $p->refresh()->stock);

        $this->post("/inventory/{$p->id}/stock-out", ['qty' => 99])->assertSessionHas('error');
        $this->assertSame(11, $p->refresh()->stock);

        $this->assertSame('Restocked by: Admin (Administrator)', ActivityLog::where('type', 'in_stock')->first()->actorLine());
        $this->get('/logs')->assertOk()->assertSee('Restocked by: Admin (Administrator)');
    }

    public function test_product_stock_edits_are_recorded_as_manual_movements(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->product(['stock' => 5]);

        $this->actingAs($admin)->put("/products/{$product->id}", [
            'name' => $product->name,
            'category' => $product->category,
            'price' => $product->price,
            'stock' => 8,
        ])->assertSessionHasNoErrors();

        $this->put("/products/{$product->id}", [
            'name' => $product->name,
            'category' => $product->category,
            'price' => $product->price,
            'stock' => 6,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'qty' => 3,
            'reason' => 'Edited in Products',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'out',
            'qty' => 2,
            'reason' => 'Edited in Products',
        ]);
    }

    public function test_daily_report_stock_sheet_reconciles_sales_and_manual_stock_changes(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->product(['stock' => 50, 'price' => 100]);

        $this->actingAs($admin)
            ->post("/inventory/{$product->id}/restock", ['qty' => 10])
            ->assertSessionHas('success');

        $this->post('/pos', [
            'items' => [['product_id' => $product->id, 'qty' => 5]],
            'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $this->post('/pos', [
            'items' => [['product_id' => $product->id, 'qty' => 3]],
            'payment_method' => 'gcash',
            'ref_no' => 'GC-123',
        ])->assertSessionHasNoErrors();

        $this->post("/inventory/{$product->id}/stock-out", ['qty' => 2])
            ->assertSessionHas('success');

        $response = $this->get('/reports')->assertOk();
        $rows = collect($response->viewData('sheet')['rows']);
        $row = $rows->first(fn ($item) => $item['type'] === 'product' && $item['name'] === $product->name);

        $this->assertNotNull($row);
        $this->assertSame(50, $row['beg']);
        $this->assertSame(50, $row['end']);
        $this->assertSame(3, $row['nonCashIn']);
        $this->assertSame(8, $row['soldQty']);
        $this->assertSame(10, $row['stockIn']);
        $this->assertSame(2, $row['stockOut']);
        $this->assertEquals($row['beg'] + $row['stockIn'] - $row['soldQty'] - $row['stockOut'], $row['end']);
        $this->assertSame(2, StockMovement::count());
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id, 'type' => 'in', 'qty' => 10, 'reason' => 'Stock In',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id, 'type' => 'out', 'qty' => 2, 'reason' => 'Stock Out',
        ]);

        $csv = $this->get('/reports/export')->assertOk()->streamedContent();
        $csvRows = array_map(
            fn ($line) => str_getcsv($line),
            array_filter(explode("\n", substr($csv, 3)), fn ($line) => $line !== '')
        );
        $sheetHeader = ['PRODUCT', 'BEG', 'END', 'GCASH/CARD', 'SOLD QTY', 'SRP', 'SALES AMT', 'PAHABOL (STOCK IN)', 'STOCK OUT', 'NOTES'];
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $headerIndex = array_search($sheetHeader, $csvRows, true);
        $summaryIndex = array_search(['SUMMARY'], $csvRows, true);
        $this->assertNotFalse($headerIndex);
        $this->assertNotFalse($summaryIndex);
        $this->assertLessThan($summaryIndex, $headerIndex);
        $this->assertContains(['Chicken', '', '', '', '', '', '', '', '', ''], $csvRows);
        $this->assertContains(['TOTAL', '', '', '3', '8', '', '800.00', '10', '2', ''], $csvRows);
        $this->assertStringNotContainsString('ITEMS SOLD', $csv);
    }

    public function test_stock_sheet_remains_shop_wide_when_report_is_filtered_to_one_cashier(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->cashier()->create();
        $otherCashier = User::factory()->cashier()->create();
        $product = $this->product(['stock' => 50]);

        $cashierSale = $this->sale($cashier, ['total' => 50, 'payment_method' => 'cash']);
        $cashierSale->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name, 'qty' => 2, 'unit_price' => 25, 'total' => 50,
        ]);
        $otherSale = $this->sale($otherCashier, ['total' => 75, 'payment_method' => 'gcash']);
        $otherSale->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name, 'qty' => 3, 'unit_price' => 25, 'total' => 75,
        ]);

        $response = $this->actingAs($admin)->get('/reports?cashier='.$cashier->id)->assertOk();
        $row = collect($response->viewData('sheet')['rows'])
            ->first(fn ($item) => $item['type'] === 'product' && $item['name'] === $product->name);

        $this->assertEquals(50, $response->viewData('daily')['grossSales']);
        $this->assertSame(5, $row['soldQty']);
        $this->assertSame(3, $row['nonCashIn']);
        $this->assertEquals(125, $row['salesAmt']);
    }

    public function test_cashier_cannot_change_stock(): void
    {
        $cashier = User::factory()->cashier()->create();
        $p = $this->product();

        $this->actingAs($cashier)->post("/inventory/{$p->id}/restock", ['qty' => 5])->assertForbidden();
        $this->post("/inventory/{$p->id}/stock-out", ['qty' => 5])->assertForbidden();
        $this->get('/inventory')->assertOk();
        $this->get('/inventory?tab=raw')->assertOk();
    }

    public function test_raw_materials_are_seeded_and_stock_can_be_moved(): void
    {
        $names = RawMaterial::pluck('name')->all();
        foreach (['Raw Chicken', 'Chili Oil', 'Disposable Cups', 'Paper Plates', 'Ketchup'] as $expected) {
            $this->assertContains($expected, $names);
        }
        $this->assertNotContains('Sauce', $names);

        $admin = User::factory()->admin()->create();
        $rice = RawMaterial::where('name', 'Rice')->first();

        $this->actingAs($admin)->get('/inventory?tab=raw')->assertOk()->assertSee('Raw Chicken')->assertSee($rice->stock_no);

        $this->post("/raw-materials/{$rice->id}/stock-in", ['qty' => 25.5])->assertSessionHas('success');
        $this->assertEquals(25.5, (float) $rice->refresh()->stock);
        $this->assertSame('ok', $rice->stockStatus());

        $this->post("/raw-materials/{$rice->id}/stock-out", ['qty' => 5.5])->assertSessionHas('success');
        $this->assertEquals(20.0, (float) $rice->refresh()->stock);
        $this->assertSame('low', $rice->stockStatus());

        $this->post("/raw-materials/{$rice->id}/stock-out", ['qty' => 500])->assertSessionHas('error');

        $this->post('/raw-materials', ['name' => 'Flour', 'unit' => 'kg', 'stock' => 3])->assertSessionHasNoErrors();
        $flour = RawMaterial::where('name', 'Flour')->first();
        $this->assertSame('RM-'.str_pad((string) $flour->id, 4, '0', STR_PAD_LEFT), $flour->stock_no);
    }

    // ---------- Sales chart & reports ----------

    public function test_sales_page_has_weekly_and_monthly_chart_data_per_year(): void
    {
        $admin = User::factory()->admin()->create();
        $o = $this->sale($admin, ['total' => 250]);
        $o->forceFill(['created_at' => now()->subYear()->startOfYear()->addDays(40)])->save();
        $this->sale($admin, ['total' => 100]);

        $data = \App\Support\SalesChart::build();
        $this->assertSame([now()->year], $data['years']);
        $this->assertCount(12, $data['data'][(string) now()->year]['months']);
        $this->assertSame(100.0, $data['data'][(string) now()->year]['months'][now()->month - 1]['sales']);
        $previousYear = array_search((string) (now()->year - 1), array_column($data['yearly'], 'label'), true);
        $this->assertNotFalse($previousYear);
        $this->assertSame(250.0, $data['yearly'][$previousYear]['sales']);

        $this->actingAs($admin)->get('/sales')->assertOk();
        $this->get('/')
            ->assertOk()
            ->assertSee('Sales Overview')
            ->assertSee('Weekly')
            ->assertSee('Monthly');
    }

    public function test_reports_support_a_custom_date_range(): void
    {
        $admin = User::factory()->admin()->create();
        $a = $this->sale($admin, ['total' => 100]);
        $a->forceFill(['created_at' => '2026-06-10 10:00:00'])->save();
        $b = $this->sale($admin, ['total' => 300]);
        $b->forceFill(['created_at' => '2026-10-20 10:00:00'])->save();
        $c = $this->sale($admin, ['total' => 900]);
        $c->forceFill(['created_at' => '2026-11-05 10:00:00'])->save();

        $res = $this->actingAs($admin)->get('/reports?from=2026-06-01&to=2026-10-31');
        $res->assertOk()->assertSee('Start Date')->assertSee('End Date')->assertSee('Jun 1, 2026');
        $this->assertEquals(400.0, $res->viewData('daily')['grossSales']);

        $one = $this->get('/reports?from=2026-11-05&to=2026-11-05');
        $this->assertEquals(900.0, $one->viewData('daily')['grossSales']);

        // reversed dates are swapped, future dates clamped
        $rev = $this->get('/reports?from=2026-10-31&to=2026-06-01');
        $this->assertEquals(400.0, $rev->viewData('daily')['grossSales']);

        $this->get('/reports/export?from=2026-06-01&to=2026-10-31')->assertOk();
    }

    public function test_cashier_range_report_only_shows_own_sales(): void
    {
        $cashier = User::factory()->cashier()->create();
        $other = User::factory()->cashier()->create();
        $this->sale($cashier, ['total' => 100]);
        $this->sale($other, ['total' => 500]);

        $res = $this->actingAs($cashier)->get('/reports?from='.now()->subMonth()->toDateString().'&to='.now()->toDateString());
        $this->assertEquals(100.0, $res->viewData('daily')['grossSales']);
    }
}
