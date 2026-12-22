<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Machine Imports — procurement of machines from India to Sri Lanka.
 *
 * One import purchase order follows the real process end to end:
 *   PO → supplier company + proforma → machines & prices (INR → LKR) →
 *   supplier payments (TT / local transfer, with proofs) → specifications →
 *   wooden packing (weights, CBM, images) → inland transport (Ahmedabad →
 *   Chennai or Mundra port) → port collection → cargo & clearance →
 *   forklift / local transport → per-machine landed cost summary.
 *
 * Kept apart from the local-purchase `purchase_orders` / `suppliers` tables:
 * those post to the accounting ledger and stock; an import PO is a tracking
 * and costing record that spans weeks and two currencies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->default('India');
            $table->string('gst_no', 40)->nullable();
            $table->string('website')->nullable();
            $table->text('address')->nullable();
            $table->text('bank_details')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('name');
        });

        Schema::create('import_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_no', 20)->nullable()->unique();
            $table->dateTime('po_at');
            $table->foreignId('supplier_id')->nullable()->constrained('import_suppliers')->nullOnDelete();
            $table->string('supplier_ref', 100)->nullable();      // supplier's proforma invoice no.
            $table->date('proforma_date')->nullable();
            $table->string('stage', 20)->default('ordered')->index();
            $table->dateTime('cancelled_at')->nullable();

            // Exchange rate: 1 INR = rate LKR, captured when the PO is raised
            $table->decimal('rate_inr_lkr', 12, 6)->default(0);
            $table->date('rate_date')->nullable();
            $table->string('rate_source', 20)->default('manual');  // live | manual

            // Payment terms
            $table->string('payment_terms', 20)->default('advance_balance'); // full | advance_balance
            $table->decimal('advance_percent', 5, 2)->nullable();

            // Specifications & packing (per-machine detail lives on the items)
            $table->text('spec_notes')->nullable();
            $table->date('packed_on')->nullable();
            $table->text('packing_notes')->nullable();

            // Inland transport in India
            $table->string('transport_route', 30)->nullable();      // ahmedabad_chennai | mundra_port | other
            $table->string('transport_from', 100)->nullable();
            $table->string('transport_to', 100)->nullable();
            $table->string('transporter_name')->nullable();
            $table->string('transport_mode', 60)->nullable();
            $table->string('transport_contact', 100)->nullable();
            $table->string('tracking_no', 100)->nullable();
            $table->string('tracking_url', 500)->nullable();
            $table->decimal('transport_weight_kg', 12, 2)->nullable();
            $table->date('dispatched_on')->nullable();
            $table->decimal('transport_amount_inr', 15, 2)->default(0);
            $table->date('transport_paid_on')->nullable();
            $table->string('transport_payment_ref', 150)->nullable();
            $table->text('transport_notes')->nullable();

            // Indian port (Chennai / Mumbai)
            $table->string('port_name', 60)->nullable();
            $table->string('port_agent')->nullable();
            $table->date('port_arrived_on')->nullable();
            $table->date('port_collected_on')->nullable();
            $table->decimal('port_charge_inr', 15, 2)->default(0);
            $table->text('port_notes')->nullable();

            // Cargo to Sri Lanka & customs clearance (LKR)
            $table->string('cargo_agent')->nullable();
            $table->string('cargo_mode', 10)->nullable();           // sea | air
            $table->string('cargo_ref', 100)->nullable();           // B/L or AWB no.
            $table->date('cargo_shipped_on')->nullable();
            $table->date('cargo_arrived_on')->nullable();
            $table->date('cargo_cleared_on')->nullable();
            $table->decimal('cargo_weight_kg', 12, 2)->nullable();
            $table->decimal('cargo_rate_per_kg', 15, 2)->default(0);
            $table->decimal('cargo_clearance_charge', 15, 2)->default(0);
            $table->decimal('cargo_other_charges', 15, 2)->default(0);
            $table->text('cargo_notes')->nullable();

            // Forklift & local transport in Sri Lanka (LKR)
            $table->decimal('forklift_charge', 15, 2)->default(0);
            $table->string('forklift_details')->nullable();
            $table->date('forklift_paid_on')->nullable();
            $table->decimal('local_transport_charge', 15, 2)->default(0);
            $table->string('local_transport_details')->nullable();
            $table->date('local_transport_paid_on')->nullable();
            $table->date('delivered_on')->nullable();
            $table->string('delivered_to')->nullable();
            $table->text('delivery_notes')->nullable();

            // How shared costs are split across machines in the summary
            $table->string('allocation_basis', 10)->default('weight'); // weight | cbm | value

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('import_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('import_orders')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('name');
            $table->string('model')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_price_inr', 15, 2)->default(0);

            // What we ask the supplier for: [{label, value}, …]
            $table->json('specifications')->nullable();
            $table->text('spec_notes')->nullable();

            // Wooden packing — weights and dimensions are per unit
            $table->decimal('packing_charge_inr', 15, 2)->default(0); // for the whole line
            $table->decimal('net_weight_kg', 12, 2)->nullable();      // before packing
            $table->decimal('gross_weight_kg', 12, 2)->nullable();    // after packing
            $table->decimal('length_cm', 10, 2)->nullable();
            $table->decimal('width_cm', 10, 2)->nullable();
            $table->decimal('height_cm', 10, 2)->nullable();
            $table->decimal('cbm', 12, 4)->nullable();
            $table->timestamps();
        });

        Schema::create('import_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('import_orders')->cascadeOnDelete();
            $table->string('kind', 20);                 // full | advance | balance
            $table->date('paid_on');
            $table->decimal('amount_inr', 15, 2);
            $table->decimal('rate', 12, 6);             // rate actually applied on this payment
            $table->decimal('amount_lkr', 15, 2);
            $table->string('method', 20);               // tt | local_transfer
            $table->string('bank_name')->nullable();
            $table->string('from_account', 100)->nullable();
            $table->string('reference_no', 150)->nullable();
            $table->decimal('bank_charges_lkr', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('import_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('import_orders')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('import_order_items')->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('import_payments')->cascadeOnDelete();
            $table->string('category', 30)->index();   // proforma | payment_proof | packing_image | transport | port | cargo_bill | delivery | other
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('import_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('import_orders')->cascadeOnDelete();
            $table->string('status', 60);
            $table->dateTime('event_at');
            $table->string('location', 150)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'event_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_events');
        Schema::dropIfExists('import_documents');
        Schema::dropIfExists('import_payments');
        Schema::dropIfExists('import_order_items');
        Schema::dropIfExists('import_orders');
        Schema::dropIfExists('import_suppliers');
    }
};
