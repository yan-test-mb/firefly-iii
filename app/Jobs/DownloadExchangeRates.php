<?php

/*
 * DownloadExchangeRates.php
 * Copyright (c) 2022 james@firefly-iii.org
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

namespace FireflyIII\Jobs;

use Carbon\Carbon;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\CurrencyExchangeRate;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Repositories\Currency\CurrencyRepositoryInterface;
use FireflyIII\User;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Safe\Exceptions\JsonException;

use function Safe\json_decode;

/**
 * Class DownloadExchangeRates
 */
final class DownloadExchangeRates implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private array $active = [];
    private Carbon $date;
    private CurrencyRepositoryInterface $repository;
    private User $user;

    /**
     * Resolve the currency repository and optionally set the download week.
     *
     * Create a new job instance.
     *
     * @param Carbon|null $date Date identifying the exchange-rate feed's year and ISO week; null leaves the date unset until setDate().
     */
    public function __construct(?Carbon $date)
    {
        $this->repository = app(CurrencyRepositoryInterface::class);

        if ($date instanceof Carbon) {
            $newDate    = clone $date;
            $newDate->startOfDay();
            $this->date = $newDate;

            // Log::debug(sprintf('Created new DownloadExchangeRates("%s")', $this->date->format('Y-m-d')));
        }
    }

    /**
     * Download and store the week's exchange rates for the currencies returned by the repository.
     *
     * Execute the job.
     *
     * @return void No value; rates are written during processing rather than returned to the queue worker.
     */
    public function handle(): void
    {
        Log::debug('Now in handle()');
        $currencies = $this->repository->get();

        /** @var TransactionCurrency $currency */
        foreach ($currencies as $currency) {
            Log::debug(sprintf('Processing currency %s', $currency->code));
            $this->downloadRates($currency);
        }
    }

    /**
     * Select the exchange-rate feed's year and ISO week.
     *
     * @param Carbon $date Date identifying the download week; a copy is normalized to the start of the day.
     *
     * @return void No value; updates the date used in feed URLs.
     */
    public function setDate(Carbon $date): void
    {
        $newDate    = clone $date;
        $newDate->startOfDay();
        $this->date = $newDate;
        Log::debug(sprintf('Date overruled to be %s', $newDate->format('Y-m-d')));
    }

    /**
     * Scope currency lookup to the user and their financial administration.
     *
     * @param User $user User whose currency repository context and user group are used during the download.
     *
     * @return void No value; updates both the job and its currency repository.
     */
    public function setUser(User $user): void
    {
        $this->user = $user;
        $this->repository->setUser($this->user);
        $this->repository->setUserGroup($this->user->userGroup);
    }

    /**
     * @throws GuzzleException
     * @throws JsonException
     */
    private function downloadRates(TransactionCurrency $currency): void
    {
        Log::debug(sprintf('Now downloading new exchange rates for currency %s.', $currency->code));
        $base       = sprintf('%s/%s/%s', (string) config('cer.url'), $this->date->year, $this->date->isoWeek);
        $client     = new Client();
        $url        = sprintf('%s/%s.json', $base, $currency->code);

        try {
            $res = $client->get($url);
        } catch (ConnectException|RequestException $e) {
            Log::warning(sprintf('Trying to grab "%s" resulted in error "%s".', $url, $e->getMessage()));

            return;
        }
        $statusCode = $res->getStatusCode();
        if (200 !== $statusCode) {
            Log::warning(sprintf('Trying to grab "%s" resulted in status code %d.', $url, $statusCode));

            return;
        }
        $body       = (string) $res->getBody();
        $json       = json_decode($body, true);
        if (false === $json || null === $json) {
            Log::warning(sprintf('Trying to grab "%s" resulted in bad JSON.', $url));

            return;
        }
        $date       = Carbon::createFromFormat('Y-m-d', $json['date'], config('app.timezone'));
        if (!$date instanceof Carbon) {
            return;
        }
        $this->saveRates($currency, $date, $json['rates']);
    }

    private function getCurrency(string $code): ?TransactionCurrency
    {
        // if we have it already, don't bother searching for it again.
        if (array_key_exists($code, $this->active)) {
            // Log::debug(sprintf('Already know what the result is of searching for %s', $code));

            return $this->active[$code];
        }
        // find it in the database.
        $currency            = $this->repository->findByCode($code);
        if (!$currency instanceof TransactionCurrency) {
            Log::debug(sprintf('Did not find currency %s.', $code));
            $this->active[$code] = null;

            return null;
        }
        // Log::debug(sprintf('Currency %s exists.', $code));
        $this->active[$code] = $currency;

        return $currency;
    }

    private function saveRate(TransactionCurrency $from, TransactionCurrency $to, Carbon $date, float $rate): void
    {
        // $this->repository->setUser($this->user);
        // $this->repository->setUserGroup($this->user->userGroup);
        if ($this->repository->isEnabled($from) && $this->repository->isEnabled($to)) {
            $existing = $this->repository->getExchangeRate($from, $to, $date);
            if (!$existing instanceof CurrencyExchangeRate) {
                Log::debug(sprintf('Saved rate from %s to %s for user #%d.', $from->code, $to->code, $this->user->id));

                try {
                    $this->repository->setExchangeRate($from, $to, $date, $rate);
                } catch (FireflyException $e) {
                    Log::warning(sprintf('Could not set exchange rate, but ignore this: %s', $e->getMessage()));
                }
            }
        }
    }

    private function saveRates(TransactionCurrency $currency, Carbon $date, array $rates): void
    {
        foreach ($rates as $code => $rate) {
            $to = $this->getCurrency($code);
            if (!$to instanceof TransactionCurrency) {
                Log::debug(sprintf('Currency %s is not in use, do not save rate.', $code));

                continue;
            }
            $this->saveRate($currency, $to, $date, $rate);
        }
    }
}
