<?php

declare(strict_types=1);

use App\Temporal\OpenaiType;
use Shanginn\Openai\ChatCompletion\CompletionRequest;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Choice;
use Shanginn\Openai\ChatCompletion\CompletionResponse\Usage;
use Shanginn\Openai\ChatCompletion\Message\AssistantMessage;
use Shanginn\Openai\ChatCompletion\Message\MessageInterface;
use Shanginn\Openai\ChatCompletion\Message\SystemMessage;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Shanginn\Openai\Openai\OpenaiSerializer;
use Temporal\Internal\Marshaller\Marshaller;
use Temporal\Internal\Marshaller\Mapper\AttributeMapperFactory;
use Spiral\Attributes\AttributeReader;

require_once __DIR__ . '/../vendor/autoload.php';

echo "=== OpenaiType Test Suite ===\n\n";

// Initialize serializer
$openaiSerializer = new OpenaiSerializer();
OpenaiType::setSerializer($openaiSerializer);

// Helper class to mock ReflectionNamedType
class ReflectionClassBackedType extends \ReflectionNamedType
{
    private string $typeName;
    private bool $isBuiltin;
    
    public function __construct(string $typeName)
    {
        $this->typeName = $typeName;
        $this->isBuiltin = in_array($typeName, ['string', 'int', 'bool', 'float', 'array', 'object', 'callable', 'iterable', 'void', 'null']);
    }
    
    public function getName(): string { return $this->typeName; }
    public function isBuiltin(): bool { return $this->isBuiltin; }
    public function allowsNull(): bool { return false; }
    public function isInstance(\ReflectionNamedType $type): bool { return false; }
    public function __toString(): string { return $this->typeName; }
}

// Test 1: match() detects OpenAI types
echo "Test 1: Detect OpenAI types\n";
{
    $tests = [
        ['Shanginn\\Openai\\ChatCompletion\\CompletionRequest', true],
        ['Shanginn\\Openai\\ChatCompletion\\CompletionResponse', true],
        ['Shanginn\\Openai\\ChatCompletion\\Message\\UserMessage', true],
        ['Shanginn\\Openai\\ChatCompletion\\Message\\MessageInterface', true],
        ['Shanginn\\Openai\\SomeOtherClass', true],
        ['App\\Some\\Class', false],
        ['stdClass', false],
        ['string', false],
        ['int', false],
    ];
    
    foreach ($tests as [$className, $expected]) {
        $reflectionType = new ReflectionClassBackedType($className);
        
        $result = OpenaiType::match($reflectionType);
        $status = $result === $expected ? '✓' : '✗';
        echo "  {$status} {$className}: " . ($result ? 'matched' : 'not matched') . "\n";
        
        if ($result !== $expected) {
            echo "    FAILED: expected " . ($expected ? 'matched' : 'not matched') . "\n";
            exit(1);
        }
    }
}
echo "\n";

// Test 2: Serialization
echo "Test 2: Serialize OpenAI objects\n";
{
    $marshaller = new Marshaller(
        new AttributeMapperFactory(new AttributeReader()),
        [OpenaiType::class]
    );
    $openaiType = new OpenaiType($marshaller);
    
    // Test with a simple UserMessage
    $userMessage = new UserMessage('Hello, world!');
    $serialized = $openaiType->serialize($userMessage);
    
    echo "  Serialized UserMessage:\n";
    echo "    " . json_encode($serialized, JSON_PRETTY_PRINT) . "\n";
    
    // Verify structure
    assert(isset($serialized['role']), 'role should be set');
    assert(isset($serialized['content']), 'content should be set');
    assert($serialized['role'] === 'user', 'role should be user');
    echo "  ✓ UserMessage serialization works\n";
    
    // Test with SystemMessage
    $systemMessage = new SystemMessage('You are a helpful assistant');
    $serialized = $openaiType->serialize($systemMessage);
    assert($serialized['role'] === 'system', 'role should be system');
    echo "  ✓ SystemMessage serialization works\n";
}
echo "\n";

