<?php

use Moe\Finance\Contracts\WalletManagerInterface;
use Moe\Marketing\Models\CommissionLedger;
use Moe\Marketing\Services\CommissionService;
use Moe\Marketing\Tests\Stubs\Order;
use Moe\Marketing\Tests\Stubs\User;

function makeMarketingUser(array $attributes = []): User
{
    return User::create(array_merge([
        'name' => 'Marketing',
        'email' => 'marketing-' . uniqid() . '@test.com',
        'password' => bcrypt('secret'),
    ], $attributes));
}

it('releases due commission into the marketing wallet through the wallet contract', function () {
    $marketing = makeMarketingUser();

    $ledger = CommissionLedger::create([
        'marketing_user_id' => $marketing->id,
        'customer_user_id' => $marketing->id,
        'order_id' => 1001,
        'rate' => 10,
        'gross_amount' => 50000,
        'cost_amount' => 30000,
        'discount_amount' => 0,
        'gross_profit' => 20000,
        'commission_amount' => 2000,
        'status' => CommissionLedger::STATUS_ON_HOLD,
        'hold_release_at' => now()->subDay(),
    ]);

    $released = app(CommissionService::class)->releaseDue();

    expect($released)->toBe(1);
    expect($ledger->fresh()->status)->toBe(CommissionLedger::STATUS_RELEASED);
    expect(app(WalletManagerInterface::class)->walletFor($marketing)->getBalance())->toEqual(2000.0);
});

it('reverses a released commission by debiting the marketing wallet through the contract', function () {
    $marketing = makeMarketingUser();
    $wallet = app(WalletManagerInterface::class)->walletFor($marketing);
    $wallet->credit(2000, 'commission_credit', 'Initial commission');

    $ledger = CommissionLedger::create([
        'marketing_user_id' => $marketing->id,
        'customer_user_id' => $marketing->id,
        'order_id' => 2002,
        'rate' => 10,
        'gross_amount' => 50000,
        'cost_amount' => 30000,
        'discount_amount' => 0,
        'gross_profit' => 20000,
        'commission_amount' => 2000,
        'status' => CommissionLedger::STATUS_RELEASED,
        'released_at' => now()->subDay(),
    ]);

    $order = new Order(['id' => 2002]);
    $reversed = app(CommissionService::class)->reverse($order, 'order_refunded');

    expect($reversed->status)->toBe(CommissionLedger::STATUS_REVERSED);
    expect($wallet->getBalance())->toEqual(0.0);
});

it('allows the marketing wallet to go negative when reversing a released commission', function () {
    $marketing = makeMarketingUser();
    $wallet = app(WalletManagerInterface::class)->walletFor($marketing);
    $wallet->credit(500, 'commission_credit', 'Partial balance');

    $ledger = CommissionLedger::create([
        'marketing_user_id' => $marketing->id,
        'customer_user_id' => $marketing->id,
        'order_id' => 3003,
        'rate' => 10,
        'gross_amount' => 50000,
        'cost_amount' => 30000,
        'discount_amount' => 0,
        'gross_profit' => 20000,
        'commission_amount' => 2000,
        'status' => CommissionLedger::STATUS_RELEASED,
        'released_at' => now()->subDay(),
    ]);

    $order = new Order(['id' => 3003]);
    app(CommissionService::class)->reverse($order, 'order_refunded');

    expect($ledger->fresh()->status)->toBe(CommissionLedger::STATUS_REVERSED);
    expect($wallet->getBalance())->toEqual(-1500.0);
});
