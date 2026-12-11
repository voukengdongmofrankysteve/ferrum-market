<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://github.com/voukengdongmofrankysteve/vylocode-releases/releases/download/v9.1.0/';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function github(): void
    {
        $asset = fn (string $name) => ['name' => $name, 'browser_download_url' => self::BASE.$name, 'size' => 8 * 1048576];

        Http::fake(['api.github.com/*' => Http::response(['tag_name' => 'v9.1.0', 'assets' => [
            $asset('Ferrum_9.1.0_x64-setup.exe'), $asset('Ferrum_9.1.0_x64-setup.exe.sig'), $asset('Ferrum_9.1.0_portable.zip'),
        ]])]);
    }

    public function test_the_home_page_presents_ferrum_with_the_newest_version(): void
    {
        $this->github();

        $this->get('/')->assertOk()
            ->assertSee('Download for Windows')
            ->assertSee('9.1.0')
            ->assertSee('Portable zip')
            ->assertDontSee('Linux AppImage')
            ->assertSee(route('marketplace'));
    }

    public function test_the_download_button_goes_to_the_installer(): void
    {
        $this->github();

        $this->get('/download')->assertRedirect(self::BASE.'Ferrum_9.1.0_x64-setup.exe');
        $this->get('/download/portable')->assertRedirect(self::BASE.'Ferrum_9.1.0_portable.zip');
    }

    public function test_when_github_is_down_the_page_still_works(): void
    {
        Http::fake(['api.github.com/*' => Http::response('', 500)]);

        $this->get('/')->assertOk()->assertSee('Download for Windows');
        $this->get('/download')->assertRedirect('https://github.com/voukengdongmofrankysteve/vylocode-releases/releases/latest');
    }

    public function test_the_marketplace_has_its_own_page(): void
    {
        $this->get('/marketplace')->assertOk()->assertSee('Make Ferrum yours')->assertSee('Most installed');
    }
}
