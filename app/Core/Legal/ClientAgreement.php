<?php

namespace App\Core\Legal;

use App\Core\User\Models\User;
use App\Modules\Tenancy\Models\Company;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Mkhaya Sales Client Subscription Agreement, copied from Mkhaya Hub: the contract each client company's OWNER signs
 * inside the app — main terms, Schedule 1 (order details, filled from the company), Schedule 2 (service level
 * agreement), Schedule 3 (POPIA operator terms) and Schedule 4 (sales and trade data). The wording is in
 * ClientAgreementText, shared by every Mkhaya product.
 *
 * Shaped on the usual structure of business software agreements (Xero, Sage, Salesforce, Microsoft
 * online services: subscription terms + SLA with service credits + data processing addendum), and
 * written for South African law: POPIA (operator duties in ss 19–22, cross-border transfers s 72, direct
 * marketing s 69), ECTA (electronic signatures and notices), the Consumer Protection Act s 14 for clients
 * it protects, and the Prescribed Rate of Interest Act.
 *
 * Held as structured data, like LegalDocuments: the same wording renders as the signing page and the
 * signed PDF, a change is a readable diff, and what was signed is snapshotted with a SHA-256 hash.
 * Raise VERSION whenever the wording changes materially; the platform admin then asks owners to sign
 * the new version.
 *
 * The figures in the SLA and payment terms are Mkhaya's commercial choices — review them (and have an
 * attorney review the whole) before relying on them.
 */
class ClientAgreement
{
    public const VERSION = '1.0';

    public const EFFECTIVE = '2026-12-22';

    public const PRODUCT = 'sales';

    public const TERMS = ['month_to_month' => 'Month to month', '12' => '12 months', '24' => '24 months', '36' => '36 months'];

    public function __construct(private LegalDocuments $legal)
    {
    }

    // ── Who must sign ────────────────────────────────────────────────────────

    /** The person who signs for a company: its owner (the admin created when the company was signed up). */
    public function ownerId(Company $company): ?int
    {
        return $company->created_by ? (int) $company->created_by : null;
    }

    /** The company whose agreement this person must sign now, or null. */
    public function dueFor(?User $user): ?Company
    {
        // A standalone (self-hosted) customer signs a physical contract with Mkhaya, so the install never asks.
        if (config('edition.edition') === 'self_hosted') {
            return null;
        }
        if (! $user || ! $user->company_id || $user->is_platform_admin || ! Schema::hasTable('client_agreements')) {
            return null;
        }
        $company = Company::find($user->company_id);
        // A company on trial is never asked; it is asked from the day its account becomes active.
        if (! $company || ! $company->agreement_required || $company->status === 'trial' || $this->ownerId($company) !== (int) $user->id) {
            return null;
        }

        return $this->signedCurrent($company) ? null : $company;
    }

    public function latest(Company $company): ?object
    {
        return DB::table('client_agreements')->where('company_id', $company->id)->orderByDesc('signed_at')->first();
    }

    public function signedCurrent(Company $company): bool
    {
        return DB::table('client_agreements')->where('company_id', $company->id)->where('version', self::VERSION)->exists();
    }

    // ── The document ────────────────────────────────────────────────────────

    /**
     * Everything shown when signing, and later in the signed PDF.
     *
     * @return array{title: string, version: string, effective: string, provider: array, order: list<array{label: string, value: string}>, sections: list<array>}
     */
    public function document(Company $company): array
    {
        $op = $this->operator();
        $profile = ClientAgreementText::profile(self::PRODUCT);

        return [
            'title' => $profile['title'],
            'version' => self::VERSION,
            'effective' => Carbon::parse(self::EFFECTIVE)->format('j F Y'),
            'provider' => array_filter(['name' => $op['name'], 'registration_number' => $op['registration_number'], 'vat_number' => $op['vat_number'] ?? null, 'address' => $op['address'],
                'email' => $op['support_email'], 'phone' => $op['phone'], 'site' => $op['site'], 'information_officer' => $op['information_officer'],
                'officer_email' => $op['officer_email']]),
            'order' => $this->order($company),
            'sections' => ClientAgreementText::sections($op, $profile, ($company->contract_term ?: 'month_to_month') !== 'month_to_month'),
        ];
    }

