<?php

namespace LaveroAdmin\Admin\Show;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Collection;
use LaveroAdmin\Admin\Show;

class Panel implements Renderable
{
    /**
     * The view to be rendered.
     *
     * @var string
     */
    protected $view = 'admin::show.panel';

    /**
     * The fields that this panel holds.
     *
     * @var Collection
     */
    protected $fields;

    /**
     * Variables in the view.
     *
     * @var array
     */
    protected $data;

    /**
     * Parent show instance.
     *
     * @var Show
     */
    protected $parent;

    /**
     * Panel constructor.
     */
    public function __construct(Show $show)
    {
        $this->parent = $show;

        $this->initData();
    }

    /**
     * Initialize view data.
     */
    protected function initData()
    {
        $this->data = [
            'fields' => new Collection(),
            'tools'  => new Tools($this),
            'style'  => 'none',
            'title'  => trans('admin.detail'),
        ];
    }

    /**
     * Set parent container.
     *
     * @param Show $show
     *
     * @return $this
     */
    public function setParent(Show $show)
    {
        $this->parent = $show;

        return $this;
    }

    /**
     * Get parent container.
     *
     * @return Show
     */
    public function getParent()
    {
        return $this->parent;
    }

    /**
     * Set style for this panel.
     *
     * @param string $style
     *
     * @return $this
     */
    public function style($style = 'info')
    {
        $this->data['style'] = $style;

        return $this;
    }

    /**
     * Set title for this panel.
     *
     * @param string $title
     *
     * @return $this
     */
    public function title($title)
    {
        $this->data['title'] = $title;

        return $this;
    }

    /**
     * Set view for this panel to render.
     *
     * @param string $view
     *
     * @return $this
     */
    public function view($view)
    {
        $this->view = $view;

        return $this;
    }

    /**
     * Build panel tools.
     *
     * @param $callable
     */
    public function tools($callable)
    {
        call_user_func($callable, $this->data['tools']);
    }

    /**
     * Fill fields to panel.
     *
     * @param []Field $fields
     *
     * @return $this
     */
    public function fill($fields)
    {
        $this->data['fields'] = $fields;

        return $this;
    }

    /**
     * Register a panel to render at the top of the show card.
     *
     * @param string|\Closure|\Illuminate\Contracts\Support\Renderable|\Illuminate\Contracts\Support\Htmlable $content
     * @param array<string, mixed>                                                                              $options
     *
     * @return $this
     */
    public function topPanel($content, array $options = [])
    {
        $this->parent->topPanel($content, $options);

        return $this;
    }

    /**
     * Register a panel to render at the bottom of the show card.
     *
     * @param string|\Closure|\Illuminate\Contracts\Support\Renderable|\Illuminate\Contracts\Support\Htmlable $content
     * @param array<string, mixed>                                                                              $options
     *
     * @return $this
     */
    public function bottomPanel($content, array $options = [])
    {
        $this->parent->bottomPanel($content, $options);

        return $this;
    }

    /**
     * Render this panel.
     *
     * @return string
     */
    public function render()
    {
        $data = array_merge($this->data, [
            'topPanels'    => $this->parent->renderTopPanels(),
            'bottomPanels' => $this->parent->renderBottomPanels(),
        ]);

        return view($this->view, $data)->render();
    }
}
