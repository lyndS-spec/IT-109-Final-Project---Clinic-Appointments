<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code')->unique();
            $table->string('client_name');
            $table->string('patient_name');
            $table->string('email');
            $table->string('contact_number');
            $table->string('address');
            // Restrict: a doctor with appointments cannot be deleted (deactivate instead).
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->date('appointment_date');
            $table->time('appointment_time');
            $table->string('status')->default('booked'); // booked | cancelled | completed
            $table->string('cancel_token', 64)->unique();
            $table->string('calendar_event_id')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index('appointment_date');
        });

        // MySQL has no partial unique index, so we use a generated column that holds
        // the slot key ONLY while the booking is active (status = 'booked'), otherwise NULL.
        // A unique index on it allows one active booking per doctor/date/time, and
        // cancelled rows (NULL) are ignored, so a cancelled slot can be booked again.
        DB::statement(
            "ALTER TABLE appointments
             ADD COLUMN active_slot VARCHAR(40)
             GENERATED ALWAYS AS (
                 IF(status = 'booked',
                    CONCAT(doctor_id, '-', appointment_date, '-', appointment_time),
                    NULL)
             ) STORED"
        );

        DB::statement(
            'CREATE UNIQUE INDEX appointments_active_slot_unique ON appointments (active_slot)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
