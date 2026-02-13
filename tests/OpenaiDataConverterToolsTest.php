<?php

declare(strict_types=1);

namespace Tests;

use App\Llm\Tools\Activities\FetchUrlSchema;
use App\Temporal\OpenaiDataConverter;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\Message\Assistant\KnownFunctionCall;
use Shanginn\Openai\ChatCompletion\Message\Assistant\UnknownFunctionCall;
use Shanginn\Openai\ChatCompletion\Message\AssistantMessage;
use Testo\Application\Attribute\Test;
use Testo\Assert;
use Temporal\DataConverter\Type;

final class OpenaiDataConverterToolsTest
{
    #[Test]
    public function registerSingleTool(): void
    {
        $converter = new OpenaiDataConverter();
        $converter->registerTools(FetchUrlSchema::class);

        $tools = $converter->getRegisteredTools();
        Assert::same(1, count($tools));
        Assert::same(FetchUrlSchema::class, $tools[0]);
    }

    #[Test]
    public function registerMultipleTools(): void
    {
        $converter = new OpenaiDataConverter();
        $converter->registerTools(FetchUrlSchema::class);
        $converter->registerTools(FetchUrlSchema::class);

        $tools = $converter->getRegisteredTools();
        Assert::same(2, count($tools));
    }

    #[Test]
    public function knownToolDeserializedAsKnownFunctionCall(): void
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

        Assert::instanceOf(CompletionResponse::class, $restored);
        $message = $restored->choices[0]->message;
        Assert::instanceOf(AssistantMessage::class, $message);
        Assert::true($message->toolCalls !== null);
        Assert::same(1, count($message->toolCalls));

        $toolCall = $message->toolCalls[0];
        Assert::instanceOf(KnownFunctionCall::class, $toolCall);
        Assert::same('call_abc123', $toolCall->id);
        Assert::same(FetchUrlSchema::class, $toolCall->tool);
        Assert::instanceOf(FetchUrlSchema::class, $toolCall->arguments);
        Assert::same('https://example.com', $toolCall->arguments->url);
    }

    #[Test]
    public function unknownToolRemainsUnknownFunctionCall(): void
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
        Assert::instanceOf(UnknownFunctionCall::class, $toolCall);
        Assert::same('call_unknown', $toolCall->id);
        Assert::same('unknown_tool', $toolCall->name);
    }

    #[Test]
    public function configDataConverterIntegration(): void
    {
        $config = require __DIR__ . '/../config/config.php';
        $dataConverter = $config->dataConverter;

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

        Assert::instanceOf(CompletionResponse::class, $restored);
        $toolCalls = $restored->choices[0]->message->toolCalls;
        Assert::instanceOf(KnownFunctionCall::class, $toolCalls[0]);
        Assert::instanceOf(FetchUrlSchema::class, $toolCalls[0]->arguments);
        Assert::same('https://example.com', $toolCalls[0]->arguments->url);
    }

    #[Test]
    public function noToolsRegisteredAllCallsAreUnknown(): void
    {
        $converter = new OpenaiDataConverter();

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

        $toolCall = $restored->choices[0]->message->toolCalls[0];
        Assert::instanceOf(UnknownFunctionCall::class, $toolCall);
    }
}
