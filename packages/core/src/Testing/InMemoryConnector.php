<?php

declare(strict_types=1);

namespace SyncCore\Testing;

use SyncCore\Change;
use SyncCore\ChangeType;
use SyncCore\Checkpoint;
use SyncCore\Contract\Checkpointable;
use SyncCore\Contract\Deletable;
use SyncCore\Contract\Readable;
use SyncCore\Contract\Writable;
use SyncCore\ReadContext;
use SyncCore\Record;
use SyncCore\WriteResult;

final class InMemoryConnector implements Readable, Writable, Deletable, Checkpointable
{
    /** @var array<string, Record> indicizzati per externalId */
    private array $records = [];

    /** Contatore delle modifiche applicate: alimenta il checkpoint */
    private int $version = 0;

    /** @param iterable<Record> $records */
    public function __construct(iterable $records = [])
    {
        foreach ($records as $record) {
            $this->records[$record->externalId] = $record;
        }
    }

    public function read(ReadContext $context): iterable
    {
        // Lettura completa: $context (opzioni e checkpoint) è ignorato.
        foreach ($this->records as $record) {
            yield $record;
        }
    }

    public function write(iterable $changes): WriteResult
    {
        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($changes as $change) {
            $id = $change->record->externalId;

            if ($change->type === ChangeType::Create) {
                if (isset($this->records[$id])) {
                    $errors[$id] = 'Record già esistente';
                    continue;
                }
                $this->records[$id] = $change->record;
                $this->version++;
                $created++;
            } elseif ($change->type === ChangeType::Update) {
                if (!isset($this->records[$id])) {
                    $errors[$id] = 'Record inesistente, impossibile aggiornare';
                    continue;
                }
                $this->records[$id] = $change->record;
                $this->version++;
                $updated++;
            } else {
                $errors[$id] = sprintf('Tipo %s non ammesso in write()', $change->type->value);
            }
        }

        return new WriteResult(created: $created, updated: $updated, errors: $errors);
    }

    public function delete(iterable $changes): WriteResult
    {
        $deleted = 0;
        $errors = [];

        foreach ($changes as $change) {
            $id = $change->record->externalId;

            if ($change->type !== ChangeType::Delete) {
                $errors[$id] = sprintf('Tipo %s non ammesso in delete()', $change->type->value);
                continue;
            }

            if (!isset($this->records[$id])) {
                $errors[$id] = 'Record inesistente, impossibile cancellare';
                continue;
            }

            unset($this->records[$id]);
            $this->version++;
            $deleted++;
        }

        return new WriteResult(deleted: $deleted, errors: $errors);
    }

    public function checkpoint(): ?Checkpoint
    {
        return $this->version === 0 ? null : new Checkpoint(['version' => $this->version]);
    }

    /**
     * Helper per i test: stato corrente.
     *
     * @return list<Record>
     */
    public function all(): array
    {
        return array_values($this->records);
    }
}