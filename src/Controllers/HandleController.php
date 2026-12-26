<?php

namespace LaveroAdmin\Admin\Controllers;

use Exception;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use LaveroAdmin\Admin\Actions\Action;
use LaveroAdmin\Admin\Actions\GridAction;
use LaveroAdmin\Admin\Actions\Response;
use LaveroAdmin\Admin\Actions\RowAction;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Grid\Selectable;
use LaveroAdmin\Admin\Support\HandleSignature;
use LaveroAdmin\Admin\Widgets\Form;

class HandleController extends Controller
{
    /**
     * @param Request $request
     *
     * @return $this|mixed
     */
    public function handleForm(Request $request)
    {
        $form = $this->resolveForm($request);

        if ($errors = $form->validate($request)) {
            return back()->withInput()->withErrors($errors);
        }

        return $form->sanitize()->handle($request);
    }

    /**
     * @param Request $request
     *
     * @throws Exception
     *
     * @return Form
     */
    protected function resolveForm(Request $request)
    {
        if (!$request->has('_form_')) {
            abort(400, 'Invalid form request.');
        }

        $formClass = $request->input('_form_');
        if (!is_string($formClass) || $formClass === '') {
            abort(400, 'Invalid form request.');
        }

        $signature = $request->input('_form_sig_');
        if (!HandleSignature::verify('form', ['class' => $formClass], is_string($signature) ? $signature : null)) {
            abort(403, 'Invalid form signature.');
        }

        if (!class_exists($formClass) || !is_subclass_of($formClass, Form::class)) {
            abort(404, 'Form not found.');
        }

        /** @var Form $form */
        $form = app($formClass);

        if (!method_exists($form, 'handle')) {
            abort(404, 'Form handler not found.');
        }

        if (method_exists($form, 'authorize') && !$form->authorize($request)) {
            abort(403, trans('admin.deny'));
        }

        if (property_exists($form, 'permission') && !empty($form->permission)) {
            $user = Admin::user();
            if ($user && !$user->can($form->permission)) {
                abort(403, trans('admin.deny'));
            }
        }

        return $form;
    }

    /**
     * @param Request $request
     *
     * @return $this|\Illuminate\Http\JsonResponse
     */
    public function handleAction(Request $request)
    {
        $action = $this->resolveActionInstance($request);

        $model = null;
        $arguments = [];

        if ($action instanceof GridAction) {
            $model = $action->retrieveModel($request);
            $arguments[] = $model;
        }

        if (!$action->passesAuthorization($model)) {
            return $action->failedAuthorization();
        }

        if ($action instanceof RowAction) {
            $action->setRow($model);
        }

        try {
            $response = $action->validate($request)->handle(
                ...$this->resolveActionArgs($request, ...$arguments)
            );
        } catch (Exception $exception) {
            return Response::withException($exception)->send();
        }

        if ($response instanceof Response) {
            return $response->send();
        }
    }

    /**
     * @param Request $request
     *
     * @throws Exception
     *
     * @return Action
     */
    protected function resolveActionInstance(Request $request)
    {
        if (!$request->has('_action')) {
            abort(400, 'Invalid action request.');
        }

        $rawAction = $request->input('_action');
        if (!is_string($rawAction) || $rawAction === '') {
            abort(400, 'Invalid action request.');
        }

        $rawModel = $request->input('_model', '');
        $rawModel = is_string($rawModel) ? $rawModel : '';

        $signature = $request->input('_action_sig');
        if (!HandleSignature::verify('action', ['action' => $rawAction, 'model' => $rawModel], is_string($signature) ? $signature : null)) {
            abort(403, 'Invalid action signature.');
        }

        $actionClass = str_replace('_', '\\', $rawAction);

        if (!class_exists($actionClass) || !is_subclass_of($actionClass, Action::class)) {
            abort(404, 'Action not found.');
        }

        /** @var Action $action */
        $action = app($actionClass);

        if (!method_exists($action, 'handle')) {
            abort(404, 'Action handler not found.');
        }

        return $action;
    }

    /**
     * @param Request               $request
     * @param Model|Collection|bool $model
     *
     * @return array
     */
    protected function resolveActionArgs(Request $request, $model = null)
    {
        $args = [$request];

        if (!empty($model)) {
            array_unshift($args, $model);
        }

        return $args;
    }

    /**
     * @param Request $request
     *
     * @return mixed|string|string[]
     */
    public function handleSelectable(Request $request)
    {
        $rawClass = $request->get('selectable', '');
        $args = $request->get('args', []);
        if (!is_string($rawClass) || $rawClass === '' || !is_array($args)) {
            abort(400, 'Invalid selectable request.');
        }

        $args = array_values($args);
        $signature = $request->input('_sig');
        if (!HandleSignature::verify('selectable', ['class' => $rawClass, 'args' => $args], is_string($signature) ? $signature : null)) {
            abort(403, 'Invalid selectable signature.');
        }

        $class = str_replace('_', '\\', $rawClass);

        if (!class_exists($class) || !is_subclass_of($class, Selectable::class)) {
            abort(404, 'Selectable not found.');
        }

        /** @var Selectable $selectable */
        $selectable = new $class(...$args);

        return $selectable->render();
    }

    /**
     * @param Request $request
     *
     * @return mixed|string|string[]
     */
    public function handleRenderable(Request $request)
    {
        $rawClass = $request->get('renderable', '');
        $key = $request->get('key');
        if (!is_string($rawClass) || $rawClass === '') {
            abort(400, 'Invalid renderable request.');
        }

        $signature = $request->input('_sig');
        if (!HandleSignature::verify('renderable', ['class' => $rawClass], is_string($signature) ? $signature : null)) {
            abort(403, 'Invalid renderable signature.');
        }

        $class = str_replace('_', '\\', $rawClass);

        if (!class_exists($class) || !is_subclass_of($class, Renderable::class)) {
            abort(404, 'Renderable not found.');
        }

        /** @var Renderable $renderable */
        $renderable = new $class();

        return $renderable->render($key);
    }
}
