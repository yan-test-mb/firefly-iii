import i18next from "i18next";
import getCacheKey from "../store/get-cache-key.js";
import { format } from "date-fns";
import Get from "../api/model/transaction/get.js";
import { Chart, LinearScale } from "chart.js";
import { Flow, SankeyController } from "chartjs-chart-sankey";
import formatMoney from "../util/format-money.js";

export default class {
    start = null;
    end = null;
    anonymous = false;
    translations = {};
    holder = "";
    loading = false;
    transactions = [];
    accounts = [];
    currencies = [];
    convertToPrimary = false;
    processedData = {};
    chart = null;
    cacheKey = "ds_data_sankey";
    /**
     * Configure the Sankey chart for a date range and optional account filter.
     *
     * @param {Date} start Beginning of the transaction reporting period.
     * @param {Date} end End of the transaction reporting period.
     * @param {boolean} anonymous Page anonymity setting retained on the instance but not used in flow rendering.
     * @param {number[]} accounts IDs matched against source or destination accounts; an empty array includes all accounts.
     * @param {string} holder DOM ID of the canvas that receives the chart.
     */
    constructor(start, end, anonymous, accounts, holder) {
        this.start = start;
        this.end = end;
        this.accounts = accounts;
        this.anonymous = anonymous;
        this.holder = holder;
        this.convertToPrimary = window.store.get("convert_to_primary");
        // console.log('Convert to primary?', this.convertToPrimary);

        // some translations:
        this.translations.all_money = i18next.t("firefly.all_money");
        this.translations.category = i18next.t("firefly.category");
        this.translations.in = i18next.t("firefly.money_flowing_in");
        this.translations.out = i18next.t("firefly.money_flowing_out");
        this.translations.unknown_category = i18next.t("firefly.unknown_category_plain");
        this.translations.unknown_source = i18next.t("firefly.unknown_source_plain");
        this.translations.unknown_dest = i18next.t("firefly.unknown_dest_plain");
        this.translations.unknown_account = i18next.t("firefly.unknown_any_plain");
        this.translations.unknown_budget = i18next.t("firefly.unknown_budget_plain");
        this.translations.expense_account = i18next.t("firefly.expense_account");
        this.translations.revenue_account = i18next.t("firefly.revenue_account");
        this.translations.budget = i18next.t("firefly.budget");
    }

    /**
     * Render the Sankey chart from loaded transactions or start loading its data.
     *
     * @returns {void} Updates the chart or starts loading, and does nothing if a load is already underway.
     */
    loadChart() {
        if (true === this.loading) {
            return;
        }
        this.loading = true;

        if (0 !== this.transactions.length) {
            this.drawChart(this.generateOptions());
            this.loading = false;
            return;
        }
        this.getFreshData();
    }
    /**
     * Look up cached Sankey chart transactions or start a paginated API fetch.
     *
     * @returns {void} Renders cached data when valid; otherwise starts fetching withdrawals and deposits without returning a promise.
     */
    getFreshData() {
        const cacheKey = getCacheKey(this.cacheKey, { start: this.start, end: this.end });

        const cacheValid = window.store.get("cacheValid");
        let cachedData = window.store.get(cacheKey);

        if (cacheValid && typeof cachedData !== "undefined") {
            this.transactions = cachedData;
            this.drawChart(this.generateOptions());
            this.loading = false;
            return;
        }

        let params = {
            start: format(this.start, "y-MM-dd"),
            end: format(this.end, "y-MM-dd"),
            type: "withdrawal,deposit",
            page: 1,
        };
        this.downloadTransactions(params);
    }

