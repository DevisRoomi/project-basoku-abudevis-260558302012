<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if ($this->app->configurationIsCached() || config('database.default') !== 'sqlite') {
            $this->fail(
                'DIBATALKAN demi keamanan data: config Laravel sedang ter-cache atau koneksi DB bukan sqlite :memory:. '.
                'Jalankan `php artisan config:clear` atau gunakan `composer test`.'
            );
        }
    }
}
