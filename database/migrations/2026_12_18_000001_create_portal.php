<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('warga')->index();
            $t->boolean('can_manage')->default(false);
            $t->boolean('is_active')->default(true);
            $t->string('phone')->nullable();
        });
        Schema::create('notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('message');
            $t->string('url');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });
        Schema::create('complaint_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->text('description');
            $t->string('category');
            $t->json('fields');
            $t->json('requirements');
            $t->string('approval_role')->nullable();
            $t->boolean('physical')->default(true);
            $t->boolean('requires_signature')->default(false);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('service_id')->constrained();
            $t->string('reference')->unique();
            $t->string('status')->default('draft')->index();
            $t->json('snapshot');
            $t->json('data');
            $t->unsignedInteger('revision')->default(1);
            $t->unsignedInteger('sequence')->default(0);
            $t->timestamp('appointment')->nullable();
            $t->text('visit_note')->nullable();
            $t->text('result')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('received_at')->nullable();
            $t->timestamps();
        });
        Schema::create('application_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained();
            $t->string('kind');
            $t->string('slot');
            $t->string('name');
            $t->string('path')->unique();
            $t->string('hash', 64);
            $t->string('mime');
            $t->unsignedInteger('version');
            $t->unsignedInteger('revision');
            $t->boolean('current')->default(true);
            $t->foreignId('actor_id')->constrained('users');
            $t->timestamps();
            $t->unique(['application_id', 'kind', 'slot', 'version']);
        });
        Schema::create('decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained();
            $t->foreignId('application_file_id')->unique()->constrained();
            $t->string('role');
            $t->string('status')->default('pending');
            $t->foreignId('actor_id')->nullable()->constrained('users');
            $t->string('actor_name')->nullable();
            $t->text('note')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
        Schema::create('application_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained();
            $t->foreignId('actor_id')->constrained('users');
            $t->string('actor_name');
            $t->string('action');
            $t->string('status');
            $t->text('note')->nullable();
            $t->json('context')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['application_events', 'decisions', 'application_files', 'applications', 'services', 'complaint_categories', 'notices'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['role']);
            $t->dropColumn(['role', 'can_manage', 'is_active', 'phone']);
        });
    }
};
