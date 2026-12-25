<?php

declare(strict_types=1);

/**
 * Reusable ERP Tracking UI routes.
 *
 * API endpoints for this project live under /API/V1/Tracking/*.php,
 * matching the existing ERP API folder pattern.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */

// Demo/common pages. These are optional helpers for testing the tracking core.
$routes->get('tracking/demo', 'Tracking\TrackingController::demo');
$routes->get('tracking/live-map', 'Tracking\TrackingController::liveMap');
$routes->get('tracking/session/(:num)', 'Tracking\TrackingController::session/$1');
