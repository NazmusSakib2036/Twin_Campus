<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Campus Buildings
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained('campuses')->cascadeOnDelete();
            $table->string('name'); // e.g. Academic Complex A, Science & Tech Building, Central Library
            $table->string('code', 20)->unique(); // e.g. BLD-A, ENG-01, ADM-01
            $table->unsignedInteger('total_floors')->default(5);
            $table->string('primary_use', 50)->default('academic'); // academic, administration, lab, library, auditorium
            $table->text('description')->nullable();
            
            // 2D SVG Interactive Map Coordinates & Visuals
            $table->decimal('svg_x', 8, 2)->default(100.00);
            $table->decimal('svg_y', 8, 2)->default(100.00);
            $table->decimal('svg_width', 8, 2)->default(120.00);
            $table->decimal('svg_height', 8, 2)->default(90.00);
            $table->string('svg_shape', 20)->default('rect'); // rect, polygon, circle
            $table->text('svg_polygon_points')->nullable(); // For custom architectural polygons
            $table->string('svg_color', 20)->default('#2563EB');
            $table->string('accent_color', 20)->default('#1D4ED8');
            $table->string('icon_name', 30)->default('building');
            
            $table->string('status', 20)->default('operational'); // operational, maintenance, restricted, closed
            $table->timestamps();
        });

        // 2. Building Floors
        Schema::create('floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnDelete();
            $table->integer('floor_number')->default(0); // 0 = Ground, 1 = 1st, 2 = 2nd
            $table->string('floor_name', 50); // Ground Floor, First Floor, etc.
            $table->text('floor_plan_svg')->nullable(); // SVG layout of floor
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['building_id', 'floor_number']);
        });

        // 3. Rooms & Facilities
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnDelete();
            $table->foreignId('floor_id')->constrained('floors')->cascadeOnDelete();
            $table->string('room_number', 30); // 101, 204, LAB-A, AUD-1
            $table->string('name')->nullable(); // Multimedia Lab 1, Seminar Hall A
            $table->string('room_type', 30)->default('classroom'); 
            // classroom, lab, auditorium, office, library, conference, cafeteria, common
            $table->unsignedInteger('capacity')->default(50);
            $table->unsignedInteger('current_occupancy_estimate')->default(0);
            $table->json('facilities')->nullable(); // ['projector', 'ac', 'wifi', 'sound_system', 'whiteboard', 'computers:40']
            $table->string('status', 20)->default('available'); // available, occupied, reserved, maintenance
            $table->timestamps();
            $table->unique(['building_id', 'room_number']);
        });

        // Add foreign key constraint to sections table room_id
        Schema::table('sections', function (Blueprint $table) {
            $table->foreign('room_id')->references('id')->on('rooms')->nullOnDelete();
        });

        // 4. Resource Bookings (Rooms, Labs, Auditoriums)
        Schema::create('room_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_title');
            $table->string('event_type', 40)->default('seminar'); // class, seminar, exam, meeting, workshop, student_club
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('pending'); // pending, approved, rejected, cancelled
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('purpose')->nullable();
            $table->boolean('conflict_checked')->default(true);
            $table->timestamps();
            
            $table->index(['room_id', 'booking_date']);
        });

        // 5. Maintenance Requests
        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('reported_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('category', 30)->default('electrical'); // electrical, plumbing, hvac, furniture, it_network, building
            $table->string('priority', 20)->default('medium'); // low, medium, high, emergency
            $table->text('description');
            $table->string('status', 30)->default('submitted'); // submitted, assigned, in_progress, resolved, closed
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // 6. Campus Map Coordinate Layers (Walkways, Gates, Gardens, Amenities)
        Schema::create('campus_map_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->constrained('campuses')->cascadeOnDelete();
            $table->string('element_type', 30); // walkway, garden, gate, sports_ground, parking, lake, cafeteria
            $table->string('name');
            $table->json('coordinates_data'); // SVG path or rect data
            $table->string('fill_color', 20)->nullable();
            $table->string('stroke_color', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
        });
        Schema::dropIfExists('campus_map_elements');
        Schema::dropIfExists('maintenance_requests');
        Schema::dropIfExists('room_bookings');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('floors');
        Schema::dropIfExists('buildings');
    }
};

