<?php

namespace App\Enum;

enum TaskStatus: string
{
    case Pendiente = 'Pendiente';
    case EnProgreso = 'En progreso';
    case Completada = 'Completada';
}
