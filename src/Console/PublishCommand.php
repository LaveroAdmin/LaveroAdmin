<?php

namespace LaveroAdmin\Admin\Console;

use Illuminate\Console\Command;
use Illuminate\Support\ServiceProvider;

/**
 * Publish publishable resources for LaveroAdmin core or a specific extension.
 */
class PublishCommand extends Command
{
    /**
     * Supported publishable resource types in canonical order.
     *
     * @var array<int, string>
     */
    protected const RESOURCE_TYPES = [
        'config',
        'views',
        'lang',
        'assets',
        'migrations',
    ];

    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'admin:publish
        {extension? : Optional extension key (e.g. analytics, seo, wafu) to publish resources for}
        {--views : Publish Blade views}
        {--lang : Publish language files}
        {--assets : Publish public assets}
        {--config : Publish configuration files}
        {--migrations : Publish database migrations}
        {--all : Publish all available resource types}
        {--list : List all publishable LaveroAdmin and extension tags}
        {--force : Overwrite any existing files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish LaveroAdmin core or extension resources (views, language files, assets, config, migrations)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $availableGroups = ServiceProvider::publishableGroups();

        if ($this->option('list')) {
            return $this->listPublishableGroups($availableGroups);
        }

        $extension = $this->argument('extension');
        $force = (bool) $this->option('force');
        $all = (bool) $this->option('all');
        $requestedTypes = $this->requestedTypes();

        if ($extension !== null && trim((string) $extension) !== '') {
            return $this->publishExtension((string) $extension, $requestedTypes, $all, $force, $availableGroups);
        }

        return $this->publishCore($requestedTypes, $all, $force, $availableGroups);
    }

    /**
     * List all registered LaveroAdmin and extension publishable tags.
     *
     * @param array<int, string> $availableGroups Registered Laravel publish groups.
     *
     * @return int
     */
    protected function listPublishableGroups(array $availableGroups): int
    {
        $tags = array_values(array_filter($availableGroups, static function (string $group): bool {
            return str_starts_with($group, 'lavero-admin-');
        }));
        sort($tags);

        if (empty($tags)) {
            $this->warn('No publishable LaveroAdmin tags found.');

            return 0;
        }

        $basePath = rtrim(str_replace('\\', '/', base_path()), '/').'/';
        $rows = [];
        foreach ($tags as $tag) {
            $paths = ServiceProvider::pathsToPublish(null, $tag);
            $destinations = [];
            foreach ($paths as $destination) {
                $normalized = str_replace('\\', '/', (string) $destination);
                if (str_starts_with($normalized, $basePath)) {
                    $normalized = substr($normalized, strlen($basePath));
                }
                $destinations[] = $normalized;
            }
            $rows[] = [$tag, implode(', ', array_unique($destinations))];
        }

        $this->table(['Tag', 'Destinations'], $rows);

        return 0;
    }

    /**
     * Publish LaveroAdmin core resources.
     *
     * @param array<int, string> $requestedTypes  Explicitly requested resource type flags.
     * @param bool               $all             Whether `--all` was specified.
     * @param bool               $force           Whether `--force` was specified.
     * @param array<int, string> $availableGroups Registered Laravel publish groups.
     *
     * @return int
     */
    protected function publishCore(array $requestedTypes, bool $all, bool $force, array $availableGroups): int
    {
        if ($all) {
            $types = self::RESOURCE_TYPES;
        } elseif (!empty($requestedTypes)) {
            $types = $requestedTypes;
        } else {
            // Preserve backward-compatible default: do not publish core views unless requested explicitly.
            $types = ['config', 'lang', 'migrations', 'assets'];
        }

        $tags = [];
        foreach ($types as $type) {
            $tag = 'lavero-admin-'.$type;
            if (in_array($tag, $availableGroups, true)) {
                $tags[] = $tag;
            }
        }

        if (empty($tags)) {
            $this->warn('No matching core publish tags found.');

            return 1;
        }

        $this->publishTags($tags, $force);
        $this->call('view:clear');

        return 0;
    }

    /**
     * Publish resources for a specific extension.
     *
     * @param string             $rawExtension    Extension key or package name passed by the user.
     * @param array<int, string> $requestedTypes  Explicitly requested resource type flags.
     * @param bool               $all             Whether `--all` was specified.
     * @param bool               $force           Whether `--force` was specified.
     * @param array<int, string> $availableGroups Registered Laravel publish groups.
     *
     * @return int
     */
    protected function publishExtension(
        string $rawExtension,
        array $requestedTypes,
        bool $all,
        bool $force,
        array $availableGroups
    ): int {
        $key = $this->normalizeExtensionKey($rawExtension);

        if (!preg_match('/\A[a-z0-9_-]{1,64}\z/', $key)) {
            $this->error("Invalid extension key [{$rawExtension}].");

            return 1;
        }

        $foundByType = [];
        foreach (self::RESOURCE_TYPES as $type) {
            $tag = "lavero-admin-{$key}-{$type}";
            if (in_array($tag, $availableGroups, true)) {
                $foundByType[$type] = $tag;
            }
        }

        if (empty($foundByType)) {
            $this->error("No publishable resources found for extension [{$key}]. Run \"php artisan admin:publish --list\" to see available tags.");

            return 1;
        }

        $tags = [];
        $clearViews = false;

        if ($all || empty($requestedTypes)) {
            $tags = array_values($foundByType);
            $clearViews = isset($foundByType['views']);
        } else {
            foreach ($requestedTypes as $type) {
                if (isset($foundByType[$type])) {
                    $tags[] = $foundByType[$type];
                    if ($type === 'views') {
                        $clearViews = true;
                    }
                } else {
                    $this->warn("Extension [{$key}] does not register a publishable [{$type}] tag.");
                }
            }
        }

        if (empty($tags)) {
            $this->error("No matching publishable resources found for extension [{$key}].");

            return 1;
        }

        $this->publishTags($tags, $force);

        if ($clearViews) {
            $this->call('view:clear');
        }

        return 0;
    }

    /**
     * Collect explicitly requested resource types from command options.
     *
     * @return array<int, string>
     */
    protected function requestedTypes(): array
    {
        $selected = [];
        foreach (self::RESOURCE_TYPES as $type) {
            if ($this->option($type)) {
                $selected[] = $type;
            }
        }

        return $selected;
    }

    /**
     * Normalize an extension key or composer package name.
     *
     * @param string $extension Raw extension argument.
     *
     * @return string
     */
    protected function normalizeExtensionKey(string $extension): string
    {
        $key = strtolower(trim($extension));

        foreach (['laveroadmin/', 'lavero-admin-'] as $prefix) {
            if (str_starts_with($key, $prefix)) {
                $key = substr($key, strlen($prefix));
            }
        }

        return $key;
    }

    /**
     * Call `vendor:publish` for each resolved tag.
     *
     * @param array<int, string> $tags  Publish group tags.
     * @param bool               $force Whether to overwrite existing files.
     *
     * @return void
     */
    protected function publishTags(array $tags, bool $force): void
    {
        foreach ($tags as $tag) {
            $options = ['--tag' => $tag];
            if ($force) {
                $options['--force'] = true;
            }

            $this->call('vendor:publish', $options);
        }
    }
}
