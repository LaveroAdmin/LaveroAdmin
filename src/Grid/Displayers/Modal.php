<?php

namespace LaveroAdmin\Admin\Grid\Displayers;

use Illuminate\Contracts\Support\Renderable;
use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Grid\Simple;
use LaveroAdmin\Admin\Support\HandleSignature;

class Modal extends AbstractDisplayer
{
    /**
     * @var string
     */
    protected $renderable;

    /**
     * @param int $multiple
     *
     * @return string
     */
    protected function getLoadUrl()
    {
        $renderable = str_replace('\\', '_', $this->renderable);
        $_sig = HandleSignature::sign('renderable', ['class' => $renderable]);

        return route('admin.handle-renderable', compact('renderable', '_sig'));
    }

    /**
     * @param \Closure|string $callback
     *
     * @return mixed|string
     */
    public function display($callback = null)
    {
        if (func_num_args() == 2) {
            list($title, $callback) = func_get_args();
        } elseif (func_num_args() == 1) {
            $title = $this->trans('title');
        }

        $html = '';

        if ($async = is_subclass_of($callback, Renderable::class)) {
            $this->renderable = $callback;
        } else {
            $html = call_user_func_array($callback->bindTo($this->row), [$this->row]);
        }

        return Admin::component('admin::components.column-modal', [
            'url'     => $this->getLoadUrl(),
            'async'   => $async,
            'grid'    => is_subclass_of($callback, Simple::class),
            'title'   => $title,
            'html'    => $html,
            'key'     => $this->getKey(),
            'value'   => $this->value,
            'name'    => $this->getKey().'-'.str_replace('.', '_', $this->getColumn()->getName()),
        ]);
    }
}
