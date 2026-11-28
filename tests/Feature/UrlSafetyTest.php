<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Source;
use App\Models\User;
use App\Services\SafeWebFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UrlSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_ssrf_blocks_private_and_loopback_destinations(): void
    {
        $fetcher = new SafeWebFetcher();

        // Private / Loopback IPs
        $this->assertTrue($fetcher->isPrivateOrReservedIp('127.0.0.1'));
        $this->assertTrue($fetcher->isPrivateOrReservedIp('10.0.0.1'));
        $this->assertTrue($fetcher->isPrivateOrReservedIp('192.168.1.1'));
        $this->assertTrue($fetcher->isPrivateOrReservedIp('172.16.0.1'));
        $this->assertTrue($fetcher->isPrivateOrReservedIp('169.254.169.254'));
        $this->assertTrue($fetcher->isPrivateOrReservedIp('::1'));

        // Public IPs
        $this->assertFalse($fetcher->isPrivateOrReservedIp('8.8.8.8'));
        $this->assertFalse($fetcher->isPrivateOrReservedIp('1.1.1.1'));
    }

    public function test_ssrf_rejects_localhost_submission_via_http_post(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Pizza House',
            'city' => 'Chicago',
        ]);

        $this->actingAs($user)
            ->post(route('sources.url', $business), [
                'url' => 'http://127.0.0.1:8000/internal-admin',
            ])
            ->assertRedirect();

        $source = Source::where('business_id', $business->id)->first();
        $this->assertNotNull($source);
        $this->assertEquals(Source::STATUS_FAILED, $source->status);
        $this->assertStringContainsString('SSRF Protection', $source->failure_reason);
    }

    public function test_social_platform_urls_are_flagged_as_unavailable(): void
    {
        $user = User::factory()->create();
        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Artisan Bakery',
            'city' => 'Seattle',
        ]);

        $this->actingAs($user)
            ->post(route('sources.url', $business), [
                'url' => 'https://www.instagram.com/my_bakery_official',
            ])
            ->assertRedirect();

        $source = Source::where('business_id', $business->id)->first();
        $this->assertNotNull($source);
        $this->assertEquals(Source::STATUS_UNAVAILABLE, $source->status);
        $this->assertFalse($source->is_selected);
        $this->assertStringContainsString('Social media platform', $source->failure_reason);
        $this->assertStringContainsString('upload a screenshot, PDF menu', $source->failure_reason);
    }
}
