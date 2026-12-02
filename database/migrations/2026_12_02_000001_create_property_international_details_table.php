<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * International (TR / MY) listing details. BD listings keep their own detail tables.
 * Price is stored in properties.currency (USD for Turkey, MYR for Malaysia).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_international_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->unique()->constrained('properties')->cascadeOnDelete();

            // What & where
            $table->string('listing_kind', 30)->default('apartment')->index(); // apartment|villa|penthouse|commercial|project
            $table->string('city', 100)->index();
            $table->string('district', 100)->nullable()->index();
            $table->string('city_side', 20)->nullable(); // Istanbul: european|asian

            // Size & rooms
            $table->string('room_format', 20)->nullable()->index(); // TR: 1+1, 2+1 ...
            $table->unsignedTinyInteger('bedrooms')->nullable()->index();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->decimal('size_net_sqm', 8, 2)->nullable();
            $table->decimal('size_gross_sqm', 8, 2)->nullable();
            $table->decimal('size_sqft', 10, 2)->nullable(); // MY
            $table->unsignedSmallInteger('floor_number')->nullable();
            $table->unsignedSmallInteger('total_floors')->nullable();

            // Price (in properties.currency)
            $table->decimal('price', 15, 2)->default(0)->index();
            $table->boolean('price_is_starting_from')->default(false); // projects: "from $..."

            // Status & legal
            $table->string('completion_status', 30)->default('ready')->index(); // ready|under_construction|off_plan
            $table->date('completion_date')->nullable();
            $table->string('title_deed_status', 30)->nullable(); // TR tapu: ready|pending
            $table->boolean('citizenship_eligible')->default(false)->index();
            $table->boolean('residence_permit_eligible')->default(false)->index();
            $table->string('tenure', 20)->nullable(); // MY: freehold|leasehold
            $table->unsignedSmallInteger('lease_years')->nullable();
            $table->boolean('foreigner_eligible')->default(true);
            $table->string('furnishing', 20)->nullable(); // full|partial|none

            // Payment
            $table->boolean('has_installment')->default(false)->index();
            $table->string('installment_note')->nullable();

            // Trust (never "verified" for international, see roadmap decision 9)
            $table->string('partner_name')->nullable();
            $table->string('partner_type', 20)->nullable(); // developer|agent
            $table->boolean('documents_seen')->default(false);
            $table->boolean('video_tour_available')->default(true);

            $table->json('amenities')->nullable();
            $table->json('nearby')->nullable(); // [{label, minutes}]
            $table->timestamps();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->string('purpose', 30)->nullable()->after('enquiry_type'); // citizenship|residence|rental_income|study|own_use
            $table->string('buyer_country', 60)->nullable()->after('buyer_email');
            $table->string('buyer_timezone', 60)->nullable()->after('buyer_country');
            $table->string('contact_channel', 20)->nullable()->after('buyer_timezone'); // whatsapp|imo|zoom|google_meet|phone
            $table->dateTime('preferred_call_at')->nullable()->after('contact_channel'); // stored in UTC
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['purpose', 'buyer_country', 'buyer_timezone', 'contact_channel', 'preferred_call_at']);
        });

        Schema::dropIfExists('property_international_details');
    }
};
