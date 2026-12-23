<?php

declare(strict_types=1);

namespace Proxmotion\Wisecp\Tests;

require_once __DIR__ . '/bootstrap.php';

/**
 * The Usage tool (docs/adr/0050): charts of a range, made by the module.
 */
final class UsageTest extends ModuleTestCase
{
    private const PATH = 'GET /servers/' . self::SERVER_ID . '/usage?range=';

    /**
     * @return array<string, mixed>
     */
    private static function usage(): array
    {
        return ['data' => [
            'range' => 'day',
            'interval_seconds' => 300,
            'from' => '2026-12-22T10:00:00+03:00',
            'to' => '2026-12-23T10:00:00+03:00',
            'points' => [
                ['time' => '2026-12-23T09:00:00+03:00', 'cpu_percent' => 12.34, 'net_in_rate' => 125000, 'net_out_rate' => 250],
                ['time' => '2026-12-23T09:05:00+03:00', 'cpu_percent' => 20, 'net_in_rate' => 0, 'net_out_rate' => 0],
                ['time' => '2026-12-23T09:30:00+03:00', 'cpu_percent' => null, 'net_in_rate' => null, 'net_out_rate' => null],
                ['time' => '2026-12-23T09:35:00+03:00', 'cpu_percent' => 5, 'net_in_rate' => 1, 'net_out_rate' => 1],
            ],
            'traffic' => ['interval' => 'hour', 'buckets' => [
                ['start' => '2026-12-23T09:00:00+03:00', 'end' => '2026-12-23T10:00:00+03:00', 'in_bytes' => 2500000000, 'out_bytes' => 40000000],
            ]],
        ]];
    }

    public function test_the_page_opens_with_the_last_day(): void
    {
        $this->serviceHas($this->server());
        $this->api->on(self::PATH . 'day', 200, self::usage());

        $data = $this->module()->tool_data('usage', 'index');

        $this->assertSame('day', $data['range']);
        $this->assertNull($data['slowed']);
        $this->assertStringContainsString('09:00 — 12.3%', $data['html']);
        $this->assertStringContainsString('In 1 Mbps, Out 2 Kbps', $data['html']);
        $this->assertStringContainsString('09:30 — —', $data['html']);
        $this->assertStringContainsString('Traffic per hour', $data['html']);
        $this->assertStringContainsString('Received 2.5 GB, sent 40 MB.', $data['html']);
        // The gap breaks the line: two pieces, one with a second point.
        preg_match('/<path d="([^"]+)"/', $data['html'], $path);
        $this->assertSame([2, 1], [substr_count($path[1] ?? '', 'M'), substr_count($path[1] ?? '', 'L')]);
    }

    public function test_the_page_says_when_the_server_is_slower_over_its_quota(): void
    {
        $this->serviceHas($this->server(['traffic' => ['period_end' => '2026-11-01T00:00:00+03:00', 'counted_bytes' => 1, 'throttled_mbps' => 100]]));
        $this->api->on(self::PATH . 'day', 200, self::usage());

        $data = $this->module()->tool_data('usage', 'index');
        $error = null;
        $tool_label = 'Usage';
        $lang = include PROXMOTION_WISECP_MODULE . '/lang/en.php';
        ob_start();
        include PROXMOTION_WISECP_MODULE . '/pages/tools/usage.php';

        $this->assertStringContainsString('stays online at 100 Mbps, without a traffic limit, until 2026-11-01.', (string) ob_get_clean());
    }

    public function test_another_range_comes_from_the_tool_action(): void
    {
        $this->serviceHas($this->server());
        $this->api->on(self::PATH . 'month', 200, self::usage());
        $this->api->on(self::PATH . 'day', 200, ['data' => ['points' => []]]);

        $month = $this->module()->tool_action('usage', 'show', ['range' => 'month']);
        $this->assertSame('successful', $month['status']);
        $this->assertStringContainsString('2026-12-23 09:00 — 12.3%', $month['html']);

        // An unknown range is the last day, never passed on.
        $this->assertStringContainsString('Nothing was recorded', $this->module()->tool_action('usage', 'show', ['range' => '../x'])['html']);
        $this->assertSame('GET /servers/' . self::SERVER_ID . '/usage?range=day', array_slice($this->api->sent(), -1)[0]);
    }

    public function test_the_page_marks_the_range_and_shows_errors(): void
    {
        $page = static function (?string $error): string {
            $data = ['range' => 'day', 'html' => '<svg></svg>'];
            $tool_label = 'Usage';
            $lang = include PROXMOTION_WISECP_MODULE . '/lang/en.php';
            ob_start();
            include PROXMOTION_WISECP_MODULE . '/pages/tools/usage.php';

            return (string) ob_get_clean();
        };

        $this->assertStringContainsString('btn-outline-primary active" onclick="pmxUsage(this)" data-range="day"', $page(null));
        $this->assertStringContainsString('<svg></svg>', $page(null));
        $this->assertStringContainsString('&lt;x&gt;', $page('<x>'));
        $this->assertStringNotContainsString('<svg></svg>', $page('<x>'));
    }
}
