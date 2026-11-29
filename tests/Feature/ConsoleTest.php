<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConsoleTest extends TestCase
{
    public function test_console_page_is_open_html_without_emoji(): void
    {
        $response = $this->get('/')->assertOk();

        $this->assertStringContainsString('text/html', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Flux Library API', $response->getContent());
        $this->assertSame(0, preg_match('/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u', $response->getContent()));
    }
}
