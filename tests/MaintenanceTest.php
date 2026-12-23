<?php

declare(strict_types=1);

namespace Proxmotion\Wisecp\Tests;

require_once __DIR__ . '/bootstrap.php';

use Exception;
use Proxmotion\Wisecp\ApiException;
use Proxmotion\Wisecp\MaintenanceNotice;

/**
 * Customer maintenance (docs/adr/0078): the notice on the tool pages, and
 * refusals in the customer's language.
 */
final class MaintenanceTest extends ModuleTestCase
{
    private const REFUSAL = ['message' => 'Down for maintenance.', 'error' => 'maintenance', 'maintenance' => ['message' => '<b>New disks</b>', 'until' => null]];

    public function test_the_tool_pages_show_the_notice_and_disable_their_buttons(): void
    {
        $this->serviceHas($this->server());
        $this->api->on('GET /servers/' . self::SERVER_ID . '/snapshots', 200, ['data' => ['snapshots' => [], 'slots' => 2]]);
        $this->api->on('GET /status', 200, ['data' => ['maintenance' => ['active' => true, 'message' => '<b>New disks</b>', 'until' => '2026-12-24T03:00:00Z']]]);

        $data = $this->module()->tool_data('snapshots', 'index');

        $this->assertSame('Actions on your server are paused because of maintenance until ' . date('Y-m-d H:i', (int) strtotime('2026-12-24T03:00:00Z')) . '.', $data['maintenance']['notice']);
        $this->assertStringContainsString('&lt;b&gt;New disks&lt;/b&gt;', MaintenanceNotice::html($data));

        foreach (['snapshots', 'backups', 'firewall', 'ssh-keys'] as $page) {
            $html = $this->page($page, $data);
            $this->assertStringContainsString('paused because of maintenance', $html);
            $this->assertStringContainsString('<fieldset disabled>', $html);
        }

        // Running app scripts can still be cancelled.
        $apps = $this->page('apps', $data);
        $this->assertStringContainsString('paused because of maintenance', $apps);
        $this->assertStringNotContainsString('<fieldset disabled>', $apps);
    }

    public function test_nothing_is_shown_without_maintenance_or_from_an_older_panel(): void
    {
        $this->serviceHas($this->server());
        $this->api->on('GET /servers/' . self::SERVER_ID . '/snapshots', 200, ['data' => ['snapshots' => [], 'slots' => 2]]);
        $this->api->on('GET /status', 200, ['data' => ['maintenance' => ['active' => false, 'message' => null, 'until' => null]]]);
        $this->api->on('GET /status', 404, ['message' => 'Not found.']);

        foreach ([1, 2] as $_) {
            $data = $this->module()->tool_data('snapshots', 'index');
            $this->assertNull($data['maintenance']);
            $this->assertSame('', MaintenanceNotice::html($data));
            $this->assertStringContainsString('<fieldset>', $this->page('snapshots', $data));
        }
    }

    public function test_a_refused_action_says_so_in_the_customers_language(): void
    {
        $this->serviceHas($this->server());
        $this->api->on('POST /servers/' . self::SERVER_ID . '/power', 503, self::REFUSAL);

        try {
            $this->module()->tool_action('restart-server', 'restart');
            $this->fail('The refusal was not passed on.');
        } catch (Exception $e) {
            $this->assertSame('Actions on your server are paused because of maintenance. Please try again later. <b>New disks</b>', $e->getMessage());
        }
    }

    public function test_an_unreachable_proxmox_is_not_maintenance(): void
    {
        $this->serviceHas($this->server());
        $this->api->on('POST /servers/' . self::SERVER_ID . '/power', 503, ['message' => 'Proxmox could not be reached.']);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Proxmox could not be reached.');
        $this->module()->tool_action('restart-server', 'restart');
    }

    public function test_a_panel_that_is_down_shows_the_notice_on_the_service_page(): void
    {
        $this->api->on('GET /servers?external_id=42', 503, ['message' => 'Down for maintenance.', 'error' => 'maintenance', 'maintenance' => ['message' => null, 'until' => null]]);

        $this->expectExceptionMessage('Actions on your server are paused because of maintenance. Please try again later.');
        $this->module()->dashboard_data();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function page(string $page, array $data): string
    {
        $render = static function (array $vars, string $file): string {
            extract($vars);
            ob_start();
            include PROXMOTION_WISECP_MODULE . '/pages/tools/' . $file . '.php';

            return (string) ob_get_clean();
        };

        return $render(['data' => $data, 'error' => null, 'tool_label' => 'Tool', 'lang' => include PROXMOTION_WISECP_MODULE . '/lang/en.php'], $page);
    }
}
