<?php

declare(strict_types=1);

function open_db(string $path): PDO
{
    $db = new PDO('sqlite:' . $path);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');

    $db->exec('CREATE TABLE IF NOT EXISTS events (
        id TEXT PRIMARY KEY,
        url TEXT NOT NULL,
        body TEXT NOT NULL,
        status TEXT NOT NULL,
        failure_reason TEXT,
        created_at TEXT NOT NULL
    )');

    $db->exec('CREATE TABLE IF NOT EXISTS attempts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        event_id TEXT NOT NULL REFERENCES events(id),
        attempt_number INTEGER NOT NULL,
        status_code INTEGER NOT NULL,
        error TEXT,
        attempted_at TEXT NOT NULL
    )');

    return $db;
}

function save_event(PDO $db, string $id, string $url, string $body): void
{
    $stmt = $db->prepare(
        'INSERT INTO events (id, url, body, status, created_at)
         VALUES (:id, :url, :body, :status, :created_at)'
    );
    $stmt->execute([
        'id' => $id,
        'url' => $url,
        'body' => $body,
        'status' => 'pending',
        'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);
}

function record_attempt(PDO $db, string $eventId, int $number, int $code, ?string $error): void
{
    $stmt = $db->prepare(
        'INSERT INTO attempts (event_id, attempt_number, status_code, error, attempted_at)
         VALUES (:event_id, :attempt_number, :status_code, :error, :attempted_at)'
    );
    $stmt->execute([
        'event_id' => $eventId,
        'attempt_number' => $number,
        'status_code' => $code,
        'error' => $error,
        'attempted_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);
}

function set_event_status(PDO $db, string $id, string $status, ?string $reason): void
{
    $stmt = $db->prepare(
        'UPDATE events SET status = :status, failure_reason = :reason WHERE id = :id'
    );
    $stmt->execute([
        'status' => $status,
        'reason' => $reason,
        'id' => $id,
    ]);
}