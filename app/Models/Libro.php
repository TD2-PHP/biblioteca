<?php

class Libro {
    private $id;
    private $titulo;
    private $autor;
    private $anio;

    public function __construct($id = null, $titulo = null, $autor = null, $anio = null) {
        $this->id = $id;
        $this->titulo = $titulo;
        $this->autor = $autor;
        $this->anio = $anio;
    }

    // Getters
    public function getId() {
        return $this->id;
    }

    public function getTitulo() {
        return $this->titulo;
    }

    public function getAutor() {
        return $this->autor;
    }

    public function getAnio() {
        return $this->anio;
    }

    // Setters
    public function setId($id) {
        $this->id = $id;
    }

    public function setTitulo($titulo) {
        $this->titulo = $titulo;
    }

    public function setAutor($autor) {
        $this->autor = $autor;
    }

    public function setAnio($anio) {
        $this->anio = $anio;
    }

    // Validaciones
    public function validar() {
        $errores = [];

        if (empty($this->titulo)) {
            $errores[] = "El título es requerido";
        }

        if (empty($this->autor)) {
            $errores[] = "El autor es requerido";
        }

        if (empty($this->anio) || !is_numeric($this->anio) || $this->anio < 1000 || $this->anio > 2099) {
            $errores[] = "El año debe ser un número válido entre 1000 y 2099";
        }

        return $errores;
    }

    // Convertir a array para JSON
    public function toArray() {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'autor' => $this->autor,
            'anio' => $this->anio
        ];
    }

    // Crear desde array
    public static function fromArray($data) {
        return new self(
            $data['id'] ?? null,
            $data['titulo'] ?? null,
            $data['autor'] ?? null,
            $data['anio'] ?? null
        );
    }
}
?>
