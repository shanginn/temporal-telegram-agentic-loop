<?php

declare(strict_types=1);

/** @var Config $config */

use Phenogram\Bindings\Api;
use Phenogram\Bindings\Serializer;
use Phenogram\Framework\TelegramBotApiClient;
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

$telegramApi = new Api(
    client: new TelegramBotApiClient($config->botToken),
    serializer: new Serializer(),
);

return [
    'default' => [
        'workflows' => [
            \App\RouterWorkflow\RouterWorkflow::class,

        ],
        'activities' => [
            \App\RouterWorkflow\RouterActivity::class => fn () => new \App\RouterWorkflow\RouterActivity(
                new \App\RouterWorkflow\RouterAgent(
                    $openaiCore,
                    telegramSerializer: new \Phenogram\Bindings\Serializer()
                )
            ),
            \App\Activity\LlmActivity::class => fn () => new \App\Activity\LlmActivity(
                openaiSimple: $openaiSimple,
                openai: $openaiCore,
            ),
            \App\Activity\TelegramActivity::class => fn () => new \App\Activity\TelegramActivity(
                $telegramApi
            ),
            \App\Llm\Tools\Activities\LoadSkillToolActivity::class => fn () => new \App\Llm\Tools\Activities\LoadSkillToolActivity(
                skills: []
            ),
            \App\Llm\Tools\Activities\FetchUrlToolActivity::class => fn () => new \App\Llm\Tools\Activities\FetchUrlToolActivity(),
            \App\Llm\Tools\Activities\SaveImageToolActivity::class => fn () => new \App\Llm\Tools\Activities\SaveImageToolActivity(
                new \Phenogram\Framework\TelegramBot(
                    token: $config->botToken,
                    api: $telegramApi,
                )
            ),
        ],
    ],
];