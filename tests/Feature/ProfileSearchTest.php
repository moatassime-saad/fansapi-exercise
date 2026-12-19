<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_scout_finds_a_profile_by_its_username_or_its_name(): void
    {
        $account = Account::create(['name' => 'Test']);
        $account->profiles()->create(['username' => 'madison420ivy', 'name' => 'Madison Ivy']);
        $account->profiles()->create(['username' => 'someone-else', 'name' => 'Someone Else']);

        $this->assertSame(['madison420ivy'], Profile::search('madison420')->get()->pluck('username')->all());
        $this->assertSame(['madison420ivy'], Profile::search('Ivy')->get()->pluck('username')->all());
    }
}
