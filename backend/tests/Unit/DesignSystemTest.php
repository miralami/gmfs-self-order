<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Keeps every page on the design system (docs/DESAIN-ANTARMUKA.md): one stylesheet,
 * values from tokens only, no inline styles, readable sizes and enough contrast.
 */
class DesignSystemTest extends TestCase
{
    private const ROOT = __DIR__.'/../..';

    private function css(): string
    {
        return (string) file_get_contents(self::ROOT.'/public/css/app.css');
    }

    /**
     * @return array<string, string> path => contents
     */
    private function views(): array
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT.'/resources/views', \FilesystemIterator::SKIP_DOTS));

        return collect(iterator_to_array($files, false))
            ->filter(fn (\SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.blade.php'))
            ->mapWithKeys(fn (\SplFileInfo $file): array => [$file->getPathname() => (string) file_get_contents($file->getPathname())])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function tokens(string $selector): array
    {
        preg_match_all('/^'.preg_quote($selector, '/').'\s*\{([^}]*)\}/m', $this->css(), $blocks);
        preg_match_all('/(--[\w-]+):\s*([^;]+);/', implode("\n", $blocks[1]), $pairs);

        return array_combine($pairs[1], $pairs[2]);
    }

    private function contrast(string $first, string $second): float
    {
        $luminance = function (string $hex): float {
            [$r, $g, $b] = array_map(function (string $part): float {
                $value = hexdec($part) / 255;

                return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(ltrim($hex, '#'), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $values = [$luminance($first), $luminance($second)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    public function test_rules_below_the_tokens_never_write_values_directly(): void
    {
        [, $rules] = explode('/* Akhir token.', $this->css(), 2);
        $rules = (string) preg_replace(['/\/\* Cetak:.*?^}\n/ms', '/conic-gradient\([^;]*;/', '/\/\*.*?\*\//s'], '', $rules);

        preg_match_all('/#[0-9a-fA-F]{3,8}\b|\brgba?\(/', $rules, $colors);
        $this->assertSame([], $colors[0], 'Warna harus dari token.');

        preg_match_all('/[^;{}]*\d(?:\.\d+)?rem[^;{}]*/', $rules, $sizes);
        $this->assertSame([], $sizes[0], 'Ukuran huruf dan jarak harus dari token.');
    }

    public function test_pages_have_no_inline_style_and_use_only_known_classes(): void
    {
        preg_match_all('/\.([a-zA-Z][\w-]*)/', (string) preg_replace('/url\([^)]*\)/', '', $this->css()), $defined);

        foreach ($this->views() as $path => $view) {
            $this->assertStringNotContainsString('style="', $view, $path);

            preg_match_all('/\bclass="([^"@]*)"/', $view, $matches);
            $used = preg_split('/\s+/', trim((string) preg_replace('/[\w-]*\{\{.*?\}\}/s', '', implode(' ', $matches[1]))), -1, PREG_SPLIT_NO_EMPTY);
            $this->assertSame([], array_values(array_diff(array_unique($used), $defined[1])), $path);
        }
    }

    public function test_every_page_extends_a_shared_layout(): void
    {
        foreach ($this->views() as $path => $view) {
            if (preg_match('/[\/\\\\](partials|layouts)[\/\\\\]|errors[\/\\\\]layout/', $path)) {
                continue;
            }

            $this->assertMatchesRegularExpression("/@extends\('(layouts\.app|layouts\.staf|errors\.layout)'\)/", $view, $path);
        }
    }

    public function test_text_is_readable_for_older_visitors(): void
    {
        $tokens = $this->tokens(':root');
        $this->assertGreaterThanOrEqual(1.0, (float) $tokens['--text-sm']);
        $this->assertGreaterThanOrEqual(1.125, (float) $tokens['--text-md']);
        $this->assertGreaterThanOrEqual(3.0, (float) $tokens['--tap'], '3rem = 48px');

        // WCAG 2.1 AA for text is 4.5:1.
        $pairs = [
            ['--ink', '--bg'], ['--ink', '--surface'], ['--ink', '--kasir'], ['--ink', '--wood'],
            ['--muted', '--bg'], ['--muted', '--surface'], ['--muted', '--off'],
            ['--link', '--bg'], ['--link', '--surface'],
            ['--brand-ink', '--brand'], ['--brand', '--surface'], ['--brand', '--brand-soft'],
            ['--on-ink', '--ink'], ['--on-ink', '--ink-soft'], ['--on-ink-muted', '--ink'], ['--on-ink-err', '--ink'],
            ['--ok-ink', '--ok-bg'], ['--warn-ink', '--warn-bg'], ['--err-ink', '--err-bg'], ['--info-ink', '--info-bg'], ['--err-ink', '--surface'],
        ];

        foreach ($pairs as [$text, $background]) {
            $this->assertGreaterThanOrEqual(4.5, $this->contrast($tokens[$text], $tokens[$background]), "{$text} di atas {$background}");
        }

        foreach (['.rangkap-kuning', '.rangkap-merah', '.rangkap-biru'] as $role) {
            $copy = $this->tokens($role);
            $this->assertGreaterThanOrEqual(4.5, $this->contrast($tokens['--muted'], $copy['--copy']), $role);
        }
    }
}
