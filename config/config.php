<?php

declare(strict_types=1);

use App\Llm\Tools\Activities\FetchUrlSchema;
use App\Llm\Tools\Activities\LoadSkillSchema;
use App\Llm\Tools\Activities\SaveImageSchema;
use App\Temporal\OpenaiDataConverter;
use App\Temporal\TelegramDataConverter;
use App\Telegram\Factory as TelegramFactory;
use Shanginn\Openai\Openai\OpenaiSerializer;
use Temporal\DataConverter\BinaryConverter;
use Temporal\DataConverter\DataConverter;
use Temporal\DataConverter\JsonConverter;
use Temporal\DataConverter\NullConverter;
use Temporal\DataConverter\ProtoConverter;
use Temporal\DataConverter\ProtoJsonConverter;

Dotenv\Dotenv::createImmutable(__DIR__ . '/../')->load();

$botToken = $_ENV['TELEGRAM_BOT_TOKEN'];
assert(is_string($botToken), 'Bot token must be a string');

$openrouterApiKey = $_ENV['OPENROUTER_API_KEY'];
assert(is_string($openrouterApiKey), 'Anthropic API key must be a string');

$temporalCliAddress = $_ENV['TEMPORAL_CLI_ADDRESS'];
assert(is_string($temporalCliAddress), 'Temporal CLI address must be a string');

// 1. Safe Class Definition
if (!class_exists('Config')) {
    class Config {
        public function __construct(
            public readonly string $botToken,
            public readonly string $openrouterApiKey,
            public readonly string $openaiUrl,
            public readonly string $openaiModel,
            public readonly string $temporalCliAddress,
            public readonly DataConverter $dataConverter,
        ) {}
    }
}

// 2. Load Environment (only if not loaded)
if (!isset($_ENV['TELEGRAM_BOT_TOKEN'])) {
    Dotenv\Dotenv::createImmutable(__DIR__ . '/../')->load();
}

// Create OpenAI DataConverter with registered tool classes
$openaiDataConverter = new OpenaiDataConverter();
$openaiDataConverter->registerTools(
    FetchUrlSchema::class,
    LoadSkillSchema::class,
    SaveImageSchema::class,
);

// Create DataConverter with custom converters in priority order
$dataConverter = new DataConverter(
    $openaiDataConverter,          // Handles Shanginn\Openai\* types
    new TelegramDataConverter(
        factory: new TelegramFactory()
    ),                              // Handles Telegram types
    new NullConverter(),
    new BinaryConverter(),
    new ProtoJsonConverter(),
    new ProtoConverter(),
    new JsonConverter(),            // Fallback for everything else
);


return new Config(
    botToken: $botToken,
    openrouterApiKey: $openrouterApiKey,
    openaiUrl: 'https://openrouter.ai/api/v1',
    openaiModel: 'stepfun/step-3.5-flash:free',
//    openaiModel: 'openai/gpt-5.2-codex',
    temporalCliAddress: $temporalCliAddress,
    dataConverter: $dataConverter,
);
