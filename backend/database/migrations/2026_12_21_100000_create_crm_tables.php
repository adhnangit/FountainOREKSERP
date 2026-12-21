<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CRM module — lead capture, follow-up steps (brochure → quotation → meeting →
 * demonstration), scheduled call/WhatsApp follow-ups with due-day reminders,
 * and predefined quotation templates with images.
 *
 * Kept separate from the older generic "Inquiries & Leads" tables: this module
 * models the client's actual sales process (machine type, lead source, district,
 * follow-up steps) rather than free-form inquiries.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Admin-editable dropdown values (business types, lead sources).
        Schema::create('crm_lookups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40);              // business_type | lead_source
            $table->string('name');
            $table->string('color', 7)->default('#6366f1');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['type', 'is_active']);
        });

        Schema::create('crm_leads', function (Blueprint $table) {
            $table->id();
            $table->string('lead_code', 20)->nullable()->unique();
            $table->date('lead_date');

            // Customer details
            $table->string('customer_name');
            $table->string('business_name')->nullable();
            $table->string('contact_no', 30);
            $table->string('whatsapp_no', 30)->nullable();
            $table->string('contact_key', 12)->nullable()->index();   // last 9 digits, for duplicate detection
            $table->string('whatsapp_key', 12)->nullable()->index();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('district', 100)->nullable()->index();
            $table->string('city', 100)->nullable();
            $table->string('business_type', 100)->nullable();
            $table->text('remarks')->nullable();

            // Lead source & interest
            $table->string('lead_source', 100)->nullable()->index();
            $table->string('source_detail')->nullable();               // referrer name / which "other place"
            $table->string('machine_type', 20)->nullable()->index();   // vehicle | shop
            $table->string('interested_model')->nullable();
            $table->decimal('expected_value', 15, 2)->default(0);
            $table->string('temperature', 10)->default('warm');        // hot | warm | cold

            // Pipeline
            $table->string('stage', 30)->default('new')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Follow-up steps
            $table->dateTime('brochure_sent_at')->nullable();
            $table->dateTime('quotation_sent_at')->nullable();
            $table->dateTime('meeting_at')->nullable();
            $table->string('meeting_location')->nullable();
            $table->boolean('demo_required')->default(false);
            $table->dateTime('demo_at')->nullable();
            $table->string('demo_location')->nullable();
            $table->text('demo_arrangements')->nullable();
            $table->dateTime('demo_done_at')->nullable();

            // Denormalised for fast list sorting / filtering
            $table->dateTime('next_followup_at')->nullable()->index();
            $table->dateTime('last_contacted_at')->nullable();

            // Outcome
            $table->dateTime('won_at')->nullable();
            $table->dateTime('lost_at')->nullable();
            $table->string('lost_reason')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('crm_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('crm_leads')->cascadeOnDelete();
            $table->string('type', 20);                 // call | whatsapp | meeting | demo | visit | email | note | brochure | quotation | stage
            $table->string('title')->nullable();
            $table->dateTime('scheduled_at');
            $table->dateTime('completed_at')->nullable();
            $table->string('outcome', 60)->nullable();
            $table->text('notes')->nullable();
            $table->text('result_notes')->nullable();
            $table->boolean('is_system')->default(false); // auto-logged event, not a user-scheduled task
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reminder_sent_at')->nullable();
            $table->timestamps();
            $table->index(['scheduled_at', 'completed_at']);
        });

        Schema::create('crm_quotation_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('machine_type', 20)->nullable();
            $table->string('title');
            $table->string('cover_image')->nullable();
            $table->text('intro_text')->nullable();
            $table->json('items')->nullable();          // [{description, specs, qty, unit_price, image}]
            $table->text('terms_text')->nullable();
            $table->text('footer_text')->nullable();
            $table->unsignedInteger('validity_days')->default(14);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quotation_no', 30)->nullable()->unique();
            $table->foreignId('lead_id')->constrained('crm_leads')->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('crm_quotation_templates')->nullOnDelete();
            $table->date('quotation_date');
            $table->date('valid_until')->nullable();
            $table->string('title');
            $table->string('cover_image')->nullable();
            $table->text('intro_text')->nullable();
            $table->text('terms_text')->nullable();
            $table->text('footer_text')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->string('status', 20)->default('draft');   // draft | sent | accepted | rejected
            $table->string('share_token', 48)->unique();
            $table->dateTime('sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('crm_quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('crm_quotations')->cascadeOnDelete();
            $table->string('description');
            $table->text('specs')->nullable();
            $table->string('image')->nullable();
            $table->decimal('qty', 12, 2)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('crm_brochures', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('machine_type', 20)->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('share_token', 48)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $rows = [];
        foreach (['Retail Shop', 'Supermarket', 'Restaurant / Café', 'Hotel', 'Bakery', 'Mobile Vendor', 'Wholesale', 'Other'] as $i => $name) {
            $rows[] = ['type' => 'business_type', 'name' => $name, 'color' => '#6366f1', 'sort_order' => $i, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        $sources = [
            ['Facebook', '#1877f2'], ['Walk-in', '#059669'], ['Pettah', '#d97706'],
            ['Other Places', '#64748b'], ['Referral', '#7c3aed'],
        ];
        foreach ($sources as $i => [$name, $color]) {
            $rows[] = ['type' => 'lead_source', 'name' => $name, 'color' => $color, 'sort_order' => $i, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('crm_lookups')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_brochures');
        Schema::dropIfExists('crm_quotation_items');
        Schema::dropIfExists('crm_quotations');
        Schema::dropIfExists('crm_quotation_templates');
        Schema::dropIfExists('crm_activities');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('crm_lookups');
    }
};
