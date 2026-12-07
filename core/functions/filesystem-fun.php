<?php
/**
 * Procedural helpers for the JX_FileSystem service.
 *
 * The default filesystem instance is confined to /data/. Pass a custom root
 * to JX_fs() when a separate filesystem boundary is required.
 */

function JX_fs($root = null, $maxReadBytes = null)
{
    global $JX_FileSystem;
    static $default = null;

    if ($root !== null || $maxReadBytes !== null) {
        return new JX_FileSystem(
            $root,
            $maxReadBytes === null ? 104857600 : $maxReadBytes
        );
    }

    if ($default === null) {
        if (isset($JX_FileSystem) && $JX_FileSystem instanceof JX_FileSystem) {
            $default = $JX_FileSystem;
        } else {
            $default = new JX_FileSystem();
            $JX_FileSystem = $default;
        }
    }

    return $default;
}

function JX_fs_root()
{
    return JX_fs()->root();
}

function JX_fs_normalize($path)
{
    return JX_fs()->normalize($path);
}

function JX_fs_resolve($path, $allowMissing = true)
{
    return JX_fs()->resolvePath($path, $allowMissing);
}

function JX_fs_exists($path)
{
    return JX_fs()->exists($path);
}

function JX_fs_is_file($path)
{
    return JX_fs()->isFile($path);
}

function JX_fs_is_directory($path)
{
    return JX_fs()->isDirectory($path);
}

function JX_fs_metadata($path)
{
    return JX_fs()->metadata($path);
}

function JX_fs_list($path = '', $recursive = false, $includeHidden = true)
{
    return JX_fs()->listDirectory($path, $recursive, $includeHidden);
}

function JX_fs_read($path, $maxBytes = null)
{
    return JX_fs()->readFile($path, $maxBytes);
}

function JX_fs_write($path, $contents, $overwrite = true, $createDirectories = false, $atomic = true)
{
    return JX_fs()->writeFile($path, $contents, $overwrite, $createDirectories, $atomic);
}

function JX_fs_append($path, $contents, $create = false)
{
    return JX_fs()->appendFile($path, $contents, $create);
}

function JX_fs_create_file($path, $contents = '')
{
    return JX_fs()->createFile($path, $contents);
}

function JX_fs_create_directory($path, $recursive = true, $permissions = 0775)
{
    return JX_fs()->createDirectory($path, $recursive, $permissions);
}

function JX_fs_copy($source, $destination, $overwrite = false, $recursive = false)
{
    return JX_fs()->copy($source, $destination, $overwrite, $recursive);
}

function JX_fs_move($source, $destination, $overwrite = false)
{
    return JX_fs()->move($source, $destination, $overwrite);
}

function JX_fs_rename($path, $newName)
{
    return JX_fs()->rename($path, $newName);
}

function JX_fs_delete($path, $recursive = false)
{
    return JX_fs()->delete($path, $recursive);
}

function JX_fs_delete_directory($path, $recursive = false)
{
    return JX_fs()->deleteDirectory($path, $recursive);
}

function JX_fs_touch($path, $time = null, $create = true)
{
    return JX_fs()->touch($path, $time, $create);
}

function JX_fs_chmod($path, $permissions)
{
    return JX_fs()->chmod($path, $permissions);
}

function JX_fs_size($path)
{
    return JX_fs()->size($path);
}

function JX_fs_extension($path)
{
    return JX_fs()->extension($path);
}

function JX_fs_mime_type($path)
{
    return JX_fs()->mimeType($path);
}

function JX_fs_hash($path, $algorithm = 'sha256')
{
    return JX_fs()->hash($path, $algorithm);
}

function JX_fs_find($directory, $pattern = '*', $recursive = true)
{
    return JX_fs()->find($directory, $pattern, $recursive);
}

function JX_fs_upload($file, $destination, $overwrite = false)
{
    return JX_fs()->upload($file, $destination, $overwrite);
}

function JX_fs_stream($path, $downloadName = null)
{
    return JX_fs()->streamFile($path, $downloadName);
}

function JX_fs_disk_space()
{
    return JX_fs()->diskSpace();
}
