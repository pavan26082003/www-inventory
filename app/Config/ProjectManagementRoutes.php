<?php

defined('SYSTEMPATH') || exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Project Management Module Routes
|--------------------------------------------------------------------------
| Page routes return HTML. Data/action routes return JSON through the PMS
| API controller, following the existing HRMS module pattern.
|
| PMS scope: project-related work only. No HRMS appraisal, employee
| performance evidence, or all-module work tracking routes are included.
|--------------------------------------------------------------------------
*/

/** @var \CodeIgniter\Router\RouteCollection $routes */

// -----------------------------------------------------------------------------
// Shell / Page routes
// -----------------------------------------------------------------------------
$routes->get('project-management', 'ProjectManagement\ProjectManagementController::index');
$routes->get('project-management/', 'ProjectManagement\ProjectManagementController::index');
$routes->get('project-management/admin', 'ProjectManagement\ProjectManagementController::admin');
$routes->get('project-management/assets/(:segment)', 'ProjectManagement\ProjectManagementController::asset/$1');
$routes->get('project-management/page', 'ProjectManagement\ProjectManagementController::page/dashboard');
$routes->get('project-management/page/(:segment)', 'ProjectManagement\ProjectManagementController::page/$1');
$routes->get('project-management/project/(:num)', 'ProjectManagement\ProjectManagementController::project/$1');
$routes->get('project-management/projects/view/(:num)', 'ProjectManagement\ProjectManagementController::project/$1');
$routes->get('project-management/work-item/(:num)', 'ProjectManagement\ProjectManagementWorkItemController::show/$1');

// -----------------------------------------------------------------------------
// HRMS-style module-local JSON routes
// -----------------------------------------------------------------------------
$routes->get('project-management/readiness', '\Api\V1\ProjectManagement\ProjectManagementApiController::readiness');
$routes->get('project-management/lookups', '\Api\V1\ProjectManagement\ProjectManagementApiController::lookups');
$routes->get('project-management/dashboard/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::dashboard');
$routes->get('project-management/reports/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::reports');

