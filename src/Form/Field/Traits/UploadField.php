<?php

namespace LaveroAdmin\Admin\Form\Field\Traits;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\File\UploadedFile;

trait UploadField
{
    /**
     * Upload directory.
     *
     * @var string
     */
    protected $directory = '';

    /**
     * File name.
     *
     * @var null
     */
    protected $name = null;

    /**
     * Storage instance.
     *
     * @var \Illuminate\Filesystem\Filesystem
     */
    protected $storage = '';

    /**
     * If use unique name to store upload file.
     *
     * @var bool
     */
    protected $useUniqueName = false;

    /**
     * If use sequence name to store upload file.
     *
     * @var bool
     */
    protected $useSequenceName = true;

    /**
     * Retain file when delete record from DB.
     *
     * @var bool
     */
    protected $retainable = false;

    /**
     * @var bool
     */
    protected $downloadable = true;

    /**
     * Configuration for setting up file actions for newly selected file thumbnails in the preview window.
     *
     * @var array
     */
    protected $fileActionSettings = [
        'showRemove' => false,
        'showDrag'   => false,
    ];

    /**
     * Controls the storage permission. Could be 'private' or 'public'.
     *
     * @var string
     */
    protected $storagePermission;

    /**
     * @var array
     */
    protected $fileTypes = [
        'image'      => '/^(gif|png|jpe?g|svg|webp|bpm|tiff)$/i',
        'html'       => '/^(htm|html)$/i',
        'word'       => '/^(doc|docx|rtf)$/i',
        'excel'      => '/^(xls|xlsx|csv)$/i',
        'powerpoint' => '/^(ppt|pptx|pps|potx)$/i',
        'text'       => '/^(txt|rtf|md|csv|nfo|ini|json|php|js|css|ts|sql)$/i',
        'video'      => '/^(og?|mp4|webm|mp?g|mov|3gp|avi|)$/i',
        'audio'      => '/^(og?|mp3|mp?g|wav)$/i',
        'pdf'        => '/^(pdf)$/i',
        'archive'    => '/^(zip|rar)$/i',
    ];

    /**
     * @var array
     */
    protected $fileTypesIcons = [
        'file'       => 'icon-file',
        'image'      => 'icon-file-image',
        'html'       => 'icon-file-code',
        'word'       => 'icon-file-word',
        'excel'      => 'icon-file-excel',
        'powerpoint' => 'icon-file-powerpoint',
        'text'       => 'icon-file-alt',
        'video'      => 'icon-file-video',
        'audio'      => 'icon-file-audio',
        'pdf'        => 'icon-file-pdf',
        'archive'    => 'icon-file-archive',
    ];

    /**
     * @var string
     */
    protected $pathColumn;

    /**
     * @var string
     */
    protected $sortColumn;

    /**
     * Initialize the storage instance.
     *
     * @return void.
     */
    protected function initStorage()
    {
        $this->disk(config('admin.upload.disk'));
    }

    /**
     * Set default options form image field.
     *
     * @return void
     */
    protected function setupDefaultOptions()
    {
        $defaults = [
            'retainable'     => false,
            'sortable'       => true,
            'download'       => true,
            'delete'         => true,
            'confirm_delete' => true,
        ];

        $this->options($defaults);
    }

    /**
     * Set preview options form image field.
     *
     * @return void
     */
    protected function setupPreviewOptions()
    {
        $initialPreviewConfig = $this->initialPreviewConfig();

        $this->options(compact('initialPreviewConfig'));
    }

    /**
     * @return array|bool
     */
    protected function guessPreviewType($file)
    {
        $filetype = 'other';
        $ext = strtok(strtolower(pathinfo($file, PATHINFO_EXTENSION)), '?');

        foreach ($this->fileTypes as $type => $pattern) {
            if (preg_match($pattern, $ext) === 1) {
                $filetype = $type;
                break;
            }
        }

        $extra = [
            'type' => $filetype,
            'icon' => $this->fileTypesIcons[$filetype],
        ];

        if ($filetype == 'video') {
            $extra['filetype'] = "video/{$ext}";
        }

        if ($filetype == 'audio') {
            $extra['filetype'] = "audio/{$ext}";
        }

        if ($this->downloadable) {
            $extra['downloadUrl'] = $this->objectUrl($file);
        }

        return $extra;
    }

    /**
     * Indicates if the underlying field is downloadable.
     *
     * @param bool $downloadable
     *
     * @return $this
     */
    public function downloadable($downloadable = true)
    {
        $this->options['download'] = $downloadable;

        return $this;
    }

    /**
     * Allow use to remove file.
     *
     * @return $this
     */
    public function removable($removable = true)
    {
        $this->options['delete'] = $removable;

        return $this;
    }

