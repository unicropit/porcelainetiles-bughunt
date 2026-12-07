<?php

namespace App\Mcp;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Runs an admin panel action (a controller method) as the connector's team member, with the
 * input a form would post. Validation, clean-up of HTML, uploads, emails and the audit log all
 * happen exactly as when someone clicks Save in the panel.
 */
class AdminCall
{
    private const FLASH = ['status', 'error', 'errors', 'sign_in_link', 'output'];

    /**
     * @param  class-string  $controller
     * @param  array<string, mixed>  $input  form fields; file fields hold UploadedFile objects
     * @param  array<string, mixed>  $parameters  route parameters (models) by name
     * @param  string  $httpMethod  GET for list and export actions (the input becomes the query string)
     * @return array{message: ?string, sign_in_link?: string, output?: string, response: Response}
     */
    public static function run(User $user, string $controller, string $method, array $input = [], array $parameters = [], string $httpMethod = 'POST'): array
    {
        $session = app('session.store');
        $session->forget(self::FLASH);
        $response = self::invoke($user, $controller, $method, $input, $parameters, $httpMethod);

        $response = $response instanceof Response ? $response : response($response);
        $errorBag = $session->get('errors');
        $errors = $errorBag instanceof ViewErrorBag ? $errorBag->getBag('default')->all() : [];
        $error = $session->get('error');
        $status = $session->get('status');
        $result = [
            'message' => $status,
            'sign_in_link' => $session->get('sign_in_link'),
            'output' => $session->get('output'),
        ];
        $session->forget(self::FLASH);

        // Some actions save part of the work and report the rest as errors (e.g. a few bad redirect lines).
        if (($errors || $error) && ! $status) {
            throw new ToolError(trim(implode(' ', array_filter([$error, implode(' ', $errors)]))));
        }
        if ($errors || $error) {
            $result['warnings'] = array_values(array_filter([$error, ...$errors]));
        }
        if ($response instanceof RedirectResponse) {
            $result['redirect'] = $response->getTargetUrl();
        }

        return array_filter($result, fn ($v) => $v !== null) + ['response' => $response];
    }

    /**
     * Data an admin screen would show (the view's variables), without rendering it. Used for
     * screens whose numbers are worked out in the controller (security checks, launch checklist).
     */
    public static function viewData(User $user, string $controller, string $method, array $query = [], array $parameters = []): array
    {
        $view = self::invoke($user, $controller, $method, $query, $parameters, 'GET');

        return $view instanceof \Illuminate\Contracts\View\View ? $view->getData() : [];
    }

    private static function invoke(User $user, string $controller, string $method, array $input, array $parameters, string $httpMethod): mixed
    {
        [$fields, $files] = self::split($input);

        $original = app('request');
        $request = Request::create(
            $original->getSchemeAndHttpHost().'/'.config('unicrop.admin_path').'/connector',
            $httpMethod,
            $fields,
            [],
            $files,
            ['REMOTE_ADDR' => $original->ip() ?: '127.0.0.1', 'HTTP_USER_AGENT' => 'AI assistant (MCP connector)'],
        );
        $request->setUserResolver(fn () => $user);
        $request->setLaravelSession(app('session.store'));

        app()->instance('request', $request);
        Auth::setUser($user);

        try {
            return app()->call([app($controller), $method], ['request' => $request] + $parameters);
        } catch (ValidationException $e) {
            $errors = $e->errors();
            throw new ToolError('The admin panel did not accept this: '.collect($errors)->flatten()->implode(' '), $errors);
        } catch (HttpExceptionInterface $e) {
            throw new ToolError($e->getMessage() ?: 'The admin panel refused this (HTTP '.$e->getStatusCode().').');
        } finally {
            app()->instance('request', $original);
        }
    }

    /**
     * Separates uploads from plain fields (Request::create keeps them in different bags).
     *
     * @return array{0: array, 1: array}
     */
    private static function split(array $input): array
    {
        $fields = [];
        $files = [];
        foreach ($input as $key => $value) {
            if ($value instanceof UploadedFile) {
                $files[$key] = $value;
            } elseif (is_array($value)) {
                [$f, $u] = self::split($value);
                if ($f !== [] || $u === []) {
                    $fields[$key] = $f;
                }
                if ($u !== []) {
                    $files[$key] = $u;
                }
            } else {
                $fields[$key] = $value;
            }
        }

        return [$fields, $files];
    }
}
