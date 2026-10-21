<?php

namespace Tests\Unit;

use App\Repositories\AcademicRecordRepository;
use App\Repositories\HistoryEventRepository;
use App\Repositories\PlagiarismCheckRepository;
use App\Repositories\ProgressTrendRepository;
use App\Repositories\ReportRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryAcademicRecordRepository;
use Tests\Support\InMemoryHistoryEventRepository;
use Tests\Support\InMemoryPlagiarismCheckRepository;
use Tests\Support\InMemoryProgressTrendRepository;
use Tests\Support\InMemoryReportRepository;
use Tests\Support\StageThreeRepositoriesContract;

class InMemoryStageThreeRepositoriesTest extends TestCase
{
    use StageThreeRepositoriesContract;

    private array $repositories = [];

    private function repo(string $class): object
    {
        return $this->repositories[$class] ??= new $class;
    }

    protected function reports(): ReportRepository
    {
        return $this->repo(InMemoryReportRepository::class);
    }

    protected function plagiarismChecks(): PlagiarismCheckRepository
    {
        return $this->repo(InMemoryPlagiarismCheckRepository::class);
    }

    protected function progressTrends(): ProgressTrendRepository
    {
        return $this->repo(InMemoryProgressTrendRepository::class);
    }

    protected function historyEvents(): HistoryEventRepository
    {
        return $this->repo(InMemoryHistoryEventRepository::class);
    }

    protected function academicRecords(): AcademicRecordRepository
    {
        return $this->repo(InMemoryAcademicRecordRepository::class);
    }
}
