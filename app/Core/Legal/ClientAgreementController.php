<?php

namespace App\Core\Legal;

use App\Core\User\Models\User;
use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Services\TenantContext;
use App\Shared\Notifications\GenericInAppNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * The client agreement, copied from Mkhaya Hub.
 *  - The company OWNER reads and signs it at /agreement; until they do, they are reminded at every
 *    sign-in (HandleInertiaRequests shares `clientAgreement`, MainLayout shows the reminder).
 *  - The platform admin sees every client's term and signature at /platform/agreements, sets the term,
 *    asks clients to sign (again), and downloads the signed PDF.
 */
class ClientAgreementController extends Controller
{
    public function __construct(private ClientAgreement $agreement, private TenantContext $tenant)
    {
    }

    // ── The owner ────────────────────────────────────────────────────────────

    public function show()
    {
        $user = Auth::user();
        $company = $user->company_id ? Company::find($user->company_id) : null;
        abort_unless($company, 404);
        $isOwner = $this->agreement->ownerId($company) === (int) $user->id;
        $signed = $this->agreement->latest($company);
        $due = $this->agreement->dueFor($user) !== null;
        abort_unless($isOwner || $signed, 403, 'Only the owner of the company signs the client agreement.');

        return Inertia::render('Modules/Legal/ClientAgreement', [
            'document' => $due || ! $signed ? $this->agreement->document($company) : json_decode($signed->content, true),
            'due' => $due,
            'isOwner' => $isOwner,
            'signed' => $signed ? ['uuid' => $signed->uuid, 'name' => $signed->signer_name, 'title' => $signed->signer_title, 'version' => $signed->version,
                'at' => \Carbon\Carbon::parse($signed->signed_at)->format('j F Y \a\t H:i')] : null,
            'signer' => ['name' => $this->personName($user), 'email' => $user->email],
        ]);
    }

