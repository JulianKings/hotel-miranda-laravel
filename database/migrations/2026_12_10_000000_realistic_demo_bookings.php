<?php

use App\Support\DemoBookings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * The seeded demo bookings had order dates from 30 years ago, check-outs before their check-ins, the same status for
 * all, and only the three test users as guests. This rewrites them as believable stays around today with demo guests.
 *
 * Only seeded bookings change: those of the three seeded test users that carry the seeder's notes (bookings made on the
 * site have no notes). The table is copied first, and down() puts every changed booking back from that copy.
 */
return new class extends Migration
{
    private const BACKUP = 'bookings_backup_2026_12_10';

    private const SEEDED_EMAILS = ['test@test.com', 'julian@example.com', 'woah@test.com'];

    public function up(): void
    {
        $seededClients = DB::table('clients')->whereIn('email', self::SEEDED_EMAILS)->pluck('id');
        $ids = DB::table('bookings')->whereIn('client_id', $seededClients)->where('notes', '<>', '')->orderBy('id')->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        Schema::dropIfExists(self::BACKUP);
        DB::statement('CREATE TABLE '.self::BACKUP.' AS SELECT * FROM bookings');

        DB::transaction(function () use ($ids) {
            $guests = [];
            foreach (DemoBookings::GUESTS as [$name, $email]) {
                $guests[] = DB::table('clients')->where('email', $email)->value('id') ?? DB::table('clients')->insertGetId([
                    'name' => $name,
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => Hash::make(Str::random(40)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $now = CarbonImmutable::now();
            foreach ($ids as $id) {
                DB::table('bookings')->where('id', $id)->update(DemoBookings::stay($now) + [
                    'client_id' => $guests[array_rand($guests)],
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::BACKUP)) {
            return;
        }

        DB::transaction(function () {
            foreach (DB::table(self::BACKUP)->get() as $row) {
                DB::table('bookings')->where('id', $row->id)->update([
                    'client_id' => $row->client_id,
                    'date' => $row->date,
                    'status' => $row->status,
                    'check_in' => $row->check_in,
                    'check_out' => $row->check_out,
                    'notes' => $row->notes,
                    'updated_at' => $row->updated_at,
                ]);
            }

            $guestEmails = array_column(DemoBookings::GUESTS, 1);
            DB::table('clients')
                ->whereIn('email', $guestEmails)
                ->whereNotIn('id', DB::table('bookings')->select('client_id'))
                ->delete();
        });

        Schema::drop(self::BACKUP);
    }
};
