<?php

namespace App\Http\Controllers;

use App\Enums\FakeScenario;
use App\Jobs\RefreshProfileJob;
use App\Models\Account;
use App\Models\Profile;
use App\Services\OnlyFans\FakeOnlyFans;
use Illuminate\Http\JsonResponse;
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
            'upstream' => config('services.onlyfans.base_url'),
        ]);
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
    public function refresh(string $username, JobRepository $jobs): array
    {
        $account = Account::firstOrCreate(['name' => 'Test']);
        $profile = Profile::firstOrCreate(['username' => $username], ['account_id' => $account->id]);

        // Bus::dispatch gives back the id of the job, so the page can follow it.
        $jobId = Bus::dispatch(new RefreshProfileJob($profile->id));

        return $this->job($jobId, $jobs);
    }

    /**
     * Tell where one job is in Horizon: pending, reserved, completed or failed.
     */
    public function job(string $id, JobRepository $jobs): array
    {
        $job = $jobs->getJobs([$id])->first();

        return ['job_id' => $id, 'status' => $job->status ?? 'unknown'];
    }

    /**
     * Show what is saved for one profile.
     */
    public function saved(string $username): JsonResponse
    {
        return response()->json(Profile::where('username', $username)->first());
    }
}
