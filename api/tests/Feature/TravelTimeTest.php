<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TravelTimeTest extends TestCase
{
    use RefreshDatabase;

    private Address $utrecht;

    private Address $amsterdam;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.openrouteservice.key' => null, 'services.google_routes.key' => null, 'services.maptiler.key' => 'test']);

        $vacancy = Vacancy::factory()->create();
        $this->utrecht = Address::factory()->for($vacancy->company)->create(['latitude' => 52.0907, 'longitude' => 5.1214]);
        $this->amsterdam = Address::factory()->for($vacancy->company)->create(['latitude' => 52.3702, 'longitude' => 4.8952]);
        $vacancy->addresses()->attach([$this->utrecht->id, $this->amsterdam->id]);

        // Vestiging zonder actieve vacature telt niet mee
        $inactive = Vacancy::factory()->inactive()->create();
        $inactive->addresses()->attach(Address::factory()->for($inactive->company)->create());
    }

    private function url(string $mode): string
    {
        return "/api/travel-times?mode={$mode}&latitude=52.0907&longitude=5.1214";
    }

    public function test_without_api_keys_it_estimates_based_on_distance(): void
    {
        $response = $this->getJson($this->url('bicycle'))
            ->assertOk()
            ->assertJsonPath('estimated', true)
            ->assertJsonCount(2, 'minutes');

        $this->assertSame(0, $response->json("minutes.{$this->utrecht->id}"));
        // Utrecht–Amsterdam is ±35 km hemelsbreed: met de fiets ruim 2,5 uur
        $this->assertGreaterThan(150, $response->json("minutes.{$this->amsterdam->id}"));
    }

    public function test_bicycle_and_car_use_openrouteservice_when_configured(): void
    {
        config(['services.openrouteservice.key' => 'ors-test']);
        Http::fake(['api.openrouteservice.org/v2/matrix/cycling-regular' => Http::response(['durations' => [[60, 7260]]])]);

        $this->getJson($this->url('bicycle'))
            ->assertOk()
            ->assertJsonPath('estimated', false)
            ->assertJsonPath("minutes.{$this->utrecht->id}", 1)
            ->assertJsonPath("minutes.{$this->amsterdam->id}", 121);

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'ors-test')
            && $request['sources'] === [0]
            && $request['destinations'] === [1, 2]);
    }

    public function test_transit_uses_google_routes_when_configured(): void
    {
        config(['services.google_routes.key' => 'google-test']);
        Http::fake(['routes.googleapis.com/*' => Http::response([
            ['destinationIndex' => 0, 'duration' => '300s', 'condition' => 'ROUTE_EXISTS'],
            ['destinationIndex' => 1, 'duration' => '2700s', 'condition' => 'ROUTE_EXISTS'],
        ])]);

        $this->getJson($this->url('transit'))
            ->assertOk()
            ->assertJsonPath('estimated', false)
            ->assertJsonPath("minutes.{$this->utrecht->id}", 5)
            ->assertJsonPath("minutes.{$this->amsterdam->id}", 45);

        Http::assertSent(fn ($request) => $request['travelMode'] === 'TRANSIT');
    }

    public function test_a_failing_provider_falls_back_to_an_estimate(): void
    {
        config(['services.openrouteservice.key' => 'ors-test']);
        Http::fake(['api.openrouteservice.org/*' => Http::response('stuk', 500)]);

        $this->getJson($this->url('car'))->assertOk()->assertJsonPath('estimated', true);
    }

    public function test_mode_and_location_are_validated(): void
    {
        $this->getJson('/api/travel-times?mode=vliegtuig&latitude=52&longitude=5')->assertUnprocessable();
        $this->getJson('/api/travel-times?mode=car&latitude=40&longitude=5')->assertUnprocessable(); // buiten Nederland
    }

    public function test_geocode_finds_an_address(): void
    {
        Http::fake(['api.maptiler.com/geocoding/*' => Http::response([
            'features' => [['place_name' => '3511 AA Utrecht', 'center' => [5.1157, 52.0926]]],
        ])]);

        $this->getJson('/api/geocode?q=3511AA')
            ->assertOk()
            ->assertJsonPath('data.label', '3511 AA Utrecht')
            ->assertJsonPath('data.latitude', 52.0926);
    }

    public function test_geocode_returns_404_when_nothing_is_found(): void
    {
        Http::fake(['api.maptiler.com/*' => Http::response(['features' => []])]);

        $this->getJson('/api/geocode?q=bestaatniet')->assertNotFound();
    }
}
