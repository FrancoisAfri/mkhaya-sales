<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Every error a person can meet ends on a calm, branded page, never the bare
 * "Oops! An Error Occurred" or "Server Error". Inside the app (an Inertia
 * request) they stay on the page they were on and are told what happened;
 * opening a link directly shows resources/views/errors/maintenance.blade.php
 * with a way back. Problems on our side check again by themselves.
 *
 * An expired page (419) goes back to the page it came from, refreshed, with a
 * note to try again. Left alone: 422 (form errors show beside the fields),
 * 503 (the maintenance page already), JSON for other systems, and server
 * errors while debugging so developers see the trace.
 *
 * Wired in bootstrap/app.php, once, as the app's only respond callback
 * (Laravel keeps just one; a second call replaces the first):
 *     $exceptions->respond(FriendlyErrors::after(fn ($response, $e, $request) => …app's own…));
 * The same class is in every Mkhaya app.
 */
class FriendlyErrors
{
    /**
     * The app's own response handling first (an expired session refreshed, and
     * so on), then the friendly page for whatever is still an error.
     */
    public static function after(?callable $first = null): \Closure
    {
        return function (Response $response, \Throwable $e, Request $request) use ($first): Response {
            if ($first) {
                $response = $first($response, $e, $request);
            }

            return self::respond($response, $e, $request);
        };
    }

    public static function respond(Response $response, \Throwable $e, Request $request): Response
    {
        $status = $response->getStatusCode();

        if ($status < 400 || in_array($status, [422, 503], true)) {
            return $response;
        }
        // Other systems keep their own error shape (JSON, problem documents): API
        // routes, and any caller that wants JSON. A screen in the app (Inertia) asks
        // for HTML; a request asking for JSON only is a data call, whatever other
        // headers it carries.
        $isScreen = $request->header('X-Inertia') && $request->acceptsHtml();
        if (! $isScreen && ($request->is('api/*') || $request->expectsJson())) {
            // An expired session in words a person can act on, unless the app gave its own
            // answer (Hub and Agri send a reload flag their front end acts on).
            if ($status === 419 && ! str_contains((string) $response->getContent(), '"reload"')) {
                return response()->json(['message' => 'Your session timed out. Please try again.'], 419);
            }

            return $response;
        }
        // An app's own instruction to the browser to reload (Inertia::location).
        if ($response->headers->has('X-Inertia-Location')) {
            return $response;
        }
        if ($status === 419) {
            return self::expired($request);
        }
        if ($status >= 500 && config('app.debug')) {
            return $response;
        }

        [$heading, $message] = self::words($status, $e);
        $retry = $status >= 500;

        // Inside the app: back to where they were, with the reason. Not from the
        // home page itself, which would send them round in a circle.
        if ($request->header('X-Inertia') && $request->path() !== '/') {
            $referer = (string) $request->headers->get('referer');
            $sameSite = $referer !== ''
                && parse_url($referer, PHP_URL_HOST) === parse_url($request->getSchemeAndHttpHost(), PHP_URL_HOST);
            $back = $sameSite && $referer !== $request->fullUrl()
                ? $referer
                : ($request->user() || ! app('router')->has('login') ? url('/') : route('login'));

            return redirect()->to($back)->with('error', $heading . ': ' . $message);
        }

        return response()->view('errors.maintenance', [
            'heading' => $heading,
            'message' => $message,
            'retry'   => $retry,
        ], $status);
    }

    /**
     * The page had been open so long its security token expired. Back to that
     * page, which reloads with a fresh token: nothing is lost but the click.
     * Only to a page on this site (a referrer is supplied by the browser, and
     * must not become a way to send people elsewhere); it cannot loop, as the
     * redirect is a GET.
     */
    private static function expired(Request $request): Response
    {
        $referer = (string) $request->headers->get('referer');
        $sameSite = $referer !== ''
            && parse_url($referer, PHP_URL_HOST) === parse_url($request->getSchemeAndHttpHost(), PHP_URL_HOST);
        $target = $sameSite ? $referer : ($request->user() || ! app('router')->has('login') ? url('/') : route('login'));

        return redirect()->to($target)
            ->with('warning', 'That page had been open a while, so it was refreshed. Please try again.');
    }

    /** @return array{0: string, 1: string} */
    private static function words(int $status, \Throwable $e): array
    {
        // A reason the code gave on purpose (abort(403, '…')) is worth showing;
        // the framework's stock phrases are not.
        $said = $e instanceof HttpExceptionInterface ? trim((string) $e->getMessage()) : '';
        if (in_array($said, ['This action is unauthorized.', 'Unauthenticated.', 'Forbidden', 'Not Found', 'Server Error'], true)
            || str_starts_with($said, 'The route ') || str_starts_with($said, 'No query results')) {
            $said = '';
        }

        return match (true) {
            $status === 401 => ['Please sign in', 'Your session has ended. Sign in again to carry on.'],
            $status === 402 => ['This needs a subscription', $said ?: 'This part of the system is not on your plan yet. Ask your administrator.'],
            $status === 403 => ['You do not have access to this', $said ?: 'Your login does not have permission for this page or action. Ask your administrator if you need it.'],
            $status === 404 => ['We could not find that page', $said ?: 'The link may be old, or the record may have been removed.'],
            $status === 405 => ['That did not go through', 'The page sent the request the wrong way. Refresh the page and try again; if it keeps happening, tell us what you were doing.'],
            $status === 408 => ['That took too long', 'Please try again.'],
            $status === 410 => ['This is no longer available', $said ?: 'The link has expired or the record was removed.'],
            $status === 413 => ['That file is too large', 'Please choose a smaller file, or send it in parts.'],
            $status === 429 => ['Too many tries', 'Please wait a minute and try again.'],
            $status >= 500  => ['Something went wrong on our side', 'Sorry — this could not be done just now. Our team is notified. The page will try again by itself.'],
            default         => ['That could not be done', $said ?: 'Please go back and try again. If it keeps happening, tell us what you were doing.'],
        };
    }
}
