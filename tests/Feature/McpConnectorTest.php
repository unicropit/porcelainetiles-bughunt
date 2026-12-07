<?php

namespace Tests\Feature;

use App\Mcp\Server;
use App\Models\AuditLog;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\City;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Redirect;
use App\Models\User;
use App\Support\Settings;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpConnectorTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-connector-token-0123456789abcdef';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['unicrop.mcp.token' => self::TOKEN, 'unicrop.mcp.user' => null]);
        $this->admin = User::factory()->admin()->create(['email' => 'owner@example.com']);
    }

    private function rpc(string $method, array $params = [], string $token = self::TOKEN, array $headers = []): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], ['Authorization' => 'Bearer '.$token] + $headers);
    }

    /** Calls a tool and returns its decoded JSON result; fails the test on a tool error unless $error. */
    private function tool(string $name, array $arguments = [], bool $error = false): array
    {
        $response = $this->rpc('tools/call', ['name' => $name, 'arguments' => $arguments])->assertOk();
        $result = $response->json('result');
        $data = json_decode($result['content'][0]['text'], true);
        $this->assertSame($error, $result['isError'], "{$name}: ".json_encode($data));

        return $data;
    }

    private function makeLead(): Lead
    {
        $customer = Customer::create(['name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876501234', 'phone_key' => '9876501234', 'leads_count' => 1]);
        $lead = Lead::create(['reference' => 'UB2600001', 'customer_id' => $customer->id, 'type' => 'quote', 'status' => 'new', 'name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876501234', 'city' => 'Pune', 'state' => 'Maharashtra']);
        $lead->items()->create(['product_name' => 'Parker Gris', 'pack' => '600 × 1200 mm', 'quantity' => 200]);

        return $lead;
    }

    private function png(int $width = 900, int $height = 600): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }

    public function test_connector_is_off_without_a_token_and_needs_the_right_one(): void
    {
        config(['unicrop.mcp.token' => null]);
        $this->rpc('initialize')->assertNotFound();

        config(['unicrop.mcp.token' => self::TOKEN]);
        $this->rpc('initialize', [], 'wrong-token-wrong-token-wrong-token')->assertStatus(401);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertStatus(401);
        $this->rpc('ping', [], self::TOKEN, ['Origin' => 'https://evil.example'])->assertForbidden();

        // Token in the address, for apps whose connector form only takes a URL.
        $this->postJson('/mcp/'.self::TOKEN, ['jsonrpc' => '2.0', 'id' => 7, 'method' => 'ping'])->assertOk()->assertJson(['id' => 7, 'result' => []]);
        $this->get('/mcp/'.self::TOKEN)->assertStatus(405);
    }

    public function test_initialize_list_and_notifications(): void
    {
        $this->rpc('initialize', ['protocolVersion' => '2025-03-26', 'capabilities' => [], 'clientInfo' => ['name' => 'test', 'version' => '1']])
            ->assertOk()
            ->assertJsonPath('result.protocolVersion', '2025-03-26')
            ->assertJsonPath('result.capabilities.tools.listChanged', false);

        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], ['Authorization' => 'Bearer '.self::TOKEN])->assertStatus(202);

        $tools = collect($this->rpc('tools/list')->assertOk()->json('result.tools'));
        $this->assertSame(count(Server::allTools()), $tools->count());
        $this->assertTrue($tools->contains('name', 'update_product'));
        $this->assertSame('object', $tools->firstWhere('name', 'get_lead')['inputSchema']['type']);

        $this->rpc('nope')->assertJsonPath('error.code', -32601);
    }

    public function test_tools_follow_the_role_of_the_connector_user(): void
    {
        User::factory()->sales()->create(['email' => 'sales@example.com']);
        config(['unicrop.mcp.user' => 'sales@example.com']);

        $names = collect($this->rpc('tools/list')->json('result.tools'))->pluck('name');
        $this->assertTrue($names->contains('reply_to_lead'));
        $this->assertFalse($names->contains('update_product'));
        $this->assertFalse($names->contains('update_settings'));

        $data = $this->tool('delete_lead', ['lead' => 1], error: true);
        $this->assertStringContainsString('may not use', $data['error']);
    }

    public function test_every_read_tool_answers(): void
    {
        $this->seed(CatalogSeeder::class);
        $lead = $this->makeLead();
        $product = Product::first();

        $args = [
            'get_lead' => ['lead' => $lead->reference],
            'get_customer' => ['customer' => $lead->customer_id],
            'get_product' => ['product' => $product->slug],
            'get_category' => ['category' => $product->category_id],
        ];
        foreach (Server::allTools() as $name => $tool) {
            if (! $tool->readOnly || (str_starts_with($name, 'get_') && ! isset($args[$name]) && $tool->required)) {
                continue;
            }
            $this->tool($name, $args[$name] ?? []);
        }

        $this->assertSame('UB2600001', $this->tool('list_leads', ['q' => 'asha'])['items'][0]['reference']);
        $this->assertSame('Parker Gris', $this->tool('get_lead', ['lead' => $lead->id])['items'][0]['product_name']);
        $this->assertStringContainsString('UB2600001', $this->tool('export_leads_csv')['csv']);
        $this->assertSame(0, AuditLog::where('action', 'like', 'mcp.%')->count(), 'reads are not audited');
    }

    public function test_product_create_and_partial_update_keep_other_fields(): void
    {
        $this->seed(CatalogSeeder::class);
        $category = Category::first();

        $created = $this->tool('create_product', [
            'name' => 'Onyx Blue 60',
            'category_id' => $category->id,
            'form' => 'matt',
            'is_featured' => true,
            'variants' => [['label' => '600 × 600 mm', 'moq' => '200 boxes'], ['label' => '600 × 1200 mm']],
            'faqs' => [['q' => 'Is it frost proof?', 'a' => 'Yes.']],
            'description' => '<h2>Strong</h2><p>Good tile</p><script>alert(1)</script>',
            'image' => $this->png(),
            'gallery' => [$this->png(400, 400)],
            'sections' => ['hero_badge' => 'New design'],
        ]);
        $product = Product::where('slug', 'onyx-blue-60')->firstOrFail();
        $this->assertSame($product->id, $created['product']['id']);
        $this->assertTrue($product->is_active && $product->is_featured);
        $this->assertStringNotContainsString('<script', (string) $product->description);
        $this->assertFileExists(public_path($product->image));
        $this->assertSame(1, $product->images()->count());
        $this->assertSame('New design', $product->sections['hero_badge']);

        // Only the price note changes: sizes, flags, FAQs, photos and sections stay.
        $this->tool('update_product', ['product' => $product->id, 'price_note' => '₹48 / sq ft']);
        $product->refresh();
        $this->assertSame('₹48 / sq ft', $product->price_note);
        $this->assertTrue($product->is_featured);
        $this->assertSame(['600 × 600 mm', '600 × 1200 mm'], $product->variants->pluck('label')->all());
        $this->assertCount(1, $product->faqs);
        $this->assertNotNull($product->image);
        $this->assertSame('New design', $product->sections['hero_badge']);

        $this->tool('update_product', ['product' => 'onyx-blue-60', 'is_active' => false, 'sections' => ['hero_subtitle' => 'Matt']]);
        $product->refresh();
        $this->assertFalse($product->is_active);
        $this->assertSame('New design', $product->sections['hero_badge']);
        $this->assertSame('Matt', $product->sections['hero_subtitle']);

        $bad = $this->tool('update_product', ['product' => $product->id, 'category_id' => 99999], error: true);
        $this->assertArrayHasKey('category_id', $bad['fields']);

        $this->assertTrue(AuditLog::where('action', 'mcp.update_product')->where('user_id', $this->admin->id)->exists());

        File::delete(public_path($product->image));
        $product->images->each(fn ($i) => File::delete(public_path($i->path)));
    }

    public function test_sales_workflow_lead_follow_up_quotation_and_reply(): void
    {
        Mail::fake();
        $this->seed(CatalogSeeder::class);
        $lead = $this->makeLead();

        $this->tool('update_lead', ['lead' => 'UB2600001', 'assigned_to' => $this->admin->id]);
        $lead->refresh();
        $this->assertSame('new', $lead->status, 'status kept');
        $this->assertSame($this->admin->id, $lead->assigned_to);

        $this->tool('add_lead_note', ['lead' => $lead->id, 'body' => 'Wants samples']);
        $this->assertSame('Wants samples', $lead->notes()->value('body'));

        $f = $this->tool('create_follow_up', ['lead' => $lead->id, 'due_date' => now()->addDay()->toDateString(), 'channel' => 'call', 'note' => 'Call back']);
        $this->tool('complete_follow_up', ['follow_up_id' => $f['follow_up']['id'], 'outcome' => 'Spoke, sending quote']);
        $this->assertSame('contacted', $lead->fresh()->status);

        $q = $this->tool('create_quotation', ['lead' => $lead->reference, 'lines' => [['description' => 'Parker Gris 600 × 1200', 'quantity' => 200, 'unit' => 'box', 'unit_price' => 950]]]);
        $quotation = Quotation::findOrFail($q['quotation']['id']);
        $this->assertSame('Asha Rao', $quotation->customer_name);
        $this->assertSame($lead->customer_id, $quotation->customer_id);
        $this->assertEquals(round(200 * 950 * 1.18, 2), $quotation->total);

        $this->tool('update_quotation', ['quotation' => $quotation->number, 'shipping' => 5000]);
        $this->assertEquals(5000, $quotation->fresh()->shipping);
        $this->assertSame(1, $quotation->items()->count(), 'lines kept');

        $sent = $this->tool('send_quotation', ['quotation' => $quotation->id, 'channel' => 'whatsapp']);
        $this->assertSame('sent', $quotation->fresh()->status);
        $this->assertSame('quoted', $lead->fresh()->status);
        $this->assertStringContainsString('/l/', $sent['link']['url']);

        $this->tool('reply_to_lead', ['lead' => $lead->id, 'body' => 'Your quotation is ready.']);
        $this->assertSame('Your quotation is ready.', $lead->messages()->value('body'));

        $this->tool('delete_quotation', ['quotation' => $quotation->id], error: true);
    }

    public function test_settings_blog_redirects_cities_and_users(): void
    {
        $this->tool('update_settings', ['group' => 'contact', 'values' => ['phone_primary' => '+91 98765 43210']]);
        $this->assertSame('+91 98765 43210', app(Settings::class)->get('phone_primary'));

        $this->tool('update_settings', ['group' => 'general', 'values' => ['tagline' => 'Morbi tiles']]);
        $this->assertSame('1', app(Settings::class)->get('lead_banner_enabled'), 'booleans not sent keep their value');
        $this->tool('update_settings', ['group' => 'general', 'values' => ['nope' => 1]], error: true);

        $post = $this->tool('create_blog_post', ['title' => 'How to choose PGVT tiles', 'body' => '<h2>Size</h2><p>Text</p>', 'tags' => ['pgvt', 'guide']])['post'];
        $this->assertSame('draft', $post['status']);
        $this->assertNotNull($post['preview_url']);
        $this->tool('update_blog_post', ['post' => $post['id'], 'status' => 'scheduled', 'published_at' => now()->addDays(3)->format('Y-m-d H:i')]);
        $this->assertSame('scheduled', BlogPost::find($post['id'])->status());
        $this->assertSame(['pgvt', 'guide'], BlogPost::find($post['id'])->tags);
        $this->tool('update_blog_post', ['post' => $post['id'], 'status' => 'published']);
        $this->assertSame('published', BlogPost::find($post['id'])->status());

        $this->tool('save_redirects', ['redirects' => [['from' => '/old-tiles', 'to' => '/products']]]);
        $this->assertSame('/products', Redirect::where('from_path', '/old-tiles')->value('to_url'));

        $this->tool('import_cities', ['csv' => "name,state\nMorbi,Gujarat\nRajkot,Gujarat"]);
        $this->assertTrue(City::where('slug', 'rajkot')->exists());
        $this->tool('update_city', ['city' => 'rajkot', 'delivery_time' => '1 day']);
        $this->assertSame('Gujarat', City::where('slug', 'rajkot')->value('state'));

        $user = $this->tool('create_user', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'role' => 'sales', 'password' => 'secret12345'])['user'];
        $this->tool('update_user', ['user' => $user['id'], 'role' => 'viewer']);
        $this->assertSame('viewer', User::find($user['id'])->role);
        $this->tool('update_user', ['user' => $this->admin->id, 'role' => 'viewer']);
        $this->assertSame('admin', $this->admin->fresh()->role, 'cannot demote yourself');
        $this->tool('delete_user', ['user' => $this->admin->id], error: true);
    }
}
