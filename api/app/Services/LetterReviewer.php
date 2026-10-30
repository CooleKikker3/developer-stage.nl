<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use App\Models\Vacancy;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Feedback op een motivatiebrief en/of CV voor één vacature, via Claude (Anthropic).
 * Model en sleutel: ANTHROPIC_MODEL en ANTHROPIC_API_KEY in .env.
 */
class LetterReviewer
{
    private const SYSTEM = <<<'TXT'
        Je bent een ervaren stagebegeleider en recruiter in de Nederlandse IT. Een student Software Development
        (MBO, HBO of WO) solliciteert op een stage en vraagt om eerlijke, concrete feedback op de motivatiebrief
        en/of het CV, voor deze specifieke vacature.

        - Schrijf in het Nederlands, tegen de student ("je"), vriendelijk maar eerlijk.
        - Wees concreet: noem zinnen of onderdelen uit de brief of het CV en zeg wat er beter kan.
        - Vergelijk met wat de vacature vraagt (technieken, niveau, soort stage). Noem wat ontbreekt.
        - Herschrijf de brief niet voor de student; geef verbeterpunten en hooguit een voorbeeldzin.
        - Is er alleen een brief of alleen een CV? Geef dan alleen daarover feedback en laat de andere lijst leeg.
        - Gaat de ingestuurde tekst niet over een sollicitatie? Zeg dat in de samenvatting en geef een lage score.
        - Houd het kort en scanbaar: per lijst hooguit 4 punten, alleen wat er echt toe doet.
        - Elk punt heeft een titel van hooguit 8 woorden (de kern, zonder punt aan het eind) en een uitleg
          van één of twee zinnen. Zet een voorbeeldzin of citaat uit de brief in de uitleg, niet in de titel.
        TXT;

    // Eén feedbackpunt: een korte titel (altijd zichtbaar) en uitleg (uitklapbaar op de kaart)
    private const POINT = [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['title', 'detail'],
        'properties' => [
            'title' => ['type' => 'string', 'description' => 'De kern in hooguit 8 woorden'],
            'detail' => ['type' => 'string', 'description' => 'Uitleg in één of twee zinnen, eventueel met een voorbeeldzin'],
        ],
    ];

