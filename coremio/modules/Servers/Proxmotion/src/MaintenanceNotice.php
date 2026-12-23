<?php

declare(strict_types=1);

namespace Proxmotion\Wisecp;

/**
 * Customer maintenance (Proxmotion docs/adr/0078) on the module's tool pages:
 * the notice, and a fieldset that disables every button while it lasts.
 */
final class MaintenanceNotice
{
    /**
     * @param array<string, mixed> $data the page's data; "maintenance" as Proxmotion::maintenanceNotice() makes it
     */
    public static function html(array $data): string
    {
        $maintenance = $data['maintenance'] ?? null;

        if (! is_array($maintenance) || ! is_string($maintenance['notice'] ?? null)) {
            return '';
        }

        $message = is_string($maintenance['message'] ?? null) ? $maintenance['message'] : '';

        // The administrators' message is plain text.
        return '<div class="alert alert-warning" role="alert"><i class="bi bi-cone-striped me-2"></i>'
            . htmlspecialchars($maintenance['notice'], ENT_QUOTES)
            . ($message === '' ? '' : '<div class="small mt-1">' . nl2br(htmlspecialchars($message, ENT_QUOTES)) . '</div>')
            . '</div>';
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fieldset(array $data): string
    {
        return '<fieldset' . (is_array($data['maintenance'] ?? null) ? ' disabled' : '') . '>';
    }
}
