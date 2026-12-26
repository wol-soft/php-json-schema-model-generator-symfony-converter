<?php

declare(strict_types=1);

namespace PHPModelGenerator\Bundle\Tests;

use PHPModelGenerator\Bundle\PHPModelGeneratorBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\HttpKernel\Kernel;

class TestKernel extends Kernel
{
    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new SecurityBundle(),
            new PHPModelGeneratorBundle(),
        ];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(__DIR__ . '/config_test.yml');
    }

    /**
     * Separated by the symfony version, a container compiled by another version can't be reused
     */
    public function getCacheDir(): string
    {
        return sprintf(
            '%s/PHPModelGeneratorSymfonyConverterTest/%s/%s',
            sys_get_temp_dir(),
            self::VERSION,
            $this->environment,
        );
    }

    public function getLogDir(): string
    {
        return $this->getCacheDir() . '/log';
    }
}
