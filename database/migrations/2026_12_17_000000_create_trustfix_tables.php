<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technician_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('biography')->nullable();
            $table->unsignedInteger('experience_years')->default(0);
            $table->string('business_name')->nullable();
            $table->string('service_area')->nullable();
            $table->enum('application_status', ['PENDING', 'APPROVED', 'REJECTED', 'SUSPENDED'])->default('PENDING');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });

        Schema::create('technician_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->constrained('technician_profiles')->cascadeOnDelete();
            $table->string('document_type');
            $table->string('file_path');
            $table->string('issuing_institution')->nullable();
            $table->date('issue_date')->nullable();
            $table->enum('verification_status', ['PENDING', 'VERIFIED', 'REJECTED'])->default('PENDING');
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_sectors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('technician_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->constrained('technician_profiles')->cascadeOnDelete();
            $table->foreignId('sector_id')->constrained('service_sectors')->cascadeOnDelete();
            $table->text('service_description')->nullable();
            $table->decimal('base_price', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unique(['technician_id', 'sector_id']);
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sector_id')->constrained('service_sectors')->cascadeOnDelete();
            $table->text('problem_description');
            $table->string('service_address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('requested_start');
            $table->dateTime('requested_end');
            $table->enum('status', ['REQUESTED', 'QUOTED', 'DECLINED', 'CANCELLED'])->default('REQUESTED');
            $table->timestamps();
            $table->index(['technician_id', 'requested_start', 'requested_end'], 'requests_technician_time_idx');
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->unique()->constrained('service_requests')->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('RWF');
            $table->text('explanation')->nullable();
            $table->enum('status', ['PENDING', 'ACCEPTED', 'DECLINED'])->default('PENDING');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('client_decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->unique()->constrained('service_requests')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->decimal('agreed_amount', 12, 2);
            $table->string('currency', 3);
            $table->enum('status', ['CONFIRMED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'])->default('CONFIRMED');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['technician_id', 'start_at', 'end_at'], 'bookings_technician_time_idx');
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('message')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('target_type');
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'notifications', 'reviews', 'bookings', 'quotations', 'service_requests', 'technician_services', 'service_sectors', 'technician_documents', 'technician_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
