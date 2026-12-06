<?php

declare(strict_types=1);

namespace SyncCore\Mapping;

final class MappingConfig
{
    /**
     * @param string $externalId percorso (notazione a punti) nella sorgente da cui ricavare l'externalId
     * @param ?string $updatedAt percorso (notazione a punti) nella sorgente da cui ricavare updatedAt; opzionale
     * @param array<string, string> $fields destinazione (notazione a punti) => sorgente (notazione a punti)
     */
    public function __construct(
        public readonly string $externalId,
        public readonly ?string $updatedAt,
        public readonly array $fields,
    ) {
    }

    /**
     * Costruisce la configurazione da un array già parsato (es. da YAML).
     * Valida solo la FORMA dell'array (chiavi attese, tipi), non i valori:
     * il parsing dello YAML è un passo separato, a monte, con i suoi errori.
     *
     * @param array<string, mixed> $config
     */
    public static function fromArray(array $config): self
    {
        if (!isset($config['external_id']) || !is_string($config['external_id']) || $config['external_id'] === '') {
            throw new \InvalidArgumentException('La configurazione di mapping deve avere una chiave "external_id" non vuota.');
        }

        $updatedAt = $config['updated_at'] ?? null;
        if ($updatedAt !== null && (!is_string($updatedAt) || $updatedAt === '')) {
            throw new \InvalidArgumentException('La chiave "updated_at", se presente, deve essere una stringa non vuota.');
        }

        if (!isset($config['fields']) || !is_array($config['fields'])) {
            throw new \InvalidArgumentException('La configurazione di mapping deve avere una chiave "fields" di tipo array.');
        }

        foreach ($config['fields'] as $destination => $source) {
            if (!is_string($destination) || $destination === '') {
                throw new \InvalidArgumentException('Ogni chiave di destinazione in "fields" deve essere una stringa non vuota.');
            }
            if (!is_string($source) || $source === '') {
                throw new \InvalidArgumentException(sprintf('Il percorso sorgente per "%s" deve essere una stringa non vuota.', $destination));
            }
        }

        /** @var array<non-empty-string, non-empty-string> $fields */
        $fields = $config['fields'];

        return new self(
            externalId: $config['external_id'],
            updatedAt: $updatedAt,
            fields: $fields,
        );
    }
}