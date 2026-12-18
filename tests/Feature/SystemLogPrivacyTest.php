<?php

namespace Tests\Feature;

use App\Support\SystemLogReader;
use App\Support\SystemLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class SystemLogPrivacyTest extends TestCase
{
    public function test_system_logger_drops_identifiers_from_context_and_request_metadata(): void
    {
        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('log')
            ->once()
            ->with('info', 'privacy-safe-event', Mockery::on(function (array $context): bool {
                $serialized = json_encode($context);

                $this->assertStringNotContainsString('person@example.test', $serialized);
                $this->assertStringNotContainsString('203.0.113.7', $serialized);
                $this->assertStringNotContainsString('registered_user_id', $serialized);
                $this->assertStringNotContainsString('email_hash', $serialized);
                $this->assertArrayHasKey('auth_flow', $context);
                $this->assertArrayHasKey('request_id', $context);
                $this->assertArrayHasKey('request_method', $context);

                return true;
            }));

        Log::shouldReceive('build')->once()->andReturn($logger);

        $request = Request::create(
            '/profile?email=person%40example.test',
            'GET',
            [],
            [],
            [],
            ['REMOTE_ADDR' => '203.0.113.7'],
        );

        SystemLogger::write('info', 'privacy-safe-event', [
            'auth_flow' => 'register',
            'registered_user_id' => 42,
            'email_hash' => hash('sha256', 'person@example.test'),
        ], $request);
    }

    public function test_system_log_view_redacts_personal_context_even_if_optional_redaction_is_off(): void
    {
        $path = storage_path('logs/system-2099-12-31.log');
        $line = '[2026-12-16T06:00:00+08:00] testing.INFO: dlp-redaction-test '
            .'{"user_id":42,"request_path":"/profile?email=person@example.test","request_ip":"203.0.113.7","email":"person@example.test"} []';

        file_put_contents($path, $line.PHP_EOL);

        try {
            $entry = app(SystemLogReader::class)
                ->read(['search' => 'dlp-redaction-test'])
                ->first();

            $this->assertNotNull($entry);
            $this->assertSame('[REDACTED]', $entry['user_id']);
            $this->assertSame('[REDACTED]', $entry['request_path']);
            $this->assertSame('[REDACTED]', $entry['request_ip']);
            $this->assertSame('[REDACTED]', $entry['context']['email']);
            $this->assertNull($entry['raw_line']);

            $serialized = json_encode($entry);
            $this->assertStringNotContainsString('person@example.test', $serialized);
            $this->assertStringNotContainsString('203.0.113.7', $serialized);
        } finally {
            @unlink($path);
        }
    }
}
