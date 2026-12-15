<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function boot(): void
    {
        // Fechas y horas del consultorio (audiencias, radicados) siempre en hora de Colombia
        date_default_timezone_set('America/Bogota');
        parent::boot();
    }
}
