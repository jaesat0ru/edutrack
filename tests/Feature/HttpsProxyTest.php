<?php

namespace Tests\Feature;

use Tests\TestCase;

class HttpsProxyTest extends TestCase
{
    public function test_links_use_https_when_the_hosting_proxy_says_the_visitor_used_https(): void
    {
        $this->get('/login', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('href="https://localhost/css/', false)
            ->assertDontSee('href="http://localhost/css/', false);
    }

    public function test_links_stay_on_http_without_a_proxy(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('href="http://localhost/css/', false);
    }
}
