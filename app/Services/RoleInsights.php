<?php

namespace App\Services;

use App\Enums\JobCategory;

/**
 * Editorial prep content shown on the "Before you apply" page, per job category.
 */
class RoleInsights
{
    /**
     * @return array{tips: list<string>, questions: list<string>}
     */
    public function for(JobCategory $category): array
    {
        return match ($category) {
            JobCategory::Engineering => [
                'tips' => [
                    'Link one project you are proud of and say what you personally built in it.',
                    'Quantify impact: latency cut, users served, release time saved.',
                    'Mirror the stack in the posting; list exact versions you have shipped with.',
                    'Prepare a 2-minute story about a production bug you fixed.',
                ],
                'questions' => [
                    'Walk us through the architecture of something you built end to end.',
                    'How do you decide when code is ready to merge?',
                    'Tell us about a time you disagreed with a technical decision.',
                ],
            ],
            JobCategory::Data => [
                'tips' => [
                    'Show a notebook or dashboard that answered a real business question.',
                    'Explain how you validated your data before trusting it.',
                    'Mention scale: rows, pipelines, models in production.',
                    'Be ready to discuss metric trade-offs, not just algorithms.',
                ],
                'questions' => [
                    'How would you detect and handle data drift?',
                    'Describe a model you shipped and how you measured success.',
                    'How do you explain a complex result to a non-technical stakeholder?',
                ],
            ],
            JobCategory::DevOps => [
                'tips' => [
                    'Describe an incident you handled and what you automated afterwards.',
                    'Highlight infrastructure-as-code you wrote and maintained.',
                    'Give uptime, cost or deployment-frequency numbers you improved.',
                    'Know your monitoring stack and alerting philosophy.',
                ],
                'questions' => [
                    'How would you design zero-downtime deployments?',
                    'Walk us through debugging a slow service in Kubernetes.',
                    'How do you manage secrets across environments?',
                ],
            ],
            JobCategory::Mobile => [
                'tips' => [
                    'Link apps in the store and note your role in each.',
                    'Mention crash-free rates, ratings or performance wins.',
                    'Be ready to talk about offline support and state management.',
                    'Show you understand platform review guidelines.',
                ],
                'questions' => [
                    'How do you structure state in a large mobile app?',
                    'How do you keep the app fast on low-end devices?',
                    'Describe your release and rollback process.',
                ],
            ],
            JobCategory::Security => [
                'tips' => [
                    'List certifications and hands-on labs or CTFs you have done.',
                    'Describe a vulnerability you found or a control you implemented.',
                    'Show you can balance security with developer velocity.',
                    'Know the common frameworks: OWASP, NIST, ISO 27001.',
                ],
                'questions' => [
                    'How would you respond to a suspected credential leak?',
                    'Explain threat modelling for a new feature.',
                    'What is your approach to security reviews for pull requests?',
                ],
            ],
            JobCategory::Qa => [
                'tips' => [
                    'Show an automation suite you built and how long it takes to run.',
                    'Explain how you choose what to automate vs test manually.',
                    'Mention bugs you caught before release and their impact.',
                    'Know CI integration and flaky-test strategies.',
                ],
                'questions' => [
                    'How do you write a test plan for a new feature?',
                    'How do you deal with flaky tests?',
                    'Describe a critical bug you found late and what you changed afterwards.',
                ],
            ],
            JobCategory::Design, JobCategory::Product => [
                'tips' => [
                    'Lead with outcomes: what changed for users and the business.',
                    'Bring one case study with research, iterations and the final result.',
                    'Show how you collaborate with engineers on trade-offs.',
                    'Be ready to critique a product you use every day.',
                ],
                'questions' => [
                    'How do you decide what not to build?',
                    'Walk us through a project from problem to launch.',
                    'Tell us about a time data changed your mind.',
                ],
            ],
            default => [
                'tips' => [
                    'Tailor your headline and summary to this exact role.',
                    'Use numbers to show results in your last two roles.',
                    'Research the company’s product and recent news.',
                    'Prepare two thoughtful questions for the interviewer.',
                ],
                'questions' => [
                    'Why this role, and why now?',
                    'Tell us about a goal you exceeded and how.',
                    'How do you prioritise when everything is urgent?',
                ],
            ],
        };
    }
}
