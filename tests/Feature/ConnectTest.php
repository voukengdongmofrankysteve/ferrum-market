<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\DeviceLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Connecting the editor from the browser: no password is typed in the editor. */
class ConnectTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'a-long-password']);
    }

    public function test_the_editor_gets_a_code_and_a_link(): void
    {
        $r = $this->postJson('/api/v1/connect/start', ['client' => 'Ferrum editor'])->assertOk()->json();
        $this->assertNotEmpty($r['device_code']);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $r['user_code']);
        $this->assertStringContainsString('/connect?code='.$r['user_code'], $r['url']);
        $this->assertDatabaseMissing('device_links', ['device_hash' => $r['device_code']]); // only the hash of the device code is stored
    }

    public function test_polling_waits_until_the_person_authorizes_then_hands_over_one_token(): void
    {
        $r = $this->postJson('/api/v1/connect/start')->json();
        $this->postJson('/api/v1/connect/poll', ['device_code' => $r['device_code']])->assertOk()->assertJson(['status' => 'pending']);

        $u = $this->user();
        $this->actingAs($u)->post('/connect', ['code' => $r['user_code'], 'decision' => 'approve'])->assertRedirect(route('connect.done'));

        $got = $this->postJson('/api/v1/connect/poll', ['device_code' => $r['device_code']])->assertOk()->json();
        $this->assertSame('approved', $got['status']);
        $this->assertStringStartsWith('fxt_', $got['token']);
        $this->assertSame('ada@example.com', $got['user']['email']);
        $this->assertSame($u->id, ApiToken::userFor($got['token'])->id, 'the token works against the API');

        $this->postJson('/api/v1/connect/poll', ['device_code' => $r['device_code']])->assertStatus(404);
        $this->assertDatabaseMissing('device_links', ['token_enc' => $got['token']]);
    }

    public function test_cancelling_tells_the_editor_and_no_token_exists(): void
    {
        $r = $this->postJson('/api/v1/connect/start')->json();
        $this->actingAs($this->user())->post('/connect', ['code' => $r['user_code'], 'decision' => 'deny'])->assertRedirect(route('connect.done'));
        $this->postJson('/api/v1/connect/poll', ['device_code' => $r['device_code']])->assertJson(['status' => 'denied']);
        $this->assertSame(0, ApiToken::count());
    }

    public function test_a_guest_is_sent_to_sign_in_and_the_page_needs_a_real_code(): void
    {
        $r = $this->postJson('/api/v1/connect/start')->json();
        $this->get('/connect?code='.$r['user_code'])->assertRedirect(route('login'));
        $this->post('/connect', ['code' => $r['user_code'], 'decision' => 'approve'])->assertRedirect(route('login'));
        $this->assertSame(0, ApiToken::count());

        $u = $this->user();
        $this->actingAs($u)->get('/connect?code='.$r['user_code'])->assertOk()->assertSee('Authorize')->assertSee('Ada');
        $this->actingAs($u)->get('/connect?code=NOPE-NOPE')->assertOk()->assertSee('Code not found');
    }

    public function test_an_expired_request_cannot_be_approved(): void
    {
        $r = $this->postJson('/api/v1/connect/start')->json();
        DeviceLink::query()->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($this->user())->post('/connect', ['code' => $r['user_code'], 'decision' => 'approve'])->assertSessionHas('err');
        $this->postJson('/api/v1/connect/poll', ['device_code' => $r['device_code']])->assertJson(['status' => 'expired']);
        $this->assertSame(0, ApiToken::count());
    }

    public function test_a_wrong_device_code_learns_nothing(): void
    {
        $this->postJson('/api/v1/connect/poll', ['device_code' => 'x'])->assertStatus(404);
        $this->postJson('/api/v1/connect/poll', [])->assertStatus(404);
    }

    public function test_one_request_cannot_be_approved_twice(): void
    {
        $r = $this->postJson('/api/v1/connect/start')->json();
        $u = $this->user();
        $this->actingAs($u)->post('/connect', ['code' => $r['user_code'], 'decision' => 'approve']);
        $this->actingAs($u)->post('/connect', ['code' => $r['user_code'], 'decision' => 'approve'])->assertSessionHas('err');
        $this->assertSame(1, ApiToken::count());
    }
}
