<?php

namespace Tests;

use App\Services\TwoStepSignIn;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Sign in as someone who, if they are an admin, has also entered their two-step code.
     */
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        parent::actingAs($user, $guard);
        $this->startSession();
        $this->app->make(TwoStepSignIn::class)->markPassed($this->app['session']->driver(), $user);

        return $this;
    }
}
