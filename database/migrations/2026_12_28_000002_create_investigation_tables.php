<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_approve_fixes')->default(false);
        });

        Schema::create('investigations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mode', 20);
            $table->boolean('is_demo');
            $table->string('status', 30);
            $table->string('root_cause')->nullable();
            $table->string('fix')->nullable();
            $table->text('summary')->nullable();
            $table->json('evidence')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->string('stop_reason')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->boolean('recovered')->nullable();
            $table->timestamps();
        });

        Schema::create('investigation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investigation_id')->constrained()->cascadeOnDelete();
            $table->string('actor');
            $table->string('type', 30);
            $table->json('data');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investigation_events');
        Schema::dropIfExists('investigations');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('can_approve_fixes'));
    }
};
