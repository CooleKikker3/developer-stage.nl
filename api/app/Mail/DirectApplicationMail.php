<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Vacancy;
use App\Support\ApplyFields;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/**
 * Sollicitatie van een student, naar het bedrijf. "Beantwoorden" gaat direct naar de student.
 *
 * Let op: deze mail wordt meteen verstuurd (niet via een wachtrij), omdat de bijlagen
 * alleen tijdens het verzoek bestaan. We bewaren CV's en brieven niet op onze server.
 */
class DirectApplicationMail extends Mailable
{
    /**
     * @param  array<string, string>  $answers  ingevulde tekstvelden, bijv. ['motivation' => '...']
     * @param  array<string, UploadedFile>  $files  geüploade bestanden, bijv. ['cv' => UploadedFile]
     */
    public function __construct(
        public Vacancy $vacancy,
        public User $student,
        public array $answers,
        public array $files,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Sollicitatie: {$this->vacancy->title} – {$this->student->name}",
            replyTo: [new Address($this->student->email, $this->student->name)],
        );
    }

    public function content(): Content
    {
        $fields = ApplyFields::all();
        $answers = collect($this->answers)->filter();

        // Korte antwoorden (telefoon, portfolio, ...) in een kader, lange teksten (motivatie) eronder
        [$long, $short] = $answers->partition(fn ($value, $key) => $fields[$key]['type'] === 'textarea');
        $withLabels = fn ($items) => $items->mapWithKeys(fn ($value, $key) => [$fields[$key]['label'] => $value]);

        return new Content(
            markdown: 'mail.direct-application',
            with: [
                'shortFields' => $withLabels($short),
                'longFields' => $withLabels($long),
                'attachmentNames' => collect($this->files)->keys()->map(fn ($key) => $fields[$key]['label'])->values(),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $labels = collect(ApplyFields::all())->map->label;
        // Naam zonder tekens die niet in een bestandsnaam horen (/, :, " enz.)
        $name = trim(preg_replace('/[^\pL\pN .\-]+/u', '', $this->student->name)) ?: 'student';

        // Duidelijke bestandsnamen voor het bedrijf, bijv. "CV - Sam Jansen.pdf"
        return collect($this->files)
            ->map(fn (UploadedFile $file, string $key) => Attachment::fromPath($file->getRealPath())
                ->as("{$labels[$key]} - {$name}.".Str::lower($file->getClientOriginalExtension()))
                ->withMime($file->getMimeType()))
            ->values()
            ->all();
    }
}
