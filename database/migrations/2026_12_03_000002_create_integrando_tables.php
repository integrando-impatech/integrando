<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 300);
            $table->string('email', 200)->unique();
            $table->datetime('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role', 20)->index();
            $table->string('phone', 20)->nullable();
            $table->string('state', 2)->default('');
            $table->string('city', 120)->default('');
            $table->string('education_level', 20)->default('');
            $table->string('school_year', 10)->default('');
            $table->string('course', 150)->nullable();
            $table->string('meet_link')->nullable();
            $table->foreignId('referred_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->datetime('suspended_until')->nullable();
            $table->datetimes();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('color', 20);
            $table->boolean('is_active')->default(true);
            $table->datetimes();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained();
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->datetimes();
        });

        Schema::create('topic_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained();
            $table->primary(['user_id', 'topic_id']);
        });

        Schema::create('availability_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users');
            $table->datetime('starts_at')->index();
            $table->datetime('ends_at');
            $table->datetimes();
            $table->unique(['tutor_id', 'starts_at']);
        });

        Schema::create('lesson_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained();
            $table->foreignId('topic_id')->nullable()->constrained();
            $table->string('weekday', 10)->nullable();
            $table->time('from_time')->nullable();
            $table->time('until_time')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 10)->default('pending')->index();
            $table->datetimes();
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('availability_slot_id')->constrained();
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subject_id')->constrained();
            $table->foreignId('topic_id')->nullable()->constrained();
            $table->foreignId('lesson_request_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->datetime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_id')->nullable()->constrained('users')->nullOnDelete();

            // The slot while the lesson is active, and empty after a cancel. The unique index makes
            // a second active lesson on one slot impossible, whatever the application does.
            $table->unsignedBigInteger('active_slot_id')->nullable()
                ->virtualAs('if(cancelled_at is null, availability_slot_id, null)')->unique();

            $table->datetimes();
        });

        Schema::create('referral_links', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->datetimes();
        });
    }

    public function down(): void
    {
        array_map(Schema::dropIfExists(...), [
            'referral_links', 'lessons', 'lesson_requests', 'availability_slots', 'topic_user', 'topics', 'subjects', 'users',
        ]);
    }
};
