<?php

declare(strict_types=1);

namespace App\Localizing\Tests\Service\Locale;

use App\Localizing\Exception\LocaleInvalidCodeException;
use App\Localizing\Resolver\LocaleFallbackResolver;
use App\Localizing\Service\LocaleRegistryService;
use PHPUnit\Framework\TestCase;

final class LocaleFallbackResolverTest extends TestCase
{
    public function testResolvesRegionalLocaleToLanguageAndDefaultFallback(): void
    {
        $resolver = new LocaleFallbackResolver(new LocaleRegistryService(['en', 'uk', 'uk-UA'], 'en'));

        self::assertSame(['uk-UA', 'uk_UA', 'uk', 'en'], $resolver->resolveFallbackChain('uk-UA'));
        self::assertSame(['uk', 'en'], $resolver->resolveFallbackChain('uk'));
        self::assertSame(['en'], $resolver->resolveFallbackChain('en'));
        self::assertSame(['en-US', 'en_US', 'en'], $resolver->resolveFallbackChain('en-US'));
        self::assertSame(['en_US', 'en-US', 'en'], $resolver->resolveFallbackChain(' en_US '));
        self::assertSame(['fil', 'en'], $resolver->resolveFallbackChain('fil'));
        self::assertSame(['fil-PH', 'fil_PH', 'fil', 'en'], $resolver->resolveFallbackChain('fil-PH'));
        self::assertSame(['fil_PH', 'fil-PH', 'fil', 'en'], $resolver->resolveFallbackChain('fil_PH'));
    }

    public function testRejectsALocaleCodeOutsideTheRegistryContract(): void
    {
        $resolver = new LocaleFallbackResolver(new LocaleRegistryService(['en'], 'en'));

        $this->expectException(LocaleInvalidCodeException::class);
        $resolver->resolveFallbackChain('EN');
    }
}
