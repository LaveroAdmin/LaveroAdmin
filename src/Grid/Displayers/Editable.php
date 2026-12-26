<?php

namespace LaveroAdmin\Admin\Grid\Displayers;

use Illuminate\Support\Arr;

class Editable extends AbstractDisplayer
{
    /**
     * @var array
     */
    protected $arguments = [];

    /**
     * Type of editable.
     *
     * @var string
     */
    protected $type = '';

    /**
     * Options of editable function.
     *
     * @var array
     */
    protected $options = [
        'emptytext'  => '<i class="icon-pencil"></i>',
    ];

    /**
     * @var array
     */
    protected $attributes = [];

    /**
     * Add options for editable.
     *
     * @param array $options
     */
    public function addOptions($options = [])
    {
        $this->options = array_merge($this->options, $options);
    }

    /**
     * Add attributes for editable.
     *
     * @param array $attributes
     */
    public function addAttributes($attributes = [])
    {
        $this->attributes = array_merge($this->attributes, $attributes);
    }

    /**
     * @param array $arguments
     */
    protected function buildEditableOptions(array $arguments = [])
    {
        $this->type = Arr::get($arguments, 0, 'text');

        if (method_exists($this, $this->type)) {
            call_user_func_array([$this, $this->type], array_slice($arguments, 1));
        }
    }

    /**
     * @return string
     */
    public function display()
    {
        $this->options['name'] = $this->getName();

        $this->buildEditableOptions(func_get_args());

        $class = '\LaveroAdmin\Admin\Grid\Displayers\\'.ucfirst($this->type);
        if (!class_exists($class) || !is_subclass_of($class, AbstractDisplayer::class)) {
            $class = Text::class;
        }

        /** @var AbstractDisplayer $displayer */
        $displayer = new $class($this->value, $this->grid, $this->column, $this->row);

        return $displayer->display();
    }
}
