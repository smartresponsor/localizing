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
     * Returns the trimmed requested spelling, its other regional separator, the language, and the default.
     *
     * Stored catalog rows keep underscore codes such as en_US. Exact repository lookup
     * tries that requested spelling before the hyphen or underscore alias.
     */
    public function resolveFallbackChain(string $localeCode): array
    {
        $requested = trim($localeCode);
        $code = new LocaleCode($requested);
        $canonical = $code->value();
        $chain = [$requested];
        if ($canonical !== $requested) {
            $chain[] = $canonical;
        }

        if (str_contains($canonical, '-')) {
            $regionalAlias = str_replace('-', '_', $canonical);
            if ($regionalAlias !== $requested) {
                $chain[] = $regionalAlias;
            }
        }

        $language = $code->language();
        if ($language !== $requested && $language !== $canonical) {
            $chain[] = $language;
        }

        $chain[] = $this->localeRegistry->getDefaultLocaleCode();

        return array_values(array_unique($chain));
    }
}
