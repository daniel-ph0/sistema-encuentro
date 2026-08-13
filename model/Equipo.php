<?php
// model/Equipo.php
class Equipo {
    /** Asigna equipo según género y edad (6 equipos, 3 hombres y 3 mujeres) */
    public static function asignar(string $genero, int $edad): string {
        $g = strtolower(trim($genero));

        if ($g === 'hombre') {
            if ($edad >= 11 && $edad <= 20) return 'Equipo Azul';
            if ($edad >= 21 && $edad <= 30) return 'Equipo Verde';
            if ($edad >= 31 && $edad <= 100) return 'Equipo Rojo';
            return 'Sin equipo';
        }

        if ($g === 'mujer') {
            if ($edad >= 11 && $edad <= 20) return 'Equipo Blanco';
            if ($edad >= 21 && $edad <= 30) return 'Equipo Rosa';
            if ($edad >= 31 && $edad <= 100) return 'Equipo Amarillo';
            return 'Sin equipo';
        }

        return 'Sin equipo';
    }
}
