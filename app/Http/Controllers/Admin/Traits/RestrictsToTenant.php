<?php

namespace App\Http\Controllers\Admin\Traits;

use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

trait RestrictsToTenant
{
    protected function denyAccessIfNotTenantUser(): void
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if (!$user || $user->isPlatformAdmin() || !$user->organisation_id) {
            CRUD::denyAccess(['list', 'create', 'update', 'delete', 'show']);
        }
    }
}
