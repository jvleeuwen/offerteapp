{{-- This file is used for menu items by any Backpack v7 theme --}}
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('dashboard') }}"><i class="la la-home nav-icon"></i> {{ trans('backpack::base.dashboard') }}</a></li>

<x-backpack::menu-item title="Customers" icon="la la-question" :link="backpack_url('customer')" />
<x-backpack::menu-item title="Quotes" icon="la la-question" :link="backpack_url('quote')" />
<x-backpack::menu-item title="Products" icon="la la-question" :link="backpack_url('product')" />
<x-backpack::menu-item title="Orders" icon="la la-shopping-cart" :link="backpack_url('order')" />
@if(backpack_user()?->is_super_admin)
    <x-backpack::menu-item title="Organisations" icon="la la-building" :link="backpack_url('organisation')" />
    <x-backpack::menu-item title="Users" icon="la la-user-shield" :link="backpack_url('user')" />
@endif

@php
    $userOrg = backpack_user()?->organisation;
@endphp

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

    <!-- @if($userOrg->logo)
        <li class="nav-item d-flex align-items-center me-3">
            <img src="{{ Storage::disk('public')->url($userOrg->logo) }}" alt="{{ $userOrg->name }}" style="max-height: 34px; border-radius: 4px;">
        </li>
    @endif -->
@endif

<x-backpack::menu-item title="Mileage logs" icon="la la-question" :link="backpack_url('mileage-log')" />
<x-backpack::menu-item title="Boekhouding & BTW" icon="la la-chart-bar" :link="backpack_url('reports/btw')" />
