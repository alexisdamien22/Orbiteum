<?php

header(
    'Access-Control-Allow-Origin: *'
);

header(
    'Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS'
);

header(
    'Access-Control-Allow-Headers: Content-Type'
);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {

    http_response_code(204);

    exit;
}

header('Content-Type: application/json');

require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/Controllers/AgentsController.php';
require_once __DIR__ . '/Controllers/AgentApplicationsController.php';
require_once __DIR__ . '/Controllers/ServersController.php';
require_once __DIR__ . '/Controllers/HostsController.php';
require_once __DIR__ . '/Controllers/GamesController.php';
require_once __DIR__ . '/Controllers/ConfigsController.php';
require_once __DIR__ . '/Controllers/JobsController.php';
require_once __DIR__ . '/Controllers/InstallationJobsController.php';
require_once __DIR__ . '/Controllers/ProfilesController.php';
require_once __DIR__ . '/Controllers/ServerSoftwareController.php';
require_once __DIR__ . '/Controllers/SoftwareOptionsController.php';
require_once __DIR__ . '/Controllers/FrontendConfigController.php';
require_once __DIR__ . '/Controllers/MigrationController.php';

$router = new Router();

//AGENT ROUTES
$router->post('/api/agents/register',[AgentsController::class, 'register']);
$router->post('/api/agents/heartbeat',[AgentsController::class, 'heartbeat']);
$router->put('/api/agents/manager-root',[AgentsController::class, 'updateManagerRoot']);
$router->put('/api/agents/runtimes', [AgentsController::class, 'syncRuntimes']);

//AGENT APPLICATION ROUTES
$router->put('/api/agents/servers/:id/runtime-config',[AgentApplicationsController::class, 'updateRuntimeConfig']);
$router->get('/api/agents/servers',[AgentApplicationsController::class, 'listRestorable']);
$router->put('/api/agents/servers/:id/status',[AgentApplicationsController::class, 'updateStatus']);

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
$router->get('/api/hosts/:id/check', [HostsController::class, 'check']);
$router->post('/api/hosts/:id/migrate', [HostsController::class, 'migrate']);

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
$router->get('/api/jobs',[JobsController::class, 'list']);
$router->post('/api/jobs',[JobsController::class, 'create']);
$router->get('/api/jobs/:id',[JobsController::class, 'get']);

// INSTALLATION JOB ROUTES
$router->get('/api/installation-jobs',[InstallationJobsController::class, 'list']);
$router->get('/api/installation-jobs/:id',[InstallationJobsController::class, 'get']);

// PROFILE ROUTES
$router->get('/api/profiles/:id',[ProfilesController::class, 'get']);
$router->get('/api/profiles',[ProfilesController::class, 'list']);
$router->post('/api/profiles',[ProfilesController::class, 'create']);

// SERVER SOFTWARE ROUTES
$router->get('/api/software',[ServerSoftwareController::class, 'list']);
$router->get('/api/software/:id',[ServerSoftwareController::class, 'get']);

// SOFTWARE OPTIONS ROUTES
$router->get('/api/software/:id/options/:field',[SoftwareOptionsController::class, 'get']);

// CONFIG FILES
$router->get('/api/servers/:id/configs', [ConfigsController::class, 'list']);
$router->post('/api/servers/:id/configs', [ConfigsController::class, 'create']);

$router->get('/api/configs/:config_id', [ConfigsController::class, 'get']);
$router->put('/api/configs/:config_id', [ConfigsController::class, 'update']);
$router->delete('/api/configs/:config_id', [ConfigsController::class, 'delete']);

// METRICS
$router->get('/api/servers/:id/metrics', [ServersController::class, 'getMetrics']);

// FRONTEND CONFIG
$router->get('/api/frontend-config', [FrontendConfigController::class, 'get']);

// MIGRATION ROUTES
$router->post('/api/migrations',[MigrationController::class, 'create']);
$router->get('/api/migrations',[MigrationController::class, 'list']);
$router->get('/api/migrations/:id',[MigrationController::class, 'get']);
$router->post('/api/agents/migrations/claim',[MigrationController::class, 'claim']);
$router->post('/api/agents/migrations/:id/prepared',[MigrationController::class, 'prepared']);
$router->post('/api/agents/migrations/:id/archive-ready',[MigrationController::class, 'archiveReady']);
$router->post('/api/agents/migrations/claim-transfer',[MigrationController::class, 'claimTransfer']);
$router->post('/api/agents/migrations/:id/transfer-token',[MigrationController::class, 'issueTransferToken']);
$router->post('/api/agents/migrations/:id/validate-transfer-token',[MigrationController::class, 'validateTransferToken']);
$router->post('/api/agents/migrations/:id/downloaded',[MigrationController::class, 'downloaded']);
$router->post('/api/agents/migrations/:id/extracted',[MigrationController::class, 'extracted']);
$router->post('/api/agents/migrations/:id/promoted',[MigrationController::class, 'promoted']);
$router->post('/api/agents/migrations/:id/switch',[MigrationController::class, 'switchOwnership']);
$router->post('/api/agents/migrations/:id/destination-ready',[MigrationController::class, 'destinationReady']);
$router->get('/api/agents/migrations/pending-registration',[MigrationController::class, 'pendingDestinationRegistration']);
$router->get('/api/agents/migrations/pending-unregistration',[MigrationController::class, 'pendingSourceUnregistration']);

$router->dispatch();