<?php

namespace App\Services;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\WorkMode;
use Illuminate\Support\Str;

/**
 * Derives the website's filter facets (type, mode, level, category, skills) from raw scraped text.
 */
class JobClassifier
{
    /**
     * Skill display name => regex fragment matched with word boundaries.
     *
     * @var array<string, string>
     */
    public const SKILLS = [
        'PHP' => 'php', 'Laravel' => 'laravel', 'Symfony' => 'symfony', 'WordPress' => 'wordpress',
        'JavaScript' => 'javascript|\bjs\b', 'TypeScript' => 'typescript', 'React' => 'react(?:\.?js)?(?! native)',
        'Next.js' => 'next\.?js', 'Vue.js' => 'vue(?:\.?js)?', 'Nuxt' => 'nuxt', 'Angular' => 'angular', 'Svelte' => 'svelte',
        'Node.js' => 'node(?:\.?js)?', 'Express' => 'express\.?js', 'NestJS' => 'nest\.?js', 'HTML/CSS' => 'html5?|css3?',
        'Tailwind CSS' => 'tailwind', 'Python' => 'python', 'Django' => 'django', 'Flask' => 'flask', 'FastAPI' => 'fastapi',
        'Java' => 'java(?!script)', 'Spring' => 'spring(?: ?boot)?', 'Kotlin' => 'kotlin', 'Scala' => 'scala',
        'Go' => 'golang|\bgo\b(?= developer| engineer|lang)', 'Rust' => 'rust', 'C++' => 'c\+\+', 'C#' => 'c#', '.NET' => '\.net|dotnet|asp\.net',
        'Ruby' => 'ruby', 'Rails' => 'rails', 'Elixir' => 'elixir', 'Swift' => 'swift', 'iOS' => 'ios', 'Android' => 'android',
        'Flutter' => 'flutter', 'Dart' => 'dart', 'React Native' => 'react native',
        'SQL' => 'sql', 'PostgreSQL' => 'postgres(?:ql)?', 'MySQL' => 'mysql', 'MongoDB' => 'mongo(?:db)?', 'Redis' => 'redis',
        'Elasticsearch' => 'elasticsearch', 'Kafka' => 'kafka', 'Spark' => 'spark', 'Snowflake' => 'snowflake', 'dbt' => 'dbt',
        'Airflow' => 'airflow', 'GraphQL' => 'graphql', 'REST APIs' => 'rest(?:ful)? api',
        'AWS' => 'aws|amazon web services', 'GCP' => 'gcp|google cloud', 'Azure' => 'azure', 'Docker' => 'docker',
        'Kubernetes' => 'kubernetes|k8s', 'Terraform' => 'terraform', 'Ansible' => 'ansible', 'Linux' => 'linux', 'CI/CD' => 'ci\/cd|ci cd',
        'Git' => 'git(?!hub)', 'Machine Learning' => 'machine learning|\bml\b', 'Deep Learning' => 'deep learning',
        'LLMs' => 'llms?|large language model', 'PyTorch' => 'pytorch', 'TensorFlow' => 'tensorflow', 'NLP' => 'nlp',
        'Computer Vision' => 'computer vision', 'Data Analysis' => 'data analysis|data analytics', 'Power BI' => 'power ?bi',
        'Tableau' => 'tableau', 'Excel' => 'excel', 'Figma' => 'figma', 'UI/UX' => 'ui\/ux|ux design|user experience',
        'Selenium' => 'selenium', 'Cypress' => 'cypress', 'Playwright' => 'playwright', 'Jest' => 'jest',
        'Appium' => 'appium', 'JMeter' => 'jmeter', 'Postman' => 'postman', 'TestNG' => 'testng', 'Cucumber' => 'cucumber',
        'Manual Testing' => 'manual test(?:ing|er)', 'Test Automation' => 'test automation|automation test(?:ing|er)?',
        'API Testing' => 'api testing',
        'Salesforce' => 'salesforce', 'SAP' => 'sap', 'Blockchain' => 'blockchain|web3|solidity',
        'SEO' => 'seo', 'Agile' => 'agile|scrum', 'Microservices' => 'microservices',
    ];

    /**
     * Specific categories first so "Data Engineer" lands in Data, not generic Engineering, and
     * "Flutter Tech Lead" lands in Mobile. Security comes before QA so "Penetration Tester" stays in
     * Security, and QA before Mobile so "Mobile QA Engineer" lands in QA. Sales, marketing and support
     * titles are matched before Management so "Account Manager" stays in Sales.
     *
     * @var list<JobCategory>
     */
    private const CATEGORY_PRIORITY = [
        JobCategory::Ai, JobCategory::Security, JobCategory::Qa, JobCategory::Mobile, JobCategory::DevOps,
        JobCategory::Data, JobCategory::Design, JobCategory::Marketing, JobCategory::Sales, JobCategory::Support,
        JobCategory::Management, JobCategory::Product, JobCategory::Engineering,
    ];

    /**
     * Location words that mark a job as based in India.
     *
     * @var list<string>
     */
    private const INDIA_PLACES = [
        'india', 'bengaluru', 'bangalore', 'mumbai', 'pune', 'hyderabad', 'chennai', 'delhi', 'new delhi', 'ncr',
        'gurgaon', 'gurugram', 'noida', 'kolkata', 'ahmedabad', 'kochi', 'cochin', 'jaipur', 'chandigarh', 'indore',
        'coimbatore', 'thiruvananthapuram', 'trivandrum', 'mohali', 'nagpur', 'vadodara', 'surat', 'bhubaneswar',
        'lucknow', 'mysuru', 'mysore', 'visakhapatnam', 'goa',
    ];

