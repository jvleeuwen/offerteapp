<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\OrganisationRequest;
use App\Models\Organisation;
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

    public function setup(): void
    {
        CRUD::setModel(Organisation::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/organisation');
        CRUD::setEntityNameStrings('organisatie', 'organisaties');

        $user = backpack_user();

        if (!$user->isPlatformAdmin()) {
            // Tenant users can only view/edit their own organisation settings
            CRUD::denyAccess(['create', 'delete']);
            $this->crud->addClause('where', 'id', $user->organisation_id);
        }
    }

    protected function setupListOperation(): void
    {
        CRUD::column('name')->label('Bedrijfsnaam');
        CRUD::column('prefix')->label('Offerte prefix');
        CRUD::column('kvk_number')->label('KvK-nummer');
        CRUD::column('email')->label('E-mail');

        if (!backpack_user()->isPlatformAdmin()) {
            CRUD::column('city')->label('Plaats');
            CRUD::column('logo')
                ->label('Logo')
                ->type('image')
                ->disk('public')
                ->prefix('storage/')
                ->height('40px')
                ->width('40px');
        }
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(OrganisationRequest::class);

        if (backpack_user()->isPlatformAdmin()) {
            // Platform Admin: only basic tenant provisioning fields
            CRUD::field('name')->label('Bedrijfsnaam');
            CRUD::field('prefix')->label('Offerte prefix (bijv. MBM)')->attributes(['maxlength' => 10]);
            CRUD::field('kvk_number')->label('KvK-nummer');
            CRUD::field('btw_number')->label('BTW-nummer');
            CRUD::field('email')->label('E-mail')->type('email');
            CRUD::field('btw_exempt')->label('Vrijgesteld van BTW (KOR)')->type('checkbox');
            CRUD::field('auto_calculate_mileage')->label('Automatisch kilometerregistratie inschakelen')->type('checkbox');
            CRUD::field('mileage_rate')->label('Kilometervergoeding per km (€)')->type('number')->default(0.23)->attributes(['step' => '0.001']);
            return;
        }

        // Tenant User: full self-service organisation configuration
        CRUD::field('name')->label('Bedrijfsnaam');
        CRUD::field('prefix')->label('Offerte prefix (bijv. MBM)')->attributes(['maxlength' => 10]);
        CRUD::field('kvk_number')->label('KvK-nummer');
        CRUD::field('btw_number')->label('BTW-nummer');
        CRUD::field('address')->label('Adres');
        CRUD::field('postal_code')->label('Postcode');
        CRUD::field('city')->label('Plaats');
        CRUD::field('email')->label('E-mail')->type('email');
        CRUD::field('phone')->label('Telefoonnummer');
        CRUD::field('btw_exempt')->label('Vrijgesteld van BTW (geen BTW-afdracht / KOR)')->type('checkbox');
        CRUD::field('logo')->label('Bedrijfslogo')->type('upload')->withFiles(true);

        CRUD::field('primary_color')->label('Primaire huisstijlkleur')->type('color')->default('#1e293b')->wrapper(['class' => 'form-group col-md-6']);
        CRUD::field('secondary_color')->label('Secundaire kleur')->type('color')->default('#3b82f6')->wrapper(['class' => 'form-group col-md-6']);
        CRUD::field('quote_footer')->label('Standaard voettekst op offertes')->type('textarea');
        CRUD::field('auto_calculate_mileage')->label('Automatisch kilometerregistratie (heen & terug) aanmaken bij elke order')->type('checkbox');
        CRUD::field('mileage_rate')->label('Kilometervergoeding per km (€)')->type('number')->default(0.23)->attributes(['step' => '0.001']);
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

        if ($uploadedLogo && !backpack_user()->isPlatformAdmin()) {
            $path = $uploadedLogo->store('logos', 'public');
            $this->crud->entry->update(['logo' => $path]);
        }

        return $response;
    }

    public function update()
    {
        if (!backpack_user()->isPlatformAdmin() && (int) $this->crud->getCurrentEntryId() !== (int) backpack_user()->organisation_id) {
            abort(403);
        }

        $uploadedLogo = request()->file('logo');
        request()->request->remove('logo');
        $response = $this->traitUpdate();

        if ($uploadedLogo && !backpack_user()->isPlatformAdmin()) {
            $path = $uploadedLogo->store('logos', 'public');
            $this->crud->entry->update(['logo' => $path]);
        }

        return $response;
    }
}
