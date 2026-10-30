<main style="max-width: 720px; margin: 40px auto; padding: 0 20px; font-family: system-ui, sans-serif;">
    <h1>{{ $filter->heading() }}</h1>
    <p>{{ $vacancies->count() }} {{ $vacancies->count() === 1 ? 'stagevacature' : 'stagevacatures' }} op de kaart.</p>
    @include('seo.shell._vacancies', ['vacancies' => $vacancies, 'showCompany' => true])
</main>
