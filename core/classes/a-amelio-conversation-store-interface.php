<?php

/**
 * Storage contract for Amelio conversations.
 *
 * Implementations may use files, databases, or remote storage. Ownership
 * checks must be enforced by the implementation on every read and write.
 */
interface AmelioConversationStore
{
    public function create(array $conversation);
    public function get($conversationId, $ownerId);
    public function appendMessage($conversationId, $ownerId, array $message);
    public function listByOwner($ownerId, array $options = []);
    public function delete($conversationId, $ownerId);
}
