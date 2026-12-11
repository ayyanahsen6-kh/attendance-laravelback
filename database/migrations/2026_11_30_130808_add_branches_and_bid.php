<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();                                   // this is the bid
            $t->string('name', 100);
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->unsignedInteger('radius_meters')->default(100);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::table('employees', function (Blueprint $t) {
            $t->foreignId('bid')->nullable()->constrained('branches');
        });

        //All existing employees (including admins) go into one default branch, using the location from .env 
        $id = DB::table('branches')->insertGetId([
            'name' => 'Main Office',
            'latitude' => (float) config('attendance.geofence.latitude', 0),
            'longitude' => (float) config('attendance.geofence.longitude', 0),
            'radius_meters' => (int) config('attendance.geofence.radius', 100),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('employees')->update(['bid' => $id]);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->dropConstrainedForeignId('bid');
        });

        Schema::dropIfExists('branches');
    }
};