<?php

declare(strict_types=1);

namespace App\Localizing\Tests\Service\Locale;

use App\Localizing\Exception\LocaleNotFoundException;
use App\Localizing\Service\LocaleRegistryService;
use PHPUnit\Framework\TestCase;

final class LocaleRegistryExactRequestTest extends TestCase
{
    public function testConfiguredLocalesAreTrimmedWhileAvailabilityStaysExact(): void
    {
        $registry = new LocaleRegistryService([' en ', 'uk', 'en'], 'en');

        self::assertSame(['en', 'uk'], $registry->getAvailableLocaleCodes());
        $registry->assertAvailable('en');
        $this->addToAssertionCount(1);

        foreach ([' en ', 'EN'] as $request) {
            try {
                $registry->assertAvailable($request);
                self::fail('Expected '.$request.' to be unavailable.');
            } catch (LocaleNotFoundException $exception) {
                self::assertSame(
                    sprintf('Locale "%s" is not available. Available locales: "en", "uk".', $request),
                    $exception->getMessage(),
                );
            }
        }
    }
}
