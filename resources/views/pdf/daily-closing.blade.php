<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Conferência de Fechamento Diário — Seu Maresia</title>
    <style>
        @page {
            margin: 24px 28px;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #4A2C18;
            background-color: #FFFFFF;
            margin: 0;
            padding: 0;
        }
        .header-box {
            background-color: #FDF3E3;
            border: 2px solid #EEB562;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 16px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .logo-img {
            max-height: 62px;
            width: auto;
        }
        .report-title {
            font-size: 17px;
            font-weight: bold;
            color: #4A2C18;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }
        .report-meta {
            font-size: 10px;
            color: #6B4428;
            margin: 2px 0;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 18px -6px;
        }
        .kpi-card {
            background-color: #FDF3E3;
            border: 1px solid #F5B38D;
            border-radius: 6px;
            padding: 10px 12px;
            width: 25%;
            vertical-align: top;
        }
        .kpi-card-highlight {
            background-color: #4A2C18;
            border: 1px solid #4A2C18;
            color: #FDF3E3;
        }
        .kpi-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            opacity: 0.85;
            margin-bottom: 4px;
        }
        .kpi-value {
            font-size: 15px;
            font-weight: bold;
        }
        .kpi-value-ocre {
            color: #EEB562;
        }
        .section-heading {
            font-size: 13px;
            font-weight: bold;
            color: #4A2C18;
            border-bottom: 2px solid #EEB562;
            padding-bottom: 4px;
            margin: 14px 0 10px 0;
            text-transform: uppercase;
        }
        .table-group {
            border: 1px solid #E5CEAE;
            border-radius: 6px;
            margin-bottom: 14px;
            page-break-inside: avoid;
        }
        .table-group-header {
            background-color: #4A2C18;
            color: #FDF3E3;
            padding: 8px 12px;
            font-weight: bold;
            font-size: 12px;
        }
        .tab-block {
            padding: 10px 12px;
            border-top: 1px solid #F0DFC8;
        }
        .tab-header {
            background-color: #FDF3E3;
            border-left: 4px solid #EEB562;
            padding: 6px 10px;
            margin-bottom: 8px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .items-table th {
            text-align: left;
            background-color: #F9EAD2;
            color: #4A2C18;
            padding: 5px 8px;
            border-bottom: 1px solid #E5CEAE;
        }
        .items-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #F4E8D6;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .grand-total-box {
            margin-top: 18px;
            background-color: #FDF3E3;
            border: 2px solid #4A2C18;
            border-radius: 6px;
            padding: 12px 16px;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
            color: #8A654B;
            border-top: 1px solid #E5CEAE;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td style="width: 42%; vertical-align: middle;">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Seu Maresia" class="logo-img">
                    @else
                        <div style="font-size: 20px; font-weight: bold; color: #4A2C18;">SEU MARESIA</div>
                    @endif
                </td>
                <td style="width: 58%; text-align: right; vertical-align: middle;">
                    <div class="report-title">Resumo Diário de Conferência</div>
                    <div class="report-meta"><strong>Data de Referência:</strong> {{ $summary['reference_date_formatted'] }}</div>
                    <div class="report-meta"><strong>Período:</strong> {{ $summary['first_opened_at'] }} até {{ $summary['closed_at'] }}</div>
                    <div class="report-meta"><strong>Modalidade:</strong> {{ $summary['trigger_label'] }} ({{ $summary['operator_name'] }})</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-card kpi-card-highlight">
                <div class="kpi-label">Faturamento Total</div>
                <div class="kpi-value kpi-value-ocre">
                    R$ {{ number_format($summary['totals']['total_revenue'], 2, ',', '.') }}
                </div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Mesas Atendidas</div>
                <div class="kpi-value">{{ $summary['totals']['tables_served_count'] }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Comandas Fechadas</div>
                <div class="kpi-value">{{ $summary['totals']['tabs_closed_count'] }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Ticket Médio / Comanda</div>
                <div class="kpi-value">
                    R$ {{ number_format($summary['totals']['average_ticket'], 2, ',', '.') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="section-heading">Detalhamento por Mesa e Comanda</div>

    @foreach($summary['tables'] as $table)
        <div class="table-group">
            <div class="table-group-header">
                <table style="width: 100%; border-collapse: collapse; color: #FDF3E3;">
                    <tr>
                        <td>{{ $table['table_label'] }} ({{ count($table['tabs']) }} {{ count($table['tabs']) === 1 ? 'comanda' : 'comandas' }})</td>
                        <td class="text-right" style="color: #EEB562;">
                            Total da Mesa: R$ {{ number_format($table['table_total'], 2, ',', '.') }}
                        </td>
                    </tr>
                </table>
            </div>

            @foreach($table['tabs'] as $tab)
                <div class="tab-block">
                    <div class="tab-header">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td>
                                    <strong>Comanda: {{ $tab['identifier'] }}</strong>
                                    <span style="font-size: 9px; color: #6B4428; margin-left: 6px;">
                                        ({{ $tab['opened_at'] }} — {{ $tab['closed_at'] }})
                                    </span>
                                </td>
                                <td class="text-right">
                                    <strong>R$ {{ number_format($tab['total_amount'], 2, ',', '.') }}</strong>
                                    @if($tab['split_count'] > 1)
                                        <span style="font-size: 9px; color: #6B4428;">
                                            ({{ $tab['split_count'] }}x de R$ {{ number_format($tab['per_person'], 2, ',', '.') }})
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>

                    @if(count($tab['items']) > 0)
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th style="width: 10%;" class="text-center">Qtd</th>
                                    <th style="width: 52%;">Item / Observação</th>
                                    <th style="width: 19%;" class="text-right">Unitário</th>
                                    <th style="width: 19%;" class="text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tab['items'] as $item)
                                    <tr>
                                        <td class="text-center">{{ $item['quantity'] }}x</td>
                                        <td>
                                            {{ $item['item_name'] }}
                                            @if(!empty($item['notes']))
                                                <span style="color: #8A654B; font-style: italic;"> — ({{ $item['notes'] }})</span>
                                            @endif
                                        </td>
                                        <td class="text-right">R$ {{ number_format($item['unit_price'], 2, ',', '.') }}</td>
                                        <td class="text-right"><strong>R$ {{ number_format($item['subtotal'], 2, ',', '.') }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div style="font-size: 10px; color: #8A654B; font-style: italic;">Comanda encerrada sem itens consumidos.</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach

    <div class="grand-total-box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="font-size: 12px;">
                    <strong>CONFERÊNCIA FINAL DO EXPEDIENTE</strong><br>
                    <span style="font-size: 10px; color: #6B4428;">
                        {{ $summary['totals']['orders_count'] }} pedidos lançados • {{ $summary['totals']['items_quantity_sum'] }} itens servidos
                    </span>
                </td>
                <td class="text-right" style="font-size: 18px; font-weight: bold; color: #4A2C18;">
                    TOTAL: R$ {{ number_format($summary['totals']['total_revenue'], 2, ',', '.') }}
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Seu Maresia • Documento gerado automaticamente em {{ $summary['closed_at'] }} antes da limpeza diária do histórico operacional.
    </div>
</body>
</html>
