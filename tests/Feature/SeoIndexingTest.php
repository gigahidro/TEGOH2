<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoIndexingTest extends TestCase
{
    use RefreshDatabase;
    public function test_only_three_canonical_landing_pages_are_indexable(): void
    {
        foreach ([
            'https://tegoh.id/' => 'https://tegoh.id/',
            'https://murid.tegoh.id/' => 'https://murid.tegoh.id/',
            'https://tentor.tegoh.id/' => 'https://tentor.tegoh.id/',
        ] as $url => $expectedCanonical) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertHeader('X-Robots-Tag', 'index, follow');
            $response->assertSee('<meta name="robots" content="index, follow">', false);
            $response->assertSee('<link rel="canonical" href="' . $expectedCanonical . '">', false);
        }
    }

    public function test_auth_routes_and_www_host_return_noindex(): void
    {
        foreach ([
            'https://murid.tegoh.id/login',
            'https://murid.tegoh.id/register',
            'https://tentor.tegoh.id/login',
            'https://tentor.tegoh.id/register',
            'https://murid.tegoh.id/forgot-password',
            'https://www.tegoh.id/',
        ] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        }
    }
}
