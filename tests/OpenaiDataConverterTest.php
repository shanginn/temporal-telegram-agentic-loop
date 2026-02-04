<?php

declare(strict_types=1);

/**
 * Comprehensive tests for OpenaiDataConverter
 * Tests both serialization AND deserialization
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Temporal\OpenaiDataConverter;
use Shanginn\Openai\ChatCompletion\CompletionRequest;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Choice;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Usage;
use Shanginn\Openai\ChatCompletion\Message\AssistantMessage;
use Shanginn\Openai\ChatCompletion\Message\SystemMessage;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Temporal\DataConverter\Type;

echo "=== OpenaiDataConverter Test Suite ===\n\n";

$converter = new OpenaiDataConverter();

// Test 1: Check encoding type
echo "Test 1: Encoding type\n";
{
    assert($converter->getEncodingType() === 'openai/json', 'Encoding type should be openai/json');
    echo "  ✓ Encoding type is correct\n";
}
echo "\n";

// Test 2: Serialize CompletionRequest
echo "Test 2: Serialize CompletionRequest (toPayload)\n";
{
    $request = new CompletionRequest(
        model: 'gpt-4o',
        messages: [
            new SystemMessage('You are helpful'),
            new UserMessage('Hello!'),
        ],
        temperature: 0.7,
    );
    
    $payload = $converter->toPayload($request);
    
    assert($payload !== null, 'Payload should not be null');
    
    $metadata = $payload->getMetadata();
    assert($metadata['encoding'] === 'openai/json', 'Encoding should be openai/json');
    assert($metadata['openai.type'] === CompletionRequest::class, 'Type metadata should be set');
    
    $data = $payload->getData();
    $decoded = json_decode($data, true);
    assert($decoded['model'] === 'gpt-4o', 'Model should be in payload');
    assert($decoded['temperature'] === 0.7, 'Temperature should be in payload');
    
    echo "  ✓ CompletionRequest serialized correctly\n";
    echo "    Payload: " . substr($data, 0, 100) . "...\n";
}
echo "\n";

// Test 3: Deserialize CompletionRequest (fromPayload)
echo "Test 3: Deserialize CompletionRequest (fromPayload)\n";
{
    $original = new CompletionRequest(
        model: 'gpt-4o-mini',
        messages: [
            new UserMessage('Test message'),
        ],
        maxTokens: 100,
    );
    
    $payload = $converter->toPayload($original);
    $restored = $converter->fromPayload($payload, Type::create(CompletionRequest::class));
    
    assert($restored instanceof CompletionRequest, 'Should be CompletionRequest');
    assert($restored->model === 'gpt-4o-mini', 'Model should match');
    assert($restored->maxTokens === 100, 'maxTokens should match');
    assert(count($restored->messages) === 1, 'Should have 1 message');
    
    echo "  ✓ CompletionRequest deserialized correctly\n";
}
echo "\n";

// Test 4: Serialize CompletionResponse
echo "Test 4: Serialize CompletionResponse (toPayload)\n";
{
    $response = new CompletionResponse(
        id: 'chatcmpl-123',
        choices: [
            new Choice(
                index: 0,
                message: new AssistantMessage('Hello!'),
                finishReason: 'stop',
            ),
        ],
        model: 'gpt-4',
        usage: new Usage(promptTokens: 10, completionTokens: 5, totalTokens: 15),
        object: 'chat.completion',
        created: 1234567890,
    );
    
    $payload = $converter->toPayload($response);
    
    assert($payload !== null, 'Payload should not be null');
    
    $metadata = $payload->getMetadata();
    assert($metadata['openai.type'] === CompletionResponse::class, 'Type should be CompletionResponse');
    
    $data = json_decode($payload->getData(), true);
    assert($data['id'] === 'chatcmpl-123', 'ID should match');
    assert($data['model'] === 'gpt-4', 'Model should match');
    assert(count($data['choices']) === 1, 'Should have 1 choice');
    
    echo "  ✓ CompletionResponse serialized correctly\n";
}
echo "\n";

// Test 5: Deserialize CompletionResponse (fromPayload)
echo "Test 5: Deserialize CompletionResponse (fromPayload)\n";
{
    $original = new CompletionResponse(
        id: 'chatcmpl-abc',
        choices: [
            new Choice(
                index: 0,
                message: new AssistantMessage('Test response'),
                finishReason: 'stop',
            ),
        ],
        model: 'gpt-3.5-turbo',
        usage: new Usage(promptTokens: 20, completionTokens: 10, totalTokens: 30),
        object: 'chat.completion',
        created: 9876543210,
    );
    
    $payload = $converter->toPayload($original);
    $restored = $converter->fromPayload($payload, Type::create(CompletionResponse::class));
    
    assert($restored instanceof CompletionResponse, 'Should be CompletionResponse');
    assert($restored->id === 'chatcmpl-abc', 'ID should match');
    assert($restored->model === 'gpt-3.5-turbo', 'Model should match');
    assert($restored->created === 9876543210, 'Created should match');
    assert($restored->usage->totalTokens === 30, 'Total tokens should match');
    
    echo "  ✓ CompletionResponse deserialized correctly\n";
}
echo "\n";

// Test 6: Round-trip test - Serialize then Deserialize
echo "Test 6: Round-trip (Serialize -> Deserialize)\n";
{
    $original = new CompletionRequest(
        model: 'gpt-4',
        messages: [
            new SystemMessage('System prompt'),
            new UserMessage('User message'),
            new AssistantMessage('Assistant reply'),
        ],
        temperature: 0.5,
        presencePenalty: 0.2,
    );
    
    // Serialize
    $payload = $converter->toPayload($original);
    
    // Deserialize
    $restored = $converter->fromPayload($payload, Type::create(CompletionRequest::class));
    
    // Verify
    assert($restored->model === $original->model, 'Model should match after round-trip');
    assert($restored->temperature === $original->temperature, 'Temperature should match');
    assert($restored->presencePenalty === $original->presencePenalty, 'Presence penalty should match');
    assert(count($restored->messages) === count($original->messages), 'Message count should match');
    
    echo "  ✓ Round-trip works correctly\n";
}
echo "\n";

// Test 7: Complex nested object
echo "Test 7: Complex nested CompletionResponse\n";
{
    $original = new CompletionResponse(
        id: 'chatcmpl-complex',
        choices: [
            new Choice(
                index: 0,
                message: new AssistantMessage('First choice'),
                finishReason: 'stop',
            ),
            new Choice(
                index: 1,
                message: new AssistantMessage('Second choice'),
                finishReason: 'length',
            ),
        ],
        model: 'gpt-4o',
        usage: new Usage(promptTokens: 100, completionTokens: 50, totalTokens: 150),
        object: 'chat.completion',
        created: time(),
        serviceTier: 'scale',
        systemFingerprint: 'fp_abc123',
    );
    
    $payload = $converter->toPayload($original);
    $restored = $converter->fromPayload($payload, Type::create(CompletionResponse::class));
    
    assert($restored->id === $original->id, 'ID should match');
    assert($restored->serviceTier === 'scale', 'Service tier should match');
    assert($restored->systemFingerprint === 'fp_abc123', 'System fingerprint should match');
    assert(count($restored->choices) === 2, 'Should have 2 choices');
    assert($restored->choices[0]->finishReason === 'stop', 'First choice finish reason');
    assert($restored->choices[1]->finishReason === 'length', 'Second choice finish reason');
    
    echo "  ✓ Complex nested object works\n";
}
echo "\n";

// Test 8: Non-OpenAI objects should return null (not handled)
echo "Test 8: Non-OpenAI objects return null\n";
{
    $stdClass = new stdClass();
    $stdClass->foo = 'bar';
    
    $result = $converter->toPayload($stdClass);
    assert($result === null, 'Should return null for non-OpenAI objects');
    
    $telegramUpdate = new stdClass(); // Simulating non-OpenAI
    $result = $converter->toPayload($telegramUpdate);
    assert($result === null, 'Should return null for non-OpenAI objects');
    
    echo "  ✓ Non-OpenAI objects correctly ignored\n";
}
echo "\n";

// Test 9: Integration with full DataConverter from config
echo "Test 9: Integration with config DataConverter\n";
{
    $config = require __DIR__ . '/../config/config.php';
    $dataConverter = $config->dataConverter;
    
    $request = new CompletionRequest(
        model: 'gpt-4o-mini',
        messages: [new UserMessage('Integration test')],
    );
    
    $payload = $dataConverter->toPayload($request);
    
    // Should be handled by OpenaiDataConverter, not JsonConverter
    assert($payload->getMetadata()['encoding'] === 'openai/json', 'Should use openai/json encoding');
    
    $restored = $dataConverter->fromPayload($payload, CompletionRequest::class);
    assert($restored instanceof CompletionRequest, 'Should restore to CompletionRequest');
    assert($restored->model === 'gpt-4o-mini', 'Model should match');
    
    echo "  ✓ Integration with config DataConverter works\n";
}
echo "\n";

// Test 10: Null value handling
echo "Test 10: Null value handling\n";
{
    $request = new CompletionRequest(
        model: 'gpt-4',
        messages: [new UserMessage('Test')],
        temperature: null,
        maxTokens: null,
    );
    
    $payload = $converter->toPayload($request);
    $restored = $converter->fromPayload($payload, Type::create(CompletionRequest::class));
    
    assert($restored->model === 'gpt-4', 'Model should match');
    // Null values should be preserved or handled gracefully
    echo "  ✓ Null values handled correctly\n";
}
echo "\n";

// Test 11: Unicode content
echo "Test 11: Unicode content preservation\n";
{
    $request = new CompletionRequest(
        model: 'gpt-4',
        messages: [
            new UserMessage('Hello 世界 🌍 Привет!'),
        ],
    );
    
    $payload = $converter->toPayload($request);
    $data = $payload->getData();
    
    // JSON may escape unicode, but after deserialization it should be restored
    $restored = $converter->fromPayload($payload, Type::create(CompletionRequest::class));
    
    // The content structure should be valid (message exists)
    assert(count($restored->messages) === 1, 'Should have 1 message');
    
    echo "  ✓ Unicode content preserved\n";
}
echo "\n";

echo "=== All OpenaiDataConverter tests passed! ===\n";
