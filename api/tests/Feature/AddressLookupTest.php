<?php

namespace Tests\Feature;

use App\Filament\Company\Resources\MyCompany\Pages\EditMyCompany;
use App\Models\Company;
use App\Models\User;
use App\Services\AddressLookup;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AddressLookupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // PDOK kent alleen Waalkade 1 en 12a op 6511 XP
        Http::fake([
            'api.pdok.nl/*' => fn ($request) => Http::response(['response' => ['docs' => str_contains($request['q'], 'postcode:6511XP') ? [
                ['straatnaam' => 'Waalkade', 'huisnummer' => 1, 'postcode' => '6511XP', 'woonplaatsnaam' => 'Nijmegen', 'centroide_ll' => 'POINT(5.86196119 51.84982829)'],
                ['straatnaam' => 'Waalkade', 'huisnummer' => 12, 'huisletter' => 'A', 'postcode' => '6511XP', 'woonplaatsnaam' => 'Nijmegen', 'centroide_ll' => 'POINT(5.8625 51.8497)'],
            ] : []]]),
            'api.maptiler.com/*' => Http::response(['features' => []]),
        ]);
    }

    public function test_it_finds_an_address_by_zip_code_and_house_number(): void
    {
        $found = app(AddressLookup::class)->find('6511xp', 'waalkade 1');

        $this->assertSame('Waalkade 1', $found['address_line_1']);
        $this->assertSame('6511 XP', $found['zip_code']);
        $this->assertSame('Nijmegen', $found['city']);
        $this->assertSame(51.849828, $found['latitude']);
    }

    public function test_it_matches_house_letters_and_rejects_unknown_addresses(): void
    {
        $lookup = app(AddressLookup::class);

        $this->assertSame('Waalkade 12A', $lookup->find('6511 XP', 'Waalkade 12a')['address_line_1']);
        $this->assertNull($lookup->find('6511 XP', 'Waalkade 12b'));
        $this->assertNull($lookup->find('1234 AB', 'Nergensstraat 5'));
        $this->assertNull($lookup->find('geen postcode', 'Waalkade 1'));
    }

    public function test_saving_an_address_fills_in_city_and_coordinates(): void
    {
        $address = Company::factory()->create()->addresses()->create(['address_line_1' => 'waalkade 1', 'zip_code' => '6511xp']);

        $this->assertSame('Nijmegen', $address->city);
        $this->assertSame('Waalkade 1', $address->address_line_1);
        $this->assertSame(5.861961, $address->longitude);
    }

    public function test_the_company_portal_only_needs_street_and_zip_code(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create();
        $user->forceFill(['company_id' => $company->id])->save();
        Filament::setCurrentPanel(Filament::getPanel('company'));
        $this->actingAs($user);

        $page = Livewire::test(EditMyCompany::class);
        $page->set('data.addresses', ['nieuw' => ['name' => 'Kantoor', 'address_line_1' => 'Waalkade 99', 'zip_code' => '6511 XP']])
            ->call('save')
            ->assertHasErrors(['data.addresses.nieuw.zip_code']);

        $page->set('data.addresses', ['nieuw' => ['name' => 'Kantoor', 'address_line_1' => 'Waalkade 12a', 'zip_code' => '6511 XP']])
            ->call('save')
            ->assertHasNoErrors();

        $address = $company->addresses()->sole();
        $this->assertSame('Nijmegen', $address->city);
        $this->assertEqualsWithDelta(51.8497, $address->latitude, 0.0001);
    }
}
