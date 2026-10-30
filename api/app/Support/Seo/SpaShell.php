<?php

namespace App\Support\Seo;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * De kaart (web/dist/index.html), met de titel, beschrijving, gestructureerde gegevens en
 * tekst van één bedrijf, vacature of zoekopdracht er al in. Bezoekers zien gewoon de kaart
 * (Vue vervangt de tekst zodra hij laadt en opent hetzelfde bedrijf in de zijbalk);
 * zoekmachines lezen meteen waar de pagina over gaat.
 *
 * index.html heeft twee blokken die we vervangen: <!-- seo:head --> en <!-- seo:body -->.
 */
class SpaShell
{
    /**
     * @param  array{title: string, description: string, canonical: string, robots?: string, json_ld?: array}  $meta
     */
    public static function render(array $meta, string $body, int $status = 200): Response
    {
        $html = self::template();
        $head = view('seo.shell-head', ['meta' => $meta])->render();

        $html = self::replaceBlock($html, 'seo:head', $head);
        $html = self::replaceBlock($html, 'seo:body', $body);

        return response($html, $status)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private static function template(): string
    {
        $path = config('app.web_index');

        // Nog geen "npm run build" gedraaid (bijv. lokaal op poort 8000): kale pagina zonder kaart
        if (! File::exists($path)) {
            return "<!DOCTYPE html>\n<html lang=\"nl\">\n<head>\n<meta charset=\"UTF-8\">\n<!-- seo:head --><!-- /seo:head -->\n</head>\n"
                ."<body>\n<div id=\"app\"><!-- seo:body --><!-- /seo:body --></div>\n</body>\n</html>\n";
        }

        return File::get($path);
    }

    private static function replaceBlock(string $html, string $name, string $content): string
    {
        $start = "<!-- {$name} -->";
        $end = "<!-- /{$name} -->";
        $from = strpos($html, $start);
        $to = strpos($html, $end);

        if ($from === false || $to === false) {
            return $html;
        }

        return substr($html, 0, $from).$start."\n".$content."\n".substr($html, $to);
    }
}
