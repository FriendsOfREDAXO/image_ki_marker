<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude(['vendor', 'assets'])
;

return (Redaxo\PhpCsFixerConfig\Config::redaxo5())
    ->setFinder($finder)
;
