<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidStratumUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) > 512 ||
            ! preg_match('~\Astratum\+(?:tcp|ssl)://(\[[a-f0-9:.]+\]|[a-z0-9.-]+):([0-9]{1,5})\z~iD', $value, $parts) ||
            (int) $parts[2] < 1 || (int) $parts[2] > 65535 || ! $this->validHost($parts[1])) {
            $fail('Enter a Stratum TCP or SSL URL with a valid host and explicit port.');
        }
    }

    private function validHost(string $host): bool
    {
        if ($host[0] === '[') {
            return filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return true;
        }

        // Numeric final labels can be interpreted as legacy IPv4 representations.
        return strlen($host) <= 253 && ! str_ends_with($host, '.') &&
            ! preg_match('/(?:^|\.)(?:[0-9]+|0x[a-f0-9]+)$/i', $host) &&
            filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
