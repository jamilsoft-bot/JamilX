<?php

/**
 * Optional metadata contract required for model-driven tool selection.
 * Existing AmelioTool implementations remain valid for direct execution.
 */
interface AmelioDescribedTool
{
    public function getDescription(): string;
    public function getInputSchema(): array;
}
