<?php

/**
 * Persistent JSON-file conversation store.
 *
 * Files are kept outside the public application directory by default. Each
 * operation uses file locking, and conversation IDs are mapped to hashed
 * filenames so caller input cannot become a filesystem path.
 */
class AmelioFileConversationStore implements AmelioConversationStore
{
    protected $directory;

    public function __construct($directory = null)
    {
        if ($directory === null || trim($directory) === '') {
            $directory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR . 'jamilx-amelio-conversations';
        }

        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create Amelio conversation storage directory.');
        }

        $realDirectory = realpath($directory);
        if ($realDirectory === false || !is_dir($realDirectory)) {
            throw new RuntimeException('Amelio conversation storage directory is unavailable.');
        }

        $this->directory = rtrim($realDirectory, DIRECTORY_SEPARATOR);
        @chmod($this->directory, 0700);
    }

    public function create(array $conversation)
    {
        if (empty($conversation['id']) || empty($conversation['owner_id'])) {
            throw new InvalidArgumentException('A conversation requires an ID and owner ID.');
        }

        $path = $this->getPath($conversation['id']);
        $handle = @fopen($path, 'x+b');
        if ($handle === false) {
            throw new RuntimeException('Unable to create the Amelio conversation record.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the new conversation record.');
            }
            $this->writeHandle($handle, $conversation);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        @chmod($path, 0600);
        return $conversation;
    }

    public function get($conversationId, $ownerId)
    {
        $path = $this->getPath($conversationId);
        if (!is_file($path)) {
            return null;
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the Amelio conversation record.');
        }

        try {
            if (!flock($handle, LOCK_SH)) {
                throw new RuntimeException('Unable to lock the conversation record.');
            }
            $contents = stream_get_contents($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        $conversation = json_decode($contents, true);
        if (!is_array($conversation)) {
            throw new RuntimeException('The Amelio conversation record is invalid.');
        }

        if (!isset($conversation['owner_id']) || !hash_equals(
            (string) $conversation['owner_id'],
            (string) $ownerId
        )) {
            return null;
        }

        return $conversation;
    }

    public function appendMessage($conversationId, $ownerId, array $message)
    {
        $path = $this->getPath($conversationId);
        if (!is_file($path)) {
            throw new RuntimeException('Amelio conversation was not found.');
        }

        $handle = @fopen($path, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the Amelio conversation record for writing.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the conversation record for writing.');
            }

            rewind($handle);
            $contents = stream_get_contents($handle);
            $conversation = json_decode($contents, true);

            if (!is_array($conversation) || !isset($conversation['owner_id'])) {
                throw new RuntimeException('The Amelio conversation record is invalid.');
            }

            if (!hash_equals((string) $conversation['owner_id'], (string) $ownerId)) {
                throw new RuntimeException('Amelio conversation was not found.');
            }

            if (!isset($conversation['messages']) || !is_array($conversation['messages'])) {
                $conversation['messages'] = [];
            }

            $conversation['messages'][] = $message;
            $conversation['updated_at'] = gmdate('c');
            $this->writeHandle($handle, $conversation);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        return $conversation;
    }

    public function listByOwner($ownerId, array $options = [])
    {
        $limit = isset($options['limit']) ? (int) $options['limit'] : 50;
        if ($limit < 1 || $limit > 500) {
            throw new InvalidArgumentException('Conversation list limit must be between 1 and 500.');
        }

        $conversations = [];
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*.json');

        if (!is_array($files)) {
            return [];
        }

        foreach ($files as $path) {
            $conversationId = basename($path, '.json');
            // IDs are stored as hashes; use the record's ID only after reading it.
            $handle = @fopen($path, 'rb');
            if ($handle === false) {
                continue;
            }

            try {
                if (!flock($handle, LOCK_SH)) {
                    continue;
                }
                $contents = stream_get_contents($handle);
                flock($handle, LOCK_UN);
            } finally {
                fclose($handle);
            }

            $conversation = json_decode($contents, true);
            if (!is_array($conversation) || !isset($conversation['owner_id'])) {
                continue;
            }

            if (hash_equals((string) $conversation['owner_id'], (string) $ownerId)) {
                $conversations[] = $conversation;
            }
        }

        usort($conversations, function ($left, $right) {
            return strcmp(
                isset($right['updated_at']) ? $right['updated_at'] : '',
                isset($left['updated_at']) ? $left['updated_at'] : ''
            );
        });

        return array_slice($conversations, 0, $limit);
    }

    public function delete($conversationId, $ownerId)
    {
        $conversation = $this->get($conversationId, $ownerId);
        if ($conversation === null) {
            return false;
        }

        $path = $this->getPath($conversationId);
        return is_file($path) && @unlink($path);
    }

    protected function getPath($conversationId)
    {
        if (!is_string($conversationId) || trim($conversationId) === '') {
            throw new InvalidArgumentException('Conversation ID must be a non-empty string.');
        }

        return $this->directory . DIRECTORY_SEPARATOR
            . hash('sha256', $conversationId) . '.json';
    }

    protected function writeHandle($handle, array $conversation)
    {
        $json = json_encode(
            $conversation,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            throw new RuntimeException('Amelio conversation could not be encoded as JSON.');
        }

        rewind($handle);
        if (!ftruncate($handle, 0)) {
            throw new RuntimeException('Unable to replace the Amelio conversation record.');
        }

        $written = fwrite($handle, $json);
        if ($written === false || $written !== strlen($json) || !fflush($handle)) {
            throw new RuntimeException('Unable to write the Amelio conversation record.');
        }
    }
}
