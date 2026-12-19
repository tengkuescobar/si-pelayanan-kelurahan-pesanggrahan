<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('complaint_category_id')->constrained();
            $table->string('title', 150);
            $table->string('location');
            $table->char('rt', 3);
            $table->char('rw', 3);
            $table->text('description');
            $table->string('status')->default('submitted')->index();
            $table->unsignedInteger('sequence')->default(1);
            $table->foreignId('verifier_id')->nullable()->constrained('users');
            $table->foreignId('assignee_id')->nullable()->constrained('users');
            $table->string('priority')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->index(['assignee_id', 'status']);
            $table->index('created_at');
        });

        Schema::create('complaint_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained();
            $table->unsignedInteger('sequence');
            $table->foreignId('actor_id')->constrained('users');
            $table->string('actor_name');
            $table->string('status');
            $table->text('note');
            $table->text('internal_note')->nullable();
            $table->string('file_path')->nullable()->unique();
            $table->string('file_hash', 64)->nullable();
            $table->timestamps();
            $table->unique(['complaint_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_events');
        Schema::dropIfExists('complaints');
    }
};