<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_modules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 160)->unique();
            $table->string('title', 200);
            $table->string('subject_name', 100);
            $table->string('grade_level', 80)->default('Kelas X SMA / Fase E');
            $table->string('element_name', 150)->nullable();
            $table->string('learning_model', 120)->default('Problem Based Learning (PBL)');
            $table->string('duration_label', 100)->default('2 Pertemuan × 2 JP (180 Menit)');
            $table->text('summary')->nullable();
            $table->text('capaian_pembelajaran')->nullable();
            $table->json('objectives')->nullable();
            $table->json('lesson_plan')->nullable();
            $table->json('materials_content')->nullable();
            $table->string('game_type', 60)->default('logic_gates');
            $table->json('game_config')->nullable();
            $table->integer('passing_score')->default(75);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('module_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('learning_module_id')->constrained('learning_modules')->cascadeOnDelete();
            $table->string('assessment_type', 30)->default('SUMMATIVE'); // DIAGNOSTIC, FORMATIVE, SUMMATIVE
            $table->string('question_type', 30)->default('MULTIPLE_CHOICE'); // MULTIPLE_CHOICE, SHORT_ANSWER
            $table->string('tp_code', 20)->nullable();
            $table->text('question_text');
            $table->json('options')->nullable();
            $table->json('accepted_answers');
            $table->string('display_answer', 255);
            $table->text('explanation')->nullable();
            $table->decimal('points', 5, 2)->default(10);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['learning_module_id', 'assessment_type', 'sort_order'], 'mq_module_type_order_idx');
        });

        Schema::create('module_user_progress', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('learning_module_id')->constrained('learning_modules')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->json('explored_gates')->nullable();
            $table->json('completed_missions')->nullable();
            $table->decimal('best_score', 5, 2)->nullable();
            $table->boolean('is_passed')->default(false);
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();

            $table->unique(['learning_module_id', 'user_id'], 'mup_module_user_unique');
        });

        Schema::create('module_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('learning_module_id')->constrained('learning_modules')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('assessment_type', 30)->default('SUMMATIVE');
            $table->decimal('score', 6, 2)->default(0);
            $table->decimal('max_score', 6, 2)->default(100);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->integer('mc_correct')->default(0);
            $table->integer('mc_total')->default(0);
            $table->integer('short_correct')->default(0);
            $table->integer('short_total')->default(0);
            $table->boolean('is_passed')->default(false);
            $table->json('answers_payload')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['learning_module_id', 'user_id', 'created_at'], 'ma_module_user_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_attempts');
        Schema::dropIfExists('module_user_progress');
        Schema::dropIfExists('module_questions');
        Schema::dropIfExists('learning_modules');
    }
};
