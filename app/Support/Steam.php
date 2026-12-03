<?php

/**
 * Steam.php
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

namespace FireflyIII\Support;

use Carbon\Carbon;
use Deprecated;
use Exception;
use FireflyIII\Exceptions\FireflyException;
use FireflyIII\Models\Account;
use FireflyIII\Models\AccountMeta;
use FireflyIII\Models\Transaction;
use FireflyIII\Models\TransactionCurrency;
use FireflyIII\Support\Facades\Amount;
use FireflyIII\Support\Facades\Preferences;
use FireflyIII\Support\Http\Api\ExchangeRateConverter;
use FireflyIII\Support\Singleton\PreferencesSingleton;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Safe\Exceptions\UrlException;
use ValueError;

use function Safe\parse_url;
use function Safe\preg_replace;

/**
 * Class Steam.
 */
final class Steam
{
    /**
     * Calls accountsBalancesOptimized for the given accounts and makes sure that inclusive is set to false, so it
     * properly gets the balance of a range.
     *
     * @param Collection<int, Account> $accounts The accounts whose balances are calculated.
     * @param Carbon $start The start of the range; balances are taken just before this moment.
     * @param Carbon $end The end of the range; balances include this moment.
     * @param TransactionCurrency|null $primary The primary currency used for converted balances, or null to use the user's primary currency.
     * @param bool|null $convertToPrimary Whether converted balances (pc_balance) are added, or null to use the user's preference.
     *
     * @return array{0: array<int, array<string, string>>, 1: array<int, array<string, string>> } Two arrays keyed by account ID, holding the balances at the start and at the end of the range per currency code, plus "balance" and "pc_balance".
     */
    public function accountsBalancesInRange(
        Collection $accounts,
        Carbon $start,
        Carbon $end,
        ?TransactionCurrency $primary = null,
        ?bool $convertToPrimary = null
    ): array {
        return [
            $this->accountsBalancesOptimized($accounts, $start, $primary, $convertToPrimary, inclusive: false),
            $this->accountsBalancesOptimized($accounts, $end, $primary, $convertToPrimary),
        ];
    }

    /**
     * Calculates the balances of several accounts on one date, per currency, with one query.
     *
     * @param Collection<int, Account> $accounts The accounts whose balances are calculated.
     * @param Carbon $date The date for which the balances are calculated.
     * @param TransactionCurrency|null $primary The primary currency used for converted balances, or null to use the user's primary currency.
     * @param bool|null $convertToPrimary Whether a converted balance (pc_balance) is added, or null to use the user's preference.
     * @param bool $inclusive True to include transactions on the date itself; false to stop just before it.
     *
     * @return array<int, array<string, string>> Per account ID, the balance per currency code plus "balance" in the account's currency and, when converting, "pc_balance" in the primary currency; virtual balances are included.
     */
    public function accountsBalancesOptimized(
        Collection $accounts,
        Carbon $date,
        ?TransactionCurrency $primary = null,
        ?bool $convertToPrimary = null,
        bool $inclusive = true
    ): array {
        // Log::debug(sprintf('accountsBalancesOptimized: Called for %d account(s) with date/time "%s" (inclusive: %s)', $accounts->count(), $date->toIso8601String(), var_export($inclusive, true)));
        $result      = [];
        $convertToPrimary ??= Amount::convertToPrimary();
        $primary          ??= Amount::getPrimaryCurrency();
        $currencies  = $this->getCurrencies($accounts);

        // balance(s) in all currencies for ALL accounts.
        $arrayOfSums = Transaction::query()
            ->whereIn('account_id', $accounts->pluck('id')->toArray())
            ->leftJoin('transaction_journals', 'transaction_journals.id', '=', 'transactions.transaction_journal_id')
            ->leftJoin('transaction_currencies', 'transaction_currencies.id', '=', 'transactions.transaction_currency_id')
            ->where('transaction_journals.date', $inclusive ? '<=' : '<', $date->format('Y-m-d H:i:s'))
            ->whereNull('transaction_journals.deleted_at')
            ->groupBy(['transactions.account_id', 'transaction_currencies.code'])
            ->get(['transactions.account_id', 'transaction_currencies.code', DB::raw('SUM(transactions.amount) as sum_of_amount')])
            ->toArray()
        ;

        // Log::debug('Array of sums: ', $arrayOfSums);

        /** @var Account $account */
        foreach ($accounts as $account) {
            // this key is overwritten right away, but I must remember it is always created.
            $currency             = $currencies[$account->id];
            $return               = [
                'pc_balance' => '0',
                'balance'    => '0',
            ];
            // FIRST, add virtual balance to this.
            $virtualBalance       = (string) ('' === (string) $account->virtual_balance ? '0' : $account->virtual_balance);
            $pcVirtualBalance     = '0';
            if (!$convertToPrimary) {
                $return['balance'] = bcadd($return['balance'], $virtualBalance);

                // Log::debug(sprintf('ADD virtual balance (%s) to "balance"', $virtualBalance), $return);
            }
            if ($convertToPrimary) {
                // the primary currency balance is combined with a converted virtual_balance:
                $converter            = new ExchangeRateConverter();
                $pcVirtualBalance     = $converter->convert($currency, $primary, $date, $virtualBalance);
                // Log::debug(sprintf('ADD converted virtual balance (%s) to "pc_balance"', $pcVirtualBalance));
                $return['pc_balance'] = bcadd($pcVirtualBalance, $return['pc_balance']);
            }

            // second array
            $accountSums          = array_filter($arrayOfSums, static fn (array $entry): bool => $entry['account_id'] === $account->id);
            if (0 === count($accountSums)) {
                // Log::debug('No sums in transactions, so return whatever we have now.', $return);
                $result[$account->id] = $return;

                continue;
            }
            $sumsByCode           = [];
            foreach ($accountSums as $accountSum) {
                // $accountSum  = array_values($accountSum)[0];
                $sumOfAmount                     = (string) $accountSum['sum_of_amount'];
                $sumOfAmount                     = $this->floatalize('' === $sumOfAmount ? '0' : $sumOfAmount);
                $sumsByCode[$accountSum['code']] = $sumOfAmount;
            }
            // Log::debug('All balances are (joined)', $others);
            // if there is no request to convert, take this as "balance" and "pc_balance".
            if (array_key_exists($currency->code, $sumsByCode)) {
                // overwrite balance, but add virtual balance to it.
                $return['balance'] = bcadd($sumsByCode[$currency->code], $virtualBalance);
            }
            if (!$convertToPrimary) {
                unset($return['pc_balance']);

                // Log::debug(sprintf('Set balance to %s, unset pc_balance', $return['balance']));
            }

            // if there is a request to convert, convert to "pc_balance" and use "balance" for whichever amount is in the primary currency.
            if ($convertToPrimary) {
                $return['pc_balance'] = $this->convertAllBalances($sumsByCode, $primary, $date);

                // Log::debug(sprintf('Set pc_balance to %s', $return['pc_balance']));
            }

            if ($convertToPrimary) {
                // the primary currency balance is combined with a converted virtual_balance:
                $converter                  = new ExchangeRateConverter();
                // $return['pc_balance'] = bcadd($pcVirtualBalance, $return['pc_balance']);
                $sumsByCode[$primary->code] = bcadd($pcVirtualBalance, $sumsByCode[$primary->code] ?? '0');

                //                Log::debug(sprintf('Primary virtual balance (%s) makes the primary total %s', $pcVirtualBalance, $sumsByCode[$primary->code]));
            }
            if (!$convertToPrimary) {
                // if not, also increase the balance + primary balance for consistency.
                // $return['balance'] = bcadd($return['balance'], $virtualBalance);
                $sumsByCode[$currency->code] = bcadd($virtualBalance, $sumsByCode[$currency->code] ?? '0');

                //                Log::debug(sprintf('Virtual balance (%s) makes the (primary currency) total %s', $virtualBalance, $sumsByCode[$currency->code]));
            }
            $final                = array_merge($return, $sumsByCode);
            $result[$account->id] = $final;

            //            Log::debug(sprintf('Final balance for account #%d is', $account->id), $final);
        }

        return $result;
    }

