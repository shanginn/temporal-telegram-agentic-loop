<?php

declare(strict_types=1);

namespace App\Telegram;

use Phenogram\Bindings\Types\InaccessibleMessage;
use Phenogram\Bindings\Types\Interfaces\ChatInterface;
use Phenogram\Bindings\Types\Interfaces\MessageInterface;
use Phenogram\Bindings\Types\Interfaces\UserInterface;

class Update extends \Phenogram\Bindings\Types\Update
{
    /**
     * The user that sent this update, no matter what kind of update this is.
     * If no user is associated with this update, this gives null. This is the case
     * if any of the following is present:
     * - channelPost
     * - editedChannelPost
     * - poll
     * - chatBoost
     * - removedChatBoost
     * - messageReactionCount
     * - deletedBusinessMessages
     *
     * Examples:
     * - If message is present, this will give message->from.
     * - If pollAnswer is present, this will give pollAnswer->user.
     */
    private(set) ?UserInterface $effectiveUser {
        get {
            if (!isset($this->effectiveUser)) {
                $this->effectiveUser = $this->message?->from
                    ?? $this->editedMessage?->from
                    ?? $this->inlineQuery?->from
                    ?? $this->chosenInlineResult?->from
                    ?? $this->callbackQuery?->from
                    ?? $this->shippingQuery?->from
                    ?? $this->preCheckoutQuery?->from
                    ?? $this->pollAnswer?->user
                    ?? $this->myChatMember?->from
                    ?? $this->chatMember?->from
                    ?? $this->chatJoinRequest?->from
                    ?? $this->messageReaction?->user
                    ?? $this->businessMessage?->from
                    ?? $this->editedBusinessMessage?->from
                    ?? $this->businessConnection?->user
                    ?? $this->purchasedPaidMedia?->from;
            }

            return $this->effectiveUser;
        }
    }

    /**
     * The user or chat that sent this update, no matter what kind of update this is.
     *
     * Note: Depending on the type of update and the user's 'Remain anonymous' setting,
     * this could either be User, Chat or null.
     *
     * If no user whatsoever is associated with this update, this gives null. This
     * is the case if any of the following is present:
     * - poll
     * - chatBoost
     * - removedChatBoost
     * - messageReactionCount
     * - deletedBusinessMessages
     *
     * Examples:
     * - If message is present, this will give either message->from or message->senderChat.
     * - If pollAnswer is present, this will give either pollAnswer->user or pollAnswer->voterChat.
     * - If channelPost is present, this will give message->senderChat.
     */
    private(set) UserInterface|ChatInterface|null $effectiveSender {
        get {
            if (!isset($this->effectiveSender)) {
                $this->effectiveSender = (
                    $this->message ??
                    $this->editedMessage ??
                    $this->channelPost ??
                    $this->editedChannelPost ??
                    $this->businessMessage ??
                    $this->editedBusinessMessage
                )?->senderChat
                ?? $this->pollAnswer?->voterChat
                ?? $this->messageReaction?->actorChat
                ?? $this->effectiveUser;
            }

            return $this->effectiveSender;
        }
    }

    /**
     * The chat that this update was sent in, no matter what kind of update this is.
     * If no chat is associated with this update, this gives null.
     * This is the case, if inlineQuery, chosenInlineResult, callbackQuery from inline messages,
     * shippingQuery, preCheckoutQuery, poll, pollAnswer, businessConnection, or purchasedPaidMedia
     * is present.
     *
     * Example: If message is present, this will give message->chat.
     */
    private(set) ?ChatInterface $effectiveChat {
        get {
            if (!isset($this->effectiveChat)) {
                $this->effectiveChat = $this->message?->chat
                    ?? $this->editedMessage?->chat
                    ?? $this->callbackQuery?->message?->chat
                    ?? $this->channelPost?->chat
                    ?? $this->editedChannelPost?->chat
                    ?? $this->myChatMember?->chat
                    ?? $this->chatMember?->chat
                    ?? $this->chatJoinRequest?->chat
                    ?? $this->chatBoost?->chat
                    ?? $this->removedChatBoost?->chat
                    ?? $this->messageReaction?->chat
                    ?? $this->messageReactionCount?->chat
                    ?? $this->businessMessage?->chat
                    ?? $this->editedBusinessMessage?->chat
                    ?? $this->deletedBusinessMessages?->chat;
            }

            return $this->effectiveChat;
        }
    }

    /**
     * The message included in this update, no matter what kind of update this is.
     * More precisely, this will be the message contained in message, editedMessage,
     * channelPost, editedChannelPost, or callbackQuery (i.e. callbackQuery->message) or null,
     * if none of those are present.
     *
     * Note: This property will only ever return objects of type Message or null,
     * never MaybeInaccessibleMessage or InaccessibleMessage.
     * Currently, this is only relevant for callbackQuery, as callbackQuery->message
     * is the only attribute considered by this property that can be an object of these types.
     */
    private(set) ?MessageInterface $effectiveMessage {
        get {
            if (!isset($this->effectiveMessage)) {
                $message = $this->message
                    ?? $this->editedMessage
                    ?? $this->channelPost
                    ?? $this->editedChannelPost
                    ?? $this->businessMessage
                    ?? $this->editedBusinessMessage
                    ?? $this->callbackQuery?->message;

                if ($message !== null && !$message instanceof InaccessibleMessage) {
                    $this->effectiveMessage = $message;
                } else {
                    $this->effectiveMessage = null;
                }
            }

            return $this->effectiveMessage;
        }
    }

    public function getEffectiveUser(): ?UserInterface
    {
        return $this->effectiveUser;
    }

    public function getEffectiveSender(): UserInterface|ChatInterface|null
    {
        return $this->effectiveSender;
    }

    public function getEffectiveChat(): ?ChatInterface
    {
        return $this->effectiveChat;
    }

    public function getEffectiveMessage(): ?MessageInterface
    {
        return $this->effectiveMessage;
    }
}
