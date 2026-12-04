<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Quotes\ConvertQuoteToOrderAction;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Admin\Traits\RestrictsToTenant;
use App\Http\Requests\QuoteRequest;
use App\Models\Customer;
use App\Models\Quote;
use App\Services\LineItemSyncService;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;
use Barryvdh\DomPDF\Facade\Pdf;

class QuoteCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation {
        store as traitStore;
    }
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation {
        update as traitUpdate;
    }
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;
    use RestrictsToTenant;

    public function setup(): void
    {
        CRUD::setModel(Quote::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/quote');
        CRUD::setEntityNameStrings('offerte', 'offertes');
        $this->denyAccessIfNotTenantUser();
    }

    protected function setupListOperation(): void
    {
        CRUD::column('quote_number')->label('Offertenummer');
        CRUD::column('customer_id')->type('select')->entity('customer')->attribute('company_name')->model(Customer::class)->label('Klant');
        CRUD::column('quote_date')->type('date')->label('Datum');
        CRUD::column('valid_until')->type('date')->label('Geldig tot');
        CRUD::column('status')
            ->label('Status')
            ->type('closure')
            ->function(fn ($entry) => $entry->status->label());
        CRUD::column('total')->type('number')->prefix('€ ')->decimals(2)->label('Totaal (incl. BTW)');

        CRUD::addButtonFromView('line', 'download_pdf', 'download_pdf', 'beginning');
        CRUD::addButtonFromView('line', 'convert_to_order', 'convert_to_order', 'beginning');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(QuoteRequest::class);

        CRUD::field('customer_id')
            ->label('Klant')
            ->type('select')
            ->entity('customer')
            ->model(Customer::class)
            ->attribute('company_name');

        CRUD::field('quote_number')
            ->label('Offertenummer')
            ->default(Quote::generateQuoteNumber())
            ->attributes(['readonly' => 'readonly']);

        CRUD::field('quote_date')->label('Offertedatum')->type('date')->default(date('Y-m-d'));
        CRUD::field('valid_until')->label('Geldig tot')->type('date')->default(date('Y-m-d', strtotime('+14 days')));

        CRUD::field('status')
            ->label('Status')
            ->type('select_from_array')
            ->options(QuoteStatus::options())
            ->default(QuoteStatus::Draft->value);

        CRUD::field('items')
            ->label('Offerteregels')
            ->type('quote_items');

        CRUD::field('notes')->label('Opmerkingen')->type('textarea');
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
        CRUD::modifyField('quote_number', [
            'default'    => null,
            'attributes' => ['readonly' => 'readonly'],
        ]);
    }

    public function store(LineItemSyncService $lineItemSync)
    {
        request()->merge([
            'quote_number' => Quote::generateQuoteNumber((int) backpack_user()->organisation_id),
        ]);

        $response = $this->traitStore();
        $lineItemSync->sync($this->crud->entry, (array) request()->input('items', []));

        return $response;
    }

    public function update(LineItemSyncService $lineItemSync)
    {
        $response = $this->traitUpdate();
        $lineItemSync->sync($this->crud->entry, (array) request()->input('items', []));

        return $response;
    }

    public function downloadPdf(int $id)
    {
        $quote = Quote::with(['organisation', 'customer', 'items'])->findOrFail($id);
        $pdf = Pdf::loadView('pdf.quote', compact('quote'));

        return $pdf->stream($quote->quote_number . '.pdf');
    }

    public function convertToOrder(int $id, ConvertQuoteToOrderAction $convertAction)
    {
        $quote = Quote::with(['items', 'order', 'organisation', 'customer'])->findOrFail($id);

        if ($quote->order) {
            \Alert::warning('Deze offerte is al omgezet naar order ' . $quote->order->order_number)->flash();
            return redirect()->back();
        }

        $order = $convertAction->execute($quote);

        \Alert::success('Offerte omgezet naar order ' . $order->order_number)->flash();
        return redirect(backpack_url('order/' . $order->id . '/edit'));
    }
}