// Test 3: Deserialization
echo "Test 3: Deserialize OpenAI objects\n";
{
    $marshaller = new Marshaller(
        new AttributeMapperFactory(new AttributeReader()),
        [OpenaiType::class]
    );
    $openaiType = new OpenaiType($marshaller);
    
    // Test deserializing CompletionResponse
    $responseData = [
        'id' => 'chatcmpl-123',
        'object' => 'chat.completion',
        'created' => 1234567890,
        'model' => 'gpt-4',
        'choices' => [
            [
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Hello!',
                ],
                'finish_reason' => 'stop',
            ],
        ],
        'usage' => [
            'prompt_tokens' => 10,
            'completion_tokens' => 5,
            'total_tokens' => 15,
        ],
    ];
    
    $response = $openaiType->parse($responseData, new CompletionResponse(
        id: '',
        choices: [],
        model: '',
        usage: new Usage(promptTokens: 0, completionTokens: 0, totalTokens: 0),
        object: '',
        created: 0,
    ));
    
    assert($response instanceof CompletionResponse, 'Should be CompletionResponse');
    assert($response->id === 'chatcmpl-123', 'ID should match');
    assert($response->model === 'gpt-4', 'Model should match');
    assert(count($response->choices) === 1, 'Should have 1 choice');
    echo "  ✓ CompletionResponse deserialization works\n";
}
echo "\n";

// Test 4: Round-trip serialization
echo "Test 4: Round-trip serialization\n";
{
    $marshaller = new Marshaller(
        new AttributeMapperFactory(new AttributeReader()),
        [OpenaiType::class]
    );
    $openaiType = new OpenaiType($marshaller);
    
    // Create a CompletionResponse
    $original = new CompletionResponse(
        id: 'chatcmpl-456',
        choices: [
            new Choice(
                index: 0,
                message: new AssistantMessage('Hello!'),
                finishReason: 'stop',
            ),
        ],
        model: 'gpt-4o-mini',
        usage: new Usage(
            promptTokens: 20,
            completionTokens: 10,
            totalTokens: 30,
        ),
        object: 'chat.completion',
        created: 1234567890,
    );
    
    // Serialize
    $serialized = $openaiType->serialize($original);
    echo "  Serialized:\n";
    echo "    " . json_encode($serialized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    
    // Deserialize
    $deserialized = $openaiType->parse($serialized, new CompletionResponse(
        id: '',
        choices: [],
        model: '',
        usage: new Usage(promptTokens: 0, completionTokens: 0, totalTokens: 0),
        object: '',
        created: 0,
    ));
    
    assert($deserialized instanceof CompletionResponse, 'Should be CompletionResponse');
    assert($deserialized->id === $original->id, 'ID should match after round-trip');
    assert($deserialized->model === $original->model, 'Model should match after round-trip');
    assert($deserialized->created === $original->created, 'Created should match after round-trip');
    assert(count($deserialized->choices) === count($original->choices), 'Choices count should match');
    echo "  ✓ Round-trip serialization works\n";
}
echo "\n";

// Test 5: Integration with DataConverter
echo "Test 5: Integration with Temporal DataConverter\n";
{
    $config = require __DIR__ . '/../config/config.php';
    $dataConverter = $config->dataConverter;
    
    // Create a CompletionRequest
    $request = new CompletionRequest(
        model: 'gpt-4o-mini',
        messages: [
            new SystemMessage('You are helpful'),
            new UserMessage('Hello!'),
        ],
    );
    
    // Convert to payload
    $payload = $dataConverter->toPayload($request);
    
    echo "  Payload encoding: " . $payload->getMetadata()['encoding'] . "\n";
    echo "  Payload data: " . $payload->getData() . "\n";
    
    // Convert back from payload
    $restored = $dataConverter->fromPayload($payload, CompletionRequest::class);
    
    assert($restored instanceof CompletionRequest, 'Should be CompletionRequest');
    assert($restored->model === $request->model, 'Model should match');
    assert(count($restored->messages) === count($request->messages), 'Messages count should match');
    echo "  ✓ DataConverter integration works\n";
}
echo "\n";

echo "=== All tests passed! ===\n";
