<?php

declare(strict_types=1);

/** @var Config $config */

use App\Llm\Skills\CollectWebsiteBriefSkill;
use App\Llm\Skills\FetchReferenceSkill;
use App\Llm\Skills\GenerateDesignSystemSkill;
use App\Llm\Skills\SaveAssetSkill;
use App\Llm\Skills\WriteComponentsSkill;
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
                skills: [
                    CollectWebsiteBriefSkill::name() => CollectWebsiteBriefSkill::skill(),
                    FetchReferenceSkill::name() => FetchReferenceSkill::skill(),
                    SaveAssetSkill::name() => SaveAssetSkill::skill(),
                    GenerateDesignSystemSkill::name() => GenerateDesignSystemSkill::skill(),
                    WriteComponentsSkill::name() => WriteComponentsSkill::skill(),
                ]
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