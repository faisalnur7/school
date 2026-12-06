<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** lang/bn.json drives the whole Bangla UI: one bad comma and every page falls back to English. */
class BanglaTranslationFileTest extends TestCase
{
    private function translations(): array
    {
        $json = file_get_contents(dirname(__DIR__, 2) . '/lang/bn.json');
        $data = json_decode($json, true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'lang/bn.json is not valid JSON: ' . json_last_error_msg());

        return $data;
    }

    public function test_bn_json_parses(): void
    {
        $this->assertNotEmpty($this->translations());
    }

    public function test_every_banbeis_label_has_a_bangla_translation(): void
    {
        $translations = $this->translations();
        $root = dirname(__DIR__, 2);
        $files = array_merge(
            glob($root . '/resources/views/pages/banbeis/*/*.blade.php'),
            glob($root . '/app/Http/Controllers/Banbeis/*.php'),
            glob($root . '/app/Services/Banbeis/Reports/*.php'),
            [$root . '/resources/views/pages/students/strength-report/_table.blade.php'],
        );
        $this->assertNotEmpty($files);

        $missing = [];
        foreach ($files as $file) {
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $matches);
            foreach ($matches[1] as $key) {
                $key = stripslashes($key);
                if (! array_key_exists($key, $translations)) {
                    $missing[$key] = basename($file);
                }
            }
        }

        $this->assertSame([], $missing, 'Add these labels to lang/bn.json');
    }
}
