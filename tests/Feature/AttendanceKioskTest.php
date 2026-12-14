<?php

namespace Tests\Feature;

use App\Models\AttendanceDevice;
use App\Models\AttendancePunch;
use App\Models\Personnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceKioskTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $actions): User
    {
        return User::create(['name' => 'Rh', 'username' => 'rh'.count($actions), 'password' => 'secret', 'role' => 'user',
            'department' => 'recursos humanos', 'active' => true, 'must_change_password' => false, 'module_actions' => ['rrhh' => $actions]]);
    }

    private function activatedDevice(): array
    {
        $device = AttendanceDevice::create(['name' => 'Tableta mina']);
        $secret = $device->activate();

        return [$device, $secret];
    }

    public function test_device_is_registered_and_activated_by_one_time_link(): void
    {
        $this->actingAs($this->user(['ver']))->post(route('attendance.devices.store'), ['name' => 'Tableta'])->assertForbidden();

        $response = $this->actingAs($this->user(['ver', 'personal']))->post(route('attendance.devices.store'), ['name' => 'Tableta mina']);
        $link = session('activation_link');
        $response->assertRedirect(route('attendance.devices'));
        $this->assertNotNull($link);
        $device = AttendanceDevice::firstOrFail();
        $this->assertNull($device->device_hash);
        $this->assertStringNotContainsString($device->activation_hash, $link, 'En la base solo queda el hash del enlace.');

        // Abrir el enlace (o su vista previa) no lo gasta; el botón sí.
        $this->get($link)->assertOk()->assertSee('Activar este dispositivo');
        $this->get($link)->assertOk()->assertSee('Activar este dispositivo');
        $activation = $this->post($link)->assertRedirect(route('attendance.kiosk'));
        $activation->assertCookie(AttendanceDevice::COOKIE);
        $this->assertNotNull($device->fresh()->device_hash);
        $this->get($link)->assertOk()->assertSee('ya se usó o venció');
        $this->post($link)->assertOk()->assertSee('ya se usó o venció');

        $secret = $activation->getCookie(AttendanceDevice::COOKIE)->getValue();
        $this->withCookie(AttendanceDevice::COOKIE, $secret)->get(route('attendance.kiosk'))->assertOk()->assertSee('Tableta mina');

        // Un enlace vencido no sirve.
        $old = AttendanceDevice::create(['name' => 'Vieja']);
        $token = $old->newActivationToken();
        $this->travel(AttendanceDevice::ACTIVATION_HOURS + 1)->hours();
        $this->post(route('attendance.kiosk.activate.store', $token))->assertSee('ya se usó o venció');
        $this->assertNull($old->fresh()->device_hash);
    }

    public function test_only_activated_devices_can_punch_active_employees(): void
    {
        Carbon::setTestNow('2027-01-04 07:55:12');
        $active = Personnel::create(['employee_number' => '57', 'first_name' => 'Ana', 'last_name' => 'Pérez', 'active' => true]);
        Personnel::create(['employee_number' => '58', 'first_name' => 'Baja', 'last_name' => 'X', 'active' => false]);
        [$device, $secret] = $this->activatedDevice();

        $this->get(route('attendance.kiosk'))->assertForbidden();
        $this->postJson(route('attendance.kiosk.punch'), ['numero' => '57'])->assertForbidden();
        $this->withCredentials()->withCookie(AttendanceDevice::COOKIE, 'otra-clave')->postJson(route('attendance.kiosk.punch'), ['numero' => '57'])->assertForbidden();
        $this->assertSame(0, AttendancePunch::count());

        $kiosk = fn (array $body) => $this->withCredentials()->withCookie(AttendanceDevice::COOKIE, $secret)->postJson(route('attendance.kiosk.punch'), $body);

        $kiosk(['numero' => ' 57 '])->assertOk()->assertJson(['ok' => true, 'nombre' => $active->full_name, 'hora' => '07:55:12']);
        $kiosk(['numero' => '58'])->assertStatus(422)->assertJson(['mensaje' => 'NO VERIFICADO']);
        $kiosk(['numero' => '999'])->assertStatus(422);

        // Checada guardada sin conexión: se respeta su hora, dentro del rango permitido.
        $kiosk(['numero' => '57', 'en' => Carbon::parse('2027-01-03 18:02:00')->getTimestampMs()])->assertOk();
        $kiosk(['numero' => '57', 'en' => Carbon::parse('2027-01-03 18:02:00')->getTimestampMs()])->assertOk(); // reenvío: no duplica
        $kiosk(['numero' => '57', 'en' => Carbon::parse('2026-12-01 08:00:00')->getTimestampMs()])->assertStatus(422);
        $kiosk(['numero' => '57', 'en' => Carbon::parse('2027-01-04 09:00:00')->getTimestampMs()])->assertStatus(422);

        $punches = AttendancePunch::orderBy('punched_at')->get();
        $this->assertSame(['2027-01-03 18:02:00', '2027-01-04 07:55:12'], $punches->map(fn ($p) => $p->punched_at->format('Y-m-d H:i:s'))->all());
        $this->assertTrue($punches->every(fn ($p) => $p->personnel_id === $active->id && $p->attendance_device_id === $device->id && $p->source === 'dispositivo'));

        // Revocado, su cookie ya no sirve.
        $this->actingAs($this->user(['ver', 'personal']))->patch(route('attendance.devices.revoke', $device))->assertRedirect();
        $this->app['auth']->forgetGuards();
        $kiosk(['numero' => '57'])->assertForbidden();
        $this->assertSame('Revocado', $device->fresh()->status_label);
    }

    public function test_camera_photo_is_stored_with_the_punch_and_shown_in_attendance(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2027-01-04 07:55:12');
        $person = Personnel::create(['employee_number' => '57', 'first_name' => 'Ana', 'last_name' => 'Pérez', 'active' => true]);
        [, $secret] = $this->activatedDevice();
        $jpeg = 'data:image/jpeg;base64,'.base64_encode(UploadedFile::fake()->image('cara.jpg', 480, 360)->getContent());
        $kiosk = fn (array $body) => $this->withCredentials()->withCookie(AttendanceDevice::COOKIE, $secret)->postJson(route('attendance.kiosk.punch'), $body);

        $kiosk(['numero' => '57', 'foto' => $jpeg])->assertOk();
        $punch = AttendancePunch::sole();
        $this->assertStringStartsWith('attendance/photos/2027-01/57-', $punch->photo_path);
        Storage::disk('local')->assertExists($punch->photo_path);

        // Algo que no es JPEG no se guarda; la checada sí.
        $kiosk(['numero' => '57', 'en' => Carbon::parse('2027-01-03 18:00:00')->getTimestampMs(), 'foto' => 'data:image/jpeg;base64,'.base64_encode('<?php echo 1;')])->assertOk();
        $this->assertNull(AttendancePunch::where('punched_at', '2027-01-03 18:00:00')->value('photo_path'));
        // Reenviar la misma checada no cambia su foto.
        $kiosk(['numero' => '57', 'en' => Carbon::parse('2027-01-04 07:55:12')->getTimestampMs(), 'foto' => $jpeg])->assertOk();
        $this->assertCount(1, Storage::disk('local')->allFiles('attendance/photos'));
        // Otra checada con foto a los pocos minutos: no es entrada ni salida, pero su foto también debe verse.
        $kiosk(['numero' => '57', 'en' => Carbon::parse('2027-01-04 07:30:00')->getTimestampMs(), 'foto' => $jpeg])->assertOk();
        $early = AttendancePunch::where('punched_at', '2027-01-04 07:30:00')->sole();
        $this->assertNotNull($early->photo_path);

        $this->get(route('attendance.punch-photo', $punch))->assertRedirect();
        $this->actingAs(User::create(['name' => 'Otro', 'username' => 'otro', 'password' => 'secret', 'role' => 'user', 'department' => 'almacen',
            'active' => true, 'must_change_password' => false]))->get(route('attendance.punch-photo', $punch))->assertForbidden();
        $rh = $this->user(['ver']);
        $this->actingAs($rh)->get(route('attendance.punch-photo', $punch))->assertOk();
        $this->actingAs($rh)->get(route('attendance.daily', ['fecha' => '2027-01-04']))->assertOk()
            ->assertSee(route('attendance.punch-photo', $punch), false)
            ->assertSee(route('attendance.punch-photo', $early), false);
        $this->actingAs($rh)->get(route('attendance.devices'))->assertOk()->assertSeeInOrder(['Tableta mina', '>2</td>', '>2</td>'], false);
    }
}
