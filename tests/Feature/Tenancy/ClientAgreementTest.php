<?php

namespace Tests\Feature\Tenancy;

use App\Core\Legal\ClientAgreement;
use App\Core\User\Models\User;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Services\CompanyProvisioner;
use App\Modules\Tenancy\Services\CurrentCompany;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The client agreement (copied from Mkhaya Hub): only a company's owner signs it, they are reminded at every sign-in until they
 * do, what they signed is kept exactly (with a hash), and the platform admin sees who signed.
 */
class ClientAgreementTest extends TestCase
{
    use DatabaseTransactions;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array']);
    }

    private function platformAdmin(): User
    {
        $u = User::forceCreate(['uuid' => (string) Str::uuid(), 'email' => 'pa+' . Str::random(6) . '@example.test', 'password' => bcrypt('x'), 'status' => 1, 'is_platform_admin' => true]);

        return $u;
    }

    /** @return array{0: Company, 1: User} a client signed up by the platform admin, and its owner */
    private function client(string $term = '12', bool $required = true): array
    {
        app(CurrentCompany::class)->set(null);
        DB::statement("SELECT set_config('app.company_id', '', false)");
        $r = app(CompanyProvisioner::class)->provision(['company_name' => 'Thaba Logistics ' . Str::random(4), 'admin_name' => 'Nomsa Khumalo',
            'email' => 'nomsa+' . Str::random(6) . '@thaba.test', 'password' => 'Secret#2026', 'plan' => null, 'trial_days' => 0,
            'contract_term' => $term, 'contract_starts_on' => '2026-12-01', 'agreement_required' => $required]);
        $company = $r['company']->fresh();
        $owner = User::withoutGlobalScopes()->findOrFail($company->created_by);
        Cache::flush();

        return [$company, $owner];
    }

    private function enter(Company $c): void
    {
        app(CurrentCompany::class)->set($c->id);
        DB::statement("SELECT set_config('app.company_id', ?, false)", [(string) $c->id]);
    }

    public function test_a_new_client_is_created_with_its_term_and_must_sign(): void
    {
        // Mkhaya Sales' test database starts without plans (they come from reference data).
        DB::table('plans')->insertOrIgnore(['code' => 'starter', 'name' => 'Starter', 'price_monthly' => 399]);
        $this->actingAs($this->platformAdmin())->post('/platform/companies', ['company_name' => 'Karoo Foods', 'admin_name' => 'Pieter Botha',
            'email' => 'pieter@karoo.test', 'password' => 'Secret#2026', 'plan' => DB::table('plans')->value('code'), 'trial_days' => 0,
            'contract_term' => '24', 'contract_starts_on' => '2026-12-01'])->assertSessionHasNoErrors();

        $c = Company::where('name', 'Karoo Foods')->firstOrFail();
        $this->assertSame('24', $c->contract_term);
        $this->assertTrue($c->agreement_required, 'every client we sign up must sign unless switched off');
    }

    public function test_only_the_owner_is_reminded_and_only_until_they_choose_later_this_sign_in(): void
    {
        [$company, $owner] = $this->client();
        $this->enter($company);
        $staff = User::forceCreate(['uuid' => (string) Str::uuid(), 'email' => 'staff+' . Str::random(5) . '@thaba.test', 'password' => bcrypt('x'), 'status' => 1, 'company_id' => $company->id]);

        $this->actingAs($owner)->get('/agreement')->assertOk()
            ->assertInertia(fn ($p) => $p->component('Modules/Legal/ClientAgreement', false)->where('due', true)->where('clientAgreement.remind', true)
                ->where('document.order', fn ($o) => collect($o)->contains(fn ($r) => $r['label'] === 'Contract term' && str_contains($r['value'], '12 months'))));

        // Another user of the same company is never asked and cannot sign.
        $this->actingAs($staff)->get('/agreement')->assertForbidden();
        $this->actingAs($staff)->post('/agreement', ['signer_name' => 'X Y', 'signer_title' => 'Clerk', 'authorised' => 1, 'agree' => 1, 'signature' => self::PNG])->assertForbidden();
        $this->assertNull(app(ClientAgreement::class)->dueFor($staff));

        // "Remind me next time": quiet for this sign-in, back at the next one.
        $this->actingAs($owner)->post('/agreement/later')->assertSessionHas('client_agreement_later', true);
        $this->actingAs($owner)->withSession(['client_agreement_later' => true])->get('/agreement')
            ->assertInertia(fn ($p) => $p->where('clientAgreement.remind', false));
        event(new \Illuminate\Auth\Events\Login('web', $owner, false));
        $this->assertNull(session('client_agreement_later'), 'a new sign-in brings the reminder back');
    }

    public function test_the_owner_signs_the_exact_text_is_kept_and_a_signed_copy_is_emailed(): void
    {
        [$company, $owner] = $this->client('12');
        $pa = $this->platformAdmin();
        $this->enter($company);

        $this->actingAs($owner)->post('/agreement', ['signer_name' => 'Nomsa Khumalo', 'signer_title' => 'Director', 'signature' => self::PNG])
            ->assertSessionHasErrors(['authorised', 'agree']);
        $this->actingAs($owner)->post('/agreement', ['signer_name' => 'Nomsa Khumalo', 'signer_title' => 'Director', 'authorised' => 1, 'agree' => 1, 'signature' => self::PNG])
            ->assertRedirect('/')->assertSessionHas('success');

        $row = DB::table('client_agreements')->where('company_id', $company->id)->first();
        $this->assertSame(ClientAgreement::VERSION, $row->version);
        $this->assertSame('12', $row->contract_term);
        $doc = json_decode($row->content, true);
        $this->assertSame(ClientAgreement::hash($doc), $row->content_hash);
        $headings = array_column($doc['sections'], 'heading');
        $this->assertContains('Schedule 2 — Service level agreement', $headings);
        $this->assertContains('Schedule 3 — Data protection: POPIA operator terms', $headings);
        $this->assertStringContainsString('Consumer Protection Act', json_encode($doc));
        $this->assertContains('Schedule 4 — Sales and trade data', $headings);
        $this->assertStringContainsString('Competition Act 89 of 1998', json_encode($doc, JSON_UNESCAPED_UNICODE));

        // A signed PDF went to the owner; the platform admin was told.
        $mail = collect(app('mailer')->getSymfonyTransport()->messages())->first(fn ($m) => $m->getOriginalMessage()->getTo()[0]->getAddress() === $owner->email
            && str_contains($m->getOriginalMessage()->getSubject(), 'signed'));
        $this->assertNotNull($mail);
        $this->assertCount(1, $mail->getOriginalMessage()->getAttachments());
        $this->assertTrue(DB::table('notifications')->where('notifiable_id', $pa->id)->where('data', 'like', '%Client agreement signed%')->exists());

        // No more reminders; the owner can download their copy.
        $this->actingAs($owner)->get('/agreement')->assertInertia(fn ($p) => $p->where('due', false)->where('clientAgreement', null)->where('signed.name', 'Nomsa Khumalo'));
        $this->actingAs($owner)->get("/agreement/{$row->uuid}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_the_platform_admin_sees_who_signed_and_other_clients_cannot_open_a_signed_copy(): void
    {
        [$a, $ownerA] = $this->client('12');
        $this->enter($a);
        $this->actingAs($ownerA)->post('/agreement', ['signer_name' => 'Nomsa Khumalo', 'signer_title' => 'Director', 'authorised' => 1, 'agree' => 1, 'signature' => self::PNG]);
        $uuid = DB::table('client_agreements')->where('company_id', $a->id)->value('uuid');

        [$b, $ownerB] = $this->client('month_to_month', false);
        $this->enter($b);
        $this->actingAs($ownerB)->get("/agreement/{$uuid}/pdf")->assertNotFound();
        $this->assertNull(app(ClientAgreement::class)->dueFor($ownerB), 'not asked while the switch is off');

        $pa = $this->platformAdmin();
        app(CurrentCompany::class)->set(null);
        DB::statement("SELECT set_config('app.company_id', '', false)");
        $this->actingAs($pa)->get('/platform/agreements')->assertOk()->assertInertia(fn ($p) => $p->component('Tenancy/ClientAgreements', false)
            ->where('companies', fn ($rows) => collect($rows)->firstWhere('id', $a->id)['state'] === 'signed'
                && collect($rows)->firstWhere('id', $a->id)['signed']['name'] === 'Nomsa Khumalo'
                && collect($rows)->firstWhere('id', $b->id)['state'] === 'not_asked'));
        $this->actingAs($pa)->get("/agreement/{$uuid}/pdf")->assertOk();

        // Ask B to sign: its owner is reminded from the next sign-in.
        $this->actingAs($pa)->put("/platform/agreements/{$b->id}", ['contract_term' => '24', 'contract_starts_on' => '2027-01-01', 'agreement_required' => true])->assertSessionHas('success');
        $this->assertNotNull(app(ClientAgreement::class)->dueFor($ownerB->fresh()));

        // Only the platform admin manages this.
        $this->actingAs($ownerA)->getJson('/platform/agreements')->assertForbidden();
    }

    public function test_the_provider_details_name_mkhaya_in_the_agreement_and_only_the_platform_admin_edits_them(): void
    {
        $pa = $this->platformAdmin();
        $this->actingAs($pa)->put('/platform/agreements/provider', ['legal_name' => 'Mkhaya MK', 'trading_name' => 'Mkhaya Sales', 'vat_number' => '4123456789',
            'address' => 'Design Quarter, Leslie Rd, Fourways, Johannesburg, 2191', 'email' => 'info@mkhayamk.co.za', 'phone' => '+27 10 534 8787'])->assertSessionHas('success');

        [$company] = $this->client();
        $doc = app(ClientAgreement::class)->document($company);
        $this->assertSame('Mkhaya MK', $doc['provider']['name']);
        $this->assertSame('+27 10 534 8787', $doc['provider']['phone']);
        $this->assertSame('4123456789', $doc['provider']['vat_number']);
        $this->assertStringContainsString('info@mkhayamk.co.za', json_encode($doc['sections']), 'notices go to the provider email');

        [, $owner] = $this->client();
        $this->actingAs($owner)->putJson('/platform/agreements/provider', ['legal_name' => 'Hijack'])->assertForbidden();
    }

    public function test_resetting_the_main_users_password_shows_it_to_copy(): void
    {
        [$company, $owner] = $this->client();
        $this->actingAs($this->platformAdmin())->post(route('tenancy.companies.reset-admin-password', $company->id))
            ->assertSessionHas('credentials', fn ($c) => $c['email'] === $owner->email && strlen($c['password']) >= 12);
    }

    public function test_a_company_on_trial_is_not_asked_until_it_becomes_active(): void
    {
        [$company, $owner] = $this->client('month_to_month');
        $company->forceFill(['status' => 'trial', 'trial_ends_at' => now()->addDays(14)])->save();
        $this->assertNull(app(ClientAgreement::class)->dueFor($owner->fresh()), 'never asked during the trial');

        $company->forceFill(['status' => 'active', 'trial_ends_at' => null])->save();
        $this->assertNotNull(app(ClientAgreement::class)->dueFor($owner->fresh()), 'asked once active, month to month too');
    }
}