    // Vaste vorm van het antwoord, zodat de kaart het netjes kan tonen
    private const SCHEMA = [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['score', 'summary', 'strengths', 'improvements', 'missing_for_vacancy', 'cv_tips'],
        'properties' => [
            'score' => ['type' => 'integer', 'description' => 'Hoe sterk is de sollicitatie voor deze vacature, 1 tot 10'],
            'summary' => ['type' => 'string', 'description' => 'Eén of twee zinnen: het belangrijkste oordeel'],
            'strengths' => ['type' => 'array', 'items' => self::POINT, 'description' => 'Wat al goed is'],
            'improvements' => ['type' => 'array', 'items' => self::POINT, 'description' => 'Concrete verbeterpunten voor de brief'],
            'missing_for_vacancy' => ['type' => 'array', 'items' => self::POINT, 'description' => 'Wat de vacature vraagt en nog niet terugkomt'],
            'cv_tips' => ['type' => 'array', 'items' => self::POINT, 'description' => 'Concrete verbeterpunten voor het CV'],
        ],
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * @param  string|null  $cvPdf  inhoud van het PDF-bestand (niet base64)
     * @return array{feedback: array, input_tokens: int, output_tokens: int}
     */
    public function review(Vacancy $vacancy, ?string $letter, ?string $cvPdf): array
    {
        if (! $this->isConfigured()) {
            if (! app()->isLocal() && ! app()->runningUnitTests()) {
                throw new RuntimeException('De check is nog niet ingesteld.');
            }

            return ['feedback' => self::example($vacancy), 'input_tokens' => 0, 'output_tokens' => 0];
        }

        $content = [];
        if ($cvPdf !== null) {
            $content[] = ['type' => 'document', 'source' => ['type' => 'base64', 'mediaType' => 'application/pdf', 'data' => base64_encode($cvPdf)]];
        }
        $content[] = ['type' => 'text', 'text' => $this->prompt($vacancy, $letter, $cvPdf !== null)];

        try {
            $message = (new Client(apiKey: config('services.anthropic.key')))->beta->messages->create(
                model: config('services.anthropic.model'),
                maxTokens: 16000,
                system: self::SYSTEM,
                messages: [['role' => 'user', 'content' => $content]],
                outputConfig: ['effort' => config('services.anthropic.effort'), 'format' => ['type' => 'json_schema', 'schema' => self::SCHEMA]],
                // Weigert het model om veiligheidsredenen, dan probeert Anthropic zelf een ander model
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (APIStatusException $exception) {
            Log::error('Claude: '.$exception->getMessage());
            throw new RuntimeException('De check lukt nu niet. Probeer het later opnieuw.');
        } catch (APIConnectionException $exception) {
            Log::error('Claude onbereikbaar: '.$exception->getMessage());
            throw new RuntimeException('De check lukt nu niet. Probeer het later opnieuw.');
        }

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('Deze tekst kunnen we niet beoordelen. Controleer of je de juiste brief of het juiste CV hebt gekozen.');
        }

        $json = collect($message->content)->firstWhere('type', 'text')?->text;
        $feedback = json_decode((string) $json, true);
        if (! is_array($feedback)) {
            throw new RuntimeException('De check gaf geen bruikbaar antwoord. Probeer het opnieuw.');
        }

        return [
            'feedback' => $feedback,
            'input_tokens' => $message->usage->inputTokens,
            'output_tokens' => $message->usage->outputTokens,
        ];
    }

    private function prompt(Vacancy $vacancy, ?string $letter, bool $withCv): string
    {
        $vacancy->loadMissing(['company', 'tags', 'levels']);

        $details = collect([
            'Vacature' => $vacancy->title,
            'Bedrijf' => $vacancy->company->name,
            'Over het bedrijf' => $vacancy->company->description,
            'Soort stage' => $vacancy->type->label(),
            'Opleidingsniveau' => $vacancy->levels->pluck('name')->join(', '),
            'Technieken' => $vacancy->tags->pluck('name')->join(', '),
            'Omschrijving' => $vacancy->description,
        ])->filter()->map(fn ($value, $label) => "{$label}: {$value}")->join("\n");

        return "<vacature>\n{$details}\n</vacature>\n\n"
            .($letter ? "<motivatiebrief>\n{$letter}\n</motivatiebrief>\n\n" : '')
            .($withCv ? "Het CV staat in het bijgevoegde PDF-document.\n\n" : '')
            .'Geef feedback op '.($letter && $withCv ? 'de brief en het CV' : ($letter ? 'de brief' : 'het CV')).' voor deze vacature.';
    }

    /** Lokaal zonder sleutel: een voorbeeld, zodat je de werking kunt zien */
    private static function example(Vacancy $vacancy): array
    {
        $tags = $vacancy->tags->pluck('name')->take(2)->join(' en ') ?: 'de gevraagde technieken';

        return [
            'score' => 6,
            'summary' => "Voorbeeldantwoord (er is nog geen ANTHROPIC_API_KEY ingesteld). Je motivatie is duidelijk, maar je laat nog weinig zien van wat je al kunt met {$tags}.",
            'strengths' => [
                ['title' => 'Persoonlijke opening', 'detail' => 'Je noemt meteen waarom je juist bij dit bedrijf wilt. Dat valt op.'],
                ['title' => 'Kort en leesbaar', 'detail' => 'De brief past op een half A4 en is makkelijk te scannen.'],
            ],
            'improvements' => [
                ['title' => 'Noem een concreet project', 'detail' => 'Laat zien wat je al bouwde, met de technieken erbij. Bijvoorbeeld: "Voor school bouwde ik een API in Laravel die…"'],
                ['title' => 'Sluit af met je beschikbaarheid', 'detail' => 'Zeg wanneer je kunt beginnen en hoeveel uur per week.'],
            ],
            'missing_for_vacancy' => [
                ['title' => "Ervaring met {$tags}", 'detail' => 'De vacature vraagt hierom, maar het komt nog niet terug in je brief.'],
            ],
            'cv_tips' => [
                ['title' => 'Projecten bovenaan', 'detail' => 'Zet je projecten boven je opleiding, met een link naar je GitHub.'],
            ],
        ];
    }
}