    /**
     * Disable upload.
     *
     * @return $this
     */
    public function disableUpload()
    {
        $this->attribute('disabled', true);

        return $this;
    }

    /**
     * Indicates if the underlying field is retainable.
     *
     * @return $this
     */
    public function retainable($retainable = true)
    {
        if (!empty($this->picker) && $retainable == false) {
            throw new \InvalidArgumentException(
                'retainable can not be set to false when using pick()'
            );
        }
        $this->options['retainable'] = $retainable; // for js
        $this->retainable = $retainable;            // for form save

        return $this;
    }

    /**
     * Set options for file-upload plugin.
     *
     * @param array $options
     *
     * @return $this
     */
    public function options($options = [])
    {
        $this->options = array_merge($options, $this->options);

        return $this;
    }

    /**
     * Set disk for storage.
     *
     * @param string $disk Disks defined in `config/filesystems.php`.
     *
     * @return $this
     * @throws \Exception
     *
     */
    public function disk($disk)
    {
        try {
            $this->storage = Storage::disk($disk);
        }
        catch (\Exception $exception) {
            if (!array_key_exists($disk, config('filesystems.disks'))) {
                admin_error(
                    'Config error.',
                    "Disk [$disk] not configured, please add a disk config in `config/filesystems.php`."
                );

                return $this;
            }

            throw $exception;
        }

        return $this;
    }

    /**
     * Specify the directory and name for upload file.
     *
     * @param string      $directory
     * @param null|string $name
     *
     * @return $this
     */
    public function move($directory, $name = null)
    {
        $this->dir($directory);

        $this->name($name);

        return $this;
    }

    /**
     * Specify the directory upload file.
     *
     * @param string $dir
     *
     * @return $this
     */
    public function dir($dir)
    {
        if ($dir) {
            $this->directory = $dir;
        }

        return $this;
    }

    /**
     * Set name of store name.
     *
     * @param string|callable $name
     *
     * @return $this
     */
    public function name($name)
    {
        if ($name) {
            $this->name = $name;
        }

        return $this;
    }

    /**
     * Use unique name for store upload file.
     *
     * @return $this
     */
    public function uniqueName()
    {
        $this->useUniqueName = true;

        return $this;
    }

    /**
     * Use sequence name for store upload file.
     *
     * @return $this
     */
    public function sequenceName()
    {
        $this->useSequenceName = true;

        return $this;
    }

    /**
     * Get store name of upload file.
     *
     * @param UploadedFile $file
     *
     * @return string
     */
    protected function getStoreName(UploadedFile $file)
    {
        if ($this->useUniqueName) {
            return $this->generateUniqueName($file);
        }

        if ($this->useSequenceName) {
            return $this->generateSequenceName($file);
        }

        if ($this->name instanceof \Closure) {
            return $this->name->call($this, $file);
        }

        if (is_string($this->name)) {
            return $this->name;
        }

        return $file->getClientOriginalName();
    }

    /**
     * Get directory for store file.
     *
     * @return mixed|string
     */
    public function getDirectory()
    {
        if ($this->directory instanceof \Closure) {
            return call_user_func($this->directory, $this->form);
        }

        return $this->directory ?: $this->defaultDirectory();
    }

    /**
     * Set path column in has-many related model.
     *
     * @param string $column
     *
     * @return $this
     */
    public function pathColumn($column = 'path')
    {
        $this->pathColumn = $column;

        return $this;
    }

    /**
     * Set path column in has-many related model.
     *
     * @param string $column
     *
     * @return $this
     */
    public function sortColumn($column = 'order')
    {
        $this->sortColumn = $column;

        return $this;
    }

