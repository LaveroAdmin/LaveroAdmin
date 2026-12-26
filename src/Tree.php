<?php

namespace LaveroAdmin\Admin;

use Closure;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;
use LaveroAdmin\Admin\Tree\Tools;

class Tree implements Renderable
{
    /**
     * The items to display in the tree.
     *
     * @var array
     */
    protected $items = [];

    /**
     * The element ID to use for the tree.
     *
     * @var string
     */
    protected $elementId = 'tree-';

    /**
     * The model to use for the tree.
     *
     * @var Model The model to use for the tree
     */
    protected $model;

    /**
     * The query callback to use for the tree.
     *
     * @var \Closure The query callback to use for the tree
     */
    protected $queryCallback;

    /**
     * View of tree to render.
     *
     * @var string
     */
    protected $view = [
        'tree'   => 'admin::tree',
        'branch' => 'admin::tree.branch',
    ];

    /**
     * The callback to use for the tree.
     *
     * @var \Closure The callback to use for the tree
     */
    protected $callback;

    /**
     * The branch callback to use for the tree.
     *
     * @var null|\Closure The branch callback to use for the tree
     */
    protected $branchCallback = null;

    /**
     * Whether to use create for the tree.
     *
     * @var bool Whether to use create for the tree
     */
    public $useCreate = true;

    /**
     * Whether to use save for the tree.
     *
     * @var bool Whether to use save for the tree
     */
    public $useSave = true;

    /**
     * Whether to use refresh for the tree.
     *
     * @var bool Whether to use refresh for the tree
     */
    public $useRefresh = true;

    /**
     * The nestable options to use for the tree.
     *
     * @var array The nestable options to use for the tree
     */
    protected $nestableOptions = [];

    /**
     * Header tools.
     *
     * @var Tools
     */
    public $tools;

    /**
     * Menu constructor.
     *
     * @param Model|null $model The model to use for the tree
     * @param \Closure|null $callback The callback to use for the tree
     */
    public function __construct(?Model $model = null, ?\Closure $callback = null)
    {
        $this->model = $model;

        $this->path = \request()->getPathInfo();
        $this->elementId .= uniqid();

        $this->setupTools();

        if ($callback instanceof \Closure) {
            call_user_func($callback, $this);
        }

        $this->initBranchCallback();
    }

    /**
     * Setup tree tools.
     *
     * @return void
     */
    public function setupTools()
    {
        $this->tools = new Tools($this);
    }

    /**
     * Initialize branch callback.
     *
     * @return void
     */
    protected function initBranchCallback()
    {
        if (is_null($this->branchCallback)) {
            $this->branchCallback = function ($branch) {
                $key = $branch[$this->model->getKeyName()];
                $title = $branch[$this->model->getTitleColumn()];

                return "$key - $title";
            };
        }
    }

    /**
     * Set branch callback.
     *
     * @param \Closure $branchCallback
     *
     * @return $this
     */
    public function branch(\Closure $branchCallback)
    {
        $this->branchCallback = $branchCallback;

        return $this;
    }

    /**
     * Set query callback this tree.
     *
     * @param \Closure $callback The callback to use for the tree
     *
     * @return $this
     */
    public function query(\Closure $callback)
    {
        $this->queryCallback = $callback;

        return $this;
    }

    /**
     * Set nestable options.
     *
     * @param array $options The options to use for the tree
     *
     * @return $this
     */
    public function nestable($options = [])
    {
        $this->nestableOptions = array_merge($this->nestableOptions, $options);

        return $this;
    }

    /**
     * Disable create.
     *
     * @return void
     */
    public function disableCreate()
    {
        $this->useCreate = false;
    }

    /**
     * Disable save.
     *
     * @return void
     */
    public function disableSave()
    {
        $this->useSave = false;
    }

    /**
     * Disable refresh.
     *
     * @return void
     */
    public function disableRefresh()
    {
        $this->useRefresh = false;
    }

    /**
     * Save tree order from a input.
     *
     * @param string $serialize The serialized tree to save
     *
     * @return bool
     */
    public function saveOrder($serialize)
    {
        $tree = json_decode($serialize, true);

        if (json_last_error() != JSON_ERROR_NONE) {
            throw new \InvalidArgumentException(json_last_error_msg());
        }

        $this->model->saveOrder($tree);

        return true;
    }

    /**
     * Build tree grid scripts.
     *
     * @return string The script to build the tree
     */
    protected function script()
    {
        $nestableOptions = json_encode($this->nestableOptions);

        $url = url($this->path);

        return <<<SCRIPT
            admin.tree.init('{$this->elementId}','{$nestableOptions}','{$url}');
SCRIPT;
    }

    /**
     * Set view of tree.
     *
     * @param string $view The view to set
     *
     * @return void
     */
    public function setView($view)
    {
        $this->view = $view;
    }

    /**
     * Return all items of the tree.
     *
     * @return array The items of the tree
     */
    public function getItems()
    {
        return $this->model->withQuery($this->queryCallback)->toTree();
    }

    /**
     * Variables in tree template.
     *
     * @return array The variables for the tree
     */
    public function variables()
    {
        return [
            'id'         => $this->elementId,
            'tools'      => $this->tools->render(),
            'items'      => $this->getItems(),
            'useCreate'  => $this->useCreate,
            'useSave'    => $this->useSave,
            'useRefresh' => $this->useRefresh,
        ];
    }

    /**
     * Setup grid tools.
     *
     * @param Closure $callback The callback to use for the tools
     *
     * @return void
     */
    public function tools(Closure $callback)
    {
        call_user_func($callback, $this->tools);
    }

    /**
     * Render a tree.
     *
     * @return \Illuminate\Http\JsonResponse|string
     */
    public function render()
    {
        Admin::script($this->script());

        view()->share([
            'path'           => $this->path,
            'keyName'        => $this->model->getKeyName(),
            'branchView'     => $this->view['branch'],
            'branchCallback' => $this->branchCallback,
        ]);

        return view($this->view['tree'], $this->variables())->render();
    }

    /**
     * Get the string contents of the grid view.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->render();
    }
}
