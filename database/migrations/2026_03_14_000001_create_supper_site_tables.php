<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('city');
            $table->string('category')->nullable(); // e.g. "Italian Restaurant", "Bistro & Cafe"
            $table->text('description')->nullable();
            $table->string('slug')->unique();
            $table->string('status')->default('draft'); // draft, generated, published
            $table->timestamps();
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // tavily_search, url, pdf, image, manual
            $table->string('title')->nullable();
            $table->text('url')->nullable();
            $table->boolean('is_selected')->default(false); // Candidates start unselected!
            $table->string('status')->default('candidate'); // candidate, selected, parsed, failed, unavailable
            $table->text('failure_reason')->nullable(); // Social blocks or SSRF/fetch errors
            $table->longText('raw_content')->nullable(); // Extracted text
            $table->string('file_path')->nullable(); // Mirrored to public storage disk
            $table->binary('file_binary')->nullable(); // MySQL BLOB/LONGBLOB / SQLite BLOB
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sources MODIFY file_binary LONGBLOB NULL');
        }

        Schema::create('facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field_name'); // phone, address, email, website, opening_hours, cuisine, tagline, about, menu_item, etc.
            $table->text('fact_value'); // Scalar value or JSON for structured items
            $table->text('evidence_excerpt')->nullable(); // Exact source sentence/proof
            $table->float('confidence_score')->default(1.0);
            $table->string('status')->default('proposed'); // proposed, confirmed, rejected
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('fact_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('field_name'); // phone, address, email, website, opening_hours
            $table->string('status')->default('open'); // open, resolved, ignored
            $table->json('candidate_fact_ids'); // array of fact IDs in conflict
            $table->foreignId('resolved_fact_id')->nullable()->constrained('facts')->nullOnDelete();
            $table->string('resolution_type')->nullable(); // selected_candidate, owner_override
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('site_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->json('sections'); // hero, about, menu, hours_location, gallery, contact, etc.
            $table->json('theme_config')->nullable(); // colors, font, layout
            $table->integer('version')->default(1);
            $table->timestamps();
        });

        Schema::create('published_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique()->index();
            $table->json('snapshot_data'); // Complete immutable snapshot of the website
            $table->timestamp('published_at');
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('version')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('published_sites');
        Schema::dropIfExists('site_drafts');
        Schema::dropIfExists('fact_conflicts');
        Schema::dropIfExists('facts');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('businesses');
    }
};
