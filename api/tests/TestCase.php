<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Het beheer (guard web) en het bedrijfsportaal (guard company) hebben elk een eigen login.
     * In tests is "ingelogd" zonder guard voor allebei, zodat tests niet hoeven te weten welk paneel.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($guard === null) {
            $this->app['auth']->guard('company')->setUser($user);
        }

        return parent::actingAs($user, $guard);
    }

    //
}
