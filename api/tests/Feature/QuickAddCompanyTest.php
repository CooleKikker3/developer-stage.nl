<?php

namespace Tests\Feature;

use App\Enums\CompanyType;
use App\Filament\Resources\Companies\Pages\QuickAddCompany;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class QuickAddCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_add_a_company_with_vacancies_in_one_go(): void
    {
        Http::fake([
            'api.pdok.nl/*' => Http::response(['response' => ['docs' => [
                ['straatnaam' => 'Waalkade', 'huisnummer' => 1, 'postcode' => '6511XP', 'woonplaatsnaam' => 'Nijmegen', 'centroide_ll' => 'POINT(5.86196119 51.84982829)'],
            ]]]),
            'api.maptiler.com/*' => Http::response(['features' => []]),
        ]);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $level = EducationLevel::firstOrFail();
        $tag = Tag::create(['name' => 'Laravel']);

        $this->actingAs($admin)->get('/admin/companies/snel-toevoegen')->assertOk()->assertSee('Vestigingen');

        $page = Livewire::test(QuickAddCompany::class);
        $this->assertSame(['Hoofdvestiging'], array_column($page->get('data.addresses'), 'name'));

        $page
            ->set('data.name', 'Pixel')
            ->set('data.company_type', 'software_company')
            ->set('data.recognized_training_company', true)
            ->set('data.careers_url', 'https://pixel.nl/werken-bij')
            ->set('data.addresses', ['a' => ['address_line_1' => 'Waalkade 1', 'zip_code' => '6511 XP']])
            ->set('data.contactPersons', ['c' => ['name' => 'Sanne de Vries', 'job_title' => 'Stagebegeleider', 'email' => 'sanne@pixel.nl', 'phone' => '']])
            ->set('data.new_vacancies', [
                'v' => ['title' => 'Stage Laravel', 'type' => 'graduation', 'url' => '', 'levels' => [$level->id], 'tags' => [$tag->id]],
            ])
            ->call('create')
            ->assertHasNoErrors()
            ->assertRedirect(QuickAddCompany::getUrl());

        $company = Company::with('vacancies.addresses', 'vacancies.levels', 'vacancies.tags')->sole();
        $this->assertSame(CompanyType::SoftwareCompany, $company->company_type);
        $this->assertTrue($company->recognized_training_company);
        $this->assertSame('https://pixel.nl/werken-bij', $company->careers_url);

        $this->assertSame('Stagebegeleider', $company->contactPersons()->sole()->job_title);

        $vacancy = $company->vacancies->sole();
        $this->assertSame('Stage Laravel', $vacancy->title);
        $this->assertTrue($vacancy->is_active);
        $this->assertSame([$company->addresses()->sole()->id], $vacancy->addresses->pluck('id')->all());
        $this->assertSame([$level->id], $vacancy->levels->pluck('id')->all());
        $this->assertSame([$tag->id], $vacancy->tags->pluck('id')->all());
    }
}
