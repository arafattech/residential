<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** A server .env with APP_URL=https://site/api/v1 must still give https://site/storage/... media links. */
class AppUrlTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function addresses(): array
    {
        return [
            'clean' => ['https://pilestonebd.com', 'https://pilestonebd.com'],
            'trailing slash' => ['https://pilestonebd.com/', 'https://pilestonebd.com'],
            'with api path' => ['https://pilestonebd.com/api/v1', 'https://pilestonebd.com'],
            'with api path and slash' => ['https://pilestonebd.com/api/v1/', 'https://pilestonebd.com'],
            'local with port' => ['http://localhost:8000/api/v1', 'http://localhost:8000'],
        ];
    }

    #[DataProvider('addresses')]
    public function test_app_url_and_media_url_ignore_a_trailing_api_path(string $env, string $site): void
    {
        $before = $_SERVER['APP_URL'] ?? null;
        $_SERVER['APP_URL'] = $env;

        try {
            $this->assertSame($site, (require config_path('app.php'))['url']);
            $this->assertSame($site.'/storage', (require config_path('filesystems.php'))['disks']['public']['url']);
        } finally {
            if ($before === null) {
                unset($_SERVER['APP_URL']);
            } else {
                $_SERVER['APP_URL'] = $before;
            }
        }
    }
}