    /**
     * Tells whether the user wants amounts hidden (the "anonymous" preference), using a cached value when available.
     *
     * @return bool True when amounts should be hidden; false otherwise.
     */
    public function anonymous(): bool // get preference
    {
        $singleton = PreferencesSingleton::getInstance();
        $cached    = $singleton->getPreference('anonymous');
        if (null !== $cached) {
            return $cached;
        }
        $anonymous = Preferences::get('anonymous', config('firefly.default_preferences.anonymous', false))->data;
        $singleton->setPreference('anonymous', $anonymous);

        return $anonymous;
    }

    /**
     * https://stackoverflow.com/questions/1642614/how-to-ceil-floor-and-round-bcmath-numbers
     *
     * @param string|null $number The number to round as a string; null or an empty string gives "0", and scientific notation is expanded first.
     * @param int $precision The number of decimal places to keep.
     *
     * @return string The number rounded half away from zero to the given number of decimal places.
     */
    public function bcround(?string $number, int $precision = 0): string
    {
        if (null === $number) {
            return '0';
        }
        if ('' === trim($number)) {
            return '0';
        }
        // if the number contains "E", it's in scientific notation, so we need to convert it to a normal number first.
        if (false !== stripos($number, 'e')) {
            $number = sprintf('%.12f', $number);
        }

        // Log::debug(sprintf('Trying bcround("%s",%d)', $number, $precision));
        if (str_contains($number, '.')) {
            if ('-' !== $number[0]) {
                return bcadd($number, '0.'.str_repeat('0', $precision).'5', $precision);
            }

            return bcsub($number, '0.'.str_repeat('0', $precision).'5', $precision);
        }

        return $number;
    }

