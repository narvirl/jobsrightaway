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
}
