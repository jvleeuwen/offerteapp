<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Traits\RestrictsToTenant;
use App\Models\AuditLog;
use App\Models\User;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class AuditLogCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;
    use RestrictsToTenant;

    public function setup(): void
    {
        CRUD::setModel(AuditLog::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/audit-log');
        CRUD::setEntityNameStrings('auditlog', 'auditlogs');
        $this->denyAccessIfNotTenantUser();

        /** @var User|null $user */
        $user = backpack_user();
        if (!$user || !$user->isOrganisationAdmin()) {
            CRUD::denyAccess(['list', 'show']);
        }
    }

    protected function setupListOperation(): void
    {
        $this->crud->orderBy('id', 'desc');

        CRUD::column('created_at')->type('datetime')->label('Tijdstip');
        CRUD::column('user_id')
            ->label('Gebruiker')
            ->type('select')
            ->entity('user')
            ->attribute('name')
            ->model(User::class);
        CRUD::column('event_label')->label('Actie');
        CRUD::column('model_label')->label('Onderdeel');
        CRUD::column('subject_label')->label('Kenmerk');
        CRUD::column('ip_address')->label('IP-adres');
    }

    protected function setupShowOperation(): void
    {
        $this->setupListOperation();

        CRUD::column('old_values')
            ->label('Oude waarden')
            ->type('closure')
            ->function(fn ($entry) => $entry->old_values ? json_encode($entry->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '-');

        CRUD::column('new_values')
            ->label('Nieuwe waarden')
            ->type('closure')
            ->function(fn ($entry) => $entry->new_values ? json_encode($entry->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '-');
    }
}
