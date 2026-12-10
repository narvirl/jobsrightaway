<?php

namespace App\Enums;

enum JobCategory: string
{
    case Engineering = 'engineering';
    case Data = 'data';
    case DevOps = 'devops';
    case Mobile = 'mobile';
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
            self::Engineering => 'Software Engineering',
            self::Data => 'Data & AI',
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
            self::Engineering => '⌨️',
            self::Data => '🧠',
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
            self::Security => ['security', 'cyber', 'pentest', 'soc analyst', 'infosec'],
            self::Qa => ['qa', 'quality assurance', 'sdet', 'test engineer', 'tester', 'automation test'],
            self::DevOps => ['devops', 'sre', 'site reliability', 'cloud', 'platform engineer', 'infrastructure', 'sysadmin', 'kubernetes'],
            self::Data => ['data', 'machine learning', 'ml', 'ai', 'research scientist', 'analytics', 'analyst', 'scientist', 'llm', 'bi developer'],
            self::Mobile => ['android', 'ios', 'flutter', 'react native', 'mobile', 'kotlin', 'swift'],
            self::Design => ['designer', 'ui/ux', 'ux', 'product design'],
            self::Product => ['product manager', 'product owner', 'program manager', 'project manager', 'scrum'],
            self::Marketing => ['marketing', 'seo', 'content', 'growth', 'brand', 'social media'],
            self::Sales => ['sales', 'account executive', 'business development', 'account manager', 'sdr', 'bdr'],
            self::Support => ['customer support', 'technical support', 'support engineer', 'support specialist', 'customer success', 'help desk', 'helpdesk', 'service desk'],
            self::Engineering => ['engineer', 'developer', 'programmer', 'architect', 'frontend', 'backend', 'full stack', 'fullstack', 'software'],
            self::Other => [],
        };
    }
}
