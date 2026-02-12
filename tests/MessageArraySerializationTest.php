<?php

declare(strict_types=1);

/**
 * Test for message array serialization bug fix.
 * 
 * This test verifies that arrays of MessageInterface objects are properly
 * serialized and deserialized through the OpenaiDataConverter. This is
 * important for Temporal activity method arguments.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Temporal\OpenaiDataConverter;
use Shanginn\Openai\ChatCompletion\Message\SystemMessage;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Shanginn\Openai\ChatCompletion\Message\AssistantMessage;
use Shanginn\Openai\ChatCompletion\Message\ToolMessage;
use Temporal\DataConverter\Type;

echo "=== Message Array Serialization Test ===\n\n";

$converter = new OpenaiDataConverter();

// Test case 1: Array of messages (simulating activity argument)
echo "Test 1: Array of MessageInterface objects\n";
{
    $messages = [
        new SystemMessage('You are a helpful assistant'),
        new UserMessage('Hello!'),
        new AssistantMessage('Hi there!'),
        new UserMessage('How are you?'),
        new AssistantMessage('I am doing great!'),
        new ToolMessage('Tool result', 'call_abc'),
        new UserMessage('Thanks!'),
    ];

    // Serialize the array
    $payload = $converter->toPayload($messages);
    
    if ($payload === null) {
        echo "  ✗ OpenaiDataConverter returned null - array not handled\n";
        exit(1);
    }
    
    // Check metadata
    $metadata = $payload->getMetadata();
    if ($metadata['encoding'] !== 'openai/json') {
        echo "  ✗ Wrong encoding: {$metadata['encoding']}\n";
        exit(1);
    }
    if (($metadata['openai.is_array'] ?? 'false') !== 'true') {
        echo "  ✗ Array marker not set in metadata\n";
        exit(1);
    }
    
    // Deserialize as generic array (like Temporal would for activity args)
    $restored = $converter->fromPayload($payload, Type::create('array'));
    
    if (count($restored) !== count($messages)) {
        echo "  ✗ Message count mismatch\n";
        exit(1);
    }
    
    $allObjects = true;
    foreach ($restored as $i => $msg) {
        if (!is_object($msg)) {
            echo "  ✗ Message [$i] is not an object\n";
            $allObjects = false;
        }
    }
    
    if ($allObjects) {
        echo "  ✓ All messages properly serialized and deserialized\n";
    } else {
        exit(1);
    }
}
echo "\n";

// Test case 2: Mixed message types with complex content
echo "Test 2: Mixed message types with complex content\n";
{
    $telegramUpdateData = json_encode([
        'update_id' => 812811077,
        'message' => [
            'message_id' => 896,
            'date' => 1770870606,
            'chat' => [
                'id' => 84431199,
                'type' => 'private',
                'username' => 'shanginn',
                'first_name' => 'Николай'
            ]
        ]
    ]);

    $messages = [
        new SystemMessage('System prompt'),
        new UserMessage($telegramUpdateData),
        new AssistantMessage('Response with special chars: привет мир 🌍'),
        new ToolMessage('{"result": "success"}', 'tool-123'),
        new UserMessage('Final message'),
    ];

    $payload = $converter->toPayload($messages);
    $restored = $converter->fromPayload($payload, Type::create('array'));
    
    $expectedTypes = [
        SystemMessage::class,
        UserMessage::class,
        AssistantMessage::class,
        ToolMessage::class,
        UserMessage::class,
    ];
    
    $allCorrect = true;
    foreach ($restored as $i => $msg) {
        $expected = $expectedTypes[$i];
        if (!($msg instanceof $expected)) {
            echo "  ✗ Message [$i] expected $expected, got " . (is_object($msg) ? get_class($msg) : gettype($msg)) . "\n";
            $allCorrect = false;
        }
    }
    
    if ($allCorrect) {
        echo "  ✓ All message types correctly preserved\n";
    } else {
        exit(1);
    }
}
echo "\n";

// Test case 3: Empty array should fall back to default converter
echo "Test 3: Empty array handling\n";
{
    $payload = $converter->toPayload([]);
    if ($payload !== null) {
        echo "  ✗ Empty array should return null (fall back to JsonConverter)\n";
        exit(1);
    }
    echo "  ✓ Empty array correctly returns null\n";
}
echo "\n";

// Test case 4: Non-OpenAI array should fall back
echo "Test 4: Non-OpenAI array handling\n";
{
    $payload = $converter->toPayload(['not', 'openai', 'objects']);
    if ($payload !== null) {
        echo "  ✗ Non-OpenAI array should return null\n";
        exit(1);
    }
    echo "  ✓ Non-OpenAI array correctly returns null\n";
}
echo "\n";

echo "=== All tests passed! ===\n";
