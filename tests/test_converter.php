<?php

declare(strict_types=1);

/**
 * Tests for TelegramDataConverter
 * 
 * These tests verify that Telegram Update objects can be properly serialized
 * and deserialized through Temporal's data converter.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Telegram\Factory;
use App\Telegram\Update;
use App\Temporal\TelegramDataConverter;
use Phenogram\Bindings\Serializer;
use Temporal\DataConverter\Type;

// Colors for output
$green = "\033[32m";
$red = "\033[31m";
$reset = "\033[0m";
$yellow = "\033[33m";

$passed = 0;
$failed = 0;

function test(string $name, callable $test): void
{
    global $passed, $failed, $green, $red, $reset;
    
    echo "Testing: {$name}... ";
    
    try {
        $test();
        echo "{$green}PASSED{$reset}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "{$red}FAILED{$reset}\n";
        echo "  Error: {$e->getMessage()}\n";
        echo "  File: {$e->getFile()}:{$e->getLine()}\n";
        $failed++;
    }
}

function assert_equals(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $msg = $message ?: "Expected " . var_export($expected, true) . " but got " . var_export($actual, true);
        throw new RuntimeException($msg);
    }
}

function assert_not_null(mixed $value, string $message = ''): void
{
    if ($value === null) {
        throw new RuntimeException($message ?: "Expected non-null value but got null");
    }
}

function assert_instance_of(string $class, object $object, string $message = ''): void
{
    if (!$object instanceof $class) {
        $msg = $message ?: "Expected instance of {$class} but got " . get_class($object);
        throw new RuntimeException($msg);
    }
}

function assert_json(string $json, string $message = ''): void
{
    json_decode($json);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException($message ?: "Invalid JSON: " . json_last_error_msg());
    }
}

// Setup - use consistent factory for both
$factory = new Factory();
$converter = new TelegramDataConverter(factory: $factory);
$phenogramSerializer = new Serializer($factory);

echo "\n{$yellow}=== DataConverter Tests ==={$reset}\n\n";

// Test 1: Phenogram Deserialization
test('Phenogram Deserialization', function() use ($phenogramSerializer) {
    $data = [
        'update_id' => 123456789,
        'message' => [
            'message_id' => 1,
            'date' => 1704067200,
            'chat' => [
                'id' => 123456789,
                'type' => 'private',
                'first_name' => 'Test',
                'last_name' => 'User',
                'username' => 'testuser',
            ],
            'from' => [
                'id' => 123456789,
                'is_bot' => false,
                'first_name' => 'Test',
                'last_name' => 'User',
                'username' => 'testuser',
                'language_code' => 'en',
            ],
            'text' => 'Hello, World!',
        ],
    ];
    
    $update = $phenogramSerializer->denormalizeUpdate($data);
    
    assert_instance_of(Update::class, $update);
    assert_equals(123456789, $update->updateId);
    assert_not_null($update->message);
    assert_equals('Hello, World!', $update->message->text);
    assert_not_null($update->message->from);
    assert_equals('testuser', $update->message->from->username);
});

// Test 2: Serialization produces valid JSON with snake_case
test('Serialization produces snake_case JSON', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 123456789,
        'message' => [
            'message_id' => 1,
            'date' => 1704067200,
            'chat' => [
                'id' => 123456789,
                'type' => 'private',
            ],
            'from' => [
                'id' => 123456789,
                'is_bot' => false,
                'first_name' => 'Test',
            ],
            'text' => 'Hello, World!',
        ],
    ];
    
    $update = $phenogramSerializer->denormalizeUpdate($data);
    $payload = $converter->toPayload($update);
    $json = $payload->getData();
    
    assert_json($json);
    
    $decoded = json_decode($json, true);
    
    // Verify snake_case keys
    assert_array_has_key('update_id', $decoded, 'Should have snake_case update_id');
    assert_equals(123456789, $decoded['update_id']);
    assert_array_has_key('message', $decoded);
    assert_array_has_key('message_id', $decoded['message'], 'Should have snake_case message_id');
    assert_equals('Hello, World!', $decoded['message']['text']);
});

function assert_array_has_key(string|int $key, array $array, string $message = ''): void {
    if (!array_key_exists($key, $array)) {
        throw new RuntimeException($message ?: "Array does not have key: {$key}");
    }
}

// Test 3: Round Trip Conversion
test('Round Trip Conversion', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 123456789,
        'message' => [
            'message_id' => 1,
            'date' => 1704067200,
            'chat' => [
                'id' => 123456789,
                'type' => 'private',
                'first_name' => 'Test',
                'username' => 'testuser',
            ],
            'from' => [
                'id' => 123456789,
                'is_bot' => false,
                'first_name' => 'Test',
                'username' => 'testuser',
                'language_code' => 'en',
            ],
            'text' => 'Hello, World!',
        ],
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    assert_instance_of(Update::class, $restoredUpdate);
    assert_equals($originalUpdate->updateId, $restoredUpdate->updateId);
    assert_not_null($restoredUpdate->message);
    assert_equals($originalUpdate->message->text, $restoredUpdate->message->text);
    assert_equals($originalUpdate->message->messageId, $restoredUpdate->message->messageId);
    assert_not_null($restoredUpdate->message->chat);
    assert_equals($originalUpdate->message->chat->id, $restoredUpdate->message->chat->id);
});

// Test 4: Nested Message Structures (reply_to_message)
test('Nested Message Structures (reply_to_message)', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 987654321,
        'message' => [
            'message_id' => 2,
            'date' => 1704067200,
            'chat' => [
                'id' => -1001234567890,
                'type' => 'supergroup',
                'title' => 'Test Group',
            ],
            'from' => [
                'id' => 111222333,
                'is_bot' => false,
                'first_name' => 'John',
                'username' => 'john_doe',
            ],
            'reply_to_message' => [
                'message_id' => 1,
                'date' => 1704067100,
                'chat' => [
                    'id' => -1001234567890,
                    'type' => 'supergroup',
                    'title' => 'Test Group',
                ],
                'from' => [
                    'id' => 444555666,
                    'is_bot' => false,
                    'first_name' => 'Jane',
                    'username' => 'jane_doe',
                ],
                'text' => 'Original message',
            ],
            'text' => 'Reply message',
        ],
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    // Verify original has nested structure
    assert_not_null($originalUpdate->message->replyToMessage);
    assert_equals('Original message', $originalUpdate->message->replyToMessage->text);
    
    // Round-trip through converter
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    // Verify nested structure is preserved
    assert_not_null($restoredUpdate->message->replyToMessage);
    assert_equals('Original message', $restoredUpdate->message->replyToMessage->text);
    assert_equals(1, $restoredUpdate->message->replyToMessage->messageId);
});

// Test 5: Callback Query
test('Callback Query', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 111222333,
        'callback_query' => [
            'id' => '1234567890123456789',
            'from' => [
                'id' => 123456789,
                'is_bot' => false,
                'first_name' => 'Test',
                'username' => 'testuser',
            ],
            'message' => [
                'message_id' => 1,
                'date' => 1704067200,
                'chat' => [
                    'id' => 123456789,
                    'type' => 'private',
                ],
                'text' => 'Message with inline keyboard',
            ],
            'chat_instance' => '1234567890123456789',
            'data' => 'button_pressed',
        ],
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    // Round-trip through converter
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    assert_not_null($restoredUpdate->callbackQuery);
    assert_equals('button_pressed', $restoredUpdate->callbackQuery->data);
    assert_not_null($restoredUpdate->callbackQuery->message);
    assert_equals('Message with inline keyboard', $restoredUpdate->callbackQuery->message->text);
});

// Test 6: Effective Properties
test('Effective Properties', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 123456789,
        'message' => [
            'message_id' => 1,
            'date' => 1704067200,
            'chat' => [
                'id' => 123456789,
                'type' => 'private',
            ],
            'from' => [
                'id' => 123456789,
                'is_bot' => false,
                'first_name' => 'Test',
                'username' => 'testuser',
            ],
            'text' => 'Hello, World!',
        ],
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    // Test the effective properties before serialization
    assert_equals('testuser', $originalUpdate->getEffectiveUser()?->username);
    assert_equals('Hello, World!', $originalUpdate->getEffectiveMessage()?->text);
    
    // Round-trip through converter
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    // Verify effective properties still work after deserialization
    assert_equals('testuser', $restoredUpdate->getEffectiveUser()?->username);
    assert_equals('Hello, World!', $restoredUpdate->getEffectiveMessage()?->text);
    assert_not_null($restoredUpdate->getEffectiveChat());
    assert_equals(123456789, $restoredUpdate->getEffectiveChat()?->id);
});

// Test 7: Null Values
test('Null Values', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 999888777,
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    // Round-trip through converter
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    assert_equals(999888777, $restoredUpdate->updateId);
    assert_equals(null, $restoredUpdate->message);
    assert_equals(null, $restoredUpdate->getEffectiveUser());
    assert_equals(null, $restoredUpdate->getEffectiveMessage());
});

// Test 8: Complex Real-World Update
test('Complex Real-World Update', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 123456789,
        'message' => [
            'message_id' => 123,
            'date' => 1704067200,
            'chat' => [
                'id' => -1001234567890,
                'type' => 'supergroup',
                'title' => 'My Test Group',
                'username' => 'mytestgroup',
            ],
            'from' => [
                'id' => 987654321,
                'is_bot' => false,
                'first_name' => 'John',
                'last_name' => 'Doe',
                'username' => 'johndoe',
                'language_code' => 'en',
                'is_premium' => true,
            ],
            'is_topic_message' => false,
            'text' => '/start',
            'entities' => [
                [
                    'type' => 'bot_command',
                    'offset' => 0,
                    'length' => 6,
                ],
            ],
        ],
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    assert_equals(123456789, $restoredUpdate->updateId);
    assert_not_null($restoredUpdate->message);
    assert_equals('/start', $restoredUpdate->message->text);
    assert_not_null($restoredUpdate->message->entities);
    assert_equals(1, count($restoredUpdate->message->entities));
    assert_equals('bot_command', $restoredUpdate->message->entities[0]->type);
    assert_equals('johndoe', $restoredUpdate->getEffectiveUser()?->username);
    assert_equals(-1001234567890, $restoredUpdate->getEffectiveChat()?->id);
});

// Test 9: Virtual properties should not be serialized
test('Virtual Properties Not Serialized', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 123456789,
        'message' => [
            'message_id' => 1,
            'date' => 1704067200,
            'chat' => [
                'id' => 123456789,
                'type' => 'private',
            ],
            'from' => [
                'id' => 123456789,
                'is_bot' => false,
                'first_name' => 'Test',
            ],
            'text' => 'Hello',
        ],
    ];
    
    $update = $phenogramSerializer->denormalizeUpdate($data);
    $payload = $converter->toPayload($update);
    $json = $payload->getData();
    $decoded = json_decode($json, true);
    
    // Virtual properties should NOT be in the serialized JSON
    assert_array_not_has_key('effective_user', $decoded, 'Virtual effective_user should not be serialized');
    assert_array_not_has_key('effective_sender', $decoded, 'Virtual effective_sender should not be serialized');
    assert_array_not_has_key('effective_chat', $decoded, 'Virtual effective_chat should not be serialized');
    assert_array_not_has_key('effective_message', $decoded, 'Virtual effective_message should not be serialized');
});

function assert_array_not_has_key(string|int $key, array $array, string $message = ''): void {
    if (array_key_exists($key, $array)) {
        throw new RuntimeException($message ?: "Array should not have key: {$key}");
    }
}

echo "\n{$yellow}=== Test Summary ==={$reset}\n";
echo "Passed: {$green}{$passed}{$reset}\n";
echo "Failed: {$red}{$failed}{$reset}\n";
echo "Total: " . ($passed + $failed) . "\n";

if ($failed > 0) {
    exit(1);
}

echo "\n{$green}All tests passed!{$reset}\n";
exit(0);
