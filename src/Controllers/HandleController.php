<?php

namespace AliAkel\Admin\Controllers;

use AliAkel\Admin\Actions\Action;
use AliAkel\Admin\Actions\GridAction;
use AliAkel\Admin\Actions\Response;
use AliAkel\Admin\Actions\RowAction;
use AliAkel\Admin\Grid\Selectable;
use AliAkel\Admin\Widgets\Form;
use Exception;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use ReflectionClass;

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
        $formClass = $this->allowedClass($request->get('_form_'), Form::class);

        /** @var Form $form */
        return app($formClass);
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
        $actionClass = $this->allowedClass(str_replace('_', '\\', (string) $request->get('_action')), Action::class);

        /** @var Action $action */
        return app($actionClass);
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
     * @return mixed
     */
    public function handleSelectable(Request $request)
    {
        $class = $this->allowedClass(str_replace('_', '\\', (string) $request->get('selectable')), Selectable::class);

        // Selectable::__construct($multiple = false, $key = ''): only scalar values are passed on.
        $args = $request->get('args', []);
        if (!is_array($args)) {
            abort(404);
        }
        $args = array_slice(array_values($args), 0, 2);
        foreach ($args as $arg) {
            if (!is_scalar($arg) && $arg !== null) {
                abort(404);
            }
        }

        /** @var Selectable $selectable */
        $selectable = new $class(...$args);

        return $selectable->render();
    }

    /**
     * @param Request $request
     *
     * @return mixed
     */
    public function handleRenderable(Request $request)
    {
        $class = $this->allowedClass(str_replace('_', '\\', (string) $request->get('renderable')), Renderable::class);

        /** @var Renderable $renderable */
        $renderable = new $class();

        return $renderable->render($request->get('key'));
    }

    /**
     * The class name comes from the request: only accept an existing, instantiable subclass of the
     * expected type (and, when config admin.handle.allowed is set, one of the listed classes or
     * namespaces). Anything else is a 404; the input is never echoed back.
     *
     * @param mixed  $class
     * @param string $expected
     *
     * @return string
     */
    protected function allowedClass($class, string $expected): string
    {
        if (!is_string($class) || $class === '' || !preg_match('/^\\\\?[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $class)) {
            abort(404);
        }
        $class = ltrim($class, '\\');

        if (!class_exists($class) || !is_subclass_of($class, $expected) || !(new ReflectionClass($class))->isInstantiable()) {
            abort(404);
        }

        // Laravel/Symfony classes also implement Renderable; they are never admin renderables.
        if ($expected === Renderable::class && Str::startsWith($class, ['Illuminate\\', 'Laravel\\', 'Symfony\\'])) {
            abort(404);
        }

        $allowed = (array) config('admin.handle.allowed', []);
        if ($allowed !== [] && !collect($allowed)->contains(function ($entry) use ($class) {
            $entry = ltrim((string) $entry, '\\');

            return $class === $entry || (Str::endsWith($entry, '\\') && Str::startsWith($class, $entry));
        })) {
            abort(404);
        }

        return $class;
    }
}
