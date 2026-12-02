<?php

session_start();

spl_autoload_register(function ($class) {
    $file = __DIR__ . '/../' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/../app/functions.php';
require_once __DIR__ . '/../Controllers/AuthHelpers.php';

use Core\Router;

$router = new Router();

// Rotte Auth
$router->add('GET', 'login', 'AuthController@showLogin');
$router->add('POST', 'login', 'AuthController@login');
$router->add('GET', 'register', 'AuthController@showRegister');
$router->add('POST', 'register', 'AuthController@register');
$router->add('GET', 'logout', 'AuthController@logout');

// Rotte Login Social
$router->add('GET', 'auth/google', 'AuthController@loginWithGoogle');
$router->add('POST', 'auth/google', 'AuthController@handleGoogleAccount');
$router->add('GET', 'auth/google/callback', 'AuthController@googleCallback');
$router->add('POST', 'auth/google/token', 'AuthController@googleOneTapCallback');
$router->add('GET', 'auth/github', 'AuthController@loginWithGithub');

// Rotte Password Reset
$router->add('GET', 'forgot-password', 'ForgotPasswordController@show');
$router->add('POST', 'forgot-password', 'ForgotPasswordController@handleRequest');

// Rotte Dashboard
$router->add('GET', '', 'DashboardController@index');
$router->add('GET', 'dashboard', 'DashboardController@index');

// Rotte User/Profile
$router->add('GET', 'user/profile', 'UserController@profile');
$router->add('POST', 'user/profile', 'UserController@profile');
$router->add('GET', 'user/change-password', 'UserController@changePassword');
$router->add('POST', 'user/change-password', 'UserController@changePassword');

// Rotte Challenges
$router->add('GET', 'challenges/create', 'ChallengeController@create');
$router->add('POST', 'challenges/store', 'ChallengeController@store');
$router->add('GET', 'challenges/show', 'ChallengeController@show');
$router->add('GET', 'challenges/join', 'ChallengeController@join');
$router->add('POST', 'challenges/join', 'ChallengeController@join');
$router->add('POST', 'challenges/accept', 'ChallengeController@accept');
$router->add('POST', 'challenges/delete', 'ChallengeController@delete');

// Rotte Battles
$router->add('GET', 'battle/create', 'BattleController@create');
$router->add('POST', 'battle/store', 'BattleController@store');
$router->add('GET', 'battle/play', 'BattleController@play');
$router->add('GET', 'battle/result', 'BattleController@result');
$router->add('GET', 'battle/delete', 'BattleController@delete');
$router->add('POST', 'battle/delete', 'BattleController@delete');
$router->add('GET', 'battle/join', 'BattleController@join');
$router->add('POST', 'battle/join', 'BattleController@join');
$router->add('GET', 'api/battle/state', 'BattleController@apiState');

// Rotte Client Email Interno (PokéMail — tutto dentro il Pokédex)
$router->add('GET', 'mail', 'MailController@index');
$router->add('GET', 'mail/reply', 'MailController@publicReply');
$router->add('POST', 'mail/reply', 'MailController@publicReply');
$router->add('POST', 'mail/send', 'MailController@send');
$router->add('POST', 'mail/decline', 'MailController@decline');
$router->add('POST', 'mail/delete', 'MailController@delete');
$router->add('POST', 'mail/settings', 'MailController@saveSettings');
$router->add('POST', 'mail/test-smtp', 'MailController@testSmtp');
$router->add('POST', 'api/mail/send', 'MailController@apiSend');
$router->add('GET', 'api/mail/unread', 'MailController@apiUnread');

// API REST (interagiscono con il database MySQL via PDO)
$router->add('POST', 'api/auth/login', 'Api\AuthApiController@login');
$router->add('POST', 'api/auth/register', 'Api\AuthApiController@register');
$router->add('POST', 'api/auth/logout', 'Api\AuthApiController@logout');
$router->add('GET', 'api/auth/me', 'Api\AuthApiController@me');

$router->add('GET', 'api/challenges', 'Api\ChallengeApiController@index');
$router->add('GET', 'api/challenges/show', 'Api\ChallengeApiController@show');
$router->add('POST', 'api/challenges/store', 'Api\ChallengeApiController@store');
$router->add('POST', 'api/challenges/accept', 'Api\ChallengeApiController@accept');
$router->add('POST', 'api/challenges/delete', 'Api\ChallengeApiController@delete');

// API Pokemon
$router->add('GET', 'api/pokemon/list', 'Api\PokemonApiController@list');
$router->add('GET', 'api/pokemon/detail', 'Api\PokemonApiController@detail');

// Esecuzione Request
$url = $_GET['url'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$router->dispatch($method, $url);
