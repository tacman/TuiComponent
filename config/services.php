<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Service configuration for this HTTP-less console application.
 * With so few services, plain PHP is lighter than YAML (no symfony/yaml needed).
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()      // Automatically injects dependencies into services.
            ->autoconfigure(); // Auto-tags services (e.g. console commands).

    // Make classes in src/ available as services (one service per class).
    $services->load('App\\', '../src/');
};
