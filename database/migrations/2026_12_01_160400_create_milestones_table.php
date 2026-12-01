<?php

use App\Enums\MilestoneStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence');
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('amount_halalas');
            $table->string('status', 32)->default(MilestoneStatus::Pending->value)->index();
            $table->text('deliverable_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['contract_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestones');
    }
};
