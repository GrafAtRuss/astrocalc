<?php

namespace Joomla\Plugin\WebServices\Astrocalc\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Router\Route;

class Astrocalc extends CMSPlugin
{
    public function onBeforeApiRoute($subject): void
    {
        $router = is_object($subject) && method_exists($subject, 'getRouter') ? $subject->getRouter() : $subject;

        if (!is_object($router) || !method_exists($router, 'addRoutes')) {
            return;
        }

        $formats = ['application/vnd.api+json', 'application/json'];
        $private = [
            'component' => 'com_astrocalc',
            'format' => $formats,
            'public' => false,
        ];
        $public = $private;
        $public['public'] = true;

        $router->addRoutes([
            new Route(['GET', 'POST'], 'v1/astrocalc/natal', 'astro.natal', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/psychomatrix', 'astro.psychomatrix', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/horoscope', 'astro.horoscope', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/appconfig', 'astro.appconfig', [], $public),
        ]);
    }
}
