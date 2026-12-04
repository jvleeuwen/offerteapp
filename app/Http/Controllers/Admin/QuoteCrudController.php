<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\QuoteRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\Quote;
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

    public function setup(): void
    {
        CRUD::setModel(Quote::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/quote');
        CRUD::setEntityNameStrings('offerte', 'offertes');
        if (backpack_user()->isPlatformAdmin() || !backpack_user()->organisation_id) {
            CRUD::denyAccess(['list', 'create', 'update', 'delete', 'show']);
        }
    }

    protected function setupListOperation(): void
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if ($user?->isPlatformAdmin()) {
            CRUD::column('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->attribute('name')
                ->model(Organisation::class);
        }

        CRUD::column('quote_number')->label('Offertenummer');
        CRUD::column('customer_id')->type('select')->entity('customer')->attribute('company_name')->model(Customer::class)->label('Klant');
        CRUD::column('quote_date')->type('date')->label('Datum');
        CRUD::column('valid_until')->type('date')->label('Geldig tot');
        CRUD::column('status')->type('select_from_array')->options([
            'draft'     => 'Concept',
            'sent'      => 'Verzonden',
            'accepted'  => 'Geaccepteerd',
            'converted' => 'Omgezet naar order',
            'rejected'  => 'Afgewezen',
        ]);
        CRUD::column('total')->type('number')->prefix('€ ')->decimals(2)->label('Totaal (incl. BTW)');

        CRUD::addButtonFromView('line', 'download_pdf', 'download_pdf', 'beginning');
        CRUD::addButtonFromView('line', 'convert_to_order', 'convert_to_order', 'beginning');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(QuoteRequest::class);

        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if ($user?->isPlatformAdmin()) {
            CRUD::field('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->model(Organisation::class)
                ->attribute('name');
        }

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

        CRUD::field('status')->label('Status')->type('select_from_array')->options([
            'draft'     => 'Concept',
            'sent'      => 'Verzonden',
            'accepted'  => 'Geaccepteerd',
            'converted' => 'Omgezet naar order',
            'rejected'  => 'Afgewezen',
        ])->default('draft');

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

    public function store()
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        $orgId = ($user && $user->isPlatformAdmin())
            ? (request()->input('organisation_id') ?? $user->organisation_id)
            : $user?->organisation_id;

        request()->merge([
            'quote_number' => Quote::generateQuoteNumber((int) $orgId),
        ]);

        $response = $this->traitStore();
        $this->syncQuoteItems($this->crud->entry);
        return $response;
    }

    public function update()
    {
        $response = $this->traitUpdate();
        $this->syncQuoteItems($this->crud->entry);
        return $response;
    }

    protected function syncQuoteItems(Quote $quote): void
    {
        $isBtwExempt = (bool) $quote->organisation?->btw_exempt;
        $items = request()->input('items', []);
        $quote->items()->delete();

        foreach ($items as $item) {
            if (!empty($item['description'])) {
                $quote->items()->create([
                    'product_id'     => $item['product_id'] ?: null,
                    'description'    => $item['description'],
                    'quantity'       => $item['quantity'] ?? 1,
                    'unit_price'     => $item['unit_price'] ?? 0,
                    'btw_percentage' => $isBtwExempt ? 0 : ($item['btw_percentage'] ?? 21),
                ]);
            }
        }

        $quote->recalculateTotals();
    }

    public function downloadPdf(int $id)
    {
        $quote = Quote::with(['organisation', 'customer', 'items'])->findOrFail($id);
        $pdf = Pdf::loadView('pdf.quote', compact('quote'));

        return $pdf->stream($quote->quote_number . '.pdf');
    }

    public function convertToOrder(int $id)
    {
        $quote = Quote::with(['items', 'order'])->findOrFail($id);

        if ($quote->order) {
            \Alert::warning('Deze offerte is al omgezet naar order ' . $quote->order->order_number)->flash();
            return redirect()->back();
        }

        $order = Order::create([
            'organisation_id' => $quote->organisation_id,
            'customer_id'     => $quote->customer_id,
            'quote_id'        => $quote->id,
            'order_number'    => Order::generateOrderNumber($quote->organisation_id),
            'order_date'      => now()->toDateString(),
            'payment_method'  => 'overboeking',
            'payment_status'  => 'open',
            'notes'           => $quote->notes,
        ]);

        $isBtwExempt = (bool) $quote->organisation?->btw_exempt;

        foreach ($quote->items as $item) {
            $order->items()->create([
                'product_id'     => $item->product_id,
                'description'    => $item->description,
                'quantity'       => $item->quantity,
                'unit_price'     => $item->unit_price,
                'btw_percentage' => $isBtwExempt ? 0 : $item->btw_percentage,
            ]);
        }

        $order->recalculateTotals();
        $quote->update(['status' => 'converted']);
        $order->createAutomaticMileageIfEnabled();

        \Alert::success('Offerte omgezet naar order ' . $order->order_number)->flash();
        return redirect(backpack_url('order/' . $order->id . '/edit'));
    }
}
