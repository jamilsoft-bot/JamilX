<?php

/**
 * Optional native tool-calling capability for provider adapters.
 */
interface AmelioToolCallingProviderAdapter extends AmelioProviderAdapter
{
    /**
     * @param array $request Provider-specific conversation payload and model.
     * @param array $tools Normalized tool definitions.
     * @return array Normalized content, tool_calls and optional provider data.
     */
    public function generateWithTools(array $request, array $tools): array;
}
