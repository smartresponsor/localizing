<?php

declare(strict_types=1);

namespace App\Localizing\Tests\Service\Locale;

use App\Localizing\Entity\LocaleTranslationMessageEntity;
use App\Localizing\Exception\LocaleInvalidCodeException;
use App\Localizing\Resolver\LocaleFallbackResolver;
use App\Localizing\Service\LocaleRegistryService;
use App\Localizing\ValueObject\LocaleSupportedCatalog;
use PHPUnit\Framework\TestCase;

/**
 * Exact locale lookup uses the real resolver and message entities.
 * The Doctrine repository and HTTP controller are not booted.
 */
final class LocaleTranslationFallbackLookupTest extends TestCase
{
    public function testUnderscoreCatalogRowMatchesUnderscoreAndHyphenRequests(): void
    {
        $resolver = $this->resolver([LocaleSupportedCatalog::EN_US, LocaleSupportedCatalog::EN]);
        $messages = [
            $this->message(LocaleSupportedCatalog::EN_US, 'regional'),
            $this->message(LocaleSupportedCatalog::EN, 'general'),
        ];

        self::assertSame(['en_US', 'en-US', 'en'], $resolver->resolveFallbackChain('en_US'));
        self::assertSame(['en-US', 'en_US', 'en'], $resolver->resolveFallbackChain('en-US'));
        self::assertSame('regional', $this->resolve($resolver, $messages, 'en_US'));
        self::assertSame('regional', $this->resolve($resolver, $messages, 'en-US'));
        self::assertSame('regional', $this->resolve($resolver, $messages, ' en_US '));
    }

    public function testCanonicalHyphenRowMatchesEitherRegionalSpelling(): void
    {
        $resolver = $this->resolver(['en-US', 'en']);
        $messages = [
            $this->message('en-US', 'canonical'),
            $this->message('en', 'general'),
        ];

        self::assertSame('canonical', $this->resolve($resolver, $messages, 'en-US'));
        self::assertSame('canonical', $this->resolve($resolver, $messages, 'en_US'));
    }

    public function testExactRequestedSpellingWinsWhenBothRegionalRowsExist(): void
    {
        $resolver = $this->resolver(['en_US', 'en-US', 'en']);
        $messages = [
            $this->message('en_US', 'underscore'),
            $this->message('en-US', 'hyphen'),
            $this->message('en', 'general'),
        ];

        self::assertSame('underscore', $this->resolve($resolver, $messages, 'en_US'));
        self::assertSame('hyphen', $this->resolve($resolver, $messages, 'en-US'));
        self::assertSame('general', $this->resolve($resolver, $messages, 'en'));
    }

    public function testThreeLetterLanguageFallsBackWithoutDuplicatingTheDefault(): void
    {
        $resolver = $this->resolver(['fil', 'fil_PH', 'en']);
        $messages = [
            $this->message('fil', 'language'),
            $this->message('en', 'default'),
        ];

        self::assertSame(['fil_PH', 'fil-PH', 'fil', 'en'], $resolver->resolveFallbackChain('fil_PH'));
        self::assertSame(['fil', 'en'], $resolver->resolveFallbackChain('fil'));
        self::assertSame(['en'], $resolver->resolveFallbackChain('en'));
        self::assertSame('language', $this->resolve($resolver, $messages, 'fil-PH'));
        self::assertSame('language', $this->resolve($resolver, $messages, 'fil'));
        self::assertSame('default', $this->resolve($resolver, $messages, 'en'));
    }

    public function testInvalidRequestedCodeStillFailsBeforeLookup(): void
    {
        $resolver = $this->resolver([LocaleSupportedCatalog::EN]);

        $this->expectException(LocaleInvalidCodeException::class);
        $resolver->resolveFallbackChain('EN');
    }

    /** @param list<string> $available */
    private function resolver(array $available): LocaleFallbackResolver
    {
        return new LocaleFallbackResolver(new LocaleRegistryService($available, LocaleSupportedCatalog::EN));
    }

    private function message(string $localeCode, string $text): LocaleTranslationMessageEntity
    {
        return new LocaleTranslationMessageEntity($localeCode, 'storefront', 'hero_title', $text);
    }

    /**
     * @param list<LocaleTranslationMessageEntity> $messages
     */
    private function resolve(LocaleFallbackResolver $resolver, array $messages, string $locale): ?string
    {
        foreach ($resolver->resolveFallbackChain($locale) as $fallbackLocale) {
            foreach ($messages as $message) {
                if ($message->getLocaleCode() === $fallbackLocale
                    && 'storefront' === $message->getDomainName()
                    && 'hero_title' === $message->getKeyName()) {
                    return $message->getMessage();
                }
            }
        }

        return null;
    }
}
