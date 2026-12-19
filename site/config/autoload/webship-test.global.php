<?php

/**
 * The configuration of the test app of webship/laminas-steps: the database,
 * the session login with the accounts of the users table, the roles and what
 * each may open, and the services of the album pages.
 *
 * The database is the one of the container (DDEV: host "db", database, user
 * and password "db"); WEBSHIP_TEST_DB_* environment variables replace it.
 */

declare(strict_types=1);

use Laminas\ServiceManager\AbstractFactory\ReflectionBasedAbstractFactory;
use Mezzio\Authentication\AuthenticationInterface;
use Mezzio\Authentication\Session\PhpSession;
use Mezzio\Authentication\UserRepository\PdoDatabase;
use Mezzio\Authentication\UserRepositoryInterface;
use Mezzio\Authorization\AuthorizationInterface;
use Mezzio\Authorization\Rbac\LaminasRbac;

$env = static fn (string $name, string $default): string => getenv($name) !== false && getenv($name) !== '' ? (string) getenv($name) : $default;
$host = $env('WEBSHIP_TEST_DB_HOST', 'db');
$name = $env('WEBSHIP_TEST_DB_NAME', 'db');
$user = $env('WEBSHIP_TEST_DB_USER', 'db');
$password = $env('WEBSHIP_TEST_DB_PASSWORD', 'db');

return [
    'db' => [
        'driver'   => 'Pdo_Mysql',
        'hostname' => $host,
        'database' => $name,
        'username' => $user,
        'password' => $password,
        'charset'  => 'utf8mb4',
    ],
    'authentication' => [
        'pdo' => [
            'dsn'             => sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name),
            'username'        => $user,
            'password'        => $password,
            'table'           => 'users',
            'field'           => [
                'identity' => 'username',
                'password' => 'password',
            ],
            'sql_get_roles'   => 'SELECT role FROM users WHERE username = :identity',
            'sql_get_details' => 'SELECT email, display_name FROM users WHERE username = :identity',
        ],
        'redirect' => '/login',
        'username' => 'username',
        'password' => 'password',
    ],
    'mezzio-authorization-rbac' => [
        // A role and the roles it hands its permissions on to: an editor may do all a viewer may,
        // an administrator all an editor may.
        'roles' => [
            'administrator' => [],
            'editor'        => ['administrator'],
            'viewer'        => ['editor'],
        ],
        'permissions' => [
            'viewer'        => ['account', 'album'],
            'editor'        => ['album.add', 'album.edit'],
            'administrator' => ['album.delete'],
        ],
    ],
    'templates' => [
        'paths' => [
            'partial' => ['templates/partial'],
        ],
    ],
    'dependencies' => [
        'aliases' => [
            AuthenticationInterface::class => PhpSession::class,
            UserRepositoryInterface::class => PdoDatabase::class,
            AuthorizationInterface::class  => LaminasRbac::class,
        ],
        'abstract_factories' => [
            ReflectionBasedAbstractFactory::class,
        ],
    ],
];
