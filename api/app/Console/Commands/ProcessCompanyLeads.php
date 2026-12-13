<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\CompanyLead;
use App\Services\WebsiteScraper;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

/**
 * Haalt de gegevens op van ingestuurde websites (draait elke minuut via de scheduler).
 */
class ProcessCompanyLeads extends Command
{
    protected $signature = 'leads:process {--limit=10}';

    protected $description = 'Gegevens ophalen van ingestuurde bedrijfswebsites';

    public function handle(WebsiteScraper $scraper): void
    {
        $leads = CompanyLead::where('status', CompanyLead::PENDING)->oldest()->limit((int) $this->option('limit'))->get();

        foreach ($leads as $lead) {
            try {
                $data = $scraper->scrape($lead->url);

                // Staat dit bedrijf er al? (zelfde domein als een bestaande website)
                $existing = Company::whereNotNull('website')->get(['id', 'website'])
                    ->first(fn (Company $company) => CompanyLead::hostOf($company->website) === CompanyLead::hostOf($data['website']));

                $lead->update($existing
                    ? ['status' => CompanyLead::REJECTED, 'error' => 'Staat al op de kaart', 'company_id' => $existing->id, 'data' => $data]
                    : ['status' => CompanyLead::READY, 'data' => $data, 'error' => null]);
            } catch (Throwable $exception) {
                $lead->update(['status' => CompanyLead::FAILED, 'error' => Str::limit($exception->getMessage(), 250)]);
            }

            $this->line("{$lead->host}: {$lead->status}");
        }
    }
}
