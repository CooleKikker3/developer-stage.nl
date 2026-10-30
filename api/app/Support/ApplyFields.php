<?php

namespace App\Support;

/**
 * De onderdelen die een bedrijf kan vragen bij "direct solliciteren".
 * Per onderdeel kiest het bedrijf: niet vragen, optioneel of verplicht.
 * Naam en e-mailadres van de student gaan altijd mee.
 */
class ApplyFields
{
    public const OPTIONAL = 'optional';

    public const REQUIRED = 'required';

    // Toegestane bestanden: PDF of Word, max. 5 MB
    private const FILE_RULES = ['file', 'mimes:pdf,doc,docx', 'max:5120'];

    /**
     * @return array<string, array{label: string, type: string, rules: array, hint?: string}>
     */
    public static function all(): array
    {
        return [
            'cv' => ['label' => 'CV', 'type' => 'file', 'rules' => self::FILE_RULES, 'hint' => 'PDF of Word, max. 5 MB'],
            'motivation' => ['label' => 'Motivatie', 'type' => 'textarea', 'rules' => ['string', 'max:5000'], 'hint' => 'Waarom wil je hier stage lopen?'],
            'motivation_letter' => ['label' => 'Motivatiebrief', 'type' => 'file', 'rules' => self::FILE_RULES, 'hint' => 'PDF of Word, max. 5 MB'],
            'portfolio' => ['label' => 'Portfolio of GitHub', 'type' => 'url', 'rules' => ['url', 'max:255']],
            'phone' => ['label' => 'Telefoonnummer', 'type' => 'tel', 'rules' => ['string', 'max:30']],
            'education' => ['label' => 'Opleiding en school', 'type' => 'text', 'rules' => ['string', 'max:255'], 'hint' => 'bijv. Software Developer MBO 4, Grafisch Lyceum Utrecht'],
            'availability' => ['label' => 'Beschikbaarheid', 'type' => 'text', 'rules' => ['string', 'max:255'], 'hint' => 'Vanaf wanneer en hoeveel dagen per week?'],
        ];
    }

    /** Standaardinstelling voor een nieuwe vacature */
    public static function defaults(): array
    {
        return ['cv' => self::REQUIRED, 'motivation' => self::OPTIONAL];
    }

    /**
     * Wat een vacature vraagt, in een vaste volgorde, met label en type (voor de API en de mail).
     *
     * @param  array<string, string>|null  $settings  bijv. ['cv' => 'required']
     * @return array<int, array{key: string, label: string, type: string, required: bool, hint: ?string}>
     */
    public static function for(?array $settings): array
    {
        $fields = [];
        foreach (self::all() as $key => $field) {
            $setting = $settings[$key] ?? null;
            if (! in_array($setting, [self::OPTIONAL, self::REQUIRED], true)) {
                continue;
            }
            $fields[] = [
                'key' => $key,
                'label' => $field['label'],
                'type' => $field['type'],
                'required' => $setting === self::REQUIRED,
                'hint' => $field['hint'] ?? null,
            ];
        }

        return $fields;
    }

    /**
     * Validatieregels voor het sollicitatieformulier van deze vacature.
     */
    public static function rules(?array $settings): array
    {
        $rules = [];
        foreach (self::for($settings) as $field) {
            $rules[$field['key']] = [$field['required'] ? 'required' : 'nullable', ...self::all()[$field['key']]['rules']];
        }

        return $rules;
    }
}
