<?php

/**
 * Conversation lifecycle and message operations for Amelio.
 *
 * Owner identifiers are supplied by the calling App/module and should come
 * from its authenticated identity context, not directly from user input.
 */
class AmelioConversationManager
{
    protected $store;

    public function __construct(AmelioConversationStore $store)
    {
        $this->store = $store;
    }

    public function setStore(AmelioConversationStore $store)
    {
        $this->store = $store;
        return $this;
    }

    public function create($ownerId, array $metadata = [])
    {
        $ownerId = $this->validateOwner($ownerId);

        $conversation = [
            'id' => $this->createId(),
            'owner_id' => $ownerId,
            'title' => isset($metadata['title']) && is_string($metadata['title'])
                ? trim($metadata['title']) : '',
            'metadata' => $metadata,
            'messages' => [],
            'created_at' => gmdate('c'),
            'updated_at' => gmdate('c'),
        ];

        return $this->store->create($conversation);
    }

    public function get($conversationId, $ownerId)
    {
        return $this->store->get($conversationId, $this->validateOwner($ownerId));
    }

    public function listByOwner($ownerId, array $options = [])
    {
        return $this->store->listByOwner($this->validateOwner($ownerId), $options);
    }

    public function appendMessage($conversationId, $ownerId, $role, $content, array $metadata = [])
    {
        if (!is_string($role) || !in_array($role, ['system', 'user', 'assistant', 'tool'], true)) {
            throw new InvalidArgumentException('Invalid Amelio conversation message role.');
        }

        if (!is_string($content)) {
            throw new InvalidArgumentException('Conversation message content must be a string.');
        }

        return $this->store->appendMessage(
            $conversationId,
            $this->validateOwner($ownerId),
            [
                'id' => $this->createId(),
                'role' => $role,
                'content' => $content,
                'metadata' => $metadata,
                'created_at' => gmdate('c'),
            ]
        );
    }

    public function delete($conversationId, $ownerId)
    {
        return $this->store->delete($conversationId, $this->validateOwner($ownerId));
    }

    protected function validateOwner($ownerId)
    {
        if (!is_string($ownerId) || trim($ownerId) === '') {
            throw new InvalidArgumentException('An authenticated, non-empty conversation owner ID is required.');
        }

        return trim($ownerId);
    }

    protected function createId()
    {
        return bin2hex(random_bytes(16));
    }
}
