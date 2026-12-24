<?php

namespace Tests\Unit;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\WorkMode;
use App\Services\JobClassifier;
use PHPUnit\Framework\TestCase;

class JobClassifierTest extends TestCase
{
    private JobClassifier $classifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->classifier = new JobClassifier;
    }

    public function test_internal_and_international_are_not_internships(): void
    {
        $this->assertSame(JobType::FullTime, $this->classifier->jobType('Backend Engineer', '', 'Work on internal tools for international teams with contractors.'));
        $this->assertSame(JobType::Internship, $this->classifier->jobType('Software Engineering Intern', '', ''));
        $this->assertSame(JobType::Contract, $this->classifier->jobType('React Developer', 'Contract', ''));
    }

    public function test_specific_categories_win_over_generic_engineering(): void
    {
        $this->assertSame(JobCategory::Data, $this->classifier->category('Senior Data Engineer'));
        $this->assertSame(JobCategory::DevOps, $this->classifier->category('Site Reliability Engineer'));
        $this->assertSame(JobCategory::Engineering, $this->classifier->category('Backend Engineer'));
        $this->assertSame(JobCategory::Engineering, $this->classifier->category('Airflow Platform Developer, Thailand'));
    }

    public function test_work_mode_and_level(): void
    {
        $this->assertSame(WorkMode::Remote, $this->classifier->workMode('DBA SQL Server. Remoto', 'Spain', ''));
        $this->assertSame(WorkMode::Hybrid, $this->classifier->workMode('Engineer', 'Berlin (Hybrid)', ''));
        $this->assertSame(WorkMode::Onsite, $this->classifier->workMode('Engineer', 'Berlin', 'Join our office.'));
        $this->assertSame(ExperienceLevel::Senior, $this->classifier->experienceLevel('Sr. Developer', ''));
        $this->assertSame(ExperienceLevel::Entry, $this->classifier->experienceLevel('Junior Developer', ''));
    }

    public function test_skills_are_matched_on_word_boundaries(): void
    {
        $skills = $this->classifier->skills('Java Developer', '', 'Spring Boot, JavaScript nice to have. Golang a plus.');

        $this->assertContains('Java', $skills);
        $this->assertContains('JavaScript', $skills);
        $this->assertNotContains('Rust', $skills);
    }

    public function test_priority_roles_get_their_own_categories(): void
    {
        $this->assertSame(JobCategory::Mobile, $this->classifier->category('Senior Flutter Developer'));
        $this->assertSame(JobCategory::Mobile, $this->classifier->category('Flutter Tech Lead'));
        $this->assertSame(JobCategory::Ai, $this->classifier->category('Applied AI Engineer'));
        $this->assertSame(JobCategory::Ai, $this->classifier->category('Machine Learning Engineer'));
        $this->assertSame(JobCategory::Management, $this->classifier->category('Engineering Manager, Payments'));
        $this->assertSame(JobCategory::Management, $this->classifier->category('Project Manager'));
        $this->assertSame(JobCategory::Sales, $this->classifier->category('Account Manager'));
        $this->assertSame(JobCategory::Data, $this->classifier->category('Data Analyst'));
        $this->assertSame(JobCategory::Engineering, $this->classifier->category('Backend Engineer', 'ai, management'));
    }

    public function test_manual_and_automation_testing_roles_land_in_qa(): void
    {
        foreach (['Manual Tester', 'Senior QA Automation Engineer', 'SDET', 'Automation Test Engineer', 'Selenium Tester',
            'Performance Test Engineer', 'QA Lead', 'Test Analyst', 'Quality Assurance Analyst', 'Mobile QA Engineer',
            'Android App Tester', 'Software Testing Engineer'] as $title) {
            $this->assertSame(JobCategory::Qa, $this->classifier->category($title), $title);
        }

        $this->assertSame(JobCategory::Security, $this->classifier->category('Penetration Tester'));
        $this->assertSame(JobCategory::Mobile, $this->classifier->category('Android Developer'));
    }

    public function test_testing_tools_are_skills(): void
    {
        $skills = $this->classifier->skills('QA Engineer', '', 'Manual testing and test automation with Selenium, Appium, JMeter and Postman.');

        foreach (['Manual Testing', 'Test Automation', 'Selenium', 'Appium', 'JMeter', 'Postman'] as $skill) {
            $this->assertContains($skill, $skills);
        }
    }

    public function test_india_detection_and_rank_score(): void
    {
        $this->assertTrue($this->classifier->isIndia('Bengaluru, Karnataka'));
        $this->assertTrue($this->classifier->isIndia('Remote - India'));
        $this->assertFalse($this->classifier->isIndia('Indiana, USA'));
        $this->assertFalse($this->classifier->isIndia('Berlin'));

        $remotePriority = $this->classifier->rankScore(WorkMode::Remote, false, JobCategory::Mobile, ExperienceLevel::Senior);
        $indiaOther = $this->classifier->rankScore(WorkMode::Onsite, true, JobCategory::Engineering, ExperienceLevel::Mid);
        $onsitePriority = $this->classifier->rankScore(WorkMode::Onsite, false, JobCategory::Ai, ExperienceLevel::Lead);

        $this->assertSame(7, $remotePriority);
        $this->assertGreaterThan($onsitePriority, $indiaOther);
        $this->assertSame(0, $this->classifier->rankScore(WorkMode::Onsite, false, JobCategory::Engineering, ExperienceLevel::Mid));
    }

    public function test_jobs_outside_tech_are_not_filed_under_tech_categories(): void
    {
        $classifier = new JobClassifier;

        foreach (['Director, Beauty & Personal Care', 'Construction Project Manager', 'Payroll Manager', 'Retail Store Manager'] as $title) {
            $this->assertSame(JobCategory::Other, $classifier->category($title), $title);
        }

        foreach (['Healthcare Software Project Manager', 'IT Project Manager', 'Engineering Manager'] as $title) {
            $this->assertSame(JobCategory::Management, $classifier->category($title), $title);
        }

        $this->assertSame(JobCategory::Management, $classifier->category('Project Manager', 'android, mobile'));
        $this->assertSame(0, $classifier->rankScore(WorkMode::Remote, true, JobCategory::Other, ExperienceLevel::Senior));
    }
}
