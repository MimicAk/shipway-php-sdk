<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Client;

use MimicAk\ShipwayPhpSdk\Config\Configuration;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function testConstructorSetsCredentials(): void
    {
        $config = new Configuration('user@test.com', 'secret-key');

        $this->assertSame('user@test.com', $config->getUserEmail());
        $this->assertSame('secret-key', $config->getApiKey());
    }

    public function testTokenIsBase64EncodedEmailAndKey(): void
    {
        $config = new Configuration('user@test.com', 'secret-key');

        $this->assertSame(base64_encode('user@test.com:secret-key'), $config->getToken());
    }

    public function testDefaultValues(): void
    {
        $config = new Configuration('user@test.com', 'key');

        $this->assertSame('https://app.shipway.com/', $config->getBaseUrl());
        $this->assertSame(30, $config->getTimeout());
        $this->assertSame(3, $config->getRetryAttempts());
        $this->assertFalse($config->getDebug());
        $this->assertNull($config->getPartnerCode());
        $this->assertNull($config->getWebhookSecret());
    }

    public function testFromArrayAppliesOverrides(): void
    {
        $config = Configuration::fromArray([
            'user_email'      => 'override@test.com',
            'api_key'         => 'override-key',
            'timeout'         => 60,
            'retry_attempts'  => 1,
            'debug'           => true,
            'partner_code'    => 'PC123',
            'webhook_secret'  => 'whsec_abc',
        ]);

        $this->assertSame(60, $config->getTimeout());
        $this->assertSame(1, $config->getRetryAttempts());
        $this->assertTrue($config->getDebug());
        $this->assertSame('PC123', $config->getPartnerCode());
        $this->assertSame('whsec_abc', $config->getWebhookSecret());
    }

    public function testFromArrayThrowsOnMissingEmail(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('User email is required');

        Configuration::fromArray(['api_key' => 'key']);
    }

    public function testFromArrayThrowsOnMissingApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('API key is required');

        Configuration::fromArray(['user_email' => 'user@test.com']);
    }

    public function testConstructorThrowsOnEmptyApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Configuration('user@test.com', '');
    }

    public function testConstructorThrowsOnEmptyEmail(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Configuration('', 'key');
    }

    public function testSetBaseUrlTrimsTrailingSlash(): void
    {
        $config = new Configuration('a@b.com', 'key');
        $config->setBaseUrl('https://custom.api.com/');

        $this->assertSame('https://custom.api.com', $config->getBaseUrl());
    }

    public function testFluentSetters(): void
    {
        $config = new Configuration('a@b.com', 'key');

        $result = $config
            ->setTimeout(45)
            ->setRetryAttempts(5)
            ->setDebug(true)
            ->setPartnerCode('XYZ')
            ->setWebhookSecret('secret');

        $this->assertSame($config, $result);
        $this->assertSame(45, $config->getTimeout());
        $this->assertSame(5, $config->getRetryAttempts());
    }
}
