<?php

namespace App\Support;

class TemplateConverter
{
    private const ROUTE_MAP = [
        'demo-gym-and-fitness.html' => "{{ route('home') }}",
        'demo-gym-and-fitness-about.html' => "{{ route('about') }}",
        'demo-gym-and-fitness-classes.html' => "{{ route('classes') }}",
        'demo-gym-and-fitness-schedule.html' => "{{ route('schedule') }}",
        'demo-gym-and-fitness-package.html' => "{{ route('package') }}",
        'demo-gym-and-fitness-trainer.html' => "{{ route('trainer') }}",
        'demo-gym-and-fitness-contact.html' => "{{ route('contact') }}",
        'index.html' => "{{ route('home') }}",
    ];

    private const ASSET_FOLDERS = ['images/', 'css/', 'js/', 'revolution/', 'demos/'];

    public static function convert(string $html): string
    {
        foreach (self::ROUTE_MAP as $file => $route) {
            $html = str_replace('href="'.$file.'"', 'href="'.$route.'"', $html);
        }

        foreach (['src', 'href'] as $attribute) {
            foreach (self::ASSET_FOLDERS as $folder) {
                $html = preg_replace(
                    '/'.$attribute.'="('.preg_quote($folder, '/').'[^"]*)"/',
                    $attribute.'="{{ asset(\'$1\') }}"',
                    $html
                );
            }
        }

        $html = preg_replace(
            '/data-at2x="(images\/[^"]*)"/',
            'data-at2x="{{ asset(\'$1\') }}"',
            $html
        );

        $html = preg_replace(
            "/url\\(\\s*'images\\/([^']+)'\\s*\\)/",
            "url('{{ asset('images/$1') }}')",
            $html
        );

        $html = preg_replace(
            '/url\\(\\s*"images\\/([^"]+)"\\s*\\)/',
            'url("{{ asset(\'images/$1\') }}")',
            $html
        );

        $html = preg_replace(
            '/url\\(images\\/([^)]+)\\)/',
            "url({{ asset('images/$1') }})",
            $html
        );

        return $html;
    }

    public static function extractBetween(string $content, string $startMarker, string $endMarker): string
    {
        $startPos = strpos($content, $startMarker);
        $endPos = strpos($content, $endMarker);

        if ($startPos === false || $endPos === false || $endPos <= $startPos) {
            return '';
        }

        $startPos += strlen($startMarker);

        return trim(substr($content, $startPos, $endPos - $startPos));
    }
}
