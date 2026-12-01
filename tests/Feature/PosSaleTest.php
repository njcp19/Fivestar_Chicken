<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosSaleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_pos_page_can_be_rendered(): void
    {
        $response = $this->get('/pos');

        $response->assertStatus(200);
    }

    public function test_a_sale_can_be_completed_and_stock_decremented(): void
    {
        $product = Product::create([
            'name' => 'Chicken Meal', 'category' => 'Meal', 'price' => 143.00,
            'stock' => 10, 'reorder_level' => 20, 'is_active' => true,
        ]);

        $response = $this->post('/pos', [
            'items' => [
                ['product_id' => $product->id, 'qty' => 2],
            ],
            'customer_name' => '-',
            'payment_method' => 'cash',
            'discount' => 0,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals(286.00, (float) $order->total);
        $this->assertEquals('completed', $order->status);
        $this->assertEquals($this->admin->id, $order->user_id);
        $this->assertEquals(8, $product->refresh()->stock);
        $this->assertCount(1, $order->items);
    }

    public function test_sale_cannot_oversell_available_stock(): void
    {
        $product = Product::create([
            'name' => 'Rice', 'category' => 'Rice', 'price' => 30.00,
            'stock' => 2, 'reorder_level' => 10, 'is_active' => true,
        ]);

        $response = $this->from('/pos')->post('/pos', [
            'items' => [
                ['product_id' => $product->id, 'qty' => 5],
            ],
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect('/pos');
        $response->assertSessionHas('error');
        $this->assertEquals(2, $product->refresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_refund_restocks_and_updates_status(): void
    {
        $product = Product::create([
            'name' => 'Soft Drinks', 'category' => 'Beverage', 'price' => 15.00,
            'stock' => 10, 'reorder_level' => 5, 'is_active' => true,
        ]);

        $this->post('/pos', [
            'items' => [['product_id' => $product->id, 'qty' => 3]],
            'payment_method' => 'cash',
        ]);

        $order = Order::first();
        $this->assertEquals(7, $product->refresh()->stock);

        $response = $this->post("/transactions/{$order->id}/refund");

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertEquals('refunded', $order->refresh()->status);
        $this->assertEquals(10, $product->refresh()->stock);
    }

    public function test_all_main_pages_are_accessible_to_admin(): void
    {
        Product::create([
            'name' => 'Fried Chicken', 'category' => 'Chicken', 'price' => 97.00,
            'stock' => 45, 'reorder_level' => 20, 'is_active' => true,
        ]);

        foreach (['/', '/sales', '/pos', '/inventory', '/transactions', '/reports', '/products', '/users', '/settings', '/logs'] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }
}
