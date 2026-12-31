<?php

declare(strict_types=1);

namespace App\Libraries;

final class ExternalUrlGuard
{
    /**
     * Vérifie qu'une URL HTTP(S) pointe vers une destination locale.
     *
     * Cette méthode autorise uniquement l'enregistrement de liens locaux.
     * Elle ne doit jamais autoriser une requête serveur vers cette destination.
     */
    public static function isLocalHttpUrl(string $url): bool
    {
        if ('' === $url || strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
        if (!in_array($scheme, ['http', 'https'], true)
            || '' === $host
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return false;
        }

        $ipHost = trim($host, '[]');
        if (false !== filter_var($ipHost, FILTER_VALIDATE_IP)) {
            return false === filter_var(
                $ipHost,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            );
        }

        return 'localhost' === $host
            || str_ends_with($host, '.localhost')
            || (bool) preg_match('/\\.(?:local|localdomain|lan|internal|intranet|test)$/i', $host);
    }

    public static function isPublicHttpUrl(string $url): bool
    {
        if ('' === $url || strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
        if (!in_array($scheme, ['http', 'https'], true) || '' === $host || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $port = $parts['port'] ?? null;
        if (null !== $port && 80 !== (int) $port && 443 !== (int) $port) {
            return false;
        }

        $ipHost = trim($host, '[]');
        if (false !== filter_var($ipHost, FILTER_VALIDATE_IP)) {
            return false !== filter_var(
                $ipHost,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            );
        }

        if (!str_contains($host, '.')) {
            return false;
        }

        return !preg_match('/\.(?:localhost|local|localdomain|lan|internal|intranet|test)$/i', $host);
    }

    /**
     * Resolve the destination once and pin cURL to those addresses so DNS cannot
     * change between validation and connection.
     *
     * @return null|array<int, list<string>>|array{}
     */
    public static function pinnedPublicRequestOptions(string $url): ?array
    {
        if (!self::isPublicHttpUrl($url)) {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }

        $host = trim((string) ($parts['host'] ?? ''), '[]');
        if (false !== filter_var($host, FILTER_VALIDATE_IP)) {
            return [];
        }

        if (!defined('CURLOPT_RESOLVE') || !function_exists('dns_get_record')) {
            return null;
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (!is_array($records) || [] === $records) {
            return null;
        }

        $addresses = [];
        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if (!is_string($address)) {
                continue;
            }

            if (false === filter_var(
                $address,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            )) {
                return null;
            }

            $addresses[$address] = $address;
        }

        if ([] === $addresses) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
        $port = (int) ($parts['port'] ?? ('https' === $scheme ? 443 : 80));
        $resolve = [];
        foreach ($addresses as $address) {
            $curlAddress = str_contains($address, ':') ? '['.$address.']' : $address;
            $resolve[] = $curlAddress;
        }

        return [constant('CURLOPT_RESOLVE') => [$host.':'.$port.':'.implode(',', $resolve)]];
    }

    /**
     * Fetch a public URL without redirects, proxies, or unbounded response bodies.
     * DNS is resolved once and pinned to the validated public addresses.
     *
     * @param list<string> $headers
     *
     * @return null|array{status: int, body: string}
     */
    public static function fetchPublicHttpUrl(
        string $url,
        int $timeoutSeconds = 3,
        array $headers = [],
        string $userAgent = 'TitissSpace/1.0',
        int $maxBodyBytes = 2097152,
    ): ?array {
        $pinnedOptions = self::pinnedPublicRequestOptions($url);
        if (null === $pinnedOptions || !function_exists('curl_init')) {
            return null;
        }

        $requestHeaders = [];
        foreach ($headers as $header) {
            if (!is_string($header) || preg_match('/[\r\n]/', $header)) {
                return null;
            }
            $requestHeaders[] = $header;
        }

        $body = '';
        $handle = curl_init();
        if (false === $handle) {
            return null;
        }

        try {
            $curlOptions = [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_CONNECTTIMEOUT_MS => max(100, $timeoutSeconds * 1000),
                CURLOPT_TIMEOUT_MS => max(100, $timeoutSeconds * 1000),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_NOSIGNAL => true,
                CURLOPT_FRESH_CONNECT => true,
                CURLOPT_PROXY => '',
                CURLOPT_USERAGENT => $userAgent,
                CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, $maxBodyBytes): int {
                    if (strlen($body) + strlen($chunk) > $maxBodyBytes) {
                        return 0;
                    }

                    $body .= $chunk;

                    return strlen($chunk);
                },
            ];
            if ([] !== $requestHeaders) {
                $curlOptions[CURLOPT_HTTPHEADER] = $requestHeaders;
            }
            foreach ($pinnedOptions as $option => $value) {
                $curlOptions[$option] = $value;
            }

            if (false === curl_setopt_array($handle, $curlOptions) || false === curl_exec($handle)) {
                return null;
            }

            return [
                'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
                'body' => $body,
            ];
        } catch (\Throwable) {
            return null;
        } finally {
            // PHP 8+ libère automatiquement le CurlHandle lorsque la référence disparaît.
            unset($handle);
        }
    }
}
