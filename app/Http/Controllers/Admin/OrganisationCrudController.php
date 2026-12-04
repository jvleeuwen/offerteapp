<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\OrganisationRequest;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class OrganisationCrudController extends CrudController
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
        CRUD::setModel(\App\Models\Organisation::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/organisation');
        CRUD::setEntityNameStrings('organisatie', 'organisaties');

        if (!backpack_user()->is_super_admin) {
            CRUD::denyAccess(['list', 'create', 'update', 'delete', 'show']);
        }
    }

    protected function setupListOperation(): void
    {
        CRUD::column('name')->label('Bedrijfsnaam');
        CRUD::column('prefix')->label('Offerte prefix');
        CRUD::column('kvk_number')->label('KvK-nummer');
        CRUD::column('city')->label('Plaats');
        CRUD::column('email')->label('E-mail');
        CRUD::column('logo')
            ->label('Logo')
            ->type('image')
            ->disk('public')
            ->height('40px')
            ->width('40px');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(OrganisationRequest::class);

        CRUD::field('name')->label('Bedrijfsnaam');
        CRUD::field('prefix')
            ->label('Offerte prefix (bijv. MBM)')
            ->attributes([
                'maxlength' => 10,
                'placeholder' => 'Laat leeg om automatisch de eerste 3 letters van de naam te gebruiken',
            ]);
        CRUD::field('kvk_number')->label('KvK-nummer');
        CRUD::field('btw_number')->label('BTW-nummer');
        CRUD::field('address')->label('Adres');
        CRUD::field('postal_code')->label('Postcode');
        CRUD::field('city')->label('Plaats');
        CRUD::field('email')->label('E-mail')->type('email');
        CRUD::field('phone')->label('Telefoonnummer');
        CRUD::field('btw_exempt')
            ->label('Vrijgesteld van BTW (geen BTW-afdracht / KOR)')
            ->type('checkbox');
        CRUD::field('logo')
            ->label('Bedrijfslogo')
            ->type('upload')
            ->withFiles(true);



        CRUD::field('primary_color')
            ->label('Primaire huisstijlkleur (koppen & accenten)')
            ->type('color')
            ->default('#1e293b')
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('secondary_color')
            ->label('Secundaire kleur (knoppen & lijnen)')
            ->type('color')
            ->default('#3b82f6')
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('quote_footer')
            ->label('Standaard voettekst op offertes (bijv. IBAN, betalingsvoorwaarden)')
            ->type('textarea');
        CRUD::field('auto_calculate_mileage')
            ->label('Automatisch kilometerregistratie (heen & terug) aanmaken bij elke order')
            ->type('checkbox');

        CRUD::field('mileage_rate')
            ->label('Kilometervergoeding per km (€)')
            ->type('number')
            ->default(0.23)
            ->attributes(['step' => '0.001']);
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
    }

    public function store()
    {
        $uploadedLogo = request()->file('logo');
        request()->request->remove('logo');
        $response = $this->traitStore();

        if ($uploadedLogo) {
            $path = $uploadedLogo->store('logos', 'public');
            $this->crud->entry->update(['logo' => $path]);
        }

        return $response;
    }

    public function update()
    {
        $uploadedLogo = request()->file('logo');
        request()->request->remove('logo');
        $response = $this->traitUpdate();

        if ($uploadedLogo) {
            $path = $uploadedLogo->store('logos', 'public');
            $this->crud->entry->update(['logo' => $path]);
        }

        return $response;
    }

    // protected function handleLogoUpload(): void
    // {
    //     if (request()->hasFile('logo')) {
    //         $path = request()->file('logo')->store('logos', 'public');
    //         $this->crud->entry->update(['logo' => $path]);
    //     }
    // }
}
