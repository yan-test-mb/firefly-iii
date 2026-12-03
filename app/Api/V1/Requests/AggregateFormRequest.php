<?php

/*
 * Copyright (c) 2025 https://github.com/ctrl-f5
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

namespace FireflyIII\Api\V1\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Override;
use RuntimeException;

abstract class AggregateFormRequest extends ApiRequest
{
    #[Override]
    protected array $acceptedRoles = [];

    /**
     * @var Request[]
     */
    protected array $requests      = [];

    /**
     * Initialize the HTTP request and share its input bags with each configured subrequest.
     *
     * @param array $query URL query parameters.
     * @param array $request Parsed request body parameters.
     * @param array $attributes Route and other request attributes.
     * @param array $cookies Cookies received with the request.
     * @param array $files Files uploaded with the request.
     * @param array $server Server and HTTP header variables.
     * @param mixed $content Raw HTTP request body passed to the parent initializer, or null if not supplied.
     *
     * @return void No value; the request bags and configured subrequests are initialized in place.
     */
    #[Override]
    public function initialize(
        array $query = [],
        array $request = [],
        array $attributes = [],
        array $cookies = [],
        array $files = [],
        array $server = [],
        $content = null
    ): void {
        parent::initialize($query, $request, $attributes, $cookies, $files, $server, $content);

        // instantiate all subrequests and share current requests' bags with them
        // Log::debug('Initializing AggregateFormRequest.');

        /** @var array|string $config */
        foreach ($this->getRequests() as $config) {
            $requestClass         = is_array($config) ? array_shift($config) : $config;

            if (!is_a($requestClass, Request::class, true)) {
                throw new RuntimeException('getRequests() must return class-strings of subclasses of Request');
            }
            // Log::debug(sprintf('Initializing subrequest %s', $requestClass));

            $instance             = new $requestClass();
            $this->requests[]     = $instance;
            $instance->request    = $this->request;
            $instance->query      = $this->query;
            $instance->attributes = $this->attributes;
            $instance->cookies    = $this->cookies;
            $instance->files      = $this->files;
            $instance->server     = $this->server;
            $instance->headers    = $this->headers;

            if ($instance instanceof ApiRequest) {
                $instance->handleConfig(is_array($config) ? $config : []);
            }
        }

        // Log::debug('Done initializing AggregateFormRequest.');
    }

    /**
     * Combine the validation rules from the configured subrequests, keeping the first rule for duplicate fields.
     *
     * @return array Field-to-rule map assembled from subrequests that define rules.
     */
    public function rules(): array
    {
        // check all subrequests for rules and combine them
        return array_reduce(
            $this->requests,
            static fn (array $rules, FormRequest $request): array => $rules + (method_exists($request, 'rules') ? $request->rules() : []),
            []
        );
    }

    /**
     * Register the validation hooks supplied by the configured subrequests.
     *
     * @param Validator $validator Shared validator passed to each subrequest that defines a validation hook.
     *
     * @return void No value; subrequests register their hooks on the supplied validator.
     */
    public function withValidator(Validator $validator): void
    {
        // register all subrequests' validators
        foreach ($this->requests as $request) {
            if (method_exists($request, 'withValidator')) {
                // Log::debug(sprintf('Process withValidator from class %s', $request::class));
                $request->withValidator($validator);
            }
        }
    }

    /** @return array<array|string> */
    abstract protected function getRequests(): array;
}
