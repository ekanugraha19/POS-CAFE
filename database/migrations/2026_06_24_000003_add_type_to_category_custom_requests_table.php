<?php

use App\Models\CategoryCustomRequest;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('category_custom_requests', 'type')) {
            Schema::table('category_custom_requests', function (Blueprint $table): void {
                $table->string('type')->default(CategoryCustomRequest::TYPE_GENERAL)->after('category_id');
            });
        }

        DB::table('category_custom_requests')
            ->where(function ($query): void {
                $query->where('name', 'like', '%ice%')
                    ->orWhere('name', 'like', '%es%');
            })
            ->update(['type' => CategoryCustomRequest::TYPE_ICE]);

        DB::table('category_custom_requests')
            ->where(function ($query): void {
                $query->where('name', 'like', '%sugar%')
                    ->orWhere('name', 'like', '%gula%');
            })
            ->update(['type' => CategoryCustomRequest::TYPE_SUGAR]);

        Schema::table('category_custom_requests', function (Blueprint $table): void {
            if (! $this->indexExists('category_custom_requests', 'category_custom_requests_category_id_index')) {
                $table->index('category_id');
            }

            if ($this->indexExists('category_custom_requests', 'category_custom_requests_category_id_name_unique')) {
                $table->dropUnique(['category_id', 'name']);
            }

            if (! $this->indexExists('category_custom_requests', 'category_custom_requests_category_id_type_name_unique')) {
                $table->unique(['category_id', 'type', 'name']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('category_custom_requests', function (Blueprint $table): void {
            $table->dropUnique(['category_id', 'type', 'name']);
        });

        Schema::table('category_custom_requests', function (Blueprint $table): void {
            $table->dropColumn('type');
        });

        Schema::table('category_custom_requests', function (Blueprint $table): void {
            $table->unique(['category_id', 'name']);
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            return collect(DB::select("PRAGMA index_list({$table})"))
                ->contains(fn (object $row): bool => $row->name === $index);
        }

        return collect(DB::select('SHOW INDEX FROM '.$table.' WHERE Key_name = ?', [$index]))->isNotEmpty();
    }
};
