<?php

declare(strict_types=1);

namespace App\Tests\Unit\Translation;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class HungarianCatalogueTest extends TestCase
{
    public function testHungarianCataloguesPreserveEnglishKeysAndPlaceholders(): void
    {
        $dir = dirname(__DIR__, 3) . '/translations/';
        foreach (['messages', 'validators', 'security'] as $domain) {
            $en = $this->flatten(Yaml::parseFile($dir . $domain . '.en.yaml'));
            $hu = $this->flatten(Yaml::parseFile($dir . $domain . '.hu.yaml'));
            if ($domain === 'messages') {
                self::assertSame('HU', $hu['locale.code.hu']);
                unset($hu['locale.code.hu']);
            }
            self::assertSame(array_keys($en), array_keys($hu), $domain);
            foreach ($en as $key => $value) {
                self::assertNotSame('', $hu[$key], $domain . ':' . $key);
                self::assertSame($this->placeholders($value), $this->placeholders($hu[$key]), $domain . ':' . $key);
            }
        }
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, string>
     */
    private function flatten(array $values, string $prefix = ''): array
    {
        $flat = [];
        foreach ($values as $key => $value) {
            $path = $prefix . $key;
            if (is_array($value)) {
                $flat += $this->flatten($value, $path . '.');
            } else {
                self::assertIsString($value, $path);
                $flat[$path] = $value;
            }
        }
        return $flat;
    }

    /** @return list<string> */
    private function placeholders(string $value): array
    {
        preg_match_all('/%[a-zA-Z0-9_]+%|\\{\\{\\s*[a-zA-Z0-9_]+\\s*\\}\\}/', $value, $matches);
        $tokens = $matches[0];
        sort($tokens);
        return $tokens;
    }
}
