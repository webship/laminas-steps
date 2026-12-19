<?php

/**
 * The routes of the test app of webship/laminas-steps, added to the routes of
 * the skeleton by the build of the app. The album pages follow the album
 * module of the official getting-started tutorial (BSD-3-Clause), on
 * middleware: a list with pages, add, edit and delete with a confirmation.
 * Every album page needs a session (the login form) and a role that may open
 * it (role-based access control).
 */

declare(strict_types=1);

use App\Album\AlbumDeleteHandler;
use App\Album\AlbumFormHandler;
use App\Album\AlbumListHandler;
use App\Auth\AccountHandler;
use App\Auth\LoginHandler;
use App\Auth\LogoutHandler;
use App\Handler\FailingHandler;
use Mezzio\Application;
use Mezzio\Authentication\AuthenticationMiddleware;
use Mezzio\Authorization\AuthorizationMiddleware;

return static function (Application $app): void {
    $guarded = static fn (string $handler): array => [AuthenticationMiddleware::class, AuthorizationMiddleware::class, $handler];

    $app->route('/login', LoginHandler::class, ['GET', 'POST'], 'login');
    $app->route('/logout', LogoutHandler::class, ['GET', 'POST'], 'logout');
    $app->get('/account', $guarded(AccountHandler::class), 'account');

    $app->get('/album', $guarded(AlbumListHandler::class), 'album');
    $app->route('/album/add', $guarded(AlbumFormHandler::class), ['GET', 'POST'], 'album.add');
    $app->route('/album/edit/{id:\d+}', $guarded(AlbumFormHandler::class), ['GET', 'POST'], 'album.edit');
    $app->route('/album/delete/{id:\d+}', $guarded(AlbumDeleteHandler::class), ['GET', 'POST'], 'album.delete');

    // The one fixture route of the pack: a page that fails, for the steps that read the error page.
    $app->get('/webship-test/error', FailingHandler::class, 'webship-test.error');
};
