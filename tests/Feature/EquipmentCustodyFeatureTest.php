<?php

namespace Tests\Feature;

use App\Mail\EquipmentCustodyAssignedMail;
use App\Models\EquipmentCustody;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipmentCustodyFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_systems_user_can_access_equipment_screen_and_register_custody(): void
    {
        Storage::fake('local');
        Mail::fake();

        $systemsUser = User::create([
            'name' => 'Sistemas',
            'username' => 'sistemas-equipos',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'sistemas',
            'active' => true,
        ]);

        $this->actingAs($systemsUser)
            ->get(route('equipment-custodies.index'))
            ->assertOk()
            // El trabajador se busca escribiendo, y vaciar el cuadro regresa a la captura manual.
            ->assertSee('class="searchable-select" data-clearable', false)
            ->assertSee('select.dataset.clearable', false);

        $response = $this->actingAs($systemsUser)
            ->post(route('equipment-custodies.store'), [
                'equipment_type' => 'laptop',
                'brand' => 'Dell',
                'model' => 'Latitude 5530',
                'serial_number' => 'SN-123',
                'accessories' => 'Cargador y mochila',
                'assigned_at' => '2026-04-09',
                'responsible' => 'Juan Perez',
                'notification_email' => 'juan@example.com',
                'physical_record' => UploadedFile::fake()->create('resguardo.pdf', 200, 'application/pdf'),
            ]);

        $response->assertRedirect(route('equipment-custodies.index'));

        $this->assertDatabaseHas('equipment_custodies', [
            'equipment_type' => 'laptop',
            'brand' => 'Dell',
            'model' => 'Latitude 5530',
            'serial_number' => 'SN-123',
            'responsible' => 'Juan Perez',
            'registered_by_user_id' => $systemsUser->id,
            'registered_by_username' => 'sistemas-equipos',
            'notification_email' => 'juan@example.com',
        ]);

        $record = EquipmentCustody::query()->firstOrFail();
        $this->assertNotNull($record->physical_record_path);
        Storage::disk('local')->assertExists($record->physical_record_path);
        Mail::assertSent(EquipmentCustodyAssignedMail::class, function (EquipmentCustodyAssignedMail $mail) use ($record): bool {
            return $mail->hasTo('juan@example.com')
                && $mail->equipmentCustody->is($record);
        });

        $this->actingAs($systemsUser)
            ->get(route('equipment-custodies.physical-record', $record))
            ->assertOk();
    }

    public function test_non_systems_user_cannot_access_equipment_screen_even_with_configuration_permission(): void
    {
        $nonSystemsUser = User::create([
            'name' => 'Config Compras',
            'username' => 'config-compras',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'compras',
            'module_permissions' => ['configuracion'],
            'active' => true,
        ]);

        $this->actingAs($nonSystemsUser)
            ->get(route('equipment-custodies.index'))
            ->assertForbidden();
    }

    public function test_systems_user_does_not_send_mail_if_notification_email_is_empty(): void
    {
        Mail::fake();

        $systemsUser = User::create([
            'name' => 'Sistemas',
            'username' => 'sistemas-sin-correo',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'sistemas',
            'active' => true,
        ]);

        $response = $this->actingAs($systemsUser)
            ->post(route('equipment-custodies.store'), [
                'equipment_type' => 'laptop',
                'brand' => 'Lenovo',
                'model' => 'ThinkPad',
                'serial_number' => 'SN-EMPTY-001',
                'accessories' => 'Cargador',
                'assigned_at' => '2026-04-10',
                'responsible' => 'Ana Gomez',
                'notification_email' => '',
            ]);

        $response->assertRedirect(route('equipment-custodies.index'));
        Mail::assertNothingSent();
    }

    public function test_systems_user_can_cancel_custody_and_system_tracks_user_and_date(): void
    {
        $systemsUser = User::create([
            'name' => 'Sistemas',
            'username' => 'sistemas-cancel',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'sistemas',
            'active' => true,
        ]);

        $record = EquipmentCustody::create([
            'equipment_type' => 'laptop',
            'brand' => 'HP',
            'model' => 'ProBook',
            'serial_number' => 'SER-01',
            'accessories' => 'Cargador',
            'assigned_at' => '2026-04-09',
            'responsible' => 'Maria Lopez',
            'registered_by_user_id' => $systemsUser->id,
            'registered_by_username' => $systemsUser->username,
        ]);

        $response = $this->actingAs($systemsUser)
            ->patch(route('equipment-custodies.cancel', $record));

        $response->assertRedirect(route('equipment-custodies.index'));

        $record->refresh();
        $this->assertNotNull($record->cancelled_at);
        $this->assertSame($systemsUser->id, $record->cancelled_by_user_id);
    }

    public function test_systems_user_can_export_excel_per_equipment_type(): void
    {
        $systemsUser = User::create([
            'name' => 'Sistemas',
            'username' => 'sistemas-export',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'sistemas',
            'active' => true,
        ]);

        EquipmentCustody::create([
            'equipment_type' => 'celular',
            'brand' => 'Samsung',
            'model' => 'A55',
            'serial_number' => 'CEL-01',
            'assigned_at' => '2026-04-09',
            'responsible' => 'Luis Garcia',
            'registered_by_user_id' => $systemsUser->id,
            'registered_by_username' => $systemsUser->username,
        ]);

        $response = $this->actingAs($systemsUser)
            ->get(route('equipment-custodies.export.excel', ['type' => 'celular']));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->assertStringContainsString('Resguardos de Celulares', $response->streamedContent());
    }

    public function test_responsible_signs_custody_from_emailed_link(): void
    {
        Storage::fake('local');
        Mail::fake();
        $png = 'data:image/png;base64,'.base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
        $systemsUser = User::create(['name' => 'Sistemas', 'username' => 'sistemas-firma', 'password' => 'secret', 'role' => 'admin', 'department' => 'sistemas', 'active' => true]);

        $this->actingAs($systemsUser)->post(route('equipment-custodies.store'), [
            'equipment_type' => 'laptop', 'brand' => 'HP', 'model' => 'ProBook', 'serial_number' => 'SN-FIRMA',
            'assigned_at' => '2026-12-11', 'responsible' => 'Luis Rios', 'position' => 'Residente', 'physical_condition' => 'Nuevo',
            'notification_email' => 'luis@example.com', 'systems_signature' => $png,
        ])->assertRedirect(route('equipment-custodies.index'));

        $record = EquipmentCustody::query()->firstOrFail();
        $this->assertNotNull($record->sign_token);
        Storage::disk('local')->assertExists($record->systems_signature_path);
        Mail::assertSent(EquipmentCustodyAssignedMail::class, fn ($mail) => str_contains($mail->render(), route('equipment-custodies.sign', $record->sign_token)));
        auth()->logout();

        $this->get(route('equipment-custodies.sign', $record->sign_token))->assertOk()->assertSee('Firmar resguardo')->assertSee('Residente');
        $this->post(route('equipment-custodies.sign.store', $record->sign_token), ['signature' => 'data:image/png;base64,bm9wbmc=', 'accept' => '1'])
            ->assertSessionHasErrors('signature');
        $this->post(route('equipment-custodies.sign.store', $record->sign_token), ['signature' => $png, 'accept' => '1'])
            ->assertRedirect(route('equipment-custodies.sign', $record->sign_token));

        $record->refresh();
        $this->assertNotNull($record->signed_at);
        Storage::disk('local')->assertExists($record->signature_path);
        Storage::disk('local')->assertExists($record->signed_document_path);
        $this->assertStringContainsString('Firmado electrónicamente', Storage::disk('local')->get($record->signed_document_path));
        Mail::assertSent(\App\Mail\EquipmentCustodySignedMail::class, fn ($mail) => $mail->hasTo(config('mail.from.address')) && $mail->equipmentCustody->is($record));
        $record->update(['responsible' => 'Nombre Cambiado']);
        $this->actingAs($systemsUser)->get(route('equipment-custodies.document', $record))->assertOk()->assertSee('Luis Rios');
        auth()->logout();
        $this->get(route('equipment-custodies.sign', $record->sign_token))->assertOk()->assertDontSee('Firmar resguardo')->assertSee('Firmado electrónicamente');
        $this->get(route('equipment-custodies.sign', 'token-falso'))->assertNotFound();

        $record->update(['cancelled_at' => now()]);
        $this->get(route('equipment-custodies.sign', $record->sign_token))->assertNotFound();
    }

    public function test_custody_can_be_resent_for_signature_or_uploaded_scanned(): void
    {
        Storage::fake('local');
        Mail::fake();
        $user = User::create(['name' => 'Sistemas', 'username' => 'sistemas-reenvio', 'password' => 'secret', 'role' => 'admin', 'department' => 'sistemas', 'active' => true]);
        $record = EquipmentCustody::create(['equipment_type' => 'laptop', 'brand' => 'HP', 'model' => 'ProBook', 'serial_number' => 'SN-R', 'assigned_at' => '2026-12-30', 'responsible' => 'Ana Rios', 'registered_by_username' => 'x']);
        $index = route('equipment-custodies.index');
        $send = fn (string $email) => $this->actingAs($user)->post(route('equipment-custodies.resend', $record), ['notification_email' => $email]);
        $scan = fn (string $name, string $mime) => $this->actingAs($user)->post(route('equipment-custodies.physical-record.store', $record), ['physical_record' => UploadedFile::fake()->create($name, 200, $mime)]);

        // Registrado sin correo ni enlace: se envía por primera vez.
        $this->actingAs($user)->get($index)->assertOk()->assertSee('title="Enviar a firma por correo"', false)->assertSee('title="Subir resguardo escaneado"', false);
        $send('no-es-correo')->assertSessionHasErrors('notification_email');
        $send('ana@example.com')->assertRedirect($index)->assertSessionHasNoErrors();
        $token = $record->refresh()->sign_token;
        $this->assertNotNull($token);

        // Al mismo correo conserva el enlace; a otro correo lo cambia y el anterior deja de abrir.
        $send('ana@example.com')->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertSame($token, $record->refresh()->sign_token);
        $send('ana.rios@example.com')->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertNotSame($token, $record->refresh()->sign_token);
        $this->get(route('equipment-custodies.sign', $token))->assertNotFound();
        $this->get(route('equipment-custodies.sign', $record->sign_token))->assertOk();
        Mail::assertSent(EquipmentCustodyAssignedMail::class, 3);

        $scan('resguardo.txt', 'text/plain')->assertSessionHasErrors('physical_record');
        $scan('resguardo.pdf', 'application/pdf')->assertRedirect($index)->assertSessionHasNoErrors();
        $first = $record->refresh()->physical_record_path;
        Storage::disk('local')->assertExists($first);
        $this->assertSame('Escaneado', $record->signatureLabel());
        $scan('resguardo2.pdf', 'application/pdf')->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertNotSame($first, $record->refresh()->physical_record_path);
        Storage::disk('local')->assertExists($first);

        // Firmado en línea o cancelado: ya no se reenvía ni se reemplaza.
        foreach ([['signed_at' => now()], ['signed_at' => null, 'cancelled_at' => now()]] as $closed) {
            $record->update($closed);
            $path = $record->physical_record_path;
            $send('otro@example.com')->assertSessionHasErrors('notification_email');
            $scan('tarde.pdf', 'application/pdf')->assertSessionHasErrors('physical_record');
            $this->assertSame([$path, 'ana.rios@example.com'], [$record->refresh()->physical_record_path, $record->notification_email]);
            $this->actingAs($user)->get($index)->assertOk()->assertDontSee('data-custody-open="resend', false);
        }
        Mail::assertSent(EquipmentCustodyAssignedMail::class, 3);

        $other = User::create(['name' => 'Compras', 'username' => 'compras-reenvio', 'password' => 'secret', 'role' => 'admin', 'department' => 'compras', 'module_permissions' => ['configuracion'], 'active' => true]);
        $this->actingAs($other)->post(route('equipment-custodies.resend', $record), ['notification_email' => 'a@example.com'])->assertForbidden();
        $this->actingAs($other)->post(route('equipment-custodies.physical-record.store', $record))->assertForbidden();
    }

    public function test_graph_mailer_sends_mime_from_sender_mailbox(): void
    {
        config(['services.microsoft_graph' => ['tenant_id' => 't', 'client_id' => 'c', 'client_secret' => 's'], 'mail.from.address' => 'sistemas@clfmarca.com']);
        \Illuminate\Support\Facades\Http::fake([
            'login.microsoftonline.com/*' => \Illuminate\Support\Facades\Http::response(['access_token' => 'tok']),
            'graph.microsoft.com/*' => \Illuminate\Support\Facades\Http::response(null, 202),
        ]);

        Mail::mailer('graph')->raw('Hola', fn ($m) => $m->to('luis@example.com')->subject('Prueba'));

        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request->url() === 'https://graph.microsoft.com/v1.0/users/sistemas%40clfmarca.com/sendMail'
            && str_contains(base64_decode($request->body()), 'luis@example.com'));
    }
}
