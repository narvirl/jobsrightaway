<?php

namespace App\Services;

/**
 * Career guides: longer articles about finding, checking and landing a job. They share the help
 * articles' format and pages (see HelpCenter); each body lives in resources/views/help/articles.
 */
class CareerGuides
{
    /**
     * @return list<array{slug: string, question: string, title: string, description: string, answer: string, keyword: string, related: array<int, string>, published: string, updated: string, cta: array{label: string, route: string, params: array<string, mixed>}, faqs: array<int, array{question: string, answer: string}>}>
     */
    public function all(): array
    {
        return array_map(fn (array $guide) => [...$guide, 'published' => '2026-12-24', 'updated' => '2026-12-24'], [
            [
                'slug' => 'tech-resume-that-gets-interviews',
                'question' => 'How do I write a tech resume that gets interviews?',
                'title' => 'How to write a tech resume',
                'description' => 'A practical way to write a tech resume: what goes in the top third, how to turn duties into results, and a 15-minute edit for each application.',
                'answer' => 'Put the job title you want, your strongest skills and one measurable result in the top third of page one. Under each job, write three to five lines that say what you changed, not what you were responsible for. Then spend 15 minutes matching the wording to each posting before you apply.',
                'keyword' => 'tech resume tips',
                'related' => ['software engineer resume', 'resume for experienced professionals', 'ats friendly resume'],
                'cta' => ['label' => 'Find a posting to tailor it to', 'route' => 'jobs.index', 'params' => []],
                'faqs' => [
                    ['question' => 'How long should a tech resume be?', 'answer' => 'One page works for up to about five years of experience, and two pages is normal after that. Cut older roles to one or two lines before you shrink the font.'],
                    ['question' => 'Should I add a photo?', 'answer' => 'Not for most tech jobs in India, the UK or North America. Photos are still common on CVs in Germany and parts of the Gulf, but they are rarely required.'],
                    ['question' => 'Do I need a cover letter?', 'answer' => 'Send one when the form asks for it or when your resume leaves an obvious question, such as a career change, a gap or a relocation. Five or six sentences are enough.'],
                ],
            ],
            [
                'slug' => 'spot-fake-job-offers',
                'question' => 'How can I tell if a job offer is fake?',
                'title' => 'How to spot a fake job offer',
                'description' => 'The warning signs of a fake job offer, how to check a recruiter or company in ten minutes, and what to do if you have already paid or shared documents.',
                'answer' => 'Treat an offer as fake until you have checked it if it asks you for money, arrives without a real interview, or comes from a free email address. Look the job up on the company’s own careers page, and call the company on a number you found yourself. A genuine employer will not mind the check.',
                'keyword' => 'fake job offer',
                'related' => ['job scam signs', 'is this job offer real', 'fake offer letter check'],
                'cta' => ['label' => 'Browse jobs with links to the source', 'route' => 'jobs.index', 'params' => []],
                'faqs' => [
                    ['question' => 'Is it normal to pay a security deposit for a laptop?', 'answer' => 'No. Employers lend equipment and recover it when you leave. A request to pay a deposit before you start is one of the most common job scams.'],
                    ['question' => 'Does JobsRightAway check every listing?', 'answer' => 'We review jobs that employers post here directly before they go live. Listings collected from other sites are not checked one by one, so use the steps in this guide before you share documents.'],
                    ['question' => 'What can someone do with my ID documents?', 'answer' => 'They can try to open accounts or take loans in your name. Share identity documents only after a written offer, through the employer’s own system, and mark copies with the purpose and date.'],
                ],
            ],
            [
                'slug' => 'tech-interview-questions-by-role',
                'question' => 'What questions will I be asked in a tech interview?',
                'title' => 'Tech interview questions by role',
                'description' => 'Interview questions for software, data, DevOps, mobile, QA, security and management jobs, with what the interviewer wants to hear in each answer.',
                'answer' => 'Most tech interviews mix four things: a walk through something you built, a problem to solve live, questions about how you work with others, and your own questions. Prepare three detailed project stories and you can answer most of the first and third groups. The sections below list likely questions for each role.',
                'keyword' => 'tech interview questions',
                'related' => ['software engineer interview questions', 'devops interview questions', 'qa interview questions'],
                'cta' => ['label' => 'See open tech jobs', 'route' => 'jobs.index', 'params' => []],
                'faqs' => [
                    ['question' => 'What should I say when I do not know the answer?', 'answer' => 'Say so, then explain how you would find out and what you would check first. Interviewers usually give more credit for a clear approach than for a confident guess.'],
                    ['question' => 'How many project stories should I prepare?', 'answer' => 'Three is enough: one that went well, one that went wrong and one that needed other people to agree. Most behavioural questions fit one of them.'],
                    ['question' => 'What should I ask the interviewer?', 'answer' => 'Ask what the person in this role should have finished after six months, why the role is open, and how the team decides what to work on. The answers tell you more than a question about culture.'],
                ],
            ],
            [
                'slug' => 'negotiate-a-job-offer',
                'question' => 'How do I negotiate salary for a tech job?',
                'title' => 'How to negotiate a tech salary',
                'description' => 'How to negotiate a tech job offer: find a fair range, answer the current salary question, compare CTC with take-home pay, and reply to a low offer.',
                'answer' => 'Find the pay range before the first call, let the employer name a number first where you can, and negotiate only after you have a written offer. Ask for one specific figure with one reason behind it. If the salary cannot move, ask about joining bonus, notice period, remote days or an earlier review.',
                'keyword' => 'negotiate tech salary',
                'related' => ['salary negotiation email', 'ctc vs in hand salary', 'expected salary answer'],
                'cta' => ['label' => 'See jobs that publish pay', 'route' => 'jobs.index', 'params' => ['salary' => 1]],
                'faqs' => [
                    ['question' => 'Can an employer withdraw an offer because I negotiated?', 'answer' => 'It is rare when you ask once, politely and with a reason. The risk goes up if you reopen terms you already accepted, so settle everything before you say yes.'],
                    ['question' => 'Should I share my current salary?', 'answer' => 'You can answer with your expected range instead. If a form or recruiter insists, give the true figure, because employers in India often ask for payslips before joining.'],
                    ['question' => 'How much more should I ask for?', 'answer' => 'Base it on the market range for the role and city rather than a fixed percentage of your old pay. If the offer is already near the top of that range, negotiate the other terms.'],
                ],
            ],
            [
                'slug' => 'tech-jobs-in-uae-from-india',
                'question' => 'How do I get a tech job in the UAE from India?',
                'title' => 'How to get a UAE tech job from India',
                'description' => 'How Indian tech professionals get hired in Dubai and the rest of the UAE: applying from home, checking the offer letter and permit, and who pays the fees.',
                'answer' => 'Apply from India, interview by video, and travel only once you hold an entry permit for work. The offer should come as a letter from the UAE labour ministry (MoHRE) with a reference number you can check online. Your employer pays the recruitment costs, so never pay a company for a UAE visa.',
                'keyword' => 'tech jobs in uae from india',
                'related' => ['it jobs in dubai for indians', 'uae work visa cost', 'check uae offer letter'],
                'cta' => ['label' => 'See tech jobs in the UAE', 'route' => 'landing', 'params' => ['landing' => 'jobs-in-uae']],
                'faqs' => [
                    ['question' => 'Can I work in the UAE on a visit visa?', 'answer' => 'No. The UAE government says a visit or tourist permit does not allow you to work, and working on one can lead to fines. Interviewing during a visit is a different matter from starting work.'],
                    ['question' => 'Who pays for the UAE work visa?', 'answer' => 'The employer. The official UAE government portal says recruitment expenses are paid by the employer under the labour law.'],
                    ['question' => 'Do I pay income tax on a UAE salary?', 'answer' => 'The UAE does not tax individual salaries. India may still tax you depending on how many days you spend in each country, so check your residency status with a tax adviser before you move.'],
                ],
            ],
            [
                'slug' => 'tech-jobs-in-germany-for-foreigners',
                'question' => 'How can I get a tech job in Germany from abroad?',
                'title' => 'How to get a tech job in Germany',
                'description' => 'How to find a tech job in Germany from abroad: which roles hire in English, the EU Blue Card rules for IT, and what employers expect in a CV.',
                'answer' => 'Look for roles advertised in English, mostly in Berlin, Munich and Hamburg, and say in your CV that you need a visa and when you can start. With a job offer above the salary threshold you can apply for an EU Blue Card. IT specialists can qualify through experience without a degree.',
                'keyword' => 'tech jobs in germany for foreigners',
                'related' => ['english speaking jobs in germany', 'eu blue card it', 'software developer jobs berlin'],
                'cta' => ['label' => 'See tech jobs in Germany', 'route' => 'landing', 'params' => ['landing' => 'jobs-in-germany']],
                'faqs' => [
                    ['question' => 'Do I need to speak German?', 'answer' => 'Not for every tech job. International companies and many startups work in English. German widens your choice a lot, especially in smaller cities, and it shortens the path to permanent residence.'],
                    ['question' => 'Can I get a Blue Card without a degree?', 'answer' => 'Yes, in IT. You need at least three years of relevant, university-level IT experience within the past seven years, and a job offer that meets the salary threshold.'],
                    ['question' => 'How soon can I get permanent residence?', 'answer' => 'Blue Card holders can apply for a settlement permit after 27 months with basic German (A1), or after 21 months with level B1.'],
                ],
            ],
            [
                'slug' => 'job-search-after-a-layoff',
                'question' => 'What should I do first after being laid off?',
                'title' => 'What to do after a layoff',
                'description' => 'A four-week plan for tech professionals after a layoff: paperwork and money first, then a short target list, referrals and a weekly routine you can keep.',
                'answer' => 'Spend the first few days on paperwork and money: your final settlement, notice pay, health cover and a monthly budget. Then write one clear sentence about the role you want, list 30 companies that hire for it, and contact people you have worked with before you send cold applications.',
                'keyword' => 'what to do after a layoff',
                'related' => ['laid off job search plan', 'explain layoff in interview', 'jobs for experienced professionals'],
                'cta' => ['label' => 'Set up job alerts', 'route' => 'profile.step', 'params' => ['step' => 1]],
                'faqs' => [
                    ['question' => 'How do I explain a layoff in an interview?', 'answer' => 'In two sentences: the company cut a number of roles and yours was one of them, then what you want next. Do not criticise the employer, and do not apologise. Layoffs are common and interviewers know it.'],
                    ['question' => 'Should I take a lower salary to get back to work?', 'answer' => 'Decide your minimum from your budget before you interview, so you are not deciding under pressure. A lower offer can be fine when the role moves you where you want to go. Agree a review date in writing.'],
                    ['question' => 'Should I turn on the Open to Work badge?', 'answer' => 'If you are no longer employed there is little to lose, and it lets former colleagues know you are looking. The setting that only recruiters see is the better choice while you still have a job.'],
                ],
            ],
            [
                'slug' => 'first-tech-job-with-no-experience',
                'question' => 'How do I get my first tech job with no experience?',
                'title' => 'How to get your first tech job',
                'description' => 'How freshers can get a first tech job: pick one role, build two projects people can open, apply beyond campus drives and avoid pay-to-work offers.',
                'answer' => 'Pick one role, such as front-end developer, QA tester or data analyst, and build two small projects that anyone can open in a browser. Apply to internships and support or testing roles as well as developer jobs, and ask people directly for referrals. Never pay a company to give you a job.',
                'keyword' => 'first tech job no experience',
                'related' => ['jobs for freshers', 'tech internships', 'entry level developer jobs'],
                'cta' => ['label' => 'See tech internships', 'route' => 'landing', 'params' => ['landing' => 'internships']],
                'faqs' => [
                    ['question' => 'Do I need a computer science degree?', 'answer' => 'Some large employers filter on it, especially in campus hiring. Many smaller companies care more about work you can show. Without the degree, aim at those companies first and let your projects do the talking.'],
                    ['question' => 'Are certificates worth it?', 'answer' => 'One recognised certificate can help for cloud, testing or security roles. A long list of course certificates does little. A working project that uses the skill is stronger evidence.'],
                    ['question' => 'Should I accept an unpaid internship?', 'answer' => 'Be careful. If you do real work, ask to be paid, even a small stipend. Never accept one that asks you to pay a training or placement fee.'],
                ],
            ],
        ]);
    }
}
