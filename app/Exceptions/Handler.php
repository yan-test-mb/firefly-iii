<?php

/**
 * Handler.php
 * Copyright (c) 2019 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace FireflyIII\Exceptions;

use Brick\Math\Exception\NumberFormatException;
use Carbon\Carbon;
use ErrorException;
use FireflyIII\Jobs\MailError;
use FireflyIII\Support\Facades\Steam;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException as LaravelValidationException;
use Laravel\Passport\Exceptions\OAuthServerException as LaravelOAuthException;
use League\OAuth2\Server\Exception\OAuthServerException;
use Override;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

use function Safe\json_encode;
use function Safe\parse_url;

// temp

/**
 * Class Handler
 */
final class Handler extends ExceptionHandler
{
    public static ?Throwable $lastError = null;

    /**
     * @var array<int, class-string<Throwable>>
     */
    #[Override]
    protected $dontReport               = [
        AuthenticationException::class,
        LaravelValidationException::class,
        NotFoundHttpException::class,
        ModelNotFoundException::class,
        GoneHttpException::class,
        OAuthServerException::class,
        LaravelOAuthException::class,
        TokenMismatchException::class,
        HttpException::class,
        SuspiciousOperationException::class,
        BadHttpHeaderException::class,
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    #[Override]
    public function register(): void {}

    /**
     * Render an exception into an HTTP response. It's complex but lucky for us, we never use it because
     * Firefly III never crashes.
     *
     * @param Request $request
     *
     * @throws Throwable
     *
     * @SuppressWarnings("PHPMD.NPathComplexity")
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     */
    #[Override]
    public function render($request, Throwable $caughtException): Response
    {
        $expectsJson = $request->expectsJson();

        Log::debug('Now in Handler::render()');

        if ($caughtException instanceof LaravelValidationException && $expectsJson) {
            // ignore it: controller will handle it.

            Log::debug(sprintf('Return to parent to handle LaravelValidationException(%d)', $caughtException->status));

            return parent::render($request, $caughtException);
        }
        if ($caughtException instanceof NotFoundHttpException && $expectsJson) {
            // JSON error:
            Log::debug('Return JSON not found error.');

            return response()->json(['message' => 'Resource not found', 'exception' => 'NotFoundHttpException'], 404);
        }

        if ($caughtException instanceof AuthorizationException && $expectsJson) {
            // somehow Laravel handler does not catch this:
            Log::debug('Return JSON unauthorized error.');

            return response()->json(['message' => $caughtException->getMessage(), 'exception' => 'AuthorizationException'], 401);
        }

        if ($caughtException instanceof AuthenticationException && $expectsJson) {
            // somehow Laravel handler does not catch this:
            Log::debug('Return JSON unauthenticated error.');

            return response()->json(['message' => $caughtException->getMessage(), 'exception' => 'AuthenticationException'], 401);
        }

        if ($caughtException instanceof OAuthServerException && $expectsJson) {
            Log::debug('Return JSON OAuthServerException.');

            // somehow Laravel handler does not catch this:
            return response()->json(['message' => $caughtException->getMessage(), 'exception' => 'OAuthServerException'], 401);
        }
        if ($caughtException instanceof BadRequestHttpException) {
            Log::debug('Return JSON BadRequestHttpException.');

            return response()->json(['message' => $caughtException->getMessage(), 'exception' => 'HttpException'], 400);
        }

        if ($caughtException instanceof BadHttpHeaderException) {
            // is always API exception.
            Log::debug('Return JSON BadHttpHeaderException.');

            return response()->json(['message' => $caughtException->getMessage(), 'exception' => 'BadHttpHeaderException'], $caughtException->statusCode);
        }
        if (($caughtException instanceof ValidationException || $caughtException instanceof NumberFormatException) && $expectsJson) {
            $errorCode = 422;

            return response()->json([
                'message' => sprintf('Validation exception: %s', $caughtException->getMessage()),
                'errors'  => ['field' => 'Field is invalid'],
            ], $errorCode);
        }

        if ($expectsJson) {
            $errorCode = 500;
            $errorCode = $caughtException instanceof MethodNotAllowedHttpException ? 405 : $errorCode;

            $isDebug   = (bool) config('app.debug', false);
            if ($isDebug) {
                Log::debug(sprintf('Return JSON %s with debug.', $caughtException::class));

                return response()->json([
                    'message'   => $caughtException->getMessage(),
                    'exception' => $caughtException::class,
                    'line'      => $caughtException->getLine(),
                    'file'      => $caughtException->getFile(),
                    'trace'     => $caughtException->getTrace(),
                ], $errorCode);
            }
            Log::debug(sprintf('Return JSON %s.', $caughtException::class));

            return response()->json([
                'message'   => sprintf('Internal Firefly III Exception: %s', $caughtException->getMessage()),
                'exception' => 'UndisclosedException',
            ], $errorCode);
        }
        if ($caughtException instanceof NotFoundHttpException) {
            Log::debug('Refer to GracefulNotFoundHandler');
            $handler = app(GracefulNotFoundHandler::class);

            return $handler->render($request, $caughtException);
        }

        // special view for database errors with extra instructions
        if ($caughtException instanceof QueryException) {
            Log::debug('Return Firefly III database exception view.');
            $isDebug = config('app.debug');

            return response()->view('errors.DatabaseException', ['exception' => $caughtException, 'debug' => $isDebug], 500);
        }
        if ($caughtException instanceof LockedOutException) {
            Log::debug('Return Firefly III error view.');
            $isDebug = config('app.debug');

            return response()->view('errors.FireflyException', ['exception' => $caughtException, 'debug' => $isDebug], 429);
        }

        if ($caughtException instanceof FireflyException || $caughtException instanceof ErrorException || $caughtException instanceof OAuthServerException) {
            Log::debug('Return Firefly III error view.');
            $isDebug = config('app.debug');

            return response()->view('errors.FireflyException', ['exception' => $caughtException, 'debug' => $isDebug], 500);
        }

        Log::debug(sprintf('Error "%s" has no Firefly III treatment, parent will handle.', $caughtException::class));
        Log::error($caughtException->getMessage());

        return parent::render($request, $caughtException);
    }

    /**
     * Report or log an exception.
     *
     * @throws Throwable
     */
    #[Override]
    public function report(Throwable $caughtException): void
    {
        self::$lastError = $caughtException;
        $doMailError     = (bool) config('firefly.send_error_message');
        if ($this->shouldntReportLocal($caughtException) || !$doMailError) {
            parent::report($caughtException);

            return;
        }
        $userData        = ['id' => 0, 'email' => 'unknown@example.com'];
        if (auth()->check()) {
            $userData['id']    = auth()->user()->id;
            $userData['email'] = auth()->user()->email;
        }

        // remove sensitive info from POST.
        $post            = '';
        if ('PUT' === request()->method() || 'POST' === request()->method()) {
            $sensitive = ['password', 'password_confirmation', 'secret', 'token', 'api_key', 'client_secret'];
            // @mago-expect lint:no-request-all
            $content   = request()->all();
            foreach ($sensitive as $field) {
                if (array_key_exists($field, $content)) {
                    $content[$field] = '(removed)';
                }
            }
            $post      = json_encode($content);
        }

        // remove specific headers
        $headers         = request()->headers->all();
        unset($headers['authorization'], $headers['cookie'], $headers['x-csrf-token']);

        $data            = [
            'class'        => $caughtException::class,
            'errorMessage' => $caughtException->getMessage(),
            'time'         => Carbon::now()->format('r'),
            'stackTrace'   => $caughtException->getTraceAsString(),
            'file'         => $caughtException->getFile(),
            'line'         => $caughtException->getLine(),
            'code'         => $caughtException->getCode(),
            'version'      => config('firefly.version'),
            'url'          => request()->fullUrl(),
            'userAgent'    => request()->userAgent(),
            'json'         => request()->acceptsJson(),
            'method'       => request()->method(),
            'headers'      => $headers,
            'post'         => $post,
        ];

        // create job that will mail.
        $ipAddress       = request()->ip() ?? '0.0.0.0';
        $job             = new MailError($userData, (string) config('firefly.site_owner'), $ipAddress, $data);
        dispatch($job);

        parent::report($caughtException);
    }

    /**
     * Convert a validation exception into a response.
     *
     * @param Request $request
     */
    #[Override]
    protected function invalid($request, LaravelValidationException $exception): RedirectResponse
    {
        // protect against open redirect when submitting invalid forms.
        $previous = Steam::getSafePreviousUrl();
        $redirect = $this->getRedirectUrl($exception);

        return redirect($redirect ?? $previous)
            ->withInput(Arr::except($request->input(), $this->dontFlash))
            ->withErrors($exception->errors(), $request->input('_error_bag', $exception->errorBag))
        ;
    }

    /**
     * Only return the redirectTo property from the exception if it is a valid URL. Return NULL otherwise.
     */
    private function getRedirectUrl(LaravelValidationException $exception): ?string
    {
        if (null === $exception->redirectTo) {
            return null;
        }
        $safe         = route('index');
        $previous     = $exception->redirectTo;
        $previousHost = parse_url($previous, PHP_URL_HOST);
        $safeHost     = parse_url($safe, PHP_URL_HOST);

        return null !== $previousHost && $previousHost === $safeHost ? $previous : $safe;
    }

    private function shouldntReportLocal(Throwable $caughtException): bool
    {
        return null !== Arr::first($this->dontReport, static fn ($type): bool => $caughtException instanceof $type);
    }
}
