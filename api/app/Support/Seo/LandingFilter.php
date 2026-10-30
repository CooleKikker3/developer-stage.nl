<?php

namespace App\Support\Seo;

use App\Support\SeoUrls;
use Illuminate\Support\Str;

/**
 * Wat een landingspagina toont: een plaats en/of één techniek, niveau of soort stage.
 * Bijvoorbeeld "Laravel-stages in Utrecht" = city Utrecht + kind 'tag' (laravel).
 */
class LandingFilter
{
    public function __construct(
        public ?string $citySlug = null,
        public ?string $cityName = null,
        public ?string $kind = null, // 'tag', 'level' of 'type'
        public ?string $valueSlug = null,
        public ?string $valueName = null,
    ) {}

    public function isCombined(): bool
    {
        return $this->citySlug !== null && $this->kind !== null;
    }

    /** Pad-delen, bijv. ['utrecht', 'laravel'] */
    public function segments(): array
    {
        return array_values(array_filter([$this->citySlug, $this->valueSlug]));
    }

    public function url(): string
    {
        return SeoUrls::landing(...$this->segments());
    }

    /** "Laravel-stages", "stages voor MBO 4", "afstudeerstages" of "stages software development" */
    public function subject(): string
    {
        return match ($this->kind) {
            'tag' => "{$this->valueName}-stages",
            'level' => "stages voor {$this->valueName}",
            'type' => Str::lower($this->valueName).'s',
            default => 'stages software development',
        };
    }

    /** " in Utrecht" of "" */
    public function place(): string
    {
        return $this->cityName ? " in {$this->cityName}" : '';
    }

    public function heading(): string
    {
        return Str::ucfirst($this->subject().$this->place());
    }
}
