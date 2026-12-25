<?php

declare(strict_types=1);

namespace App\Localizing\Resolver;

use App\Localizing\ServiceInterface\LocaleRegistryServiceInterface;
use App\Localizing\ValueObject\LocaleCode;

/**
 * Builds deterministic locale fallback chains from regional and default locale rules.
 */
final readonly class LocaleFallbackResolver implements LocaleFallbackResolverInterface
{
    public function __construct(private LocaleRegistryServiceInterface $localeRegistry)
    {
    }

    /**
     * Returns the requested locale, its language fallback, and the configured default without duplicates.
     */
    public function resolveFallbackChain(string $localeCode): array
    {
        $code = new LocaleCode($localeCode);
        $chain = [$code->value()];
        if ($code->language() !== $code->value()) {
            $chain[] = $code->language();
        }

        $chain[] = $this->localeRegistry->getDefaultLocaleCode();

        return array_values(array_unique($chain));
    }
}
