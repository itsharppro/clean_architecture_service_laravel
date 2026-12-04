<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Guards the dependency rule: inner layers never import outer layers.
 *
 *   Domain  <-  Application  <-  Infrastructure / Presentation
 */
class LayerDependenciesTest extends TestCase
{
    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function layers(): array
    {
        return [
            'Domain depends on nothing outside itself' => ['Domain', [
                'App\\Application\\', 'App\\Infrastructure\\', 'App\\Presentation\\', 'Illuminate\\', 'Laravel\\', 'Inertia\\',
            ]],
            'Application depends only on Domain' => ['Application', [
                'App\\Infrastructure\\', 'App\\Presentation\\', 'Illuminate\\', 'Laravel\\', 'Inertia\\',
            ]],
            'Infrastructure does not depend on Presentation' => ['Infrastructure', [
                'App\\Presentation\\',
            ]],
        ];
    }

    /**
     * @param  list<string>  $forbidden
     */
    #[DataProvider('layers')]
    public function test_layer_does_not_import_forbidden_namespaces(string $layer, array $forbidden): void
    {
        $dir = dirname(__DIR__, 2).'/app/'.$layer;
        $this->assertDirectoryExists($dir);

        $violations = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $code = file_get_contents($file->getPathname());
            preg_match_all('/^use\s+\\\\?([A-Za-z0-9_\\\\]+)/m', $code, $uses);
            preg_match_all('/\\\\?((?:App|Illuminate|Laravel|Inertia)\\\\[A-Za-z0-9_\\\\]+)/', $code, $inline);

            foreach (array_unique([...$uses[1], ...$inline[1]]) as $class) {
                foreach ($forbidden as $prefix) {
                    if (str_starts_with($class, $prefix)) {
                        $violations[] = substr($file->getPathname(), strlen($dir) + 1).' uses '.$class;
                    }
                }
            }
        }

        $this->assertSame([], $violations, "{$layer} breaks the dependency rule");
    }
}
