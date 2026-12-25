<?php

namespace Tests\Feature\Server;

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProxyTest extends TestCase
{
    private function kunjungi(): TestResponse
    {
        Route::get('/_proxy', fn () => ['url' => url('/masuk'), 'ip' => request()->ip(), 'aman' => request()->isSecure()]);

        return $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])->getJson('http://ruangan.test/_proxy', [
            'X-Forwarded-For' => '203.0.113.7',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'palsu.test',
        ]);
    }

    public function test_header_proxy_diabaikan_jika_tidak_diatur(): void
    {
        config(['trustedproxy.proxies' => null]);

        $this->kunjungi()->assertExactJson(['url' => 'http://ruangan.test/masuk', 'ip' => '10.0.0.5', 'aman' => false]);
    }

    public function test_https_dan_alamat_pengunjung_terbaca_di_belakang_proxy(): void
    {
        config(['trustedproxy.proxies' => '*']);

        $this->kunjungi()->assertExactJson(['url' => 'https://ruangan.test/masuk', 'ip' => '203.0.113.7', 'aman' => true]);
    }
}
