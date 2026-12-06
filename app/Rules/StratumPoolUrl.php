<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts only  stratum+tcp://host:port  or  stratum+ssl://host:port.
 *
 * A bare regex such as ^stratum\+(tcp|ssl):// is not enough: it would accept
 * "stratum+tcp://" followed by whitespace, newlines or arbitrary junk. We
 * therefore (1) restrict to printable non-space ASCII, (2) parse the URL and
 * (3) validate scheme, host, port and absence of credentials/path/query.
 */
class StratumPoolUrl implements ValidationRule
{
    private const HOSTNAME = '/\A(?=.{1,253}\z)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\z/i';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid($value)) {
            $fail('The :attribute must look like stratum+tcp://host:port or stratum+ssl://host:port.');
        }
    }

    public static function isValid(mixed $value): bool
    {
        if (! is_string($value) || strlen($value) > 255) {
            return false;
        }

        // \z (not $) so a trailing newline cannot slip through; no spaces/control chars/non-ASCII.
        if (! preg_match('/\Astratum\+(tcp|ssl):\/\/[\x21-\x7E]+\z/', $value)) {
            return false;
        }

        $parts = parse_url($value);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'], $parts['port'])) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return false;
        }

        if (isset($parts['path']) && $parts['path'] !== '/') {
            return false;
        }

        if ($parts['port'] < 1 || $parts['port'] > 65535) {
            return false;
        }

        $host = $parts['host'];
        $bareHost = trim($host, '[]'); // IPv6 literals are bracketed

        return filter_var($bareHost, FILTER_VALIDATE_IP) !== false
            || preg_match(self::HOSTNAME, $host) === 1;
    }
}
