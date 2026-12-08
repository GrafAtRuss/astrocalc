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

        $public = [
            'component' => 'com_astrocalc',
            'format' => $formats,
            'public' => true,
        ];
        $paths = [
            'v1/astrocalc/natal',
            'v1/astrocalc/psychomatrix',
            'v1/astrocalc/horoscope',
            'v1/astrocalc/biorhythm',
            'v1/astrocalc/tarot/day',
            'v1/astrocalc/tarot/week',
            'v1/astrocalc/access',
        ];
        $routes = [
            new Route(['GET', 'POST'], 'v1/astrocalc/natal', 'astro.natal', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/psychomatrix', 'astro.psychomatrix', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/horoscope', 'astro.horoscope', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/biorhythm', 'astro.biorhythm', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/tarot/day', 'astro.tarotday', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/tarot/week', 'astro.tarotweek', [], $private),
            new Route(['GET', 'POST'], 'v1/astrocalc/access', 'astro.access', [], $private),
        ];

        foreach ($paths as $path) {
            $routes[] = new Route(['OPTIONS'], $path, 'astro.options', [], $public);
        }

        $router->addRoutes($routes);
    }
}
