<?php

namespace App\Exercises\Generators;

/**
 * Exercice produit par un générateur, avant son enregistrement.
 */
final readonly class ExerciceGenere
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     */
    public function __construct(
        public string $type,
        public int $difficulte,
        public array $payload,
        public array $solution,
        public string $explication,
        public ?string $indice = null,
    ) {}

    /**
     * Référence stable : deux tirages identiques donnent la même ligne en base.
     */
    public function ref(string $notion): string
    {
        return $notion.'-gen-'.substr(md5(json_encode([$this->type, $this->payload, $this->solution], JSON_THROW_ON_ERROR)), 0, 12);
    }

    /**
     * @return array{type: string, difficulte: int, payload: array<string, mixed>, solution: array<string, mixed>, explication: string, indice: ?string}
     */
    public function attributs(): array
    {
        return [
            'type' => $this->type,
            'difficulte' => $this->difficulte,
            'payload' => $this->payload,
            'solution' => $this->solution,
            'explication' => $this->explication,
            'indice' => $this->indice,
        ];
    }
}
