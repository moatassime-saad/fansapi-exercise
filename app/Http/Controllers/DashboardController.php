<?php

namespace App\Http\Controllers;

use App\Enums\FakeScenario;
use App\Enums\HandlerMode;
use App\Jobs\RefreshProfileJob;
use App\Models\Account;
use App\Models\Profile;
use App\Models\RefreshAttempt;
use App\Services\OnlyFans\FakeOnlyFans;
use App\Services\Workload;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\View\View;
use Laravel\Horizon\Contracts\JobRepository;

class DashboardController extends Controller
{
    /**
     * The test page.
     */
    public function index(): View
    {
        return view('dashboard', [
            'scenarios' => FakeScenario::cases(),
            'handlers' => HandlerMode::cases(),
            'handler' => HandlerMode::current(),
            'workload' => Workload::class,
            'upstream' => config('services.onlyfans.base_url'),
        ]);
    }

    /**
     * Choose which handler the jobs use: the fixed one, or the broken one.
     */
    public function handler(HandlerMode $handler): array
    {
        $handler->activate();

        return ['handler' => HandlerMode::current()];
    }

    /**
     * Tell what the fake OnlyFans answers now for one username.
     */
    public function scenario(string $username, FakeOnlyFans $fake): array
    {
        return ['username' => $username, 'scenario' => $fake->scenario($username)];
    }

    /**
     * Choose what the fake OnlyFans answers for one username.
     */
    public function setScenario(string $username, FakeScenario $scenario, FakeOnlyFans $fake): array
    {
        $fake->setScenario($username, $scenario);

        return $this->scenario($username, $fake);
    }

    /**
     * Queue a background refresh for one profile.
     */
    public function refresh(string $username, JobRepository $jobs): array|JsonResponse
    {
        $account = Account::firstOrCreate(['name' => 'Test']);
        $profile = Profile::firstOrCreate(['username' => $username], ['account_id' => $account->id]);

        // Work that is already pending is not queued a second time.
        if (! $profile->claim()) {
            return response()->json(['status' => 'A refresh job is already pending for this profile.'], 409);
        }

        // Bus::dispatch gives back the id of the job, so the page can follow it.
        $jobId = Bus::dispatch(new RefreshProfileJob($profile->id));

        return $this->job($jobId, $jobs);
    }

    /**
     * Tell where one job is in Horizon (pending, reserved, completed or failed),
     * and list every request it made to the upstream.
     */
    public function job(string $id, JobRepository $jobs): array
    {
        $job = $jobs->getJobs([$id])->first();

        return [
            'job_id' => $id,
            'status' => $job->status ?? 'unknown',
            'requests' => RefreshAttempt::where('job_id', $id)->get(['attempt', 'outcome', 'http_status', 'error', 'created_at']),
        ];
    }

    /**
     * Show what is saved for one profile.
     */
    public function saved(string $username): JsonResponse
    {
        return response()->json(Profile::where('username', $username)->first());
    }

    /**
     * Start the two-account workload, and give its first report.
     */
    public function runWorkload(Workload $workload): array|JsonResponse
    {
        // Never send this burst to the real site.
        if (! str_contains(config('services.onlyfans.base_url'), 'fake-onlyfans')) {
            return response()->json(['status' => 'The workload only runs against the fake OnlyFans. Set ONLYFANS_BASE_URL to the fake.'], 409);
        }

        $workload->run();

        return $workload->report();
    }

    /**
     * The numbers of the workload, as they are now.
     */
    public function workload(Workload $workload): array
    {
        return $workload->report();
    }

    /**
     * Forget everything saved for one profile, as if it was never refreshed.
     */
    public function reset(string $username): JsonResponse
    {
        Profile::where('username', $username)->update([
            'name' => null,
            'likes' => null,
            'revision' => null,
            'data' => null,
            'last_attempt_at' => null,
            'last_success_at' => null,
            'last_failed_at' => null,
            'last_error' => null,
            'next_refresh_at' => null,
            'locked_at' => null,
        ]);

        return $this->saved($username);
    }

    /**
     * Move the next refresh of one profile to now, as if its 24 or 72 hours had passed.
     */
    public function makeDue(string $username): JsonResponse
    {
        Profile::where('username', $username)->update(['next_refresh_at' => now()]);

        return $this->saved($username);
    }

    /**
     * Run the scheduler command once, as "php artisan schedule:work" does every minute.
     */
    public function runScheduler(): array
    {
        Artisan::call('profiles:queue-due');

        return [
            'scheduler' => trim(Artisan::output()),
            'profiles_due_now' => Profile::due()->count(),
            'profiles_with_a_pending_job' => Profile::whereNotNull('locked_at')->count(),
        ];
    }
}
