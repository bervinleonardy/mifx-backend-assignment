<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\ChunkSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ChunkSettingTest extends TestCase
{
    use RefreshDatabase;

    protected Account $account;
    protected Symbol $symbol;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::factory()->create();
        $this->symbol  = Symbol::factory()->create();
    }

    /** @test */
    public function it_returns_paginated_account()
    {
        ChunkSetting::factory()->count(2)->create([
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
        ]);
        $response = $this->getJson('/api/v1/chunk-setting?perPage=2');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'current_page',
                    'data' => [
                        '*' => [
                            'id',
                            'account_id',
                            'symbol_id',
                            'delay',
                            'volume',
                            'created_at',
                            'updated_at',
                            'account' => [
                                'id',
                                'name',
                            ],
                            'symbol' => [
                                'id',
                                'name',
                            ],
                        ],
                    ],
                    'from',
                    'last_page',
                    'links',
                    'path',
                ],
            ]);
    }

    /** @test */
    public function it_can_search_chunk_setting_by_name()
    {
        $account = Account::factory()->create(['name' => 'Ojan']);
        ChunkSetting::factory()->count(2)->create([
            'account_id' => $account->id,
            'symbol_id' => $this->symbol->id,
        ]);
        $response = $this->getJson('/api/v1/chunk-setting?search=Oj');
        $response->assertStatus(200);
        $names = collect($response->json('data.data'))->pluck('account.name');
        $this->assertTrue($names->contains('Ojan'));
    }

    /** @test */
    public function it_can_order_chunk_setting_by_name_descending()
    {
        $response = $this->getJson('/api/v1/chunk-setting?sortBy=name&sortBy=desc');
        $response->assertStatus(200);
        $names = collect($response->json('data'))->pluck('name')->values();

        $this->assertEquals(
            $names->sortDesc()->values()->toArray(),
            $names->toArray()
        );
    }

    /** @test */
    public function it_respects_pagination_page_parameter()
    {
        ChunkSetting::factory()->count(2)->create([
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
        ]);
        $responsePage1 = $this->getJson('/api/v1/chunk-setting?per_page=2&page=1');
        $responsePage2 = $this->getJson('/api/v1/chunk-setting?per_page=2&page=2');

        $this->assertNotEquals(
            collect($responsePage1->json('data.data'))->pluck('id'),
            collect($responsePage2->json('data.data'))->pluck('id')
        );
    }

    /** @test */
    public function it_can_create_chunk_setting()
    {
        $payload = [
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
            'delay' => 5,
            'volume' => 100,
        ];

        $response = $this->postJson('/api/v1/chunk-setting', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.volume', 100);

        $this->assertDatabaseHas('chunk_settings', [
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
            'delay' => 5,
            'volume' => 100,
        ]);
    }

    /** @test */
    public function it_fails_to_create_when_required_fields_missing()
    {
        $response = $this->postJson('/api/v1/chunk-setting', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'account_id',
                'symbol_id',
                'delay',
                'volume',
            ]);
    }

    /** @test */
    public function it_fails_to_create_when_foreign_keys_invalid()
    {
        $payload = [
            'account_id' => 999,
            'symbol_id' => 999,
            'delay' => 1,
            'volume' => 10,
        ];

        $response = $this->postJson('/api/v1/chunk-setting', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'account_id',
                'symbol_id',
            ]);
    }

    /** @test */
    public function it_can_show_chunk_setting_by_id()
    {
        $ChunkSetting = ChunkSetting::factory()->create([
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
        ]);

        $response = $this->getJson("/api/v1/chunk-setting/{$ChunkSetting->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $ChunkSetting->id)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'delay',
                    'volume',
                    'account' => [
                        'id',
                        'name',
                    ],
                    'symbol' => [
                        'id',
                        'name',
                    ],
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    /** @test */
    public function it_returns_404_when_chunk_setting_not_found()
    {
        $response = $this->getJson('/api/v1/chunk-setting/9999');

        $response->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }

    /** @test */
    public function it_can_update_chunk_setting()
    {
        $ChunkSetting = ChunkSetting::factory()->create([
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
            'delay' => 1,
            'volume' => 10,
        ]);

        $payload = [
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
            'delay' => 10,
            'volume' => 200,
        ];

        $response = $this->putJson("/api/v1/chunk-setting/{$ChunkSetting->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.delay', 10)
            ->assertJsonPath('data.volume', 200);

        $this->assertDatabaseHas('chunk_settings', [
            'id' => $ChunkSetting->id,
            'delay' => 10,
            'volume' => 200,
        ]);
    }

    /** @test */
    public function it_fails_to_update_when_required_fields_missing()
    {
        $ChunkSetting = ChunkSetting::factory()->create([
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
        ]);

        $response = $this->putJson("/api/v1/chunk-setting/{$ChunkSetting->id}", [
            'delay' => 5,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'account_id',
                'symbol_id',
                'volume',
            ]);
    }

    /** @test */
    public function it_can_delete_chunk_setting()
    {
        $ChunkSetting = ChunkSetting::factory()->create([
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
        ]);

        $response = $this->deleteJson("/api/v1/chunk-setting/{$ChunkSetting->id}");

        $response->assertOk()
            ->assertJsonPath('data', 'ok');

        $this->assertDatabaseMissing('chunk_settings', [
            'id' => $ChunkSetting->id,
        ]);
    }

    /** @test */
    public function it_returns_404_when_deleting_non_existing_chunk_setting()
    {
        $response = $this->deleteJson('/api/v1/chunk-setting/9999');

        $response->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }

    /** @test */
    public function chunk_setting_has_chunk_setting_and_symbol_relation()
    {
        $ChunkSetting = ChunkSetting::factory()->create([
            'account_id' => $this->account->id,
            'symbol_id' => $this->symbol->id,
        ]);

        $this->assertNotNull($ChunkSetting->account);
        $this->assertNotNull($ChunkSetting->symbol);

        $this->assertEquals($this->account->id, $ChunkSetting->account->id);
        $this->assertEquals($this->symbol->id, $ChunkSetting->symbol->id);
    }
}
