<?php

declare(strict_types=1);

namespace FireflyIII\View\Components\Form\Alpine;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

final class TransactionCurrency extends Component
{
    public string $value;

    /**
     * Create a new component instance.
     *
     * @param string $value Name of the Alpine.js property the currency select is bound to with x-model, such as "administration.currency_id".
     */
    public function __construct(string $value)
    {
        $this->value = $value;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View The components/form/alpine/transaction-currency.blade.php view that renders this component.
     */
    #[Override]
    public function render(): View
    {
        return view('components.form.alpine.transaction-currency');
    }
}
