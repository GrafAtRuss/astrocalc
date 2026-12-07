<?php

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Extension\AstrocalcComponent;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Ermakov\\Component\\Astrocalc'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Ermakov\\Component\\Astrocalc'));
        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new AstrocalcComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));

                return $component;
            }
        );
    }
};