$routes->get('project-management/projects/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::projects');
$routes->get('project-management/projects/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::project/$1');
$routes->post('project-management/projects/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createProject');
$routes->post('project-management/projects/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateProject/$1');
$routes->post('project-management/projects/archive/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::archiveProject/$1');
$routes->post('project-management/projects/update', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateProject');
$routes->post('project-management/projects/(:num)/plan/save', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveProjectPlan/$1');
$routes->post('project-management/projects/(:num)/configuration/save', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveProjectConfiguration/$1');

$routes->get('project-management/people/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::people');
$routes->post('project-management/people/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createPerson');
$routes->post('project-management/people/verify-efactor', '\Api\V1\ProjectManagement\ProjectManagementApiController::verifyEfactorPerson');
$routes->post('project-management/people/sync', '\Api\V1\ProjectManagement\ProjectManagementApiController::syncPeople');
$routes->get('project-management/people/(:num)/profile', '\Api\V1\ProjectManagement\ProjectManagementApiController::personProfile/$1');
$routes->post('project-management/people/(:num)/profile', '\Api\V1\ProjectManagement\ProjectManagementApiController::updatePersonProfile/$1');
$routes->get('project-management/teams/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::teams');
$routes->get('project-management/teams/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::team/$1');
$routes->get('project-management/teams/(:num)/capacity', '\Api\V1\ProjectManagement\ProjectManagementApiController::teamCapacity/$1');
$routes->post('project-management/teams/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createTeam');
$routes->post('project-management/teams/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateTeam/$1');
$routes->post('project-management/teams/archive/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::archiveTeam/$1');
$routes->post('project-management/teams/(:num)/members/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::addTeamMember/$1');
$routes->post('project-management/teams/(:num)/members/(:num)/capacity', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateTeamMemberCapacity/$1/$2');
$routes->post('project-management/teams/members/remove/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeTeamMember/$1');
$routes->post('project-management/teams/(:num)/projects/assign', '\Api\V1\ProjectManagement\ProjectManagementApiController::assignTeamProject/$1');
$routes->post('project-management/teams/(:num)/projects/remove', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeTeamProject/$1');
$routes->get('project-management/projects/(:num)/teams/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::projectTeams/$1');
$routes->get('project-management/projects/(:num)/members/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::projectMembers/$1');
$routes->post('project-management/projects/(:num)/members/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::addProjectMember/$1');
$routes->post('project-management/projects/members/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateProjectMember/$1');
$routes->post('project-management/projects/members/remove/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeProjectMember/$1');

$routes->get('project-management/my-work/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::myWork');

$routes->get('project-management/work-items/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::workItems');
$routes->get('project-management/work-items/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::workItem/$1');
$routes->post('project-management/work-items/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createWorkItem');
$routes->post('project-management/work-items/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateWorkItem/$1');
$routes->post('project-management/work-items/update', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateWorkItem');
$routes->post('project-management/work-items/move/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::moveWorkItem/$1');
$routes->post('project-management/work-items/move', '\Api\V1\ProjectManagement\ProjectManagementApiController::moveWorkItem');
$routes->post('project-management/work-items/archive/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::archiveWorkItem/$1');
$routes->post('project-management/work-items/checklist/add/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::addChecklistItem/$1');
$routes->post('project-management/work-items/checklist/toggle/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::toggleChecklistItem/$1');
$routes->post('project-management/work-items/criteria/add/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::addAcceptanceCriterion/$1');
$routes->post('project-management/work-items/criteria/toggle/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::toggleAcceptanceCriterion/$1');
$routes->get('project-management/work-items/(:num)/relationships', '\Api\V1\ProjectManagement\ProjectManagementWorkItemRelationshipsApiController::index/$1');
$routes->post('project-management/work-items/(:num)/relationships/store', '\Api\V1\ProjectManagement\ProjectManagementWorkItemRelationshipsApiController::create/$1');
$routes->post('project-management/work-items/(:num)/relationships/remove/(:num)', '\Api\V1\ProjectManagement\ProjectManagementWorkItemRelationshipsApiController::remove/$1/$2');

// PMS Custom Fields (Phase 14G)
$routes->get('project-management/custom-fields', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::index');
$routes->get('project-management/custom-fields/context', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::context');
$routes->post('project-management/custom-fields/store', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::create');
$routes->post('project-management/custom-fields/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::update/$1');
$routes->post('project-management/custom-fields/archive/(:num)', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::archive/$1');

// PMS Unified Calendar (Phase 14I)
$routes->get('project-management/calendar/data', '\Api\V1\ProjectManagement\ProjectManagementCalendarApiController::index');

// PMS Timeline / Gantt (Phase 14J)
$routes->get('project-management/timeline/data', '\Api\V1\ProjectManagement\ProjectManagementTimelineApiController::index');

// PMS Global Search + Personal Saved Views (Phase 14H)
$routes->get('project-management/search/data', '\Api\V1\ProjectManagement\ProjectManagementSearchApiController::index');
$routes->get('project-management/saved-views', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::index');
$routes->post('project-management/saved-views/store', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::create');
$routes->post('project-management/saved-views/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::update/$1');
$routes->post('project-management/saved-views/delete/(:num)', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::delete/$1');
$routes->post('project-management/saved-views/default/(:num)', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::setDefault/$1');

$routes->get('project-management/board/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::board');

// Optional Agile capability pack (universal PMS extension)
$routes->get('project-management/projects/(:num)/agile/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::agileWorkspace/$1');
$routes->post('project-management/projects/(:num)/agile/sprints/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createSprint/$1');
$routes->post('project-management/agile/sprints/(:num)/update', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateSprint/$1');
$routes->post('project-management/agile/sprints/(:num)/assign', '\Api\V1\ProjectManagement\ProjectManagementApiController::assignSprintWork/$1');
$routes->post('project-management/agile/sprints/(:num)/remove', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeSprintWork/$1');
$routes->post('project-management/agile/sprints/(:num)/start', '\Api\V1\ProjectManagement\ProjectManagementApiController::startSprint/$1');
$routes->post('project-management/agile/sprints/(:num)/complete', '\Api\V1\ProjectManagement\ProjectManagementApiController::completeSprint/$1');
$routes->post('project-management/agile/backlog/(:num)/readiness', '\Api\V1\ProjectManagement\ProjectManagementApiController::setBacklogReadiness/$1');
$routes->post('project-management/agile/backlog/(:num)/move', '\Api\V1\ProjectManagement\ProjectManagementApiController::moveBacklogItem/$1');
$routes->post('project-management/projects/(:num)/agile/releases/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createRelease/$1');
$routes->post('project-management/agile/releases/(:num)/update', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateRelease/$1');
$routes->post('project-management/agile/releases/(:num)/assign', '\Api\V1\ProjectManagement\ProjectManagementApiController::assignReleaseWork/$1');
$routes->post('project-management/agile/releases/(:num)/remove', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeReleaseWork/$1');
$routes->post('project-management/agile/releases/(:num)/status', '\Api\V1\ProjectManagement\ProjectManagementApiController::transitionRelease/$1');
$routes->post('project-management/work-items/dod/add/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::addDefinitionOfDone/$1');
$routes->post('project-management/work-items/dod/toggle/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::toggleDefinitionOfDone/$1');

$routes->get('project-management/milestones/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::milestones');
$routes->get('project-management/milestones/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::milestone/$1');
$routes->post('project-management/milestones/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createMilestone');
$routes->post('project-management/milestones/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateMilestone/$1');
$routes->post('project-management/milestones/update', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateMilestone');

$routes->get('project-management/meetings/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::meetings');
$routes->get('project-management/meetings/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::meeting/$1');
$routes->post('project-management/meetings/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createMeeting');
$routes->post('project-management/meetings/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateMeeting/$1');
$routes->post('project-management/meetings/action-items/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createMeetingAction');
$routes->post('project-management/meetings/action-items/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateMeetingAction/$1');
$routes->post('project-management/meetings/action-items/convert/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::convertMeetingAction/$1');
$routes->post('project-management/meetings/action-items/convert', '\Api\V1\ProjectManagement\ProjectManagementApiController::convertMeetingAction');

$routes->get('project-management/timesheets/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::timesheets');
$routes->post('project-management/timesheets/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createTimesheet');
$routes->post('project-management/timesheets/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateTimesheet/$1');
$routes->post('project-management/timesheets/submit/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::submitTimesheet/$1');
$routes->post('project-management/timesheets/review/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::reviewTimesheet/$1');

$routes->get('project-management/documents/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::documents');
$routes->get('project-management/documents/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::document/$1');
$routes->post('project-management/documents/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createDocument');
$routes->post('project-management/documents/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateDocument/$1');
$routes->post('project-management/documents/version/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::uploadDocumentVersion/$1');
$routes->post('project-management/documents/archive/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::archiveDocument/$1');
$routes->get('project-management/documents/preview/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::previewDocument/$1');
$routes->get('project-management/documents/download/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::downloadDocument/$1');

$routes->get('project-management/comments/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::comments');
$routes->post('project-management/comments/store', '\Api\V1\ProjectManagement\ProjectManagementApiController::createComment');
$routes->post('project-management/comments/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateComment/$1');
$routes->post('project-management/comments/delete/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::deleteComment/$1');
$routes->post('project-management/comments/thread-status/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::setCommentThreadStatus/$1');
$routes->post('project-management/comments/read', '\Api\V1\ProjectManagement\ProjectManagementApiController::markCommentsRead');
$routes->post('project-management/comments/attachments/upload/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::uploadCommentAttachment/$1');
$routes->get('project-management/comments/attachments/download/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::downloadCommentAttachment/$1');
$routes->get('project-management/projects/(:num)/communication', '\Api\V1\ProjectManagement\ProjectManagementApiController::projectCommunication/$1');

// PMS Messaging: Direct messages + Team/Project channels (Phase 14D1)
$routes->get('project-management/messages/init', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::messagesInit');
$routes->get('project-management/messages/users/search', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::messageUsers');
$routes->get('project-management/messages/thread/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::messageThread/$1');
$routes->post('project-management/messages/direct/start', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::startDirectMessage');
$routes->post('project-management/messages/channel/ensure', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::ensureMessageChannel');
$routes->post('project-management/messages/send', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::sendMessage');
$routes->post('project-management/messages/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::updateMessage/$1');
$routes->post('project-management/messages/delete/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::deleteMessage/$1');
$routes->post('project-management/messages/read', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::markMessageThreadRead');
$routes->get('project-management/messages/saved', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::savedMessages');
$routes->post('project-management/messages/save/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::toggleSavedMessage/$1');
$routes->post('project-management/messages/pin/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::togglePinnedMessage/$1');
$routes->post('project-management/messages/reaction/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::toggleMessageReaction/$1');
$routes->get('project-management/messages/reminders', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::messageReminders');
$routes->post('project-management/messages/reminder/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::setMessageReminder/$1');
$routes->post('project-management/messages/reminders/(:num)/cancel', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::cancelMessageReminder/$1');
$routes->get('project-management/messages/scheduled', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::scheduledMessages');
$routes->post('project-management/messages/schedule', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::scheduleMessage');
$routes->post('project-management/messages/scheduled/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::updateScheduledMessage/$1');
$routes->post('project-management/messages/scheduled/(:num)/cancel', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::cancelScheduledMessage/$1');
$routes->post('project-management/messages/attachments/upload/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::uploadMessageAttachment/$1');
$routes->get('project-management/messages/attachments/download/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::downloadMessageAttachment/$1');

// PMS Collaboration context bridge (Phase 14D2)
$routes->get('project-management/collaboration/share-options', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::shareOptions');
$routes->get('project-management/collaboration/context', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::resolveContext');
$routes->post('project-management/collaboration/share', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::shareContext');
$routes->post('project-management/collaboration/messages/(:num)/link-work-item', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::linkMessageToWorkItem/$1');
$routes->post('project-management/collaboration/messages/(:num)/convert-work-item', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::convertMessageToWorkItem/$1');
$routes->post('project-management/collaboration/messages/(:num)/add-comment', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::addMessageAsComment/$1');

// PMS Notifications / Inbox (Phase 14E1)
$routes->get('project-management/notifications/summary', '\Api\V1\ProjectManagement\ProjectManagementNotificationsApiController::summary');
$routes->get('project-management/notifications/inbox', '\Api\V1\ProjectManagement\ProjectManagementNotificationsApiController::inbox');
$routes->post('project-management/notifications/read/(:num)', '\Api\V1\ProjectManagement\ProjectManagementNotificationsApiController::markRead/$1');
$routes->post('project-management/notifications/read-all', '\Api\V1\ProjectManagement\ProjectManagementNotificationsApiController::markAllRead');

$routes->get('project-management/activity/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::activity');
$routes->get('project-management/settings/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::settingsData');
$routes->get('project-management/settings/profile/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::sharedProfileData');
$routes->post('project-management/settings/profile/save', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveSharedProfile');
$routes->post('project-management/settings/profile/photo', '\Api\V1\ProjectManagement\ProjectManagementApiController::uploadSharedProfilePhoto');
$routes->get('project-management/settings/profile/photo/view', '\Api\V1\ProjectManagement\ProjectManagementApiController::sharedProfilePhotoMedia');
$routes->post('project-management/settings/company/profile', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveSharedCompanyProfile');
$routes->post('project-management/settings/company/logo', '\Api\V1\ProjectManagement\ProjectManagementApiController::uploadSharedCompanyLogo');
$routes->get('project-management/settings/company/logo/view', '\Api\V1\ProjectManagement\ProjectManagementApiController::sharedCompanyLogoMedia');
$routes->post('project-management/settings/company', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveCompanySettings');
$routes->post('project-management/settings/me', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveMySettings');
$routes->post('project-management/settings/templates/(:segment)', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveTemplateConfiguration/$1');
$routes->post('project-management/settings/save', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveSetting');
$routes->get('project-management/roles-permissions/data', '\Api\V1\ProjectManagement\ProjectManagementApiController::rolesPermissionsData');
$routes->post('project-management/roles-permissions/module-role', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveModuleRole');
$routes->post('project-management/roles-permissions/module-role/(:num)/permissions', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveModuleRolePermissions/$1');
$routes->post('project-management/roles-permissions/user-role', '\Api\V1\ProjectManagement\ProjectManagementApiController::assignModuleUserRole');
$routes->post('project-management/roles-permissions/user-overrides', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveModuleUserOverrides');
$routes->post('project-management/roles-permissions/project-role', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveProjectRole');
$routes->post('project-management/roles-permissions/project-role/(:num)/permissions', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveProjectRolePermissions/$1');

// -----------------------------------------------------------------------------
// Canonical /api/v1/project-management routes
// -----------------------------------------------------------------------------
$routes->group('api/v1/project-management', ['namespace' => 'App\Controllers'], static function ($routes) {
    $routes->get('readiness', '\Api\V1\ProjectManagement\ProjectManagementApiController::readiness');
    $routes->get('lookups', '\Api\V1\ProjectManagement\ProjectManagementApiController::lookups');
    $routes->get('dashboard', '\Api\V1\ProjectManagement\ProjectManagementApiController::dashboard');
    $routes->get('reports', '\Api\V1\ProjectManagement\ProjectManagementApiController::reports');

    $routes->get('projects', '\Api\V1\ProjectManagement\ProjectManagementApiController::projects');
    $routes->get('projects/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::project/$1');
    $routes->post('projects', '\Api\V1\ProjectManagement\ProjectManagementApiController::createProject');
    $routes->post('projects/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateProject/$1');
    $routes->post('projects/(:num)/archive', '\Api\V1\ProjectManagement\ProjectManagementApiController::archiveProject/$1');
    $routes->post('projects/(:num)/plan', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveProjectPlan/$1');
    $routes->post('projects/(:num)/configuration', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveProjectConfiguration/$1');

    $routes->get('people', '\Api\V1\ProjectManagement\ProjectManagementApiController::people');
    $routes->post('people', '\Api\V1\ProjectManagement\ProjectManagementApiController::createPerson');
    $routes->post('people/verify-efactor', '\Api\V1\ProjectManagement\ProjectManagementApiController::verifyEfactorPerson');
    $routes->post('people/sync', '\Api\V1\ProjectManagement\ProjectManagementApiController::syncPeople');
    $routes->get('people/(:num)/profile', '\Api\V1\ProjectManagement\ProjectManagementApiController::personProfile/$1');
    $routes->post('people/(:num)/profile', '\Api\V1\ProjectManagement\ProjectManagementApiController::updatePersonProfile/$1');
    $routes->get('teams', '\Api\V1\ProjectManagement\ProjectManagementApiController::teams');
    $routes->get('teams/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::team/$1');
    $routes->get('teams/(:num)/capacity', '\Api\V1\ProjectManagement\ProjectManagementApiController::teamCapacity/$1');
    $routes->post('teams', '\Api\V1\ProjectManagement\ProjectManagementApiController::createTeam');
    $routes->post('teams/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateTeam/$1');
    $routes->post('teams/(:num)/archive', '\Api\V1\ProjectManagement\ProjectManagementApiController::archiveTeam/$1');
    $routes->post('teams/(:num)/members', '\Api\V1\ProjectManagement\ProjectManagementApiController::addTeamMember/$1');
    $routes->post('teams/(:num)/members/(:num)/capacity', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateTeamMemberCapacity/$1/$2');
    $routes->post('team-members/(:num)/remove', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeTeamMember/$1');
    $routes->post('teams/(:num)/projects/assign', '\Api\V1\ProjectManagement\ProjectManagementApiController::assignTeamProject/$1');
    $routes->post('teams/(:num)/projects/remove', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeTeamProject/$1');
    $routes->get('projects/(:num)/teams', '\Api\V1\ProjectManagement\ProjectManagementApiController::projectTeams/$1');
    $routes->get('projects/(:num)/members', '\Api\V1\ProjectManagement\ProjectManagementApiController::projectMembers/$1');
    $routes->post('projects/(:num)/members', '\Api\V1\ProjectManagement\ProjectManagementApiController::addProjectMember/$1');
    $routes->post('project-members/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateProjectMember/$1');
    $routes->post('project-members/(:num)/remove', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeProjectMember/$1');

    $routes->get('work-items', '\Api\V1\ProjectManagement\ProjectManagementApiController::workItems');
    $routes->get('work-items/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::workItem/$1');
    $routes->post('work-items', '\Api\V1\ProjectManagement\ProjectManagementApiController::createWorkItem');
    $routes->post('work-items/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateWorkItem/$1');
    $routes->post('work-items/(:num)/move', '\Api\V1\ProjectManagement\ProjectManagementApiController::moveWorkItem/$1');
    $routes->post('work-items/(:num)/archive', '\Api\V1\ProjectManagement\ProjectManagementApiController::archiveWorkItem/$1');
    $routes->post('work-items/(:num)/checklist', '\Api\V1\ProjectManagement\ProjectManagementApiController::addChecklistItem/$1');
    $routes->post('work-items/checklist/(:num)/toggle', '\Api\V1\ProjectManagement\ProjectManagementApiController::toggleChecklistItem/$1');
    $routes->post('work-items/(:num)/criteria', '\Api\V1\ProjectManagement\ProjectManagementApiController::addAcceptanceCriterion/$1');
    $routes->post('work-items/criteria/(:num)/toggle', '\Api\V1\ProjectManagement\ProjectManagementApiController::toggleAcceptanceCriterion/$1');
    $routes->get('work-items/(:num)/relationships', '\Api\V1\ProjectManagement\ProjectManagementWorkItemRelationshipsApiController::index/$1');
    $routes->post('work-items/(:num)/relationships', '\Api\V1\ProjectManagement\ProjectManagementWorkItemRelationshipsApiController::create/$1');
    $routes->post('work-items/(:num)/relationships/(:num)/remove', '\Api\V1\ProjectManagement\ProjectManagementWorkItemRelationshipsApiController::remove/$1/$2');

    // Database-backed custom fields.
    $routes->get('custom-fields', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::index');
    $routes->get('custom-fields/context', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::context');
    $routes->post('custom-fields', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::create');
    $routes->post('custom-fields/(:num)', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::update/$1');
    $routes->post('custom-fields/(:num)/archive', '\Api\V1\ProjectManagement\ProjectManagementCustomFieldsApiController::archive/$1');

    // Unified PMS Calendar.
    $routes->get('calendar', '\Api\V1\ProjectManagement\ProjectManagementCalendarApiController::index');

    // Timeline / Gantt projection.
    $routes->get('timeline', '\Api\V1\ProjectManagement\ProjectManagementTimelineApiController::index');

    // Global Search + Personal Saved Views.
    $routes->get('search', '\Api\V1\ProjectManagement\ProjectManagementSearchApiController::index');
    $routes->get('saved-views', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::index');
    $routes->post('saved-views', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::create');
    $routes->post('saved-views/(:num)', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::update/$1');
    $routes->post('saved-views/(:num)/delete', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::delete/$1');
    $routes->post('saved-views/(:num)/default', '\Api\V1\ProjectManagement\ProjectManagementSavedViewsApiController::setDefault/$1');

    $routes->get('my-work', '\Api\V1\ProjectManagement\ProjectManagementApiController::myWork');

    $routes->get('board', '\Api\V1\ProjectManagement\ProjectManagementApiController::board');

    // Agile workspace / sprint / backlog / release API parity with module-local routes.
    $routes->get('projects/(:num)/agile', '\Api\V1\ProjectManagement\ProjectManagementApiController::agileWorkspace/$1');
    $routes->post('projects/(:num)/agile/sprints', '\Api\V1\ProjectManagement\ProjectManagementApiController::createSprint/$1');
    $routes->post('agile/sprints/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateSprint/$1');
    $routes->post('agile/sprints/(:num)/assign', '\Api\V1\ProjectManagement\ProjectManagementApiController::assignSprintWork/$1');
    $routes->post('agile/sprints/(:num)/remove', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeSprintWork/$1');
    $routes->post('agile/sprints/(:num)/start', '\Api\V1\ProjectManagement\ProjectManagementApiController::startSprint/$1');
    $routes->post('agile/sprints/(:num)/complete', '\Api\V1\ProjectManagement\ProjectManagementApiController::completeSprint/$1');
    $routes->post('agile/backlog/(:num)/readiness', '\Api\V1\ProjectManagement\ProjectManagementApiController::setBacklogReadiness/$1');
    $routes->post('agile/backlog/(:num)/move', '\Api\V1\ProjectManagement\ProjectManagementApiController::moveBacklogItem/$1');
    $routes->post('projects/(:num)/agile/releases', '\Api\V1\ProjectManagement\ProjectManagementApiController::createRelease/$1');
    $routes->post('agile/releases/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateRelease/$1');
    $routes->post('agile/releases/(:num)/assign', '\Api\V1\ProjectManagement\ProjectManagementApiController::assignReleaseWork/$1');
    $routes->post('agile/releases/(:num)/remove', '\Api\V1\ProjectManagement\ProjectManagementApiController::removeReleaseWork/$1');
    $routes->post('agile/releases/(:num)/status', '\Api\V1\ProjectManagement\ProjectManagementApiController::transitionRelease/$1');
    $routes->post('work-items/(:num)/dod', '\Api\V1\ProjectManagement\ProjectManagementApiController::addDefinitionOfDone/$1');
    $routes->post('work-items/dod/(:num)/toggle', '\Api\V1\ProjectManagement\ProjectManagementApiController::toggleDefinitionOfDone/$1');

    $routes->get('milestones', '\Api\V1\ProjectManagement\ProjectManagementApiController::milestones');
    $routes->get('milestones/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::milestone/$1');
    $routes->post('milestones', '\Api\V1\ProjectManagement\ProjectManagementApiController::createMilestone');
    $routes->post('milestones/update/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateMilestone/$1');
    $routes->get('meetings', '\Api\V1\ProjectManagement\ProjectManagementApiController::meetings');
    $routes->get('meetings/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::meeting/$1');
    $routes->post('meetings', '\Api\V1\ProjectManagement\ProjectManagementApiController::createMeeting');
    $routes->post('meetings/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateMeeting/$1');
    $routes->post('meeting-action-items', '\Api\V1\ProjectManagement\ProjectManagementApiController::createMeetingAction');
    $routes->post('meeting-action-items/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateMeetingAction/$1');
    $routes->post('meeting-action-items/(:num)/convert', '\Api\V1\ProjectManagement\ProjectManagementApiController::convertMeetingAction/$1');
    $routes->get('timesheets', '\Api\V1\ProjectManagement\ProjectManagementApiController::timesheets');
    $routes->post('timesheets', '\Api\V1\ProjectManagement\ProjectManagementApiController::createTimesheet');
    $routes->post('timesheets/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateTimesheet/$1');
    $routes->post('timesheets/(:num)/submit', '\Api\V1\ProjectManagement\ProjectManagementApiController::submitTimesheet/$1');
    $routes->post('timesheets/(:num)/review', '\Api\V1\ProjectManagement\ProjectManagementApiController::reviewTimesheet/$1');
    $routes->get('documents', '\Api\V1\ProjectManagement\ProjectManagementApiController::documents');
    $routes->get('documents/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::document/$1');
    $routes->post('documents', '\Api\V1\ProjectManagement\ProjectManagementApiController::createDocument');
    $routes->post('documents/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateDocument/$1');
    $routes->post('documents/(:num)/version', '\Api\V1\ProjectManagement\ProjectManagementApiController::uploadDocumentVersion/$1');
    $routes->post('documents/(:num)/archive', '\Api\V1\ProjectManagement\ProjectManagementApiController::archiveDocument/$1');
    $routes->get('documents/(:num)/preview', '\Api\V1\ProjectManagement\ProjectManagementApiController::previewDocument/$1');
    $routes->get('documents/(:num)/download', '\Api\V1\ProjectManagement\ProjectManagementApiController::downloadDocument/$1');
    $routes->get('comments', '\Api\V1\ProjectManagement\ProjectManagementApiController::comments');
    $routes->post('comments', '\Api\V1\ProjectManagement\ProjectManagementApiController::createComment');
    $routes->post('comments/(:num)', '\Api\V1\ProjectManagement\ProjectManagementApiController::updateComment/$1');
    $routes->post('comments/(:num)/delete', '\Api\V1\ProjectManagement\ProjectManagementApiController::deleteComment/$1');
    $routes->post('comments/(:num)/thread-status', '\Api\V1\ProjectManagement\ProjectManagementApiController::setCommentThreadStatus/$1');
    $routes->post('comments/read', '\Api\V1\ProjectManagement\ProjectManagementApiController::markCommentsRead');
    $routes->post('comments/(:num)/attachments', '\Api\V1\ProjectManagement\ProjectManagementApiController::uploadCommentAttachment/$1');
    $routes->get('comment-attachments/(:num)/download', '\Api\V1\ProjectManagement\ProjectManagementApiController::downloadCommentAttachment/$1');
    $routes->get('projects/(:num)/communication', '\Api\V1\ProjectManagement\ProjectManagementApiController::projectCommunication/$1');
    $routes->get('messages/init', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::messagesInit');
    $routes->get('messages/users/search', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::messageUsers');
    $routes->get('messages/thread/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::messageThread/$1');
    $routes->post('messages/direct', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::startDirectMessage');
    $routes->post('messages/channel', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::ensureMessageChannel');
    $routes->post('messages', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::sendMessage');
    $routes->post('messages/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::updateMessage/$1');
    $routes->post('messages/(:num)/delete', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::deleteMessage/$1');
    $routes->post('messages/read', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::markMessageThreadRead');
    $routes->get('messages/saved', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::savedMessages');
    $routes->post('messages/(:num)/save', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::toggleSavedMessage/$1');
    $routes->post('messages/(:num)/pin', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::togglePinnedMessage/$1');
    $routes->post('messages/(:num)/reaction', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::toggleMessageReaction/$1');
    $routes->get('messages/reminders', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::messageReminders');
    $routes->post('messages/(:num)/reminder', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::setMessageReminder/$1');
    $routes->post('messages/reminders/(:num)/cancel', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::cancelMessageReminder/$1');
    $routes->get('messages/scheduled', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::scheduledMessages');
    $routes->post('messages/schedule', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::scheduleMessage');
    $routes->post('messages/scheduled/(:num)', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::updateScheduledMessage/$1');
    $routes->post('messages/scheduled/(:num)/cancel', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::cancelScheduledMessage/$1');
    $routes->post('messages/(:num)/attachments', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::uploadMessageAttachment/$1');
    $routes->get('message-attachments/(:num)/download', '\Api\V1\ProjectManagement\ProjectManagementMessagesApiController::downloadMessageAttachment/$1');
    $routes->get('collaboration/share-options', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::shareOptions');
    $routes->get('collaboration/context', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::resolveContext');
    $routes->post('collaboration/share', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::shareContext');
    $routes->post('collaboration/messages/(:num)/link-work-item', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::linkMessageToWorkItem/$1');
    $routes->post('collaboration/messages/(:num)/convert-work-item', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::convertMessageToWorkItem/$1');
    $routes->post('collaboration/messages/(:num)/add-comment', '\Api\V1\ProjectManagement\ProjectManagementCollaborationApiController::addMessageAsComment/$1');
    $routes->get('notifications/summary', '\Api\V1\ProjectManagement\ProjectManagementNotificationsApiController::summary');
    $routes->get('notifications', '\Api\V1\ProjectManagement\ProjectManagementNotificationsApiController::inbox');
    $routes->post('notifications/(:num)/read', '\Api\V1\ProjectManagement\ProjectManagementNotificationsApiController::markRead/$1');
    $routes->post('notifications/read-all', '\Api\V1\ProjectManagement\ProjectManagementNotificationsApiController::markAllRead');
    $routes->get('activity', '\Api\V1\ProjectManagement\ProjectManagementApiController::activity');
    $routes->get('settings', '\Api\V1\ProjectManagement\ProjectManagementApiController::settingsData');
    $routes->get('settings/profile', '\Api\V1\ProjectManagement\ProjectManagementApiController::sharedProfileData');
    $routes->post('settings/profile', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveSharedProfile');
    $routes->post('settings/profile/photo', '\Api\V1\ProjectManagement\ProjectManagementApiController::uploadSharedProfilePhoto');
    $routes->get('settings/profile/photo/view', '\Api\V1\ProjectManagement\ProjectManagementApiController::sharedProfilePhotoMedia');
    $routes->post('settings/company/profile', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveSharedCompanyProfile');
    $routes->post('settings/company/logo', '\Api\V1\ProjectManagement\ProjectManagementApiController::uploadSharedCompanyLogo');
    $routes->get('settings/company/logo/view', '\Api\V1\ProjectManagement\ProjectManagementApiController::sharedCompanyLogoMedia');
    $routes->post('settings/company', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveCompanySettings');
    $routes->post('settings/me', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveMySettings');
    $routes->post('settings/templates/(:segment)', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveTemplateConfiguration/$1');
    $routes->post('settings/legacy', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveSetting');
    $routes->get('roles-permissions', '\Api\V1\ProjectManagement\ProjectManagementApiController::rolesPermissionsData');
    $routes->post('roles-permissions/module-role', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveModuleRole');
    $routes->post('roles-permissions/module-role/(:num)/permissions', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveModuleRolePermissions/$1');
    $routes->post('roles-permissions/user-role', '\Api\V1\ProjectManagement\ProjectManagementApiController::assignModuleUserRole');
    $routes->post('roles-permissions/user-overrides', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveModuleUserOverrides');
    $routes->post('roles-permissions/project-role', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveProjectRole');
    $routes->post('roles-permissions/project-role/(:num)/permissions', '\Api\V1\ProjectManagement\ProjectManagementApiController::saveProjectRolePermissions/$1');
});
