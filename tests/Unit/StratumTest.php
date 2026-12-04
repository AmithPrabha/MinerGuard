<?php

namespace Tests\Unit;

use App\Rules\ValidStratumUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StratumTest extends TestCase
{
    public static function examples(): iterable
    {
        foreach (['pool.example.com:3333', '192.168.1.100:1', '[2001:db8::1]:65535', 'pool:443'] as $host) {
            yield $host => ['Stratum+SSL://'.$host, true];
        }
        foreach (['pool', 'pool:0', 'pool:65536', 'user@pool:80', 'pool:80?q', 'pool:80#x', 'pool:80/path', 'pool:80/', 'pool:80\\', '%70ool:80', '[::1:443', '::1:443', '-bad:80', 'a..b:80', '1.2.3.999:80', '127.1:80', '0177.0.0.1:80', '0x7f000001:80', 'pool:80 ', "pool:80\n", '[127.0.0.1]:80', 'pool:+80'] as $host) {
            yield $host => ['stratum+tcp://'.$host, false];
        }
        yield ['http://pool:80', false];
        yield [str_repeat('a', 513), false];
        yield [null, false];
    }

    #[DataProvider('examples')]
    public function test_entire_authority(mixed $value, bool $expected): void
    {
        $valid = true;
        (new ValidStratumUrl)->validate('pool_url', $value, function () use (&$valid) {
            $valid = false;
        });
        self::assertSame($expected, $valid);
    }
}
