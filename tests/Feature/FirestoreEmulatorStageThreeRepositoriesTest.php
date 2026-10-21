<?php

namespace Tests\Feature;

use App\Repositories\AcademicRecordRepository;
use App\Repositories\FirestoreAcademicRecordRepository;
use App\Repositories\FirestoreHistoryEventRepository;
use App\Repositories\FirestorePlagiarismCheckRepository;
use App\Repositories\FirestoreProgressTrendRepository;
use App\Repositories\FirestoreReportRepository;
use App\Repositories\HistoryEventRepository;
use App\Repositories\PlagiarismCheckRepository;
use App\Repositories\ProgressTrendRepository;
use App\Repositories\ReportRepository;
use Tests\Support\StageThreeRepositoriesContract;

class FirestoreEmulatorStageThreeRepositoriesTest extends FirestoreEmulatorRepositoryTestCase
{
    use StageThreeRepositoriesContract;

    protected function reports(): ReportRepository
    {
        return new FirestoreReportRepository($this->firestore, $this->ids);
    }

    protected function plagiarismChecks(): PlagiarismCheckRepository
    {
        return new FirestorePlagiarismCheckRepository($this->firestore, $this->ids);
    }

    protected function progressTrends(): ProgressTrendRepository
    {
        return new FirestoreProgressTrendRepository($this->firestore, $this->ids);
    }

    protected function historyEvents(): HistoryEventRepository
    {
        return new FirestoreHistoryEventRepository($this->firestore, $this->ids);
    }

    protected function academicRecords(): AcademicRecordRepository
    {
        return new FirestoreAcademicRecordRepository($this->firestore, $this->ids);
    }
}
