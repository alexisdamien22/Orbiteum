<?php

header('Content-Type: application/json');

require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/Controllers/AgentsController.php';
require_once __DIR__ . '/Controllers/ServersController.php';
require_once __DIR__ . '/Controllers/HostsController.php';
require_once __DIR__ . '/Controllers/GamesController.php';
require_once __DIR__ . '/Controllers/ConfigsController.php';
require_once __DIR__ . '/Controllers/JobsController.php';
require_once __DIR__ . '/Controllers/ProfilesController.php';

$router = new Router();

//AGENT ROUTES
$router->post('/api/agents/register',[AgentsController::class, 'register']);
$router->post('/api/agents/heartbeat',[AgentsController::class, 'heartbeat']);

// SERVER ROUTES
$router->get('/api/servers', [ServersController::class, 'list']);
$router->get('/api/servers/:id', [ServersController::class, 'get']);
$router->post('/api/servers', [ServersController::class, 'create']);
$router->delete('/api/servers/:id', [ServersController::class, 'delete']);

// HOST ROUTES
$router->get('/api/hosts', [HostsController::class, 'list']);
$router->get('/api/hosts/:id', [HostsController::class, 'get']);
$router->post('/api/hosts', [HostsController::class, 'create']);
$router->put('/api/hosts/:id', [HostsController::class, 'update']);
$router->delete('/api/hosts/:id', [HostsController::class, 'delete']);

// GAME ROUTES
$router->get('/api/games', [GamesController::class, 'list']);

// CONSOLE
$router->get('/api/servers/:id/console', [ServersController::class, 'getConsole']);
$router->post('/api/servers/:id/console', [ServersController::class, 'sendConsoleCommand']);

// JOB ROUTES
$router->post('/api/agents/jobs/claim',[JobsController::class, 'claim']);
$router->post('/api/jobs/:id/start',[JobsController::class, 'start']);
$router->post('/api/jobs/:id/complete',[JobsController::class, 'complete']);
$router->post('/api/jobs/:id/fail',[JobsController::class, 'fail']);

// PROFILE ROUTES
$router->get('/api/profiles/:id',[ProfilesController::class, 'get']);

// CONFIG FILES
$router->get('/api/servers/:id/configs', [ConfigsController::class, 'list']);
$router->post('/api/servers/:id/configs', [ConfigsController::class, 'create']);

$router->get('/api/configs/:config_id', [ConfigsController::class, 'get']);
$router->put('/api/configs/:config_id', [ConfigsController::class, 'update']);
$router->delete('/api/configs/:config_id', [ConfigsController::class, 'delete']);

// METRICS
$router->get('/api/servers/:id/metrics', [ServersController::class, 'getMetrics']);

$router->dispatch();