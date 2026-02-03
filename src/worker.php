<?php

declare(strict_types=1);

use App\Temporal\TelegramDataConverter;
use Temporal\DataConverter\BinaryConverter;
use Temporal\DataConverter\DataConverter;
use Temporal\DataConverter\JsonConverter;
use Temporal\DataConverter\NullConverter;
use Temporal\DataConverter\ProtoConverter;
use Temporal\DataConverter\ProtoJsonConverter;
use Temporal\WorkerFactory;

ini_set('display_errors', 'stderr');
include "vendor/autoload.php";

/** @var Config $config */
$config = require __DIR__ . '/../config/config.php';

$factory = WorkerFactory::create(
    converter: $config->dataConverter
);
$worker = $factory->newWorker();

$declarationPath = realpath(__DIR__ . '/../config/declarations.php');

$declarations = is_file($declarationPath) ? include $declarationPath : [];

foreach ($declarations as $package => $declaration) {
    foreach ($declaration['workflows'] ?? [] as $workflow) {
        $worker->registerWorkflowTypes($workflow);
    }

    foreach ($declaration['activities'] ?? [] as $activity) {
        $worker->registerActivity($activity);
    }
}

$factory->run();
