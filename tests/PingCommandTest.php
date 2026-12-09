<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Tests;

use Sureformation\Laravel\Facades\Sureformation;
use Sureformation\Laravel\Testing\SureformationFake;

class PingCommandTest extends TestCase
{
    public function test_ping_prints_the_environment_and_partner(): void
    {
        $fake = Sureformation::fake([['id' => 'ptn_1', 'name' => 'Acme Agency', 'environment' => 'test', 'markets' => [['market' => 'uk', 'currency' => 'GBP']], 'key' => ['scopes' => ['formations:write']]]]);

        $this->artisan('sureformation:ping')
            ->expectsOutputToContain('Sure Formation is reachable')
            ->expectsOutputToContain('Acme Agency')
            ->assertSuccessful();

        $fake->assertSentCount(1);
        $fake->assertSent(fn ($request) => $request->getMethod() === 'GET' && str_ends_with($request->getUri()->getPath(), '/partner'));
    }

    public function test_ping_fails_when_the_api_rejects_the_key(): void
    {
        Sureformation::fake([SureformationFake::problem(401, 'unauthenticated', 'A valid API key is required.')]);

        $this->artisan('sureformation:ping')->expectsOutputToContain('A valid API key is required')->assertFailed();
    }
}
