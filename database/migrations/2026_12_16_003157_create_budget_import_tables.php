<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_unit_id')->constrained()->restrictOnDelete();
            $table->string('work_unit_code', 30);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('kind', 16);
            $table->date('effective_date');
            $table->string('basis', 16)->default('');
            $table->string('label', 120)->nullable();
            $table->string('reference', 255)->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 16);
            $table->unsignedTinyInteger('active_slot')->nullable()->default(1);
            $table->string('filename', 255);
            $table->string('storage_path', 255);
            $table->char('checksum', 64);
            $table->unsignedInteger('row_count');
            $table->json('warnings');
            $table->foreignId('allocation_batch_id')->nullable()->constrained('budget_import_batches')->restrictOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['work_unit_id', 'year', 'kind', 'effective_date', 'basis', 'active_slot'], 'budget_batch_snapshot_unique');
            $table->index(['year', 'status', 'kind', 'effective_date'], 'budget_batch_publication_index');
        });

        Schema::create('budget_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_import_batch_id')->constrained()->cascadeOnDelete();
            $table->string('source_key', 80);
            $table->json('payload');
            $table->unique(['budget_import_batch_id', 'source_key'], 'budget_import_row_key_unique');
        });

        Schema::create('budget_import_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_import_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action', 16);
            $table->text('feedback')->nullable();
            $table->timestamp('created_at');
        });

        $role = DB::table('roles')->where('slug', 'satker')->value('id');
        $permission = DB::table('permissions')->where('key', 'budgets.import')->value('id');
        if ($role && $permission) {
            DB::table('permission_role')->insertOrIgnore([
                'role_id' => $role, 'permission_id' => $permission,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_import_events');
        Schema::dropIfExists('budget_import_rows');
        Schema::dropIfExists('budget_import_batches');
    }
};
