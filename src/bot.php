<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Temporal\TelegramDataConverter;
use Phenogram\Bindings\Api;
use Phenogram\Bindings\Serializer;
use Phenogram\Bindings\Types\Interfaces\TypeInterface;
use Phenogram\Bindings\Types\Interfaces\UpdateInterface;
use Phenogram\Framework\TelegramBot;
use Phenogram\Framework\TelegramBotApiClient;
use Temporal\Client\GRPC\ServiceClient;
use Temporal\Client\WorkflowClient;
use Temporal\DataConverter\BinaryConverter;
use Temporal\DataConverter\JsonConverter;
use Temporal\DataConverter\NullConverter;
use Temporal\DataConverter\ProtoConverter;
use Temporal\DataConverter\ProtoJsonConverter;

/** @var Config $config */
$config = require __DIR__ . '/../config/config.php';

$bot = new TelegramBot(
    token: $config->botToken,
    api: new Api(
        client: new TelegramBotApiClient($config->botToken),
        serializer: new Serializer(
            factory: new \App\Telegram\Factory()
        ),
    ),
);

$workflowClient = new WorkflowClient(
    serviceClient: ServiceClient::create($config->temporalCliAddress),
    converter: $config->dataConverter
);

$routerWorkflowHandler = new \App\RouterWorkflow\RouterWorkflowHandler(
    client: $workflowClient
);

$bot
    ->addHandler(function (UpdateInterface $update, TelegramBot $bot) use ($routerWorkflowHandler) {
        assert($update instanceof \App\Telegram\Update);
        $routerWorkflowHandler->handleUpdate($update);
    });


$pressedCtrlC     = false;
$gracefulShutdown = function (int $signal) use ($bot, &$pressedCtrlC): void {
    if ($pressedCtrlC) {
        echo "Shutting down now...\n";
        exit(0);
    }

    $keysCombination = $signal === SIGINT ? 'Ctrl+C' : 'Ctrl+Break';

    echo "\n{$keysCombination} pressed. Gracefully shutting down...\nPress it again to force shutdown.\n\n";

    $pressedCtrlC = true;

    try {
        $bot->stop();
    } catch (Throwable) {
    }

    exit(0);
};

pcntl_signal(SIGTERM, $gracefulShutdown);
pcntl_signal(SIGINT, $gracefulShutdown);

$bot->run();
