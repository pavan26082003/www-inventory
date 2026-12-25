<?php

/**
 * Central Messaging API routes.
 *
 * Include once from app/Config/Routes.php:
 *   if (is_file(APPPATH . 'Config/Messaging/Routes.php')) {
 *       require APPPATH . 'Config/Messaging/Routes.php';
 *   }
 */

if (defined('EFACTOR_MESSAGING_ROUTES_LOADED')) {
    return;
}
define('EFACTOR_MESSAGING_ROUTES_LOADED', true);

$routes->group('api/v1/messaging', static function ($routes) {
    $routes->get('health', '\\Api\\V1\\Messaging\\MessagingApiController::health');
    $routes->get('init', '\\Api\\V1\\Messaging\\MessagingApiController::init');
    $routes->post('init', '\\Api\\V1\\Messaging\\MessagingApiController::init');
    $routes->get('users/search', '\\Api\\V1\\Messaging\\MessagingApiController::searchUsers');
    $routes->get('threads', '\\Api\\V1\\Messaging\\MessagingApiController::threads');
    $routes->get('thread/(:num)', '\\Api\\V1\\Messaging\\MessagingApiController::thread/$1');

    // Resource-style aliases for new module integrations. Existing Build 01
    // routes remain intact so the HRMS frontend response contract is stable.
    $routes->get('conversations', '\\Api\\V1\\Messaging\\MessagingApiController::threads');
    $routes->post('conversations/direct', '\\Api\\V1\\Messaging\\MessagingApiController::startDirect');
    $routes->get('conversations/(:num)', '\\Api\\V1\\Messaging\\MessagingApiController::thread/$1');
    $routes->get('conversations/(:num)/messages', '\\Api\\V1\\Messaging\\MessagingApiController::thread/$1');
    $routes->post('messages/send', '\\Api\\V1\\Messaging\\MessagingApiController::send');
    $routes->post('conversations/(:num)/read', '\\Api\\V1\\Messaging\\MessagingApiController::threadRead/$1');

    $routes->post('start-direct', '\\Api\\V1\\Messaging\\MessagingApiController::startDirect');
    $routes->post('start-group', '\\Api\\V1\\Messaging\\MessagingApiController::startGroup');
    $routes->post('thread/(:num)/accept', '\\Api\\V1\\Messaging\\MessagingApiController::acceptThread/$1');
    $routes->post('thread/(:num)/decline', '\\Api\\V1\\Messaging\\MessagingApiController::declineThread/$1');
    $routes->get('group/(:num)/members', '\\Api\\V1\\Messaging\\MessagingApiController::groupMembers/$1');

    $routes->post('send', '\\Api\\V1\\Messaging\\MessagingApiController::send');
    $routes->post('mark-read', '\\Api\\V1\\Messaging\\MessagingApiController::markRead');
    $routes->post('thread/(:num)/read', '\\Api\\V1\\Messaging\\MessagingApiController::threadRead/$1');

    $routes->post('(:num)/edit', '\\Api\\V1\\Messaging\\MessagingApiController::editMessage/$1');
    $routes->post('(:num)/delete', '\\Api\\V1\\Messaging\\MessagingApiController::deleteMessage/$1');
    $routes->post('(:num)/reaction', '\\Api\\V1\\Messaging\\MessagingApiController::toggleReaction/$1');

    $routes->post('thread/(:num)/flags', '\\Api\\V1\\Messaging\\MessagingApiController::updateThreadFlags/$1');
    $routes->post('group/(:num)/rename', '\\Api\\V1\\Messaging\\MessagingApiController::renameGroup/$1');
    $routes->post('group/(:num)/members/add', '\\Api\\V1\\Messaging\\MessagingApiController::addGroupMembers/$1');
    $routes->post('group/(:num)/members/remove', '\\Api\\V1\\Messaging\\MessagingApiController::removeGroupMember/$1');
    $routes->post('group/(:num)/leave', '\\Api\\V1\\Messaging\\MessagingApiController::leaveGroup/$1');

    $routes->get('search', '\\Api\\V1\\Messaging\\MessagingApiController::searchConversations');
    $routes->get('thread/(:num)/search', '\\Api\\V1\\Messaging\\MessagingApiController::searchInThread/$1');
    $routes->get('attachment/(:num)', '\\Api\\V1\\Messaging\\MessagingApiController::downloadAttachment/$1');
    $routes->get('attachments/(:num)', '\\Api\\V1\\Messaging\\MessagingApiController::downloadAttachment/$1');
});
