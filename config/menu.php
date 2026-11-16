<?php

return [
    ['label' => 'Inicio',            'icon' => 'bi-house',            'route' => 'dashboard',        'roles' => null],
    ['label' => 'Empleados',         'icon' => 'bi-person-badge',     'route' => 'empleados.index',  'roles' => ['administrador']],
    ['label' => 'Pacientes',         'icon' => 'bi-people',           'route' => 'pacientes.index',  'roles' => ['admision']],
    ['label' => 'Agendas',           'icon' => 'bi-calendar-week',    'route' => 'agendas.index',    'roles' => ['admision']],
    ['label' => 'Fichas',            'icon' => 'bi-ticket-detailed',  'route' => 'fichas.index',     'roles' => ['admision']],
    ['label' => 'Triaje',            'icon' => 'bi-heart-pulse',      'route' => 'triaje.index',     'roles' => ['enfermero', 'medico']],
    ['label' => 'Consulta médica',   'icon' => 'bi-clipboard2-pulse', 'route' => 'consulta.index',   'roles' => ['medico']],
    ['label' => 'Traslados',         'icon' => 'bi-arrow-left-right', 'route' => 'traslados.index',  'roles' => ['medico']],
    ['label' => 'Pagos',             'icon' => 'bi-cash-coin',        'route' => 'pagos.index',      'roles' => ['cajero']],
    ['label' => 'Seguros y precios', 'icon' => 'bi-shield-check',     'route' => 'convenios.index',  'roles' => ['administrador']],
    ['label' => 'Reportes',          'icon' => 'bi-bar-chart',        'route' => 'reportes.index',   'roles' => ['administrador', 'medico']],
    ['label' => 'Mi horario',        'icon' => 'bi-person-badge',     'route' => 'horario.mio',      'roles' => null],
];