    /**
     * Request a page of transaction groups and continue until all pages are loaded.
     *
     * @param {{start: string, end: string, type: string, page: number}} params Transaction query with start and end dates, comma-separated transaction types, and a 1-based page number incremented between requests.
     *
     * @returns {void} Accumulates transaction resources, caches them, and renders after the last page; does not return a fetch promise.
     */
    downloadTransactions(params) {
        const cacheKey = getCacheKey(this.cacheKey, {
            convertToPrimary: this.convertToPrimary,
            start: this.start,
            end: this.end,
        });

        // console.log('Downloading page ' + params.page + '...');
        const getter = new Get();
        getter.list(params).then((response) => {
            this.transactions = [...this.transactions, ...response.data.data];
            if (parseInt(response.data.meta.pagination.total_pages) > params.page) {
                // continue to next page.
                params.page++;
                this.downloadTransactions(params);
                return;
            }
            // console.log("Transactions downloaded", this.transactions);
            window.store.set(cacheKey, this.transactions);
            this.drawChart(this.generateOptions());
            this.loading = false;
        });
    }

    /**
     * Build the Chart.js configuration for the current transaction flows.
     *
     * @returns {object} Sankey configuration with a dataset of source-to-target flow amounts, node labels and colors, theme styling, and currency-formatted tooltips.
     */
    generateOptions() {
        const darkModeMql = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)");
        let theme = document.documentElement.getAttribute("data-bs-theme");
        // console.log(darkModeMql);
        let color = "black";
        if ((darkModeMql && darkModeMql.matches) || "dark" === theme) {
            // dark mode
            color = "white";
        }
        let options = {
            type: "sankey",
            data: {
                datasets: [],
            },
            options: {
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function (tooltipItem) {
                                "use strict";
                                // let flow = context.dataset.data[context.dataIndex];
                                return (
                                    tooltipItem.raw.from +
                                    " → " +
                                    tooltipItem.raw.to +
                                    ": " +
                                    formatMoney(tooltipItem.raw.flow, tooltipItem.raw.currency_code)
                                );
                            },
                        },
                    },
                },
                nodeMinSize: 8,
                animations: false,
                nodeLabels: {
                    color: color,
                    font: { size: 11 },
                    padding: 3,
                },
                nodePadding: 12,
                nodePaddingMode: "even",
            },
        };

        // reset currencies
        this.currencies = [];

        // variables collected for the sankey chart:
        this.parseTransactionGroups();

        let dataSet =
            // sankey chart has one data set.
            {
                label: "Firefly III dashboard sankey chart",
                data: [],
                colorFrom: (c) => this.getColor(c.dataset.data[c.dataIndex] ? c.dataset.data[c.dataIndex].from : ""),
                colorTo: (c) => this.getColor(c.dataset.data[c.dataIndex] ? c.dataset.data[c.dataIndex].to : ""),
                colorMode: "gradient", // or 'from' or 'to'
                labels: this.processedData.labels,
                size: "min", // or 'min' if flow overlap is preferred
            };

        // console.log("Add data to chart.");
        for (let i in this.processedData.amounts) {
            if (Object.hasOwn(this.processedData.amounts, i)) {
                let amount = this.processedData.amounts[i];
                // console.log(amount);
                dataSet.data.push({
                    from: amount.from,
                    to: amount.to,
                    flow: amount.amount,
                    currency_code: amount.currency_code,
                });
            }
        }
        options.data.datasets.push(dataSet);

        return options;
    }

    /**
     * Rebuild the chart's flow totals and labels from all loaded transaction groups.
     *
     * @returns {void} Resets and repopulates processedData and orders the resulting flows.
     */
    parseTransactionGroups() {
        //console.log('Will now process groups');
        this.processedData = {
            amounts: {},
            labels: {},
            counts: {},
        };
        for (let i in this.transactions) {
            if (Object.hasOwn(this.transactions, i)) {
                let group = this.transactions[i];
                this.parseTransactionGroup(group);
            }
        }
        this.groupProcessedData();
        // console.log("Processed data", this.processedData);
    }
    /**
     * Reorder the accumulated Sankey flows by descending amount.
     *
     * @returns {void} Replaces the flow lookup with entries ordered by amount without changing the flow totals.
     */
    groupProcessedData() {
        // hier doen we even sorteren.
        let unordered = Object.values(this.processedData.amounts);
        //console.log("Sorting now");
        unordered.sort(function (a, b) {
            // console.log("Sort", a.amount);
            return a.amount < b.amount ? 1 : -1;
        });
        // also do sums here.
        let newAmounts = {};
        let sums = {};
        let counts = {};
        for (let i = 0; i < unordered.length; i++) {
            let current = unordered[i];
            sums[current.type] = Object.hasOwn(sums, current.type)
                ? sums[current.type] + current.amount
                : current.amount;
        }
        // now loop again and decide if we want to add them to the chart.
        // const percentage = 0.25; // 1 = 100%
        for (let i = 0; i < unordered.length; i++) {
            let current = unordered[i];
            counts[current.type] = Object.hasOwn(counts, current.type) ? counts[current.type] + 1 : 1;
            if (counts[current.type] > 20) {
                // console.log("Ignore entry because count is over 20.", current);
                // continue;
            }
            newAmounts[current.flowKey] = current;
            // if (Object.hasOwn(sums, current.type)) {
            //     // there is a sum for all of these.
            //     // if the current is less than 25% of the total, ignore it.
            //     if ("from-category" === current.type && current.amount < sums[current.type] * percentage) {
            //         // console.log('Ignore because too small amount ('+current.amount+' is less than '+sums[current.type] * percentage+')', current);
            //         //continue;
            //     }
            //     newAmounts[current.flowKey] = current;
            // }
            // sums[current.type] = Object.hasOwn(sums, current.type) ? sums[current.type] + current.amount : current.amount;
        }
        this.processedData.amounts = newAmounts;
    }

    /**
     * Accumulate the journal splits from one API transaction group into the chart.
     *
     * @param {object} group API group resource whose attributes.transactions array holds its individual journal splits.
     *
     * @returns {void} Passes each split to the flow parser, which updates the chart's accumulated data.
     */
    parseTransactionGroup(group) {
        // console.log('Will now process group #', group.id);
        for (let ii in group.attributes.transactions) {
            if (Object.hasOwn(group.attributes.transactions, ii)) {
                // properties of the transaction, used in the generation of the chart:
                let transaction = group.attributes.transactions[ii];
                this.parseTransaction(transaction);
            }
        }
    }
    /**
     * Filter a journal split by account and route its amount to the appropriate flow builder.
     *
     * @param {object} transaction API journal split with source and destination IDs, transaction type, transaction and primary currency amounts, and flow metadata.
     *
     * @returns {void} Accumulates recognized deposit or withdrawal flows that pass the account filter.
     */
    parseTransaction(transaction) {
        // console.log('Will now process transaction #', transaction.transaction_journal_id);
        let sourceId = parseInt(transaction.source_id);
        let destinationId = parseInt(transaction.destination_id);
        if (this.accounts.length > 0 && !this.accounts.includes(sourceId) && !this.accounts.includes(destinationId)) {
            // console.log("Ignore this one");
            return;
        }
        let currencyCode = transaction.currency_code;
        let amount = parseFloat(transaction.amount);
        if (this.convertToPrimary) {
            currencyCode = transaction.primary_currency_code;
            amount = parseFloat(transaction.pc_amount);
        }

        // eerst een som van alle items.
        // toch daarna pas groepere zodat je de X grootste overhoudt.

        if ("deposit" === transaction.type) {
            this.parseDeposit(transaction, currencyCode, amount);
            return;
        }

        if ("withdrawal" === transaction.type) {
            this.parseWithdrawal(transaction, currencyCode, amount);
        }
    }

    /**
     * Accumulate a withdrawal through the total-money node, its budget and category, and its expense account.
     *
     * @param {object} transaction Withdrawal journal with budget, category, and destination account IDs and names.
     * @param {string} currencyCode Currency used for this flow, after any primary-currency conversion.
     * @param {number} amount Withdrawal amount in the selected flow currency.
     *
     * @returns {void} Increments the three outgoing flow totals and stores their display labels.
     */
    parseWithdrawal(transaction, currencyCode, amount) {
        // console.log('Process as withdrawal');
        /*
        Three entries in the sankey diagram for withdrawals:
        1. From the big box to a budget.
        2. From a budget to a category.
        3. From a category to an expense account.
        */
        const allMoneyFlowKey = this.translations.all_money + "-" + currencyCode;
        let budget = this.getObjectName("budget", transaction.budget_name, "out", currencyCode);
        let category = this.getObjectName("category", transaction.category_name, "out", currencyCode);
        let expenseAccount = this.getObjectName("account", transaction.destination_name, "out", currencyCode);

        let budgetId = null === transaction.budget_id ? 0 : parseInt(transaction.budget_id);
        let categoryId = null === transaction.category_id ? 0 : parseInt(transaction.category_id);
        let accountId = parseInt(transaction.destination_id);

        let budgetLabel = this.getLabel("budget", transaction.budget_name, currencyCode);
        let categoryLabel = this.getLabel("category", transaction.category_name, currencyCode);
        let accountLabel = this.getLabel("account", transaction.destination_name, currencyCode);
        // labels:
        let flowKey;
        this.processedData.labels[budget] = budgetLabel;
        this.processedData.labels[category] = categoryLabel;
        this.processedData.labels[expenseAccount] = accountLabel;

        // first one, from all your money to a budget.

        flowKey = allMoneyFlowKey + "-" + budget + "-" + currencyCode;

        if (!Object.hasOwn(this.processedData.amounts, flowKey)) {
            this.processedData.amounts[flowKey] = {
                flowKey: flowKey,
                from: this.translations.all_money + (this.convertToPrimary ? " (" + currencyCode + ")" : ""),
                to: budget,
                amount: 0,
                type: "from-all",
                id: budgetId,
                currency_code: currencyCode,
            };
        }
        this.processedData.amounts[flowKey].amount += amount;

        // second one, from the budget to a category:
        flowKey = budget + "-" + category + "-" + currencyCode;

        if (!Object.hasOwn(this.processedData.amounts, flowKey)) {
            this.processedData.amounts[flowKey] = {
                flowKey: flowKey,
                from: budget,
                to: category,
                amount: 0,
                type: "from-budget",
                id: categoryId,
                currency_code: currencyCode,
            };
        }
        // console.log('Add expense to flow "'+flowKey+'"');
        this.processedData.amounts[flowKey].amount += amount;

        // third one, from category to account.
        flowKey = category + "-" + expenseAccount + "-" + currencyCode;

        if (!Object.hasOwn(this.processedData.amounts, flowKey)) {
            this.processedData.amounts[flowKey] = {
                flowKey: flowKey,
                from: category,
                to: expenseAccount,
                amount: 0,
                type: "from-category",
                id: accountId,
                currency_code: currencyCode,
            };
        }
        this.processedData.amounts[flowKey].amount += amount;
    }

    /**
     * Accumulate a deposit from its revenue account through its category to the total-money node.
     *
     * @param {object} transaction Deposit journal with source account and category IDs and names.
     * @param {string} currencyCode Currency used for the deposit flow, after any primary-currency conversion.
     * @param {number} amount Deposit amount in the selected flow currency.
     *
     * @returns {void} Increments the two incoming flow totals and stores their display labels.
     */
    parseDeposit(transaction, currencyCode, amount) {
        // console.log('Process as deposit');
        /*
        Two entries in the sankey diagram for deposits:
        1. From the revenue account (source) to a category (in).
        2. From the category (in) to the big inbox.
        */
        const allMoneyFlowKey = this.translations.all_money + "-" + currencyCode;
        let category = this.getObjectName("category", transaction.category_name, "in", currencyCode);
        let account = this.getObjectName("account", transaction.source_name, "in", currencyCode);

        let accountId = parseInt(transaction.source_id);
        let categoryId = null === transaction.category_id ? 0 : parseInt(transaction.category_id);
        // labels
        let flowKey;
        this.processedData.labels[category] = this.getLabel("category", transaction.category_name, currencyCode);
        this.processedData.labels[account] = this.getLabel("account", transaction.source_name, currencyCode);

        // this is the first one, from account to category.
        flowKey = account + "-" + category + "-" + currencyCode;
        if (!Object.hasOwn(this.processedData.amounts, flowKey)) {
            this.processedData.amounts[flowKey] = {
                flowKey: flowKey,
                from: account,
                to: category,
                amount: 0,
                type: "to-category",
                id: accountId,
                currency_code: currencyCode,
            };
        }
        this.processedData.amounts[flowKey].amount += amount;

        // this is the second one, from category to "all your money"
        flowKey = category + "-" + allMoneyFlowKey;
        if (!Object.hasOwn(this.processedData.amounts, flowKey)) {
            this.processedData.amounts[flowKey] = {
                flowKey: flowKey,
                from: category,
                to: this.translations.all_money + (this.convertToPrimary ? " (" + currencyCode + ")" : ""),
                amount: 0,
                type: "to-expense",
                id: categoryId,
                currency_code: currencyCode,
            };
        }
        this.processedData.amounts[flowKey].amount += amount;
    }

    /**
     * Build a Sankey node identifier, distinguishing flows by currency unless converted to primary currency.
     *
     * @param {string} type Entity represented by the node: category, account, or budget.
     * @param {string|null} name Entity's display name, or null for the translated unknown label.
     * @param {"in"|"out"} direction Incoming or outgoing flow for accounts and categories; unused for budgets.
     * @param {string} code Flow currency code, omitted from the node identifier in primary-currency mode.
     *
     * @returns {string|undefined} Node identifier incorporating entity, direction where applicable, and currency when enabled; undefined for an unsupported type.
     */
    getObjectName(type, name, direction, code) {
        if (true === this.convertToPrimary) {
            return this.getObjectNameWithoutCurrency(type, name, direction);
        }
        return this.getObjectNameWithCurrency(type, name, direction, code);
    }

    /**
     * Build a display label for a flow node in the current currency mode.
     *
     * @param {string} type Entity represented by the node: category, account, or budget.
     * @param {string|null} name Entity name, or null for the translated unknown label.
     * @param {string} code Flow currency code to append when primary-currency mode is off.
     *
     * @returns {string|undefined} Localized entity label, with a currency suffix when appropriate, or undefined for an unsupported type.
     */
    getLabel(type, name, code) {
        if (true === this.convertToPrimary) {
            return this.getLabelWithoutCurrency(type, name);
        }
        return this.getLabelWithCurrency(type, name, code);
    }

    /**
     * Format an entity's display label without a currency suffix.
     *
     * @param {string} type Entity type selecting the category, account, or budget label format.
     * @param {string|null} name Entity name, or null to use the translated unknown label.
     *
     * @returns {string|undefined} Localized label without currency, or undefined for an unsupported type.
     */
    getLabelWithoutCurrency(type, name) {
        if ("category" === type) {
            return null === name ? this.translations.unknown_category : this.translations.category + ' "' + name + '"';
        }
        if ("account" === type) {
            return null === name ? this.translations.unknown_account : name;
        }
        if ("budget" === type) {
            return null === name ? this.translations.unknown_budget : this.translations.budget + ' "' + name + '"';
        }
        console.error('[a] Cannot handle: type:"' + type + '"');
    }
    /**
     * Format an entity's display label with its flow currency.
     *
     * @param {string} type Entity type selecting the category, account, or budget label format.
     * @param {string|null} name Entity name, or null to use the translated unknown label.
     * @param {string} code Currency code appended in parentheses.
     *
     * @returns {string|undefined} Localized label with the currency suffix, or undefined for an unsupported type.
     */
    getLabelWithCurrency(type, name, code) {
        if ("category" === type) {
            return (
                (null === name ? this.translations.unknown_category : this.translations.category + ' "' + name + '"') +
                " (" +
                code +
                ")"
            );
        }
        if ("account" === type) {
            return (null === name ? this.translations.unknown_account : name) + " (" + code + ")";
        }
        if ("budget" === type) {
            return (
                (null === name ? this.translations.unknown_budget : this.translations.budget + ' "' + name + '"') +
                " (" +
                code +
                ")"
            );
        }
        console.error('[b] Cannot handle: type:"' + type + '"');
    }

    /**
     * Build a Sankey node identifier that distinguishes incoming and outgoing flows but not currencies.
     *
     * @param {string} type Type of entity represented: category, account, or budget.
     * @param {string|null} name Entity name, or null for the translated unknown label.
     * @param {"in"|"out"} direction Incoming or outgoing flow for accounts and categories; ignored for budgets.
     *
     * @returns {string|undefined} Localized node identifier without currency, or undefined for an unsupported type.
     */
    getObjectNameWithoutCurrency(type, name, direction) {
        if ("category" === type) {
            let catName =
                null === name ? this.translations.unknown_category : this.translations.category + ' "' + name + '"';
            let directionText = "in" === direction ? this.translations.in : this.translations.out;
            return catName + " (" + directionText + ")";
        }
        if ("account" === type) {
            let accountName = null === name ? this.translations.unknown_account : name;
            let directionText = "in" === direction ? this.translations.in : this.translations.out;
            let fullAccountName =
                "in" === direction
                    ? this.translations.revenue_account + ' "' + accountName + '"'
                    : this.translations.expense_account + ' "' + accountName + '"';
            return fullAccountName + " (" + directionText + ")";
        }
        if ("budget" === type) {
            return null === name ? this.translations.unknown_budget : this.translations.budget + ' "' + name + '"';
        }
        console.error('[a] Cannot handle: type:"' + type + '", dir: "' + direction + '"');
    }

    /**
     * Build a currency-specific Sankey node identifier.
     *
     * @param {string} type Type of entity represented: category, account, or budget.
     * @param {string|null} name Entity name, or null for the translated unknown label.
     * @param {"in"|"out"} direction Incoming or outgoing flow for accounts and categories; ignored for budgets.
     * @param {string} code Flow currency used to distinguish nodes for the same entity.
     *
     * @returns {string|undefined} Localized node identifier with currency and, for accounts or categories, direction; undefined for an unsupported type.
     */
    getObjectNameWithCurrency(type, name, direction, code) {
        if ("category" === type) {
            let catName =
                null === name ? this.translations.unknown_category : this.translations.category + ' "' + name + '"';
            let directionText = "in" === direction ? this.translations.in : this.translations.out;
            return catName + " (" + directionText + ", " + code + ")";
        }
        if ("account" === type) {
            let accountName = null === name ? this.translations.unknown_account : name;
            let directionText = "in" === direction ? this.translations.in : this.translations.out;
            let fullAccountName =
                "in" === direction
                    ? this.translations.revenue_account + ' "' + accountName + '"'
                    : this.translations.expense_account + ' "' + accountName + '"';
            return fullAccountName + " (" + directionText + ", " + code + ")";
        }
        if ("budget" === type) {
            return (
                (null === name ? this.translations.unknown_budget : this.translations.budget + ' "' + name + '"') +
                " (" +
                code +
                ")"
            );
        }
        console.error('[b] Cannot handle: type:"' + type + '", dir: "' + direction + '"');
    }

    /**
     * Select a Sankey node color based on the content of its translated identifier.
     *
     * @param {string} key Node identifier such as a translated revenue account, budget, or total-money node.
     *
     * @returns {string} CSS color name for the first matching node classification, with red as the fallback.
     */
    getColor(key) {
        if (key.includes(this.translations.revenue_account)) {
            return "forestgreen";
        }
        if (key.includes("(" + this.translations.in + ",")) {
            return "green";
        }

        if (key.includes(this.translations.budget) || key.includes(this.translations.unknown_budget)) {
            return "Orchid";
        }
        if (key.includes("(" + this.translations.out + ",")) {
            return "MediumOrchid";
        }

        if (key.includes(this.translations.all_money)) {
            return "blue";
        }
        return "red";
    }
    /**
     * Draw the Sankey chart on its configured canvas, or update its existing dataset.
     *
     * @param {object} options Chart.js Sankey configuration with flow data in options.data.datasets.
     *
     * @returns {void} Stores a new Chart instance or updates the existing chart in place without returning it.
     */
    drawChart(options) {
        if (null !== this.chart) {
            this.chart.data.datasets = options.data.datasets;
            this.chart.update();
            return;
        }
        // console.log(options);
        Chart.register(LinearScale, SankeyController, Flow);
        this.chart = new Chart(document.getElementById(this.holder).getContext("2d"), options);
    }
}
