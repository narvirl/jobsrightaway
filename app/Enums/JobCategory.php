<?php

namespace App\Enums;

enum JobCategory: string
{
    case Ai = 'ai';
    case Mobile = 'mobile';
    case Management = 'management';
    case Engineering = 'engineering';
    case Data = 'data';
    case DevOps = 'devops';
    case Design = 'design';
    case Product = 'product';
    case Qa = 'qa';
    case Security = 'security';
    case Marketing = 'marketing';
    case Sales = 'sales';
    case Support = 'support';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Ai => 'AI & Machine Learning',
            self::Management => 'Management & Leadership',
            self::Engineering => 'Software Engineering',
            self::Data => 'Data & Analytics',
            self::DevOps => 'DevOps & Cloud',
            self::Mobile => 'Mobile',
            self::Design => 'Design',
            self::Product => 'Product',
            self::Qa => 'QA & Testing',
            self::Security => 'Security',
            self::Marketing => 'Marketing',
            self::Sales => 'Sales',
            self::Support => 'Customer Support',
            self::Other => 'Other',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Ai => '🤖',
            self::Management => '🧑‍💼',
            self::Engineering => '⌨️',
            self::Data => '📊',
            self::DevOps => '☁️',
            self::Mobile => '📱',
            self::Design => '🎨',
            self::Product => '🧭',
            self::Qa => '🧪',
            self::Security => '🛡️',
            self::Marketing => '📣',
            self::Sales => '🤝',
            self::Support => '💬',
            self::Other => '✨',
        };
    }

    /**
     * Title keywords that place a job in this category (see JobClassifier for the order they are checked in).
     *
     * @return list<string>
     */
    public function keywords(): array
    {
        return match ($this) {
            self::Security => ['security', 'cyber', 'pentest', 'penetration', 'soc analyst', 'infosec'],
            self::Qa => ['qa', 'qe', 'quality assurance', 'quality analyst', 'quality engineer', 'sdet', 'test engineer', 'test analyst', 'test lead', 'test manager', 'test architect', 'tester', 'testers', 'testing', 'automation test', 'test automation', 'selenium', 'appium'],
            self::DevOps => ['devops', 'sre', 'site reliability', 'cloud', 'platform engineer', 'infrastructure', 'sysadmin', 'kubernetes'],
            self::Ai => ['ai', 'a.i.', 'artificial intelligence', 'machine learning', 'ml', 'mlops', 'llm', 'llms', 'genai', 'gen ai', 'generative ai', 'deep learning', 'nlp', 'computer vision', 'research scientist', 'prompt engineer'],
            self::Data => ['data', 'analytics', 'analyst', 'scientist', 'bi developer'],
            self::Mobile => ['android', 'ios', 'flutter', 'react native', 'mobile', 'kotlin', 'swift'],
            self::Design => ['designer', 'ui/ux', 'ux', 'product design'],
            self::Management => ['manager', 'head of', 'director', 'vp', 'vice president', 'chief', 'cto', 'cio', 'team lead', 'tech lead', 'technical lead', 'engineering lead', 'delivery lead'],
            self::Product => ['product owner', 'scrum', 'business analyst'],
            self::Marketing => ['marketing', 'seo', 'content', 'growth', 'brand', 'social media'],
            self::Sales => ['sales', 'account executive', 'business development', 'account manager', 'sdr', 'bdr'],
            self::Support => ['customer support', 'technical support', 'support engineer', 'support specialist', 'customer success', 'help desk', 'helpdesk', 'service desk'],
            self::Engineering => ['engineer', 'developer', 'programmer', 'architect', 'frontend', 'backend', 'full stack', 'fullstack', 'software'],
            self::Other => [],
        };
    }

    /**
     * Roles the site promotes first: experienced people moving into Flutter, mobile, AI and management jobs.
     *
     * @return list<self>
     */
    public static function priorities(): array
    {
        return [self::Mobile, self::Ai, self::Management];
    }

    public function isPriority(): bool
    {
        return in_array($this, self::priorities(), true);
    }
}
