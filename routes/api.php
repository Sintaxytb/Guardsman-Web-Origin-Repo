<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StoredUsersController;
use App\Http\Controllers\PunishmentsController;
use App\Http\Controllers\PanelAdministrationController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\GameAPIController;
use App\Http\Controllers\DiscordAPIController;
use App\Http\Controllers\GroupsController;
use App\Http\Controllers\PublicAPIController;
use App\Http\Middleware\EnsureDiscordAPIHasAuthorization;
use App\Http\Middleware\EnsureGameAPIHasAuthorization;
use App\Http\Middleware\EnsurePublicAPIHasAuthorization;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// BEGIN AUTH ROUTES \\
Route::post('user/login/guardsman', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['web'])->group(function () {
    Route::get('user/login/roblox', [AuthController::class, 'loginRoblox']);
    Route::get('user/login/discord', [AuthController::class, 'loginDiscord']);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::put('user/create-password', [AuthController::class, 'createPassword']);
    Route::get('user', [AuthController::class, 'user']);
    Route::delete('user/logout', [AuthController::class, 'logout']);
    Route::patch('user/change-password', [AuthController::class, 'changePassword']);
    Route::get('user/api-keys', [AuthController::class, 'apiKeys']);
    Route::post('user/api-key/{name}', [AuthController::class, 'createAPIKey'])->middleware('permission:development:development');
    Route::delete('user/api-key/{id}', [AuthController::class, 'deleteAPIKey']);
    Route::get('user/groups', [AuthController::class, 'getUserGroups']);
});

// END AUTH ROUTES \\

// BEGIN DISCORD ROUTES \\
Route::middleware([EnsureDiscordAPIHasAuthorization::class])->group(function () {
    Route::post('discord/bot/startup', [DiscordAPIController::class, 'onBotStartup']);
    Route::patch('discord/bot/checkin', [DiscordAPIController::class, 'onBotPing']);
    Route::get('discord/search/{query}', [DiscordAPIController::class, 'searchUser']);
    Route::get('discord/user/by-username/{username}', [DiscordAPIController::class, 'getUserByUsername']);
    Route::get('discord/user/by-discord/{userId}', [DiscordAPIController::class, 'getUserByDiscordId']);
    Route::get('discord/user/{id}', [DiscordAPIController::class, 'getUserByGuardsmanId']);
    Route::post('discord/user/{id}/punishment', [DiscordAPIController::class, 'punishUser']);
    Route::get('discord/{guildId}/settings', [DiscordAPIController::class, 'getGuildConfiguration']);
    Route::put('discord/{guildId}/settings', [DiscordAPIController::class, 'setGuildConfiguration']);
});
// END DISCORD ROUTES \\

// BEGIN GAME ROUTES \\
Route::middleware([EnsureGameAPIHasAuthorization::class])->group(function () {
    Route::post('game/{id}', [GameAPIController::class, 'serverStarted']);
    Route::get('game/{id}/player/{identifier}', [GameAPIController::class, 'getPlayer']);
    Route::post('game/{id}/player/{identifier}', [GameAPIController::class, 'createPlayer']);
    Route::post('game/{id}/player/{identifier}/punishment', [GameAPIController::class, 'punishUser']);
    Route::delete('game/{id}/player/{identifier}/punishment/{punishmentId}', [GameAPIController::class, 'liftPunishment']);
    Route::post('game/{id}/player/{identifier}/hash', [GameAPIController::class, 'submitHash']);
    Route::patch('game/{id}', [GameAPIController::class, 'updateServer']);
    Route::delete('game/{id}', [GameAPIController::class, 'deleteServer']);
    Route::post('game/{id}/exploit-log', [GameAPIController::class, 'exploitLog']);
});
// END GAME ROUTES \\

// BEGIN PUBLIC API ROUTES \\
Route::middleware([EnsurePublicAPIHasAuthorization::class])->group(function () {
    Route::get('users/{identifier}', [PublicAPIController::class, 'getUser']);
});

Route::get('punishments/types', [PunishmentsController::class, 'getPunishmentTypes']);
// END PUBLIC API ROUTES \\

