<?php

declare(strict_types=1);

/**
 * Developer and publisher profile metadata for JamilX.
 */
final class Developer
{
    public function __construct(
        // Identity
        public string $fullName,
        public string $displayName,
        public string $roleTitle,
        public string $organization,

        // Location / Locale
        public string $location,
        public string $country,
        public string $stateOrRegion,
        public string $city,
        public string $timezone,

        // Contacts
        public string $email,
        public string $supportEmail,
        public string $website,
        public string $portfolioUrl,

        // Social / Profiles
        public string $githubUrl,
        public string $linkedinUrl,
        public string $twitterUrl,

        // Developer/Company Meta
        public string $vendorSlug,
        public string $brandName,
        public string $tagline,

        // Technical Meta
        public string $primaryStack,
        public array $skills,
        public array $tags,

        // Optional References
        public string $repositoryHubUrl,
        public string $docsHubUrl
    ) {}

    /**
     * Current professional identity and public Jamilsoft profile.
     */
    public static function fromDefaults(): self
    {
        return new self(
            // Identity
            fullName: 'Muhammad Jamil',
            displayName: 'Jamilsoft-bot',
            roleTitle: 'Founder & CEO | Software Developer',
            organization: 'Jamilsoft Technologies',

            // Location / Locale
            location: 'Bauchi, Nigeria',
            country: 'Nigeria',
            stateOrRegion: 'Bauchi State',
            city: 'Bauchi',
            timezone: 'Africa/Lagos',

            // Contacts
            email: 'myakububauchi@gmail.com',
            supportEmail: 'myakububauchi@gmail.com',
            website: 'https://jamilsoft.com.ng',
            portfolioUrl: 'https://jamilsoft.com.ng',

            // Social / Profiles
            githubUrl: 'https://github.com/jamilsoft-bot',
            linkedinUrl: '',
            twitterUrl: '',

            // Developer/Company Meta
            vendorSlug: 'jamilsoft-bot',
            brandName: 'Jamilsoft Technologies',
            tagline: 'Software consulting, maintenance, and development.',

            // Technical Meta
            primaryStack: 'PHP, JavaScript, MySQL, Modular Web Applications',
            skills: [
                'Software engineering and application development',
                'PHP and web application development',
                'Software product development',
                'Software consulting and maintenance',
                'Technical training',
                'Research and analysis',
            ],
            tags: [
                'founder',
                'ceo',
                'software-developer',
                'software-consultant',
                'php',
                'javascript',
                'web-development',
                'jamilsoft',
                'nigeria',
            ],

            // Optional References
            repositoryHubUrl: 'https://github.com/jamilsoft-bot',
            docsHubUrl: 'https://github.com/jamilsoft-bot/JamilX/tree/updates/docs'
        );
    }

    public function toArray(): array
    {
        return [
            'fullName' => $this->fullName,
            'displayName' => $this->displayName,
            'roleTitle' => $this->roleTitle,
            'organization' => $this->organization,

            'location' => $this->location,
            'country' => $this->country,
            'stateOrRegion' => $this->stateOrRegion,
            'city' => $this->city,
            'timezone' => $this->timezone,

            'email' => $this->email,
            'supportEmail' => $this->supportEmail,
            'website' => $this->website,
            'portfolioUrl' => $this->portfolioUrl,

            'githubUrl' => $this->githubUrl,
            'linkedinUrl' => $this->linkedinUrl,
            'twitterUrl' => $this->twitterUrl,

            'vendorSlug' => $this->vendorSlug,
            'brandName' => $this->brandName,
            'tagline' => $this->tagline,

            'primaryStack' => $this->primaryStack,
            'skills' => $this->skills,
            'tags' => $this->tags,

            'repositoryHubUrl' => $this->repositoryHubUrl,
            'docsHubUrl' => $this->docsHubUrl,
        ];
    }

    /**
     * Stable identity key for logs and configuration.
     */
    public function id(): string
    {
        $name = strtolower(trim(preg_replace('/\\s+/', '-', $this->fullName)));
        return "{$this->vendorSlug}:{$name}";
    }
}
