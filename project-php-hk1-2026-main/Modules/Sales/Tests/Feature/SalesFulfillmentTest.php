<?php

namespace Modules\Sales\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Sales\Contracts\InventoryGateway;
use Modules\Sales\Models\SalesDelivery;
use Modules\Sales\Models\SalesOrder;
use Modules\Sales\Models\SalesQuote;
use Modules\Sales\Services\SalesDeliveryService;
use Modules\Sales\Services\SalesOrderService;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SalesFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    private User $salesUser;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('access Sales', 'web');
        $this->salesUser = User::create([
            'name' => 'Sales Tester',
            'email' => 'sales-tester@example.test',
            'password' => bcrypt('secret'),
        ]);
        $this->salesUser->givePermissionTo('access Sales');
    }

    private function createAcceptedQuote(array $overrides = [], ?array $lines = null): SalesQuote
    {
        $quote = SalesQuote::create(array_merge([
            'quote_number' => 'QT-'.Str::upper(Str::random(8)),
            'customer_ref' => 'CUS-001',
            'customer_name' => 'Công ty TNHH ABC',
            'version' => 1,
            'status' => 'accepted',
            'accepted_at' => now(),
            'valid_until' => today()->addDays(7),
            'delivery_terms' => 'Giao tại kho bên mua',
            'payment_terms' => 'Net 15',
            'credit_check_status' => 'approved',
        ], $overrides));

        $lines ??= [
            ['line_no' => 1, 'sku' => 'SKU-A', 'product_name' => 'Sản phẩm A', 'quantity' => 10, 'unit_price' => 100000, 'discount_bps' => 0],
            ['line_no' => 2, 'sku' => 'SKU-B', 'product_name' => 'Sản phẩm B', 'quantity' => 5, 'unit_price' => 200000, 'discount_bps' => 1000], // 10% discount
        ];

        $quote->lines()->createMany($lines);

        return $quote->load('lines');
    }

    private function bindFakeInventory(callable $reserveFn, ?callable $dispatchFn = null): void
    {
        $dispatchFn ??= fn () => ['accepted' => false, 'available' => false, 'message' => 'Not configured'];

        $this->app->instance(InventoryGateway::class, new class($reserveFn, $dispatchFn) implements InventoryGateway {
            public function __construct(private $reserveFn, private $dispatchFn) {}

            public function reserve(string $reference, array $lines): array
            {
                return ($this->reserveFn)($reference, $lines);
            }

            public function dispatch(string $reference, array $lines): array
            {
                return ($this->dispatchFn)($reference, $lines);
            }
        });
    }

    public function test_converts_accepted_quote_to_confirmed_order_and_calculates_exact_totals(): void
    {
        $quote = $this->createAcceptedQuote();

        $this->bindFakeInventory(function (string $ref, array $lines) {
            return [
                'available' => true,
                'accepted' => true,
                'message' => 'Đã giữ đủ hàng',
                'lines' => [
                    ['sku' => 'SKU-A', 'reserved_quantity' => 10],
                    ['sku' => 'SKU-B', 'reserved_quantity' => 5],
                ],
            ];
        });

        $response = $this->actingAs($this->salesUser)
            ->post(route('modules.sales.fulfillment.quotes.convert', $quote), [
                'quote_version' => 1,
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $order = SalesOrder::with('lines')->firstOrFail();
        $response->assertRedirect(route('modules.sales.fulfillment.orders.show', $order));

        // 10 * 100,000 + 5 * 200,000 * 0.9 = 1,000,000 + 900,000 = 1,900,000.00
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('1900000.00', $order->total_amount);
        $this->assertNotNull($order->confirmed_at);

        $lineA = $order->lines->firstWhere('sku', 'SKU-A');
        $this->assertSame(10, $lineA->reserved_quantity);
        $this->assertSame(0, $lineA->shortage_quantity);
    }

    public function test_rejects_invalid_quotes_and_prevents_unauthorized_access(): void
    {
        $draftQuote = $this->createAcceptedQuote(['status' => 'draft', 'accepted_at' => null]);
        $expiredQuote = $this->createAcceptedQuote(['valid_until' => today()->subDay()]);
        $unapprovedCredit = $this->createAcceptedQuote(['credit_check_status' => 'pending']);

        // Unauthenticated user redirected to login
        $this->post(route('modules.sales.fulfillment.quotes.convert', $draftQuote), [
            'quote_version' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        // Draft quote rejected
        $this->actingAs($this->salesUser)
            ->post(route('modules.sales.fulfillment.quotes.convert', $draftQuote), [
                'quote_version' => 1,
                'idempotency_key' => (string) Str::uuid(),
            ])->assertSessionHasErrors('quote');

        // Expired quote rejected
        $this->actingAs($this->salesUser)
            ->post(route('modules.sales.fulfillment.quotes.convert', $expiredQuote), [
                'quote_version' => 1,
                'idempotency_key' => (string) Str::uuid(),
            ])->assertSessionHasErrors('quote');

        // Credit check pending rejected
        $this->actingAs($this->salesUser)
            ->post(route('modules.sales.fulfillment.quotes.convert', $unapprovedCredit), [
                'quote_version' => 1,
                'idempotency_key' => (string) Str::uuid(),
            ])->assertSessionHasErrors('quote');

        $this->assertSame(0, SalesOrder::count());
    }

    public function test_idempotency_and_concurrency_guarantee_at_most_one_order_per_quote_version(): void
    {
        $quote = $this->createAcceptedQuote();
        $reserveCalls = 0;

        $this->bindFakeInventory(function () use (&$reserveCalls) {
            $reserveCalls++;
            return [
                'available' => true,
                'accepted' => true,
                'lines' => [
                    ['sku' => 'SKU-A', 'reserved_quantity' => 10],
                    ['sku' => 'SKU-B', 'reserved_quantity' => 5],
                ],
            ];
        });

        $service = $this->app->make(SalesOrderService::class);
        $key1 = (string) Str::uuid();
        $key2 = (string) Str::uuid();

        // Same idempotency key
        $order1 = $service->convertAcceptedQuote($quote->id, 1, $key1, $this->salesUser->id);
        $order2 = $service->convertAcceptedQuote($quote->id, 1, $key1, $this->salesUser->id);

        // Different idempotency key but same quote_id + quote_version
        $order3 = $service->convertAcceptedQuote($quote->id, 1, $key2, $this->salesUser->id);

        $this->assertSame($order1->id, $order2->id);
        $this->assertSame($order1->id, $order3->id);
        $this->assertSame(1, SalesOrder::count());
        $this->assertSame(1, $reserveCalls);

        // Reusing key1 for a DIFFERENT quote throws ValidationException
        $otherQuote = $this->createAcceptedQuote();
        $this->expectException(ValidationException::class);
        $service->convertAcceptedQuote($otherQuote->id, 1, $key1, $this->salesUser->id);
    }

    public function test_partial_reservation_and_retry_flow_tracks_audit_from_status_accurately(): void
    {
        $quote = $this->createAcceptedQuote();
        $attempt = 0;

        $this->bindFakeInventory(function () use (&$attempt) {
            $attempt++;
            if ($attempt === 1) {
                // Step 1: Inventory unavailable -> stays pending_inventory
                return ['available' => false, 'accepted' => false, 'message' => 'Timeout kho'];
            }
            if ($attempt === 2) {
                // Step 2: Inventory rejects -> moves pending_inventory -> waiting_inventory
                return ['available' => true, 'accepted' => false, 'message' => 'Đang kiểm kê'];
            }
            // Step 3: Retry from waiting_inventory -> confirmed_partial
            return [
                'available' => true,
                'accepted' => true,
                'message' => 'Giữ được một phần',
                'lines' => [
                    ['sku' => 'SKU-A', 'reserved_quantity' => 6],
                    ['sku' => 'SKU-B', 'reserved_quantity' => 0],
                ],
            ];
        });

        $service = $this->app->make(SalesOrderService::class);
        $order = $service->convertAcceptedQuote($quote->id, 1, (string) Str::uuid(), $this->salesUser->id);
        $this->assertSame('pending_inventory', $order->status);

        // Retry 1: pending_inventory -> waiting_inventory
        $order = $service->retryReservation($order->id, $this->salesUser->id);
        $this->assertSame('waiting_inventory', $order->status);

        // Retry 2 via HTTP endpoint: waiting_inventory -> confirmed_partial
        $this->actingAs($this->salesUser)
            ->post(route('modules.sales.fulfillment.orders.retry_reservation', $order))
            ->assertRedirect(route('modules.sales.fulfillment.orders.show', $order));

        $order->refresh();
        $this->assertSame('confirmed_partial', $order->status);

        $lineA = $order->lines->firstWhere('sku', 'SKU-A');
        $lineB = $order->lines->firstWhere('sku', 'SKU-B');
        $this->assertSame(6, $lineA->reserved_quantity);
        $this->assertSame(4, $lineA->shortage_quantity);
        $this->assertSame(0, $lineB->reserved_quantity);
        $this->assertSame(5, $lineB->shortage_quantity);

        // Verify audit trail accurately recorded waiting_inventory -> confirmed_partial
        $lastAudit = DB::table('sales_order_audits')
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->first();

        $this->assertSame('inventory_reservation_result', $lastAudit->action);
        $this->assertSame('waiting_inventory', $lastAudit->from_status);
        $this->assertSame('confirmed_partial', $lastAudit->to_status);
    }

    public function test_multi_batch_partial_deliveries_retry_and_completion_rules(): void
    {
        $quote = $this->createAcceptedQuote([], [
            ['line_no' => 1, 'sku' => 'SKU-A', 'product_name' => 'Sản phẩm A', 'quantity' => 10, 'unit_price' => 50000, 'discount_bps' => 0],
        ]);

        $dispatchMode = 'unavailable';

        $this->bindFakeInventory(
            fn () => [
                'available' => true,
                'accepted' => true,
                'lines' => [['sku' => 'SKU-A', 'reserved_quantity' => 10]],
            ],
            function (string $deliveryRef, array $lines) use (&$dispatchMode) {
                if ($dispatchMode === 'unavailable') {
                    return ['available' => false, 'accepted' => false, 'message' => 'Kho mất kết nối'];
                }
                if ($dispatchMode === 'partial_actual') {
                    // Requested 6, actually dispatched 4
                    return [
                        'available' => true,
                        'accepted' => true,
                        'message' => 'Xuất thực tế 4',
                        'lines' => [['sku' => 'SKU-A', 'dispatched_quantity' => 4]],
                    ];
                }
                return [
                    'available' => true,
                    'accepted' => true,
                    'message' => 'Xuất đủ đợt cuối',
                    'lines' => [['sku' => 'SKU-A', 'dispatched_quantity' => $lines[0]['quantity']]],
                ];
            }
        );

        $orderService = $this->app->make(SalesOrderService::class);
        $deliveryService = $this->app->make(SalesDeliveryService::class);

        $order = $orderService->convertAcceptedQuote($quote->id, 1, (string) Str::uuid(), $this->salesUser->id);
        $lineA = $order->lines->first();

        // Batch 1: Request 6 while inventory unavailable -> stays pending_inventory
        $batch1 = $deliveryService->createAndDispatch($order->id, [$lineA->id => 6], (string) Str::uuid(), $this->salesUser->id);
        $this->assertSame('pending_inventory', $batch1->status);

        // Concurrent/second batch cannot exceed remaining reserved (10 - 0 delivered - 6 pending = 4 max)
        try {
            $deliveryService->createAndDispatch($order->id, [$lineA->id => 5], (string) Str::uuid(), $this->salesUser->id);
            $this->fail('Expected ValidationException when exceeding unreserved/pending quota.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantities', $e->errors());
        }

        // Retry Batch 1 when inventory returns partial actual (4 out of 6 requested)
        $dispatchMode = 'partial_actual';
        $this->actingAs($this->salesUser)
            ->post(route('modules.sales.fulfillment.deliveries.retry', [$order, $batch1]))
            ->assertRedirect(route('modules.sales.fulfillment.orders.show', $order));

        $batch1->refresh();
        $order->refresh();
        $lineA->refresh();

        $this->assertSame('dispatched', $batch1->status);
        $this->assertSame(4, $batch1->lines->first()->dispatched_quantity);
        $this->assertSame(4, $lineA->delivered_quantity);
        $this->assertSame('in_progress', $order->status);

        // Batch 2: Dispatch remaining 6 -> completes the order
        $dispatchMode = 'full';
        $batch2 = $deliveryService->createAndDispatch($order->id, [$lineA->id => 6], (string) Str::uuid(), $this->salesUser->id);

        $order->refresh();
        $lineA->refresh();
        $this->assertSame('dispatched', $batch2->status);
        $this->assertSame(10, $lineA->delivered_quantity);
        $this->assertSame('completed', $order->status);
    }
}
