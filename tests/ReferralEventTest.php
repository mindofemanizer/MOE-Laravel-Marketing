<?php

use Illuminate\Support\Facades\Event;
use Moe\Marketing\Events\AttributionAssigned;
use Moe\Marketing\Events\AttributionTransferred;
use Moe\Marketing\Services\ReferralService;
use Moe\Marketing\Tests\Stubs\User;

function makeReferralUser(array $attributes = []): User
{
    return User::create(array_merge([
        'name' => 'Referral User',
        'email' => 'referral-' . uniqid() . '@test.com',
        'password' => bcrypt('secret'),
    ], $attributes));
}

it('dispatches AttributionAssigned when attributing a customer', function () {
    $customer = makeReferralUser();
    $marketing = makeReferralUser(['role' => 'marketing']);

    Event::fake([AttributionAssigned::class]);

    $result = app(ReferralService::class)->attribute($customer->id, $marketing->id, 'link');

    expect($result)->toBeTrue();

    Event::assertDispatched(AttributionAssigned::class, function (AttributionAssigned $event) use ($customer, $marketing) {
        return $event->customerUserId === $customer->id
            && $event->marketingUserId === $marketing->id
            && $event->source === 'link';
    });
});

it('dispatches AttributionTransferred when transferring a customer', function () {
    $marketingA = makeReferralUser(['role' => 'marketing']);
    $marketingB = makeReferralUser(['role' => 'marketing']);
    $customer = makeReferralUser(['referred_by_user_id' => $marketingA->id]);

    Event::fake([AttributionTransferred::class]);

    app(ReferralService::class)->transferAttribution($customer->id, $marketingB->id, 'reassign');

    Event::assertDispatched(AttributionTransferred::class, function (AttributionTransferred $event) use ($customer, $marketingA, $marketingB) {
        return $event->customerUserId === $customer->id
            && $event->fromMarketingUserId === $marketingA->id
            && $event->toMarketingUserId === $marketingB->id
            && $event->notes === 'reassign';
    });

    expect($customer->fresh()->referred_by_user_id)->toBe($marketingB->id);
});
