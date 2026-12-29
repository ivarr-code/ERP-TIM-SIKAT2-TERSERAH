<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. PP Work Centers
        Schema::create('pp_work_centers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->decimal('weekly_capacity_hours', 10, 2)->default(80);
            $table->decimal('hourly_rate', 14, 2)->default(50000);
            $table->integer('lead_time_days')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. PP BOM Header & Items (linked directly to MM materials)
        Schema::create('pp_boms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('finished_material_id')->constrained('materials')->cascadeOnDelete();
            $table->string('version', 30)->default('v1');
            $table->boolean('is_active')->default(true);
            $table->decimal('total_weight_gram', 12, 3)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['finished_material_id', 'is_active']);
        });

        Schema::create('pp_bom_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bom_id')->constrained('pp_boms')->cascadeOnDelete();
            $table->foreignId('component_material_id')->constrained('materials')->cascadeOnDelete();
            $table->decimal('qty_per_unit', 12, 4);
            $table->string('uom', 20)->default('gram');
            $table->timestamps();
        });

        // 3. PP Routings
        Schema::create('pp_routings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finished_material_id')->constrained('materials')->cascadeOnDelete();
            $table->integer('step_order')->default(1);
            $table->foreignId('work_center_id')->constrained('pp_work_centers')->cascadeOnDelete();
            $table->string('operation_name', 120);
            $table->decimal('hours_per_unit', 8, 3)->default(0.5);
            $table->decimal('labor_cost_per_unit', 14, 2)->default(0);
            $table->timestamps();

            $table->index(['finished_material_id', 'step_order']);
        });

        // 4. PP Production Orders (SPK)
        Schema::create('pp_production_orders', function (Blueprint $table) {
            $table->id();
            $table->string('spk_number', 40)->unique();
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
            $table->foreignId('finished_material_id')->constrained('materials')->cascadeOnDelete();
            $table->foreignId('bom_id')->constrained('pp_boms')->cascadeOnDelete();
            $table->decimal('qty_planned', 12, 3);
            $table->decimal('qty_produced', 12, 3)->default(0);
            $table->string('status', 30)->default('DRAFT'); // DRAFT, RELEASED, GI_DONE, RD_DONE, MOLDING_DONE, PROD_DONE, COMPLETED
            $table->date('promise_date')->nullable();
            $table->decimal('gi_material_cost', 18, 2)->default(0);
            $table->decimal('labor_cost_total', 18, 2)->default(0);
            $table->foreignId('produced_batch_id')->nullable()->constrained('material_batches')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'sales_order_id']);
        });

        // 5. FI Chart of Accounts
        Schema::create('fi_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->string('type', 20); // ASSET, LIABILITY, EQUITY, REVENUE, EXPENSE
            $table->string('normal_balance', 10); // DEBIT, CREDIT
            $table->timestamps();
        });

        // 6. FI Journal Entries & Lines
        Schema::create('fi_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('entry_number', 40)->unique();
            $table->date('entry_date');
            $table->string('reference_type', 40);
            $table->string('reference_number', 60)->nullable();
            $table->string('interface_code', 20)->default('INIT'); // INIT, IF-05, IF-06, IF-07, IF-08
            $table->string('description', 255);
            $table->decimal('total_debit', 18, 2)->default(0);
            $table->decimal('total_credit', 18, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['interface_code', 'entry_date']);
            $table->index(['reference_type', 'reference_number']);
        });

        Schema::create('fi_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('fi_journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('fi_accounts')->cascadeOnDelete();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->string('memo', 255)->nullable();
            $table->timestamps();

            $table->index('account_id');
        });

        // 7. Cross-Module Integration Logs (IF-01 .. IF-08)
        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            $table->string('interface_code', 20); // IF-01 .. IF-08
            $table->string('source_module', 20);
            $table->string('target_module', 20);
            $table->string('reference_number', 60)->nullable();
            $table->string('summary', 255);
            $table->text('payload_json')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['interface_code', 'created_at']);
        });

        // Optional MRP persisted snapshot on sales_orders (zero localStorage needed)
        if (! Schema::hasColumn('sales_orders', 'pp_mrp_plan_json')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->text('pp_mrp_plan_json')->nullable()->after('pp_spk_number');
            });
        }

        // Allow 'pp' and 'fi' roles on existing PostgreSQL databases
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(30)');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales_orders', 'pp_mrp_plan_json')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->dropColumn('pp_mrp_plan_json');
            });
        }
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('fi_journal_lines');
        Schema::dropIfExists('fi_journal_entries');
        Schema::dropIfExists('fi_accounts');
        Schema::dropIfExists('pp_production_orders');
        Schema::dropIfExists('pp_routings');
        Schema::dropIfExists('pp_bom_items');
        Schema::dropIfExists('pp_boms');
        Schema::dropIfExists('pp_work_centers');
    }
};
