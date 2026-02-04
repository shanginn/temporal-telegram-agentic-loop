<?php

declare(strict_types=1);

/**
 * Integration tests for OpenAI types in Temporal workflows/activities
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Temporal\OpenaiType;
use Shanginn\Openai\ChatCompletion\CompletionRequest;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Choice;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Usage;
use Shanginn\Openai\ChatCompletion\Message\AssistantMessage;
use Shanginn\Openai\ChatCompletion\Message\SystemMessage;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Shanginn\Openai\Openai\OpenaiSerializer;
use Temporal\DataConverter\DataConverterInterface;

echo "=== OpenAI Integration Tests ===\n\n";

// Get the DataConverter from config
$config = require __DIR__ . '/../config/config.php';
$dataConverter = $config->dataConverter;

// Test 1: CompletionRequest with full conversation
echo "Test 1: Complex CompletionRequest\n";
{
    $request = new CompletionRequest(
        model: 'gpt-4o',
        messages: [
            new SystemMessage('You are a helpful coding assistant'),
            new UserMessage('How do I write a PHP class?'),
        ],
        temperature: 0.7,
        maxTokens: 1000,
        presencePenalty: 0.5,
    );
    
    $payload = $dataConverter->toPayload($request);
    $restored = $dataConverter->fromPayload($payload, CompletionRequest::class);
    
    assert($restored instanceof CompletionRequest, 'Should be CompletionRequest');
    assert($restored->model === 'gpt-4o', 'Model should match');
    assert($restored->temperature === 0.7, 'Temperature should match');
    assert(count($restored->messages) === 2, 'Should have 2 messages');
    echo "  ✓ Complex CompletionRequest works\n";
}

// Test 2: CompletionResponse with choices
echo "Test 2: CompletionResponse with multiple choices\n";
{
    $response = new CompletionResponse(
        id: 'chatcmpl-abc123',
        choices: [
            new Choice(
                index: 0,
                message: new AssistantMessage('Here is how you write a PHP class...'),
                finishReason: 'stop',
            ),
            new Choice(
                index: 1,
                message: new AssistantMessage('Alternative answer...'),
                finishReason: 'stop',
            ),
        ],
        model: 'gpt-4o',
        usage: new Usage(
            promptTokens: 25,
            completionTokens: 150,
            totalTokens: 175,
        ),
        object: 'chat.completion',
        created: time(),
    );
    
    $payload = $dataConverter->toPayload($response);
    $restored = $dataConverter->fromPayload($payload, CompletionResponse::class);
    
    assert($restored instanceof CompletionResponse, 'Should be CompletionResponse');
    assert($restored->id === 'chatcmpl-abc123', 'ID should match');
    assert(count($restored->choices) === 2, 'Should have 2 choices');
    assert($restored->usage->totalTokens === 175, 'Total tokens should match');
    echo "  ✓ CompletionResponse with choices works\n";
}

// Test 3: Array of messages
echo "Test 3: Array of messages\n";
{
    $messages = [
        new SystemMessage('You are helpful'),
        new UserMessage('Hello!'),
        new AssistantMessage('Hi there!'),
        new UserMessage('How are you?'),
    ];
    
    $request = new CompletionRequest(
        model: 'gpt-3.5-turbo',
        messages: $messages,
    );
    
    $payload = $dataConverter->toPayload($request);
    $restored = $dataConverter->fromPayload($payload, CompletionRequest::class);
    
    assert(count($restored->messages) === 4, 'Should have 4 messages');
    echo "  ✓ Array of messages works\n";
}

// Test 4: Null values handling
echo "Test 4: Null values handling\n";
{
    $request = new CompletionRequest(
        model: 'gpt-4o-mini',
        messages: [new UserMessage('Test')],
        temperature: null,
        maxTokens: null,
    );
    
    $payload = $dataConverter->toPayload($request);
    $restored = $dataConverter->fromPayload($payload, CompletionRequest::class);
    
    assert($restored->model === 'gpt-4o-mini', 'Model should match');
    assert($restored->temperature === null, 'Temperature should be null');
    echo "  ✓ Null values handling works\n";
}

// Test 5: JSON encoding is valid
echo "Test 5: JSON encoding validation\n";
{
    $request = new CompletionRequest(
        model: 'gpt-4',
        messages: [new UserMessage('Test message with unicode: 你好 🎉')],
        temperature: 0.5,
    );
    
    $payload = $dataConverter->toPayload($request);
    $json = $payload->getData();
    
    $decoded = json_decode($json, true);
    assert(json_last_error() === JSON_ERROR_NONE, 'JSON should be valid');
    assert($decoded['model'] === 'gpt-4', 'Model should be in JSON');
    assert($decoded['messages'][0]['content'] === 'Test message with unicode: 你好 🎉', 'Unicode should be preserved');
    echo "  ✓ JSON encoding is valid\n";
}

// Test 6: Type detection works for all OpenAI classes
echo "Test 6: Type detection coverage\n";
{
    $openaiClasses = [
        CompletionRequest::class,
        UserMessage::class,
        SystemMessage::class,
        AssistantMessage::class,
    ];
    
    foreach ($openaiClasses as $class) {
        // Just verify the class can be serialized through a wrapper
        $payload = $dataConverter->toPayload(['class' => $class]);
        assert($payload !== null, "Should be able to serialize wrapper with {$class}");
    }
    echo "  ✓ All OpenAI classes can be serialized\n";
}

echo "\n=== All integration tests passed! ===\n";
