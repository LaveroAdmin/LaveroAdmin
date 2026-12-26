<?php

namespace LaveroAdmin\Admin\Traits;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Support\Renderable;

trait HasScreenPanels
{
    /**
     * Registered screen panels grouped by position.
     *
     * @var array<string, array<int, array<string, mixed>>>
     */
    protected $screenPanels = [
        'top'    => [],
        'bottom' => [],
    ];

    /**
     * Monotonic insertion sequence counter for stable sorting.
     *
     * @var int
     */
    protected $screenPanelSeq = 0;

    /**
     * Register a panel to render at the top of the screen card.
     *
     * @param string|Closure|Renderable|Htmlable $content
     * @param array<string, mixed>               $options
     *
     * @return $this
     */
    public function topPanel($content, array $options = [])
    {
        return $this->addPanel('top', $content, $options);
    }

    /**
     * Register a panel to render at the bottom of the screen card.
     *
     * @param string|Closure|Renderable|Htmlable $content
     * @param array<string, mixed>               $options
     *
     * @return $this
     */
    public function bottomPanel($content, array $options = [])
    {
        return $this->addPanel('bottom', $content, $options);
    }

    /**
     * Register a panel at the specified position (`top` or `bottom`).
     *
     * Supported options:
     * - key: string|null (replaces any existing panel with the same key in that slot)
     * - variant: string (default|white|plain|muted|info|success|warning|danger|flush)
     * - class: string (additional CSS classes)
     * - priority: int (lower renders first, default 100)
     * - attributes: array (extra HTML attributes)
     *
     * @param string                             $position
     * @param string|Closure|Renderable|Htmlable $content
     * @param array<string, mixed>               $options
     *
     * @return $this
     */
    public function addPanel(string $position, $content, array $options = [])
    {
        $position = $position === 'bottom' ? 'bottom' : 'top';

        $key = isset($options['key']) && is_string($options['key']) && $options['key'] !== ''
            ? $options['key']
            : null;

        if ($key !== null) {
            $this->screenPanels[$position] = array_values(array_filter(
                $this->screenPanels[$position],
                static function (array $panel) use ($key): bool {
                    return $panel['key'] !== $key;
                }
            ));
        }

        $allowedVariants = [
            'default',
            'white',
            'plain',
            'muted',
            'info',
            'success',
            'warning',
            'danger',
            'flush',
        ];

        $variant = isset($options['variant']) && is_string($options['variant'])
            ? strtolower(trim($options['variant']))
            : 'default';

        if (!in_array($variant, $allowedVariants, true)) {
            $variant = 'default';
        }

        $class = isset($options['class']) && is_string($options['class'])
            ? trim($options['class'])
            : '';

        $priority = isset($options['priority']) ? (int) $options['priority'] : 100;

        $attributes = isset($options['attributes']) && is_array($options['attributes'])
            ? $options['attributes']
            : [];

        $this->screenPanels[$position][] = [
            'key'        => $key,
            'content'    => $content,
            'variant'    => $variant,
            'class'      => $class,
            'priority'   => $priority,
            'attributes' => $attributes,
            'seq'        => $this->screenPanelSeq++,
        ];

        return $this;
    }

    /**
     * Remove a registered panel by its key.
     *
     * @param string      $key
     * @param string|null $position
     *
     * @return $this
     */
    public function removePanel(string $key, ?string $position = null)
    {
        $positions = $position === null
            ? ['top', 'bottom']
            : [$position === 'bottom' ? 'bottom' : 'top'];

        foreach ($positions as $pos) {
            $this->screenPanels[$pos] = array_values(array_filter(
                $this->screenPanels[$pos],
                static function (array $panel) use ($key): bool {
                    return $panel['key'] !== $key;
                }
            ));
        }

        return $this;
    }

    /**
     * Determine whether any top panels are registered.
     *
     * @return bool
     */
    public function hasTopPanels(): bool
    {
        return !empty($this->screenPanels['top']);
    }

    /**
     * Determine whether any bottom panels are registered.
     *
     * @return bool
     */
    public function hasBottomPanels(): bool
    {
        return !empty($this->screenPanels['bottom']);
    }

    /**
     * Render all registered top panels.
     *
     * @return string
     */
    public function renderTopPanels(): string
    {
        return $this->renderScreenPanels('top');
    }

    /**
     * Render all registered bottom panels.
     *
     * @return string
     */
    public function renderBottomPanels(): string
    {
        return $this->renderScreenPanels('bottom');
    }

    /**
     * Render panels for the given position.
     *
     * @param string $position
     *
     * @return string
     */
    protected function renderScreenPanels(string $position): string
    {
        if (empty($this->screenPanels[$position])) {
            return '';
        }

        $panels = $this->screenPanels[$position];

        usort($panels, static function (array $a, array $b): int {
            if ($a['priority'] === $b['priority']) {
                return $a['seq'] <=> $b['seq'];
            }

            return $a['priority'] <=> $b['priority'];
        });

        $rendered = [];

        foreach ($panels as $panel) {
            $content = $panel['content'];

            if ($content instanceof Closure) {
                $content = $content($this);
            }

            if ($content instanceof Renderable) {
                $content = $content->render();
            }

            if ($content instanceof Htmlable) {
                $content = $content->toHtml();
            }

            $html = is_scalar($content) || (is_object($content) && method_exists($content, '__toString'))
                ? (string) $content
                : '';

            if (trim($html) === '') {
                continue;
            }

            $classes = 'lavero-screen-panel lavero-screen-panel--' . $panel['variant'];
            if ($panel['class'] !== '') {
                $classes .= ' ' . htmlspecialchars($panel['class'], ENT_QUOTES, 'UTF-8');
            }

            $attrParts = [];

            if ($panel['key'] !== null) {
                $attrParts[] = 'data-panel-key="' . htmlspecialchars($panel['key'], ENT_QUOTES, 'UTF-8') . '"';
            }

            foreach ($panel['attributes'] as $attrKey => $attrVal) {
                $name = preg_replace('/[^a-zA-Z0-9_:-]/', '', (string) $attrKey);
                if ($name === '' || $name === 'class' || $name === 'data-panel-key') {
                    continue;
                }

                if ($attrVal === null || $attrVal === false) {
                    continue;
                }

                if ($attrVal === true) {
                    $attrParts[] = $name;
                    continue;
                }

                if (is_scalar($attrVal)) {
                    $attrParts[] = $name . '="' . htmlspecialchars((string) $attrVal, ENT_QUOTES, 'UTF-8') . '"';
                }
            }

            $attrString = empty($attrParts) ? '' : ' ' . implode(' ', $attrParts);

            $rendered[] = '<div class="' . $classes . '"' . $attrString . '>' . $html . '</div>';
        }

        if (empty($rendered)) {
            return '';
        }

        return '<div class="lavero-screen-panels lavero-screen-panels--' . $position . '" data-screen-panels="' . $position . '">'
            . implode("\n", $rendered)
            . '</div>';
    }
}
