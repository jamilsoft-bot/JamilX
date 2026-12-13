<?php

/**
 * Contract for Amelio provider adapters.
 *
 * Every provider integration must implement this interface and accept the
 * shared Amelio request shape:
 * - prompt: required string
 * - model: optional provider-specific model identifier
 * - system_prompt: optional system instruction
 *
 * Return the provider's raw response as a string. Response normalization is
 * intentionally left to a later Amelio capability layer.
 */
interface AmelioProviderAdapter
{
    /**
     * Return the unique provider key used by Amelio.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Send a generation request and return the raw provider response.
     *
     * @param array $request
     * @return string
     */
    public function generate(array $request): string;
}
