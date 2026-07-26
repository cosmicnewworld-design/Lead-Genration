<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\EnsureActiveSubscription;
use App\Models\User;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class EnsureActiveSubscriptionTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_redirects_to_billing_when_not_subscribed_and_no_grace_period(): void
    {
        $user = Mockery::mock(User::class);
        $user->shouldReceive('subscription')->once()->with('default')->andReturn(null);
        $user->shouldReceive('subscribed')->once()->with('default')->andReturn(false);

        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(static fn () => $user);

        $middleware = new EnsureActiveSubscription();
        $response = $middleware->handle($request, static fn () => response('ok'));

        $this->assertTrue($response->isRedirect(route('billing.index')));
    }

    public function test_allows_request_when_subscribed(): void
    {
        $user = Mockery::mock(User::class);
        $user->shouldReceive('subscription')->once()->with('default')->andReturn(null);
        $user->shouldReceive('subscribed')->once()->with('default')->andReturn(true);

        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(static fn () => $user);

        $middleware = new EnsureActiveSubscription();
        $response = $middleware->handle($request, static fn () => response('ok', 200));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ok', $response->getContent());
    }

    public function test_allows_request_on_grace_period_when_not_subscribed(): void
    {
        $subscription = Mockery::mock();
        $subscription->shouldReceive('onGracePeriod')->once()->andReturn(true);

        $user = Mockery::mock(User::class);
        $user->shouldReceive('subscription')->once()->with('default')->andReturn($subscription);
        $user->shouldReceive('subscribed')->once()->with('default')->andReturn(false);

        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(static fn () => $user);

        $middleware = new EnsureActiveSubscription();
        $response = $middleware->handle($request, static fn () => response('grace', 200));

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_redirects_unauthenticated_user_to_login(): void
    {
        $request = Request::create('/dashboard', 'GET');
        $request->setUserResolver(static fn () => null);

        $middleware = new EnsureActiveSubscription();
        $response = $middleware->handle($request, static fn () => response('ok'));

        $this->assertTrue($response->isRedirect(route('login')));
    }
}
