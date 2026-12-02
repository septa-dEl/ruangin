<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Middleware auth.session menyimpan hash sandi pengguna pertama di sesi. Di browser tiap
     * pengguna punya sesi sendiri; di tes satu sesi dipakai bergantian, jadi bersihkan saat ganti.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        $current = $this->app['auth']->guard($guard)->user();
        if ($current && $current->getAuthIdentifier() !== $user->getAuthIdentifier()) {
            $this->flushSession();
        }

        return parent::actingAs($user, $guard);
    }
}
