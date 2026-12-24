<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * The help articles: plain answers to the questions job seekers and employers ask before
 * they use the site. Each article's long-form body lives in resources/views/help/articles.
 */
class HelpCenter
{
    public const TOPIC_SITE = 'site';

    public const TOPIC_CAREER = 'career';

    /**
     * Every article: questions about the site first, then the career guides.
     *
     * @return array<string, array{slug: string, topic: string, question: string, title: string, description: string, answer: string, keyword: string, related: array<int, string>, published: string, updated: string, cta: array{label: string, route: string, params: array<string, mixed>}, faqs: array<int, array{question: string, answer: string}>}>
     */
    public function all(): array
    {
        $articles = [
            [
                'slug' => 'is-jobsrightaway-free',
                'question' => 'Is JobsRightAway free for job seekers?',
                'title' => 'Is JobsRightAway free for job seekers?',
                'description' => 'Yes. Searching, saving jobs, building a profile and job alerts are free on JobsRightAway. See what is free, how the site is funded and what to avoid.',
                'answer' => 'Yes. Searching jobs, saving them, building a profile and getting job alerts on JobsRightAway costs nothing, and there is no paid plan for job seekers. Employers post jobs for free too. The site is paid for by ads and clearly labelled sponsored listings, so you never pay to find or apply for a job.',
                'keyword' => 'free job search website',
                'related' => ['free job alerts', 'job site with no registration fee', 'is it safe to pay for a job', 'free job portal for freshers'],
                'published' => '2026-12-14',
                'updated' => '2026-12-14',
                'cta' => ['label' => 'Browse all jobs', 'route' => 'jobs.index', 'params' => []],
                'faqs' => [
                    ['question' => 'Will JobsRightAway ever ask me to pay to apply?', 'answer' => 'No. There is no fee to search, save or apply for any job listed here. If anyone asks you for money in the name of a job, such as a registration, training or security deposit fee, treat it as a warning sign and do not pay.'],
                    ['question' => 'Do I need an account to search jobs?', 'answer' => 'No. You can search and open every job without an account. A free account lets you save jobs, keep one profile for every application and manage your job alerts.'],
                    ['question' => 'How does JobsRightAway make money if it is free?', 'answer' => 'Through advertising and sponsored job listings from partner job networks. Sponsored listings are marked as sponsored, and they never change what you pay, which is nothing.'],
                ],
            ],
            [
                'slug' => 'how-to-apply-for-a-job',
                'question' => 'How do I apply for a job on JobsRightAway?',
                'title' => 'How to apply for a job on JobsRightAway',
                'description' => 'Open a job, press Apply and finish on the employer’s own page. Learn how applying works, what your saved profile does, and job board vs career page.',
                'answer' => 'Open the job, read the details, then press Apply. JobsRightAway does not take applications itself. It sends you to the employer’s own application page, or the job board where the role was first posted. If you saved a profile, you can check your details first so they are ready to copy into the employer’s form.',
                'keyword' => 'how to apply for a job online',
                'related' => ['apply on company career page', 'job board vs company website', 'one click apply jobs', 'how to apply for jobs in India'],
                'published' => '2026-12-14',
                'updated' => '2026-12-14',
                'cta' => ['label' => 'Find a job to apply for', 'route' => 'jobs.index', 'params' => []],
                'faqs' => [
                    ['question' => 'Does JobsRightAway send my CV to employers?', 'answer' => 'No. We never apply on your behalf and we do not forward your CV. You always finish the application on the employer’s or original job board’s page, so you can see exactly what you send.'],
                    ['question' => 'Why does a job say it is no longer available?', 'answer' => 'The employer has closed it, or it has disappeared from the place it was first posted. We remove closed roles so you do not waste time on them. Browse similar jobs from the same category instead.'],
                    ['question' => 'Can I save a job and apply later?', 'answer' => 'Yes. With a free account, press the heart on any job to save it. Your saved jobs are kept in your account on every device you sign in on.'],
                ],
            ],
            [
                'slug' => 'how-often-are-jobs-updated',
                'question' => 'How often are jobs updated on JobsRightAway?',
                'title' => 'How often are jobs updated?',
                'description' => 'Jobs on JobsRightAway are refreshed every day: new roles are added each morning and closed ones are removed. Learn how to see only the newest jobs.',
                'answer' => 'Every day. Each morning, India time, JobsRightAway checks its sources, which include company career pages, applicant tracking systems and public job boards. It adds new roles and retires ones that have closed. Jobs that stop appearing at their source are hidden soon after, so the list you search stays fresh.',
                'keyword' => 'latest job openings today',
                'related' => ['jobs posted today', 'new tech jobs this week', 'how fresh are job listings', 'fresh job openings'],
                'published' => '2026-12-14',
                'updated' => '2026-12-14',
                'cta' => ['label' => 'See jobs posted today', 'route' => 'jobs.index', 'params' => ['posted' => 1]],
                'faqs' => [
                    ['question' => 'How can I see only new jobs?', 'answer' => 'Use the Posted today link in the menu or footer, or the date filter on the jobs page. You can also sort results by newest first.'],
                    ['question' => 'Why has a job I saw yesterday gone?', 'answer' => 'Usually because the employer closed it or removed it from its own site. When a role stops appearing at its source we hide it, so you are not sent to an application that no longer exists.'],
                    ['question' => 'What time do new jobs appear?', 'answer' => 'New listings land once a day, in the morning India time. The refresh covers many sources and takes a while, so the exact time varies a little from day to day.'],
                ],
            ],
            [
                'slug' => 'find-remote-jobs-from-india',
                'question' => 'How do I find remote tech jobs I can do from India?',
                'title' => 'How to find remote tech jobs from India',
                'description' => 'Find remote tech jobs you can really do from India: filter by remote work mode and skills, read the location line, and set up free alerts for new roles.',
                'answer' => 'Open Remote Jobs on JobsRightAway, then read each listing’s location line. Many remote roles are open worldwide, but some only hire in certain countries or time zones. Add your skills as filters, such as Flutter or Python, and turn on job alerts so new matching remote roles reach your inbox.',
                'keyword' => 'remote jobs from India',
                'related' => ['work from home tech jobs India', 'remote software developer jobs India', 'international remote jobs for Indians', 'remote jobs worldwide'],
                'published' => '2026-12-14',
                'updated' => '2026-12-14',
                'cta' => ['label' => 'Browse remote jobs', 'route' => 'jobs.index', 'params' => ['mode' => ['remote']]],
                'faqs' => [
                    ['question' => 'Does remote mean I can work from anywhere?', 'answer' => 'Not always. Some remote jobs are open worldwide, while others need you to live in a certain country or work certain hours. The location shown on each job, and the employer’s own description, tell you which.'],
                    ['question' => 'Can I see jobs based in India only?', 'answer' => 'Yes. Use Jobs in India in the main menu. It shows roles located in India, and you can combine it with skills and job type filters.'],
                    ['question' => 'Are hybrid jobs listed too?', 'answer' => 'Yes. The work mode filter lets you choose remote, hybrid or on-site, alone or together.'],
                ],
            ],
            [
                'slug' => 'how-job-alerts-work',
                'question' => 'How do job alerts work on JobsRightAway?',
                'title' => 'How do job alerts work?',
                'description' => 'Set up free job alerts in three short steps: add your skills, pick the work you want, choose daily or weekly emails. Stop them any time with one click.',
                'answer' => 'Tell us your skills, experience and the kind of work you want, then choose daily or weekly emails. After each morning refresh, JobsRightAway matches new listings to your profile and emails you the best fits. Alerts are free, and every email has a link to stop them whenever you like.',
                'keyword' => 'job alerts by email',
                'related' => ['free job alerts India', 'daily job alerts', 'weekly job alert email', 'how to stop job alert emails'],
                'published' => '2026-12-14',
                'updated' => '2026-12-14',
                'cta' => ['label' => 'Set up job alerts', 'route' => 'profile.step', 'params' => ['step' => 1]],
                'faqs' => [
                    ['question' => 'When do alert emails arrive?', 'answer' => 'Daily alerts go out once a day, after the morning job refresh. Weekly alerts go out on Mondays.'],
                    ['question' => 'How do I change the skills in my alerts?', 'answer' => 'Sign in and open My profile. Change your skills, job type or work mode, and the next alert uses the new details.'],
                    ['question' => 'How do I stop job alerts?', 'answer' => 'Every alert email has an unsubscribe link at the bottom. One click stops the emails.'],
                ],
            ],
            [
                'slug' => 'post-a-job-for-free',
                'question' => 'How do I post a job on JobsRightAway for free?',
                'title' => 'How to post a job for free',
                'description' => 'Post a job on JobsRightAway for free: create an account, fill in the role and how to apply, and it usually goes live within a day after a quick review.',
                'answer' => 'Create a free account, open Post a job, and fill in the role, company, location, work mode and how candidates should apply. Our team checks each post before it goes live, which usually happens within a day. There are no fees, plans or paid upgrades for employers, and you can edit or close the post at any time.',
                'keyword' => 'post a job for free',
                'related' => ['free job posting sites India', 'hire developers for free', 'free job posting for employers', 'how to post a job online'],
                'published' => '2026-12-14',
                'updated' => '2026-12-14',
                'cta' => ['label' => 'Post a job for free', 'route' => 'employer.create', 'params' => []],
                'faqs' => [
                    ['question' => 'Why is my job still in review?', 'answer' => 'Every new post is checked by a person so candidates can trust what they apply to. Most posts go live within a day. You can see the status under My job posts.'],
                    ['question' => 'Can I edit a job after it goes live?', 'answer' => 'Yes. Open My job posts and choose Edit. Changes go live after a quick review.'],
                    ['question' => 'How do I close a job once it is filled?', 'answer' => 'Open My job posts and choose Close. The listing is removed from search straight away.'],
                ],
            ],
        ];

        return collect([
            ...array_map(fn (array $article) => [...$article, 'topic' => self::TOPIC_SITE], $articles),
            ...array_map(fn (array $guide) => [...$guide, 'topic' => self::TOPIC_CAREER], (new CareerGuides)->all()),
        ])->keyBy('slug')->all();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function byTopic(string $topic): array
    {
        return array_filter($this->all(), fn (array $article) => $article['topic'] === $topic);
    }

    /**
     * @return array{slug: string, topic: string, question: string, title: string, description: string, answer: string, keyword: string, related: array<int, string>, published: string, updated: string, cta: array{label: string, route: string, params: array<string, mixed>}, faqs: array<int, array{question: string, answer: string}>}|null
     */
    public function find(string $slug): ?array
    {
        return $this->all()[$slug] ?? null;
    }

    /**
     * The date the most recently updated article changed.
     */
    public function lastUpdated(): Carbon
    {
        return Carbon::parse(collect($this->all())->max('updated'));
    }
}
