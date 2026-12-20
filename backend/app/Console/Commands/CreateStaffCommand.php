<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateStaffCommand extends Command
{
    protected $signature = 'catalog-iq:create-staff';

    protected $description = 'Create an authorized Catalog IQ staff account.';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nama staf'));
        $email = mb_strtolower(trim((string) $this->ask('Email staf')));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email],
            ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:254']],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error('Email tersebut sudah digunakan. Akun yang ada tidak diubah.');

            return self::FAILURE;
        }

        do {
            $password = (string) $this->secret('Password (minimal 12 karakter, huruf besar/kecil, angka, simbol)');
            $confirmation = (string) $this->secret('Konfirmasi password');

            if ($password !== $confirmation) {
                $this->error('Konfirmasi password tidak cocok.');

                continue;
            }

            $passwordValidator = Validator::make(['password' => $password], [
                'password' => [Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            ]);

            if ($passwordValidator->fails()) {
                $this->error($passwordValidator->errors()->first());
            }
        } while ($password !== $confirmation || $passwordValidator->fails());

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'staff',
        ]);

        $this->info('Akun staf berhasil dibuat. Password tidak ditampilkan.');

        return self::SUCCESS;
    }
}
