<?php

namespace Tests\Commands;

use Tests\Support\OldTables;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use OldTables;

    public function test_it_prints_the_number_of_records_in_each_old_table(): void
    {
        $this->oldRows('materias', ['id' => 1, 'nome' => 'Matemática'], ['id' => 2, 'nome' => 'Física']);

        $this->artisan('legacy:import')
            ->expectsTable(['Old table', 'Records'], [
                ['agendamentos', 0],
                ['aulas', 0],
                ['banimentos', 0],
                ['conteudos', 0],
                ['link_afiliado', 0],
                ['materias', 2],
                ['solicitacoes_materias', 0],
                ['tutor_conteudos', 0],
                ['tutor_disponibilidade', 0],
                ['tutor_materias', 0],
                ['usuario', 0],
            ])
            ->assertSuccessful();
    }
}
