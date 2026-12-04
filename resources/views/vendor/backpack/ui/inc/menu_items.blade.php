@php
    $user = backpack_user();
    $isPlatformAdmin = (bool) ($user?->is_platform_admin ?? false);
    $userOrg = !$isPlatformAdmin ? $user?->organisation : null;
@endphp

<x-backpack::menu-item title="Dashboard" icon="la la-home" :link="backpack_url('dashboard')" />

@if($isPlatformAdmin)
    <x-backpack::menu-separator title="Platformbeheer" />
    <x-backpack::menu-item title="Organisaties" icon="la la-building" :link="backpack_url('organisation')" />
    <x-backpack::menu-item title="Gebruikers" icon="la la-user-shield" :link="backpack_url('user')" />
@else
    <x-backpack::menu-item title="Offertes" icon="la la-file-invoice" :link="backpack_url('quote')" />
    <x-backpack::menu-item title="Orders" icon="la la-shopping-cart" :link="backpack_url('order')" />
    <x-backpack::menu-item title="Klanten" icon="la la-users" :link="backpack_url('customer')" />
    <x-backpack::menu-item title="Producten" icon="la la-box" :link="backpack_url('product')" />
    <x-backpack::menu-item title="Kilometers" icon="la la-car" :link="backpack_url('mileage-log')" />
    <x-backpack::menu-item title="Boekhouding & BTW" icon="la la-chart-bar" :link="backpack_url('reports/btw')" />

    <x-backpack::menu-separator title="Instellingen" />
    <x-backpack::menu-item title="Mijn Organisatie" icon="la la-cog" :link="backpack_url('organisation')" />
    @if($user?->isOrganisationAdmin())
        <x-backpack::menu-item title="Gebruikers" icon="la la-users-cog" :link="backpack_url('user')" />
        <x-backpack::menu-item title="Audit Log" icon="la la-history" :link="backpack_url('audit-log')" />
    @endif
@endif

@if($userOrg)
    @push('after_styles')
    <style>
        :root {
            --tblr-primary: {{ $userOrg->primary_color ?? '#1e293b' }};
        }
        .btn-primary {
            background-color: {{ $userOrg->primary_color ?? '#1e293b' }} !important;
            border-color: {{ $userOrg->primary_color ?? '#1e293b' }} !important;
        }
        .navbar-brand-image {
            max-height: 36px;
        }
    </style>
    @endpush
@endif
