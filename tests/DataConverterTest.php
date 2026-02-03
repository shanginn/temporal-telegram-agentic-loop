<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Telegram\Factory;
use App\Telegram\Update;
use App\Temporal\TelegramDataConverter;
use Phenogram\Bindings\Serializer;
use PHPUnit\Framework\TestCase;
use Temporal\DataConverter\Type;

class DataConverterTest extends TestCase
{
    private TelegramDataConverter $converter;
    private Serializer $phenogramSerializer;

    protected function setUp(): void
    {
        $this->converter = new TelegramDataConverter();
        $this->phenogramSerializer = new Serializer(new Factory());
    }

    /**
     * Creates a sample update data array similar to what Telegram sends
     */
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

    public function testPhenogramDeserialization(): void
    {
        $data = $this->createSampleUpdateData();
        
        // First verify Phenogram can deserialize it
        $update = $this->phenogramSerializer->denormalizeUpdate($data);
        
        $this->assertInstanceOf(Update::class, $update);
        $this->assertEquals(123456789, $update->updateId);
        $this->assertNotNull($update->message);
        $this->assertEquals('Hello, World!', $update->message->text);
        $this->assertNotNull($update->message->from);
        $this->assertEquals('testuser', $update->message->from->username);
    }

    public function testSerializationProducesSnakeCaseJson(): void
    {
        $data = $this->createSampleUpdateData();
        $update = $this->phenogramSerializer->denormalizeUpdate($data);
        
        $payload = $this->converter->toPayload($update);
        $json = $payload->getData();
        
        $this->assertJson($json);
        
        $decoded = json_decode($json, true);
        // Verify snake_case keys
        $this->assertArrayHasKey('update_id', $decoded);
        $this->assertArrayNotHasKey('updateId', $decoded);
        $this->assertEquals(123456789, $decoded['update_id']);
        $this->assertArrayHasKey('message', $decoded);
        $this->assertArrayHasKey('message_id', $decoded['message']);
        $this->assertArrayNotHasKey('messageId', $decoded['message']);
    }

    public function testRoundTripConversion(): void
    {
        $data = $this->createSampleUpdateData();
        $originalUpdate = $this->phenogramSerializer->denormalizeUpdate($data);
        
        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);
        
        $this->assertInstanceOf(Update::class, $restoredUpdate);
        $this->assertEquals($originalUpdate->updateId, $restoredUpdate->updateId);
        $this->assertNotNull($restoredUpdate->message);
        $this->assertEquals($originalUpdate->message->text, $restoredUpdate->message->text);
        $this->assertEquals($originalUpdate->message->messageId, $restoredUpdate->message->messageId);
        $this->assertNotNull($restoredUpdate->message->chat);
        $this->assertEquals($originalUpdate->message->chat->id, $restoredUpdate->message->chat->id);
        $this->assertEquals($originalUpdate->message->chat->type, $restoredUpdate->message->chat->type);
    }

    public function testConverterWithNestedMessageStructures(): void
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
        
        $this->assertNotNull($originalUpdate->message->replyToMessage);
        $this->assertEquals('Original message', $originalUpdate->message->replyToMessage->text);
        
        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);
        
        $this->assertNotNull($restoredUpdate->message->replyToMessage);
        $this->assertEquals('Original message', $restoredUpdate->message->replyToMessage->text);
        $this->assertEquals(1, $restoredUpdate->message->replyToMessage->messageId);
    }

    public function testConverterWithCallbackQuery(): void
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
        
        $this->assertNotNull($restoredUpdate->callbackQuery);
        $this->assertEquals('button_pressed', $restoredUpdate->callbackQuery->data);
        $this->assertNotNull($restoredUpdate->callbackQuery->message);
        $this->assertEquals('Message with inline keyboard', $restoredUpdate->callbackQuery->message->text);
    }

    public function testConverterPreservesEffectiveProperties(): void
    {
        $data = $this->createSampleUpdateData();
        $originalUpdate = $this->phenogramSerializer->denormalizeUpdate($data);
        
        $this->assertEquals('testuser', $originalUpdate->getEffectiveUser()?->username);
        $this->assertEquals('Hello, World!', $originalUpdate->getEffectiveMessage()?->text);
        
        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);
        
        $this->assertEquals('testuser', $restoredUpdate->getEffectiveUser()?->username);
        $this->assertEquals('Hello, World!', $restoredUpdate->getEffectiveMessage()?->text);
        $this->assertNotNull($restoredUpdate->getEffectiveChat());
        $this->assertEquals(123456789, $restoredUpdate->getEffectiveChat()?->id);
    }

    public function testConverterWithNullValues(): void
    {
        $data = [
            'update_id' => 999888777,
        ];
        
        $originalUpdate = $this->phenogramSerializer->denormalizeUpdate($data);
        
        $type = new Type(Update::class);
        $payload = $this->converter->toPayload($originalUpdate);
        $restoredUpdate = $this->converter->fromPayload($payload, $type);
        
        $this->assertEquals(999888777, $restoredUpdate->updateId);
        $this->assertNull($restoredUpdate->message);
        $this->assertNull($restoredUpdate->getEffectiveUser());
        $this->assertNull($restoredUpdate->getEffectiveMessage());
    }

    public function testConverterWithComplexRealWorldUpdate(): void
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
        
        $this->assertEquals(123456789, $restoredUpdate->updateId);
        $this->assertNotNull($restoredUpdate->message);
        $this->assertEquals('/start', $restoredUpdate->message->text);
        $this->assertNotNull($restoredUpdate->message->entities);
        $this->assertCount(1, $restoredUpdate->message->entities);
        $this->assertEquals('bot_command', $restoredUpdate->message->entities[0]->type);
        $this->assertEquals('johndoe', $restoredUpdate->getEffectiveUser()?->username);
        $this->assertEquals(-1001234567890, $restoredUpdate->getEffectiveChat()?->id);
    }

    public function testVirtualPropertiesNotSerialized(): void
    {
        $data = $this->createSampleUpdateData();
        $update = $this->phenogramSerializer->denormalizeUpdate($data);
        
        $payload = $this->converter->toPayload($update);
        $json = $payload->getData();
        $decoded = json_decode($json, true);
        
        // Virtual properties should NOT be in the serialized JSON
        $this->assertArrayNotHasKey('effective_user', $decoded, 'Virtual effective_user should not be serialized');
        $this->assertArrayNotHasKey('effective_sender', $decoded, 'Virtual effective_sender should not be serialized');
        $this->assertArrayNotHasKey('effective_chat', $decoded, 'Virtual effective_chat should not be serialized');
        $this->assertArrayNotHasKey('effective_message', $decoded, 'Virtual effective_message should not be serialized');
    }
}
