<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected Account $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = Account::factory()->create();
    }

    /** @test */
    public function it_returns_paginated_account()
    {
        $response = $this->getJson('/api/v1/account?perPage=2');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'balance',
                            'created_at',
                            'updated_at',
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
    public function it_can_search_account_by_name()
    {
        Account::factory()->create(['name' => 'Ojan']);
        $response = $this->getJson('/api/v1/account?search=Oj');
        $response->assertStatus(200);
        $names = collect($response->json('data.data'))->pluck('name');
        $this->assertTrue($names->contains('Ojan'));
    }

    /** @test */
    public function it_can_order_account_by_name_descending()
    {
        $response = $this->getJson('/api/v1/account?sortBy=name&sortBy=desc');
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
        $responsePage1 = $this->getJson('/api/v1/account?per_page=2&page=1');
        $responsePage2 = $this->getJson('/api/v1/account?per_page=2&page=2');

        $this->assertNotEquals(
            collect($responsePage1->json('data.data'))->pluck('id'),
            collect($responsePage2->json('data.data'))->pluck('id')
        );
    }

    /** @test */
    public function it_can_create_account()
    {
        $payload = [
            'name' => 'Main Account',
            'balance' => 100000,
        ];

        $response = $this->postJson('/api/v1/account', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Main Account')
            ->assertJsonPath('data.balance', 100000);

        $this->assertDatabaseHas('accounts', [
            'name' => 'Main Account',
            'balance' => 100000,
        ]);
    }

    /** @test */
    public function it_fails_to_create_account_when_required_fields_missing()
    {
        $response = $this->postJson('/api/v1/account', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'balance',
            ]);
    }

    /** @test */
    public function it_fails_to_create_account_when_name_exceeds_max_length()
    {
        $payload = [
            'name' => str_repeat('A', 26), // > max:25
            'balance' => 10000,
        ];

        $response = $this->postJson('/api/v1/account', $payload);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }


    /** @test */
    public function it_can_show_account_detail()
    {
        $response = $this->getJson("/api/v1/account/{$this->account->id}");
        $response->assertOk()
            ->assertJsonPath('data.id', $this->account->id);
    }

    /** @test */
    public function it_returns_404_when_showing_non_existing_account()
    {
        $response = $this->getJson('/api/v1/account/9999');
        $response->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }

    /** @test */
    public function it_can_update_account()
    {
        $account = Account::factory()->create([
            'balance' => 50000,
        ]);

        $payload = [
            'name' => 'Updated Account',
            'balance' => 75000,
        ];

        $response = $this->putJson("/api/v1/account/{$account->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Account')
            ->assertJsonPath('data.balance', 75000);

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'balance' => 75000,
        ]);
    }

    /** @test */
    public function it_fails_to_update_when_required_fields_missing()
    {
        $account = $this->account;
        $response = $this->putJson("/api/v1/account/{$account->id}", [
            'name' => 'Only Name',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'balance',
            ]);
    }

    /** @test */
    public function it_returns_404_when_updating_non_existing_account()
    {
        $payload = [
            'name' => 'Ghost Account',
            'balance' => 1000,
        ];

        $response = $this->putJson('/api/v1/account/9999', $payload);

        $response->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }

    /** @test */
    public function it_can_delete_account()
    {
        $account = $this->account;
        $response = $this->deleteJson("/api/v1/account/{$account->id}");
        $response->assertOk()
            ->assertJsonPath('data', 'ok');

        $this->assertDatabaseMissing('accounts', [
            'id' => $account->id,
        ]);
    }

    /** @test */
    public function it_returns_404_when_deleting_non_existing_account()
    {
        $response = $this->deleteJson('/api/v1/account/9999');
        $response->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }
}
