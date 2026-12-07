<?php

/**
 * Inspect the expected JXMailer extension files.
 *
 * Run with:
 * $report = $TASK_ENGINE->run('JXMailer_InspectTask');
 *
 * This task performs a filesystem structure check only. It does not connect
 * to SMTP/IMAP servers, send or retrieve mail, or validate MIME behavior.
 */
class JXMailer_InspectTask extends JX_Task implements JX_TaskI
{
    protected function handle()
    {
        $input = $this->getInput();
        if ($input !== null && !is_array($input)) {
            throw new InvalidArgumentException('JXMailer inspection input must be an array or null.');
        }

        $root = dirname(__DIR__, 2);
        $extensionRoot = $root . DIRECTORY_SEPARATOR . 'scripts' .
            DIRECTORY_SEPARATOR . 'jxmailer';

        $expectedFiles = [
            'jxmailer.php',
            'src/JXMailer.php',
            'src/JXMailAddress.php',
            'src/JXMailMessage.php',
            'src/JXMailerException.php',
            'src/JXMimeBuilder.php',
            'src/JXMimeParser.php',
            'src/JXSmtpTransport.php',
            'src/JXImapClient.php',
            'README.md',
        ];

        $files = [];
        $missing = [];
        $unreadable = [];

        foreach ($expectedFiles as $relativePath) {
            $absolutePath = $extensionRoot . DIRECTORY_SEPARATOR .
                str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

            if (!is_file($absolutePath)) {
                $missing[] = $relativePath;
                $files[] = [
                    'path' => $relativePath,
                    'exists' => false,
                    'readable' => false,
                    'size' => null,
                ];
                continue;
            }

            $readable = is_readable($absolutePath);
            if (!$readable) {
                $unreadable[] = $relativePath;
            }

            $size = $readable ? filesize($absolutePath) : false;
            $files[] = [
                'path' => $relativePath,
                'exists' => true,
                'readable' => $readable,
                'size' => $size === false ? null : $size,
            ];
        }

        $complete = count($missing) === 0 && count($unreadable) === 0;

        return [
            'task' => 'JXMailer_InspectTask',
            'extension' => 'JXMailer',
            'status' => $complete ? 'structure_verified' : 'structure_incomplete',
            'extension_path' => 'scripts/jxmailer',
            'files' => $files,
            'missing_files' => $missing,
            'unreadable_files' => $unreadable,
            'verification' => [
                'filesystem_structure' => $complete ? 'passed' : 'failed',
                'php_syntax' => 'not_run',
                'smtp_protocol' => 'not_run',
                'imap_protocol' => 'not_run',
                'mime_validation' => 'not_run',
                'controlled_delivery' => 'not_run',
            ],
            'next_reference' => 'JXMAILER_IMPROVEMENT_PLAN.md',
            'note' => 'This task checks expected files only; it does not certify SMTP, IMAP, MIME, or delivery behavior.',
        ];
    }
}
