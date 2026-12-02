<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $air = Category::create(['name' => 'Air-Purifying', 'slug' => 'air-purifying', 'icon' => '🌬️']);
        Product::create(['category_id' => $air->id, 'name' => 'Snake Plant (Sansevieria)', 'price' => 450, 'stock_quantity' => 10, 'status' => 'active', 'light' => 'Low to Bright', 'water' => 'Bi-weekly', 'difficulty' => 'Very Easy', 'is_featured' => true]);
        Product::create(['category_id' => $air->id, 'name' => 'Spider Plant', 'price' => 300, 'stock_quantity' => 10, 'status' => 'active', 'light' => 'Indirect', 'water' => 'Weekly', 'difficulty' => 'Easy']);
    }

    public function test_offline_chat_recommends_catalog_products(): void
    {
        config(['services.ai.api_key' => null]);

        $this->postJson('/ai/chat', ['message' => 'suggest an easy plant for a dark bedroom'])
            ->assertOk()
            ->assertJsonPath('source', 'offline')
            ->assertJsonPath('products.0.name', 'Snake Plant (Sansevieria)');
    }

    public function test_offline_chat_answers_pet_question_about_current_product(): void
    {
        config(['services.ai.api_key' => null]);

        $res = $this->postJson('/ai/chat', ['message' => 'is it safe for my cat?', 'product' => 'spider-plant'])->assertOk();
        $this->assertStringContainsString('non-toxic', $res->json('reply'));
    }

    public function test_chat_uses_llm_with_catalog_context_when_configured(): void
    {
        config(['services.ai.api_key' => 'test-key', 'services.ai.base_url' => 'https://llm.test/v1']);
        Http::fake(['llm.test/*' => Http::response(['choices' => [['message' => ['content' => 'Try the [Snake Plant (Sansevieria)](/products/snake-plant-sansevieria)!']]]])]);

        $this->postJson('/ai/chat', ['message' => 'low light plant?'])
            ->assertOk()
            ->assertJsonPath('source', 'llm')
            ->assertJsonPath('products.0.name', 'Snake Plant (Sansevieria)');

        Http::assertSent(fn ($req) => str_contains($req['messages'][0]['content'], 'Snake Plant (Sansevieria) | Rs. 450')
            && $req->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_chat_falls_back_to_offline_when_llm_fails(): void
    {
        config(['services.ai.api_key' => 'test-key', 'services.ai.base_url' => 'https://llm.test/v1']);
        Http::fake(['llm.test/*' => Http::response('rate limited', 429)]);

        $this->postJson('/ai/chat', ['message' => 'how long does delivery take?'])
            ->assertOk()->assertJsonPath('source', 'offline');
    }

    public function test_chat_shows_only_own_orders(): void
    {
        config(['services.ai.api_key' => null]);
        $this->postJson('/ai/chat', ['message' => 'where is my order'])->assertOk()->assertJsonFragment(['source' => 'offline']);
        $this->actingAs(User::factory()->create())->postJson('/ai/chat', ['message' => 'where is my order'])
            ->assertOk()->assertJsonPath('reply', fn ($r) => str_contains($r, "couldn't find any matching orders"));
    }

    public function test_plant_finder_ranks_and_validates(): void
    {
        $this->postJson('/plant-finder', ['light' => 'low', 'care' => 'minimal', 'space' => 'any', 'goal' => 'easy', 'pets' => 'no'])
            ->assertOk()->assertJsonPath('matches.0.card.name', 'Snake Plant (Sansevieria)');

        $this->postJson('/plant-finder', ['light' => 'nope'])->assertStatus(422);
    }

    public function test_plant_doctor_offline_diagnosis(): void
    {
        config(['services.ai.api_key' => null]);
        $this->postJson('/plant-doctor', ['symptoms' => 'mushy black stem and the soil smells'])
            ->assertOk()
            ->assertJsonPath('diagnosis.issues.0.name', 'Root rot')
            ->assertJsonPath('diagnosis.urgency', 'high');
    }

    public function test_admin_description_requires_admin(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/admin/ai/description', ['name' => 'Fern'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->postJson('/admin/ai/description', ['name' => 'Fern', 'difficulty' => 'Easy'])
            ->assertOk()->assertJsonStructure(['description', 'source']);
    }
}
