<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_client-ip', fn () => request()->ip());
});

function clientIp(string $connectingFrom): string
{
    return test()
        ->withServerVariables(['REMOTE_ADDR' => $connectingFrom])
        ->get('/_client-ip', ['X-Forwarded-For' => '198.51.100.7'])
        ->getContent();
}

it('ignores forwarded addresses from a public client', function () {
    expect(clientIp('203.0.113.9'))->toBe('203.0.113.9');
});

it('believes a proxy on a private network by default', function () {
    expect(clientIp('172.18.0.2'))->toBe('198.51.100.7');
});

it('only believes the configured proxies', function () {
    config(['trustedproxy.proxies' => '10.0.0.5']);

    expect(clientIp('10.0.0.5'))->toBe('198.51.100.7')
        ->and(clientIp('172.18.0.2'))->toBe('172.18.0.2');
});
