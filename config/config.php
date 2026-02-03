<?php

declare(strict_types=1);

Dotenv\Dotenv::createImmutable(__DIR__ . '/../')->load();

$botToken = $_ENV['TELEGRAM_BOT_TOKEN'];
assert(is_string($botToken), 'Bot token must be a string');

$openrouterApiKey = $_ENV['OPENROUTER_API_KEY'];
assert(is_string($openrouterApiKey), 'Anthropic API key must be a string');

$temporalCliAddress = $_ENV['TEMPORAL_CLI_ADDRESS'];
assert(is_string($temporalCliAddress), 'Temporal CLI address must be a string');

class Config {
    public function __construct(
        public readonly string $botToken,
        public readonly string $openrouterApiKey,
        public readonly string $temporalCliAddress,
    )
    {
    }
}

return new Config(
    botToken: $botToken,
    openrouterApiKey: $openrouterApiKey,
    temporalCliAddress: $temporalCliAddress,
);