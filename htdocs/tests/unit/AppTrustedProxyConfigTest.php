<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AppTrustedProxyConfigTest extends CIUnitTestCase
{
    public function testOnlyValidExplicitProxyAddressesAreTrusted(): void
    {
        $key = 'APP_TRUSTED_PROXY_IPS';
        $hadOriginal = array_key_exists($key, $_ENV);
        $original = $_ENV[$key] ?? null;

        $_ENV[$key] = '10.0.0.12, 2001:db8::/32, invalid, 0.0.0.0/0, ::/0';

        try {
            $config = new Config\App();

            $this->assertArrayHasKey('10.0.0.12', $config->proxyIPs);
            $this->assertArrayHasKey('2001:db8::/32', $config->proxyIPs);
            $this->assertArrayNotHasKey('invalid', $config->proxyIPs);
            $this->assertArrayNotHasKey('0.0.0.0/0', $config->proxyIPs);
            $this->assertArrayNotHasKey('::/0', $config->proxyIPs);
        } finally {
            if ($hadOriginal) {
                $_ENV[$key] = $original;
            } else {
                unset($_ENV[$key]);
            }
        }
    }
}
