<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Symbol;
use App\Helpers\Rounding;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SymbolTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_list_symbols()
    {
        Symbol::factory()->count(4)->create();

        $response = $this->getJson('/api/v1/symbol');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'contract_size',
                            'rounding',
                            'created_at',
                            'updated_at',
                        ],
                    ],
                ],
            ]);
    }

    /** @test */
    public function it_can_create_symbol()
    {
        $payload = [
            'name' => 'XAUUSD',
            'contract_size' => 100,
            'rounding' => Rounding::ROUNDING_UNIT,
        ];

        $response = $this->postJson('/api/v1/symbol', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'XAUUSD');

        $this->assertDatabaseHas('symbols', [
            'name' => 'XAUUSD',
            'contract_size' => 100,
        ]);
    }

    /** @test */
    public function it_fails_to_create_symbol_when_required_fields_missing()
    {
        $response = $this->postJson('/api/v1/symbol', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'contract_size',
                'rounding',
            ]);
    }

    /** @test */
    public function it_fails_to_create_symbol_when_name_is_not_unique()
    {
        Symbol::factory()->create([
            'name' => 'EURUSD',
        ]);

        $payload = [
            'name' => 'EURUSD',
            'contract_size' => 100,
            'rounding' => Rounding::ROUNDING_UNIT,
        ];

        $response = $this->postJson('/api/v1/symbol', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    /** @test */
    public function it_can_show_symbol_detail()
    {
        $symbol = Symbol::factory()->create();

        $response = $this->getJson("/api/v1/symbol/{$symbol->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $symbol->id);
    }

    /** @test */
    public function it_returns_404_when_showing_non_existing_symbol()
    {
        $response = $this->getJson('/api/v1/symbol/9999');

        $response->assertJsonPath('status', 'error');;
    }

    /** @test */
    public function it_can_update_symbol()
    {
        $symbol = Symbol::factory()->create([
            'name' => 'USDJPY',
        ]);

        $payload = [
            'name' => 'USDJPY',
            'contract_size' => 200,
            'rounding' => Rounding::ROUNDING_TENS,
        ];

        $response = $this->putJson("/api/v1/symbol/{$symbol->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.contract_size', 200)
            ->assertJsonPath('data.rounding', Rounding::ROUNDING_TENS);

        $this->assertDatabaseHas('symbols', [
            'id' => $symbol->id,
            'contract_size' => 200,
        ]);
    }

    /** @test */
    public function it_fails_to_update_when_required_fields_missing()
    {
        $symbol = Symbol::factory()->create();

        $response = $this->putJson("/api/v1/symbol/{$symbol->id}", [
            'name' => 'GBPUSD',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'contract_size',
                'rounding',
            ]);
    }

    /** @test */
    public function it_fails_to_update_when_name_is_not_unique()
    {
        Symbol::factory()->create(['name' => 'AUDUSD']);
        $symbol = Symbol::factory()->create(['name' => 'NZDUSD']);

        $payload = [
            'name' => 'AUDUSD',
            'contract_size' => 100,
            'rounding' => Rounding::ROUNDING_UNIT,
        ];

        $response = $this->putJson("/api/v1/symbol/{$symbol->id}", $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    /** @test */
    public function it_returns_404_when_updating_non_existing_symbol()
    {
        $payload = [
            'name' => 'USDCAD',
            'contract_size' => 100,
            'rounding' => Rounding::ROUNDING_UNIT,
        ];

        $response = $this->putJson('/api/v1/symbol/9999', $payload);

        $response->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }

    /** @test */
    public function it_can_delete_symbol()
    {
        $symbol = Symbol::factory()->create();

        $response = $this->deleteJson("/api/v1/symbol/{$symbol->id}");

        $response->assertOk()
            ->assertJsonPath('data', 'ok');

        $this->assertDatabaseMissing('symbols', [
            'id' => $symbol->id,
        ]);
    }

    /** @test */
    public function it_returns_404_when_deleting_non_existing_symbol()
    {
        $response = $this->deleteJson('/api/v1/symbol/9999');

        $response->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }
}
