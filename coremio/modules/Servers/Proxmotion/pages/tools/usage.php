<?php

declare(strict_types=1);

/*
 * The client area's Usage tool (Proxmotion::tool_data('usage'), docs/adr/0050):
 * charts of CPU, network and traffic over a day, week, month or year. The
 * charts of another range come from the tool action "show".
 *
 * @var array<string, mixed> $data
 * @var string|null $error
 * @var string $tool_label
 * @var array<string, mixed> $lang
 */

defined('CORE_FOLDER') or exit('You can not get in here!');

$data = isset($data) && is_array($data) ? $data : [];
$error = isset($error) && is_string($error) ? $error : null;
$texts = isset($lang) && is_array($lang) ? $lang : [];
$title = isset($tool_label) && is_string($tool_label) ? $tool_label : '';

$e = static fn (mixed $value): string => htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES);
$t = static fn (string $key): string => htmlspecialchars(is_string($texts[$key] ?? null) ? $texts[$key] : $key, ENT_QUOTES);
?>
<div id="pmx-usage">
<div class="card bg-gradient border-0 mb-2">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="card-title mb-0 fw-semibold"><i class="bi bi-graph-up me-2"></i><?= $e($title) ?></div>
        <?php if ($error === null): ?>
            <div class="btn-group btn-group-sm">
                <?php foreach (['day', 'week', 'month', 'year'] as $range): ?>
                    <button type="button" class="btn btn-outline-primary<?= $range === ($data['range'] ?? '') ? ' active' : '' ?>" onclick="pmxUsage(this)" data-range="<?= $range ?>"><?= $t('usage_range_' . $range) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($error !== null): ?>
    <div class="alert alert-danger d-flex align-items-center" role="alert">
        <i class="bi bi-exclamation-circle-fill flex-shrink-0 me-3 fs-4"></i>
        <div><?= $e($error) ?></div>
    </div>
<?php else: ?>
    <?php if (is_string($data['slowed'] ?? null)): ?>
        <div class="alert alert-warning small"><?= $e($data['slowed']) ?></div>
    <?php endif; ?>
    <?php /* Made by Proxmotion::usageHtml(), which escapes every value. */ ?>
    <div id="pmx-usage-charts"><?= is_string($data['html'] ?? null) ? $data['html'] : '' ?></div>
<?php endif; ?>
</div>

<script>
(function () {
    window.pmxUsage = function (button) {
        request_tool_action('usage', 'show', { range: button.getAttribute('data-range') }, {
            button: button,
            done: function (response) {
                if (!response || response.status !== 'successful' || typeof response.html !== 'string') {
                    alert_error((response && response.message) || 'Error');
                    return;
                }

                document.getElementById('pmx-usage-charts').innerHTML = response.html;
                Array.prototype.forEach.call(button.parentNode.children, function (other) {
                    other.classList.toggle('active', other === button);
                });
            },
        });
    };
})();
</script>