    public function isIndia(string $location): bool
    {
        return (bool) preg_match('/(?<![a-z])('.implode('|', array_map(fn (string $place) => preg_quote($place, '/'), self::INDIA_PLACES)).')(?![a-z])/', Str::lower($location));
    }

    /**
     * Ordering weight for the "Recommended" sort: remote or India-based first, then the
     * priority roles (mobile/Flutter, AI, management), then senior and lead positions.
     */
    public function rankScore(WorkMode $workMode, bool $isIndia, JobCategory $category, ExperienceLevel $level): int
    {
        return ($workMode === WorkMode::Remote || $isIndia ? 4 : 0)
            + ($category->isPriority() ? 2 : 0)
            + (in_array($level, [ExperienceLevel::Senior, ExperienceLevel::Lead], true) ? 1 : 0);
    }

    public function workMode(string $title, string $location, string $description): WorkMode
    {
        $where = Str::lower($title.' '.$location);

        if (Str::contains($where, 'hybrid')) {
            return WorkMode::Hybrid;
        }

        if (Str::contains($where, ['remote', 'remoto', 'anywhere', 'work from home', 'wfh', 'worldwide', 'distributed', 'telework'])) {
            return WorkMode::Remote;
        }

        $text = Str::lower(Str::limit($description, 1500, ''));

        if (preg_match('/\bhybrid\b/', $text)) {
            return WorkMode::Hybrid;
        }

        if (preg_match('/\b(fully remote|100% remote|remote[- ]first|remote position|work from anywhere)\b/', $text) || trim($location) === '') {
            return WorkMode::Remote;
        }

        return WorkMode::Onsite;
    }

    public function jobType(string $title, string $hint, string $description): JobType
    {
        $primary = Str::lower($title.' '.$hint);

        $fromTitle = match (true) {
            (bool) preg_match('/\b(intern|interns|internship|trainee|apprentice|apprenticeship|werkstudent)\b/', $primary) => JobType::Internship,
            (bool) preg_match('/\b(contract|contractor|freelance|freelancer|temporary|temp|fixed[- ]term|c2c)\b/', $primary) => JobType::Contract,
            (bool) preg_match('/\b(part[- ]?time)\b/', $primary) => JobType::PartTime,
            default => null,
        };

        if ($fromTitle !== null) {
            return $fromTitle;
        }

        // The description is full of boilerplate ("contractors", "internal"), so only trust explicit phrases.
        $text = Str::lower(Str::limit($description, 2000, ''));

        return match (true) {
            (bool) preg_match('/\b(this is an? |employment type:? ?)(internship|paid internship)\b/', $text) => JobType::Internship,
            (bool) preg_match('/\b(this is an? |employment type:? ?)(contract|freelance|temporary)( role| position| opportunity)?\b/', $text) => JobType::Contract,
            (bool) preg_match('/\b(this is an? |employment type:? ?)part[- ]time\b/', $text) => JobType::PartTime,
            default => JobType::FullTime,
        };
    }

    public function experienceLevel(string $title, string $experience): ExperienceLevel
    {
        $title = Str::lower($title);

        if (preg_match('/\b(head of|director|vp|vice president|manager|principal|staff|lead|chief|cto)\b/', $title)) {
            return ExperienceLevel::Lead;
        }
        if (preg_match('/\b(senior|sr\.?|iii|iv)\b/', $title)) {
            return ExperienceLevel::Senior;
        }
        if (preg_match('/\b(junior|jr\.?|entry|graduate|grad|intern|trainee|associate|fresher|new grad)\b/', $title)) {
            return ExperienceLevel::Entry;
        }
        if (preg_match('/(\d+)\s*(?:-|to)?\s*\d*\s*\+?\s*y/i', $experience, $match)) {
            return match (true) {
                (int) $match[1] <= 1 => ExperienceLevel::Entry,
                (int) $match[1] >= 6 => ExperienceLevel::Senior,
                default => ExperienceLevel::Mid,
            };
        }

        return ExperienceLevel::Mid;
    }

    public function category(string $title, string $tags = ''): JobCategory
    {
        $titleOnly = Str::lower($title);
        $withTags = Str::lower($title.' '.$tags);

        foreach (self::CATEGORY_PRIORITY as $category) {
            // Feeds tag many unrelated jobs "ai" or "management", so these two trust the title alone.
            $haystack = in_array($category, [JobCategory::Ai, JobCategory::Management], true) ? $titleOnly : $withTags;

            foreach ($category->keywords() as $keyword) {
                if (preg_match('/(?<![a-z])'.preg_quote($keyword, '/').'(?![a-z])/', $haystack)) {
                    return $category;
                }
            }
        }

        return JobCategory::Other;
    }

    /**
     * Find known skills, weighting the title and tags above the description.
     *
     * @return list<string>
     */
    public function skills(string $title, string $tags, string $description, int $limit = 10): array
    {
        $scores = [];
        $sources = [[$title, 5], [$tags, 3], [Str::limit($description, 4000, ''), 1]];

        foreach (self::SKILLS as $name => $pattern) {
            foreach ($sources as [$text, $weight]) {
                if ($text !== '' && preg_match('/(?<![\w.#+])(?:'.$pattern.')(?![\w#+])/i', $text)) {
                    $scores[$name] = ($scores[$name] ?? 0) + $weight;
                }
            }
        }

        arsort($scores);

        return array_slice(array_keys($scores), 0, $limit);
    }
}
