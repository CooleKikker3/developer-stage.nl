{{-- Lijst met vacatures (links openen de kaart met die vacature) --}}
<ul>
    @foreach ($vacancies as $vacancy)
        <li>
            <a href="{{ \App\Support\SeoUrls::vacancy($vacancy) }}">{{ $vacancy->title }}</a>
            @if ($showCompany ?? false) bij <a href="{{ \App\Support\SeoUrls::company($vacancy->company) }}">{{ $vacancy->company->name }}</a>@endif
            ({{ $vacancy->type->label() }}{{ $vacancy->allowance ? ', € '.$vacancy->allowance.' p/m' : '' }})
        </li>
    @endforeach
</ul>
