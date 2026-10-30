<main style="max-width: 720px; margin: 40px auto; padding: 0 20px; font-family: system-ui, sans-serif;">
    <h1>Stage bij {{ $company->name }}</h1>
    @if ($company->description)
        <p>{{ $company->description }}</p>
    @endif

    <h2>Vestigingen</h2>
    <ul>
        @foreach ($company->addresses as $address)
            <li>{{ $address->name ? $address->name.': ' : '' }}{{ $address->address_line_1 }}, {{ $address->zip_code }} {{ $address->city }}</li>
        @endforeach
    </ul>

    <h2>Stagevacatures</h2>
    @if ($company->vacancies->isNotEmpty())
        @include('seo.shell._vacancies', ['vacancies' => $company->vacancies])
    @else
        <p>{{ $company->name }} heeft op dit moment geen stagevacatures.</p>
    @endif

    @if ($company->reviews_count)
        <p>Beoordeling door stagiairs: {{ number_format($company->reviews_avg_rating, 1, ',', '') }} van 5 ({{ $company->reviews_count }} {{ $company->reviews_count === 1 ? 'review' : 'reviews' }}).</p>
    @endif
</main>
