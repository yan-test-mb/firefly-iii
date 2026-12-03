<?php

/*
 * OAuthController.php
 * Copyright (c) 2026 james@firefly-iii.org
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

namespace FireflyIII\Http\Controllers\Profile;

use FireflyIII\Http\Controllers\Controller;
use FireflyIII\Support\Facades\AppConfiguration;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Token;
use SensitiveParameter;

final class OAuthController extends Controller
{
    protected bool $internalAuth;

    /**
     * Initialize the OAuth controller with Passport client repository and validation factory.
     *
     * @param ClientRepository $clients Laravel Passport client repository.
     * @param ValidationFactory $validation Laravel validation factory used to validate OAuth client inputs.
     */
    public function __construct(
        protected ClientRepository $clients,
        protected ValidationFactory $validation
    ) {
        parent::__construct();

        $this->middleware(static function ($request, $next) {
            app('view')->share('title', (string) trans('firefly.oauth_tokens'));
            app('view')->share('mainTitleIcon', 'bi-person');

            return $next($request);
        });
        $authGuard          = config('firefly.authentication_guard');
        $this->internalAuth = 'web' === $authGuard;
        Log::debug(sprintf('ProfileController::__construct(). Authentication guard is "%s"', $authGuard));
    }

    /**
     * Revoke and delete an OAuth client belonging to the authenticated user.
     *
     * @param Request $request Incoming HTTP request with the authenticated user.
     * @param string $clientId ID of the OAuth client to delete.
     *
     * @return Response HTTP 204 No Content response on success, or HTTP 404 when the client is not found.
     */
    public function destroyClient(Request $request, string $clientId): Response
    {
        /** @var null|Client $client */
        $client = auth()->user()->oauthApps()->where('revoked', false)->find($clientId);

        if (null === $client) {
            return new Response('', 404);
        }

        $client
            ->tokens()
            ->with('refreshToken')
            ->each(function (#[SensitiveParameter] Token $token): void {
                $token->refreshToken?->revoke();
                $token->revoke();
            })
        ;

        $client->forceFill(['revoked' => true])->save();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * Revoke a personal access token belonging to the authenticated user.
     *
     * @param Request $request Incoming HTTP request with the authenticated user.
     * @param string $tokenId ID of the personal access token to revoke.
     *
     * @return Response HTTP 204 No Content response on success, or HTTP 404 when the token is not found.
     */
    public function destroyPersonalAccessToken(Request $request, string $tokenId): Response
    {
        $token = auth()->user()->tokens()->where('revoked', false)->find($tokenId);

        if (null === $token) {
            return new Response('', 404);
        }

        $token->revoke();

        return new Response('', Response::HTTP_NO_CONTENT);
    }

    /**
     * @return Factory|\Illuminate\Contracts\View\View|View
     */
    public function index()
    {
        $count = DB::table('oauth_clients')->where('grant_types', '["personal_access"]')->whereNull('owner_id')->count();

        if (0 === $count) {
            /** @var ClientRepository $repository */
            $repository = app(ClientRepository::class);
            $repository->createPersonalAccessGrantClient('Firefly III Personal Access Grant Client', null);
        }
        $link  = route('index');

        return view('profile.oauth.index', compact('link'));
    }

    /**
     * List all active OAuth clients belonging to the authenticated user.
     *
     * @return JsonResponse JSON array of the user's non-revoked OAuth clients.
     */
    public function listClients(): JsonResponse
    {
        if (!auth()->check()) {
            return response()->json([]);
        }
        Log::debug('Now in listClients()');
        // Retrieving all the OAuth app clients that belong to the user...
        $clients = auth()->user()->oauthApps()->where('revoked', false)->get();
        $array   = [];

        /** @var Client $client */
        foreach ($clients as $client) {
            $item                 = $client->toArray();
            $item['confidential'] = $client->confidential();
            $array[]              = $item;
        }

        return response()->json($array);
    }

    /**
     * List all active personal access tokens belonging to the authenticated user.
     *
     * @return JsonResponse JSON array of the user's personal access tokens.
     */
    public function listPersonalAccessTokens(): JsonResponse
    {
        // Retrieving all the OAuth app clients that belong to the user...
        $tokens = auth()
            ->user()
            ->tokens()
            ->with('client')
            ->where('revoked', false)
            ->where('expires_at', '>', Date::now())
            ->get()
            ->filter(fn (#[SensitiveParameter] Token $token) => $token->client->hasGrantType('personal_access'))
            ->values()
        ;

        return response()->json($tokens);
    }

    /**
     * Regenerate the secret of an OAuth client owned by the authenticated user.
     *
     * @param Request $request Incoming HTTP request with the authenticated user.
     * @param string $clientId ID of the OAuth client whose secret is regenerated.
     *
     * @return JsonResponse|Response JSON representation of the updated client including its new plain secret, or HTTP 404 if not found.
     */
    public function regenerateClientSecret(Request $request, string $clientId): JsonResponse|Response
    {
        $client             = auth()->user()->oauthApps()->where('revoked', false)->find($clientId);
        if (null === $client) {
            return new Response('', 404);
        }
        // $client->
        $this->clients->regenerateSecret($client);
        $arr                = $client->toArray();
        $arr['plainSecret'] = $client->plainSecret;

        return response()->json($arr);
    }

    /**
     * Create a new OAuth client for the authenticated user.
     *
     * @param Request $request Incoming HTTP request containing client name, redirect URI, and confidential flag.
     *
     * @return JsonResponse JSON representation of the created OAuth client including its plain secret.
     */
    public function storeClient(Request $request): JsonResponse
    {
        $validProtocols     = AppConfiguration::get('valid_url_protocols', config('firefly.valid_url_protocols'))->data;
        $this->validation->make($request->only(['name', 'redirect_uris', 'confidential']), [
            'name'          => ['required', 'string', 'max:255'],
            'redirect_uris' => ['required', sprintf('url:%s', $validProtocols)],
            'confidential'  => 'boolean',
        ])->validate();

        // Creating an OAuth app client that belongs to the given user...
        $client             = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            name: $request->input('name'),
            redirectUris: [$request->input('redirect_uris')],
            confidential: $request->input('confidential'),
            user: auth()->user()
        );
        $arr                = $client->toArray();
        $arr['plainSecret'] = $client->plainSecret;

        return response()->json($arr);
    }

    /**
     * Create a new personal access token for the authenticated user.
     *
     * @param Request $request Incoming HTTP request containing the token name.
     *
     * @return JsonResponse JSON representation of the newly created personal access token.
     */
    public function storePersonalAccessToken(Request $request): JsonResponse
    {
        $this->validation->make($request->only(['name']), [
            'name' => ['required', 'max:255'],
        ])->validate();

        return response()->json($request->user()->createToken($request->name));
    }

    /**
     * Update the name and redirect URIs of an existing OAuth client.
     *
     * @param Request $request Incoming HTTP request containing updated name and comma-separated redirect URIs.
     * @param string $clientId ID of the OAuth client to update.
     *
     * @return Client|Response Updated Passport Client model, or HTTP 404 Response when the client is not found.
     */
    public function updateClient(Request $request, string $clientId): Client|Response
    {
        $client         = auth()->user()->oauthApps()->where('revoked', false)->find($clientId);
        $validProtocols = AppConfiguration::get('valid_url_protocols', config('firefly.valid_url_protocols'))->data;
        if (null === $client) {
            return new Response('', 404);
        }

        $this->validation->make($request->only(['name', 'redirect_uris']), [
            'name'          => ['required', 'string', 'max:255'],
            'redirect_uris' => ['required', sprintf('url:%s', $validProtocols)],
        ])->validate();

        $this->clients->update($client, $request->input('name'), explode(',', $request->input('redirect_uris'))); // FIXME replace

        return $client;
    }
}
