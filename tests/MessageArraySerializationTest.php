<?php

declare(strict_types=1);

namespace Tests;

use App\Temporal\OpenaiDataConverter;
use Shanginn\Openai\ChatCompletion\Message\SystemMessage;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Shanginn\Openai\ChatCompletion\Message\AssistantMessage;
use Shanginn\Openai\ChatCompletion\Message\ToolMessage;
use Testo\Application\Attribute\Test;
use Testo\Assert;

final class MessageArraySerializationTest
{
    #[Test]
    public function arrayOfMessageInterfaceObjects(): void
    {
        $converter = new OpenaiDataConverter();

        $messages = [
            new SystemMessage('You are a helpful assistant'),
            new UserMessage('Hello!'),
            new AssistantMessage('Hi there!'),
            new UserMessage('How are you?'),
            new AssistantMessage('I am doing great!'),
            new ToolMessage('Tool result', 'call_abc'),
            new UserMessage('Thanks!'),
        ];

        $payload = $converter->toPayload($messages);

        Assert::true($payload !== null);

        $metadata = $payload->getMetadata();
        Assert::same('openai/json', $metadata['encoding']);
        Assert::same('true', $metadata['openai.is_array'] ?? 'false');

        $restored = $converter->fromPayload($payload, \Temporal\DataConverter\Type::create('array'));

        Assert::same(count($restored), count($messages));

        foreach ($restored as $msg) {
            Assert::true(is_object($msg));
        }
    }

    #[Test]
    public function mixedMessageTypesWithComplexContent(): void
    {
        $converter = new OpenaiDataConverter();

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
        $restored = $converter->fromPayload($payload, \Temporal\DataConverter\Type::create('array'));

        $expectedTypes = [
            SystemMessage::class,
            UserMessage::class,
            AssistantMessage::class,
            ToolMessage::class,
            UserMessage::class,
        ];

        foreach ($restored as $i => $msg) {
            Assert::instanceOf($expectedTypes[$i], $msg);
        }
    }

    #[Test]
    public function emptyArrayReturnsNull(): void
    {
        $converter = new OpenaiDataConverter();
        $payload = $converter->toPayload([]);
        Assert::null($payload);
    }

    #[Test]
    public function nonOpenAiArrayReturnsNull(): void
    {
        $converter = new OpenaiDataConverter();
        $payload = $converter->toPayload(['not', 'openai', 'objects']);
        Assert::null($payload);
    }
}