// INTERNAL API CALLS
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('servers', [GameAPIController::class, 'getServers'])->middleware('permission:manage:servers');
    Route::post('game/{id}/message/{topic}', [GameAPIController::class, 'messageServer'])->middleware('permission:manage:servers');
    Route::post('game/{id}/remote-execute', [GameAPIController::class, 'remoteExecute'])->middleware('permission:development:remote-execute');
    Route::post('game/{id}/close-server', [GameAPIController::class, 'closeServer'])->middleware('permission:development:remote-execute');

    Route::get('audits', [AuditLogController::class, 'getAuditLogs']);
    Route::get('audits/by-moderator/{moderator}', [AuditLogController::class, 'getAuditsByModerator']);

    Route::get('permissions', [AuthController::class, 'getPermissions']);
    Route::post('permission', [AuthController::class, 'createPermission'])->middleware('permission:administrate:manage-permissions');
    Route::delete('permission', [AuthController::class, 'deletePermission'])->middleware('permission:administrate:manage-permissions');
    Route::get('roles', [AuthController::class, 'getRoles']);
    Route::put('roles/{role}', [AuthController::class, 'updateRole'])->middleware('permission:administrate:manage-panel');
    Route::delete('roles/{role}', [AuthController::class, 'deleteRole'])->middleware('permission:administrate:manage-panel');

    Route::get('thumbnail/{userId}', [StoredUsersController::class, 'getThumbnail']);
    Route::get('user/{identifier}', [StoredUsersController::class, 'getUser'])->middleware('permission:moderate:search');
    Route::get('user/{id}/accounts', [StoredUsersController::class, 'getAccounts'])->middleware('permission:moderate:search');
    Route::get('search/{identifier}', [StoredUsersController::class, 'searchUser'])->middleware('permission:moderate:search,administrate:manage-group');

    Route::patch('user/{id}', [StoredUsersController::class, 'updateUser'])->middleware('permission:moderate:moderate,administrate:administrate');
    Route::post('remote-execute/{jobId}', [GameAPIController::class, 'remoteExecute'])->middleware('permission:development:remote-execute');

    Route::get('punishments', [PunishmentsController::class, 'getPunishments'])->middleware('permission:moderate:search,moderate:moderate');
    Route::get('punishments/by-moderator/{moderator}', [PunishmentsController::class, 'getPunishmentsByModerator'])->middleware('permission:moderate:moderate,administrate:administrate');

    Route::post('user/{user}/punishment', [PunishmentsController::class, 'punishUserByGuardsmanId'])->middleware('permission:moderate:moderate');
    Route::patch('user/{username}/punishment/{punishmentId}/reinstate', [PunishmentsController::class, 'reinstatePunishment'])->middleware('permission:moderate:moderate');
    Route::get('user/{user}/punishment/{id}/evidence', [PunishmentsController::class, 'getPunishmentEvidence'])->middleware('permission:moderate:search,moderate:moderate');
    Route::patch('user/{user}/punishment/{id}/evidence', [PunishmentsController::class, 'updateEvidence'])->middleware('permission:moderate:moderate');
    Route::delete('user/{username}/punishment/{punishmentId}/disable', [PunishmentsController::class, 'disablePunishment'])->middleware('permission:moderate:moderate');
    Route::delete('user/{username}/punishment/{punishmentId}/full', [PunishmentsController::class, 'deletePunishment'])->middleware('permission:moderate:moderate');

    Route::get('administrators', [PanelAdministrationController::class, 'getAdministrators'])->middleware('permission:administrate:administrate');

    Route::get('shout', [PanelAdministrationController::class, 'getShout']);
    Route::put('shout', [PanelAdministrationController::class, 'updateShout'])->middleware('permission:administrate:manage-panel');

    Route::post('create-user', [AuthController::class, 'createUser'])->middleware('permission:administrate:make-user');
    Route::delete('delete-user/{user}', [AuthController::class, 'deleteUser'])->middleware('permission:administrate:make-user');

    // BEGIN GROUPS API ROUTES \\
    Route::get('group/{id}', [GroupsController::class, 'getGroup'])->middleware('permission:administrate:manage-group');
    Route::get('groups', [GroupsController::class, 'getGroups'])->middleware('permission:administrate:manage-group');
    Route::post('group/create', [GroupsController::class, 'createGroup'])->middleware('permission:administrate:manage-group');
    Route::patch('group/{id}/users', [GroupsController::class, 'updateGroupUsers'])->middleware('permission:administrate:manage-group');
    Route::post('group/{id}/game', [GroupsController::class, 'addGroupGame'])->middleware('permission:administrate:manage-group');
    Route::delete('group/{id}/game/{placeId}', [GroupsController::class, 'removeGroupGame'])->middleware('permission:administrate:manage-group');
    Route::patch('user/{userId}/group/{groupId}/roles', [GroupsController::class, 'updateUserRoles'])->middleware('permission:administrate:manage-group');
    Route::delete('group/{id}', [GroupsController::class, 'deleteGroup'])->middleware('permission:administrate:manage-group');

    Route::post('group/{id}/role', [GroupsController::class, 'createGroupRole'])->middleware('permission:administrate:manage-group');
    Route::post('group/{id}/permission', [GroupsController::class, 'createGroupPermission'])->middleware('permission:administrate:manage-permissions');

    Route::patch('group/{id}/role', [GroupsController::class, 'updateGroupRole'])->middleware('permission:administrate:manage-group');

    Route::delete('group/{id}/role', [GroupsController::class, 'deleteGroupRole'])->middleware('permission:administrate:manage-group');
    Route::delete('group/{id}/permission', [GroupsController::class, 'deleteGroupPermission'])->middleware('permission:administrate:manage-permissions');

    // END GROUPS API ROUTES \\

});
