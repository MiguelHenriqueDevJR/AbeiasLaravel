<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RelatorioController extends Controller
{
    public function index(Request $request)
    {
        $periodo = $request->query('periodo', 'hoje');

       
        $agora = Carbon::now();
        $hoje = Carbon::today();

       
        if ($periodo == 'semana') {
            $dataInicio = Carbon::today()->subDays(6);
        } elseif ($periodo == 'mes') {
            $dataInicio = Carbon::today()->subDays(29);
        } elseif ($periodo == 'ano') {
            $dataInicio = Carbon::today()->subDays(364);
        } else {
            $dataInicio = Carbon::today();
        }

     
        $pedidosPeriodo = Pedido::whereBetween('data_hora_pedido', [$dataInicio, $agora])->count();

        $faturamentoPeriodo = Pedido::whereBetween('data_hora_pedido', [$dataInicio, $agora])->sum('valor_total');

        $produtosAtivos = Produto::where('ativo', 1)->count();


        $nomesDias = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
        $nomesMeses = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

        $pedidosPorPeriodo = [];

        if ($periodo == 'hoje' || $periodo == 'semana') {
           
            $dataAtual = $dataInicio->copy();

            while ($dataAtual <= $hoje) {
                $total = Pedido::whereDate('data_hora_pedido', $dataAtual)->count();

                $pedidosPorPeriodo[] = [
                    'label' => $nomesDias[$dataAtual->dayOfWeek], // dayOfWeek = número do dia (0 a 6)
                    'total' => $total,
                ];

                $dataAtual->addDay();
            }
        } elseif ($periodo == 'mes') {
            $inicioSemana = $dataInicio->copy();
            $numeroSemana = 1;

            while ($inicioSemana <= $hoje) {
                $fimSemana = $inicioSemana->copy()->addDays(6);

                if ($fimSemana > $hoje) {
                    $fimSemana = $hoje->copy();
                }

                $fimSemana->endOfDay();

                $total = Pedido::whereBetween('data_hora_pedido', [$inicioSemana, $fimSemana])->count();

                $pedidosPorPeriodo[] = [
                    'label' => 'Sem ' . $numeroSemana,
                    'total' => $total,
                ];

                // Pula para a próxima semana
                $inicioSemana->addDays(7);
                $numeroSemana++;
            }
        } else {
            // Ano: uma coluna por mês, dos últimos 12 meses.
            // O for começa em 11 e vai até 0, então o gráfico fica
            // do mês mais antigo para o mês atual.
            for ($i = 11; $i >= 0; $i--) {
                // startOfMonth() vai para o dia 1 do mês atual, e só depois volta $i meses.
                // Isso evita um erro do Carbon: voltar 1 mês a partir do dia 31
                // pode cair num mês que não tem dia 31 e "estourar" para o mês seguinte.
                $mesReferencia = Carbon::now()->startOfMonth()->subMonths($i);

                // Filtra pelo ano e pelo mês
                $total = Pedido::whereYear('data_hora_pedido', $mesReferencia->year)
                    ->whereMonth('data_hora_pedido', $mesReferencia->month)
                    ->count();

                $pedidosPorPeriodo[] = [
                    // month vai de 1 a 12, mas o vetor começa em 0, por isso o - 1
                    'label' => $nomesMeses[$mesReferencia->month - 1],
                    'total' => $total,
                ];
            }
        }

       
        $maxPedidosPeriodo = 1;
        foreach ($pedidosPorPeriodo as $item) {
            if ($item['total'] > $maxPedidosPeriodo) {
                $maxPedidosPeriodo = $item['total'];
            }
        }

      
        $produtosMaisVendidos = DB::table('produto_pedido')
            ->join('produtos', 'produtos.idProduto', '=', 'produto_pedido.produto_idProduto')
            ->join('pedidos', 'pedidos.idPedido', '=', 'produto_pedido.pedido_idPedido')
            ->whereBetween('pedidos.data_hora_pedido', [$dataInicio, $agora])
            ->select('produtos.nome_produto', DB::raw('SUM(produto_pedido.quantidade) as total_vendido'))
            ->groupBy('produtos.nome_produto')
            ->orderByDesc('total_vendido')
            ->limit(3)
            ->get();

        
        $maxVendido = 1;
        foreach ($produtosMaisVendidos as $produto) {
            if ($produto->total_vendido > $maxVendido) {
                $maxVendido = $produto->total_vendido;
            }
        }


      
        $clientesTop = Pedido::select('user_id', DB::raw('COUNT(*) as total_pedidos'), DB::raw('SUM(valor_total) as total_gasto'))
            ->whereBetween('data_hora_pedido', [$dataInicio, $agora])
            ->groupBy('user_id')
            ->orderByDesc('total_pedidos') 
            ->limit(5)
            ->with('user')
            ->get();

        
        return view('paginas.admin.relatorioVendas', compact(
            'periodo',
            'pedidosPeriodo',
            'faturamentoPeriodo',
            'produtosAtivos',
            'pedidosPorPeriodo',
            'maxPedidosPeriodo',
            'produtosMaisVendidos',
            'maxVendido',
            'clientesTop'
        ));
    }
}