    /**
     * Removes the balance entries that are not needed for display, depending on the account currency and whether amounts are converted.
     *
     * @param array $set The balances of one account, keyed by currency code plus "balance" and "pc_balance".
     * @param Account $account The account the balances belong to.
     * @param bool $convertToPrimary Whether amounts are shown converted to the primary currency.
     * @param TransactionCurrency|null $currency The account's currency, or null when it has none.
     *
     * @return array The remaining balances with "balance" and "pc_balance" first; an empty array when the set is empty.
     */
    public function filterAccountBalance(array $set, Account $account, bool $convertToPrimary, ?TransactionCurrency $currency = null): array
    {
        //        Log::debug(sprintf('filterAccountBalance(#%d)', $account->id), $set);
        if (0 === count($set)) {
            Log::debug(sprintf('Return empty array for account #%d', $account->id));

            return [];
        }
        $primaryCurrency = Amount::getPrimaryCurrency();
        if ($convertToPrimary) {
            if ($primaryCurrency->id === $currency?->id) {
                //                Log::debug(sprintf('Unset [%s] for account #%d (no longer unset "pc_balance")', $primaryCurrency->code, $account->id));
                unset($set[$primaryCurrency->code]);
            }
            // todo rethink this logic.
            if ($currency instanceof TransactionCurrency && $primaryCurrency->id !== $currency->id) {
                //                Log::debug(sprintf('Unset balance for account #%d', $account->id));
                unset($set['balance']);
            }

            if (!$currency instanceof TransactionCurrency) {
                //                Log::debug(sprintf('Unset balance for account #%d', $account->id));
                unset($set['balance']);
            }
        }

        if (!$convertToPrimary) {
            if (!$currency instanceof TransactionCurrency) {
                //                Log::debug(sprintf('Unset pc_balance and make primaryCurrency balance the balance for account #%d', $account->id));
                $set['balance'] = $set[$primaryCurrency->code] ?? '0';
                unset($set[$primaryCurrency->code]);
            }

            if ($currency instanceof TransactionCurrency) {
                //                Log::debug(sprintf('Unset [%s] + [%s] balance for account #%d', $primaryCurrency->code, $currency->code, $account->id));
                unset($set[$primaryCurrency->code], $set[$currency->code]);
            }
        }

        // put specific value first in array.
        if (array_key_exists('pc_balance', $set)) {
            $set = ['pc_balance' => $set['pc_balance']] + $set;
        }
        if (array_key_exists('balance', $set)) {
            $set = ['balance' => $set['balance']] + $set;
        }
        //        Log::debug(sprintf('Return #%d', $account->id), $set);

        return $set;
    }

    /**
     * Applies filterAccountBalance() to each set of balances in a list.
     *
     * @param array $total Sets of balances of one account, for example keyed by date.
     * @param Account $account The account the balances belong to.
     * @param bool $convertToPrimary Whether amounts are shown converted to the primary currency.
     * @param TransactionCurrency|null $currency The account's currency, or null when it has none.
     *
     * @return array The filtered sets of balances, with the same keys as the input.
     */
    public function filterAccountBalances(array $total, Account $account, bool $convertToPrimary, ?TransactionCurrency $currency = null): array
    {
        //        Log::debug(sprintf('filterAccountBalances(#%d)', $account->id));
        $return = [];
        foreach ($total as $key => $value) {
            $return[$key] = $this->filterAccountBalance($value, $account, $convertToPrimary, $currency);
        }
        //        Log::debug(sprintf('end of filterAccountBalances(#%d)', $account->id));

        return $return;
    }

    /**
     * Removes control characters and Unicode whitespace from a string, such as an IBAN.
     *
     * @param string $string The text to clean.
     *
     * @return string The text without those characters.
     */
    public function filterSpaces(string $string): string
    {
        $search = [
            "\u{0001}", // start of heading
            "\u{0002}", // start of text
            "\u{0003}", // end of text
            "\u{0004}", // end of transmission
            "\u{0005}", // enquiry
            "\u{0006}", // ACK
            "\u{0007}", // BEL
            "\u{0008}", // backspace
            "\u{000E}", // shift out
            "\u{000F}", // shift in
            "\u{0010}", // data link escape
            "\u{0011}", // DC1
            "\u{0012}", // DC2
            "\u{0013}", // DC3
            "\u{0014}", // DC4
            "\u{0015}", // NAK
            "\u{0016}", // SYN
            "\u{0017}", // ETB
            "\u{0018}", // CAN
            "\u{0019}", // EM
            "\u{001A}", // SUB
            "\u{001B}", // escape
            "\u{001C}", // file separator
            "\u{001D}", // group separator
            "\u{001E}", // record separator
            "\u{001F}", // unit separator
            "\u{007F}", // DEL
            "\u{00A0}", // non-breaking space
            "\u{1680}", // ogham space mark
            "\u{180E}", // mongolian vowel separator
            "\u{2000}", // en quad
            "\u{2001}", // em quad
            "\u{2002}", // en space
            "\u{2003}", // em space
            "\u{2004}", // three-per-em space
            "\u{2005}", // four-per-em space
            "\u{2006}", // six-per-em space
            "\u{2007}", // figure space
            "\u{2008}", // punctuation space
            "\u{2009}", // thin space
            "\u{200A}", // hair space
            "\u{200B}", // zero width space
            "\u{202F}", // narrow no-break space
            "\u{3000}", // ideographic space
            "\u{FEFF}", // zero width no -break space
            "\x20", // plain old normal space,
            ' ',
        ];

        // clear zalgo text
        $string = preg_replace('/(\pM{2})\pM+/u', '\1', $string);
        $string = preg_replace('/\s+/', '', $string);

        return str_replace($search, '', $string);
    }

    /**
     * Calculates the balance of an account on a date, per currency, and caches the result.
     *
     * @param Account $account The account whose balance is calculated.
     * @param Carbon $date The date for which the balance is calculated.
     * @param TransactionCurrency|null $primary The primary currency used for the converted balance, or null to use the user's primary currency.
     * @param bool|null $convertToPrimary Whether a converted balance (pc_balance) is added, or null to use the user's preference.
     * @param bool $inclusive True to include transactions on the date itself; false to stop just before it.
     *
     * @return array<string, string> The balance per currency code plus "balance" in the account's currency and, when converting, "pc_balance" in the primary currency; the virtual balance is included.
     */
    #[Deprecated(message: <<<'TXT'

        By default this method returns "smaller than or equal to", so be careful with END OF DAY.
        If you need end of day balance, use "inclusive = false".

        Returns the balance of an account at exact moment given. Array with at least one value.
        Always returns:
        "balance": balance in the account's currency OR user's primary currency if the account has no currency
        "EUR": balance in EUR (or whatever currencies the account has balance in)

