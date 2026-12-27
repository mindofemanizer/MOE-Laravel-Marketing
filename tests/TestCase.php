<?php

namespace Moe\Marketing\Tests;

use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            \Moe\Finance\FinanceServiceProvider::class,
            \Moe\Marketing\MarketingServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('marketing.models.user', \Moe\Marketing\Tests\Stubs\User::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! \Illuminate\Support\Facades\Schema::hasTable('users')) {
            \Illuminate\Support\Facades\Schema::create('users', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->string('role')->default('customer');
                $table->boolean('is_active')->default(true);
                $table->string('referral_slug')->nullable();
                $table->unsignedBigInteger('referred_by_user_id')->nullable();
                $table->string('attribution_source')->nullable();
                $table->timestamp('attributed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('commerce_orders')) {
            \Illuminate\Support\Facades\Schema::create('commerce_orders', function ($table) {
                $table->id();
                $table->timestamps();
            });
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('commerce_order_items')) {
            \Illuminate\Support\Facades\Schema::create('commerce_order_items', function ($table) {
                $table->id();
                $table->timestamps();
            });
        }

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        $financeMigrations = dirname(
            (new \ReflectionClass(\Moe\Finance\FinanceServiceProvider::class))->getFileName(),
            2
        ) . '/database/migrations';

        $this->loadMigrationsFrom($financeMigrations);
    }
}
