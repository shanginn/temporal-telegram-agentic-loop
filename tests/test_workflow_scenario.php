<?php

declare(strict_types=1);

/**
 * This test simulates the workflow/activity scenario where an Update is:
 * 1. Received from Telegram webhook
 * 2. Passed through a Temporal signal to a workflow
 * 3. Passed from the workflow to an activity
 * 
 * We test that the Update survives the serialization round-trips intact.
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
$blue = "\033[34m";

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

function assert_array_has_key(string|int $key, array $array, string $message = ''): void {
    if (!array_key_exists($key, $array)) {
        throw new RuntimeException($message ?: "Array does not have key: {$key}");
    }
}

function assert_array_not_has_key(string|int $key, array $array, string $message = ''): void {
    if (array_key_exists($key, $array)) {
        throw new RuntimeException($message ?: "Array should not have key: {$key}");
    }
}

// Setup
$converter = new TelegramDataConverter();
$phenogramSerializer = new Serializer(new Factory());

echo "\n{$yellow}=== Workflow/Activity Scenario Tests ==={$reset}\n\n";

// Test: Full workflow scenario with complex Update
test('Full Workflow Scenario - Complex Update', function() use ($phenogramSerializer, $converter) {
    // Step 1: Simulate webhook receiving data from Telegram
    $webhookData = [
        'update_id' => 123456789,
        'message' => [
            'message_id' => 100,
            'date' => time(),
            'chat' => [
                'id' => -1001234567890,
                'type' => 'supergroup',
                'title' => 'My Bot Group',
            ],
            'from' => [
                'id' => 987654321,
                'is_bot' => false,
                'first_name' => 'John',
                'last_name' => 'Doe',
                'username' => 'johndoe',
                'language_code' => 'en',
            ],
            'text' => '/start arg1 arg2',
            'entities' => [
                [
                    'type' => 'bot_command',
                    'offset' => 0,
                    'length' => 6,
                ],
            ],
        ],
    ];
    
    // Step 2: Parse using Phenogram (as done in webhook handler)
    $update = $phenogramSerializer->denormalizeUpdate($webhookData);
    assert_instance_of(Update::class, $update);
    assert_equals(123456789, $update->updateId);
    
    // Step 3: Serialize for Temporal signal (client side)
    $type = new Type(Update::class);
    $signalPayload = $converter->toPayload($update);
    
    // Verify serialized data has snake_case keys
    $json = $signalPayload->getData();
    $decoded = json_decode($json, true);
    assert_array_has_key('update_id', $decoded);
    assert_array_not_has_key('updateId', $decoded);
    assert_array_has_key('message', $decoded);
    assert_array_has_key('message_id', $decoded['message']);
    
    // Step 4: Deserialize at worker (signal received by workflow)
    $workflowUpdate = $converter->fromPayload($signalPayload, $type);
    
    // Verify signal data integrity
    assert_instance_of(Update::class, $workflowUpdate);
    assert_equals(123456789, $workflowUpdate->updateId);
    assert_not_null($workflowUpdate->message);
    assert_equals('/start arg1 arg2', $workflowUpdate->message->text);
    assert_equals('johndoe', $workflowUpdate->getEffectiveUser()?->username);
    assert_equals(-1001234567890, $workflowUpdate->getEffectiveChat()?->id);
    
    // Step 5: Serialize for activity call (workflow side)
    $activityPayload = $converter->toPayload($workflowUpdate);
    
    // Step 6: Deserialize at activity (worker side)
    $activityUpdate = $converter->fromPayload($activityPayload, $type);
    
    // Verify activity data integrity
    assert_instance_of(Update::class, $activityUpdate);
    assert_equals(123456789, $activityUpdate->updateId);
    assert_not_null($activityUpdate->message);
    assert_equals('/start arg1 arg2', $activityUpdate->message->text);
    assert_equals('johndoe', $activityUpdate->getEffectiveUser()?->username);
    assert_equals(-1001234567890, $activityUpdate->getEffectiveChat()?->id);
    
    // Step 7: Verify effective properties work correctly
    assert_equals('John', $activityUpdate->getEffectiveUser()?->firstName);
    assert_equals('supergroup', $activityUpdate->getEffectiveChat()?->type);
    assert_equals(100, $activityUpdate->getEffectiveMessage()?->messageId);
});

// Test: Multiple updates through workflow queue
test('Multiple Updates Through Workflow Queue', function() use ($phenogramSerializer, $converter) {
    $updates = [];
    $updateType = new Type(Update::class);
    
    // Create multiple updates
    for ($i = 1; $i <= 5; $i++) {
        $data = [
            'update_id' => 100000000 + $i,
            'message' => [
                'message_id' => $i,
                'date' => time(),
                'chat' => [
                    'id' => -1001234567890,
                    'type' => 'supergroup',
                ],
                'from' => [
                    'id' => 1000000000 + $i,
                    'is_bot' => false,
                    'first_name' => "User{$i}",
                ],
                'text' => "Message #{$i}",
            ],
        ];
        
        $update = $phenogramSerializer->denormalizeUpdate($data);
        
        // Simulate signal to workflow
        $payload = $converter->toPayload($update);
        $restoredUpdate = $converter->fromPayload($payload, $updateType);
        
        $updates[] = $restoredUpdate;
    }
    
    // Verify all updates
    assert_equals(5, count($updates));
    for ($i = 1; $i <= 5; $i++) {
        assert_equals(100000000 + $i, $updates[$i - 1]->updateId);
        assert_equals("Message #{$i}", $updates[$i - 1]->message->text);
        assert_equals("User{$i}", $updates[$i - 1]->getEffectiveUser()?->firstName);
    }
});

// Test: Edited message update
test('Edited Message Update', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 555666777,
        'edited_message' => [
            'message_id' => 42,
            'date' => 1704067200,
            'edit_date' => 1704067500,
            'chat' => [
                'id' => 123456789,
                'type' => 'private',
            ],
            'from' => [
                'id' => 987654321,
                'is_bot' => false,
                'first_name' => 'Editor',
                'username' => 'editor_user',
            ],
            'text' => 'Edited text',
        ],
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    // Verify original
    assert_equals(555666777, $originalUpdate->updateId);
    assert_not_null($originalUpdate->editedMessage);
    assert_equals('Edited text', $originalUpdate->editedMessage->text);
    assert_equals(1704067500, $originalUpdate->editedMessage->editDate);
    
    // Round-trip
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    // Verify restored
    assert_equals(555666777, $restoredUpdate->updateId);
    assert_not_null($restoredUpdate->editedMessage);
    assert_equals('Edited text', $restoredUpdate->editedMessage->text);
    assert_equals(1704067500, $restoredUpdate->editedMessage->editDate);
    
    // Effective properties
    assert_equals('editor_user', $restoredUpdate->getEffectiveUser()?->username);
    assert_equals('Edited text', $restoredUpdate->getEffectiveMessage()?->text);
});

// Test: Channel post update
test('Channel Post Update', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 999888777,
        'channel_post' => [
            'message_id' => 1,
            'date' => 1704067200,
            'chat' => [
                'id' => -1009876543210,
                'type' => 'channel',
                'title' => 'My Channel',
                'username' => 'mychannel',
            ],
            'sender_chat' => [
                'id' => -1009876543210,
                'type' => 'channel',
                'title' => 'My Channel',
            ],
            'text' => 'Channel post content',
        ],
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    // Round-trip
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    // Verify
    assert_not_null($restoredUpdate->channelPost);
    assert_equals('Channel post content', $restoredUpdate->channelPost->text);
    assert_equals('channel', $restoredUpdate->channelPost->chat->type);
    
    // Effective properties for channel post
    assert_equals('Channel post content', $restoredUpdate->getEffectiveMessage()?->text);
    assert_not_null($restoredUpdate->getEffectiveChat());
    assert_equals(-1009876543210, $restoredUpdate->getEffectiveChat()?->id);
});

// Test: Inline query update
test('Inline Query Update', function() use ($phenogramSerializer, $converter) {
    $data = [
        'update_id' => 777666555,
        'inline_query' => [
            'id' => '1234567890123456789',
            'from' => [
                'id' => 123456789,
                'is_bot' => false,
                'first_name' => 'Inline',
                'username' => 'inline_user',
            ],
            'query' => 'search query',
            'offset' => '',
        ],
    ];
    
    $originalUpdate = $phenogramSerializer->denormalizeUpdate($data);
    
    // Round-trip
    $type = new Type(Update::class);
    $payload = $converter->toPayload($originalUpdate);
    $restoredUpdate = $converter->fromPayload($payload, $type);
    
    // Verify
    assert_not_null($restoredUpdate->inlineQuery);
    assert_equals('search query', $restoredUpdate->inlineQuery->query);
    assert_equals('inline_user', $restoredUpdate->getEffectiveUser()?->username);
    assert_equals(null, $restoredUpdate->getEffectiveMessage());
});

echo "\n{$yellow}=== Test Summary ==={$reset}\n";
echo "Passed: {$green}{$passed}{$reset}\n";
echo "Failed: {$red}{$failed}{$reset}\n";
echo "Total: " . ($passed + $failed) . "\n";

if ($failed > 0) {
    exit(1);
}

echo "\n{$green}All workflow scenario tests passed!{$reset}\n";
echo "\n{$blue}The Telegram Update type can now be safely passed through Temporal workflows/activities!{$reset}\n";
exit(0);
