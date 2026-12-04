<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\MileageLogRequest;
use App\Models\Customer;
use App\Models\MileageLog;
use App\Models\Organisation;
use App\Services\DistanceCalculator;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;
use Illuminate\Http\Request;

class MileageLogCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;

    public function setup(): void
    {
        CRUD::setModel(MileageLog::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/mileage-log');
        CRUD::setEntityNameStrings('rit', 'kilometerregistratie');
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

        CRUD::column('trip_date')->type('date')->label('Datum');
        CRUD::column('customer_id')
            ->label('Klant')
            ->type('select')
            ->entity('customer')
            ->attribute('company_name')
            ->model(Customer::class);
        CRUD::column('from_address')->label('Van');
        CRUD::column('to_address')->label('Naar');
        CRUD::column('is_round_trip')->type('boolean')->label('Retour');
        CRUD::column('distance_km')->type('number')->decimals(2)->suffix(' km')->label('Afstand');
        CRUD::column('total_deduction')->type('number')->prefix('€ ')->decimals(2)->label('Winstaftrek');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(MileageLogRequest::class);

        /** @var \App\Models\User|null $user */
        $user = backpack_user();
        $userOrg = $user?->organisation;
        $defaultFrom = $userOrg ? $userOrg->full_address : '';
        $defaultRate = $userOrg ? $userOrg->mileage_rate : 0.23;

        if ($user?->isPlatformAdmin()) {
            CRUD::field('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->model(Organisation::class)
                ->attribute('name');
        }

        CRUD::field('trip_date')
            ->label('Ritdatum')
            ->type('date')
            ->default(date('Y-m-d'))
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('customer_id')
            ->label('Klant (optioneel — vult Naar-adres automatisch in)')
            ->type('select')
            ->entity('customer')
            ->model(Customer::class)
            ->attribute('company_name')
            ->allows_null(true)
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('from_address')
            ->label('Van adres')
            ->default($defaultFrom)
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('to_address')
            ->label('Naar adres')
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('is_round_trip')
            ->label('Heen en terug (retourrit — afstand x2)')
            ->type('checkbox')
            ->default(true);

        CRUD::field('calculator')
            ->type('mileage_calculator');

        CRUD::field('distance_km')
            ->label('Totaal aantal kilometers (handmatig aanpasbaar)')
            ->type('number')
            ->attributes(['step' => '0.01'])
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('rate_per_km')
            ->label('Vergoeding per km (€)')
            ->type('number')
            ->default($defaultRate)
            ->attributes(['step' => '0.001'])
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('notes')->label('Omschrijving / Reden van rit');
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
    }

    public function calculateDistance(Request $request)
    {
        $km = DistanceCalculator::calculateKm(
            (string) $request->input('from_address'),
            (string) $request->input('to_address'),
            (bool) $request->input('is_round_trip', true)
        );

        return response()->json(['distance_km' => $km]);
    }
}
