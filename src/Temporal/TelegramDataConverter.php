<?php

declare(strict_types=1);

namespace App\Temporal;

use App\Telegram\Factory;
use App\Telegram\Update;
use Phenogram\Bindings\Serializer;
use Phenogram\Bindings\Types\Interfaces\TypeInterface;
use Temporal\Api\Common\V1\Payload;
use Temporal\DataConverter\EncodingKeys;
use Temporal\DataConverter\JsonConverter;
use Temporal\DataConverter\PayloadConverterInterface;
use Temporal\DataConverter\Type;
use Temporal\Exception\DataConverterException;
use Throwable;

class TelegramDataConverter implements PayloadConverterInterface
{
    private const string INPUT_TYPE = 'telegram.type';

    private Factory $factory;
    private Serializer $telegramSerializer;

    public function __construct()
    {
        $this->factory = new Factory();
        $this->telegramSerializer = new Serializer($this->factory);
    }

    public function getEncodingType(): string
    {
        return 'telegram/json';
    }

    public function toPayload($value): ?Payload
    {
        if (!is_object($value) || !$this->telegramSerializer->supports($value::class)) {
            return null;
        }

        $metadata = [
            EncodingKeys::METADATA_ENCODING_KEY => $this->getEncodingType(),
            self::INPUT_TYPE => $value::class,
        ];

        $data = $this->telegramSerializer->serialize(['value' => $value])['value'];
        $stringData = json_encode(
            $data,
            \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION
        );

        return new Payload()
            ->setMetadata($metadata)
            ->setData($stringData);
    }

    public function fromPayload(Payload $payload, Type $type): mixed
    {
        $data = $payload->getData();

        if ($data === 'null' && $type->allowsNull()) {
            return null;
        }

        $metadata = $payload->getMetadata();
        $targetType = $metadata[self::INPUT_TYPE] ?? $type->getName();

        $decodedData = json_decode(
            $data,
            associative: true,
            flags: \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION
        );

        return $this->telegramSerializer->deserialize(
            $decodedData,
            $targetType,
            isArray: $type->isArrayOf()
        );
    }
}
