<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('legacy:import')]
#[Description('Copy the data of the old site into the new tables')]
class ImportOldSite extends Command
{
    private const array OLD_TABLES = [
        'agendamentos', 'aulas', 'banimentos', 'conteudos', 'link_afiliado', 'materias',
        'solicitacoes_materias', 'tutor_conteudos', 'tutor_disponibilidade', 'tutor_materias', 'usuario',
    ];

    public function handle(): void
    {
        $this->table(['Old table', 'Records'], array_map(
            fn (string $table) => [$table, DB::connection('legacy')->table($table)->count()],
            self::OLD_TABLES,
        ));
    }
}
