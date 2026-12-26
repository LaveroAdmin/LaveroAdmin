<?php

namespace LaveroAdmin\Admin\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class BatchAction extends GridAction
{
    /**
     * @var string
     */
    public $selectorPrefix = '.grid-batch-action-';

    /**
     * @var int
     */
    protected $id;

    /**
     * @var string
     */
    protected $resource;

    /**
     * @var Grid
     */
    protected $grid;

    public $icon = 'icon-file';

    /**
     * @param $id
     */
    public function setId($id)
    {
        $this->id = $id;
    }

    /**
     * @return string
     */
    public function getToken()
    {
        return csrf_token();
    }

    /**
     * @param Request $request
     *
     * @return mixed
     */
    public function retrieveModel(Request $request)
    {
        if (!$key = $request->input('_key')) {
            return false;
        }

        $rawModel = $request->get('_model');
        if (!is_string($rawModel) || $rawModel === '') {
            abort(400, 'Invalid model parameter.');
        }

        $modelClass = str_replace('_', '\\', $rawModel);
        if (!class_exists($modelClass) || !is_subclass_of($modelClass, Model::class)) {
            abort(403, 'Invalid model class.');
        }

        if (is_string($key)) {
            $key = explode(',', $key);
        }

        if ($this->modelUseSoftDeletes($modelClass)) {
            return $modelClass::withTrashed()->findOrFail($key);
        }

        return $modelClass::findOrFail($key);
    }

    /**
     * @return string
     */
    public function render()
    {
        $this->addScript();

        $modalId = '';
        if ($this->interactor instanceof Interactor\Form) {
            $modalId = $this->interactor->getModalId();

            if ($content = $this->html()) {
                return $this->interactor->addElementAttr($content, $this->selector);
            }
        }

        $icon = $this->getIcon();
        $shortClassName = (new \ReflectionClass($this))->getShortName();
        $modalId = $modalId ? "modal='{$modalId}'" : '';

        return "<a href='javascript:void(0);' class='{$this->getElementClass(false)} dropdown-item batch-action {$shortClassName}' {$modalId}>
            {$icon}{$this->name()}
            </a>";
    }
}
