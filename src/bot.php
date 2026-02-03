<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Temporal\SymfonySerializerDataConverter;
use Phenogram\Bindings\Api;
use Phenogram\Bindings\Serializer;
use Phenogram\Bindings\Types\Interfaces\UpdateInterface;
use Phenogram\Framework\TelegramBot;
use Phenogram\Framework\TelegramBotApiClient;
use Shanginn\Openai\ChatCompletion\CompletionRequest\JsonSchema\JsonSchemaNormalizer;
use Shanginn\Openai\ChatCompletion\CompletionRequest\ResponseFormatNormalizer;
use Shanginn\Openai\ChatCompletion\Message\Assistant\ToolCallNormalizer;
use Shanginn\Openai\ChatCompletion\Message\User\ImageContentPartNormalizer;
use Shanginn\Openai\ChatCompletion\Tool\ToolNormalizer;
use Shanginn\Openai\ChatCompletion\ToolChoice\ToolChoiceNormalizer;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\NameConverter\CamelCaseToSnakeCaseNameConverter;
use Symfony\Component\Serializer\Normalizer\BackedEnumNormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Temporal\Client\GRPC\ServiceClient;
use Temporal\Client\WorkflowClient;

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

$encoders    = [new JsonEncoder()];
$normalizers = [
    new BackedEnumNormalizer(),
    new JsonSchemaNormalizer(),
    new ResponseFormatNormalizer(),
    new ToolNormalizer(),
    new ToolChoiceNormalizer(),
    new ImageContentPartNormalizer(),
    new ToolCallNormalizer(),
    new ObjectNormalizer(
        nameConverter: new CamelCaseToSnakeCaseNameConverter()
    ),
];

$serializer = new \Symfony\Component\Serializer\Serializer($normalizers, $encoders);

$dataConverter = new \Temporal\DataConverter\DataConverter(
    new SymfonySerializerDataConverter($serializer)
);

$workflowClient = new WorkflowClient(
    serviceClient: ServiceClient::create($config->temporalCliAddress),
    converter: $dataConverter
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
