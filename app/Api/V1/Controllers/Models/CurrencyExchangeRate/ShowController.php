<?php

/*
 * ShowController.php
 * Copyright (c) 2025 james@firefly-iii.org.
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
 * along with this program.  If not, see https://www.gnu.org/licenses/.
 */

declare(strict_types=1);

namespace FireflyIII\Api\V1\Controllers\Models\CurrencyExchangeRate;

use Carbon\Carbon;
use FireflyIII\Api\V1\Controllers\Controller;
use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\CurrencyExchangeRate;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Repositories\ExchangeRate\ExchangeRateRepositoryInterface;
use FireflyIII\Support\Http\Api\ValidatesUserGroupTrait;
use FireflyIII\Transformers\ExchangeRateTransformer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Class ShowController
 */
final class ShowController extends Controller
{
    use ValidatesUserGroupTrait;

    public const string RESOURCE_KEY = 'exchange-rates';

    #[Override]
    protected array $acceptedRoles   = [UserRoleEnum::OWNER];
    private ExchangeRateRepositoryInterface $repository;

    /**
     * Register middleware that scopes exchange-rate lookups to the validated user group.
     *
     */
    public function __construct()
    {
        parent::__construct();
        $this->middleware(function (Request $request, $next) {
            $this->repository = app(ExchangeRateRepositoryInterface::class);
            $this->repository->setUserGroup($this->validateUserGroup($request));

            return $next($request);
        });
    }

    /**
     * List the stored rates for an ordered currency pair.
     *
     * @param TransactionCurrency $from Currency converted from by the requested rates.
     * @param TransactionCurrency $to Currency converted to by the requested rates.
     *
     * @return JsonResponse Paginated exchange-rate resources for the pair.
     */
    public function show(TransactionCurrency $from, TransactionCurrency $to): JsonResponse
    {
        $pageSize    = $this->parameters->get('limit');
        $page        = $this->parameters->get('page');
        $rates       = $this->repository->getRates($from, $to);
        $count       = $rates->count();
        $rates       = $rates->slice(($page - 1) * $pageSize, $pageSize);
        $paginator   = new LengthAwarePaginator($rates, $count, $pageSize, $page);

        $transformer = new ExchangeRateTransformer();
        $transformer->setParameters($this->parameters); // give params to transformer

        return response()->json($this->jsonApiList(self::RESOURCE_KEY, $paginator, $transformer))->header('Content-Type', self::CONTENT_TYPE);
    }

    /**
     * Look up the exchange rate for an ordered currency pair on a specified day.
     *
     * @param TransactionCurrency $from Currency converted from by the requested rate.
     * @param TransactionCurrency $to Currency converted to by the requested rate.
     * @param Carbon $date Day for which to find a rate.
     *
     * @return JsonResponse Exchange-rate resource for the pair and date; a missing rate raises a not-found exception.
     */
    public function showSingleByDate(TransactionCurrency $from, TransactionCurrency $to, Carbon $date): JsonResponse
    {
        $transformer  = new ExchangeRateTransformer();
        $transformer->setParameters($this->parameters);

        $exchangeRate = $this->repository->getSpecificRateOnDate($from, $to, $date);
        if (!$exchangeRate instanceof CurrencyExchangeRate) {
            throw new NotFoundHttpException();
        }

        return response()->api($this->jsonApiObject(self::RESOURCE_KEY, $exchangeRate, $transformer))->header('Content-Type', self::CONTENT_TYPE);
    }

    /**
     * Show the details of the exchange rate identified by its route-bound ID.
     *
     * @param CurrencyExchangeRate $exchangeRate Exchange-rate record selected by the route.
     *
     * @return JsonResponse Resource representing the specified exchange rate.
     */
    public function showSingleById(CurrencyExchangeRate $exchangeRate): JsonResponse
    {
        $transformer = new ExchangeRateTransformer();
        $transformer->setParameters($this->parameters);

        return response()->api($this->jsonApiObject(self::RESOURCE_KEY, $exchangeRate, $transformer))->header('Content-Type', self::CONTENT_TYPE);
    }
}