        If the user has $convertToPrimary:
        "balance": balance in the account's currency OR user's primary currency if the account has no currency
        --> "pc_balance": balance in the user's primary currency, with all amounts converted to the primary currency.
        "EUR": balance in EUR (or whatever currencies the account has balance in)
        TXT)]
    public function finalAccountBalance(
        Account $account,
        Carbon $date,
        ?TransactionCurrency $primary = null,
        ?bool $convertToPrimary = null,
        bool $inclusive = true
    ): array {
        $cache             = new CacheProperties();
        $cache->addProperty($account->id);
        $cache->addProperty($date);
        if ($cache->has()) {
            //            Log::debug(sprintf('CACHED finalAccountBalance(#%d, %s, inclusive:%s)', $account->id, $date->format('Y-m-d H:i:s'), var_export($inclusive, true)));

            return $cache->get();
        }
        //        Log::debug(sprintf('finalAccountBalance(#%d, %s)', $account->id, $date->format('Y-m-d H:i:s')));
        if (null === $convertToPrimary) {
            $convertToPrimary = Amount::convertToPrimary($account->user);
        }
        if (!$primary instanceof TransactionCurrency) {
            $primary = Amount::getPrimaryCurrencyByUserGroup($account->user->userGroup);
        }
        // account balance thing.
        $currencyPresent   = property_exists($account, 'meta') && array_key_exists('currency', $account->meta) && null !== $account->meta['currency'];
        if ($currencyPresent) {
            $accountCurrency = $account->meta['currency'];
        }
        if (!$currencyPresent) {
            $accountCurrency = $this->getAccountCurrency($account);
        }
        $hasCurrency       = null !== $accountCurrency;
        $currency          = $hasCurrency ? $accountCurrency : $primary;
        $return            = ['pc_balance' => '0', 'balance' => '0']; // this key is overwritten right away, but I must remember it is always created.
        // balance(s) in all currencies.
        $array             = $account
            ->transactions()
            ->leftJoin('transaction_journals', 'transaction_journals.id', '=', 'transactions.transaction_journal_id')
            ->leftJoin('transaction_currencies', 'transaction_currencies.id', '=', 'transactions.transaction_currency_id')
            ->where('transaction_journals.date', $inclusive ? '<=' : '<', $date->format('Y-m-d H:i:s'))
            ->get(['transaction_currencies.code', 'transactions.amount'])
            ->toArray()
        ;
        $others            = $this->groupAndSumTransactions($array, 'code', 'amount');
        //        Log::debug('All balances are (joined)', $others);
        // if there is no request to convert, take this as "balance" and "pc_balance".
        $return['balance'] = $others[$currency->code] ?? '0';
        if (!$convertToPrimary) {
            unset($return['pc_balance']);

            // Log::debug(sprintf('Set balance to %s, unset pc_balance', $return['balance']));
        }
        // if there is a request to convert, convert to "pc_balance" and use "balance" for whichever amount is in the primary currency.
        if ($convertToPrimary) {
            $return['pc_balance'] = $this->convertAllBalances($others, $primary, $date);

            // Log::debug(sprintf('Set pc_balance to %s', $return['pc_balance']));
        }

        // either way, the balance is always combined with the virtual balance:
        $virtualBalance    = (string) ('' === (string) $account->virtual_balance ? '0' : $account->virtual_balance);

        if ($convertToPrimary) {
            // the primary currency balance is combined with a converted virtual_balance:
            $converter            = new ExchangeRateConverter();
            $pcVirtualBalance     = $converter->convert($currency, $primary, $date, $virtualBalance);
            $return['pc_balance'] = bcadd($pcVirtualBalance, $return['pc_balance']);

            // Log::debug(sprintf('Primary virtual balance makes the primary total %s', $return['pc_balance']));
        }
        if (!$convertToPrimary) {
            // if not, also increase the balance + primary balance for consistency.
            $return['balance'] = bcadd($return['balance'], $virtualBalance);

            // Log::debug(sprintf('Virtual balance makes the (primary currency) total %s', $return['balance']));
        }
        $final             = array_merge($return, $others);
        //        Log::debug('Final balance is', $final);
        $cache->store($final);

        return $final;
    }

    /**
     * Returns the balance for the given account in the range, with daily precision.
     *
     * @param Account $account The account whose daily balances are calculated.
     * @param Carbon $start The first day of the range.
     * @param Carbon $end The last day of the range.
     * @param bool $convertToPrimary Whether converted balances (pc_balance) are added.
     *
     * @return array<string, array<string, string>> Balances keyed by date (Y-m-d) for the start date and each day with transactions, each holding the balance per currency code plus "balance" and, when converting, "pc_balance".
     */
    public function finalAccountBalanceInRange(Account $account, Carbon $start, Carbon $end, bool $convertToPrimary): array
    {
        // expand period.
        $start->startOfDay();
        $end->endOfDay();
        //        Log::debug(sprintf('called finalAccountBalanceInRange(#%d, %s, %s)', $account->id, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')));

        // set up cache
        $cache                = new CacheProperties();
        $cache->addProperty($account->id);
        $cache->addProperty('final-balance-in-range');
        $cache->addProperty($start);
        $cache->addProperty($convertToPrimary);
        $cache->addProperty($end);
        if ($cache->has()) {
            //            Log::debug('Return cached finalAccountBalanceInRange');

            return $cache->get();
        }

        $balances             = [];
        $formatted            = $start->format('Y-m-d');
        //        Log::debug('Get first balance to start.');
        // 2025-10-08 replaced finalAccountBalance with accountsBalancesOptimized:
        $primaryCurrency      = Amount::getPrimaryCurrencyByUserGroup($account->user->userGroup);
        $startBalance         = $this->accountsBalancesOptimized(new Collection()->push($account), $start, $primaryCurrency, $convertToPrimary, false)[$account->id];
        $accountCurrency      = $this->getAccountCurrency($account);
        $hasCurrency          = $accountCurrency instanceof TransactionCurrency;
        $currency             = $accountCurrency ?? $primaryCurrency;
        //        Log::debug(sprintf('Currency is %s', $currency->code));

        // set start balances:
        if (!array_key_exists($currency->code, $startBalance)) {
            // set first balance to 0 or the virtual balance of the account.
            $startBalance[$currency->code] = (string) ('' === (string) $account->virtual_balance ? '0' : $account->virtual_balance);
            Log::debug(sprintf('[a] Start balance in %s is %s', $currency->code, $startBalance[$currency->code]));
        }
        if ($hasCurrency && !array_key_exists($accountCurrency->code, $startBalance)) {
            $startBalance[$currency->code] = (string) ('' === (string) $account->virtual_balance ? '0' : $account->virtual_balance);
            Log::debug(sprintf('[b] Start balance in %s is %s', $currency->code, $startBalance[$currency->code]));
        }
        if ($hasCurrency && !array_key_exists($primaryCurrency->code, $startBalance)) {
            if ($accountCurrency->id !== $primaryCurrency->id && $convertToPrimary) {
                $converter                            = new ExchangeRateConverter();
                $converted                            = $converter->convert($accountCurrency, $primaryCurrency, $start, $startBalance[$accountCurrency->code]);
                $startBalance[$primaryCurrency->code] = $converted;
                Log::debug(sprintf(
                    '[c] Also set start balance in %s to %s because convertToPrimary = true, and this account is not in that currency.',
                    $primaryCurrency->code,
                    $converted
                ));
            }
            if ($accountCurrency->id !== $primaryCurrency->id && !$convertToPrimary) {
                $startBalance[$primaryCurrency->code] = (string) ('' === (string) $account->virtual_balance ? '0' : $account->virtual_balance);

                //                Log::debug(sprintf('[d] Also set start balance in %s to %s', $primaryCurrency->code, $startBalance[$primaryCurrency->code]));
            }
        }

        if (!$hasCurrency) {
            // Log::debug(sprintf('[e] Also set start balance in %s', $primaryCurrency->code));
            $startBalance[$primaryCurrency->code] = (string) ('' === (string) $account->virtual_balance ? '0' : $account->virtual_balance);
        }
        $currencies           = [$currency->id => $currency, $primaryCurrency->id => $primaryCurrency];

        $balances[$formatted] = $startBalance;
        Log::debug('Final start balance: ', $startBalance);

        // sums up the balance changes per day.
        //        Log::debug(sprintf('Date >= %s and <= %s', $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')));
        $set                  = $account
            ->transactions()
            ->leftJoin('transaction_journals', 'transactions.transaction_journal_id', '=', 'transaction_journals.id')
            ->where('transaction_journals.date', '>=', $start->format('Y-m-d H:i:s'))
            ->where('transaction_journals.date', '<=', $end->format('Y-m-d H:i:s'))
            ->groupBy('transaction_journals.date')
            ->groupBy('transactions.transaction_currency_id')
            ->orderBy('transaction_journals.date', 'ASC')
            ->whereNull('transaction_journals.deleted_at')
            ->get(['transaction_journals.date', 'transactions.transaction_currency_id', DB::raw('SUM(transactions.amount) AS sum_of_day')])
        ;

        $currentBalance       = $startBalance;
        $converter            = new ExchangeRateConverter();

        /** @var Transaction $entry */
        foreach ($set as $entry) {
            // get date object
            $carbon                               = new Carbon($entry->date, $entry->date_tz);
            $carbonKey                            = $carbon->format('Y-m-d');
            // make sure sum is a string:
            $sumOfDay                             = (string) ($entry->sum_of_day ?? '0');
            // #10426 make sure sum is not in scientific notation.
            $sumOfDay                             = $this->floatalize($sumOfDay);

            // find currency of this entry, does not have to exist.
            $currencies[$entry->transaction_currency_id] ??= Amount::getTransactionCurrencyById($entry->transaction_currency_id);

            // make sure this $entry has its own $entryCurrency
            /** @var TransactionCurrency $entryCurrency */
            $entryCurrency                        = $currencies[$entry->transaction_currency_id];

            //            Log::debug(sprintf('Processing transaction(s) on moment %s', $carbon->format('Y-m-d H:i:s')));

            // add amount to current balance in currency code.
            $currentBalance[$entryCurrency->code]        ??= '0';
            $currentBalance[$entryCurrency->code] = bcadd($sumOfDay, (string) $currentBalance[$entryCurrency->code]);

            // if not requested to convert to primary currency, add the amount to "balance", do nothing else.
            if (!$convertToPrimary) {
                $currentBalance['balance'] = bcadd((string) $currentBalance['balance'], $sumOfDay);
            }
            // if convert to primary currency add the converted amount to "pc_balance".
            // if there is a request to convert, convert to "pc_balance" and use "balance" for whichever amount is in the primary currency.
            if ($convertToPrimary) {
                $pcSumOfDay                             = $converter->convert($entryCurrency, $primaryCurrency, $carbon, $sumOfDay);
                $currentBalance['pc_balance']           = bcadd((string) ($currentBalance['pc_balance'] ?? '0'), $pcSumOfDay);
                $currentBalance[$primaryCurrency->code] = bcadd((string) ($currentBalance[$primaryCurrency->code] ?? '0'), $pcSumOfDay);
                // if it's the same currency as the entry, also add to balance (see other code).
                if ($currency->id === $entryCurrency->id) {
                    $currentBalance['balance'] = bcadd((string) $currentBalance['balance'], $sumOfDay);
                }
            }
            // add to final array.
            $balances[$carbonKey]                 = $currentBalance;

            //            Log::debug(sprintf('Updated entry [%s]', $carbonKey), $currentBalance);
        }
        $cache->store($balances);
        //        Log::debug('End of method finalAccountBalanceInRange');

        return $balances;
    }

    /**
     * https://framework.zend.com/downloads/archives
     *
     * Convert a scientific notation to float
     * Additionally fixed a problem with PHP <= 5.2.x with big integers
     *
     * @param string $value A number as a string, possibly in scientific notation such as "1.5E-5".
     *
     * @return string The same number written out in plain decimal notation; unchanged when it has no exponent.
     */
    public function floatalize(string $value): string
    {
        $value  = strtoupper($value);
        if (!str_contains($value, 'E')) {
            return $value;
        }
        //        Log::debug(sprintf('Floatalizing %s', $value));

        $number = substr($value, 0, (int) strpos($value, 'E'));
        if (str_contains($number, '.')) {
            $post   = strlen(substr($number, (int) strpos($number, '.') + 1));
            $mantis = substr($value, (int) strpos($value, 'E') + 1);
            if ($mantis < 0) {
                $post += abs((int) $mantis);
            }

            // TODO careless float could break financial math.
            return number_format((float) $value, $post, '.', '');
        }

        // TODO careless float could break financial math.
        return number_format((float) $value, 0, '.', '');
    }

    /**
     * Formats an amount in the currency with the given code.
     *
     * @param string $amount The amount to format.
     * @param string $code The currency code, such as "EUR"; the primary currency is used when the code is unknown.
     * @param bool|null $coloured Whether to colour the amount red or green as HTML; null means true.
     *
     * @return string The formatted amount, as HTML when coloured.
     */
    public function formatAmountByCode(string $amount, string $code, ?bool $coloured = null): string
    {
        $coloured ??= true;

        try {
            $currency = Amount::getTransactionCurrencyByCode($code);
        } catch (FireflyException) {
            Log::error(sprintf('Could not find currency with code "%s". Fallback to primary currency.', $code));
            $currency = Amount::getPrimaryCurrency();
            Log::error(sprintf('Fallback currency is "%s".', $currency->code));
        }

        return Amount::formatAnything($currency, $amount, $coloured);
    }

    /**
     * Will format the amount by the currency related to the given account.
     *
     * @param string $amount The amount to format.
     * @param string|null $symbol The currency symbol to show, or null to use the primary currency.
     * @param int|null $decimalPlaces The number of decimal places to show; null means 2.
     * @param bool|null $coloured Whether to colour the amount red or green as HTML; null means true.
     *
     * @return string The formatted amount, as HTML when coloured.
     */
    public function formatAmountBySymbol(string $amount, ?string $symbol = null, ?int $decimalPlaces = null, ?bool $coloured = null): string
    {
        if (null === $symbol) {
            $message  = sprintf(
                'formatAmountBySymbol("%s", %s, %d, %s) was called without a symbol. Please browse to /flush to clear your cache.',
                $amount,
                var_export($symbol, true),
                $decimalPlaces,
                var_export($coloured, true)
            );
            Log::error($message);
            $currency = Amount::getPrimaryCurrency();
        }
        if (null !== $symbol) {
            $decimalPlaces ??= 2;
            $coloured      ??= true;
            $currency                 = new TransactionCurrency();
            $currency->symbol         = $symbol;
            $currency->decimal_places = $decimalPlaces;
        }

        return Amount::formatAnything($currency, $amount, $coloured);
    }

    /**
     * Returns the currency stored in an account's currency_id meta field.
     *
     * @param Account $account The account whose currency is looked up.
     *
     * @return TransactionCurrency|null The account's currency, or null when the account type has no currency or no currency is set.
     */
    public function getAccountCurrency(Account $account): ?TransactionCurrency
    {
        $type   = $account->accountType->type;
        $list   = config('firefly.valid_currency_account_types');

        // return null if not in this list.
        if (!in_array($type, $list, true)) {
            return null;
        }
        $result = $account->accountMeta()->where('name', 'currency_id')->first();
        if (null === $result) {
            return null;
        }

        return Amount::getTransactionCurrencyById((int) $result->data);
    }

    /**
     * Looks up the host name of an IP address.
     *
     * @param string $ipAddress The IP address to look up.
     *
     * @return string The host name, or an empty string when none is found.
     */
    public function getHostName(string $ipAddress): string
    {
        $host = '';

        try {
            $hostName = gethostbyaddr($ipAddress);
        } catch (Exception $e) {
            Log::error($e->getMessage());
            $hostName = $ipAddress;
        }

        if ('' !== (string) $hostName && $hostName !== $ipAddress) {
            $host = $hostName;
        }

        return (string) $host;
    }

    /**
     * Get user's language.
     *
     * @throws FireflyException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     *
     * @return string The user's language preference with underscores, such as "en_US"; a FireflyException is thrown when it is not a string.
     */
    public function getLanguage(): string // get preference
    {
        $preference = Preferences::get('language', config('firefly.default_language', 'en_US'))->data;
        if (!is_string($preference)) {
            throw new FireflyException(sprintf('Preference "language" must be a string, but is unexpectedly a "%s".', gettype($preference)));
        }

        return str_replace('-', '_', $preference);
    }

    /**
     * Finds the date of the most recent transaction of each account.
     *
     * @param int[] $accounts The account IDs to look up.
     *
     * @return array<int, Carbon> The date of the last transaction, keyed by account ID; accounts without transactions are left out.
     */
    public function getLastActivities(array $accounts): array
    {
        $list = [];

        $set  = auth()
            ->user()
            ->transactions()
            ->whereIn('transactions.account_id', $accounts)
            ->groupBy(['transactions.account_id', 'transaction_journals.user_id'])
            ->get(['transactions.account_id', DB::raw('MAX(transaction_journals.date) AS max_date')])
        ;

        /** @var Transaction $entry */
        foreach ($set as $entry) {
            $date                           = new Carbon($entry->max_date, config('app.timezone'));
            $date->setTimezone(config('app.timezone'));
            $list[(int) $entry->account_id] = $date;
        }

        return $list;
    }

    /**
     * Get user's locale.
     *
     * @return string The user's locale preference, or the language when it is set to "equal"; on Windows underscores become dashes.
     */
    public function getLocale(): string // get preference
    {
        $singleton = PreferencesSingleton::getInstance();
        $cached    = $singleton->getPreference('locale');
        if (null !== $cached) {
            return $cached;
        }
        $locale    = Preferences::get('locale', config('firefly.default_locale', 'equal'))->data;
        if (is_array($locale)) {
            $locale = 'equal';
        }
        if ('equal' === $locale) {
            $locale = $this->getLanguage();
        }
        $locale    = (string) $locale;

        // Check for Windows to replace the locale correctly.
        if ('WIN' === strtoupper(substr(PHP_OS, 0, 3))) {
            $locale = str_replace('_', '-', $locale);
        }
        $singleton->setPreference('locale', $locale);

        return $locale;
    }

    /**
     * Returns the names of a locale with a UTF-8 suffix, for use with setlocale().
     *
     * @param string $locale The locale, such as "en_US".
     *
     * @return string[] The locale with ".utf8" and with ".UTF-8" appended.
     */
    public function getLocaleArray(string $locale): array
    {
        return [sprintf('%s.utf8', $locale), sprintf('%s.UTF-8', $locale)];
    }

    /**
     * Returns the previous URL but refuses to send you to specific URLs.
     *
     * - outside domain
     * - to JS files, API or JSON routes
     *
     * Uses the session's previousUrl() function as inspired by GitHub user @z1r0-
     *
     *  session()->previousUrl() uses getSafeUrl() so we can safely return it:
     *
     * @return string The previous URL in the session when it is safe to redirect to; otherwise the URL of the index page.
     */
    public function getSafePreviousUrl(): string
    {
        return $this->getSafeUrl(session()->previousUrl() ?? route('index'), route('index'));

        //        Log::debug(sprintf('getSafePreviousUrl: "%s"', $res));
    }

    /**
     * Make sure URL is safe.
     *
     * @param string $unknownUrl The URL to check, such as the previous page.
     * @param string $safeUrl The fallback URL, which is known to be safe.
     *
     * @return string The unknown URL when it has the same host as the safe URL and does not contain a forbidden part such as "json", "debug", "delete" or "/login"; otherwise the safe URL.
     */
    public function getSafeUrl(string $unknownUrl, string $safeUrl): string
    {
        // Log::debug(sprintf('getSafeUrl(%s, %s)', $unknownUrl, $safeUrl));
        $returnUrl      = $safeUrl;

        //        die('in get safe url');
        try {
            $unknownHost = parse_url($unknownUrl, PHP_URL_HOST);
        } catch (UrlException $e) {
            Log::error(sprintf('Could not parse "%s": %s', $unknownUrl, $e->getMessage()));

            return $returnUrl;
        }

        try {
            $safeHost = parse_url($safeUrl, PHP_URL_HOST);
        } catch (UrlException $e) {
            Log::error(sprintf('Could not parse "%s": %s', $unknownUrl, $e->getMessage()));

            return $returnUrl;
        }

        if (null !== $unknownHost && $unknownHost === $safeHost) {
            $returnUrl = $unknownUrl;
        }

        // URL must not lead to weird pages
        $forbiddenWords = ['jscript', 'json', 'debug', 'serviceworker', 'recurring/suggest', 'offline', 'delete', '/login', '/attachments/view'];
        if (Str::contains($returnUrl, $forbiddenWords)) {
            return $safeUrl;
        }

        return $returnUrl;
    }

    /**
     * Makes an amount negative.
     *
     * @param string $amount The amount as a string; scientific notation is expanded first.
     *
     * @return string The amount as a negative number, unchanged when it is already zero or negative; "0" for an empty string.
     */
    public function negative(string $amount): string
    {
        if ('' === $amount) {
            return '0';
        }
        $amount = $this->floatalize($amount);

        if (1 === bccomp($amount, '0')) {
            return bcmul($amount, '-1');
        }

        return $amount;
    }

    /**
     * Flips the sign of an amount.
     *
     * @param string|null $amount The amount as a string, or null.
     *
     * @return string|null The amount multiplied by -1, or null when the amount is null.
     */
    public function opposite(?string $amount = null): ?string
    {
        if (null === $amount) {
            return null;
        }

        return bcmul($amount, '-1');
    }

    /**
     * Converts a size from php.ini, such as "8M" or "2gb", to bytes.
     *
     * @param string $string The size with an optional k, m or g suffix.
     *
     * @return int The size in bytes.
     */
    public function phpBytes(string $string): int
    {
        $string = str_replace(['kb', 'mb', 'gb'], ['k', 'm', 'g'], strtolower($string));

        if (false !== stripos($string, 'k')) {
            // has a K in it, remove the K and multiply by 1024.
            $bytes = bcmul(rtrim($string, 'k'), '1024');

            return (int) $bytes;
        }

        if (false !== stripos($string, 'm')) {
            // has a M in it, remove the M and multiply by 1048576.
            $bytes = bcmul(rtrim($string, 'm'), '1048576');

            return (int) $bytes;
        }

        if (false !== stripos($string, 'g')) {
            // has a G in it, remove the G and multiply by (1024)^3.
            $bytes = bcmul(rtrim($string, 'g'), '1073741824');

            return (int) $bytes;
        }

        return (int) $string;
    }

    /**
     * Makes an amount positive.
     *
     * @param string $amount The amount as a string.
     *
     * @return string The absolute value of the amount; "0" for an empty string or an invalid number.
     */
    public function positive(string $amount): string
    {
        if ('' === $amount) {
            return '0';
        }

        try {
            if (-1 === bccomp($amount, '0')) {
                $amount = bcmul($amount, '-1');
            }
        } catch (ValueError $e) {
            Log::error(sprintf('ValueError in Steam::positive("%s"): %s', $amount, $e->getMessage()));
            Log::error($e->getTraceAsString());

            return '0';
        }

        return $amount;
    }

    /**
     * Writes a number of seconds as a short duration.
     *
     * @param int $seconds The number of seconds; negative values are treated as positive.
     *
     * @return string The duration such as "1w2d3h4m5s"; weeks and days are only included when non-zero.
     */
    public function secondsAsTime(int $seconds): string
    {
        $seconds          = $seconds < 0 ? abs($seconds) : $seconds;
        $weeks            = floor($seconds / 604_800);
        $days             = floor($seconds / 86_400);
        $hours            = floor($seconds / 3600);
        $minutes          = floor(($seconds % 3600) / 60);
        $remainingSeconds = $seconds % 60;
        $return           = '';
        if ($weeks > 0) {
            $return .= sprintf('%dw', $weeks);
        }
        if ($days > 0) {
            $return .= sprintf('%dd', $days);
        }
        $return .= sprintf('%dh%dm%ds', $hours, $minutes, $remainingSeconds);

        return $return;
    }

    private function convertAllBalances(array $others, TransactionCurrency $primary, Carbon $date): string
    {
        $total     = '0';
        $converter = new ExchangeRateConverter();
        $singleton = PreferencesSingleton::getInstance();
        foreach ($others as $key => $amount) {
            $preference = $singleton->getPreference($key);

            try {
                $currency = $preference ?? Amount::getTransactionCurrencyByCode($key);
            } catch (FireflyException) {
                continue;
            }
            if (null === $preference) {
                $singleton->setPreference($key, $currency);
            }
            $current    = $amount;
            if ($currency->id !== $primary->id) {
                $current = $converter->convert($currency, $primary, $date, $amount);

                //                Log::debug(sprintf('Convert %s %s to %s %s', $currency->code, $amount, $primary->code, $current));
            }
            $total      = bcadd((string) $current, $total);
        }

        return $total;
    }

    private function getCurrencies(Collection $accounts): array
    {
        $currencies               = [];
        $accountCurrencies        = [];
        $accountPreferences       = [];
        $primary                  = Amount::getPrimaryCurrency();
        $currencies[$primary->id] = $primary;

        $ids                      = $accounts->pluck('id')->toArray();
        $result                   = AccountMeta::query()->whereIn('account_id', $ids)->where('name', 'currency_id')->get();

        /** @var AccountMeta $item */
        foreach ($result as $item) {
            $integer = (int) $item->data;
            if (0 !== $integer) {
                $accountPreferences[(int) $item->account_id] = $integer;
            }
        }
        // collect those currencies, skip primary because we already have it.
        $set                      = TransactionCurrency::query()->whereIn('id', $accountPreferences)->where('id', '!=', $primary->id)->get();
        foreach ($set as $item) {
            $currencies[$item->id] = $item;
        }

        /** @var Account $account */
        foreach ($accounts as $account) {
            $accountId       = $account->id;
            $currencyPresent = property_exists($account, 'meta') && array_key_exists('currency', $account->meta) && null !== $account->meta['currency'];
            if ($currencyPresent) {
                $currencyId                    = $account->meta['currency']->id;
                $currencies[$currencyId] ??= $account->meta['currency'];
                $accountCurrencies[$accountId] = $account->meta['currency'];
            }
            if (!$currencyPresent && !array_key_exists($accountId, $accountPreferences)) {
                $accountCurrencies[$accountId] = $primary;
            }
            if (!$currencyPresent && array_key_exists($accountId, $accountPreferences)) {
                $accountCurrencies[$accountId] = $currencies[$accountPreferences[$account->id]];
            }
        }

        return $accountCurrencies;
    }

    private function groupAndSumTransactions(array $array, string $group, string $field): array
    {
        $return = [];

        foreach ($array as $item) {
            $groupKey          = $item[$group] ?? 'unknown';
            $return[$groupKey] = bcadd($return[$groupKey] ?? '0', (string) $item[$field]);
        }

        return $return;
    }
}
