<?php

/**
 * Root-confined filesystem operations for JamilX applications.
 *
 * Paths are relative to the configured root by default (the JamilX project
 * root). Existing symbolic links are rejected to prevent path escapes.
 */
class JX_FileSystem
{
    private $root;
    private $maxReadBytes;

    public function __construct($root = null, $maxReadBytes = 10485760)
    {
        $root = $root === null ? dirname(__DIR__, 2) : $root;
        $realRoot = realpath($root);

        if ($realRoot === false || !is_dir($realRoot)) {
            throw new InvalidArgumentException('Filesystem root must be an existing directory.');
        }

        $this->root = rtrim($realRoot, DIRECTORY_SEPARATOR);
        if ($this->root === '') {
            $this->root = DIRECTORY_SEPARATOR;
        }
        $this->maxReadBytes = max(1, (int) $maxReadBytes);
    }

    public function root()
    {
        return $this->root;
    }

    public function normalize($path)
    {
        if (!is_string($path) || strpos($path, "\0") !== false) {
            throw new InvalidArgumentException('Invalid filesystem path.');
        }

        $path = str_replace('\\', '/', trim($path));
        if ($path === '' || $path === '.') {
            return '';
        }

        if (preg_match('/^[A-Za-z]:/', $path) || substr($path, 0, 1) === '/') {
            $absolute = str_replace('/', DIRECTORY_SEPARATOR, $path);
            $absolute = rtrim($absolute, DIRECTORY_SEPARATOR);
            if (!$this->isWithinRoot($absolute)) {
                throw new RuntimeException('Path is outside the filesystem root.');
            }
            $path = ltrim(substr($absolute, strlen($this->root)), DIRECTORY_SEPARATOR);
        }

        $parts = explode('/', $path);
        $safe = [];
        foreach ($parts as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                throw new RuntimeException('Parent-directory traversal is not allowed.');
            }
            if (strpos($part, ':') !== false) {
                throw new RuntimeException('Invalid filesystem path component.');
            }
            $safe[] = $part;
        }

