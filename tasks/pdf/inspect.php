<?php

/**
 * Inspect the expected JXPDF extension files.
 *
 * Run with:
 * $report = $TASK_ENGINE->run('JXPDF_InspectTask');
 *
 * This task performs a filesystem structure check only. It does not execute
 * PHP lint, generate a PDF, or validate output with an external PDF parser.
 */
class JXPDF_InspectTask extends JX_Task implements JX_TaskI
{
    protected function handle()
    {
        $input = $this->getInput();
        if ($input !== null && !is_array($input)) {
            throw new InvalidArgumentException('JXPDF inspection input must be an array or null.');
        }

        $root = dirname(__DIR__, 2);
        $extensionRoot = $root . DIRECTORY_SEPARATOR . 'scripts' .
            DIRECTORY_SEPARATOR . 'pdf';

        $expectedFiles = [
            'pdf.php',
            'src/JXPDF.php',
            'src/PDFWriter.php',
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
            'task' => 'JXPDF_InspectTask',
            'extension' => 'JXPDF',
            'status' => $complete ? 'structure_verified' : 'structure_incomplete',
            'extension_path' => 'scripts/pdf',
            'files' => $files,
            'missing_files' => $missing,
            'unreadable_files' => $unreadable,
            'verification' => [
                'filesystem_structure' => $complete ? 'passed' : 'failed',
                'php_syntax' => 'not_run',
                'pdf_generation' => 'not_run',
                'independent_pdf_validation' => 'not_run',
            ],
            'next_reference' => 'PDF_EXTENSION_IMPROVEMENT_PLAN.md',
            'note' => 'This task checks expected files only; it does not certify runtime or PDF correctness.',
        ];
    }
}
