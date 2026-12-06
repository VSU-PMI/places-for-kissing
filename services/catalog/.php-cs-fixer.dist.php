<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude('var')
    ->notPath([
        'config/bundles.php',
        'config/reference.php',
    ])
;

return (new PhpCsFixer\Config())
    ->setRules([
        '@Symfony' => true,
        // Константа справа: $x === null, а не null === $x.
        'yoda_style' => ['equal' => false, 'identical' => false, 'less_and_greater' => false],
        // Пробелы вокруг точки при склейке строк: $a . '/' . $b.
        'concat_space' => ['spacing' => 'one'],
    ])
    ->setFinder($finder)
;
