<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('service');
            $table->text('alert');
            $table->dateTime('started_at');
            // The answer key. No tool or prompt may read these three columns.
            $table->string('expected_cause');
            $table->string('expected_fix');
            $table->string('key_evidence');
            $table->timestamps();
        });

        Schema::create('log_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->string('ref', 20);
            $table->dateTime('logged_at');
            $table->string('service');
            $table->string('level', 20);
            $table->text('message');
            $table->unsignedInteger('occurrences')->default(1);
            $table->unique(['incident_id', 'ref']);
        });

        Schema::create('changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->string('ref', 20);
            $table->dateTime('happened_at');
            $table->string('kind', 20);
            $table->string('service');
            $table->string('title');
            $table->string('author');
            $table->text('diff');
            $table->unique(['incident_id', 'ref']);
        });

        Schema::create('database_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->string('ref', 20);
            $table->string('kind', 20);
            $table->string('title');
            $table->text('detail');
            $table->unique(['incident_id', 'ref']);
        });

        Schema::create('runbooks', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 20)->unique();
            $table->string('title');
            $table->text('body');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('runbooks');
        Schema::dropIfExists('database_findings');
        Schema::dropIfExists('changes');
        Schema::dropIfExists('log_entries');
        Schema::dropIfExists('incidents');
    }
};
