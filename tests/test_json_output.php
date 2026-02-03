<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Telegram\Factory;
use App\Telegram\Update;
use App\Temporal\TelegramDataConverter;
use Phenogram\Bindings\Serializer;

// Create test data
$data = [
    'update_id' => 812810978,
    'message' => [
        'message_id' => 778,
        'date' => 1770119802,
        'chat' => [
            'id' => 84431199,
            'type' => 'private',
            'username' => 'shanginn',
            'first_name' => 'Ник',
        ],
        'from' => [
            'id' => 84431199,
            'is_bot' => false,
            'first_name' => 'Ник',
            'username' => 'shanginn',
            'language_code' => 'ru',
            'is_premium' => true,
        ],
        'text' => 'Hello World',
    ],
];

$phenogramSerializer = new Serializer(new Factory());
$converter = new TelegramDataConverter();

$update = $phenogramSerializer->denormalizeUpdate($data);

$payload = $converter->toPayload($update);
$json = $payload->getData();

echo "Serialized JSON:\n";
$decoded = json_decode($json, true);
echo json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

// Check for issues
$issues = [];

// Check for camelCase keys
foreach (array_keys($decoded) as $key) {
    if (preg_match('/[A-Z]/', $key)) {
        $issues[] = "Found camelCase key at root: {$key}";
    }
}

// Check for virtual properties
$virtualProps = ['effective_user', 'effective_sender', 'effective_chat', 'effective_message'];
foreach ($virtualProps as $prop) {
    if (isset($decoded[$prop])) {
        $issues[] = "Virtual property found: {$prop}";
    }
}

// Check required fields
if (!isset($decoded['update_id'])) {
    $issues[] = "Missing required field: update_id";
}
if (!isset($decoded['message'])) {
    $issues[] = "Missing required field: message";
}

// Check message fields are snake_case
if (isset($decoded['message'])) {
    foreach (array_keys($decoded['message']) as $key) {
        if (preg_match('/[A-Z]/', $key)) {
            $issues[] = "Found camelCase key in message: {$key}";
        }
    }
}

if (empty($issues)) {
    echo "✅ JSON is valid - all keys are snake_case, no virtual properties\n";
} else {
    echo "❌ Issues found:\n";
    foreach ($issues as $issue) {
        echo "  - {$issue}\n";
    }
}
