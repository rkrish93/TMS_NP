<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->string('head_no')->nullable()->index()->after('description');
            $table->string('programme')->nullable()->after('head_no');
            $table->string('project')->nullable()->after('programme');
            $table->string('sub_project')->nullable()->after('project');
            $table->foreignId('sub_project_id')->nullable()->constrained('sub_projects')->nullOnDelete()->after('sub_project');
            $table->string('object_code')->nullable()->index()->after('sub_project_id');
            $table->string('sub_object')->nullable()->after('object_code');
            $table->string('funding')->nullable()->after('sub_object');
            $table->string('vote_type')->nullable()->after('funding');
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete()->after('vote_type');
            $table->decimal('initial_budget_2026', 15, 2)->default(0)->after('institution_id');
            $table->decimal('budget_q1', 15, 2)->default(0)->after('initial_budget_2026');
            $table->decimal('budget_q2', 15, 2)->default(0)->after('budget_q1');
            $table->decimal('budget_q3', 15, 2)->default(0)->after('budget_q2');
            $table->decimal('budget_q4', 15, 2)->default(0)->after('budget_q3');
        });
    }

    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropForeign(['sub_project_id']);
            $table->dropForeign(['institution_id']);
            $table->dropColumn([
                'head_no',
                'programme',
                'project',
                'sub_project',
                'sub_project_id',
                'object_code',
                'sub_object',
                'funding',
                'vote_type',
                'institution_id',
                'initial_budget_2026',
                'budget_q1',
                'budget_q2',
                'budget_q3',
                'budget_q4',
            ]);
        });
    }
};
