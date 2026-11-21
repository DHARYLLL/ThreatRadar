<?php

namespace App\Services\Scanner;

use InvalidArgumentException;

class UrlValidationService
{
    /**
     * Normalize a user-submitted URL and enforce strict SSRF guards.
     *
     * @return array{
     *     submitted_url: string,
     *     normalized_url: string,
     *     scheme: string,
     *     domain: string,
     *     port: int|null,
     *     resolved_ip: string|null
     * }
     */
    public function normalizeAndValidate(string $rawUrl, bool $resolveDns = true): array
    {
        $trimmed = trim($rawUrl);

        if ($trimmed === '') {
            throw new InvalidArgumentException('Please enter a website URL to scan.');
        }

        if (! preg_match('#^[a-zA-Z][a-zA-Z0-9+\-.]*://#', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $parts = parse_url($trimmed);

        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('The provided URL is not a valid website address.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Only HTTP and HTTPS website URLs are supported.');
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if ($this->isBlockedHostname($host)) {
            throw new InvalidArgumentException('Scanning localhost, internal, or reserved hostnames is blocked by SSRF protection.');
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : null;
        if ($port !== null && ! in_array($port, [80, 443, 8080, 8443], true)) {
            throw new InvalidArgumentException('Scanning non-standard network ports is blocked by SSRF protection.');
        }

        $resolvedIp = null;

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! $this->isPublicIp($host)) {
                throw new InvalidArgumentException('Scanning private, loopback, or reserved IP addresses is blocked by SSRF protection.');
            }
            $resolvedIp = $host;
        } elseif ($resolveDns) {
            $ips = @gethostbynamel($host);
            if (is_array($ips) && count($ips) > 0) {
                foreach ($ips as $ip) {
                    if (! $this->isPublicIp($ip)) {
                        throw new InvalidArgumentException('Target domain resolves to a private, loopback, or reserved IP address (SSRF protection).');
                    }
                }
                $resolvedIp = $ips[0];
            }
        }

        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        }
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';
        $portSegment = ($port !== null && ! (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443)))
            ? ':'.$port
            : '';

        $normalizedUrl = sprintf('%s://%s%s%s%s', $scheme, $host, $portSegment, $path, $query);

        return [
            'submitted_url' => $rawUrl,
            'normalized_url' => $normalizedUrl,
            'scheme' => $scheme,
            'domain' => $host,
            'port' => $port,
            'resolved_ip' => $resolvedIp,
        ];
    }

    public function isBlockedHostname(string $host): bool
    {
        if (in_array($host, ['localhost', 'localhost.localdomain', 'ip6-localhost', 'ip6-loopback'], true)) {
            return true;
        }

        foreach (['.localhost', '.local', '.internal', '.intranet', '.corp', '.home', '.lan'] as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }

    public function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
