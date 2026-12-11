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
            'v1/astrocalc/cron',
        ];
        $routes = [
            new Route(['GET', 'POST'], 'v1/astrocalc/natal', 'astro.natal', [], $public),
            new Route(['GET', 'POST'], 'v1/astrocalc/psychomatrix', 'astro.psychomatrix', [], $public),
            new Route(['GET', 'POST'], 'v1/astrocalc/horoscope', 'astro.horoscope', [], $public),
            new Route(['GET', 'POST'], 'v1/astrocalc/biorhythm', 'astro.biorhythm', [], $public),
            new Route(['GET', 'POST'], 'v1/astrocalc/tarot/day', 'astro.tarotday', [], $public),
            new Route(['GET', 'POST'], 'v1/astrocalc/tarot/week', 'astro.tarotweek', [], $public),
            new Route(['GET', 'POST'], 'v1/astrocalc/access', 'astro.access', [], $public),
            new Route(['GET', 'POST'], 'v1/astrocalc/cron', 'astro.cron', [], $public),
        ];

        foreach ($paths as $path) {
            $routes[] = new Route(['OPTIONS'], $path, 'astro.options', [], $public);
        }

        $router->addRoutes($routes);
    }
}