    /** Mkhaya's legal details: Platform → Client agreements → Provider details first, then the published legal identity. */
    public function operator(): array
    {
        $op = $this->legal->operator();
        $p = Schema::hasTable('platform_legal_details') ? DB::table('platform_legal_details')->orderBy('id')->first() : null;
        if (! $p) {
            return $op;
        }

        return array_merge($op, array_filter([
            'name' => $p->legal_name, 'registration_number' => $p->registration_number, 'vat_number' => $p->vat_number,
            'address' => $p->address, 'phone' => $p->phone, 'support_email' => $p->email, 'information_officer' => $p->information_officer,
            'officer_email' => $p->information_officer_email ?: $p->email,
        ]));
    }

    /** @return list<array{label: string, value: string}> Schedule 1, from the company record */
    public function order(Company $company): array
    {
        $term = (string) ($company->contract_term ?: 'month_to_month');
        $start = $company->contract_starts_on ? Carbon::parse($company->contract_starts_on) : ($company->created_at ? Carbon::parse($company->created_at) : now());
        $plan = $company->plan ? DB::table('plans')->where('code', $company->plan)->value('name') : null;
        $modules = DB::table('company_modules as cm')->leftJoin('billing_modules as bm', 'bm.code', '=', 'cm.module_code')
            ->where('cm.company_id', $company->id)->selectRaw('coalesce(bm.name, cm.module_code) as module_name')->pluck('module_name')->filter()->unique()->values()->all();
        $owner = $company->created_by ? DB::table('users as u')->leftJoin('hr_people as p', 'p.user_id', '=', 'u.id')->where('u.id', $company->created_by)
            ->first([DB::raw("coalesce(nullif(trim(concat(p.first_name, ' ', p.surname)), ''), u.email) as name"), 'u.email']) : null;

        $rows = [
            ['label' => 'Client', 'value' => $company->name],
            ['label' => 'Registration number', 'value' => (string) $company->registration_number],
            ['label' => 'VAT number', 'value' => (string) $company->vat_number],
            ['label' => 'Owner (signs for the client)', 'value' => $owner ? trim($owner->name . ($owner->name !== $owner->email ? ' · ' . $owner->email : '')) : ''],
            ['label' => 'Contact for notices', 'value' => implode(' · ', array_filter([$company->contact_person, $company->contact_email, $company->contact_phone]))],
            ['label' => 'Plan', 'value' => (string) ($plan ?? $company->plan)],
            ['label' => 'Modules', 'value' => implode(', ', $modules)],
            ['label' => 'Monthly subscription fee', 'value' => $company->monthly_total !== null ? 'R ' . number_format((float) $company->monthly_total, 2) . ' per month, excluding VAT' : ''],
            ['label' => 'Contract term', 'value' => $term === 'month_to_month' ? 'Month to month' : self::TERMS[$term] . ' fixed term'],
            ['label' => 'Start date', 'value' => $start->format('j F Y')],
        ];
        if ($term !== 'month_to_month') {
            $rows[] = ['label' => 'Initial term ends', 'value' => $start->copy()->addMonths((int) $term)->subDay()->format('j F Y')];
        }
        if ($company->trial_ends_at && Carbon::parse($company->trial_ends_at)->isFuture()) {
            $rows[] = ['label' => 'Free trial ends', 'value' => Carbon::parse($company->trial_ends_at)->format('j F Y')];
        }
        if ($company->price_locked_until) {
            $rows[] = ['label' => 'Founding price fixed until', 'value' => Carbon::parse($company->price_locked_until)->format('j F Y')];
        }

        return array_values(array_filter($rows, fn ($r) => $r['value'] !== ''));
    }

    /** sha256 of the exact content signed, with object keys sorted so it is the same after a round trip through jsonb. */
    public static function hash(array $document): string
    {
        return hash('sha256', json_encode(self::canonical($document), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function canonical(mixed $v): mixed
    {
        if (! is_array($v)) {
            return $v;
        }
        $v = array_map([self::class, 'canonical'], $v);
        if (! array_is_list($v)) {
            ksort($v);
        }

        return $v;
    }
}
