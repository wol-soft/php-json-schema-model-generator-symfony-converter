<?php

declare(strict_types=1);

use PHPModelGenerator\Bundle\Tests\TestKernel;
use PHPModelGenerator\Model\GeneratorConfiguration;
use PHPModelGenerator\ModelGenerator;
use PHPModelGenerator\SchemaProvider\RecursiveDirectoryProvider;
use Symfony\Component\Filesystem\Filesystem;

require_once __DIR__ . '/../vendor/autoload.php';

foreach (['Model' => true, 'SingleErrorModel' => false] as $directory => $collectErrors) {
    $configuration = (new GeneratorConfiguration())
        ->setNamespacePrefix("App\\$directory")
        ->setCollectErrors($collectErrors);

    (new ModelGenerator($configuration))
        ->generateModelDirectory(__DIR__ . "/App/$directory")
        ->generateModels(new RecursiveDirectoryProvider(__DIR__ . '/App/Schema'), __DIR__ . "/App/$directory");
}

// The tests run without debug mode, a container compiled by a previous run would hide changes of the bundle
(new Filesystem())->remove(dirname((new TestKernel('test', false))->getCacheDir()));
