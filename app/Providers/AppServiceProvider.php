<?php

namespace App\Providers;

use App\Auth\FirestorePasswordBrokerManager;
use App\Auth\FirestoreResetTokenStore;
use App\Auth\FirestoreUserProvider;
use App\Auth\ResetTokenStore;
use App\Session\FirestoreSessionHandler;
use App\Session\FirestoreSessionRepository;
use App\Session\SessionRepository;
use Illuminate\Support\Facades\Session;
use App\Repositories\AcademicRecordRepository;
use App\Repositories\CourseClassRepository;
use App\Repositories\FirestoreAcademicRecordRepository;
use App\Repositories\FirestoreHistoryEventRepository;
use App\Repositories\FirestorePlagiarismCheckRepository;
use App\Repositories\FirestoreProgressTrendRepository;
use App\Repositories\FirestoreReportRepository;
use App\Repositories\HistoryEventRepository;
use App\Repositories\PlagiarismCheckRepository;
use App\Repositories\ProgressTrendRepository;
use App\Repositories\ReportRepository;
use App\Repositories\FirestoreCourseClassRepository;
use App\Repositories\FirestoreSubjectRepository;
use App\Repositories\FirestoreTaskChildRepository;
use App\Repositories\FirestoreUserRepository;
use App\Repositories\FirestoreWorkgroupRepository;
use App\Repositories\SubjectRepository;
use App\Repositories\UserRepository;
use App\Repositories\WorkgroupRepository;
use App\Support\DocumentPresenceVerifier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use App\Repositories\FirestoreTaskRepository;
use App\Repositories\TaskChildRepository;
use App\Repositories\TaskRepository;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TaskRepository::class, FirestoreTaskRepository::class);
        $this->app->bind(TaskChildRepository::class, FirestoreTaskChildRepository::class);
        $this->app->bind(UserRepository::class, FirestoreUserRepository::class);
        $this->app->bind(SubjectRepository::class, FirestoreSubjectRepository::class);
        $this->app->bind(WorkgroupRepository::class, FirestoreWorkgroupRepository::class);
        $this->app->bind(CourseClassRepository::class, FirestoreCourseClassRepository::class);
        $this->app->bind(ReportRepository::class, FirestoreReportRepository::class);
        $this->app->bind(PlagiarismCheckRepository::class, FirestorePlagiarismCheckRepository::class);
        $this->app->bind(ProgressTrendRepository::class, FirestoreProgressTrendRepository::class);
        $this->app->bind(HistoryEventRepository::class, FirestoreHistoryEventRepository::class);
        $this->app->bind(AcademicRecordRepository::class, FirestoreAcademicRecordRepository::class);
        $this->app->bind(SessionRepository::class, FirestoreSessionRepository::class);
        $this->app->bind(ResetTokenStore::class, FirestoreResetTokenStore::class);

        // REST transport: the gRPC credential callback crashes intermittently on Windows.
        $this->app->singleton(\Kreait\Firebase\Contract\Firestore::class, function ($app) {
            $credentials = config('firebase.projects.'.config('firebase.default').'.credentials');
            $factory = (new \Kreait\Firebase\Factory)->withFirestoreClientConfig(['transport' => 'rest']);
            if ($credentials) {
                $factory = $factory->withServiceAccount(
                    is_file($credentials) ? $credentials : base_path($credentials)
                );
            }

            return $factory->createFirestore();
        });

        // Adds the 'firestore' reset-token driver; other drivers behave as before.
        $this->app->extend('auth.password', fn ($manager, $app) => new FirestorePasswordBrokerManager($app));
    }

    public function boot(): void
    {
        // One password rule for every form that sets a password. Logging in never checks it.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // `php artisan serve` drops TEMP/TMP on Windows, so PHP cannot save uploads.
        ServeCommand::$passthroughVariables = array_values(array_unique(
            array_merge(ServeCommand::$passthroughVariables, ['TEMP', 'TMP'])
        ));

        Session::extend('firestore', fn ($app) => new FirestoreSessionHandler(
            $app->make(SessionRepository::class),
            (int) $app['config']['session.lifetime'],
            $app,
        ));

        Auth::provider('firestore', fn ($app, array $config) => new FirestoreUserProvider($app['hash']));

        // exists:/unique: rules on users, subjects, workgroups, course_classes and reports read Firestore.
        $this->app->afterResolving('validator', fn ($factory) => $factory->setPresenceVerifier(new DocumentPresenceVerifier($this->app['db'])));
    }
}
