<?php

declare(strict_types=1);

/**
 * Tests for OpenaiDataConverter with manual tool registration
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Llm\Tools\Activities\FetchUrlSchema;
use App\Llm\Tools\Activities\LoadSkillSchema;
use App\Llm\Tools\Activities\SaveImageSchema;
use App\Temporal\OpenaiDataConverter;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Choice;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Usage;
use Shanginn\Openai\ChatCompletion\Message\Assistant\KnownFunctionCall;
use Shanginn\Openai\ChatCompletion\Message\Assistant\UnknownFunctionCall;
use Shanginn\Openai\ChatCompletion\Message\AssistantMessage;
use Temporal\DataConverter\Type;

echo "=== OpenaiDataConverter Manual Tools Registration Test Suite ===\n\n";

// Test 1: Register a single tool
echo "Test 1: Register a single tool\n";
{
    $converter = new OpenaiDataConverter();
    $converter->registerTools(FetchUrlSchema::class);

    $tools = $converter->getRegisteredTools();
    assert(count($tools) === 1, 'Should have 1 registered tool');
    assert($tools[0] === FetchUrlSchema::class, 'Tool should be FetchUrlSchema');

    echo "  ✓ Single tool registration works\n";
}
echo "\n";

// Test 2: Register multiple tools at once
echo "Test 2: Register multiple tools at once\n";
{
    $converter = new OpenaiDataConverter();
    $converter->registerTools([
        FetchUrlSchema::class,
        LoadSkillSchema::class,
        SaveImageSchema::class,
    ]);

    $tools = $converter->getRegisteredTools();
    assert(count($tools) === 3, 'Should have 3 registered tools');

    echo "  ✓ Multiple tools registration works\n";
}
echo "\n";

// Test 3: Known tool is deserialized as KnownFunctionCall
echo "Test 3: Known tool deserialization\n";
{
    $converter = new OpenaiDataConverter();
    $converter->registerTools(FetchUrlSchema::class);

    $responseJson = json_encode([
        'id' => 'chatcmpl-test',
        'object' => 'chat.completion',
        'created' => time(),
        'model' => 'gpt-4',
        'choices' => [
            [
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [
                        [
                            'id' => 'call_abc123',
                            'type' => 'function',
                            'function' => [
                                'name' => 'fetch_url',
                                'arguments' => json_encode(['url' => 'https://example.com']),
                            ],
                        ],
                    ],
                ],
                'finish_reason' => 'tool_calls',
            ],
        ],
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5, 'total_tokens' => 15],
    ]);

    $payload = new \Temporal\Api\Common\V1\Payload();
    $payload->setMetadata([
        'encoding' => 'openai/json',
        'openai.type' => CompletionResponse::class,
    ]);
    $payload->setData($responseJson);

    $restored = $converter->fromPayload($payload, Type::create(CompletionResponse::class));

    assert($restored instanceof CompletionResponse, 'Should be CompletionResponse');
    $message = $restored->choices[0]->message;
    assert($message instanceof AssistantMessage, 'Message should be AssistantMessage');
    assert($message->toolCalls !== null, 'Should have tool calls');
    assert(count($message->toolCalls) === 1, 'Should have 1 tool call');

    $toolCall = $message->toolCalls[0];
    assert($toolCall instanceof KnownFunctionCall, 'Tool call should be KnownFunctionCall, got ' . get_class($toolCall));
    assert($toolCall->id === 'call_abc123', 'Tool call ID should match');
    assert($toolCall->tool === FetchUrlSchema::class, 'Tool class should match');
    assert($toolCall->arguments instanceof FetchUrlSchema, 'Arguments should be FetchUrlSchema instance');
    assert($toolCall->arguments->url === 'https://example.com', 'URL should match');

    echo "  ✓ Known tool deserialized as KnownFunctionCall\n";
}
echo "\n";

// Test 4: Unknown tool remains UnknownFunctionCall
echo "Test 4: Unknown tool remains UnknownFunctionCall\n";
{
    $converter = new OpenaiDataConverter();
    $converter->registerTools(FetchUrlSchema::class);

    $responseJson = json_encode([
        'id' => 'chatcmpl-test',
        'object' => 'chat.completion',
        'created' => time(),
        'model' => 'gpt-4',
        'choices' => [
            [
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [
                        [
                            'id' => 'call_unknown',
                            'type' => 'function',
                            'function' => [
                                'name' => 'unknown_tool',
                                'arguments' => json_encode(['param' => 'value']),
                            ],
                        ],
                    ],
                ],
                'finish_reason' => 'tool_calls',
            ],
        ],
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5, 'total_tokens' => 15],
    ]);

    $payload = new \Temporal\Api\Common\V1\Payload();
    $payload->setMetadata([
        'encoding' => 'openai/json',
        'openai.type' => CompletionResponse::class,
    ]);
    $payload->setData($responseJson);

    $restored = $converter->fromPayload($payload, Type::create(CompletionResponse::class));

    $toolCall = $restored->choices[0]->message->toolCalls[0];
    assert($toolCall instanceof UnknownFunctionCall, 'Unknown tool should be UnknownFunctionCall');
    assert($toolCall->id === 'call_unknown', 'ID should match');
    assert($toolCall->name === 'unknown_tool', 'Name should be the tool name');

    echo "  ✓ Unknown tool correctly falls back to UnknownFunctionCall\n";
}
echo "\n";

// Test 5: Multiple tools with mixed known/unknown
echo "Test 5: Multiple tools with mixed known/unknown\n";
{
    $converter = new OpenaiDataConverter();
    $converter->registerTools([
        FetchUrlSchema::class,
        LoadSkillSchema::class,
    ]);

    $responseJson = json_encode([
        'id' => 'chatcmpl-test',
        'object' => 'chat.completion',
        'created' => time(),
        'model' => 'gpt-4',
        'choices' => [
            [
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [
                        [
                            'id' => 'call_fetch',
                            'type' => 'function',
                            'function' => [
                                'name' => 'fetch_url',
                                'arguments' => json_encode(['url' => 'https://example.com']),
                            ],
                        ],
                        [
                            'id' => 'call_unknown',
                            'type' => 'function',
                            'function' => [
                                'name' => 'unknown_tool',
                                'arguments' => json_encode(['param' => 'bar']),
                            ],
                        ],
                        [
                            'id' => 'call_load',
                            'type' => 'function',
                            'function' => [
                                'name' => 'load_skill',
                                'arguments' => json_encode(['skill_name' => 'coding']),
                            ],
                        ],
                    ],
                ],
                'finish_reason' => 'tool_calls',
            ],
        ],
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5, 'total_tokens' => 15],
    ]);

    $payload = new \Temporal\Api\Common\V1\Payload();
    $payload->setMetadata([
        'encoding' => 'openai/json',
        'openai.type' => CompletionResponse::class,
    ]);
    $payload->setData($responseJson);

    $restored = $converter->fromPayload($payload, Type::create(CompletionResponse::class));

    $toolCalls = $restored->choices[0]->message->toolCalls;
    assert(count($toolCalls) === 3, 'Should have 3 tool calls');

    // First should be known
    assert($toolCalls[0] instanceof KnownFunctionCall, 'First tool should be known');
    assert($toolCalls[0]->arguments instanceof FetchUrlSchema, 'First should be FetchUrlSchema');

    // Second should be unknown
    assert($toolCalls[1] instanceof UnknownFunctionCall, 'Second tool should be unknown');

    // Third should be known
    assert($toolCalls[2] instanceof KnownFunctionCall, 'Third tool should be known');
    assert($toolCalls[2]->arguments instanceof LoadSkillSchema, 'Third should be LoadSkillSchema');

    echo "  ✓ Mixed known/unknown tools handled correctly\n";
}
echo "\n";

// Test 6: Config DataConverter integration
echo "Test 6: Config DataConverter integration\n";
{
    $config = require __DIR__ . '/../config/config.php';
    $dataConverter = $config->dataConverter;

    // Use FetchUrlSchema which has a simple property name (url) that doesn't need case conversion
    $responseJson = json_encode([
        'id' => 'chatcmpl-test',
        'object' => 'chat.completion',
        'created' => time(),
        'model' => 'gpt-4',
        'choices' => [
            [
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [
                        [
                            'id' => 'call_fetch',
                            'type' => 'function',
                            'function' => [
                                'name' => 'fetch_url',
                                'arguments' => json_encode(['url' => 'https://example.com']),
                            ],
                        ],
                    ],
                ],
                'finish_reason' => 'tool_calls',
            ],
        ],
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5, 'total_tokens' => 15],
    ]);

    $payload = new \Temporal\Api\Common\V1\Payload();
    $payload->setMetadata([
        'encoding' => 'openai/json',
        'openai.type' => CompletionResponse::class,
    ]);
    $payload->setData($responseJson);

    $restored = $dataConverter->fromPayload($payload, CompletionResponse::class);

    assert($restored instanceof CompletionResponse, 'Should restore CompletionResponse');
    $toolCalls = $restored->choices[0]->message->toolCalls;
    assert($toolCalls[0] instanceof KnownFunctionCall, 'Tool should be known via config');
    assert($toolCalls[0]->arguments instanceof FetchUrlSchema, 'Should be FetchUrlSchema');
    assert($toolCalls[0]->arguments->url === 'https://example.com', 'URL should match');

    echo "  ✓ Config DataConverter correctly deserializes tool calls\n";
}
echo "\n";

// Test 7: Empty tools list (no tools registered)
echo "Test 7: No tools registered\n";
{
    $converter = new OpenaiDataConverter(); // No tools registered

    $responseJson = json_encode([
        'id' => 'chatcmpl-test',
        'object' => 'chat.completion',
        'created' => time(),
        'model' => 'gpt-4',
        'choices' => [
            [
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [
                        [
                            'id' => 'call_any',
                            'type' => 'function',
                            'function' => [
                                'name' => 'any_tool',
                                'arguments' => json_encode(['param' => 'value']),
                            ],
                        ],
                    ],
                ],
                'finish_reason' => 'tool_calls',
            ],
        ],
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5, 'total_tokens' => 15],
    ]);

    $payload = new \Temporal\Api\Common\V1\Payload();
    $payload->setMetadata([
        'encoding' => 'openai/json',
        'openai.type' => CompletionResponse::class,
    ]);
    $payload->setData($responseJson);

    $restored = $converter->fromPayload($payload, Type::create(CompletionResponse::class));

    // All tools should be unknown when no tools are registered
    $toolCall = $restored->choices[0]->message->toolCalls[0];
    assert($toolCall instanceof UnknownFunctionCall, 'Should be UnknownFunctionCall when no tools registered');

    echo "  ✓ No tools registered - all calls are UnknownFunctionCall\n";
}
echo "\n";

echo "=== All OpenaiDataConverter Manual Tools tests passed! ===\n";
