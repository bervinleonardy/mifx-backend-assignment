<?php

namespace Tests\Feature\Api;

use App\Helpers\Rounding;
use App\Jobs\TradeChunkJob;
use App\Models\Account;
use App\Models\ChunkSetting;
use App\Models\Symbol;
use App\Models\Trade;
use App\Models\TradeChunk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class TradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    protected function fakeQuote(string $symbol = 'EURUSD'): void
    {
        $response = $symbol === 'EURUSD'
            ? '{"symbols":[{"symbol":"{symbol}","date":20251217,"time":"111336","open":1.17491,"high":1.17525,"low":1.17037,"close":1.17168,"volume":,"openint":}]}'
            : '{"symbols":[{"symbol":"^NDQ","date":20251217,"time":"190259","open":23128.324,"high":23158.492,"low":22796.479,"close":22861.334,"volume":2271827001,"openint":}]}';
        
        Http::fake([
            '*' => Http::response(
                $response,
                200,
                ['Content-Type' => 'application/json']
            )
        ]);
    }

    /** @test */
    public function it_can_get_trade_list()
    {
        Trade::factory()->count(4)->create();
        $response = $this->getJson('/api/v1/trade');
        $response
            ->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Successfully',
            ])
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'current_page',
                    'data' => [
                        '*' => [
                            'account' => [
                                'id',
                                'name',
                            ],
                            'symbol' => [
                                'id',
                                'name',
                            ],
                            'trade_symbol',
                            'price',
                            'lot',
                            'total_volume',
                            'order_direction',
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
    public function it_cannot_trade_due_to_insufficient_balance()
    {
        $this->fakeQuote();
        $account = Account::factory()->create([
            'balance' => 100000,
        ]);
        Symbol::factory()->create(['name' => 'EURUSD', 'contract_size' => 100000]);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'lot' => 1.00,
        ];

        $response = $this->postJson('/api/v1/trade', $payload);
        $response
            ->assertStatus(500)
            ->assertJson([
                'status'  => 'error',
                'message' => 'You do not have sufficient balance to place this trade',
            ]);
    }

    /** @test */
    public function it_cannot_trade_due_to_invalid_symbol()
    {
        $this->fakeQuote();
        $account = Account::factory()->create([
            'balance' => 100000,
        ]);
        Symbol::factory()->create(['name' => 'USDJPY']);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'lot' => 1.00,
        ];

        $response = $this->postJson('/api/v1/trade', $payload);
        
        $response
            ->assertStatus(404)
            ->assertJson([
                'status'  => 'error',
                'message' => 'Symbol config not found',
            ]);
    }

    /** @test */
    public function it_cannot_trade_due_to_invalid_chunk_config()
    {
        $this->fakeQuote();
        $account = Account::factory()->create([
            'balance' => 100000,
        ]);
        Symbol::factory()->create(['name' => 'EURUSD', 'contract_size' => 100000]);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'lot' => 0.01,
        ];

        $response = $this->postJson('/api/v1/trade', $payload);
        $response
            ->assertStatus(404)
            ->assertJson([
                'status'  => 'error',
                'message' => 'Chunk config not found',
            ]);
    }

    /** @test */
    public function it_store_trade_validation_error()
    {
        $response = $this->postJson('/api/v1/trade', []);

        $response
            ->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors',
            ]);
    }

    /** @test */
    public function it_can_trade_without_chunks()
    {
        $this->fakeQuote();
        $account = Account::factory()->create([
            'balance' => 1000000,
        ]);
        $symbol = Symbol::factory()->create(['name' => 'EURUSD', 'contract_size' => 100000]);
        ChunkSetting::factory()->create(['account_id' => $account->id, 'symbol_id' => $symbol->id]);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'lot' => 0.01,
        ];

        $response = $this->postJson('/api/v1/trade', $payload);
        $response
            ->assertStatus(200);
    }

    /** @test */
    public function it_can_trade_with_chunks()
    {
        $this->fakeQuote();
        $account = Account::factory()->create([
            'balance' => 1000000,
        ]);
        $symbol = Symbol::factory()->create(['name' => 'EURUSD', 'contract_size' => 100000]);
        ChunkSetting::factory()->create(['account_id' => $account->id, 'symbol_id' => $symbol->id]);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'lot' => 0.01,
        ];

        $response = $this->postJson('/api/v1/trade', $payload);
        Bus::assertDispatched(TradeChunkJob::class);
        $response
            ->assertStatus(200);
    }

    /** @test */
    public function it_can_show_trade_detail()
    {
        $this->fakeQuote();
        $trade = Trade::factory()->create([
            'id' => 10,
            'symbol' => 'OIL',
        ]);

        $response = $this->getJson("/api/v1/trade/{$trade->id}");

        $response
            ->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => 'Successfully',
                'data' => [
                    'trade_symbol' => 'OIL',
                ],
            ])
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'account' => [
                        'id',
                        'name',
                    ],
                    'symbol' => [
                        'id',
                        'name',
                    ],
                    'trade_symbol',
                    'price',
                    'lot',
                    'total_volume',
                    'order_direction',
                ],
            ]);
    }

    /** @test */
    public function it_sets_order_direction_to_sell_when_lot_is_negative()
    {
        $this->fakeQuote();
        $account = Account::factory()->create([
            'balance' => 1000000,
        ]);
        $symbol = Symbol::factory()->create(['name' => 'EURUSD', 'contract_size' => 100000]);
        ChunkSetting::factory()->create(['account_id' => $account->id, 'symbol_id' => $symbol->id]);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'lot' => -0.01,
        ];
        $response = $this->postJson('/api/v1/trade', $payload);

        $response
            ->assertStatus(200)
            ->assertJson([
                'status'  => 'success',
                'message' => 'The trade has been successfully placed',
            ]);

        $this->assertDatabaseHas('trades', [
            'account_id' => $account->id,
            'symbol_id' => $symbol->id,
            'order_direction'=> 'SELL',
        ]);
    }
    
    /** @test */
    public function it_sets_order_direction_to_sell_when_lot_is_positive()
    {
        $this->fakeQuote();
        $account = Account::factory()->create([
            'balance' => 1000000,
        ]);
        $symbol = Symbol::factory()->create(['name' => 'EURUSD', 'contract_size' => 100000]);
        ChunkSetting::factory()->create(['account_id' => $account->id, 'symbol_id' => $symbol->id]);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'lot' => -0.01,
        ];
        $response = $this->postJson('/api/v1/trade', $payload);

        $response
            ->assertStatus(200)
            ->assertJson([
                'status'  => 'success',
                'message' => 'The trade has been successfully placed',
            ]);

        $this->assertDatabaseHas('trades', [
            'account_id' => $account->id,
            'symbol_id' => $symbol->id,
            'order_direction'=> 'SELL',
        ]);
    }

    /** @test */
    public function it_creates_trade_chunks_and_dispatches_jobs()
    {
        $this->fakeQuote();
        Bus::fake();
        $account = Account::factory()->create([
            'balance' => 10000000,
        ]);
        $symbol = Symbol::factory()->create(['name' => 'EURUSD', 'contract_size' => 100000]);
        ChunkSetting::factory()->create(['account_id' => $account->id, 'symbol_id' => $symbol->id]);

        $response = $this->postJson('/api/v1/trade', [
            'account_id' => $account->id,
            'symbol'     => 'EURUSD',
            'lot'        => 6.1,
        ]);

        $response->assertStatus(200);

        $tradeId = DB::table('trades')->latest('id')->value('id');
        $this->assertDatabaseHas('trade_chunks', [
            'trade_id' => $tradeId,
        ]);

        $chunks = TradeChunk::where('trade_id', $tradeId)->get();
        $this->assertTrue($chunks->count() > 0);
        Bus::assertDispatched(TradeChunkJob::class);
    }

    /** @test */
    public function test_trade_total_volume_is_rounded_correctly()
    {
        $this->fakeQuote();
        $account = Account::factory()->create([
            'balance' => 1000000,
        ]);
        $symbol = Symbol::factory()->create(['name' => 'EURUSD', 'contract_size' => 100000]);
        ChunkSetting::factory()->create(['account_id' => $account->id, 'symbol_id' => $symbol->id]);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'lot' => -0.01,
        ];
        $response = $this->postJson('/api/v1/trade', $payload);
        $response
            ->assertStatus(200)
            ->assertJson([
                'status'  => 'success',
                'message' => 'The trade has been successfully placed',
            ]);

        $this->assertDatabaseHas('trades', [
            'account_id' => $account->id,
            'symbol_id' => $symbol->id,
            'order_direction'=> 'SELL',
            'total_volume' => 1000
        ]);
    }

    /** @test */
    public function test_trade_twenty_rounding()
    {
        $this->fakeQuote('NASDAQ');
        $account = Account::factory()->create([
            'balance' => 100000000,
        ]);
        $symbol = Symbol::factory()->create(['name' => 'NASDAQ', 'contract_size' => 20, 'rounding' => Rounding::ROUNDING_TWENTY]);
        ChunkSetting::factory()->create(['account_id' => $account->id, 'symbol_id' => $symbol->id, 'volume' => 40]);

        $payload = [
            'account_id' => $account->id,
            'symbol' => 'NASDAQ',
            'lot' => 7.35,
        ];
        $response = $this->postJson('/api/v1/trade', $payload);
        $response
            ->assertStatus(200)
            ->assertJson([
                'status'  => 'success',
                'message' => 'The trade has been successfully placed',
            ]);

        $this->assertDatabaseHas('trades', [
            'account_id' => $account->id,
            'symbol_id' => $symbol->id,
            'order_direction'=> 'BUY',
            'total_volume' => 140
        ]);
    }
}
