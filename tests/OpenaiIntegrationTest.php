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
use Testo\Lifecycle\BeforeEach;

final class OpenaiIntegrationTest
{
    private \Temporal\DataConverter\DataConverterInterface $dataConverter;

    #[BeforeEach]
    protected function setUp(): void
    {
        $config = require __DIR__ . '/../config/config.php';
        $this->dataConverter = $config->dataConverter;
    }

    #[Test]
    public function complexCompletionRequest(): void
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

        $payload = $this->dataConverter->toPayload($request);
        $restored = $this->dataConverter->fromPayload($payload, CompletionRequest::class);

        Assert::instanceOf(CompletionRequest::class, $restored);
        Assert::same('gpt-4o', $restored->model);
        Assert::same(0.7, $restored->temperature);
        Assert::same(2, count($restored->messages));
    }

    #[Test]
    public function completionResponseWithMultipleChoices(): void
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

        $payload = $this->dataConverter->toPayload($response);
        $restored = $this->dataConverter->fromPayload($payload, CompletionResponse::class);

        Assert::instanceOf(CompletionResponse::class, $restored);
        Assert::same('chatcmpl-abc123', $restored->id);
        Assert::same(2, count($restored->choices));
        Assert::same(175, $restored->usage->totalTokens);
    }

    #[Test]
    public function arrayOfMessages(): void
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

        $payload = $this->dataConverter->toPayload($request);
        $restored = $this->dataConverter->fromPayload($payload, CompletionRequest::class);

        Assert::same(4, count($restored->messages));
    }

    #[Test]
    public function nullValuesHandling(): void
    {
        $request = new CompletionRequest(
            model: 'gpt-4o-mini',
            messages: [new UserMessage('Test')],
            temperature: null,
            maxTokens: null,
        );

        $payload = $this->dataConverter->toPayload($request);
        $restored = $this->dataConverter->fromPayload($payload, CompletionRequest::class);

        Assert::same('gpt-4o-mini', $restored->model);
        Assert::null($restored->temperature);
    }

    #[Test]
    public function jsonEncodingValidation(): void
    {
        $request = new CompletionRequest(
            model: 'gpt-4',
            messages: [new UserMessage('Test message with unicode: 你好 🎉')],
            temperature: 0.5,
        );

        $payload = $this->dataConverter->toPayload($request);
        $json = $payload->getData();

        $decoded = json_decode($json, true);
        Assert::same(JSON_ERROR_NONE, json_last_error());
        Assert::same('gpt-4', $decoded['model']);
        Assert::same('Test message with unicode: 你好 🎉', $decoded['messages'][0]['content']);
    }
}
