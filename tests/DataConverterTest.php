<?php

declare(strict_types=1);

namespace Tests;

use App\Telegram\Factory;
use App\Temporal\TelegramDataConverter;
use Phenogram\Bindings\Serializer;
use Phenogram\Bindings\Types\Update;
use Testo\Application\Attribute\Test;
use Testo\Assert;
use Testo\Lifecycle\BeforeEach;
use Temporal\DataConverter\Type;

final class DataConverterTest
{
    private TelegramDataConverter $converter;
    private Serializer $phenogramSerializer;

    #[BeforeEach]
    protected function setUp(): void
    {
        $this->converter = new TelegramDataConverter();
        $this->phenogramSerializer = new Serializer(new Factory());
    }

    private function createSampleUpdateData(): array
    {
        return [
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
    }

    #[Test]
    public function phenogramDeserialization(): void
    {
        $data = $this->createSampleUpdateData();

        $update = $this->phenogramSerializer->denormalizeUpdate($data);

        Assert::instanceOf(Update::class, $update);
        Assert::same(123456789, $update->updateId);
        Assert::true($update->message !== null);
        Assert::same('Hello, World!', $update->message->text);
        Assert::true($update->message->from !== null);
        Assert::same('testuser', $update->message->from->username);
    }

    #[Test]
    public function serializationProducesSnakeCaseJson(): void
    {
        $data = $this->createSampleUpdateData();
        $update = $this->phenogramSerializer->denormalizeUpdate($data);

        $payload = $this->converter->toPayload($update);
        $json = $payload->getData();

        $decoded = json_decode($json, true);
        Assert::same(JSON_ERROR_NONE, json_last_error());
        Assert::true(isset($decoded['update_id']));
        Assert::false(isset($decoded['updateId']));
        Assert::same(123456789, $decoded['update_id']);
        Assert::true(isset($decoded['message']));
        Assert::true(isset($decoded['message']['message_id']));
        Assert::false(isset($decoded['message']['messageId']));
    }

    #[Test]
    public function roundTripConversion(): void
    {
        $data = $this->createSampleUpdateData();
        $originalUpdate = $this->phenogramSerializer->denormalizeUpdate($data);

        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);

        Assert::instanceOf(Update::class, $restoredUpdate);
        Assert::same($originalUpdate->updateId, $restoredUpdate->updateId);
        Assert::true($restoredUpdate->message !== null);
        Assert::same($originalUpdate->message->text, $restoredUpdate->message->text);
        Assert::same($originalUpdate->message->messageId, $restoredUpdate->message->messageId);
        Assert::true($restoredUpdate->message->chat !== null);
        Assert::same($originalUpdate->message->chat->id, $restoredUpdate->message->chat->id);
        Assert::same($originalUpdate->message->chat->type, $restoredUpdate->message->chat->type);
    }

    #[Test]
    public function converterWithNestedMessageStructures(): void
    {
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

        $originalUpdate = $this->phenogramSerializer->denormalizeUpdate($data);

        Assert::true($originalUpdate->message->replyToMessage !== null);
        Assert::same('Original message', $originalUpdate->message->replyToMessage->text);

        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);

        Assert::true($restoredUpdate->message->replyToMessage !== null);
        Assert::same('Original message', $restoredUpdate->message->replyToMessage->text);
        Assert::same(1, $restoredUpdate->message->replyToMessage->messageId);
    }

    #[Test]
    public function converterWithCallbackQuery(): void
    {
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

        $originalUpdate = $this->phenogramSerializer->denormalizeUpdate($data);

        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);

        Assert::true($restoredUpdate->callbackQuery !== null);
        Assert::same('button_pressed', $restoredUpdate->callbackQuery->data);
        Assert::true($restoredUpdate->callbackQuery->message !== null);
        Assert::same('Message with inline keyboard', $restoredUpdate->callbackQuery->message->text);
    }

    #[Test]
    public function converterWithNullValues(): void
    {
        $data = [
            'update_id' => 999888777,
        ];

        $originalUpdate = $this->phenogramSerializer->denormalizeUpdate($data);

        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);

        Assert::same(999888777, $restoredUpdate->updateId);
        Assert::null($restoredUpdate->message);
    }

    #[Test]
    public function converterWithComplexRealWorldUpdate(): void
    {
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

        $originalUpdate = $this->phenogramSerializer->denormalizeUpdate($data);

        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);

        Assert::same(123456789, $restoredUpdate->updateId);
        Assert::true($restoredUpdate->message !== null);
        Assert::same('/start', $restoredUpdate->message->text);
        Assert::true($restoredUpdate->message->entities !== null);
        Assert::same(1, count($restoredUpdate->message->entities));
        Assert::same('bot_command', $restoredUpdate->message->entities[0]->type);
    }

    #[Test]
    public function virtualPropertiesNotSerialized(): void
    {
        $data = $this->createSampleUpdateData();
        $update = $this->phenogramSerializer->denormalizeUpdate($data);

        $payload = $this->converter->toPayload($update);
        $json = $payload->getData();
        $decoded = json_decode($json, true);

        Assert::true(isset($decoded['message']['from']['username']), 'message.from.username should be in serialized JSON');
    }
}