        return implode(DIRECTORY_SEPARATOR, $safe);
    }

    private function isWithinRoot($path)
    {
        $root = $this->root;
        $candidate = rtrim($path, DIRECTORY_SEPARATOR);

        if (DIRECTORY_SEPARATOR === '\\') {
            $root = strtolower($root);
            $candidate = strtolower($candidate);
        }

        $prefix = $root === DIRECTORY_SEPARATOR ? $root : $root . DIRECTORY_SEPARATOR;
        return $candidate === $root || strpos($candidate, $prefix) === 0;
    }

    /**
     * Resolve a path without following symbolic links.
     * Missing final/intermediate components are allowed only when requested.
     */
    public function resolvePath($path, $allowMissing = true)
    {
        $relative = $this->normalize($path);
        if ($relative === '') {
            return $this->root;
        }

        $cursor = $this->root;
        $parts = explode(DIRECTORY_SEPARATOR, $relative);

        foreach ($parts as $index => $part) {
            $candidate = $cursor . DIRECTORY_SEPARATOR . $part;
            clearstatcache(true, $candidate);

            if (is_link($candidate)) {
                throw new RuntimeException('Symbolic links are not supported.');
            }

            if (file_exists($candidate)) {
                $real = realpath($candidate);
                if ($real === false || !$this->isWithinRoot($real)) {
                    throw new RuntimeException('Resolved path is outside the filesystem root.');
                }
                $cursor = $real;
                continue;
            }

            if (!$allowMissing) {
                throw new RuntimeException('Path does not exist: ' . $relative);
            }

            $cursor = $candidate;
        }

        if (!$this->isWithinRoot($cursor)) {
            throw new RuntimeException('Path is outside the filesystem root.');
        }

        return $cursor;
    }

    public function relativePath($path)
    {
        $absolute = $this->resolvePath($path, true);
        if ($absolute === $this->root) {
            return '';
        }
        $offset = $this->root === DIRECTORY_SEPARATOR ? 1 : strlen($this->root) + 1;
        return str_replace(DIRECTORY_SEPARATOR, '/', substr($absolute, $offset));
    }

    public function exists($path)
    {
        try {
            return file_exists($this->resolvePath($path, true));
        } catch (Throwable $exception) {
            return false;
        }
    }

    public function isFile($path)
    {
        try {
            return is_file($this->resolvePath($path, false));
        } catch (Throwable $exception) {
            return false;
        }
    }

    public function isDirectory($path)
    {
        try {
            return is_dir($this->resolvePath($path, false));
        } catch (Throwable $exception) {
            return false;
        }
    }

    public function metadata($path)
    {
        $absolute = $this->resolvePath($path, false);
        $stat = lstat($absolute);
        if ($stat === false) {
            throw new RuntimeException('Unable to read filesystem metadata.');
        }

        $isFile = is_file($absolute);
        $isDirectory = is_dir($absolute);
        $extension = $isFile ? strtolower(pathinfo($absolute, PATHINFO_EXTENSION)) : '';

        return [
            'name' => basename($absolute),
            'path' => $this->relativePath($absolute),
            'type' => $isDirectory ? 'directory' : ($isFile ? 'file' : 'other'),
            'size' => $isFile ? (int) $stat['size'] : 0,
            'mtime' => (int) $stat['mtime'],
            'ctime' => (int) $stat['ctime'],
            'atime' => (int) $stat['atime'],
            'permissions' => substr(sprintf('%o', $stat['mode']), -4),
            'extension' => $extension,
            'readable' => is_readable($absolute),
            'writable' => is_writable($absolute),
            'realpath' => $absolute,
        ];
    }

    public function listDirectory($path = '', $recursive = false, $includeHidden = true)
    {
        $absolute = $this->resolvePath($path, false);
        if (!is_dir($absolute)) {
            throw new RuntimeException('Path is not a directory.');
        }

        $entries = [];
        $iterator = new DirectoryIterator($absolute);
        foreach ($iterator as $item) {
            if ($item->isDot()) {
                continue;
            }

            $name = $item->getFilename();
            if (!$includeHidden && isset($name[0]) && $name[0] === '.') {
                continue;
            }

            $entryPath = str_replace(DIRECTORY_SEPARATOR, '/', substr($item->getPathname(), strlen($this->root) + 1));
            $isLink = $item->isLink();
            $isDirectory = !$isLink && $item->isDir();
            $isFile = !$isLink && $item->isFile();

            $entries[] = [
                'name' => $name,
                'path' => $entryPath,
                'type' => $isLink ? 'link' : ($isDirectory ? 'directory' : ($isFile ? 'file' : 'other')),
                'size' => $isFile ? $item->getSize() : 0,
                'mtime' => $item->getMTime(),
                'extension' => $isFile ? strtolower(pathinfo($name, PATHINFO_EXTENSION)) : '',
                'readable' => $isLink ? false : $item->isReadable(),
                'writable' => $isLink ? false : $item->isWritable(),
            ];

            if ($recursive && $isDirectory) {
                $entries = array_merge($entries, $this->listDirectory($entryPath, true, $includeHidden));
            }
        }

        usort($entries, function ($left, $right) {
            if ($left['type'] !== $right['type']) {
                return $left['type'] === 'directory' ? -1 : 1;
            }
            return strcasecmp($left['name'], $right['name']);
        });

        return $entries;
    }

    public function readFile($path, $maxBytes = null)
    {
        $absolute = $this->resolvePath($path, false);
        if (!is_file($absolute) || !is_readable($absolute)) {
            throw new RuntimeException('File is not readable.');
        }

        $limit = $maxBytes === null ? $this->maxReadBytes : max(1, (int) $maxBytes);
        $size = filesize($absolute);
        if ($size !== false && $size > $limit) {
            throw new RuntimeException('File exceeds the configured read limit.');
        }

        $contents = file_get_contents($absolute);
        if ($contents === false) {
            throw new RuntimeException('Unable to read file.');
        }
        return $contents;
    }

    public function writeFile($path, $contents, $overwrite = true, $createDirectories = false, $atomic = true)
    {
        if (!is_string($contents)) {
            throw new InvalidArgumentException('File contents must be a string.');
        }

        $absolute = $this->resolvePath($path, true);
        $directory = dirname($absolute);

        if (!is_dir($directory)) {
            if (!$createDirectories || !mkdir($directory, 0775, true)) {
                throw new RuntimeException('Parent directory does not exist.');
            }
            $absolute = $this->resolvePath($path, true);
        }

        if (is_dir($absolute)) {
            throw new RuntimeException('Cannot write a file over a directory.');
        }
        if (file_exists($absolute) && !$overwrite) {
            throw new RuntimeException('File already exists.');
        }

        $temporary = $atomic ? tempnam($directory, '.jx-') : $absolute;
        if ($temporary === false) {
            throw new RuntimeException('Unable to allocate a temporary file.');
        }

        $written = file_put_contents($temporary, $contents, LOCK_EX);
        if ($written === false || $written !== strlen($contents)) {
            if ($atomic && is_file($temporary)) {
                unlink($temporary);
            }
            throw new RuntimeException('Unable to write complete file contents.');
        }

        if ($atomic) {
            if (file_exists($absolute) && !is_writable($absolute)) {
                unlink($temporary);
                throw new RuntimeException('Target file is not writable.');
            }

            // Windows does not consistently allow rename() over an existing file.
            // Move the old file aside first and restore it if the replacement fails.
            if (file_exists($absolute)) {
                $backup = tempnam($directory, '.jx-backup-');
                if ($backup === false) {
                    unlink($temporary);
                    throw new RuntimeException('Unable to allocate a replacement backup.');
                }
                unlink($backup);

                if (!rename($absolute, $backup)) {
                    unlink($temporary);
                    throw new RuntimeException('Unable to prepare target file for replacement.');
                }

                if (!rename($temporary, $absolute)) {
                    rename($backup, $absolute);
                    if (is_file($temporary)) {
                        unlink($temporary);
                    }
                    throw new RuntimeException('Unable to replace target file.');
                }
                unlink($backup);
            } elseif (!rename($temporary, $absolute)) {
                unlink($temporary);
                throw new RuntimeException('Unable to write target file.');
            }
        }

        return $this->metadata($absolute);
    }

    public function appendFile($path, $contents, $create = false)
    {
        if (!is_string($contents)) {
            throw new InvalidArgumentException('File contents must be a string.');
        }

        $absolute = $this->resolvePath($path, true);
        if (!file_exists($absolute) && !$create) {
            throw new RuntimeException('File does not exist.');
        }
        if (is_dir($absolute)) {
            throw new RuntimeException('Cannot append to a directory.');
        }

        $written = file_put_contents($absolute, $contents, FILE_APPEND | LOCK_EX);
        if ($written === false || $written !== strlen($contents)) {
            throw new RuntimeException('Unable to append file contents.');
        }
        return $this->metadata($absolute);
    }

    public function createFile($path, $contents = '')
    {
        return $this->writeFile($path, $contents, false, false, false);
    }

    public function createDirectory($path, $recursive = true, $permissions = 0775)
    {
        $absolute = $this->resolvePath($path, true);
        if (file_exists($absolute)) {
            if (is_dir($absolute)) {
                return $this->metadata($absolute);
            }
            throw new RuntimeException('A non-directory already exists at this path.');
        }

        if (!mkdir($absolute, $permissions, $recursive)) {
            throw new RuntimeException('Unable to create directory.');
        }
        return $this->metadata($absolute);
    }

    public function copy($source, $destination, $overwrite = false, $recursive = false)
    {
        $from = $this->resolvePath($source, false);
        $to = $this->resolvePath($destination, true);

        if (is_dir($from)) {
            if (!$recursive) {
                throw new RuntimeException('Directory copy requires recursive mode.');
            }
            if (file_exists($to) && !is_dir($to)) {
                throw new RuntimeException('Destination is not a directory.');
            }
            if (!is_dir($to) && !mkdir($to, 0775, true)) {
                throw new RuntimeException('Unable to create destination directory.');
            }
            foreach ($this->listDirectory($source, false, true) as $entry) {
                if ($entry['type'] === 'link') {
                    throw new RuntimeException('Directory copy does not follow symbolic links.');
                }
                $childSource = $entry['path'];
                $destinationRelative = trim($this->relativePath($to), '/');
                $childDestination = $destinationRelative === '' ? $entry['name'] : $destinationRelative . '/' . $entry['name'];
                $this->copy($childSource, $childDestination, $overwrite, true);
            }
            return $this->metadata($to);
        }

        if (!is_file($from)) {
            throw new RuntimeException('Source is not a regular file.');
        }
        if (file_exists($to) && !$overwrite) {
            throw new RuntimeException('Destination already exists.');
        }
        if (!is_dir(dirname($to))) {
            throw new RuntimeException('Destination directory does not exist.');
        }
        if (!copy($from, $to)) {
            throw new RuntimeException('Unable to copy file.');
        }
        return $this->metadata($to);
    }

    public function move($source, $destination, $overwrite = false)
    {
        $from = $this->resolvePath($source, false);
        $to = $this->resolvePath($destination, true);

        if ($from === $this->root) {
            throw new RuntimeException('The filesystem root cannot be moved.');
        }
        if (file_exists($to) && !$overwrite) {
            throw new RuntimeException('Destination already exists.');
        }
        if (is_dir($from) && $this->isWithinRoot($to) && strpos($to . DIRECTORY_SEPARATOR, $from . DIRECTORY_SEPARATOR) === 0) {
            throw new RuntimeException('A directory cannot be moved into itself.');
        }
        if (!is_dir(dirname($to))) {
            throw new RuntimeException('Destination directory does not exist.');
        }
        if (file_exists($to) && $overwrite) {
            $this->delete($destination, true);
        }
        if (!rename($from, $to)) {
            throw new RuntimeException('Unable to move path.');
        }
        return $this->metadata($to);
    }

    public function rename($path, $newName)
    {
        if (!is_string($newName) || $newName === '' || $newName === '.' || $newName === '..' ||
            strpos($newName, '/') !== false || strpos($newName, '\\\\') !== false ||
            strpos($newName, "\0") !== false) {
            throw new InvalidArgumentException('Invalid new name.');
        }

        $from = $this->resolvePath($path, false);
        if ($from === $this->root) {
            throw new RuntimeException('The filesystem root cannot be renamed.');
        }

        $destination = dirname($from) . DIRECTORY_SEPARATOR . $newName;
        $this->resolvePath($this->relativePath($destination), true);
        if (file_exists($destination) || is_link($destination)) {
            throw new RuntimeException('A path with that name already exists.');
        }
        if (!rename($from, $destination)) {
            throw new RuntimeException('Unable to rename path.');
        }
        return $this->metadata($destination);
    }

    public function delete($path, $recursive = false)
    {
        $absolute = $this->resolvePath($path, false);
        if ($absolute === $this->root) {
            throw new RuntimeException('The filesystem root cannot be deleted.');
        }

        if (is_dir($absolute)) {
            if (!$recursive) {
                if (!rmdir($absolute)) {
                    throw new RuntimeException('Directory is not empty or cannot be removed.');
                }
            } else {
                $this->removeDirectoryContents($absolute);
                if (!rmdir($absolute)) {
                    throw new RuntimeException('Unable to remove directory.');
                }
            }
        } elseif (!unlink($absolute)) {
            throw new RuntimeException('Unable to delete file.');
        }

        return true;
    }

    private function removeDirectoryContents($directory)
    {
        $items = scandir($directory);
        if ($items === false) {
            throw new RuntimeException('Unable to read directory for deletion.');
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;
            if (is_link($path) || !is_dir($path)) {
                if (!unlink($path)) {
                    throw new RuntimeException('Unable to delete directory entry.');
                }
            } else {
                $this->removeDirectoryContents($path);
                if (!rmdir($path)) {
                    throw new RuntimeException('Unable to remove nested directory.');
                }
            }
        }
    }

    public function touch($path, $time = null, $create = true)
    {
        $absolute = $this->resolvePath($path, true);
        if (!file_exists($absolute) && !$create) {
            throw new RuntimeException('File does not exist.');
        }
        if (is_dir($absolute) || !touch($absolute, $time === null ? time() : (int) $time)) {
            throw new RuntimeException('Unable to touch file.');
        }
        return $this->metadata($absolute);
    }

    public function chmod($path, $permissions)
    {
        $permissions = (int) $permissions;
        if ($permissions < 0 || $permissions > 0777) {
            throw new InvalidArgumentException('Permissions must be between 0000 and 0777.');
        }

        $absolute = $this->resolvePath($path, false);
        if (!chmod($absolute, $permissions)) {
            throw new RuntimeException('Unable to change permissions.');
        }
        return $this->metadata($absolute);
    }

    public function size($path)
    {
        $absolute = $this->resolvePath($path, false);
        if (!is_file($absolute)) {
            throw new RuntimeException('Path is not a file.');
        }
        return filesize($absolute);
    }

    public function extension($path)
    {
        $absolute = $this->resolvePath($path, false);
        return strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
    }

    public function mimeType($path)
    {
        $absolute = $this->resolvePath($path, false);
        if (!is_file($absolute)) {
            throw new RuntimeException('Path is not a file.');
        }
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $absolute);
                finfo_close($finfo);
                if (is_string($mime)) {
                    return $mime;
                }
            }
        }
        return function_exists('mime_content_type') ? mime_content_type($absolute) : 'application/octet-stream';
    }

    public function hash($path, $algorithm = 'sha256')
    {
        $absolute = $this->resolvePath($path, false);
        if (!is_file($absolute)) {
            throw new RuntimeException('Path is not a file.');
        }
        $hash = hash_file($algorithm, $absolute);
        if ($hash === false) {
            throw new RuntimeException('Unable to hash file.');
        }
        return $hash;
    }

    public function find($directory, $pattern = '*', $recursive = true)
    {
        $matches = [];
        foreach ($this->listDirectory($directory, $recursive, true) as $entry) {
            if (($entry['type'] === 'file' || $entry['type'] === 'directory') &&
                fnmatch($pattern, $entry['name'])) {
                $matches[] = $entry;
            }
        }
        return $matches;
    }

    public function upload($file, $destination, $overwrite = false)
    {
        if (!is_array($file) || !isset($file['error'], $file['tmp_name']) ||
            (int) $file['error'] !== UPLOAD_ERR_OK ||
            !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Invalid uploaded file.');
        }

        $absolute = $this->resolvePath($destination, true);
        if (file_exists($absolute) && !$overwrite) {
            throw new RuntimeException('Destination already exists.');
        }
        if (!is_dir(dirname($absolute))) {
            throw new RuntimeException('Destination directory does not exist.');
        }
        if (!move_uploaded_file($file['tmp_name'], $absolute)) {
            throw new RuntimeException('Unable to move uploaded file.');
        }
        return $this->metadata($absolute);
    }

    public function streamFile($path, $downloadName = null)
    {
        $absolute = $this->resolvePath($path, false);
        if (!is_file($absolute) || !is_readable($absolute)) {
            throw new RuntimeException('File is not readable.');
        }

        if (headers_sent()) {
            throw new RuntimeException('Cannot stream file after headers have been sent.');
        }

        $name = $downloadName === null ? basename($absolute) : basename((string) $downloadName);
        header('Content-Type: ' . $this->mimeType($absolute));
        header('Content-Length: ' . filesize($absolute));
        header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', $name) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($absolute);
        return true;
    }

    public function diskSpace()
    {
        $free = disk_free_space($this->root);
        $total = disk_total_space($this->root);
        return [
            'free' => $free === false ? null : $free,
            'total' => $total === false ? null : $total,
            'used' => ($free === false || $total === false) ? null : $total - $free,
        ];
    }

    // Framework-friendly aliases for common filesystem terminology.
    public function fileExists($path)
    {
        return $this->isFile($path);
    }

    public function directoryExists($path)
    {
        return $this->isDirectory($path);
    }

    public function getContents($path, $maxBytes = null)
    {
        return $this->readFile($path, $maxBytes);
    }

    public function putContents($path, $contents, $overwrite = true, $createDirectories = false)
    {
        return $this->writeFile($path, $contents, $overwrite, $createDirectories);
    }

    public function makeDirectory($path, $recursive = true, $permissions = 0775)
    {
        return $this->createDirectory($path, $recursive, $permissions);
    }

    public function deleteDirectory($path, $recursive = false)
    {
        if (!$this->isDirectory($path)) {
            throw new RuntimeException('Path is not a directory.');
        }
        return $this->delete($path, $recursive);
    }

    public function remove($path, $recursive = false)
    {
        return $this->delete($path, $recursive);
    }

    public function getSize($path)
    {
        return $this->size($path);
    }

    public function getExtension($path)
    {
        return $this->extension($path);
    }

    public function getMimeType($path)
    {
        return $this->mimeType($path);
    }

    public function getHash($path, $algorithm = 'sha256')
    {
        return $this->hash($path, $algorithm);
    }

    public function getDiskSpace()
    {
        return $this->diskSpace();
    }

}
