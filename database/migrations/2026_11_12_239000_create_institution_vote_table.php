<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('institution_vote', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->onDelete('cascade');
            $table->foreignId('vote_id')->constrained('votes')->onDelete('cascade');
            $table->timestamps();
            $table->unique(['institution_id', 'vote_id'], 'inst_vote_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_vote');
    }
};
?>
