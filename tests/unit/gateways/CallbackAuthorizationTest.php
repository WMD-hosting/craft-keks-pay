<?php
declare(strict_types=1);

namespace wmd\craftkekspay\tests\unit\gateways;

use PHPUnit\Framework\TestCase;
use wmd\craftkekspay\gateways\KeksGateway;

final class CallbackAuthorizationTest extends TestCase
{
    public function testTheConfiguredTokenIsAccepted(): void
    {
        self::assertTrue(KeksGateway::authorizationMatches('s3cret', 'Token s3cret'));
    }

    public function testAWrongOrMissingHeaderIsRefused(): void
    {
        self::assertFalse(KeksGateway::authorizationMatches('s3cret', 'Token other'));
        self::assertFalse(KeksGateway::authorizationMatches('s3cret', 's3cret'));
        self::assertFalse(KeksGateway::authorizationMatches('s3cret', ''));
    }

    public function testNoConfiguredTokenRefusesEveryCallback(): void
    {
        self::assertFalse(KeksGateway::authorizationMatches('', ''));
        self::assertFalse(KeksGateway::authorizationMatches('', 'Token '));
        self::assertFalse(KeksGateway::authorizationMatches('', 'Token anything'));
    }
}
