<?php

declare(strict_types=1);

/** @var Config $config */

use Shanginn\Openai\Openai;
use Shanginn\Openai\Openai\OpenaiClient;
use Shanginn\Openai\OpenaiSimple;

$config = require __DIR__ . '/config.php';
$openaiCore = new Openai(
    client: new OpenaiClient(
        apiKey: $config->openrouterApiKey,
        apiUrl: $config->openaiUrl
    ),
    model: $config->openaiModel
);

$openaiSimple = new OpenaiSimple($openaiCore);

return [
    'default' => [
        'workflows' => [
            \App\RouterWorkflow\RouterWorkflow::class,

        ],
        'activities' => [
            \App\RouterWorkflow\RouterActivity::class,
            \App\Activity\LlmActivity::class => fn () => new \App\Activity\LlmActivity(
                openaiSimple: $openaiSimple,
                openai: $openaiCore,
            )
        ],
    ],
];