    /**
     * Default list of denied executable or active-content file extensions.
     *
     * @var array<int, string>
     */
    protected static array $defaultDeniedExtensions = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        'htaccess', 'htpasswd', 'shtml', 'cgi', 'pl', 'py', 'sh', 'bash',
        'exe', 'bat', 'cmd', 'com', 'js', 'mjs', 'html', 'htm', 'xhtml',
        'svgz', 'jsp', 'asp', 'aspx',
    ];

    /**
     * Return denied upload extensions from config or defaults.
     *
     * @return array<int, string>
     */
    public static function getDeniedExtensions(): array
    {
        $configured = function_exists('config') ? config('admin.upload.denied_extensions') : null;
        $list = is_array($configured) ? $configured : static::$defaultDeniedExtensions;

        return array_values(array_unique(array_map(function ($ext) {
            return strtolower(ltrim(trim((string) $ext), '.'));
        }, $list)));
    }

    /**
     * Check whether an uploaded file has a safe extension and MIME type.
     *
     * @param UploadedFile $file Uploaded file instance.
     *
     * @return bool
     */
    public function isSafeUploadedFile(UploadedFile $file): bool
    {
        $denied = static::getDeniedExtensions();
        $clientName = strtolower(basename((string) $file->getClientOriginalName()));
        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        $guessedExt = strtolower((string) ($file->guessExtension() ?: ''));

        if ($clientName === '.htaccess' || $clientName === '.htpasswd') {
            return false;
        }

        if ($clientExt !== '' && in_array($clientExt, $denied, true)) {
            return false;
        }

        if ($guessedExt !== '' && in_array($guessedExt, $denied, true)) {
            return false;
        }

        return true;
    }

    /**
     * Reject unsafe uploaded files before storing them to disk.
     *
     * @param UploadedFile $file Uploaded file instance.
     *
     * @return void
     *
     * @throws \InvalidArgumentException When the uploaded file type is disallowed.
     */
    protected function assertSafeUploadedFile(UploadedFile $file): void
    {
        if (!$this->isSafeUploadedFile($file)) {
            throw new \InvalidArgumentException('The uploaded file type is not allowed.');
        }
    }

    /**
     * Upload file and delete original file.
     *
     * @param UploadedFile $file
     *
     * @return mixed
     */
    protected function upload(UploadedFile $file)
    {
        $this->assertSafeUploadedFile($file);
        $this->sanitizeSvg($file);
        $this->name = $this->sanitizeStoredFilename($this->name ?: $file->getClientOriginalName(), $file);
        $this->renameIfExists($file);

        if (!is_null($this->storagePermission)) {
            return $this->storage->putFileAs($this->getDirectory(), $file, $this->name, $this->storagePermission);
        }

        return $this->storage->putFileAs($this->getDirectory(), $file, $this->name);
    }

    /**
     * Sanitize a stored filename to prevent path traversal and control characters.
     *
     * @param string       $filename Candidate stored filename.
     * @param UploadedFile $file     Uploaded file instance.
     *
     * @return string
     */
    protected function sanitizeStoredFilename(string $filename, UploadedFile $file): string
    {
        $clean = str_replace(["\0", '\\', '/'], '', $filename);
        $clean = basename($clean);
        $clean = preg_replace('/[\x00-\x1F\x7F]+/', '', $clean) ?? '';
        $clean = ltrim($clean, '.');

        if ($clean === '') {
            return $this->generateUniqueName($file);
        }

        return $clean;
    }

    /**
     * Sanitize SVG files using a DOMDocument allowlist to prevent stored XSS attacks.
     *
     * @param UploadedFile $file
     * @return void
     */
    protected function sanitizeSvg(UploadedFile $file)
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType() ?: '';

        if ($extension !== 'svg' && strpos($mime, 'svg') === false) {
            return;
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !file_exists($realPath)) {
            return;
        }

        $content = file_get_contents($realPath);
        if ($content === false) {
            return;
        }

        $sanitized = static::sanitizeSvgContent($content);
        file_put_contents($realPath, $sanitized);
    }

    /**
     * Sanitize raw SVG markup using a strict DOMDocument tag and attribute allowlist.
     *
     * @param string $content Raw SVG XML content.
     *
     * @return string
     */
    public static function sanitizeSvgContent(string $content): string
    {
        // Strip DOCTYPE (including optional internal subset) and ENTITY declarations to prevent XXE / entity expansion.
        $content = preg_replace('/<!DOCTYPE\b[^>]*\[[\s\S]*?\]\s*>/i', '', $content) ?? $content;
        $content = preg_replace('/<!DOCTYPE\b[^>]*>/i', '', $content) ?? $content;
        $content = preg_replace('/<!ENTITY\b[^>]*>/i', '', $content) ?? $content;

        if (!class_exists(\DOMDocument::class)) {
            return '';
        }

        $allowedTags = [
            'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc',
            'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon',
            'text', 'tspan', 'textPath', 'linearGradient', 'radialGradient', 'stop',
            'clipPath', 'mask', 'pattern', 'filter', 'feGaussianBlur', 'feOffset',
            'feBlend', 'feColorMatrix', 'feMerge', 'feMergeNode', 'feFlood',
            'feComposite', 'marker', 'metadata', 'switch',
        ];
        $allowedTagsLower = array_map('strtolower', $allowedTags);

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        if (!$loaded || !$doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
            return '';
        }

        $toRemove = [];
        $xpath = new \DOMXPath($doc);
        $nodes = $xpath->query('//*');

        if ($nodes !== false) {
            foreach ($nodes as $node) {
                if (!($node instanceof \DOMElement)) {
                    continue;
                }

                $tag = strtolower($node->localName);
                if (!in_array($tag, $allowedTagsLower, true)) {
                    $toRemove[] = $node;
                    continue;
                }

                if ($node->hasAttributes()) {
                    $attrsToRemove = [];
                    foreach ($node->attributes as $attr) {
                        $attrName = strtolower($attr->name);
                        $localAttr = strtolower($attr->localName);
                        $attrValue = trim($attr->value);
                        $decodedValue = strtolower(html_entity_decode(preg_replace('/\s+/', '', $attrValue) ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                        if (strpos($localAttr, 'on') === 0) {
                            $attrsToRemove[] = $attr->name;
                            continue;
                        }

                        if ($localAttr === 'href' || $attrName === 'xlink:href') {
                            if (preg_match('/\A(?:javascript|vbscript|data):/i', $decodedValue)) {
                                $attrsToRemove[] = $attr->name;
                                continue;
                            }
                            if ($tag === 'use' && preg_match('/\A(?:https?:)?\/\//i', $decodedValue)) {
                                $attrsToRemove[] = $attr->name;
                                continue;
                            }
                        }

                        if ($localAttr === 'style') {
                            if (preg_match('/(?:expression\s*\(|javascript:|vbscript:|@import|url\s*\(\s*["\']?\s*(?:https?:|data:|javascript:))/i', $decodedValue)) {
                                $attrsToRemove[] = $attr->name;
                                continue;
                            }
                        }

                        if (preg_match('/(?:javascript|vbscript):/i', $decodedValue)) {
                            $attrsToRemove[] = $attr->name;
                        }
                    }

                    foreach ($attrsToRemove as $attrName) {
                        $node->removeAttribute($attrName);
                    }
                }
            }
        }

        foreach ($toRemove as $node) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }

        $saved = $doc->saveXML($doc->documentElement);

        return is_string($saved) ? $saved : '';
    }

    /**
     * If name already exists, rename it.
     *
     * @param $file
     *
     * @return void
     */
    public function renameIfExists(UploadedFile $file)
    {
        if ($this->storage->exists("{$this->getDirectory()}/$this->name")) {
            $this->name = $this->generateUniqueName($file);
        }
    }

    /**
     * Get file visit url.
     *
     * @param $path
     *
     * @return string
     */
    public function objectUrl($path)
    {
        if ($this->pathColumn && is_array($path)) {
            $path = Arr::get($path, $this->pathColumn);
        }

        if (URL::isValidUrl($path)) {
            return $path;
        }

        if ($this->storage) {
            return $this->storage->url($path);
        }

        return Storage::disk(config('admin.upload.disk'))->url($path);
    }

    /**
     * Get file path from url.
     *
     * @param $url
     *
     * @return string
     */
    public function objectPath($url)
    {
        if (URL::isValidUrl($url)) {
            $storage_url = $this->storage->url('');

            return str_replace($storage_url, '', $url);
        }

        return $url;
    }

    /**
     * Get the storage url.
     *
     * @return string
     */
    public function storageUrl()
    {
        return $this->storage->url('');
    }

    /**
     * Generate a unique name for uploaded file.
     *
     * @param UploadedFile $file
     *
     * @return string
     */
    protected function generateUniqueName(UploadedFile $file)
    {
        $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $file->getClientOriginalExtension()) ?? '');

        return md5(uniqid('', true)) . ($ext !== '' ? '.' . $ext : '');
    }

    /**
     * Generate a sequence name for uploaded file.
     *
     * @param UploadedFile $file
     *
     * @return string
     */
    protected function generateSequenceName(UploadedFile $file)
    {
        $index = 1;
        $extension = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $file->getClientOriginalExtension()) ?? '');
        $originalName = $this->sanitizeStoredFilename((string) $file->getClientOriginalName(), $file);
        $original = $extension !== ''
            ? preg_replace('/\.' . preg_quote($extension, '/') . '$/i', '', $originalName)
            : $originalName;

        if (!$this->storage->exists($this->getDirectory() . '/' . $originalName)) {
            return $originalName;
        }

        $new = $extension !== '' ? sprintf('%s_%s.%s', $original, $index, $extension) : sprintf('%s_%s', $original, $index);

        while ($this->storage->exists("{$this->getDirectory()}/$new")) {
            $index++;
            $new = $extension !== '' ? sprintf('%s_%s.%s', $original, $index, $extension) : sprintf('%s_%s', $original, $index);
        }

        return $new;
    }

    /**
     * Destroy original files.
     *
     * @return void.
     */
    public function destroy()
    {
        if ($this->retainable) {
            return;
        }

        if (method_exists($this, 'destroyThumbnail')) {
            $delete_all = true;
            $this->destroyThumbnail($delete_all);
        }

        if (!empty($this->original) && $this->storage->exists($this->original)) {
            $this->storage->delete($this->original);
        }
    }

    /**
     * Set file permission when stored into storage.
     *
     * @param string $permission
     *
     * @return $this
     */
    public function storagePermission($permission)
    {
        $this->storagePermission = $permission;

        return $this;
    }
}
