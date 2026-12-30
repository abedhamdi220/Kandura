<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Item;
use App\Models\Order;
use App\Models\Size;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardSalesMetricsTest extends TestCase
{
    use DatabaseMigrations;

    public function test_top_selling_designs_excludes_cancelled_and_soft_deleted_orders(): void
    {
        $customer = Customer::create([
            'phone' => '09' . substr(hash('sha256', (string) Str::uuid()), 0, 20),
            'password' => 'test-password',
        ]);

        $size = Size::create([
            'name' => ['en' => 'Dashboard test size'],
            'code' => 'DASH-' . Str::upper(Str::random(8)),
        ]);

        $topDesign = $this->makeDesign($customer, $size, 'Valid top design');
        $cancelledOnlyDesign = $this->makeDesign($customer, $size, 'Cancelled-only design');

        $completedOrder = $this->makeOrder($customer, OrderStatus::COMPLETED, 100);
        $cancelledOrder = $this->makeOrder($customer, OrderStatus::CANCELLED, 900);
        $softDeletedOrder = $this->makeOrder($customer, OrderStatus::COMPLETED, 500);

        $this->makeItem($completedOrder, $topDesign, 2);
        $this->makeItem($cancelledOrder, $topDesign, 30);
        $this->makeItem($cancelledOrder, $cancelledOnlyDesign, 100);
        $this->makeItem($softDeletedOrder, $topDesign, 40);
        $softDeletedOrder->delete();

        $salesData = app(DashboardService::class)->getSalesData();

        $this->assertCount(1, $salesData['topDesigns']);
        $this->assertSame($topDesign->id, (int) $salesData['topDesigns']->first()->design_id);
        $this->assertSame(2, (int) $salesData['topDesigns']->first()->total_sold);

        // Revenue uses the same non-cancelled, non-deleted order scope.
        $this->assertSame(100.0, (float) $salesData['totalRevenue']);
    }

    public function test_sales_summary_exposes_tax_shipping_total_without_changing_net_profit_calculation(): void
    {
        $customer = Customer::create([
            'phone' => '09' . substr(hash('sha256', (string) Str::uuid()), 0, 20),
            'password' => 'test-password',
        ]);

        $order = $this->makeOrder($customer, OrderStatus::COMPLETED, 100, 20, 15);

        // A valid order total is the discounted products amount plus shipping and tax.
        $this->assertSame(100.0, (float) $order->designs_total);
        $this->assertSame(135.0, (float) $order->grand_total);

        $salesData = app(DashboardService::class)->getSalesData();

        $this->assertSame(20.0, (float) $salesData['totalShipping']);
        $this->assertSame(15.0, (float) $salesData['totalTax']);
        $this->assertSame(35.0, (float) $salesData['totalExpenses']);
        $this->assertSame(100.0, (float) $salesData['netProfit']);
    }

    private function makeDesign(Customer $customer, Size $size, string $name): Design
    {
        return Design::create([
            'customer_id' => $customer->id,
            'size_id' => $size->id,
            'name' => ['en' => $name],
            'total_price' => 100,
            'is_active' => true,
            'is_public' => true,
        ]);
    }

    private function makeOrder(Customer $customer, OrderStatus $status, float $designsTotal, float $shippingCost = 0, float $tax = 0): Order
    {
        return Order::create([
            'customer_id' => $customer->id,
            'designs_total' => $designsTotal,
            'shipping_cost' => $shippingCost,
            'tax' => $tax,
            'grand_total' => round($designsTotal + $shippingCost + $tax, 2),
            'payment_method' => PaymentMethod::CASH->value,
            'status' => $status->value,
        ]);
    }

    private function makeItem(Order $order, Design $design, int $quantity): Item
    {
        return Item::create([
            'order_id' => $order->id,
            'design_id' => $design->id,
            'quantity' => $quantity,
            'unit_price' => 100,
            'subtotal' => 100 * $quantity,
        ]);
    }
}