    public function sign(Request $request)
    {
        $user = Auth::user();
        $company = $this->agreement->dueFor($user) ?? abort(403, 'There is nothing for you to sign.');
        $d = $request->validate([
            'signer_name' => 'required|string|min:3|max:160',
            'signer_title' => 'required|string|min:2|max:120',
            'authorised' => 'accepted',
            'agree' => 'accepted',
            'signature' => ['required', 'string', 'max:400000', 'regex:/^data:image\/png;base64,[A-Za-z0-9+\/=]+$/'],
        ], ['authorised.accepted' => 'Please confirm you may sign for the company.', 'agree.accepted' => 'Please confirm you accept the agreement.',
            'signature.required' => 'Please sign in the box.', 'signature.regex' => 'Please sign in the box.']);

        $document = $this->agreement->document($company);
        $uuid = (string) Str::uuid();
        DB::table('client_agreements')->insert([
            'uuid' => $uuid, 'company_id' => $company->id, 'user_id' => $user->id, 'version' => ClientAgreement::VERSION,
            'contract_term' => (string) ($company->contract_term ?: 'month_to_month'), 'content' => json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'content_hash' => ClientAgreement::hash($document), 'signer_name' => trim($d['signer_name']), 'signer_title' => trim($d['signer_title']),
            'signer_email' => $user->email, 'signature' => $d['signature'], 'ip' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
            'signed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $request->session()->forget('client_agreement_later');
        $row = DB::table('client_agreements')->where('uuid', $uuid)->first();
        $this->afterSigning($company, $row);

        return redirect('/')->with('success', 'Thank you — the client agreement is signed. A copy has been emailed to you, and you can download it any time from your profile menu → Client agreement.');
    }

    /** "Remind me next time": no reminder for the rest of this sign-in (every sign-in clears it — AppServiceProvider). */
    public function later(Request $request)
    {
        $request->session()->put('client_agreement_later', true);

        return back();
    }

    public function pdf(string $uuid)
    {
        $user = Auth::user();
        $row = $this->tenant->run(null, fn () => DB::table('client_agreements')->where('uuid', $uuid)->first()) ?? abort(404);
        abort_unless($user->is_platform_admin || ((int) $user->company_id === (int) $row->company_id), 404);

        return $this->render($row)->download($this->fileName($row));
    }

    // ── The platform admin ───────────────────────────────────────────────────

    public function index()
    {
        abort_unless(Auth::user()?->is_platform_admin, 403);
        $rows = $this->tenant->run(null, function () {
            $latest = DB::table('client_agreements')->orderByDesc('signed_at')->get()->groupBy('company_id')->map(fn ($g) => $g->first());
            $owners = DB::table('users as u')->leftJoin('hr_people as p', 'p.user_id', '=', 'u.id')
                ->whereIn('u.id', Company::whereNotNull('created_by')->pluck('created_by'))
                ->get(['u.id', 'u.email', DB::raw("coalesce(nullif(trim(concat(p.first_name, ' ', p.surname)), ''), u.email) as name")])->keyBy('id');

            return Company::whereNull('archived_at')->whereNull('purged_at')->orderBy('name')->get()->map(function (Company $c) use ($latest, $owners) {
                $s = $latest[$c->id] ?? null;
                $owner = $owners[$c->created_by] ?? null;

                return [
                    'id' => $c->id, 'name' => $c->name, 'status' => $c->status, 'term' => $c->contract_term ?: 'month_to_month',
                    'starts_on' => $c->contract_starts_on?->toDateString(), 'required' => (bool) $c->agreement_required,
                    'owner' => $owner ? ['name' => $owner->name, 'email' => $owner->email] : null,
                    'signed' => $s ? ['uuid' => $s->uuid, 'name' => $s->signer_name, 'title' => $s->signer_title, 'version' => $s->version,
                        'at' => \Carbon\Carbon::parse($s->signed_at)->format('Y-m-d H:i'), 'ip' => $s->ip, 'current' => $s->version === ClientAgreement::VERSION] : null,
                    'state' => $s && $s->version === ClientAgreement::VERSION ? 'signed'
                        : ($c->status === 'trial' ? 'trial' : ($c->agreement_required ? 'waiting' : ($s ? 'old_version' : 'not_asked'))),
                ];
            });
        });

        return Inertia::render('Tenancy/ClientAgreements', [
            'provider' => DB::table('platform_legal_details')->orderBy('id')->first(),
            'companies' => $rows->values(),
            'version' => ClientAgreement::VERSION,
            'effective' => \Carbon\Carbon::parse(ClientAgreement::EFFECTIVE)->format('j F Y'),
            'terms' => ClientAgreement::TERMS,
        ]);
    }

    public function update(Request $request, Company $company)
    {
        abort_unless(Auth::user()?->is_platform_admin, 403);
        $d = $request->validate(['contract_term' => 'required|in:' . implode(',', array_keys(ClientAgreement::TERMS)),
            'contract_starts_on' => 'nullable|date', 'agreement_required' => 'required|boolean']);
        $company->forceFill($d)->save();

        return back()->with('success', $d['agreement_required']
            ? ($company->status === 'trial' ? "{$company->name} is on trial: its owner will be asked to sign once the account is active." : "{$company->name}'s owner will be asked to sign at their next sign-in.")
            : "Saved. {$company->name} is not asked to sign.");
    }

    /** Mkhaya's own legal details: the provider in every agreement and on the public terms / privacy pages. */
    public function updateProvider(Request $request)
    {
        abort_unless(Auth::user()?->is_platform_admin, 403);
        $d = $request->validate(['legal_name' => 'required|string|max:160', 'trading_name' => 'nullable|string|max:160',
            'registration_number' => 'nullable|string|max:60', 'vat_number' => 'nullable|string|max:40', 'address' => 'nullable|string|max:300',
            'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40', 'website' => 'nullable|url|max:190',
            'information_officer' => 'nullable|string|max:120', 'information_officer_email' => 'nullable|email|max:190']);
        $id = DB::table('platform_legal_details')->orderBy('id')->value('id');
        $values = $d + ['updated_by' => Auth::id(), 'updated_at' => now()];
        $id ? DB::table('platform_legal_details')->where('id', $id)->update($values) : DB::table('platform_legal_details')->insert($values + ['uuid' => (string) Str::uuid(), 'created_at' => now()]);

        return back()->with('success', 'Provider details saved. New agreements and the public terms use them; signed agreements keep what was signed.');
    }

    /** Ask every live client that has not signed the current version. */
    public function requireAll()
    {
        abort_unless(Auth::user()?->is_platform_admin, 403);
        $signed = $this->tenant->run(null, fn () => DB::table('client_agreements')->where('version', ClientAgreement::VERSION)->pluck('company_id')->all());
        $n = Company::whereNull('archived_at')->whereNull('purged_at')->whereIn('status', ['active', 'trial'])->whereNotIn('id', $signed)
            ->where('agreement_required', false)->update(['agreement_required' => true]);

        return back()->with('success', "{$n} more client(s) will be asked to sign at their owner's next sign-in (clients on trial once their account is active).");
    }

    public function preview(Company $company)
    {
        abort_unless(Auth::user()?->is_platform_admin, 403);
        $document = $this->agreement->document($company);

        return Pdf::loadView('pdf.client-agreement', ['doc' => $document, 'row' => null, 'logo' => $this->logo()])->setPaper('a4')
            ->stream('Client agreement (unsigned) - ' . Str::slug($company->name) . '.pdf');
    }

    // ── Internals ────────────────────────────────────────────────────────────

    private function afterSigning(Company $company, object $row): void
    {
        try {
            $pdf = $this->render($row)->output();
            Mail::send([], [], function ($m) use ($row, $pdf, $company) {
                $m->to($row->signer_email)->subject('Your signed Mkhaya Sales client agreement')
                    ->html('<p>Hi ' . e(explode(' ', $row->signer_name)[0]) . ',</p><p>Thank you for signing the Mkhaya Sales Client Subscription Agreement '
                        . '(version ' . e($row->version) . ') for ' . e($company->name) . '. Your signed copy is attached.</p>'
                        . '<p>You can download it again at any time in Mkhaya Sales: profile menu → Client agreement.</p>')
                    ->attachData($pdf, $this->fileName($row), ['mime' => 'application/pdf']);
            });
        } catch (\Throwable $e) {
            Log::warning('Signed client agreement not emailed', ['company' => $company->id, 'error' => $e->getMessage()]);
        }
        foreach (User::withoutGlobalScopes()->where('is_platform_admin', true)->where('status', 1)->get() as $admin) {
            try {
                $admin->notify(new GenericInAppNotification(title: "Client agreement signed: {$company->name}",
                    message: "{$row->signer_name} ({$row->signer_title}) signed version {$row->version}.", url: '/platform/agreements', type: 'agreement'));
            } catch (\Throwable) {
                // the signature stands
            }
        }
    }

    private function render(object $row)
    {
        return Pdf::loadView('pdf.client-agreement', ['doc' => json_decode($row->content, true), 'row' => $row, 'logo' => $this->logo()])->setPaper('a4');
    }

    private function fileName(object $row): string
    {
        $company = $this->tenant->run(null, fn () => DB::table('companies')->where('id', $row->company_id)->value('name'));

        return 'Mkhaya Sales client agreement - ' . Str::slug((string) $company) . ' - v' . $row->version . '.pdf';
    }

    private function logo(): ?string
    {
        foreach (['images/mkhaya-logo.png', 'images/logo_default.png'] as $path) {
            if (is_file(public_path($path))) {
                return 'data:image/png;base64,' . base64_encode((string) file_get_contents(public_path($path)));
            }
        }

        return null;
    }

    private function personName(User $user): string
    {
        $p = DB::table('hr_people')->where('user_id', $user->id)->first(['first_name', 'surname']);

        return trim(($p->first_name ?? '') . ' ' . ($p->surname ?? ''));
    }
}
