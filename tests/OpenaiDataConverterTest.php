<?php

declare(strict_types=1);

namespace Tests;

use App\Temporal\OpenaiDataConverter;
use Shanginn\Openai\ChatCompletion\CompletionRequest;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Choice;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Usage;
use Shanginn\Openai\ChatCompletion\Message\AssistantMessage;
use Shanginn\Openai\ChatCompletion\Message\SystemMessage;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Testo\Application\Attribute\Test;
use Testo\Assert;
use Temporal\DataConverter\Type;

final class OpenaiDataConverterTest
{
    #[Test]
    public function encodingType(): void
    {
        $converter = new OpenaiDataConverter();
        Assert::same('openai/json', $converter->getEncodingType());
    }

    #[Test]
    public function serializeCompletionRequest(): void
    {
        $converter = new OpenaiDataConverter();

        $request = new CompletionRequest(
            model: 'gpt-4o',
            messages: [
                new SystemMessage('You are helpful'),
                new UserMessage('Hello!'),
            ],
            temperature: 0.7,
        );

        $payload = $converter->toPayload($request);

        Assert::true($payload !== null);

        $metadata = $payload->getMetadata();
        Assert::same('openai/json', $metadata['encoding']);
        Assert::same(CompletionRequest::class, $metadata['openai.type']);

        $data = $payload->getData();
        $decoded = json_decode($data, true);
        Assert::same('gpt-4o', $decoded['model']);
        Assert::same(0.7, $decoded['temperature']);
    }

    #[Test]
    public function deserializeCompletionRequest(): void
    {
        $converter = new OpenaiDataConverter();

        $original = new CompletionRequest(
            model: 'gpt-4o-mini',
            messages: [
                new UserMessage('Test message'),
            ],
            maxTokens: 100,
        );

        $payload = $converter->toPayload($original);
        $restored = $converter->fromPayload($payload, Type::create(CompletionRequest::class));

        Assert::instanceOf(CompletionRequest::class, $restored);
        Assert::same('gpt-4o-mini', $restored->model);
        Assert::same(100, $restored->maxTokens);
        Assert::same(1, count($restored->messages));
    }

    #[Test]
    public function serializeCompletionResponse(): void
    {
        $converter = new OpenaiDataConverter();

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

        Assert::true($payload !== null);

        $metadata = $payload->getMetadata();
        Assert::same(CompletionResponse::class, $metadata['openai.type']);

        $data = json_decode($payload->getData(), true);
        Assert::same('chatcmpl-123', $data['id']);
        Assert::same('gpt-4', $data['model']);
        Assert::same(1, count($data['choices']));
    }

    #[Test]
    public function deserializeCompletionResponse(): void
    {
        $converter = new OpenaiDataConverter();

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

        Assert::instanceOf(CompletionResponse::class, $restored);
        Assert::same('chatcmpl-abc', $restored->id);
        Assert::same('gpt-3.5-turbo', $restored->model);
        Assert::same(9876543210, $restored->created);
        Assert::same(30, $restored->usage->totalTokens);
    }

    #[Test]
    public function roundTripSerialization(): void
    {
        $converter = new OpenaiDataConverter();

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

        $payload = $converter->toPayload($original);
        $restored = $converter->fromPayload($payload, Type::create(CompletionRequest::class));

        Assert::same($original->model, $restored->model);
        Assert::same($original->temperature, $restored->temperature);
        Assert::same($original->presencePenalty, $restored->presencePenalty);
        Assert::same(count($original->messages), count($restored->messages));
    }

    #[Test]
    public function complexNestedCompletionResponse(): void
    {
        $converter = new OpenaiDataConverter();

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

        Assert::same($original->id, $restored->id);
        Assert::same('scale', $restored->serviceTier);
        Assert::same('fp_abc123', $restored->systemFingerprint);
        Assert::same(2, count($restored->choices));
        Assert::same('stop', $restored->choices[0]->finishReason);
        Assert::same('length', $restored->choices[1]->finishReason);
    }

    #[Test]
    public function nonOpenAiObjectsReturnNull(): void
    {
        $converter = new OpenaiDataConverter();

        $stdClass = new \stdClass();
        $stdClass->foo = 'bar';

        $result = $converter->toPayload($stdClass);
        Assert::null($result);

        $telegramUpdate = new \stdClass();
        $result = $converter->toPayload($telegramUpdate);
        Assert::null($result);
    }

    #[Test]
    public function integrationWithConfigDataConverter(): void
    {
        $config = require __DIR__ . '/../config/config.php';
        $dataConverter = $config->dataConverter;

        $request = new CompletionRequest(
            model: 'gpt-4o-mini',
            messages: [new UserMessage('Integration test')],
        );

        $payload = $dataConverter->toPayload($request);

        Assert::same('openai/json', $payload->getMetadata()['encoding']);

        $restored = $dataConverter->fromPayload($payload, CompletionRequest::class);
        Assert::instanceOf(CompletionRequest::class, $restored);
        Assert::same('gpt-4o-mini', $restored->model);
    }

    #[Test]
    public function nullValuesHandled(): void
    {
        $converter = new OpenaiDataConverter();

        $request = new CompletionRequest(
            model: 'gpt-4',
            messages: [new UserMessage('Test')],
            temperature: null,
            maxTokens: null,
        );

        $payload = $converter->toPayload($request);
        $restored = $converter->fromPayload($payload, Type::create(CompletionRequest::class));

        Assert::same('gpt-4', $restored->model);
    }

    #[Test]
    public function unicodeContentPreservation(): void
    {
        $converter = new OpenaiDataConverter();

        $request = new CompletionRequest(
            model: 'gpt-4',
            messages: [
                new UserMessage('Hello 世界 🌍 Привет!'),
            ],
        );

        $payload = $converter->toPayload($request);
        $restored = $converter->fromPayload($payload, Type::create(CompletionRequest::class));

        Assert::same(1, count($restored->messages));
    }
}
