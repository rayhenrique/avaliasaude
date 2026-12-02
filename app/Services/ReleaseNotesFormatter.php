<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;

class ReleaseNotesFormatter
{
    /** @var array<string, string> */
    private const array SECTIONS = [
        'novidades' => 'new',
        'correções' => 'fixed',
        'correcoes' => 'fixed',
        'melhorias' => 'improved',
        'desempenho' => 'improved',
        'performance' => 'improved',
        'breaking changes' => 'improved',
    ];

    /** @return array{title: string, summary: string, changes: list<array{type: string, text: string}>} */
    public function format(string $version, ?string $body, ?string $name): array
    {
        $changes = $this->changes($body);

        return [
            'title' => $this->title($version, $name),
            'summary' => $this->summary($changes),
            'changes' => $changes,
        ];
    }

    /** @return list<array{type: string, text: string}> */
    private function changes(?string $body): array
    {
        $changes = [];
        $currentType = null;

        foreach (preg_split('/\R/u', (string) $body) ?: [] as $line) {
            $line = trim($line);

            if (preg_match('/^#{2,4}\s+(.+?)\s*$/u', $line, $matches) === 1) {
                $heading = Str::lower(trim((string) preg_replace('/\[([^\]]+)\]\([^)]+\)/u', '$1', $matches[1])));
                $currentType = self::SECTIONS[$heading] ?? null;

                continue;
            }

            if ($currentType === null || preg_match('/^[*-]\s+(.+)$/u', $line, $matches) !== 1) {
                continue;
            }

            $text = $this->clean($matches[1]);

            if ($text !== '') {
                $changes[] = ['type' => $currentType, 'text' => $text];
            }
        }

        return $changes;
    }

    private function clean(string $text): string
    {
        $text = (string) preg_replace('/\[([^\]]+)\]\([^)]+\)/u', '$1', $text);
        $text = (string) preg_replace('/\s*\([a-f0-9]{7,40}\)\s*$/iu', '', $text);
        $text = (string) preg_replace('/^\*\*[^*]{1,60}:\*\*\s*/u', '', $text);
        $text = str_replace(['**', '__', '`'], '', $text);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        if ($text === '' || preg_match('/full changelog|compare\/|github\.com/iu', $text) === 1) {
            return '';
        }

        return Str::ucfirst(Str::limit($text, 500, '...'));
    }

    private function title(string $version, ?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '' || in_array($name, [$version, Str::after($version, 'v')], true)) {
            $name = 'Atualização '.$version;
        }

        return Str::limit($name, 160, '');
    }

    /** @param list<array{type: string, text: string}> $changes */
    private function summary(array $changes): string
    {
        $labels = [
            'new' => ['novidade', 'novidades'],
            'fixed' => ['correção', 'correções'],
            'improved' => ['melhoria', 'melhorias'],
        ];
        $counts = array_count_values(array_column($changes, 'type'));
        $parts = [];

        foreach ($labels as $type => [$singular, $plural]) {
            $count = $counts[$type] ?? 0;

            if ($count > 0) {
                $parts[] = $count.' '.($count === 1 ? $singular : $plural);
            }
        }

        if ($parts === []) {
            return 'Esta atualização inclui ajustes internos e melhorias de manutenção, sem mudanças visíveis na interface.';
        }

        $last = (string) array_pop($parts);
        $list = $parts === [] ? $last : implode(', ', $parts).' e '.$last;

        return 'Esta atualização traz '.$list.'.';
    }
}
