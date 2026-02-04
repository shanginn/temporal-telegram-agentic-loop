<?php

declare(strict_types=1);

use App\Temporal\SerializeDataConverter;
use App\Temporal\TelegramDataConverter;
use Temporal\DataConverter\BinaryConverter;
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

$dataConverter = new \Temporal\DataConverter\DataConverter(
    new TelegramDataConverter(
        factory: new \App\Telegram\Factory()
    ),
    new NullConverter(),
    new BinaryConverter(),
    new ProtoJsonConverter(),
    new ProtoConverter(),
    new JsonConverter(),
);

class Config {
    public function __construct(
        public readonly string $botToken,
        public readonly string $openrouterApiKey,
        public readonly string $temporalCliAddress,
        public readonly \Temporal\DataConverter\DataConverter $dataConverter,
    )
    {
    }
}

return new Config(
    botToken: $botToken,
    openrouterApiKey: $openrouterApiKey,
    temporalCliAddress: $temporalCliAddress,
    dataConverter: $dataConverter,
);