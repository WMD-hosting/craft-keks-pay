<?php
declare(strict_types=1);

namespace wmd\craftkekspay\tests\unit;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use wmd\craftkekspay\models\Settings;

final class SettingsTest extends TestCase
{
    public function testTheCallbackTokenIsRequired(): void
    {
        // Craft-free: the rules are plain data, so the model needs no application.
        $rules = (new ReflectionClass(Settings::class))->newInstanceWithoutConstructor()->rules();
        $required = array_merge(...array_map(
            static fn(array $rule): array => (array)$rule[0],
            array_filter($rules, static fn(array $rule): bool => $rule[1] === 'required'),
        ));

        self::assertContains('authToken', $required);
    }
}
