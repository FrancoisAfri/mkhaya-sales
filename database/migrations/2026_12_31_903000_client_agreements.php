<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Mkhaya Sales client agreement (subscription terms + SLA + POPIA operator terms + sales-and-trade-data schedule), copied
 * from Mkhaya Hub, that each client
 * company's OWNER signs inside the app.
 *
 *  - companies.contract_term / contract_starts_on: month-to-month or a fixed term (12 / 24 / 36 months),
 *    set by the platform admin when the client is created (and editable later).
 *  - companies.agreement_required: the owner is asked to sign at every login until they do. On for every
 *    new client; existing clients are switched on from the platform admin's agreements page.
 *  - client_agreements: each signature — the exact text signed (snapshot + SHA-256), who signed, their
 *    position, drawn signature, IP, browser and time. The signed PDF is rebuilt from the snapshot, so
 *    nothing is stored on disk. Row-level security like every tenant table; the platform admin reads
 *    across companies with the tenant context cleared.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->string('contract_term', 20)->default('month_to_month'); // month_to_month | 12 | 24 | 36
            $t->date('contract_starts_on')->nullable();
            $t->boolean('agreement_required')->default(false);
        });

        Schema::create('client_agreements', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->unsignedBigInteger('user_id');
            $t->string('version', 20);
            $t->string('contract_term', 20);
            $t->jsonb('content');          // the exact sections and order details shown when signing
            $t->string('content_hash', 64); // sha256 of the content JSON
            $t->string('signer_name', 160);
            $t->string('signer_title', 120);
            $t->string('signer_email', 190);
            $t->text('signature');          // PNG data URL of the drawn signature
            $t->string('ip', 64)->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->timestamp('signed_at');
            $t->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            $session = "NULLIF(current_setting('app.company_id', true), '')";
            $policy = "{$session} IS NULL OR company_id = {$session}::bigint";
            DB::statement("ALTER TABLE client_agreements ALTER COLUMN company_id SET DEFAULT {$session}::bigint");
            DB::statement('ALTER TABLE client_agreements ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE client_agreements FORCE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS tenant_isolation ON client_agreements');
            DB::statement("CREATE POLICY tenant_isolation ON client_agreements USING ({$policy}) WITH CHECK ({$policy})");
        }
        // Mkhaya's own legal details: the provider in every agreement (Platform → Client agreements), a DB setting.
        if (! Schema::hasTable('platform_legal_details')) {
            Schema::create('platform_legal_details', function (Blueprint $t) {
                $t->id();
                $t->uuid('uuid')->unique();
                $t->string('legal_name', 160);
                $t->string('trading_name', 160)->nullable();
                $t->string('registration_number', 60)->nullable();
                $t->string('vat_number', 40)->nullable();
                $t->string('address', 300)->nullable();
                $t->string('email', 190)->nullable();
                $t->string('phone', 40)->nullable();
                $t->string('website', 190)->nullable();
                $t->string('information_officer', 120)->nullable();
                $t->string('information_officer_email', 190)->nullable();
                $t->unsignedBigInteger('updated_by')->nullable();
                $t->timestamps();
            });
            DB::table('platform_legal_details')->insert([
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'legal_name' => 'Mkhaya MK', 'trading_name' => 'Mkhaya Sales', 'email' => 'info@mkhayamk.co.za',
                'address' => 'Design Quarter, Leslie Rd, Fourways, Johannesburg, 2191', 'phone' => '+27 10 534 8787',
                'website' => 'https://mkhayamk.co.za', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Every current client signs too, month to month included. Not demos; a platform admin is never asked.
        $q = DB::table('companies')->whereIn('status', ['active', 'trial'])->where('name', 'not ilike', '%demo%');
        foreach (['archived_at', 'demo_status', 'demo_reseller_id'] as $col) {
            if (Schema::hasColumn('companies', $col)) {
                $q->whereNull($col);
            }
        }
        $q->update(['agreement_required' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('client_agreements');
        Schema::dropIfExists('platform_legal_details');
        Schema::table('companies', function (Blueprint $t) {
            $t->dropColumn(['contract_term', 'contract_starts_on', 'agreement_required']);
        });
    }
};
