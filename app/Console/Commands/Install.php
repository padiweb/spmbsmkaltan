<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Models\User;
use App\Support\DefaultData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('spmb:install {--username=admin} {--name=Administrator} {--password= : Kosongkan untuk dibuatkan acak}')]
#[Description('Setup awal: akun administrator, data master bawaan, dan tahun ajaran pertama')]
class Install extends Command
{
    public function handle(): int
    {
        DefaultData::seedMasterData();

        if (! AcademicYear::exists()) {
            $y = DefaultData::createYear(DefaultData::intakeYear());
            $this->info("Tahun ajaran {$y->name} dibuat lengkap dengan 4 gelombang (silakan sesuaikan di panel admin).");
        }

        if (User::where('role', 'admin')->exists()) {
            $this->warn('Administrator sudah ada — tidak membuat akun baru.');

            return self::SUCCESS;
        }

        $password = $this->option('password') ?: Str::password(14, symbols: false);
        User::create([
            'name' => $this->option('name'),
            'username' => $this->option('username'),
            'password' => $password,
            'role' => 'admin',
        ]);

        $this->newLine();
        $this->info('Administrator dibuat. CATAT, password hanya ditampilkan sekali:');
        $this->line('  Username : '.$this->option('username'));
        $this->line('  Password : '.$password);
        $this->line('  Login di : '.url('/admin/login'));

        return self::SUCCESS;
    }
}
