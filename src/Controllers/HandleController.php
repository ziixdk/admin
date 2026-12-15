<?php

namespace ZiiX\Admin\Controllers;

use Exception;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Throwable;
use ZiiX\Admin\Actions\Action;
use ZiiX\Admin\Actions\GridAction;
use ZiiX\Admin\Actions\Response;
use ZiiX\Admin\Actions\RowAction;
use ZiiX\Admin\Auth\HandleSignature;
use ZiiX\Admin\Grid\Selectable;
use ZiiX\Admin\Widgets\Form;

class HandleController extends Controller
{
    /**
     * @param Request $request
     *
     * @return $this|mixed
     */
    public function handleForm(Request $request)
    {
        if (!HandleSignature::valid('form', $request->get('_form_'), [], $request->get('_sig_'))) {
            abort(403, __('admin.deny'));
        }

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
            throw new Exception('Invalid form request.');
        }

        $formClass = $request->get('_form_');

        if (!class_exists($formClass) || !is_subclass_of($formClass, Form::class)) {
            throw new Exception("Form [{$formClass}] does not exist.");
        }

        /** @var Form $form */
        $form = app($formClass);

        if (!method_exists($form, 'handle')) {
            throw new Exception("Form method {$formClass}::handle() does not exist.");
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
        $signed = HandleSignature::valid(
            'action',
            $request->get('_action'),
            [(string) $request->get('_model', '')],
            $request->get('_sig')
        );
        if (!$signed) {
            return (new Response())->toastr()->error(__('admin.deny'))->send();
        }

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
        } catch (Throwable $exception) {
            // Throwable rather than Exception: a TypeError or any other Error
            // used to escape this and leave the browser with a bare 500, which
            // the grid shows as nothing happening at all.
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
            throw new Exception('Invalid action request.');
        }

        $actionClass = str_replace('_', '\\', $request->get('_action'));

        if (!class_exists($actionClass) || !is_subclass_of($actionClass, Action::class)) {
            throw new Exception("Action [{$actionClass}] does not exist.");
        }

        // A grid action loads its row from the model the request names. Only a
        // model will do - the class name used to be taken as it came.
        $modelClass = str_replace('_', '\\', (string) $request->get('_model', ''));
        if ($modelClass !== '' && !is_subclass_of($modelClass, Model::class)) {
            throw new Exception('Invalid action request.');
        }

        /** @var GridAction $form */
        $action = app($actionClass);

        if (!method_exists($action, 'handle')) {
            throw new Exception("Action method {$actionClass}::handle() does not exist.");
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
        $class = $request->get('selectable');
        $args = HandleSignature::normalizeArgs((array) $request->get('args', []));

        if (!HandleSignature::valid('selectable', $class, $args, $request->get('_sig'))) {
            abort(403, __('admin.deny'));
        }

        $class = str_replace('_', '\\', $class);

        if (class_exists($class) && is_subclass_of($class, Selectable::class)) {
            /** @var \ZiiX\Admin\Grid\Selectable $selectable */
            $selectable = new $class(...array_values($args));

            return $selectable->render();
        }

        abort(404);
    }

    /**
     * @param Request $request
     *
     * @return mixed|string|string[]
     */
    public function handleRenderable(Request $request)
    {
        $class = $request->get('renderable');
        $key = $request->get('key');

        if (!HandleSignature::valid('renderable', $class, [], $request->get('_sig'))) {
            abort(403, __('admin.deny'));
        }

        $class = str_replace('_', '\\', $class);

        if (class_exists($class) && is_subclass_of($class, Renderable::class)) {
            /** @var Renderable $selectable */
            $renderable = new $class();

            return $renderable->render($key);
        }

        abort(404);
    }
}
