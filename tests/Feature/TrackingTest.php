<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\TrackingEventLog;
use App\Tracking\MetaCapiClient;
use App\Tracking\TrackingService;
use App\Tracking\UserDataHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_browser_and_server_share_the_same_event_id(): void
    {
        $result = app(TrackingService::class)->track('ViewContent', [
            'currency' => 'BDT', 'value' => 850, 'content_ids' => ['DEMO-HOODIE-001'],
        ], [], Request::create('/product/1'));

        $this->assertSame($result['event_id'], $result['browser']['event_id']);
        $this->assertSame($result['event_id'], $result['server']['event_id']);

        $logs = TrackingEventLog::where('event_id', $result['event_id'])->get();
        $this->assertCount(2, $logs);
        $this->assertEqualsCanonicalizing(['browser', 'server'], $logs->pluck('source')->all());
    }

    public function test_email_and_phone_hashing_normalisation(): void
    {
        $this->assertSame(
            hash('sha256', 'demo.customer@example.com'),
            UserDataHasher::email('  Demo.Customer@Example.COM ')
        );
        // BD local, spaced and international formats hash identically.
        $expected = hash('sha256', '8801700000000');
        $this->assertSame($expected, UserDataHasher::phone('01700000000'));
        $this->assertSame($expected, UserDataHasher::phone('+880 1700-000000'));
        $this->assertSame($expected, UserDataHasher::phone('8801700000000'));
        $this->assertNull(UserDataHasher::email(null));
        $this->assertNull(UserDataHasher::phone(''));
    }

    public function test_capi_payload_structure_with_mocked_graph_api(): void
    {
        config([
            'tracking.meta.pixel_id' => '1234567890',
            'tracking.meta.capi_access_token' => 'test-token',
            'tracking.meta.test_event_code' => 'TEST12345',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1], 200)]);

        $request = Request::create('/checkout', 'POST', [], ['_fbp' => 'fb.1.123.456', '_fbc' => 'fb.1.123.click']);
        $request->headers->set('User-Agent', 'PHPUnit');

        $result = app(TrackingService::class)->track('Purchase', [
            'currency' => 'BDT', 'value' => 850.0, 'content_ids' => ['DEMO-HOODIE-001'],
            'content_type' => 'product', 'num_items' => 1, 'order_id' => 42,
        ], ['email' => 'Demo@Example.com', 'phone' => '01700000000'], $request);

        $this->assertSame('sent', $result['status']);
        Http::assertSent(function ($httpRequest) use ($result) {
            $data = $httpRequest->data();
            $event = $data['data'][0];

            return str_contains($httpRequest->url(), '/v21.0/1234567890/events')
                && $data['test_event_code'] === 'TEST12345'
                && $event['event_name'] === 'Purchase'
                && $event['event_id'] === $result['event_id']
                && $event['action_source'] === 'website'
                && $event['user_data']['em'] === hash('sha256', 'demo@example.com')
                && $event['user_data']['ph'] === hash('sha256', '8801700000000')
                && $event['user_data']['fbp'] === 'fb.1.123.456'
                && $event['user_data']['fbc'] === 'fb.1.123.click'
                && $event['custom_data']['value'] === 850.0
                && $event['custom_data']['currency'] === 'BDT';
        });
    }

    public function test_placeholder_credentials_run_simulated_without_network(): void
    {
        Http::fake();
        $client = app(MetaCapiClient::class);
        $this->assertFalse($client->configured());

        $result = app(TrackingService::class)->track('PageView', [], [], Request::create('/'));
        $this->assertSame('simulated', $result['status']);
        Http::assertNothingSent();
    }

    public function test_purchase_flow_value_currency_and_content_ids(): void
    {
        $product = Product::where('sku', 'DEMO-HOODIE-001')->firstOrFail();

        $this->post(route('cart.add', $product))->assertRedirect(route('checkout'));
        $this->post(route('purchase'), [
            'email' => 'demo.customer@example.com',
            'phone' => '01700000000',
        ])->assertOk()->assertSee('Order #1 placed');

        $purchase = TrackingEventLog::where('event_name', 'Purchase')
            ->where('source', 'server')->latest()->firstOrFail();

        $this->assertSame('BDT', $purchase->payload['custom_data']['currency']);
        $this->assertEquals(850, $purchase->payload['custom_data']['value']);
        $this->assertSame(['DEMO-HOODIE-001'], $purchase->payload['custom_data']['content_ids']);
        $this->assertSame(1, $purchase->payload['custom_data']['order_id']);
        // Raw PII never appears in the server payload.
        $this->assertStringNotContainsString('demo.customer@example.com', json_encode($purchase->payload));
        $this->assertStringNotContainsString('01700000000', json_encode($purchase->payload));
    }

    public function test_ga4_datalayer_structure(): void
    {
        $result = app(TrackingService::class)->track('Purchase', [
            'currency' => 'BDT', 'value' => 850.0, 'order_id' => 7,
        ], [], Request::create('/checkout'), [[
            'item_id' => 'DEMO-HOODIE-001', 'item_name' => 'Premium Winter Hoodie',
            'price' => 850.0, 'quantity' => 1,
        ]]);

        $this->assertSame('purchase', $result['datalayer']['event']);
        $this->assertSame('7', $result['datalayer']['ecommerce']['transaction_id']);
        $this->assertSame('BDT', $result['datalayer']['ecommerce']['currency']);
        $this->assertSame('DEMO-HOODIE-001', $result['datalayer']['ecommerce']['items'][0]['item_id']);
    }

    public function test_tracking_failure_does_not_break_checkout(): void
    {
        config([
            'tracking.meta.pixel_id' => '1234567890',
            'tracking.meta.capi_access_token' => 'test-token',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response('boom', 500)]);

        $product = Product::firstOrFail();
        $this->post(route('cart.add', $product));
        $this->post(route('purchase'), [
            'email' => 'demo.customer@example.com',
            'phone' => '01700000000',
        ])->assertOk()->assertSee('placed');

        $this->assertDatabaseHas('orders', ['customer_email' => 'demo.customer@example.com']);
        $this->assertSame('failed', TrackingEventLog::where('event_name', 'Purchase')
            ->where('source', 'server')->latest()->firstOrFail()->status);
    }

    public function test_event_log_page_shows_deduplicated_pairs(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('tracking.log'))
            ->assertOk()
            ->assertSee('PageView')
            ->assertSee('deduplicated pair');
    }
}
