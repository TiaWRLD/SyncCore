<?php

declare(strict_types=1);

namespace SyncCore\Mapping;

use SyncCore\Record;

final class Mapper
{
    public function __construct(
        private readonly MappingConfig $config,
    ) {
    }

    /** @param array<string, mixed> $row */
    public function map(array $row): MappingResult
    {
        $warnings = [];
        $consumedTopLevelKeys = [$this->topLevelKey($this->config->externalId) => true];

        $externalId = $this->read($row, $this->config->externalId);
        if ($externalId === null) {
            return new MappingResult(null, [
                sprintf('Campo obbligatorio "%s" (external_id) mancante: riga scartata.', $this->config->externalId),
            ]);
        }
        if (!is_scalar($externalId)) {
            return new MappingResult(null, [
                sprintf('Il campo "%s" (external_id) non è un valore scalare: riga scartata.', $this->config->externalId),
            ]);
        }

        $data = [];
        foreach ($this->config->fields as $destination => $source) {
            $consumedTopLevelKeys[$this->topLevelKey($source)] = true;

            $value = $this->read($row, $source);
            if ($value === null) {
                $warnings[] = sprintf('Campo "%s" non trovato per la destinazione "%s": valore omesso.', $source, $destination);
                continue;
            }

            $this->write($data, $destination, $value);
        }

        $updatedAt = null;
        if ($this->config->updatedAt !== null) {
            $consumedTopLevelKeys[$this->topLevelKey($this->config->updatedAt)] = true;
            $rawUpdatedAt = $this->read($row, $this->config->updatedAt);

            if ($rawUpdatedAt !== null) {
                if (!is_string($rawUpdatedAt)) {
                    $warnings[] = sprintf('Il campo "%s" (updated_at) non è una stringa: valore ignorato.', $this->config->updatedAt);
                } else {
                    try {
                        $updatedAt = new \DateTimeImmutable($rawUpdatedAt);
                    } catch (\Exception) {
                        $warnings[] = sprintf('Il campo "%s" (updated_at) non è una data valida ("%s"): valore ignorato.', $this->config->updatedAt, $rawUpdatedAt);
                    }
                }
            }
        }

        $unmapped = array_diff_key($row, $consumedTopLevelKeys);
        $meta = $unmapped === [] ? [] : ['unmapped' => $unmapped];

        $record = new Record(
            externalId: (string) $externalId,
            data: $data,
            updatedAt: $updatedAt,
            meta: $meta,
        );

        return new MappingResult($record, $warnings);
    }

    /** Primo segmento di un percorso a punti: "indirizzo.città" => "indirizzo" */
    private function topLevelKey(string $path): string
    {
        return explode('.', $path, 2)[0];
    }

    /**
     * Legge un valore seguendo un percorso a punti.
     * Restituisce null se un segmento manca, o se un segmento intermedio non è un array.
     *
     * @param array<string, mixed> $source
     */
    private function read(array $source, string $path): mixed
    {
        $current = $source;

        foreach (explode('.', $path) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    /**
     * Scrive un valore seguendo un percorso a punti, creando gli array intermedi necessari.
     *
     * @param array<string, mixed> $target
     */
    private function write(array &$target, string $path, mixed $value): void
    {
        $segments = explode('.', $path);
        $last = array_pop($segments);

        $current = &$target;
        foreach ($segments as $segment) {
            if (!isset($current[$segment]) || !is_array($current[$segment])) {
                $current[$segment] = [];
            }
            $current = &$current[$segment];
        }

        $current[$last] = $value;
    }
}