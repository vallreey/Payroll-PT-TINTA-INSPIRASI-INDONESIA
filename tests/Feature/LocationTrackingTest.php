<?php

namespace Tests\Feature;

use App\Models\LocationAssignment;
use App\Models\LocationPlace;
use App\Models\LocationTracking;
use App\Models\Notifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class LocationTrackingTest extends TestCase
{
    use CreatesAttendanceData;
    use RefreshDatabase;

    public function test_tracking_page_uses_the_shared_layout_and_is_scoped_to_the_signed_in_employee(): void
    {
        $employee = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Dina Karyawan']);
        $another = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Rudi Karyawan']);

        $this->actingAs($employee->user)
            ->get(route('tracking.index'))
            ->assertOk()
            ->assertSee('Tracking Lokasi')
            ->assertSee('poppins')
            ->assertSee('images/lokasi2.png')
            ->assertSee('recenter-map')
            ->assertSee('fullscreen-map')
            ->assertSee('employee-search')
            ->assertSee('pembaruan lokasi GPS')
            ->assertSee('Dina Karyawan')
            ->assertDontSee('Rudi Karyawan');
    }

    public function test_tracking_page_preselects_only_a_requested_visible_employee(): void
    {
        $supervisor = $this->makeEmployee('supervisor');
        $subordinate = $this->makeEmployee('karyawan', ['id_atasan' => $supervisor->id_karyawan]);
        $stranger = $this->makeEmployee('karyawan');

        $this->actingAs($supervisor->user)
            ->get(route('tracking.index', ['employee' => $subordinate->id_karyawan]))
            ->assertOk()
            ->assertViewHas('selectedEmployeeId', $subordinate->id_karyawan);

        $this->actingAs($supervisor->user)
            ->get(route('tracking.index', ['employee' => $stranger->id_karyawan]))
            ->assertOk()
            ->assertViewHas('selectedEmployeeId', null);
    }

    public function test_employee_detail_links_to_their_tracking_location(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan');

        $this->actingAs($hrd->user)
            ->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee('Lihat Lokasi')
            ->assertSee(route('tracking.index', ['employee' => $employee->id_karyawan]), false);
    }

    public function test_employee_can_share_their_own_location_and_admin_can_read_visible_locations(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Nia Lapangan']);

        $response = $this->actingAs($employee->user)
            ->postJson(route('tracking.position'), [
                'latitude' => -7.4243,
                'longitude' => 109.2302,
                'accuracy' => 18,
            ])
            ->assertCreated()
            ->assertJsonPath('point.latitude', -7.4243);
        $this->assertArrayNotHasKey('isSimulated', $response->json('point'));

        $this->assertDatabaseHas('tbl_tracking_lokasi', [
            'id_karyawan' => $employee->id_karyawan,
            'latitude' => -7.4243,
            'longitude' => 109.2302,
        ]);

        $this->actingAs($hrd->user)
            ->getJson(route('tracking.data'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Nia Lapangan', 'status' => 'recent']);
    }

    public function test_tracking_data_uses_the_latest_saved_profile_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile/previous-photo.jpg', 'previous photo');

        $employee = $this->makeEmployee('karyawan');
        $employee->user->update(['foto_profil' => 'profile/previous-photo.jpg']);
        $this->actingAs($employee->user)
            ->put(route('profile.update'), [
                'username' => $employee->user->username,
                'email' => $employee->user->email,
                'nama_lengkap' => $employee->nama_lengkap,
                'foto_profil' => UploadedFile::fake()->image('profile-photo.jpg'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->postJson(route('tracking.position'), [
            'latitude' => -7.4243,
            'longitude' => 109.2302,
            'accuracy' => 18,
        ])->assertCreated();

        $savedPhoto = $employee->user->fresh()->foto_profil;
        $this->assertNotNull($savedPhoto);
        $this->assertNotSame('profile/previous-photo.jpg', $savedPhoto);
        Storage::disk('public')->assertExists($savedPhoto);
        Storage::disk('public')->assertMissing('profile/previous-photo.jpg');

        $hrd = $this->makeEmployee('hrd');
        $this->actingAs($hrd->user)
            ->get(route('employees.photo', $employee, false))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg')
            ->assertHeader('cache-control', 'max-age=300, private');

        $this->getJson(route('tracking.data'))
            ->assertOk()
            ->assertJsonPath(
                'employees.0.photo',
                route('employees.photo', $employee, false).'?v='.substr(hash('sha256', $savedPhoto), 0, 12),
            );
    }

    public function test_entering_an_assigned_location_geofence_notifies_its_assigner_once(): void
    {
        $manager = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Nia Lapangan']);
        $assignment = LocationAssignment::create([
            'id_karyawan' => $employee->id_karyawan,
            'nama_lokasi' => 'Gudang Utama',
            'latitude' => -7.4243,
            'longitude' => 109.2302,
            'id_pemberi_tugas' => $manager->user->id_pengguna,
        ]);

        $this->actingAs($employee->user)
            ->postJson(route('tracking.position'), ['latitude' => -7.4300, 'longitude' => 109.2302])
            ->assertCreated();

        $this->postJson(route('tracking.position'), ['latitude' => -7.4243, 'longitude' => 109.2302])
            ->assertCreated();
        $this->postJson(route('tracking.position'), ['latitude' => -7.4243, 'longitude' => 109.2302])
            ->assertCreated();

        $notification = Notifikasi::query()
            ->where('id_pengguna', $manager->user->id_pengguna)
            ->where('tipe', 'tracking')
            ->firstOrFail();

        $this->assertSame('Karyawan tiba di lokasi tujuan', $notification->judul);
        $this->assertStringContainsString('Nia Lapangan', $notification->pesan);
        $this->assertStringContainsString($assignment->nama_lokasi, $notification->pesan);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $manager->user->id_pengguna)->where('tipe', 'tracking')->count());
    }

    public function test_employees_cannot_write_other_employees_locations_or_manage_destinations(): void
    {
        $employee = $this->makeEmployee('karyawan');

        $this->actingAs($employee->user)
            ->postJson(route('tracking.position'), ['latitude' => 91, 'longitude' => 109])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('latitude');

        $this->actingAs($employee->user)
            ->postJson(route('tracking.assignment'), [
                'employee_id' => $employee->id_karyawan,
                'name' => 'Kantor Pusat',
                'latitude' => -7.4,
                'longitude' => 109.2,
            ])
            ->assertForbidden();

        $this->assertSame(0, LocationTracking::count());
        $this->assertSame(0, LocationAssignment::count());
    }

    public function test_manager_can_save_a_custom_place_and_assign_a_destination(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan', ['nama_lengkap' => 'Budi Lapangan']);

        $this->actingAs($hrd->user)
            ->get(route('tracking.index'))
            ->assertOk()
            ->assertSee('journey-dialog')
            ->assertSee('journey-day')
            ->assertSee('journey-month')
            ->assertSee('journey-year')
            ->assertSee('journey-map')
            ->assertSee('destination-dialog')
            ->assertSee('employee-destinations')
            ->assertSee('destination-preview-employee')
            ->assertSee('Pilih titik baru di peta')
            ->assertDontSee('for="destination-latitude"', false)
            ->assertDontSee('for="destination-longitude"', false)
            ->assertSee('saved-place-search')
            ->assertSee('search-results')
            ->assertDontSee('Simulasi lokasi');

        $placeResponse = $this->actingAs($hrd->user)
            ->postJson(route('tracking.places.store'), [
                'name' => 'Gudang Selatan',
                'description' => 'Pintu masuk belakang',
                'latitude' => -7.425,
                'longitude' => 109.231,
            ])
            ->assertCreated()
            ->assertJsonPath('place.name', 'Gudang Selatan');

        $place = LocationPlace::firstOrFail();
        $this->assertSame('Gudang Selatan', $placeResponse->json('place.name'));
        $this->assertSame($hrd->id_pengguna, $place->id_pembuat);

        $this->postJson(route('tracking.assignment'), [
            'employee_id' => $employee->id_karyawan,
            'name' => $place->nama_lokasi,
            'description' => 'Pintu utama',
            'icon' => 'warehouse',
            'latitude' => $place->latitude,
            'longitude' => $place->longitude,
        ])->assertCreated()
            ->assertJsonPath('assignment.name', 'Gudang Selatan')
            ->assertJsonPath('assignment.description', 'Pintu utama')
            ->assertJsonPath('assignment.icon', 'warehouse');

        $trackingData = $this->getJson(route('tracking.data'))->assertOk()->json('employees');
        $employeePayload = collect($trackingData)->firstWhere('id', $employee->id_karyawan);
        $this->assertCount(1, $employeePayload['assignments']);

        $this->assertDatabaseHas('tbl_penugasan_lokasi_tujuan', [
            'id_karyawan' => $employee->id_karyawan,
            'nama_lokasi' => 'Gudang Selatan',
            'ikon' => 'warehouse',
            'keterangan' => 'Pintu utama',
        ]);
        $this->assertDatabaseMissing('tbl_tracking_lokasi', [
            'id_karyawan' => $employee->id_karyawan,
        ]);
    }

    public function test_manager_can_delete_a_saved_place_but_employees_cannot(): void
    {
        $manager = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan');
        $place = LocationPlace::create([
            'nama_lokasi' => 'Gudang Lama',
            'latitude' => -7.425,
            'longitude' => 109.231,
            'id_pembuat' => $manager->user->id_pengguna,
        ]);

        $this->actingAs($employee->user)
            ->deleteJson(route('tracking.places.destroy', $place))
            ->assertForbidden();
        $this->assertDatabaseHas('tbl_lokasi_kustom', ['id_lokasi' => $place->id_lokasi]);

        $this->actingAs($manager->user)
            ->deleteJson(route('tracking.places.destroy', $place))
            ->assertOk()
            ->assertJsonPath('deleted', true);
        $this->assertDatabaseMissing('tbl_lokasi_kustom', ['id_lokasi' => $place->id_lokasi]);
    }

    public function test_employee_cannot_read_the_location_history_of_another_employee(): void
    {
        $employee = $this->makeEmployee('karyawan');
        $other = $this->makeEmployee('karyawan');

        $this->actingAs($employee->user)
            ->getJson(route('tracking.history', $other))
            ->assertForbidden();
    }

    public function test_manager_can_read_location_history_for_one_selected_date_in_chronological_order(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan');

        foreach ([
            ['2026-11-05', '09:15:00', -7.4245, 109.2305],
            ['2026-11-05', '08:10:00', -7.4243, 109.2302],
            ['2026-11-04', '17:00:00', -7.4300, 109.2400],
        ] as [$date, $time, $latitude, $longitude]) {
            LocationTracking::create([
                'id_karyawan' => $employee->id_karyawan,
                'tanggal' => $date,
                'waktu' => $time,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'keterangan' => null,
            ]);
        }

        $response = $this->actingAs($hrd->user)
            ->getJson(route('tracking.history', ['employee' => $employee, 'date' => '2026-11-05']))
            ->assertOk()
            ->assertJsonPath('date', '2026-11-05')
            ->assertJsonPath('total', 2)
            ->assertJsonPath('points.0.time', '08:10:00')
            ->assertJsonPath('points.0.latitude', -7.4243)
            ->assertJsonPath('points.0.longitude', 109.2302)
            ->assertJsonPath('points.1.time', '09:15:00')
            ->assertJsonPath('points.1.latitude', -7.4245)
            ->assertJsonPath('points.1.longitude', 109.2305)
            ->assertJsonPath('truncated', false);
        $this->assertArrayNotHasKey('isSimulated', $response->json('points.0'));

        $this->actingAs($hrd->user)
            ->getJson(route('tracking.history', $employee))
            ->assertOk()
            ->assertJsonPath('date', '2026-11-05')
            ->assertJsonPath('total', 2);

        $this->actingAs($hrd->user)
            ->getJson(route('tracking.history', ['employee' => $employee, 'date' => '2026-02-31']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');
    }

    public function test_manager_can_manage_multiple_destinations_and_history_reports_geofence_visits(): void
    {
        $hrd = $this->makeEmployee('hrd');
        $employee = $this->makeEmployee('karyawan');

        $first = $this->actingAs($hrd->user)
            ->postJson(route('tracking.assignment'), [
                'employee_id' => $employee->id_karyawan,
                'name' => 'Gudang Selatan',
                'description' => 'Pintu belakang',
                'icon' => 'warehouse',
                'latitude' => -7.4243,
                'longitude' => 109.2302,
            ])
            ->assertCreated()
            ->assertJsonPath('assignment.icon', 'warehouse')
            ->json('assignment');
        $second = $this->postJson(route('tracking.assignment'), [
            'employee_id' => $employee->id_karyawan,
            'name' => 'Kantor Cabang',
            'icon' => 'office',
            'latitude' => -7.4300,
            'longitude' => 109.2400,
        ])->assertCreated()->json('assignment');

        $this->putJson(route('tracking.assignment.update', $first['id']), [
            'name' => 'Gudang Utama',
            'description' => 'Pintu belakang',
            'icon' => 'store',
            'latitude' => -7.4243,
            'longitude' => 109.2302,
        ])->assertOk()
            ->assertJsonPath('assignment.name', 'Gudang Utama')
            ->assertJsonPath('assignment.icon', 'store');

        LocationTracking::create([
            'id_karyawan' => $employee->id_karyawan,
            'tanggal' => '2026-11-05',
            'waktu' => '08:30:00',
            'latitude' => -7.42431,
            'longitude' => 109.23021,
            'keterangan' => 'Akurasi GPS ±10 m',
        ]);

        $this->getJson(route('tracking.history', ['employee' => $employee, 'date' => '2026-11-05']))
            ->assertOk()
            ->assertJsonCount(2, 'assignments')
            ->assertJsonPath('assignments.0.name', 'Gudang Utama')
            ->assertJsonPath('assignments.0.icon', 'store')
            ->assertJsonPath('assignments.0.description', 'Pintu belakang')
            ->assertJsonPath('assignments.0.geofenceRadiusMeters', 100)
            ->assertJsonPath('assignments.0.visited', true)
            ->assertJsonPath('assignments.0.visitedAt', '2026-11-05T08:30:00+07:00')
            ->assertJsonPath('assignments.1.visited', false);

        $this->deleteJson(route('tracking.assignment.delete', $second['id']))
            ->assertOk()
            ->assertJsonPath('deleted', true);
        $this->assertDatabaseMissing('tbl_penugasan_lokasi_tujuan', ['id_tujuan' => $second['id']]);
        $this->assertDatabaseHas('tbl_penugasan_lokasi_tujuan', ['id_tujuan' => $first['id']]);
    }

    public function test_tracking_storage_and_routes_have_no_simulation_support(): void
    {
        $manager = $this->makeEmployee('hrd');

        $this->assertFalse(Schema::hasColumn('tbl_tracking_lokasi', 'is_simulated'));

        $this->actingAs($manager->user)
            ->postJson('/tracking-lokasi/simulation/1')
            ->assertNotFound();
        $this->deleteJson('/tracking-lokasi/simulation')
            ->assertNotFound();
    }

    public function test_open_source_geocoding_and_routing_apis_are_used(): void
    {
        $hrd = $this->makeEmployee('hrd');
        config([
            'services.location.geocoding_url' => 'https://geo.example.test',
            'services.location.routing_url' => 'https://routing.example.test',
        ]);
        Http::fake([
            'https://geo.example.test/search*' => Http::response([
                ['name' => 'Alun-alun', 'lat' => '-7.4', 'lon' => '109.2', 'display_name' => 'Alun-alun, Purwokerto'],
            ]),
            'https://geo.example.test/reverse*' => Http::response([
                'name' => 'Purwokerto', 'display_name' => 'Purwokerto, Indonesia',
            ]),
            'https://routing.example.test/route/v1/driving/*' => Http::response([
                'routes' => [[
                    'distance' => 1000,
                    'duration' => 300,
                    'geometry' => ['coordinates' => [[109.2, -7.4], [109.21, -7.41]]],
                ]],
            ]),
        ]);

        $this->actingAs($hrd->user)
            ->getJson(route('tracking.search', ['q' => 'Purwokerto']))
            ->assertOk()
            ->assertJsonPath('0.name', 'Alun-alun');
        $this->getJson(route('tracking.reverse', ['latitude' => -7.4, 'longitude' => 109.2]))
            ->assertOk()
            ->assertJsonPath('name', 'Purwokerto');
        $this->getJson(route('tracking.route', [
            'from_latitude' => -7.4,
            'from_longitude' => 109.2,
            'to_latitude' => -7.41,
            'to_longitude' => 109.21,
        ]))
            ->assertOk()
            ->assertJsonPath('routes.0.distance', 1000);

        Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), 'overview=full')
            && str_contains($request->url(), 'geometries=geojson')
            && ! str_contains($request->url(), 'steps='));
        Http::assertSentCount(3);
    }
}
