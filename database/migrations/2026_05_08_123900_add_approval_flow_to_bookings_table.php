<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'status')) {
                $table->string('status')->default('pending_admin')->after('seats_booked');
            }
            if (!Schema::hasColumn('bookings', 'admin_approved_by')) {
                $table->foreignId('admin_approved_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('bookings', 'super_admin_approved_by')) {
                $table->foreignId('super_admin_approved_by')->nullable()->after('admin_approved_by')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'super_admin_approved_by')) {
                $table->dropConstrainedForeignId('super_admin_approved_by');
            }
            if (Schema::hasColumn('bookings', 'admin_approved_by')) {
                $table->dropConstrainedForeignId('admin_approved_by');
            }
            if (Schema::hasColumn('bookings', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
