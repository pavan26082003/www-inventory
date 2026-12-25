<?php

$routes->group('customer-tickets', function($routes) {

    $routes->get('/', 'CustomerTickets::index');
    $routes->get('view/(:num)', 'CustomerTickets::view/$1');

});
