<?php

namespace Tests\Feature;

use App\Jobs\RefreshProfileJob;
use App\Models\Account;
use App\Models\Profile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The four cases of the brief: the format bug, failed requests,
 * duplicate execution and an older response arriving last.
 */
class RefreshProfileTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    private Carbon $lastSuccess;

    /**
     * Every test starts from the last valid profile: 120,000 likes, revision 10, refreshed yesterday.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->lastSuccess = now()->subDay()->startOfSecond();

        $this->profile = Account::create(['name' => 'Test'])->profiles()->create([
            'username' => 'madison420ivy',
            'likes' => 120000,
            'revision' => 10,
            'data' => $this->fixture('old_format'),
            'last_success_at' => $this->lastSuccess,
        ]);
    }

    // The format bug.

    public function test_the_old_format_is_saved(): void
    {
        Http::fake(['*' => Http::response($this->fixture('old_format'))]);

        $this->refresh();

        $this->assertSame(120000, $this->profile->likes);
        $this->assertTrue($this->profile->last_success_at->isAfter($this->lastSuccess), 'A valid refresh was not counted as a success.');
    }

    public function test_the_new_format_is_saved(): void
    {
        Http::fake(['*' => Http::response($this->fixture('new_format'))]);

        $this->refresh();

        $this->assertSame(121000, $this->profile->likes);
        $this->assertSame(11, $this->profile->revision);
    }

    // Failed requests.

    public function test_a_rate_limit_keeps_the_last_valid_profile(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 429, 'message' => 'Too many requests']], 429)]);

        $this->refresh();

        $this->assertLastValidProfileIsKept();
    }

    public function test_a_server_error_keeps_the_last_valid_profile(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $this->refresh();

        $this->assertLastValidProfileIsKept();
    }

    // Duplicate execution.

    public function test_the_same_job_run_twice_creates_no_duplicate(): void
    {
        Http::fake(['*' => Http::response($this->fixture('old_format'))]);

        $this->refresh();
        $this->refresh();

        $this->assertSame(1, Profile::count());
        $this->assertSame(120000, $this->profile->likes);
        $this->assertSame(10, $this->profile->revision);
    }

    public function test_a_username_cannot_have_two_profiles(): void
    {
        $this->expectException(UniqueConstraintViolationException::class);

        $this->profile->account->profiles()->create(['username' => 'madison420ivy']);
    }

    // An older response arriving last.

    public function test_an_older_response_arriving_last_does_not_overwrite_a_newer_one(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['likes' => 121000, 'revision' => 11])
            ->push(['likes' => 120000, 'revision' => 10])]);

        $this->refresh();
        $this->refresh();

        $this->assertSame(121000, $this->profile->likes);
        $this->assertSame(11, $this->profile->revision);
    }

    /**
     * Run the refresh job now, then read the profile again from the database.
     */
    private function refresh(): void
    {
        RefreshProfileJob::dispatchSync($this->profile->id);

        $this->profile->refresh();
    }

    /**
     * A failed refresh must change no data, must not count as a success, and must be recorded.
     */
    private function assertLastValidProfileIsKept(): void
    {
        $this->assertSame(120000, $this->profile->likes);
        $this->assertSame($this->fixture('old_format'), $this->profile->data);
        $this->assertTrue($this->profile->last_success_at->equalTo($this->lastSuccess), 'A failed refresh was counted as a success.');
        $this->assertNotNull($this->profile->last_attempt_at, 'The attempt was not recorded.');
        $this->assertNotNull($this->profile->last_failed_at, 'The failure was not recorded.');
        $this->assertNotNull($this->profile->last_error, 'The reason of the failure was not recorded.');
    }

    /**
     * Read a saved response from tests/Fixtures/onlyfans.
     */
    private function fixture(string $name): array
    {
        return json_decode(file_get_contents(base_path("tests/Fixtures/onlyfans/{$name}.json")), true);
    }
}
