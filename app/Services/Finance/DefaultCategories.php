<?php

namespace App\Services\Finance;

use App\Repositories\Finance\DefaultCategoriesRepository;

class DefaultCategories
{
    public function __construct(private readonly DefaultCategoriesRepository $repository) {}

    /** Labels from docs/categorias.pdf; labels never determine accounting type. */
    public const NAMES = [
        'Acerto de Saldo',
        'Cartão de Crédito',
        'Transferência',
        'Receita',
        'Receita / Aluguel',
        'Receita / Salário',
        'Receita / Pensão',
        'Receita / Hora Extra',
        'Receita / 13º Salário',
        'Receita / Férias',
        'Receita / Rendimento',
        'Receita / Outro',
        'Alimentação',
        'Alimentação / Restaurante',
        'Alimentação / Supermercado',
        'Alimentação / Feira',
        'Alimentação / Padaria',
        'Moradia',
        'Moradia / Aluguel',
        'Moradia / Condomínio',
        'Moradia / Limpeza',
        'Moradia / Energia',
        'Moradia / Água',
        'Moradia / Gás',
        'Moradia / Telefone',
        'Moradia / Internet',
        'Moradia / Manutenção',
        'Moradia / Imposto',
        'Saúde',
        'Saúde / Plano de Saúde',
        'Saúde / Medicamento',
        'Saúde / Médico',
        'Saúde / Dentista',
        'Saúde / Hospital',
        'Cuidado Pessoal',
        'Cuidado Pessoal / Academia',
        'Cuidado Pessoal / Clube',
        'Cuidado Pessoal / Esteticista',
        'Cuidado Pessoal / Cabeleireiro',
        'Cuidado Pessoal / Manicure',
        'Lazer',
        'Lazer / Viagem',
        'Lazer / Cinema',
        'Lazer / Teatro',
        'Lazer / Pizzaria',
        'Lazer / Bar',
        'Vestuário',
        'Vestuário / Roupa',
        'Vestuário / Calçado',
        'Vestuário / Acessório',
        'Educação',
        'Educação / Curso',
        'Educação / Faculdade',
        'Educação / Escola',
        'Educação / Material',
        'Educação / Uniforme',
        'Transporte',
        'Transporte / Metrô',
        'Transporte / Ônibus',
        'Transporte / Táxi/Motorista',
        'Transporte / Veículo',
        'Transporte / Veículo / Combustível',
        'Transporte / Veículo / Estacionamento',
        'Transporte / Veículo / Seguro',
        'Transporte / Veículo / Limpeza',
        'Transporte / Veículo / Manutenção',
        'Transporte / Veículo / Imposto',
        'Animal de Estimação',
        'Animal de Estimação / Alimentação',
        'Animal de Estimação / Pet Shop',
        'Animal de Estimação / Veterinário',
        'Investimento',
        'Investimento / Ação',
        'Investimento / Renda Fixa',
        'Investimento / Fundo Imobiliário',
        'Investimento / Previdência Privada',
        'Investimento / Outro',
        'Outro',
        'Outro / Presente',
    ];

    public function ensure(int $workspaceId): void
    {
        foreach (self::NAMES as $name) {
            $this->repository->upsertCategory($workspaceId, $name);
        }
    }
}
