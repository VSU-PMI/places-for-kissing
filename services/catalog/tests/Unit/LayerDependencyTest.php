<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * Проверяет правило «зависимости направлены внутрь» из README:
 * Domain не использует Application и Infrastructure, Application не использует Infrastructure.
 */
final class LayerDependencyTest extends TestCase
{
    private const SRC_DIR = __DIR__ . '/../../src';

    #[DataProvider('forbiddenDependencies')]
    public function testLayerDoesNotUseOuterLayer(string $layer, string $outerLayer): void
    {
        $violations = [];
        $files = Finder::create()->files()->name('*.php')->in(self::SRC_DIR . '/' . $layer);

        foreach ($files as $file) {
            if (str_contains($file->getContents(), 'App\\' . $outerLayer . '\\')) {
                $violations[] = $file->getRelativePathname();
            }
        }

        self::assertSame([], $violations, sprintf('Слой %s не должен использовать слой %s', $layer, $outerLayer));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function forbiddenDependencies(): iterable
    {
        yield 'Domain does not use Application' => ['Domain', 'Application'];
        yield 'Domain does not use Infrastructure' => ['Domain', 'Infrastructure'];
        yield 'Application does not use Infrastructure' => ['Application', 'Infrastructure'];
    }
}
