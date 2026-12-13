<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Een ingestuurde website: wacht op ophalen (pending), klaar om te controleren (ready),
 * ophalen mislukt (failed), online gezet (approved) of niet toegevoegd (rejected).
 */
#[Fillable(['url', 'host', 'status', 'data', 'error', 'company_id'])]
class CompanyLead extends Model
{
    public const PENDING = 'pending';

    public const READY = 'ready';

    public const FAILED = 'failed';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** "bedrijf.nl" of "https://www.bedrijf.nl/over" => "https://www.bedrijf.nl" (null = geen geldige website) */
    public static function normalizeUrl(string $input): ?string
    {
        $input = trim($input, " \t\n\r\0\x0B,;");
        if ($input === '') {
            return null;
        }
        if (! preg_match('#^https?://#i', $input)) {
            $input = 'https://'.$input;
        }

        $parts = parse_url($input);
        $host = strtolower($parts['host'] ?? '');
        if (! str_contains($host, '.') || ! preg_match('/^[a-z0-9.-]+$/', $host)) {
            return null;
        }

        return ($parts['scheme'] ?? 'https').'://'.$host;
    }

    /** "https://www.bedrijf.nl/over" => "bedrijf.nl" */
    public static function hostOf(?string $url): ?string
    {
        $host = parse_url((string) $url, PHP_URL_HOST);

        return $host ? preg_replace('/^www\./', '', strtolower($host)) : null;
    }
}
