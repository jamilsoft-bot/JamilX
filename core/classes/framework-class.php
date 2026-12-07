<?php
 
declare(strict_types=1);

/**
 * Public metadata for the JamilX PHP Framework.
 *
 * Describes the framework's current identity, architecture and project links.
 */
final class JamilX
{
    public function __construct(
        public string $platformName,
        public string $codeName,
        public string $description,
        public string $version,
        public string $license,
        public string $homepage,
        public string $repository,
        public string $documentationUrl,
        public string $issuesUrl,
        public string $supportEmail,
        public string $vendor,
        public string $country,
        public string $timezone,
        public array $tags
    ) {}

    public static function fromDefaults(): self
    {
        return new self(
            platformName: 'JamilX PHP Framework',
            codeName: 'JamilX',
            description: 'A lightweight, modular PHP application framework built around Services, class-based Actions, Containers, Prototypes, modular Apps and CLI tooling.',
            version: '1.1',
            license: 'MIT',
            homepage: 'https://jamilsoft.com.ng',
            repository: 'https://github.com/jamilsoft-bot/JamilX',
            documentationUrl: 'https://github.com/jamilsoft-bot/JamilX/tree/updates/docs',
            issuesUrl: 'https://github.com/jamilsoft-bot/JamilX/issues',
            supportEmail: 'myakububauchi@gmail.com',
            vendor: 'Jamilsoft Technologies',
            country: 'Nigeria',
            timezone: 'Africa/Lagos',
            tags: [
                'php',
                'framework',
                'modular',
                'web-application',
                'backend',
                'saas',
                'cli',
                'services',
                'actions',
                'containers',
                'prototypes',
            ]
        );
    }

    public function toArray(): array
    {
        return [
            'platformName' => $this->platformName,
            'codeName' => $this->codeName,
            'description' => $this->description,
            'version' => $this->version,
            'license' => $this->license,
            'homepage' => $this->homepage,
            'repository' => $this->repository,
            'documentationUrl' => $this->documentationUrl,
            'issuesUrl' => $this->issuesUrl,
            'supportEmail' => $this->supportEmail,
            'vendor' => $this->vendor,
            'country' => $this->country,
            'timezone' => $this->timezone,
            'tags' => $this->tags,
        ];
    }
}
