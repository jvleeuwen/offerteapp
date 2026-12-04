@if($entry->status === \App\Enums\QuoteStatus::Accepted && !$entry->order)
    <a href="{{ url($crud->route . '/' . $entry->getKey() . '/convert-to-order') }}"
       onclick="return confirm('Weet je zeker dat je deze offerte wilt omzetten naar een order?');"
       class="btn btn-sm btn-link text-success">
        <i class="la la-exchange-alt"></i> Maak order
    </a>
@endif
